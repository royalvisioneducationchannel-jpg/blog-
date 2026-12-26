<?php
defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;

class AFEIC_MP_Widget_Verify extends \Elementor\Widget_Base {

	public function get_name() {
		return 'afeic-verify';
	}
	public function get_title() {
		return 'AFEIC Verify Member';
	}
	public function get_icon() {
		return 'eicon-search';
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
		$this->start_controls_section( 'content', array( 'label' => 'Verify member' ) );
		$this->add_control( 'title', array( 'label' => 'Title', 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => 'Check a member' ) );
		$this->add_control( 'text', array( 'label' => 'Text', 'type' => Controls_Manager::TEXTAREA, 'default' => 'Type the Membership ID printed on the card to see if it is genuine.' ) );
		$this->add_control( 'button', array( 'label' => 'Button', 'type' => Controls_Manager::TEXT, 'default' => 'Check ID' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s  = $this->get_settings_for_display();
		$id = 'afeic-id-' . $this->get_id();
		?>
		<div class="afeic afeic-verify" data-afeic="verify">
			<div>
				<h2><?php echo esc_html( $s['title'] ); ?></h2>
				<p><?php echo esc_html( $s['text'] ); ?></p>
			</div>
			<form novalidate>
				<label for="<?php echo esc_attr( $id ); ?>">Membership ID</label>
				<div class="afeic-verify__row">
					<input id="<?php echo esc_attr( $id ); ?>" name="id" type="text" placeholder="AFEIC-2026-0001" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="24">
					<button class="afeic-btn" type="submit"><?php echo esc_html( $s['button'] ); ?></button>
				</div>
				<div class="afeic-verify__result" role="status" aria-live="polite"></div>
			</form>
		</div>
		<?php
	}
}
