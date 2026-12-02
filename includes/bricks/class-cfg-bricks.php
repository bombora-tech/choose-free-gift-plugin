<?php
/**
 * Bricks Builder integration: native elements + builder preview.
 *
 * @package ChooseFreeGift
 */

defined( 'ABSPATH' ) || exit;

class CFG_Bricks {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_elements' ), 11 );
	}

	public static function register_elements() {
		if ( ! class_exists( '\Bricks\Elements' ) ) {
			return;
		}
		\Bricks\Elements::register_element( CFG_PATH . 'includes/bricks/element-progress-bar.php' );
		\Bricks\Elements::register_element( CFG_PATH . 'includes/bricks/element-gift-chooser.php' );
	}

	/**
	 * Shared style controls (CSS variables of the plugin).
	 */
	public static function style_controls( $element, $type ) {
		$c = array();

		$c['cfgAccent'] = array(
			'tab'   => 'content',
			'group' => 'cfgStyle',
			'label' => esc_html__( 'Accent colour', 'choose-free-gift' ),
			'type'  => 'color',
			'css'   => array( array( 'property' => '--cfg-accent' ) ),
		);
		$c['cfgSuccess'] = array(
			'tab'   => 'content',
			'group' => 'cfgStyle',
			'label' => esc_html__( 'Success colour', 'choose-free-gift' ),
			'type'  => 'color',
			'css'   => array( array( 'property' => '--cfg-success-custom' ) ),
		);
		$c['cfgBorder'] = array(
			'tab'   => 'content',
			'group' => 'cfgStyle',
			'label' => esc_html__( 'Border colour', 'choose-free-gift' ),
			'type'  => 'color',
			'css'   => array( array( 'property' => '--cfg-border' ) ),
		);
		$c['cfgRadius'] = array(
			'tab'   => 'content',
			'group' => 'cfgStyle',
			'label' => esc_html__( 'Border radius', 'choose-free-gift' ),
			'type'  => 'number',
			'units' => true,
			'css'   => array( array( 'property' => '--cfg-radius' ) ),
		);

		if ( 'bar' === $type ) {
			$c['cfgBarBg'] = array(
				'tab'   => 'content',
				'group' => 'cfgStyle',
				'label' => esc_html__( 'Background', 'choose-free-gift' ),
				'type'  => 'color',
				'css'   => array( array( 'property' => '--cfg-bg' ) ),
			);
			$c['cfgMsgTypo'] = array(
				'tab'   => 'content',
				'group' => 'cfgStyle',
				'label' => esc_html__( 'Message typography', 'choose-free-gift' ),
				'type'  => 'typography',
				'css'   => array(
					array(
						'property' => 'font',
						'selector' => '.cfg-bar__msg',
					),
				),
			);
		} else {
			$c['cfgColumns'] = array(
				'tab'         => 'content',
				'group'       => 'cfgStyle',
				'label'       => esc_html__( 'Columns (desktop)', 'choose-free-gift' ),
				'type'        => 'number',
				'min'         => 1,
				'max'         => 3,
				'placeholder' => 3,
				'css'         => array( array( 'property' => '--cfg-columns' ) ),
			);
			$c['cfgTitleTypo'] = array(
				'tab'   => 'content',
				'group' => 'cfgStyle',
				'label' => esc_html__( 'Title typography', 'choose-free-gift' ),
				'type'  => 'typography',
				'css'   => array(
					array(
						'property' => 'font',
						'selector' => '.cfg-chooser__title',
					),
				),
			);
			$c['cfgStatusTypo'] = array(
				'tab'   => 'content',
				'group' => 'cfgStyle',
				'label' => esc_html__( 'Status typography', 'choose-free-gift' ),
				'type'  => 'typography',
				'css'   => array(
					array(
						'property' => 'font',
						'selector' => '.cfg-chooser__status',
					),
				),
			);
			$c['cfgNameTypo'] = array(
				'tab'   => 'content',
				'group' => 'cfgStyle',
				'label' => esc_html__( 'Product name typography', 'choose-free-gift' ),
				'type'  => 'typography',
				'css'   => array(
					array(
						'property' => 'font',
						'selector' => '.cfg-gift__name',
					),
				),
			);
			$c['cfgBtnTypo'] = array(
				'tab'   => 'content',
				'group' => 'cfgStyle',
				'label' => esc_html__( 'Button typography', 'choose-free-gift' ),
				'type'  => 'typography',
				'css'   => array(
					array(
						'property' => 'font',
						'selector' => '.cfg-gift__btn',
					),
				),
			);
			$c['cfgTagBg'] = array(
				'tab'   => 'content',
				'group' => 'cfgStyle',
				'label' => esc_html__( '"GIFT" label background', 'choose-free-gift' ),
				'type'  => 'color',
				'css'   => array(
					array(
						'property' => 'background-color',
						'selector' => '.cfg-price-tag',
					),
				),
			);
		}
		return $c;
	}

	public static function preview_control() {
		return array(
			'tab'         => 'content',
			'label'       => esc_html__( 'Builder preview', 'choose-free-gift' ),
			'type'        => 'select',
			'options'     => array(
				'locked'   => esc_html__( 'Below threshold (locked)', 'choose-free-gift' ),
				'unlocked' => esc_html__( 'Threshold reached', 'choose-free-gift' ),
			),
			'placeholder' => esc_html__( 'Below threshold (locked)', 'choose-free-gift' ),
			'description' => esc_html__( 'Only in the builder when the cart is empty. Live site always uses the real cart.', 'choose-free-gift' ),
		);
	}

	/**
	 * @return string|null Preview mode for the builder, null on the live site.
	 */
	public static function preview_mode( $settings ) {
		if ( ! CFG_Frontend::is_builder() ) {
			return null;
		}
		return ( isset( $settings['previewState'] ) && 'unlocked' === $settings['previewState'] ) ? 'unlocked' : 'locked';
	}
}
