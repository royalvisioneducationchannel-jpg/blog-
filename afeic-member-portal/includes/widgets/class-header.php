<?php
defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;

class AFEIC_MP_Widget_Header extends \Elementor\Widget_Base {

	public function get_name() {
		return 'afeic-portal-header';
	}
	public function get_title() {
		return 'AFEIC Portal Header';
	}
	public function get_icon() {
		return 'eicon-header';
	}
	public function get_categories() {
		return array( 'afeic' );
	}
	public function get_style_depends() {
		return array( 'afeic-portal' );
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => 'Header' ) );
		$this->add_control( 'logo', array( 'label' => 'Logo (empty = site logo)', 'type' => Controls_Manager::MEDIA, 'default' => array( 'url' => '' ) ) );
		$this->add_control( 'title', array( 'label' => 'Page title', 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => 'Get your member card' ) );
		$this->add_control( 'text', array( 'label' => 'Text', 'type' => Controls_Manager::TEXTAREA, 'default' => 'Fill in the form, add your photo and company logo, and receive your digital AFEIC Pakistan membership card after approval.' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'style', array( 'label' => 'Colours', 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'background', array( 'label' => 'Background', 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .afeic-head' => 'background-color: {{VALUE}}' ) ) );
		$this->add_control( 'color', array( 'label' => 'Text', 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .afeic-head, {{WRAPPER}} .afeic-head h1, {{WRAPPER}} .afeic-head p' => 'color: {{VALUE}}' ) ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$logo = ! empty( $s['logo']['url'] ) ? $s['logo']['url'] : AFEIC_MP_Settings::logo_url();
		?>
		<div class="afeic afeic-head">
			<?php if ( $logo ) : ?><img class="afeic-head__logo" src="<?php echo esc_url( $logo ); ?>" width="168" height="168" alt="AFEIC Pakistan"><?php endif; ?>
			<p class="afeic-head__name"><?php echo esc_html( AFEIC_MP_NAME ); ?></p>
			<h1><?php echo esc_html( $s['title'] ); ?></h1>
			<p class="afeic-head__text"><?php echo esc_html( $s['text'] ); ?></p>
		</div>
		<?php
	}
}
