<?php
namespace PowerpackElementsLite\Classes;

use Elementor\Controls_Manager;
use Elementor\Core\Base\Document;

/**
 * Elementor document types for Site Builder templates.
 *
 * Loaded from 'elementor/documents/register', once Elementor's base classes
 * exist. The document types and control names are the ones PowerPack Pro
 * uses, so a header keeps its settings across an upgrade.
 *
 * @package PowerPack Lite for Elementor
 * @since 3.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PP_Site_Builder_Document
 *
 * @since 3.2.0
 */
abstract class PP_Site_Builder_Document extends Document {

	/**
	 * Document properties.
	 *
	 * @since 3.2.0
	 * @return array
	 */
	public static function get_properties() {
		$properties = parent::get_properties();

		$properties['cpt']                 = [ PP_Site_Builder::POST_TYPE ];
		$properties['support_kit']         = true;
		$properties['support_page_layout'] = false;
		$properties['show_in_finder']      = false;
		$properties['show_copy_and_share'] = true;

		return $properties;
	}

	/**
	 * What {{WRAPPER}} becomes in this document's settings CSS: the
	 * template's own wrapper, so its rules stay inside the template.
	 *
	 * @since 3.2.0
	 * @return string
	 */
	public function get_css_wrapper_selector() {
		return '.elementor-' . $this->get_main_id();
	}
}

/**
 * PP_Site_Builder_Header_Document
 *
 * @since 3.2.0
 */
class PP_Site_Builder_Header_Document extends PP_Site_Builder_Document {

	/**
	 * Document type.
	 *
	 * @since 3.2.0
	 * @return string
	 */
	public static function get_type() {
		return 'pp-header';
	}

	/**
	 * Document title.
	 *
	 * @since 3.2.0
	 * @return string
	 */
	public static function get_title() {
		return esc_html__( 'PowerPack Header', 'powerpack-lite-for-elementor' );
	}

	/**
	 * Document plural title.
	 *
	 * @since 3.2.0
	 * @return string
	 */
	public static function get_plural_title() {
		return esc_html__( 'PowerPack Headers', 'powerpack-lite-for-elementor' );
	}

	/**
	 * Header behaviour and accessibility, first in the document's Settings tab.
	 *
	 * @since 3.2.0
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'pp_header_behaviour', [
			'label' => esc_html__( 'Header Behaviour', 'powerpack-lite-for-elementor' ),
			'tab'   => Controls_Manager::TAB_SETTINGS,
		] );

		$this->add_control( 'pp_sticky', [
			'label'       => esc_html__( 'Sticky', 'powerpack-lite-for-elementor' ),
			'type'        => Controls_Manager::SWITCHER,
			'description' => esc_html__( 'Keeps the header at the top of the screen while the page scrolls.', 'powerpack-lite-for-elementor' ),
		] );

		$this->add_control( 'pp_header_pro_features', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => self::get_pro_features_html(),
			'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			'separator'       => 'before',
		] );

		$this->end_controls_section();

		$this->start_controls_section( 'pp_header_a11y', [
			'label' => esc_html__( 'Accessibility', 'powerpack-lite-for-elementor' ),
			'tab'   => Controls_Manager::TAB_SETTINGS,
		] );

		$this->add_control( 'pp_skip_link', [
			'label'       => esc_html__( 'Skip to Content Link', 'powerpack-lite-for-elementor' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'Lets keyboard users jump past the header. Added when PowerPack replaces your theme’s whole header; themes that keep their own header file keep their own link.', 'powerpack-lite-for-elementor' ),
		] );

		$this->add_control( 'pp_skip_target', [
			'label'       => esc_html__( 'Skip Link Target', 'powerpack-lite-for-elementor' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => '#content',
			'placeholder' => '#content',
			'description' => esc_html__( 'The ID of the element your main content starts in.', 'powerpack-lite-for-elementor' ),
			'condition'   => [ 'pp_skip_link' => 'yes' ],
		] );

		$this->end_controls_section();

		// After ours, so the header settings open first rather than below every other plugin's.
		parent::register_controls();
	}

	/**
	 * What PowerPack Pro adds to a header, with the upgrade link.
	 *
	 * @since 3.2.0
	 * @return string
	 */
	private static function get_pro_features_html() {
		$features = [
			__( 'Sticky on chosen devices only', 'powerpack-lite-for-elementor' ),
			__( 'Hide on scroll down, show on scroll up', 'powerpack-lite-for-elementor' ),
			__( 'Transparent at the top of the page', 'powerpack-lite-for-elementor' ),
			__( 'A scrolled look: background, shadow, padding and a smaller logo', 'powerpack-lite-for-elementor' ),
		];

		$url = 'https://powerpackelements.com/upgrade/?utm_medium=pp-elements-lite&utm_source=pp-header-settings&utm_campaign=pp-pro-upgrade';

		$html = '<strong>' . esc_html__( 'More header effects in PowerPack Pro', 'powerpack-lite-for-elementor' ) . '</strong><br>';

		foreach ( $features as $feature ) {
			$html .= '&bull; ' . esc_html( $feature ) . '<br>';
		}

		$html .= '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html__( 'Upgrade to Pro', 'powerpack-lite-for-elementor' ) . '</a>';

		return $html;
	}
}

/**
 * PP_Site_Builder_Footer_Document
 *
 * @since 3.2.0
 */
class PP_Site_Builder_Footer_Document extends PP_Site_Builder_Document {

	/**
	 * Document type.
	 *
	 * @since 3.2.0
	 * @return string
	 */
	public static function get_type() {
		return 'pp-footer';
	}

	/**
	 * Document title.
	 *
	 * @since 3.2.0
	 * @return string
	 */
	public static function get_title() {
		return esc_html__( 'PowerPack Footer', 'powerpack-lite-for-elementor' );
	}

	/**
	 * Document plural title.
	 *
	 * @since 3.2.0
	 * @return string
	 */
	public static function get_plural_title() {
		return esc_html__( 'PowerPack Footers', 'powerpack-lite-for-elementor' );
	}
}
