<?php
/**
 * TALKING TO CLAUDE
 * =================
 * The only file that calls the Claude API. It uses Anthropic's official PHP SDK
 * (vendor/anthropic-ai/sdk, installed with Composer) and is loaded only when someone sends a chat
 * message, so the rest of the plugin keeps working on older PHP versions.
 *
 * The "tool loop":
 *   send messages + tools → Claude replies.
 *   If Claude asked for tools (stop reason "tool_use"), run each one, send the results back, repeat.
 *   Otherwise the reply text is the answer.
 */
defined( 'ABSPATH' ) || exit;

require_once SM_PATH . 'vendor/autoload.php';

/**
 * @param string   $key      Anthropic API key (from settings).
 * @param string   $model    e.g. claude-opus-5-5.
 * @param array    $system   System prompt blocks.
 * @param array    $tools    Tool definitions.
 * @param array    $messages Conversation, last item = the new user message.
 * @param callable $run_tool function( $name, $input ) returning an array result.
 * @return array|WP_Error array( 'text' => string, 'actions' => array of array( label, ok ) )
 */
function sm_ai_call_claude( $key, $model, array $system, array $tools, array $messages, callable $run_tool ) {
	$client = new \Anthropic\Client(
		apiKey: $key,
		requestOptions: array(
			'transporter' => new \GuzzleHttp\Client( array( 'timeout' => 120 ) ),
			'maxRetries'  => 1,
		),
	);

	$args = array(
		'model'        => $model,
		'maxTokens'    => 4096,
		'system'       => $system,
		'tools'        => $tools,
		// Effort controls how long Claude thinks. "low" keeps chat replies quick and cheap.
		'outputConfig' => array( 'effort' => 'low' ),
	);
	if ( 'claude-opus-5-5' === $model ) {
		// If a safety filter ever refuses a request, the API retries it on a fallback model by itself.
		$args['fallbacks'] = 'default';
		$args['betas']     = array( 'server-side-fallback-2026-07-01' );
	}

	$actions = array();
	for ( $round = 0; $round < 8; $round++ ) {
		try {
			$response = $client->beta->messages->create( ...( $args + array( 'messages' => $messages ) ) );
		} catch ( \Anthropic\Core\Exceptions\AuthenticationException $e ) {
			return new WP_Error( 'sm_ai', __( 'The AI API key is not valid. The administrator should check it in SkillMatch → Settings.', 'skillmatch' ) );
		} catch ( \Anthropic\Core\Exceptions\RateLimitException $e ) {
			return new WP_Error( 'sm_ai', __( 'The AI service is busy right now. Please try again in a minute.', 'skillmatch' ) );
		} catch ( \Anthropic\Core\Exceptions\PaymentRequiredException $e ) {
			return new WP_Error( 'sm_ai', __( 'The AI account has no credit left. The administrator should add credit at console.anthropic.com.', 'skillmatch' ) );
		} catch ( \Throwable $e ) {
			error_log( 'SkillMatch AI error: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			return new WP_Error( 'sm_ai', __( 'Could not reach the AI service. Please try again.', 'skillmatch' ) );
		}

		$text  = '';
		$calls = array();
		foreach ( $response->content as $block ) {
			if ( 'text' === $block->type ) {
				$text .= $block->text;
			} elseif ( 'tool_use' === $block->type ) {
				$calls[] = $block;
			}
		}

		if ( 'refusal' === $response->stopReason ) {
			return array( 'text' => __( 'Sorry, I cannot help with that request.', 'skillmatch' ), 'actions' => $actions );
		}
		if ( 'tool_use' !== $response->stopReason || ! $calls ) {
			return array( 'text' => '' !== trim( $text ) ? $text : __( 'Done.', 'skillmatch' ), 'actions' => $actions );
		}

		// Claude asked for tools: keep its message unchanged, run the tools, send the results back.
		$messages[] = array( 'role' => 'assistant', 'content' => $response->content );
		$results    = array();
		foreach ( $calls as $call ) {
			$input  = is_array( $call->input ) ? $call->input : (array) $call->input;
			$result = call_user_func( $run_tool, $call->name, $input );
			$failed = is_array( $result ) && isset( $result['ok'] ) && ! $result['ok'];
			if ( is_array( $result ) && isset( $result['ok'] ) ) { // only actions that change something are shown as chips
				$actions[] = array( 'label' => isset( $result['message'] ) ? $result['message'] : $call->name, 'ok' => ! $failed );
			}
			$results[] = array(
				'type'      => 'tool_result',
				'toolUseID' => $call->id,
				'content'   => wp_json_encode( $result ),
				'isError'   => $failed,
			);
		}
		$messages[] = array( 'role' => 'user', 'content' => $results );
	}
	return array( 'text' => __( 'That took too many steps. Please ask in smaller parts.', 'skillmatch' ), 'actions' => $actions );
}
