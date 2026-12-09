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
 * PP_Site_Builder_Page_Document
 *
 * A template that lays out a whole page rather than a part of one: the
 * content types. Each takes its type and names from
 * PP_Site_Builder::get_type_definitions(), so a subclass only says which
 * template type it edits and what the editor previews it with.
 *
 * The section and control names are PowerPack Pro's, so a template keeps
 * its layout and preview settings across an upgrade or a downgrade.
 *
 * @since 3.3.0
 */
abstract class PP_Site_Builder_Page_Document extends PP_Site_Builder_Document {

	/**
	 * Template type this document edits.
	 *
	 * @since 3.3.0
	 */
	const TEMPLATE_TYPE = '';

	/**
	 * Document type.
	 *
	 * @since 3.3.0
	 * @return string
	 */
	public static function get_type() {
		return PP_Site_Builder::get_document_type( static::TEMPLATE_TYPE );
	}

	/**
	 * Document title.
	 *
	 * @since 3.3.0
	 * @return string
	 */
	public static function get_title() {
		return static::name( 'label' );
	}

	/**
	 * Document plural title.
	 *
	 * @since 3.3.0
	 * @return string
	 */
	public static function get_plural_title() {
		return static::name( 'plural' );
	}

	/**
	 * The template's elements for the editor, rendered against what it
	 * previews with.
	 *
	 * Around the whole document, not each widget, so every widget sees the
	 * preview: Elementor fires no hook around a widget the editor renders,
	 * and third-party widgets reading the current query need it too. The
	 * store templates switch their own way, so this does nothing for them.
	 *
	 * @since 3.3.0
	 * @param array|null $data              Elements data.
	 * @param bool       $with_html_content Whether to render each element's HTML.
	 * @return array
	 */
	public function get_elements_raw_data( $data = null, $with_html_content = false ) {
		PP_Site_Builder_Content_Preview::switch_for( $this );

		$raw = parent::get_elements_raw_data( $data, $with_html_content );

		PP_Site_Builder_Content_Preview::restore_query();

		return $raw;
	}

	/**
	 * One element, as the editor re-renders it after a change, rendered
	 * against what the template previews with.
	 *
	 * @since 3.3.0
	 * @param array $data Element data.
	 * @return string
	 */
	public function render_element( $data ) {
		PP_Site_Builder_Content_Preview::switch_for( $this );

		$html = parent::render_element( $data );

		PP_Site_Builder_Content_Preview::restore_query();

		return $html;
	}

	/**
	 * Page layout, and what the editor previews the template with.
	 *
	 * Registered ahead of the document's own settings so they open first.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	protected function register_controls() {
		$layouts = PP_Site_Builder::get_layouts( static::TEMPLATE_TYPE );
		$labels  = [
			'theme'      => esc_html__( 'Theme', 'powerpack-lite-for-elementor' ),
			'full_width' => esc_html__( 'Full width', 'powerpack-lite-for-elementor' ),
			'canvas'     => esc_html__( 'Canvas', 'powerpack-lite-for-elementor' ),
		];

		$this->start_controls_section( 'pp_store_layout', [
			'label' => esc_html__( 'Layout', 'powerpack-lite-for-elementor' ),
			'tab'   => Controls_Manager::TAB_SETTINGS,
		] );

		$this->add_control( 'pp_page_layout', [
			'label'       => esc_html__( 'Page Layout', 'powerpack-lite-for-elementor' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => $layouts[0],
			'options'     => array_intersect_key( $labels, array_flip( $layouts ) ),
			'description' => in_array( 'theme', $layouts, true )
				? esc_html__( 'Theme keeps the theme\'s own page around the template. Full width keeps only its header and footer. Canvas shows the template alone.', 'powerpack-lite-for-elementor' )
				: esc_html__( 'Full width keeps the site\'s header and footer around the template. Canvas shows the template alone.', 'powerpack-lite-for-elementor' ),
		] );

		$this->end_controls_section();

		static::register_preview_section( $this );

		parent::register_controls();
	}

	/**
	 * Add the Preview section to a document.
	 *
	 * @since 3.3.0
	 * @param \Elementor\Core\Base\Document $document Document to add it to.
	 * @return void
	 */
	public static function register_preview_section( $document ) {
		$controls = static::preview_controls();

		if ( ! $controls ) {
			return;
		}

		$document->start_controls_section( 'pp_store_preview', [
			'label' => esc_html__( 'Preview', 'powerpack-lite-for-elementor' ),
			'tab'   => Controls_Manager::TAB_SETTINGS,
		] );

		foreach ( $controls as $control ) {
			$document->add_control( $control['name'], $control['control'] );
		}

		// Pro's event name, which assets/js/editor.js listens for in both plugins.
		$document->add_control( 'pp_store_apply_preview', [
			'type'        => Controls_Manager::BUTTON,
			'text'        => esc_html__( 'Apply & Preview', 'powerpack-lite-for-elementor' ),
			'label_block' => true,
			'show_label'  => false,
			'separator'   => 'none',
			'event'       => 'ppWooBuilder:ApplyPreview',
		] );

		$document->end_controls_section();
	}

	/**
	 * The controls that pick what the editor previews, in order.
	 *
	 * @since 3.3.0
	 * @return array[] Each with a control name and its arguments.
	 */
	protected static function preview_controls() {
		return [];
	}

	/**
	 * A name from the type definition, as Elementor shows it.
	 *
	 * @since 3.3.0
	 * @param string $key 'label' or 'plural'.
	 * @return string
	 */
	protected static function name( $key ) {
		$definition = PP_Site_Builder::get_type_definition( static::TEMPLATE_TYPE );

		/* translators: %s: template type, e.g. "Single" */
		return $definition ? esc_html( sprintf( __( 'PowerPack %s', 'powerpack-lite-for-elementor' ), $definition[ $key ] ) ) : '';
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
