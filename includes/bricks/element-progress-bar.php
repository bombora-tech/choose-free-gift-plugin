<?php
/**
 * Bricks element: Free Gift – Progress bar.
 *
 * @package ChooseFreeGift
 */

defined( 'ABSPATH' ) || exit;

class CFG_Bricks_Element_Progress_Bar extends \Bricks\Element {

	public $category = 'woocommerce';
	public $name     = 'cfg-progress-bar';
	public $icon     = 'ti-gift';

	public function get_label() {
		return esc_html__( 'Free Gift – Progress bar', 'choose-free-gift' );
	}

	public function get_keywords() {
		return array( 'gift', 'dárek', 'free shipping', 'doprava zdarma', 'progress' );
	}

	public function set_control_groups() {
		$this->control_groups['cfgStyle'] = array(
			'title' => esc_html__( 'Free Gift style', 'choose-free-gift' ),
			'tab'   => 'content',
		);
	}

	public function set_controls() {
		$this->controls['compact']      = array(
			'tab'   => 'content',
			'label' => esc_html__( 'Compact (mini cart / off-canvas)', 'choose-free-gift' ),
			'type'  => 'checkbox',
		);
		$this->controls['previewState'] = CFG_Bricks::preview_control();
		$this->controls                 = array_merge( $this->controls, CFG_Bricks::style_controls( $this, 'bar' ) );
	}

	public function render() {
		$context = ! empty( $this->settings['compact'] ) ? 'compact' : 'bricks';
		$html    = CFG_Frontend::widget( 'bar', $context, array( 'preview' => CFG_Bricks::preview_mode( $this->settings ) ) );

		if ( ( '' === $html || false !== strpos( $html, 'cfg-empty' ) ) && CFG_Frontend::is_builder() ) {
			$html = $this->render_element_placeholder( array( 'title' => esc_html__( 'Free Gift is disabled or not configured.', 'choose-free-gift' ) ) );
		}
		echo "<div {$this->render_attributes( '_root' )}>" . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}
