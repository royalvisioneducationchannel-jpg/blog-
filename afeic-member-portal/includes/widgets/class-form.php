<?php
defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;

class AFEIC_MP_Widget_Form extends \Elementor\Widget_Base {

	public function get_name() {
		return 'afeic-registration';
	}
	public function get_title() {
		return 'AFEIC Registration and Card';
	}
	public function get_icon() {
		return 'eicon-form-horizontal';
	}
	public function get_categories() {
		return array( 'afeic' );
	}
	public function get_style_depends() {
		return array( 'afeic-portal' );
	}
	public function get_script_depends() {
		return array( 'afeic-portal' );
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => 'Texts' ) );
		$this->add_control( 'question', array( 'label' => 'Fee question', 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => 'Have you paid the subscription fees of the association?' ) );
		$this->add_control( 'submit', array( 'label' => 'Submit button', 'type' => Controls_Manager::TEXT, 'default' => 'Send my application' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'style', array( 'label' => 'Colours', 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'accent', array( 'label' => 'Buttons and highlights', 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .afeic' => '--afeic-blue: {{VALUE}}' ) ) );
		$this->end_controls_section();
	}

	private function field( $key, $label, $attrs = '', $hint = '' ) {
		$id = 'afeic-' . $key . '-' . $this->get_id();
		printf(
			'<div class="afeic-field" data-field="%1$s"><label for="%2$s">%3$s</label>%5$s<input id="%2$s" name="%1$s" %4$s aria-describedby="%2$s-e"><p class="afeic-error" id="%2$s-e"></p></div>',
			esc_attr( $key ),
			esc_attr( $id ),
			esc_html( $label ),
			$attrs, // Fixed markup written below, never user input.
			$hint ? '<p class="afeic-hint">' . esc_html( $hint ) . '</p>' : ''
		);
	}

	private function payment_fields() {
		$this->field( 'paid_amount', 'Amount paid (Rs.)', 'type="text" inputmode="decimal" maxlength="12"' );
		$this->field( 'paid_on', 'Payment date', 'type="date"' );
		$this->field( 'txn_id', 'Transaction ID', 'type="text" maxlength="80" autocomplete="off"', 'Shown in your bank or wallet app after payment.' );
		$this->field( 'payer', 'Name on the sending account', 'type="text" maxlength="120" autocomplete="off"' );
		?>
		<div class="afeic-field afeic-field--wide" data-field="receipt">
			<span class="afeic-label">Payment screenshot</span>
			<label class="afeic-drop"><input type="file" name="receipt_file" accept="image/jpeg,image/png"><span data-name>Choose screenshot (JPG or PNG)</span></label>
			<p class="afeic-error"></p>
		</div>
		<?php
	}

	/** Office contacts from the plugin settings. */
	private function help() {
		$email    = AFEIC_MP_Mail::office();
		$whatsapp = AFEIC_MP_Settings::normalize_mobile( AFEIC_MP_Settings::get( 'whatsapp' ) );
		if ( ! $email && ! $whatsapp ) {
			return;
		}
		echo '<p class="afeic-help">Need help?';
		if ( $whatsapp ) {
			printf( ' WhatsApp <a href="https://wa.me/%s" target="_blank" rel="noopener">%s</a>', esc_attr( $whatsapp ), esc_html( AFEIC_MP_Settings::pretty_mobile( $whatsapp ) ) );
		}
		if ( $email ) {
			printf( '%s <a href="mailto:%s">%s</a>', $whatsapp ? ' or email' : ' Email', esc_attr( $email ), esc_html( $email ) );
		}
		echo '</p>';
	}

	protected function render() {
		$s   = $this->get_settings_for_display();
		$uid = $this->get_id();
		?>
		<div class="afeic afeic-app" data-afeic="app">
			<div class="afeic-app__main">
				<form class="afeic-form" novalidate>
					<ol class="afeic-steps" aria-label="Steps">
						<li aria-current="step">Details</li><li>Photo and logo</li><li>Membership fee</li><li>Check and send</li>
					</ol>

					<fieldset data-step="1">
						<legend tabindex="-1">Your details</legend>
						<div class="afeic-grid">
							<?php
							$this->field( 'full_name', 'Full name', 'type="text" autocomplete="name" maxlength="80"' );
							$this->field( 'company', 'Company name', 'type="text" autocomplete="organization" maxlength="100"' );
							$this->field( 'city', 'City', 'type="text" autocomplete="address-level2" maxlength="50"' );
							$this->field( 'mobile', 'Mobile number', 'type="tel" autocomplete="tel" maxlength="22" placeholder="+92 300 1234567"' );
							$this->field( 'email', 'Email', 'type="email" autocomplete="email" maxlength="190" placeholder="name@example.com"' );
							?>
						</div>
					</fieldset>

					<fieldset data-step="2" hidden>
						<legend tabindex="-1">Your photo and company logo</legend>
						<div class="afeic-field" data-field="photo">
							<span class="afeic-label">Your photo</span>
							<div class="afeic-pick">
								<label class="afeic-btn afeic-btn--line"><input type="file" name="photo_file" accept="image/jpeg,image/png">Upload photo</label>
								<label class="afeic-btn afeic-btn--line" data-camera><input type="file" name="photo_camera" accept="image/jpeg,image/png" capture="user">Take photo</label>
							</div>
							<div class="afeic-crop" hidden>
								<canvas width="470" height="500" tabindex="0" role="img" aria-label="Your photo. Drag to move it, or use the arrow keys."></canvas>
								<div><label for="afeic-zoom-<?php echo esc_attr( $uid ); ?>">Zoom</label><input id="afeic-zoom-<?php echo esc_attr( $uid ); ?>" type="range" min="1" max="3" step="0.01" value="1" data-zoom><p class="afeic-hint">Drag the photo so your face is in the middle.</p></div>
							</div>
							<p class="afeic-error"></p>
						</div>
						<div class="afeic-field" data-field="logo">
							<span class="afeic-label">Company logo</span>
							<div class="afeic-pick">
								<label class="afeic-btn afeic-btn--line"><input type="file" name="logo_file" accept="image/jpeg,image/png">Upload logo</label>
								<img class="afeic-logo-preview" alt="Your company logo" hidden>
							</div>
							<p class="afeic-error"></p>
						</div>
					</fieldset>

					<fieldset data-step="3" hidden>
						<legend tabindex="-1"><?php echo esc_html( $s['question'] ); ?></legend>
						<div class="afeic-field" data-field="fee_status">
							<div class="afeic-choice">
								<label><input type="radio" name="fee_status" value="paid"><span><b>Yes</b>I have already paid</span></label>
								<label><input type="radio" name="fee_status" value="unpaid"><span><b>No</b>I will pay now</span></label>
							</div>
							<p class="afeic-error"></p>
						</div>
						<div data-when="paid" hidden>
							<div class="afeic-field" data-field="declare">
								<label class="afeic-tick"><input type="checkbox" name="declare" value="1"><span><?php echo esc_html( AFEIC_MP_STATEMENT ); ?></span></label>
								<p class="afeic-error"></p>
							</div>
							<p class="afeic-hint">The AFEIC office will check this in its records before approving your card.</p>
						</div>
						<div data-when="unpaid" hidden>
							<div class="afeic-account" data-account></div>
							<div class="afeic-grid"><?php $this->payment_fields(); ?></div>
						</div>
					</fieldset>

					<fieldset data-step="4" hidden>
						<legend tabindex="-1">Check your card and send</legend>
						<p>Check the spelling on your card. Your Membership ID is added after the office approves you.</p>
						<dl class="afeic-summary"></dl>
						<p class="afeic-hint">AFEIC Pakistan uses these details to manage your membership. After approval, anyone who has your Membership ID can see your name, company and city.</p>
					</fieldset>

					<div class="afeic-trap" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
					<p class="afeic-alert" role="alert" hidden></p>
					<div class="afeic-nav">
						<button class="afeic-btn afeic-btn--line" type="button" data-back hidden>Back</button>
						<button class="afeic-btn" type="button" data-next>Continue</button>
						<button class="afeic-btn" type="submit" hidden><?php echo esc_html( $s['submit'] ); ?></button>
					</div>
				</form>

				<section class="afeic-result" hidden>
					<h2 tabindex="-1" data-title></h2>
					<p data-text></p>
					<div data-approved hidden>
						<div class="afeic-actions">
							<button class="afeic-btn" type="button" data-do="png">Download PNG</button>
							<button class="afeic-btn" type="button" data-do="jpg">Download JPG</button>
							<button class="afeic-btn afeic-btn--line" type="button" data-do="gallery">Save to gallery</button>
							<button class="afeic-btn afeic-btn--line" type="button" data-do="whatsapp">Share on WhatsApp</button>
							<button class="afeic-btn afeic-btn--line" type="button" data-do="facebook">Share on Facebook</button>
							<button class="afeic-btn afeic-btn--line" type="button" data-do="linkedin">Share on LinkedIn</button>
						</div>
						<p class="afeic-hint" data-share-note role="status"></p>
					</div>
					<form data-again hidden novalidate>
						<div class="afeic-account" data-account></div>
						<div class="afeic-grid"><?php $this->payment_fields(); ?></div>
						<p class="afeic-alert" role="alert" hidden></p>
						<button class="afeic-btn" type="submit">Send payment again</button>
					</form>
					<div class="afeic-keep" data-keep hidden>
						<p><b>Save your private card link.</b> Your approved card opens on this same link. Do not share it with others.</p>
						<div class="afeic-actions"><button class="afeic-btn" type="button" data-do="copy">Copy my card link</button><a class="afeic-btn afeic-btn--line" data-office target="_blank" rel="noopener" hidden>Tell the office on WhatsApp</a></div>
					</div>
				</section>
			</div>

			<?php $this->help(); ?>

			<aside class="afeic-app__card" aria-label="Your card">
				<canvas class="afeic-card" width="1080" height="1350" role="img" aria-label="Preview of your membership card"></canvas>
			</aside>

			<dialog class="afeic-cam"><video playsinline muted></video><div class="afeic-nav"><button class="afeic-btn afeic-btn--line" type="button" data-cam-close>Cancel</button><button class="afeic-btn" type="button" data-cam-shot>Take photo</button></div></dialog>
		</div>
		<?php
	}
}
