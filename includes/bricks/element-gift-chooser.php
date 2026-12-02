<?php
/**
 * Bricks element: Free Gift – Chooser (1 of 3 gifts).
 *
 * @package ChooseFreeGift
 */

defined( 'ABSPATH' ) || exit;

class CFG_Bricks_Element_Gift_Chooser extends \Bricks\Element {

	public $category = 'woocommerce';
	public $name     = 'cfg-gift-chooser';
	public $icon     = 'ti-gift';

	public function get_label() {
		return esc_html__( 'Free Gift – Chooser', 'choose-free-gift' );
	}

	public function get_keywords() {
		return array( 'gift', 'dárek', 'free gift', 'chooser' );
	}

	public function set_control_groups() {
		$this->control_groups['cfgStyle'] = array(
			'title' => esc_html__( 'Free Gift style', 'choose-free-gift' ),
			'tab'   => 'content',
		);
	}

	public function set_controls() {
		$this->controls['context']      = array(
			'tab'         => 'content',
			'label'       => esc_html__( 'Placement', 'choose-free-gift' ),
			'type'        => 'select',
			'options'     => array(
				'cart'     => esc_html__( 'Cart', 'choose-free-gift' ),
				'checkout' => esc_html__( 'Checkout', 'choose-free-gift' ),
			),
			'placeholder' => esc_html__( 'Cart', 'choose-free-gift' ),
			'description' => esc_html__( 'Checkout shows a reminder text when the customer qualifies but has not chosen yet.', 'choose-free-gift' ),
		);
		$this->controls['previewState'] = CFG_Bricks::preview_control();
		$this->controls                 = array_merge( $this->controls, CFG_Bricks::style_controls( $this, 'chooser' ) );
	}

	public function render() {
		$context = ( isset( $this->settings['context'] ) && 'checkout' === $this->settings['context'] ) ? 'checkout' : 'cart';
		$html    = CFG_Frontend::widget( 'chooser', $context, array( 'preview' => CFG_Bricks::preview_mode( $this->settings ) ) );

		if ( ( '' === $html || false !== strpos( $html, 'cfg-empty' ) ) && CFG_Frontend::is_builder() ) {
			$html = $this->render_element_placeholder( array( 'title' => esc_html__( 'Free Gift: select 3 gift products in WooCommerce → Free Gift.', 'choose-free-gift' ) ) );
		}
		echo "<div {$this->render_attributes( '_root' )}>" . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}
