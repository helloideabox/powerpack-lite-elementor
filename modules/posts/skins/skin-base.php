<?php
namespace PowerpackElementsLite\Modules\Posts\Skins;

use PowerpackElementsLite\Base\Powerpack_Widget;
use PowerpackElementsLite\Classes\PP_Helper;
use PowerpackElementsLite\Classes\PP_Atomic_Template_Styles;
use PowerpackElementsLite\Classes\PP_Config;
use PowerpackElementsLite\Modules\Posts\Module;
use PowerpackElementsLite\Classes\PP_Posts_Helper;
use PowerpackElementsLite\Group_Control_Transition;

// Elementor Classes
use Elementor\Controls_Manager;
use Elementor\Utils;
use Elementor\Icons_Manager;
use Elementor\Skin_Base as Elementor_Skin_Base;
use Elementor\Widget_Base;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Text_Shadow;
use Elementor\Group_Control_Css_Filter;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Skin Base
 */
abstract class Skin_Base extends Elementor_Skin_Base {

	/**
	 * Hook the skin's controls into the widget's sections.
	 *
	 * @access protected
	 */
	protected function _register_controls_actions() { // phpcs:ignore PSR2.Methods.MethodDeclaration.Underscore 
		add_action( 'elementor/element/pp-posts/section_skin_field/before_section_end', [ $this, 'register_layout_controls' ] );
		add_action( 'elementor/element/pp-posts/section_query/after_section_end', [ $this, 'register_controls' ] );
		add_action( 'elementor/element/pp-posts/section_query/after_section_end', [ $this, 'register_style_sections' ] );
	}

	/**
	 * Register the skin's style sections.
	 *
	 * @access public
	 *
	 * @param Widget_Base $widget The Posts widget.
	 */
	public function register_style_sections( Widget_Base $widget ) {
		$this->parent = $widget;

		$this->register_style_controls();
	}

	/**
	 * Register the skin's content controls.
	 *
	 * @access public
	 *
	 * @param Widget_Base $widget The Posts widget.
	 */
	public function register_controls( Widget_Base $widget ) {
		$this->parent = $widget;

		$this->register_slider_controls();
		$this->register_filter_section_controls();
		$this->register_search_controls();
		$this->register_terms_controls();
		$this->register_image_controls();
		$this->register_title_controls();
		$this->register_excerpt_controls();
		$this->register_meta_controls();
		$this->register_button_controls();
		$this->register_pagination_controls();
		$this->register_content_order();
	}

	/**
	 * Register the skin's style controls.
	 *
	 * @access public
	 */
	public function register_style_controls() {
		$this->register_style_layout_controls();
		$this->register_style_box_controls();
		$this->register_style_content_controls();
		$this->register_style_image_controls();
		$this->register_style_terms_controls();
		$this->register_style_title_controls();
		$this->register_style_excerpt_controls();
		$this->register_style_meta_controls();
		$this->register_style_button_controls();
		$this->register_style_pagination_controls();
		$this->register_style_arrows_controls();
		$this->register_style_dots_controls();
	}

	/**
	 * Add the skin's layout controls to the widget's Layout section.
	 *
	 * @access public
	 *
	 * @param Widget_Base $widget The Posts widget.
	 */
	public function register_layout_controls( Widget_Base $widget ) {
		$this->parent = $widget;

		$this->register_layout_content_controls();
	}

	/**
	 * Register the layout controls: layout, columns and spacing.
	 *
	 * @access public
	 */
	public function register_layout_content_controls() {

		$this->add_control(
			'layout',
			[
				'label'   => esc_html__( 'Layout', 'powerpack-lite-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'options' => [
					'grid'     => esc_html__( 'Grid', 'powerpack-lite-for-elementor' ),
					'masonry'  => esc_html__( 'Masonry', 'powerpack-lite-for-elementor' ),
					'carousel' => esc_html__( 'Carousel', 'powerpack-lite-for-elementor' ),
				],
				'default' => 'grid',
			]
		);

		$this->add_responsive_control(
			'columns',
			[
				'label'              => esc_html__( 'Columns', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => '3',
				'tablet_default'     => '2',
				'mobile_default'     => '1',
				'options'            => [
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
					'5' => '5',
					'6' => '6',
					'7' => '7',
					'8' => '8',
				],
				'prefix_class'       => 'elementor-grid%s-',
				'render_type'        => 'template',
				'selectors'          => [
					// Exposed as a CSS var so the masonry script and the masonry grid
					// fallback can read the current-device column count reliably.
					'{{WRAPPER}} .pp-posts' => '--pp-gallery-columns: {{VALUE}};',
					// Elementor generates this per active breakpoint, so the grid column
					// count follows the site's own breakpoints instead of Elementor core's
					// .elementor-grid-N rules, whose media queries are hardcoded to the
					// defaults. Higher specificity than those core rules, so it wins.
					'{{WRAPPER}} .pp-posts-grid.elementor-grid' => 'grid-template-columns: repeat({{VALUE}}, 1fr);',
				],
			]
		);

		$this->add_control(
			'equal_height',
			[
				'label'        => esc_html__( 'Equal Height', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'prefix_class' => 'pp-equal-height-',
				'render_type'  => 'template',
				'condition'    => [
					$this->get_control_id( 'layout!' ) => 'masonry',
				],
			]
		);
	}

	/**
	 * Register the slider controls.
	 *
	 * @access public
	 */
	public function register_slider_controls() {

		$this->start_controls_section(
			'section_slider_options',
			[
				'label'     => esc_html__( 'Carousel Options', 'powerpack-lite-for-elementor' ),
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => [
					$this->get_control_id( 'layout' ) => 'carousel',
				],
			]
		);

		$this->add_control(
			'carousel_effect',
			[
				'label'              => esc_html__( 'Effect', 'powerpack-lite-for-elementor' ),
				'description'        => esc_html__( 'Sets transition effect', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => 'slide',
				'options'            => [
					'slide' => esc_html__( 'Slide', 'powerpack-lite-for-elementor' ),
					'fade'  => esc_html__( 'Fade', 'powerpack-lite-for-elementor' ),
				],
				'condition'          => [
					$this->get_control_id( 'layout' ) => 'carousel',
				],
			]
		);

		$slides_per_view = range( 1, 10 );
		$slides_per_view = array_combine( $slides_per_view, $slides_per_view );

		$this->add_responsive_control(
			'slides_to_scroll',
			[
				'type'               => Controls_Manager::SELECT,
				'label'              => esc_html__( 'Slides to Scroll', 'powerpack-lite-for-elementor' ),
				'description'        => esc_html__( 'Set how many slides are scrolled per swipe.', 'powerpack-lite-for-elementor' ),
				'options'            => $slides_per_view,
				'default'            => '1',
				'tablet_default'     => '1',
				'mobile_default'     => '1',
				'condition'          => [
					$this->get_control_id( 'layout' )          => 'carousel',
					$this->get_control_id( 'carousel_effect' ) => 'slide',
					$this->get_control_id( 'center_mode!' )    => 'yes',
				],
			]
		);

		$this->add_control(
			'animation_speed',
			[
				'label'              => esc_html__( 'Animation Speed', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::NUMBER,
				'default'            => 600,
				'condition'          => [
					$this->get_control_id( 'layout' ) => 'carousel',
				],
			]
		);

		$this->add_control(
			'arrows',
			[
				'label'              => esc_html__( 'Arrows', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::SWITCHER,
				'default'            => 'yes',
				'label_on'           => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'          => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value'       => 'yes',
				'condition'          => [
					$this->get_control_id( 'layout' ) => 'carousel',
				],
			]
		);

		$this->add_control(
			'dots',
			[
				'label'              => esc_html__( 'Dots', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::SWITCHER,
				'default'            => 'no',
				'label_on'           => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'          => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value'       => 'yes',
				'condition'          => [
					$this->get_control_id( 'layout' ) => 'carousel',
				],
			]
		);

		$this->add_control(
			'autoplay',
			[
				'label'              => esc_html__( 'Autoplay', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::SWITCHER,
				'default'            => 'yes',
				'label_on'           => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'          => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value'       => 'yes',
				'condition'          => [
					$this->get_control_id( 'layout' ) => 'carousel',
				],
			]
		);

		$this->add_control(
			'autoplay_speed',
			[
				'label'              => esc_html__( 'Autoplay Speed', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::NUMBER,
				'default'            => 3000,
				'condition'          => [
					$this->get_control_id( 'layout' )   => 'carousel',
					$this->get_control_id( 'autoplay' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'pause_on_hover',
			[
				'label'              => esc_html__( 'Pause on Hover', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::SWITCHER,
				'default'            => 'yes',
				'label_on'           => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'          => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value'       => 'yes',
				'condition'          => [
					$this->get_control_id( 'layout' )   => 'carousel',
					$this->get_control_id( 'autoplay' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'pause_on_interaction',
			[
				'label'        => esc_html__( 'Pause on Interaction', 'powerpack-lite-for-elementor' ),
				'description'  => esc_html__( 'Disables autoplay completely on first interaction with the carousel.', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'condition'    => [
					$this->get_control_id( 'layout' )   => 'carousel',
					$this->get_control_id( 'autoplay' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'infinite_loop',
			[
				'label'              => esc_html__( 'Infinite Loop', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::SWITCHER,
				'default'            => 'yes',
				'label_on'           => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'          => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value'       => 'yes',
				'condition'          => [
					$this->get_control_id( 'layout' ) => 'carousel',
				],
			]
		);

		$this->add_control(
			'adaptive_height',
			[
				'label'              => esc_html__( 'Adaptive Height', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::SWITCHER,
				'default'            => 'yes',
				'label_on'           => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'          => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value'       => 'yes',
				'condition'          => [
					$this->get_control_id( 'layout' ) => 'carousel',
				],
			]
		);

		$this->add_control(
			'center_mode',
			[
				'label'                 => esc_html__( 'Center Mode', 'powerpack-lite-for-elementor' ),
				'type'                  => Controls_Manager::SWITCHER,
				'default'               => '',
				'label_on'              => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'             => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value'          => 'yes',
			]
		);

		$this->add_control(
			'direction',
			[
				'label'              => esc_html__( 'Direction', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::CHOOSE,
				'label_block'        => false,
				'toggle'             => false,
				'options'            => [
					'left'  => [
						'title' => esc_html__( 'Left', 'powerpack-lite-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					],
					'right' => [
						'title' => esc_html__( 'Right', 'powerpack-lite-for-elementor' ),
						'icon'  => 'eicon-h-align-right',
					],
				],
				'default'            => 'left',
				'condition'          => [
					$this->get_control_id( 'layout' ) => 'carousel',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Register the filter section controls.
	 *
	 * @access public
	 */
	public function register_filter_section_controls() {

		$this->start_controls_section(
			'section_filters',
			[
				'label'     => esc_html__( 'Filters', 'powerpack-lite-for-elementor' ),
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => [
					'post_type!'                       => 'related',
					$this->get_control_id( 'layout!' ) => 'carousel',
				],
			]
		);

		$this->add_control(
			'show_filters',
			[
				'label'        => esc_html__( 'Show Filters', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'default'      => 'no',
				'condition'    => [
					'post_type!'                       => 'related',
					$this->get_control_id( 'layout!' ) => 'carousel',
				],
			]
		);

		$this->add_control(
			'show_filters_notice',
			[
				'label'           => '',
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => PP_Helper::get_pro_feature_notice(
					esc_html__( 'This feature is available in PowerPack Pro.', 'powerpack-lite-for-elementor' )
				),
				'content_classes' => 'upgrade-powerpack-notice elementor-panel-alert elementor-panel-alert-info',
				'condition'       => [
					'post_type!'                            => 'related',
					$this->get_control_id( 'layout!' )      => 'carousel',
					$this->get_control_id( 'show_filters' ) => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Content Tab: Search Form
	 *
	 * @since 1.4.11.0
	 * @access protected
	 */
	protected function register_search_controls() {

		$this->start_controls_section(
			'section_search_form',
			[
				'label'     => esc_html__( 'Search Form', 'powerpack-lite-for-elementor' ),
				'condition' => [
					$this->get_control_id( 'layout' ) => [ 'grid', 'masonry' ],
				],
			]
		);

		$this->add_control(
			'show_ajax_search_form',
			[
				'label'              => esc_html__( 'Show Search Form', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::SWITCHER,
				'default'            => '',
				'label_on'           => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'          => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value'       => 'yes',
				'condition'          => [
					$this->get_control_id( 'layout' ) => [ 'grid', 'masonry' ],
				],
			]
		);

		$this->add_control(
			'show_ajax_search_form_notice',
			[
				'label'           => '',
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => PP_Helper::get_pro_feature_notice(
					__( 'This feature is available in PowerPack Pro.', 'powerpack-lite-for-elementor' )
				),
				'content_classes' => 'upgrade-powerpack-notice elementor-panel-alert elementor-panel-alert-info',
				'condition'       => [
					$this->get_control_id( 'layout' )                => [ 'grid', 'masonry' ],
					$this->get_control_id( 'show_ajax_search_form' ) => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Register the terms controls.
	 *
	 * @access protected
	 */
	protected function register_terms_controls() {
		/**
		 * Content Tab: Post Terms
		 */
		$this->start_controls_section(
			'section_terms',
			[
				'label'     => esc_html__( 'Post Terms', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'post_terms',
			[
				'label'        => esc_html__( 'Show Post Terms', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
			]
		);

		$post_types = PP_Posts_Helper::get_post_types();

		foreach ( $post_types as $post_type_slug => $post_type_label ) {

			$taxonomy = PP_Posts_Helper::get_post_taxonomies( $post_type_slug );

			if ( ! empty( $taxonomy ) ) {

				$related_tax = [];

				// Get all taxonomy values under the taxonomy.
				foreach ( $taxonomy as $index => $tax ) {
					$related_tax[ $index ] = $tax->label;
				}

				// Add control for all taxonomies.
				$this->add_control(
					'tax_badge_' . $post_type_slug,
					[
						'label'     => esc_html__( 'Select Taxonomy', 'powerpack-lite-for-elementor' ),
						'type'      => Controls_Manager::SELECT2,
						'options'   => $related_tax,
						'multiple'  => true,
						'default'   => array_keys( $related_tax )[0],
						'condition' => [
							'post_type' => $post_type_slug,
							$this->get_control_id( 'post_terms' ) => 'yes',
						],
					]
				);
			}
		}

		$this->add_control(
			'max_terms',
			[
				'label'       => esc_html__( 'Max Terms to Show', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 1,
				'condition'   => [
					$this->get_control_id( 'post_terms' ) => 'yes',
				],
				'label_block' => false,
			]
		);

		$this->add_control(
			'post_taxonomy_link',
			[
				'label'        => esc_html__( 'Link to Taxonomy', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'condition'    => [
					$this->get_control_id( 'post_terms' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'post_terms_separator',
			[
				'label'     => esc_html__( 'Terms Separator', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => ',',
				'selectors' => [
					'{{WRAPPER}} .pp-post-terms > .pp-post-term:not(:last-child):after' => 'content: "{{UNIT}}";',
				],
				'condition' => [
					$this->get_control_id( 'post_terms' ) => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Content Tab: Image
	 */
	protected function register_image_controls() {
		$this->start_controls_section(
			'section_image',
			[
				'label'     => esc_html__( 'Image', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'show_thumbnail',
			[
				'label'        => esc_html__( 'Show Image', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
			]
		);

		$this->add_control(
			'thumbnail_link',
			[
				'label'        => esc_html__( 'Link to Post', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'condition'    => [
					$this->get_control_id( 'show_thumbnail' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'thumbnail_link_target',
			[
				'label' => esc_html__( 'Open in a New Tab', 'powerpack-lite-for-elementor' ),
				'type'  => Controls_Manager::SWITCHER,
				'condition' => [
					$this->get_control_id( 'show_thumbnail' ) => 'yes',
					$this->get_control_id( 'thumbnail_link' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'thumbnail_custom_height',
			[
				'label'        => esc_html__( 'Custom Height', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'ratio',
				'prefix_class' => 'pp-posts-thumbnail-',
				'condition'    => [
					$this->get_control_id( 'show_thumbnail' ) => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'thumbnail_ratio',
			[
				'label'          => esc_html__( 'Image Ratio', 'powerpack-lite-for-elementor' ),
				'type'           => Controls_Manager::SLIDER,
				'default'        => [
					'size' => 1,
				],
				'tablet_default' => [
					'size' => '',
				],
				'mobile_default' => [
					'size' => 1,
				],
				'range'          => [
					'px' => [
						'min'  => 0.1,
						'max'  => 2,
						'step' => 0.01,
					],
				],
				'selectors'      => [
					'{{WRAPPER}} .pp-posts-container .pp-post-thumbnail-wrap' => 'padding-bottom: calc( {{SIZE}} * 100% );',
				],
				'condition'      => [
					$this->get_control_id( 'show_thumbnail' ) => 'yes',
					$this->get_control_id( 'thumbnail_custom_height!' ) => '',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			[
				'name'      => 'thumbnail',
				'label'     => esc_html__( 'Image Size', 'powerpack-lite-for-elementor' ),
				'default'   => 'large',
				'exclude'   => [ 'custom' ],
				'condition' => [
					$this->get_control_id( 'show_thumbnail' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'thumbnail_location',
			[
				'label'     => esc_html__( 'Image Location', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => [
					'inside'  => esc_html__( 'Inside Content Container', 'powerpack-lite-for-elementor' ),
					'outside' => esc_html__( 'Outside Content Container', 'powerpack-lite-for-elementor' ),
				],
				'default'   => 'outside',
				'condition' => [
					$this->get_control_id( 'show_thumbnail' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'fallback_image',
			[
				'label'       => esc_html__( 'Fallback Image', 'powerpack-lite-for-elementor' ),
				'description' => esc_html__( 'If a featured image is not available in post, it will display the first image from the post or default image placeholder or a custom image. You can choose None to do not display the fallback image.', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => [
					'none'    => esc_html__( 'None', 'powerpack-lite-for-elementor' ),
					'default' => esc_html__( 'Default', 'powerpack-lite-for-elementor' ),
					'custom'  => esc_html__( 'Custom', 'powerpack-lite-for-elementor' ),
				],
				'default'     => 'default',
				'condition'   => [
					$this->get_control_id( 'show_thumbnail' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'fallback_image_custom',
			[
				'label'     => esc_html__( 'Fallback Image Custom', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::MEDIA,
				'dynamic'   => [
					'active' => true,
				],
				'condition' => [
					$this->get_control_id( 'show_thumbnail' ) => 'yes',
					$this->get_control_id( 'fallback_image' ) => 'custom',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Content Tab: Title
	 */
	protected function register_title_controls() {
		$this->start_controls_section(
			'section_post_title',
			[
				'label'     => esc_html__( 'Title', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'post_title',
			[
				'label'        => esc_html__( 'Post Title', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
			]
		);

		$this->add_control(
			'post_title_link',
			[
				'label'        => esc_html__( 'Link to Post', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'condition'    => [
					$this->get_control_id( 'post_title' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'post_title_link_target',
			[
				'label' => esc_html__( 'Open in a New Tab', 'powerpack-lite-for-elementor' ),
				'type'  => Controls_Manager::SWITCHER,
				'condition' => [
					$this->get_control_id( 'post_title' ) => 'yes',
					$this->get_control_id( 'post_title_link' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'title_html_tag',
			[
				'label'     => esc_html__( 'HTML Tag', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'h2',
				'options'   => [
					'h1'   => esc_html__( 'H1', 'powerpack-lite-for-elementor' ),
					'h2'   => esc_html__( 'H2', 'powerpack-lite-for-elementor' ),
					'h3'   => esc_html__( 'H3', 'powerpack-lite-for-elementor' ),
					'h4'   => esc_html__( 'H4', 'powerpack-lite-for-elementor' ),
					'h5'   => esc_html__( 'H5', 'powerpack-lite-for-elementor' ),
					'h6'   => esc_html__( 'H6', 'powerpack-lite-for-elementor' ),
					'div'  => esc_html__( 'div', 'powerpack-lite-for-elementor' ),
					'span' => esc_html__( 'span', 'powerpack-lite-for-elementor' ),
					'p'    => esc_html__( 'p', 'powerpack-lite-for-elementor' ),
				],
				'condition' => [
					$this->get_control_id( 'post_title' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'post_title_separator',
			[
				'label'        => esc_html__( 'Title Separator', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'condition'    => [
					$this->get_control_id( 'post_title' ) => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Content Tab: Excerpt
	 */
	protected function register_excerpt_controls() {
		$this->start_controls_section(
			'section_post_excerpt',
			[
				'label'     => esc_html__( 'Content', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'show_excerpt',
			[
				'label'        => esc_html__( 'Show Content', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
			]
		);

		$this->add_control(
			'content_type',
			[
				'label'     => esc_html__( 'Content Type', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'excerpt',
				'options'   => [
					'excerpt' => esc_html__( 'Excerpt', 'powerpack-lite-for-elementor' ),
					'content' => esc_html__( 'Limited Content', 'powerpack-lite-for-elementor' ),
					'full'    => esc_html__( 'Full Content', 'powerpack-lite-for-elementor' ),
				],
				'condition' => [
					$this->get_control_id( 'show_excerpt' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'excerpt_length',
			[
				'label'     => esc_html__( 'Excerpt Length', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 20,
				'min'       => 0,
				'step'      => 1,
				'condition' => [
					$this->get_control_id( 'show_excerpt' ) => 'yes',
					$this->get_control_id( 'content_type' ) => 'excerpt',
				],
			]
		);

		$this->add_control(
			'content_length',
			[
				'label'       => esc_html__( 'Content Length', 'powerpack-lite-for-elementor' ),
				'title'       => esc_html__( 'Words', 'powerpack-lite-for-elementor' ),
				'description' => esc_html__( 'Number of words to be displayed from the post content', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 30,
				'min'         => 0,
				'step'        => 1,
				'condition'   => [
					$this->get_control_id( 'show_excerpt' ) => 'yes',
					$this->get_control_id( 'content_type' ) => 'content',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Content Tab: Meta
	 */
	protected function register_meta_controls() {
		$this->start_controls_section(
			'section_post_meta',
			[
				'label'     => esc_html__( 'Meta', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'post_meta',
			[
				'label'        => esc_html__( 'Post Meta', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
			]
		);

		$this->add_control(
			'post_meta_separator',
			[
				'label'     => esc_html__( 'Post Meta Separator', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '-',
				'selectors' => [
					'{{WRAPPER}} .pp-post-meta .pp-meta-separator:not(:last-child):after' => 'content: "{{UNIT}}";',
				],
				'condition' => [
					$this->get_control_id( 'post_meta' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'heading_post_author',
			[
				'label'     => esc_html__( 'Post Author', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => [
					$this->get_control_id( 'post_meta' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'show_author',
			[
				'label'        => esc_html__( 'Show Post Author', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'condition'    => [
					$this->get_control_id( 'post_meta' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'author_link',
			[
				'label'        => esc_html__( 'Link to Author', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'condition'    => [
					$this->get_control_id( 'post_meta' )   => 'yes',
					$this->get_control_id( 'show_author' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'select_author_icon',
			[
				'label'            => esc_html__( 'Author Icon', 'powerpack-lite-for-elementor' ),
				'type'             => Controls_Manager::ICONS,
				'label_block'      => false,
				'fa4compatibility' => $this->get_control_id( 'author_icon' ),
				'skin'             => 'inline',
				'recommended'      => [
					'fa-solid' => [
						'user',
						'user-circle',
						'user-tie',
					],
					'fa-regular' => [
						'user',
						'user-circle',
					],
				],
				'condition'        => [
					$this->get_control_id( 'post_meta' )   => 'yes',
					$this->get_control_id( 'show_author' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'author_prefix',
			[
				'label'     => esc_html__( 'Prefix', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '',
				'condition' => [
					$this->get_control_id( 'post_meta' )   => 'yes',
					$this->get_control_id( 'show_author' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'heading_post_date',
			[
				'label'     => esc_html__( 'Post Date', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => [
					$this->get_control_id( 'post_meta' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'show_date',
			[
				'label'        => esc_html__( 'Show Post Date', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'condition'    => [
					$this->get_control_id( 'post_meta' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'date_link',
			[
				'label'        => esc_html__( 'Link to Post', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'condition'    => [
					$this->get_control_id( 'post_meta' ) => 'yes',
					$this->get_control_id( 'show_date' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'date_format',
			[
				'label'     => esc_html__( 'Date Type', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => [
					''         => esc_html__( 'Published Date', 'powerpack-lite-for-elementor' ),
					'ago'      => esc_html__( 'Time Ago', 'powerpack-lite-for-elementor' ),
					'modified' => esc_html__( 'Last Modified Date', 'powerpack-lite-for-elementor' ),
					'key'      => esc_html__( 'Custom Meta Key', 'powerpack-lite-for-elementor' ),
				],
				'default'   => '',
				'condition' => [
					$this->get_control_id( 'post_meta' ) => 'yes',
					$this->get_control_id( 'show_date' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'date_meta_key',
			[
				'label'       => esc_html__( 'Custom Meta Key', 'powerpack-lite-for-elementor' ),
				'description' => esc_html__( 'Display the post date stored in custom meta key. Protected keys, such as those starting with an underscore, are not available.', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => false,
				'default'     => '',
				'ai'          => [
					'active' => false,
				],
				'condition'   => [
					$this->get_control_id( 'post_meta' )   => 'yes',
					$this->get_control_id( 'show_date' )   => 'yes',
					$this->get_control_id( 'date_format' ) => 'key',
				],
			]
		);

		$this->add_control(
			'date_format_select',
			[
				'label'     => esc_html__( 'Date Format', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => [
					''       => esc_html__( 'Default', 'powerpack-lite-for-elementor' ),
					'F j, Y' => wp_date( 'F j, Y' ),
					'Y-m-d'  => wp_date( 'Y-m-d' ),
					'm/d/Y'  => wp_date( 'm/d/Y' ),
					'd/m/Y'  => wp_date( 'd/m/Y' ),
					'custom' => esc_html__( 'Custom', 'powerpack-lite-for-elementor' ),
				],
				'default'   => '',
				'condition' => [
					$this->get_control_id( 'post_meta' ) => 'yes',
					$this->get_control_id( 'show_date' ) => 'yes',
					$this->get_control_id( 'date_format' ) => [ '', 'modified', 'key' ],
				],
			]
		);

		$this->add_control(
			'date_custom_format',
			[
				'label'       => esc_html__( 'Custom Format', 'powerpack-lite-for-elementor' ),
				'description' => sprintf(
					/* translators: 1: Link opening tag, 2: 2: Link closing tag. */
					esc_html__( 'Refer to PHP date formats %1$shere%2$s', 'powerpack-lite-for-elementor' ),
					sprintf( '<a href="%s" target="_blank">', 'https://wordpress.org/support/article/formatting-date-and-time/' ),
					'</a>'
				),
				'type'        => Controls_Manager::TEXT,
				'label_block' => false,
				'default'     => get_option( 'date_format' ),
				'ai'          => [
					'active' => false,
				],
				'condition'   => [
					$this->get_control_id( 'post_meta' )   => 'yes',
					$this->get_control_id( 'show_date' )   => 'yes',
					$this->get_control_id( 'date_format' ) => [ '', 'modified', 'key' ],
					$this->get_control_id( 'date_format_select' ) => 'custom',
				],
			]
		);

		$this->add_control(
			'select_date_icon',
			[
				'label'            => esc_html__( 'Date Icon', 'powerpack-lite-for-elementor' ),
				'type'             => Controls_Manager::ICONS,
				'label_block'      => false,
				'fa4compatibility' => $this->get_control_id( 'date_icon' ),
				'skin'             => 'inline',
				'recommended'      => [
					'fa-solid' => [
						'calendar',
						'calendar-alt',
						'calendar-check',
					],
					'fa-regular' => [
						'calendar',
						'calendar-alt',
						'calendar-check',
					],
				],
				'condition'        => [
					$this->get_control_id( 'post_meta' ) => 'yes',
					$this->get_control_id( 'show_date' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'date_prefix',
			[
				'label'     => esc_html__( 'Prefix', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '',
				'condition' => [
					$this->get_control_id( 'post_meta' ) => 'yes',
					$this->get_control_id( 'show_date' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'heading_post_comments',
			[
				'label'     => esc_html__( 'Post Comments', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => [
					$this->get_control_id( 'post_meta' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'show_comments',
			[
				'label'        => esc_html__( 'Show Post Comments', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'condition'    => [
					$this->get_control_id( 'post_meta' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'hide_empty_comments',
			[
				'label'        => esc_html__( 'Hide if Empty', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'condition'    => [
					$this->get_control_id( 'post_meta' ) => 'yes',
					$this->get_control_id( 'show_comments' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'select_comments_icon',
			[
				'label'            => esc_html__( 'Comments Icon', 'powerpack-lite-for-elementor' ),
				'type'             => Controls_Manager::ICONS,
				'label_block'      => false,
				'fa4compatibility' => $this->get_control_id( 'comments_icon' ),
				'skin'             => 'inline',
				'recommended'      => [
					'fa-solid' => [
						'comment',
						'comment-alt',
						'comments',
						'comment-dots',
					],
					'fa-regular' => [
						'comment',
						'comment-alt',
						'comments',
						'comment-dots',
					],
				],
				'condition'        => [
					$this->get_control_id( 'post_meta' )     => 'yes',
					$this->get_control_id( 'show_comments' ) => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Register the button controls.
	 *
	 * @access protected
	 */
	protected function register_button_controls() {

		$this->start_controls_section(
			'section_button',
			[
				'label' => esc_html__( 'Read More Button', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'show_button',
			[
				'label'        => esc_html__( 'Show Button', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
			]
		);

		$this->add_control(
			'button_text',
			[
				'label'     => esc_html__( 'Button Text', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'dynamic'   => [
					'active' => true,
				],
				'default'   => esc_html__( 'Read More', 'powerpack-lite-for-elementor' ),
				'condition' => [
					$this->get_control_id( 'show_button' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'select_button_icon',
			[
				'label'            => esc_html__( 'Button Icon', 'powerpack-lite-for-elementor' ),
				'type'             => Controls_Manager::ICONS,
				'fa4compatibility' => $this->get_control_id( 'button_icon' ),
				'condition'        => [
					$this->get_control_id( 'show_button' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'button_icon_position',
			[
				'label'     => esc_html__( 'Icon Position', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'after',
				'options'   => [
					'after'  => esc_html__( 'After', 'powerpack-lite-for-elementor' ),
					'before' => esc_html__( 'Before', 'powerpack-lite-for-elementor' ),
				],
				'condition' => [
					$this->get_control_id( 'show_button' ) => 'yes',
					$this->get_control_id( 'select_button_icon[value]!' ) => '',
				],
			]
		);

		$this->add_control(
			'button_alignment',
			[
				'label'       => esc_html__( 'Automatically Align Buttons', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::SWITCHER,
				'label_on'    => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'   => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'default'     => '',
				'render_type' => 'template',
				'condition'   => [
					$this->get_control_id( 'layout!' ) => 'masonry',
					$this->get_control_id( 'show_button' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'button_link_target',
			[
				'label'     => esc_html__( 'Open in a New Tab', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SWITCHER,
				'condition' => [
					$this->get_control_id( 'show_button' ) => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Register the pagination controls.
	 *
	 * @access public
	 */
	public function register_pagination_controls() {
		$this->start_controls_section(
			'section_pagination',
			[
				'label'     => esc_html__( 'Pagination', 'powerpack-lite-for-elementor' ),
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
				],
			]
		);

		$this->add_control(
			'pagination_type',
			[
				'label'     => esc_html__( 'Pagination', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'none',
				'options'   => [
					'none'                  => esc_html__( 'None', 'powerpack-lite-for-elementor' ),
					'numbers'               => esc_html__( 'Numbers', 'powerpack-lite-for-elementor' ),
					'numbers_and_prev_next' => esc_html__( 'Numbers', 'powerpack-lite-for-elementor' ) . ' + ' . esc_html__( 'Previous/Next', 'powerpack-lite-for-elementor' ),
					'load_more'             => esc_html__( 'Load More Button', 'powerpack-lite-for-elementor' ),
					'infinite'              => esc_html__( 'Infinite', 'powerpack-lite-for-elementor' ),
				],
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
				],
			]
		);

		$this->add_control(
			'pagination_notice',
			[
				'label'           => '',
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => PP_Helper::get_pro_feature_notice(
					__( 'This pagination option is available in PowerPack Pro.', 'powerpack-lite-for-elementor' )
				),
				'content_classes' => 'upgrade-powerpack-notice elementor-panel-alert elementor-panel-alert-info',
				'condition'       => [
					$this->get_control_id( 'layout!' )       => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [
						'load_more',
						'infinite',
					],
				],
			]
		);

		$this->add_control(
			'pagination_position',
			[
				'label'     => esc_html__( 'Pagination Position', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'bottom',
				'options'   => [
					'top'        => esc_html__( 'Top', 'powerpack-lite-for-elementor' ),
					'bottom'     => esc_html__( 'Bottom', 'powerpack-lite-for-elementor' ),
					'top-bottom' => esc_html__( 'Top', 'powerpack-lite-for-elementor' ) . ' + ' . esc_html__( 'Bottom', 'powerpack-lite-for-elementor' ),
				],
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [
						'numbers',
						'numbers_and_prev_next',
					],
				],
			]
		);

		$this->add_control(
			'pagination_ajax',
			[
				'label'     => esc_html__( 'Ajax Pagination', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [
						'numbers',
						'numbers_and_prev_next',
					],
				],
			]
		);

		$this->add_control(
			'pagination_page_limit',
			[
				'label'     => esc_html__( 'Page Limit', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 5,
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [
						'numbers',
						'numbers_and_prev_next',
					],
				],
			]
		);

		$this->add_control(
			'pagination_numbers_shorten',
			[
				'label'     => esc_html__( 'Shorten', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => '',
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [
						'numbers',
						'numbers_and_prev_next',
					],
				],
			]
		);

		$this->add_control(
			'pagination_prev_label',
			[
				'label'     => esc_html__( 'Previous Label', 'powerpack-lite-for-elementor' ),
				'default'   => esc_html__( '&laquo; Previous', 'powerpack-lite-for-elementor' ),
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => 'numbers_and_prev_next',
				],
			]
		);

		$this->add_control(
			'pagination_next_label',
			[
				'label'     => esc_html__( 'Next Label', 'powerpack-lite-for-elementor' ),
				'default'   => esc_html__( 'Next &raquo;', 'powerpack-lite-for-elementor' ),
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => 'numbers_and_prev_next',
				],
			]
		);

		$this->add_control(
			'pagination_align',
			[
				'label'     => esc_html__( 'Alignment', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => [
					'left'   => [
						'title' => esc_html__( 'Left', 'powerpack-lite-for-elementor' ),
						'icon'  => 'fa fa-align-left',
					],
					'center' => [
						'title' => esc_html__( 'Center', 'powerpack-lite-for-elementor' ),
						'icon'  => 'fa fa-align-center',
					],
					'right'  => [
						'title' => esc_html__( 'Right', 'powerpack-lite-for-elementor' ),
						'icon'  => 'fa fa-align-right',
					],
				],
				'default'   => 'center',
				'selectors' => [
					'{{WRAPPER}} .pp-posts-pagination-wrap' => 'text-align: {{VALUE}};',
				],
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [
						'numbers',
						'numbers_and_prev_next',
					],
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Content Tab: Order
	 *
	 * @since 1.4.11.0
	 * @access protected
	 */
	protected function register_content_order() {

		$this->start_controls_section(
			'section_order',
			[
				'label'     => esc_html__( 'Order', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'content_parts_order_heading',
			[
				'label' => esc_html__( 'Content Parts', 'powerpack-lite-for-elementor' ),
				'type'  => Controls_Manager::HEADING,
			]
		);

		$this->add_control(
			'thumbnail_order',
			[
				'label'     => esc_html__( 'Thumbnail', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 1,
				'min'       => 1,
				'max'       => 10,
				'step'      => 1,
				'condition' => [
					$this->get_control_id( 'show_thumbnail' ) => 'yes',
					$this->get_control_id( 'thumbnail_location' ) => 'inside',
				],
			]
		);

		$this->add_control(
			'terms_order',
			[
				'label'     => esc_html__( 'Terms', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 1,
				'min'       => 1,
				'max'       => 10,
				'step'      => 1,
				'condition' => [
					$this->get_control_id( 'post_terms' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'title_order',
			[
				'label'     => esc_html__( 'Title', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 1,
				'min'       => 1,
				'max'       => 10,
				'step'      => 1,
				'condition' => [
					$this->get_control_id( 'post_title' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'meta_order',
			[
				'label'     => esc_html__( 'Meta', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 1,
				'min'       => 1,
				'max'       => 10,
				'step'      => 1,
				'condition' => [
					$this->get_control_id( 'post_meta' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'excerpt_order',
			[
				'label'     => esc_html__( 'Excerpt', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 1,
				'min'       => 1,
				'max'       => 10,
				'step'      => 1,
				'condition' => [
					$this->get_control_id( 'show_excerpt' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'button_order',
			[
				'label'     => esc_html__( 'Read More Button', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 1,
				'min'       => 1,
				'max'       => 10,
				'step'      => 1,
				'condition' => [
					$this->get_control_id( 'show_button' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'meta_order_heading',
			[
				'label'     => esc_html__( 'Post Meta', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => [
					$this->get_control_id( 'post_meta' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'author_order',
			[
				'label'     => esc_html__( 'Author', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 1,
				'min'       => 1,
				'max'       => 10,
				'step'      => 1,
				'condition' => [
					$this->get_control_id( 'post_meta' )   => 'yes',
					$this->get_control_id( 'show_author' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'date_order',
			[
				'label'     => esc_html__( 'Date', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 1,
				'min'       => 1,
				'max'       => 10,
				'step'      => 1,
				'condition' => [
					$this->get_control_id( 'post_meta' ) => 'yes',
					$this->get_control_id( 'show_date' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'comments_order',
			[
				'label'     => esc_html__( 'Comments', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 1,
				'min'       => 1,
				'max'       => 10,
				'step'      => 1,
				'condition' => [
					$this->get_control_id( 'post_meta' ) => 'yes',
					$this->get_control_id( 'show_comments' ) => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	/*-----------------------------------------------------------------------------------*/
	/*	STYLE TAB
	/*-----------------------------------------------------------------------------------*/

	/**
	 * Style Tab: Layout
	 */
	protected function register_style_layout_controls() {

		$this->start_controls_section(
			'section_layout_style',
			[
				'label' => esc_html__( 'Layout', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'posts_horizontal_spacing',
			[
				'label'      => esc_html__( 'Column Spacing', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 100,
					],
				],
				'default'    => [
					'size' => 25,
				],
				'selectors'  => [
					'{{WRAPPER}}' => '--grid-column-gap: {{SIZE}}{{UNIT}}',
				],
			]
		);

		$this->add_responsive_control(
			'posts_vertical_spacing',
			[
				'label'      => esc_html__( 'Row Spacing', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 100,
					],
				],
				'default'    => [
					'size' => 25,
				],
				'selectors'  => [
					'{{WRAPPER}}' => '--grid-row-gap: {{SIZE}}{{UNIT}}',
				],
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style Tab: Box
	 */
	protected function register_style_box_controls() {
		$this->start_controls_section(
			'section_post_box_style',
			[
				'label' => esc_html__( 'Box', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->start_controls_tabs( 'tabs_post_box_style' );

		$this->start_controls_tab(
			'tab_post_box_normal',
			[
				'label' => esc_html__( 'Normal', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'post_box_bg',
			[
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-post' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'        => 'post_box_border',
				'label'       => esc_html__( 'Border', 'powerpack-lite-for-elementor' ),
				'selector'    => '{{WRAPPER}} .pp-post',
			]
		);

		$this->add_responsive_control(
			'post_box_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-post' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'post_box_padding',
			[
				'label'      => esc_html__( 'Padding', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-post' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'post_box_shadow',
				'selector' => '{{WRAPPER}} .pp-post',
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_post_box_hover',
			[
				'label' => esc_html__( 'Hover', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'post_box_bg_hover',
			[
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-post:hover' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'post_box_border_color_hover',
			[
				'label'     => esc_html__( 'Border Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-post:hover' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'post_box_shadow_hover',
				'selector' => '{{WRAPPER}} .pp-post:hover',
			]
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * Style Tab: Content Container
	 */
	protected function register_style_content_controls() {
		$this->start_controls_section(
			'section_post_content_style',
			[
				'label' => esc_html__( 'Content Container', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'post_content_align',
			[
				'label'       => esc_html__( 'Alignment', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::CHOOSE,
				'label_block' => false,
				'options'     => [
					'left'   => [
						'title' => esc_html__( 'Left', 'powerpack-lite-for-elementor' ),
						'icon'  => 'eicon-text-align-left',
					],
					'center' => [
						'title' => esc_html__( 'Center', 'powerpack-lite-for-elementor' ),
						'icon'  => 'eicon-text-align-center',
					],
					'right'  => [
						'title' => esc_html__( 'Right', 'powerpack-lite-for-elementor' ),
						'icon'  => 'eicon-text-align-right',
					],
				],
				'default'     => '',
				'selectors'   => [
					'{{WRAPPER}} .pp-post-content-wrap' => 'text-align: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'post_content_bg',
			[
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-post-content-wrap' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'post_content_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-post-content-wrap' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'post_content_padding',
			[
				'label'      => esc_html__( 'Padding', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-post-content-wrap' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style Tab: Image
	 */
	protected function register_style_image_controls() {
		$this->start_controls_section(
			'section_image_style',
			[
				'label'     => esc_html__( 'Image', 'powerpack-lite-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					$this->get_control_id( 'show_thumbnail' ) => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'img_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-post-thumbnail, {{WRAPPER}} .pp-post-thumbnail img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition'  => [
					$this->get_control_id( 'show_thumbnail' ) => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'image_spacing',
			[
				'label'      => esc_html__( 'Spacing', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'max' => 100,
					],
				],
				'default'    => [
					'size' => 20,
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-post-thumbnail' => 'margin-bottom: {{SIZE}}{{UNIT}}',
				],
				'condition'  => [
					$this->get_control_id( 'show_thumbnail' ) => 'yes',
				],
			]
		);

		$this->start_controls_tabs( 'thumbnail_effects_tabs' );

		$this->start_controls_tab(
			'normal',
			[
				'label'     => esc_html__( 'Normal', 'powerpack-lite-for-elementor' ),
				'condition' => [
					$this->get_control_id( 'show_thumbnail' ) => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'image_box_shadow',
				'selector' => '{{WRAPPER}} .pp-post-thumbnail img',
				'condition' => [
					$this->get_control_id( 'show_thumbnail' ) => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Css_Filter::get_type(),
			[
				'name'      => 'thumbnail_filters',
				'selector'  => '{{WRAPPER}} .pp-post-thumbnail img',
				'condition' => [
					$this->get_control_id( 'show_thumbnail' ) => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Transition::get_type(),
			[
				'name'      => 'image_transition',
				'selector'  => '{{WRAPPER}} .pp-post-thumbnail img',
				'separator' => '',
				'condition' => [
					$this->get_control_id( 'show_thumbnail' ) => 'yes',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'hover',
			[
				'label'     => esc_html__( 'Hover', 'powerpack-lite-for-elementor' ),
				'condition' => [
					$this->get_control_id( 'show_thumbnail' ) => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'      => 'image_box_shadow_hover',
				'selector'  => '{{WRAPPER}} .pp-post:hover .pp-post-thumbnail img',
				'condition' => [
					$this->get_control_id( 'show_thumbnail' ) => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Css_Filter::get_type(),
			[
				'name'      => 'thumbnail_hover_filters',
				'selector'  => '{{WRAPPER}} .pp-post:hover .pp-post-thumbnail img',
				'condition' => [
					$this->get_control_id( 'show_thumbnail' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'thumbnail_hover_animation',
			[
				'label' => esc_html__( 'Hover Animation', 'powerpack-lite-for-elementor' ),
				'type' => Controls_Manager::HOVER_ANIMATION,
				'condition' => [
					$this->get_control_id( 'show_thumbnail' ) => 'yes',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * Style Tab: Title
	 */
	protected function register_style_title_controls() {
		$this->start_controls_section(
			'section_title_style',
			[
				'label'     => esc_html__( 'Title', 'powerpack-lite-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					$this->get_control_id( 'post_title' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'title_color',
			[
				'label'     => esc_html__( 'Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => [
					'default' => Global_Colors::COLOR_SECONDARY,
				],
				'selectors' => [
					'{{WRAPPER}} .pp-post-title, {{WRAPPER}} .pp-post-title a' => 'color: {{VALUE}}',
				],
				'condition' => [
					$this->get_control_id( 'post_title' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'title_color_hover',
			[
				'label'     => esc_html__( 'Hover Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => [
					'default' => Global_Colors::COLOR_SECONDARY,
				],
				'selectors' => [
					'{{WRAPPER}} .pp-post-title a:hover' => 'color: {{VALUE}}',
				],
				'condition' => [
					$this->get_control_id( 'post_title' ) => 'yes',
					$this->get_control_id( 'post_title_link' ) => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'      => 'title_typography',
				'label'     => esc_html__( 'Typography', 'powerpack-lite-for-elementor' ),
				'global'    => [
					'default' => Global_Typography::TYPOGRAPHY_PRIMARY,
				],
				'selector'  => '{{WRAPPER}} .pp-post-title',
				'condition' => [
					$this->get_control_id( 'post_title' ) => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Text_Shadow::get_type(),
			[
				'name'      => 'title_text_shadow',
				'selector'  => '{{WRAPPER}} .pp-post-title',
				'condition' => [
					$this->get_control_id( 'post_title' ) => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'title_margin_bottom',
			[
				'label'      => esc_html__( 'Bottom Spacing', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 50,
						'step' => 1,
					],
				],
				'default'    => [
					'size' => 10,
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-post-title' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
				'condition'  => [
					$this->get_control_id( 'post_title' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'title_separator_heading',
			[
				'label'     => esc_html__( 'Separator', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => [
					$this->get_control_id( 'post_title' ) => 'yes',
					$this->get_control_id( 'post_title_separator' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'title_separator_align',
			[
				'label'       => esc_html__( 'Alignment', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::CHOOSE,
				'label_block' => false,
				'options'     => [
					'flex-start'   => [
						'title' => esc_html__( 'Left', 'powerpack-lite-for-elementor' ),
						'icon'  => 'eicon-text-align-left',
					],
					'center' => [
						'title' => esc_html__( 'Center', 'powerpack-lite-for-elementor' ),
						'icon'  => 'eicon-text-align-center',
					],
					'flex-end'  => [
						'title' => esc_html__( 'Right', 'powerpack-lite-for-elementor' ),
						'icon'  => 'eicon-text-align-right',
					],
				],
				'default'     => '',
				'selectors'   => [
					'{{WRAPPER}} .pp-post-separator-wrap' => 'justify-content: {{VALUE}};',
				],
				'condition' => [
					$this->get_control_id( 'post_title' ) => 'yes',
					$this->get_control_id( 'post_title_separator' ) => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name'      => 'title_separator_background',
				'types'     => [ 'classic', 'gradient' ],
				'selector'  => '{{WRAPPER}} .pp-post-separator',
				'exclude'   => [
					'image',
				],
				'condition' => [
					$this->get_control_id( 'post_title' ) => 'yes',
					$this->get_control_id( 'post_title_separator' ) => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'title_separator_height',
			[
				'label'      => esc_html__( 'Separator Height', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'default'    => [
					'unit' => 'px',
					'size' => 1,
				],
				'range'      => [
					'px' => [
						'min'  => 1,
						'max'  => 20,
						'step' => 1,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-post-separator' => 'height: {{SIZE}}{{UNIT}};',
				],
				'condition'  => [
					$this->get_control_id( 'post_title' ) => 'yes',
					$this->get_control_id( 'post_title_separator' ) => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'title_separator_width',
			[
				'label'      => esc_html__( 'Separator Width', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'default'    => [
					'unit' => '%',
					'size' => 100,
				],
				'range'      => [
					'%'  => [
						'min'  => 1,
						'max'  => 100,
						'step' => 1,
					],
					'px' => [
						'min'  => 10,
						'max'  => 200,
						'step' => 1,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-post-separator' => 'width: {{SIZE}}{{UNIT}};',
				],
				'condition'  => [
					$this->get_control_id( 'post_title' ) => 'yes',
					$this->get_control_id( 'post_title_separator' ) => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'title_separator_margin_bottom',
			[
				'label'      => esc_html__( 'Spacing', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'default'    => [
					'size' => 15,
				],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 50,
						'step' => 1,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-post-separator-wrap' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
				'condition'  => [
					$this->get_control_id( 'post_title' ) => 'yes',
					$this->get_control_id( 'post_title_separator' ) => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style Tab: Post Terms
	 */
	protected function register_style_terms_controls() {
		$this->start_controls_section(
			'section_terms_style',
			[
				'label'     => esc_html__( 'Post Terms', 'powerpack-lite-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					$this->get_control_id( 'post_terms' ) => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'      => 'terms_typography',
				'label'     => esc_html__( 'Typography', 'powerpack-lite-for-elementor' ),
				'global'    => [
					'default' => Global_Typography::TYPOGRAPHY_SECONDARY,
				],
				'selector'  => '{{WRAPPER}} .pp-post-terms',
				'condition' => [
					$this->get_control_id( 'post_terms' ) => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'terms_margin_bottom',
			[
				'label'      => esc_html__( 'Bottom Spacing', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'default'    => [
					'size' => 10,
				],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 50,
						'step' => 1,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-post-terms-wrap' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
				'condition'  => [
					$this->get_control_id( 'post_terms' ) => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'terms_gap',
			[
				'label'      => esc_html__( 'Terms Gap', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'default'    => [
					'size' => 5,
				],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 30,
						'step' => 1,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-post-terms .pp-post-term:not(:last-child)' => 'margin-inline-end: {{SIZE}}{{UNIT}};',
				],
				'condition'  => [
					$this->get_control_id( 'post_terms' ) => 'yes',
				],
			]
		);

		$this->start_controls_tabs( 'terms_style_tabs' );

		$this->start_controls_tab(
			'terms_style_normal',
			[
				'label' => esc_html__( 'Normal', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'terms_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-post-terms' => 'background: {{VALUE}}',
				],
				'condition' => [
					$this->get_control_id( 'post_terms' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'terms_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-post-terms' => 'color: {{VALUE}}',
				],
				'condition' => [
					$this->get_control_id( 'post_terms' ) => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'terms_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-post-terms' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition'  => [
					$this->get_control_id( 'post_terms' ) => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'terms_padding',
			[
				'label'      => esc_html__( 'Padding', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-post-terms' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition'  => [
					$this->get_control_id( 'post_terms' ) => 'yes',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'terms_style_hover',
			[
				'label' => esc_html__( 'Hover', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'terms_bg_color_hover',
			[
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-post-terms:hover' => 'background: {{VALUE}}',
				],
				'condition' => [
					$this->get_control_id( 'post_terms' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'terms_text_color_hover',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-post-terms a:hover' => 'color: {{VALUE}}',
				],
				'condition' => [
					$this->get_control_id( 'post_terms' ) => 'yes',
				],
			]
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * Style Tab: Content
	 */
	protected function register_style_excerpt_controls() {
		$this->start_controls_section(
			'section_excerpt_style',
			[
				'label'     => esc_html__( 'Content', 'powerpack-lite-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					$this->get_control_id( 'show_excerpt' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'excerpt_color',
			[
				'label'     => esc_html__( 'Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => [
					'default' => Global_Colors::COLOR_SECONDARY,
				],
				'selectors' => [
					'{{WRAPPER}} .pp-post-excerpt' => 'color: {{VALUE}}',
				],
				'condition' => [
					$this->get_control_id( 'show_excerpt' ) => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'      => 'excerpt_typography',
				'label'     => esc_html__( 'Typography', 'powerpack-lite-for-elementor' ),
				'global'    => [
					'default' => Global_Typography::TYPOGRAPHY_TEXT,
				],
				'selector'  => '{{WRAPPER}} .pp-post-excerpt',
				'condition' => [
					$this->get_control_id( 'show_excerpt' ) => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'excerpt_margin_bottom',
			[
				'label'      => esc_html__( 'Bottom Spacing', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 50,
						'step' => 1,
					],
				],
				'default'    => [
					'size' => 20,
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-post-excerpt' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
				'condition'  => [
					$this->get_control_id( 'show_excerpt' ) => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style Tab: Meta
	 */
	protected function register_style_meta_controls() {

		$this->start_controls_section(
			'section_meta_style',
			[
				'label'     => esc_html__( 'Meta', 'powerpack-lite-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					$this->get_control_id( 'post_meta' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'meta_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-post-meta' => 'color: {{VALUE}}',
				],
				'condition' => [
					$this->get_control_id( 'post_meta' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'meta_links_color',
			[
				'label'     => esc_html__( 'Links Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-post-meta a' => 'color: {{VALUE}}',
				],
				'condition' => [
					$this->get_control_id( 'post_meta' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'meta_links_color_hover',
			[
				'label'     => esc_html__( 'Links Hover Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-post-meta a:hover' => 'color: {{VALUE}}',
				],
				'condition' => [
					$this->get_control_id( 'post_meta' ) => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'      => 'meta_typography',
				'label'     => esc_html__( 'Typography', 'powerpack-lite-for-elementor' ),
				'global'    => [
					'default' => Global_Typography::TYPOGRAPHY_SECONDARY,
				],
				'selector'  => '{{WRAPPER}} .pp-post-meta, {{WRAPPER}} .pp-post-meta a',
				'condition' => [
					$this->get_control_id( 'post_meta' ) => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'meta_items_spacing',
			[
				'label'      => esc_html__( 'Meta Items Spacing', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 50,
						'step' => 1,
					],
				],
				'default'    => [
					'size' => 5,
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-post-meta .pp-meta-separator:not(:last-child)' => 'margin-left: calc({{SIZE}}{{UNIT}} / 2); margin-right: calc({{SIZE}}{{UNIT}} / 2);',
				],
				'condition'  => [
					$this->get_control_id( 'post_meta' ) => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'meta_margin_bottom',
			[
				'label'      => esc_html__( 'Bottom Spacing', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 50,
						'step' => 1,
					],
				],
				'default'    => [
					'size' => 20,
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-post-meta' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
				'condition'  => [
					$this->get_control_id( 'post_meta' ) => 'yes',
				],
			]
		);

		$this->end_controls_section();

	}

	/**
	 * Style Tab: Button
	 */
	protected function register_style_button_controls() {

		$this->start_controls_section(
			'section_button_style',
			[
				'label'     => esc_html__( 'Read More Button', 'powerpack-lite-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					$this->get_control_id( 'show_button' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'button_size',
			[
				'label'     => esc_html__( 'Size', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'sm',
				'options'   => [
					'xs' => esc_html__( 'Extra Small', 'powerpack-lite-for-elementor' ),
					'sm' => esc_html__( 'Small', 'powerpack-lite-for-elementor' ),
					'md' => esc_html__( 'Medium', 'powerpack-lite-for-elementor' ),
					'lg' => esc_html__( 'Large', 'powerpack-lite-for-elementor' ),
					'xl' => esc_html__( 'Extra Large', 'powerpack-lite-for-elementor' ),
				],
				'condition' => [
					$this->get_control_id( 'show_button' ) => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'      => 'button_typography',
				'label'     => esc_html__( 'Typography', 'powerpack-lite-for-elementor' ),
				'global'    => [
					'default' => Global_Typography::TYPOGRAPHY_ACCENT,
				],
				'selector'  => '{{WRAPPER}} .pp-posts-button',
				'condition' => [
					$this->get_control_id( 'show_button' ) => 'yes',
				],
			]
		);

		$this->start_controls_tabs( 'tabs_button_style' );

		$this->start_controls_tab(
			'tab_button_normal',
			[
				'label'     => esc_html__( 'Normal', 'powerpack-lite-for-elementor' ),
				'condition' => [
					$this->get_control_id( 'show_button' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'button_bg_color_normal',
			[
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => [
					'default' => Global_Colors::COLOR_ACCENT,
				],
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-posts-button' => 'background-color: {{VALUE}}',
				],
				'condition' => [
					$this->get_control_id( 'show_button' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'button_text_color_normal',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-posts-button' => 'color: {{VALUE}}',
				],
				'condition' => [
					$this->get_control_id( 'show_button' ) => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'        => 'button_border_normal',
				'label'       => esc_html__( 'Border', 'powerpack-lite-for-elementor' ),
				'selector'    => '{{WRAPPER}} .pp-posts-button',
				'condition'   => [
					$this->get_control_id( 'show_button' ) => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'button_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-posts-button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition'  => [
					$this->get_control_id( 'show_button' ) => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'button_margin',
			[
				'label'      => esc_html__( 'Margin', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-posts-button' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition'  => [
					$this->get_control_id( 'show_button' ) => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'button_padding',
			[
				'label'      => esc_html__( 'Padding', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-posts-button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition'  => [
					$this->get_control_id( 'show_button' ) => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'      => 'button_box_shadow',
				'selector'  => '{{WRAPPER}} .pp-posts-button',
				'condition' => [
					$this->get_control_id( 'show_button' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'read_more_button_icon_style_heading',
			[
				'label'     => esc_html__( 'Button Icon', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => [
					$this->get_control_id( 'show_button' ) => 'yes',
					$this->get_control_id( 'select_button_icon[value]!' ) => '',
				],
			]
		);

		$this->add_control(
			'button_icon_spacing',
			[
				'label'      => esc_html__( 'Icon Spacing', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'max' => 50,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .elementor-align-icon-right' => 'margin-left: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .elementor-align-icon-left' => 'margin-right: {{SIZE}}{{UNIT}};',
				],
				'condition'  => [
					$this->get_control_id( 'show_button' ) => 'yes',
					$this->get_control_id( 'select_button_icon[value]!' ) => '',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_button_hover',
			[
				'label'     => esc_html__( 'Hover', 'powerpack-lite-for-elementor' ),
				'condition' => [
					$this->get_control_id( 'show_button' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'button_bg_color_hover',
			[
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-posts-button:hover' => 'background-color: {{VALUE}}',
				],
				'condition' => [
					$this->get_control_id( 'show_button' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'button_text_color_hover',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-posts-button:hover' => 'color: {{VALUE}}',
				],
				'condition' => [
					$this->get_control_id( 'show_button' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'button_border_color_hover',
			[
				'label'     => esc_html__( 'Border Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-posts-button:hover' => 'border-color: {{VALUE}}',
				],
				'condition' => [
					$this->get_control_id( 'show_button' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'button_animation',
			[
				'label'     => esc_html__( 'Animation', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HOVER_ANIMATION,
				'condition' => [
					$this->get_control_id( 'show_button' ) => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'      => 'button_box_shadow_hover',
				'selector'  => '{{WRAPPER}} .pp-posts-button:hover',
				'condition' => [
					$this->get_control_id( 'show_button' ) => 'yes',
				],
			]
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * Register the arrows style controls.
	 *
	 * @access public
	 */
	public function register_style_arrows_controls() {
		$this->start_controls_section(
			'section_arrows_style',
			[
				'label'     => esc_html__( 'Arrows', 'powerpack-lite-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'arrows' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'select_arrow',
			[
				'label'                  => esc_html__( 'Choose Arrow', 'powerpack-lite-for-elementor' ),
				'type'                   => Controls_Manager::ICONS,
				'fa4compatibility'       => 'arrow',
				'label_block'            => false,
				'default'                => [
					'value'   => 'fas fa-angle-right',
					'library' => 'fa-solid',
				],
				'skin'                   => 'inline',
				'exclude_inline_options' => 'svg',
				'recommended'            => [
					'fa-regular' => [
						'arrow-alt-circle-right',
						'caret-square-right',
						'hand-point-right',
					],
					'fa-solid'   => [
						'angle-right',
						'angle-double-right',
						'chevron-right',
						'chevron-circle-right',
						'arrow-right',
						'long-arrow-alt-right',
						'caret-right',
						'caret-square-right',
						'arrow-circle-right',
						'arrow-alt-circle-right',
						'toggle-right',
						'hand-point-right',
					],
				],
				'condition'          => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'arrows' ) => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'arrows_size',
			[
				'label'      => esc_html__( 'Arrows Size', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'default'    => [ 'size' => '22' ],
				'range'      => [
					'px' => [
						'min'  => 15,
						'max'  => 100,
						'step' => 1,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-slider-arrow' => 'font-size: {{SIZE}}{{UNIT}}; line-height: {{SIZE}}{{UNIT}};',
				],
				'condition'  => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'arrows' ) => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'arrows_position',
			[
				'label'      => esc_html__( 'Align Arrows', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min'  => -100,
						'max'  => 50,
						'step' => 1,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .elementor-swiper-button-next' => 'right: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .elementor-swiper-button-prev' => 'left: {{SIZE}}{{UNIT}};',
				],
				'condition'  => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'arrows' ) => 'yes',
				],
			]
		);

		$this->start_controls_tabs( 'tabs_arrows_style' );

		$this->start_controls_tab(
			'tab_arrows_normal',
			[
				'label'     => esc_html__( 'Normal', 'powerpack-lite-for-elementor' ),
				'condition' => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'arrows' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'arrows_bg_color_normal',
			[
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-slider-arrow' => 'background-color: {{VALUE}};',
				],
				'condition' => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'arrows' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'arrows_color_normal',
			[
				'label'     => esc_html__( 'Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-slider-arrow' => 'color: {{VALUE}};',
				],
				'condition' => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'arrows' ) => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'        => 'arrows_border_normal',
				'label'       => esc_html__( 'Border', 'powerpack-lite-for-elementor' ),
				'selector'    => '{{WRAPPER}} .pp-slider-arrow',
				'condition'   => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'arrows' ) => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'arrows_border_radius_normal',
			[
				'label'      => esc_html__( 'Border Radius', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-slider-arrow' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition'  => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'arrows' ) => 'yes',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_arrows_hover',
			[
				'label'     => esc_html__( 'Hover', 'powerpack-lite-for-elementor' ),
				'condition' => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'arrows' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'arrows_bg_color_hover',
			[
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-slider-arrow:hover' => 'background-color: {{VALUE}};',
				],
				'condition' => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'arrows' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'arrows_color_hover',
			[
				'label'     => esc_html__( 'Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-slider-arrow:hover' => 'color: {{VALUE}};',
				],
				'condition' => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'arrows' ) => 'yes',
				],
			]
		);

		$this->add_control(
			'arrows_border_color_hover',
			[
				'label'     => esc_html__( 'Border Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-slider-arrow:hover' => 'border-color: {{VALUE}};',
				],
				'condition' => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'arrows' ) => 'yes',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'arrows_padding',
			[
				'label'      => esc_html__( 'Padding', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-slider-arrow' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'separator'  => 'before',
				'condition'  => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'arrows' ) => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Register the dots style controls.
	 *
	 * @access public
	 */
	public function register_style_dots_controls() {
		$this->start_controls_section(
			'section_dots_style',
			[
				'label'     => esc_html__( 'Dots', 'powerpack-lite-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'dots' )   => 'yes',
				],
			]
		);

		$this->add_control(
			'dots_position',
			[
				'label'                 => esc_html__( 'Position', 'powerpack-lite-for-elementor' ),
				'type'                  => Controls_Manager::SELECT,
				'options'               => [
					'inside'     => esc_html__( 'Inside', 'powerpack-lite-for-elementor' ),
					'outside'    => esc_html__( 'Outside', 'powerpack-lite-for-elementor' ),
				],
				'default'               => 'outside',
				'condition' => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'dots' )   => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'dots_size',
			[
				'label'      => esc_html__( 'Size', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min'  => 2,
						'max'  => 40,
						'step' => 1,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .swiper-container-wrap .swiper-pagination-bullet' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				],
				'condition'  => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'dots' )   => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'dots_spacing',
			[
				'label'      => esc_html__( 'Spacing', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min'  => 1,
						'max'  => 30,
						'step' => 1,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .swiper-container-wrap .swiper-pagination-bullet' => 'margin-left: {{SIZE}}{{UNIT}}; margin-right: {{SIZE}}{{UNIT}}',
				],
				'condition'  => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'dots' )   => 'yes',
				],
			]
		);

		$this->start_controls_tabs( 'tabs_dots_style' );

		$this->start_controls_tab(
			'tab_dots_normal',
			[
				'label'     => esc_html__( 'Normal', 'powerpack-lite-for-elementor' ),
				'condition' => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'dots' )   => 'yes',
				],
			]
		);

		$this->add_control(
			'dots_color_normal',
			[
				'label'     => esc_html__( 'Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .swiper-container-wrap .swiper-pagination-bullet' => 'background: {{VALUE}};',
				],
				'condition' => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'dots' )   => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'        => 'dots_border_normal',
				'label'       => esc_html__( 'Border', 'powerpack-lite-for-elementor' ),
				'selector'    => '{{WRAPPER}} .swiper-container-wrap .swiper-pagination-bullet',
				'condition'   => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'dots' )   => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'dots_border_radius_normal',
			[
				'label'      => esc_html__( 'Border Radius', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .swiper-container-wrap .swiper-pagination-bullet' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition'  => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'dots' )   => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'dots_margin',
			[
				'label'              => esc_html__( 'Margin', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::DIMENSIONS,
				'size_units'         => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
				'allowed_dimensions' => 'vertical',
				'placeholder'        => [
					'top'    => '',
					'right'  => 'auto',
					'bottom' => '',
					'left'   => 'auto',
				],
				'selectors'          => [
					'{{WRAPPER}} .swiper-container-wrap .swiper-pagination-bullets' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition'          => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'dots' )   => 'yes',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_dots_active',
			[
				'label'     => esc_html__( 'Active', 'powerpack-lite-for-elementor' ),
				'condition' => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'dots' )   => 'yes',
				],
			]
		);

		$this->add_control(
			'dots_color_active',
			[
				'label'     => esc_html__( 'Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .swiper-container-wrap .swiper-pagination-bullet.swiper-pagination-bullet-active' => 'background: {{VALUE}};',
				],
				'condition' => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'dots' )   => 'yes',
				],
			]
		);

		$this->add_control(
			'dots_border_color_active',
			[
				'label'     => esc_html__( 'Border Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .swiper-container-wrap .swiper-pagination-bullet.swiper-pagination-bullet-active' => 'border-color: {{VALUE}};',
				],
				'condition' => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'dots' )   => 'yes',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_dots_hover',
			[
				'label'     => esc_html__( 'Hover', 'powerpack-lite-for-elementor' ),
				'condition' => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'dots' )   => 'yes',
				],
			]
		);

		$this->add_control(
			'dots_color_hover',
			[
				'label'     => esc_html__( 'Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .swiper-container-wrap .swiper-pagination-bullet:hover' => 'background: {{VALUE}};',
				],
				'condition' => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'dots' )   => 'yes',
				],
			]
		);

		$this->add_control(
			'dots_border_color_hover',
			[
				'label'     => esc_html__( 'Border Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .swiper-container-wrap .swiper-pagination-bullet:hover' => 'border-color: {{VALUE}};',
				],
				'condition' => [
					$this->get_control_id( 'layout' ) => 'carousel',
					$this->get_control_id( 'dots' )   => 'yes',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * Register the pagination style controls.
	 *
	 * @access public
	 */
	public function register_style_pagination_controls() {
		$this->start_controls_section(
			'section_pagination_style',
			[
				'label'     => esc_html__( 'Pagination', 'powerpack-lite-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type!' ) => 'none',
				],
			]
		);

		$this->add_responsive_control(
			'pagination_margin_top',
			[
				'label'      => esc_html__( 'Gap between Posts & Pagination', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'default'    => [
					'size' => '',
				],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 100,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-posts-pagination-top .pp-posts-pagination' => 'margin-bottom: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .pp-posts-pagination-bottom .pp-posts-pagination' => 'margin-top: {{SIZE}}{{UNIT}};',
				],
				'condition'  => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [ 'numbers', 'numbers_and_prev_next' ],
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'      => 'pagination_typography',
				'selector'  => '{{WRAPPER}} .pp-posts-pagination .page-numbers, {{WRAPPER}} .pp-posts-pagination a',
				'global'    => [
					'default' => Global_Typography::TYPOGRAPHY_SECONDARY,
				],
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [ 'numbers', 'numbers_and_prev_next' ],
				],
			]
		);

		$this->start_controls_tabs( 'tabs_pagination' );

		$this->start_controls_tab(
			'tab_pagination_normal',
			[
				'label'     => esc_html__( 'Normal', 'powerpack-lite-for-elementor' ),
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [ 'numbers', 'numbers_and_prev_next' ],
				],
			]
		);

		$this->add_control(
			'pagination_link_bg_color_normal',
			[
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-posts-pagination .page-numbers, {{WRAPPER}} .pp-posts-pagination a' => 'background-color: {{VALUE}}',
				],
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [ 'numbers', 'numbers_and_prev_next' ],
				],
			]
		);

		$this->add_control(
			'pagination_color',
			[
				'label'     => esc_html__( 'Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-posts-pagination .page-numbers, {{WRAPPER}} .pp-posts-pagination a' => 'color: {{VALUE}};',
				],
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [ 'numbers', 'numbers_and_prev_next' ],
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'        => 'pagination_link_border_normal',
				'label'       => esc_html__( 'Border', 'powerpack-lite-for-elementor' ),
				'selector'    => '{{WRAPPER}} .pp-posts-pagination .page-numbers, {{WRAPPER}} .pp-posts-pagination a',
				'condition'   => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [ 'numbers', 'numbers_and_prev_next' ],
				],
			]
		);

		$this->add_responsive_control(
			'pagination_link_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-posts-pagination .page-numbers, {{WRAPPER}} .pp-posts-pagination a' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition'  => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [ 'numbers', 'numbers_and_prev_next' ],
				],
			]
		);

		$this->add_responsive_control(
			'pagination_link_padding',
			[
				'label'      => esc_html__( 'Padding', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-posts-pagination .page-numbers, {{WRAPPER}} .pp-posts-pagination a' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition'  => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [ 'numbers', 'numbers_and_prev_next' ],
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'      => 'pagination_link_box_shadow',
				'selector'  => '{{WRAPPER}} .pp-posts-pagination .page-numbers, {{WRAPPER}} .pp-posts-pagination a',
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [ 'numbers', 'numbers_and_prev_next' ],
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_pagination_hover',
			[
				'label'     => esc_html__( 'Hover', 'powerpack-lite-for-elementor' ),
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [ 'numbers', 'numbers_and_prev_next' ],
				],
			]
		);

		$this->add_control(
			'pagination_link_bg_color_hover',
			[
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-posts-pagination a:hover' => 'background-color: {{VALUE}}',
				],
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [ 'numbers', 'numbers_and_prev_next' ],
				],
			]
		);

		$this->add_control(
			'pagination_color_hover',
			[
				'label'     => esc_html__( 'Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-posts-pagination a:hover' => 'color: {{VALUE}};',
				],
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [ 'numbers', 'numbers_and_prev_next' ],
				],
			]
		);

		$this->add_control(
			'pagination_border_color_hover',
			[
				'label'     => esc_html__( 'Border Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-posts-pagination a:hover' => 'border-color: {{VALUE}};',
				],
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [ 'numbers', 'numbers_and_prev_next' ],
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'      => 'pagination_link_box_shadow_hover',
				'selector'  => '{{WRAPPER}} .pp-posts-pagination a:hover',
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [ 'numbers', 'numbers_and_prev_next' ],
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_pagination_active',
			[
				'label'     => esc_html__( 'Active', 'powerpack-lite-for-elementor' ),
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [ 'numbers', 'numbers_and_prev_next' ],
				],
			]
		);

		$this->add_control(
			'pagination_link_bg_color_active',
			[
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-posts-pagination .page-numbers.current' => 'background-color: {{VALUE}}',
				],
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [ 'numbers', 'numbers_and_prev_next' ],
				],
			]
		);

		$this->add_control(
			'pagination_color_active',
			[
				'label'     => esc_html__( 'Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-posts-pagination .page-numbers.current' => 'color: {{VALUE}};',
				],
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [ 'numbers', 'numbers_and_prev_next' ],
				],
			]
		);

		$this->add_control(
			'pagination_border_color_active',
			[
				'label'     => esc_html__( 'Border Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-posts-pagination .page-numbers.current' => 'border-color: {{VALUE}};',
				],
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [ 'numbers', 'numbers_and_prev_next' ],
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'      => 'pagination_link_box_shadow_active',
				'selector'  => '{{WRAPPER}} .pp-posts-pagination .page-numbers.current',
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [ 'numbers', 'numbers_and_prev_next' ],
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'pagination_spacing',
			[
				'label'      => esc_html__( 'Space Between', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'separator'  => 'before',
				'default'    => [
					'size' => 10,
				],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 100,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-posts-pagination .page-numbers:not(:first-child)' => 'margin-inline-start: calc( {{SIZE}}{{UNIT}}/2 );',
					'{{WRAPPER}} .pp-posts-pagination .page-numbers:not(:last-child)' => 'margin-inline-end: calc( {{SIZE}}{{UNIT}}/2 );',
				],
				'condition'  => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [ 'numbers', 'numbers_and_prev_next' ],
				],
			]
		);

		$this->add_control(
			'heading_loader',
			[
				'label'     => esc_html__( 'Loader', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [ 'load_more', 'infinite' ],
				],
			]
		);

		$this->add_control(
			'loader_color',
			[
				'label'     => esc_html__( 'Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-loader:after, {{WRAPPER}} .pp-posts-loader:after' => 'border-bottom-color: {{VALUE}}; border-top-color: {{VALUE}};',
				],
				'condition' => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [ 'load_more', 'infinite' ],
				],
			]
		);

		$this->add_responsive_control(
			'loader_size',
			[
				'label'      => esc_html__( 'Size', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min'  => 10,
						'max'  => 80,
						'step' => 1,
					],
				],
				'default'    => [
					'size' => 46,
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-posts-loader' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				],
				'condition'  => [
					$this->get_control_id( 'layout!' ) => 'carousel',
					$this->get_control_id( 'pagination_type' ) => [ 'load_more', 'infinite' ],
				],
			]
		);

		$this->end_controls_section();
	}

	public function get_avatar_size( $size = 'sm' ) {

		if ( 'xs' === $size ) {
			$value = 30;
		} elseif ( 'sm' === $size ) {
			$value = 60;
		} elseif ( 'md' === $size ) {
			$value = 120;
		} elseif ( 'lg' === $size ) {
			$value = 180;
		} elseif ( 'xl' === $size ) {
			$value = 240;
		} else {
			$value = 60;
		}

		return $value;
	}

	/**
	 * Get Masonry classes array.
	 *
	 * Returns the slugs of the current post's filter terms, space separated.
	 *
	 * @since 1.7.0
	 * @deprecated 3.3.0 Nothing in the plugin uses it since filtering moved to AJAX. Kept for third-party callers.
	 * @access public
	 *
	 * @return string
	 */
	public function get_masonry_classes() {
		_deprecated_function( __METHOD__, '3.3.0' );

		$settings  = $this->parent->get_settings_for_display();
		$filter_by = $this->get_instance_value( 'tax_' . $settings['post_type'] . '_filter' );
		$class     = [];

		// get_the_terms() reads the cache and, unlike the old count() on a WP_Error, cannot fatal.
		foreach ( array_filter( (array) $filter_by ) as $taxonomy ) {
			$terms = get_the_terms( get_the_ID(), $taxonomy );

			if ( is_array( $terms ) ) {
				$class = array_merge( $class, wp_list_pluck( $terms, 'slug' ) );
			}
		}

		return implode( ' ', $class );
	}

	/**
	 * Render post terms output on the frontend.
	 *
	 * Written in PHP and used to generate the final HTML.
	 *
	 * @access protected
	 */
	protected function render_terms() {
		$settings   = $this->parent->get_settings_for_display();
		$post_terms = $this->get_instance_value( 'post_terms' );
		$query_type = $settings['query_type'];

		if ( 'yes' !== $post_terms ) {
			return;
		}

		$post_type = $settings['post_type'];

		if ( 'related' === $settings['post_type'] || 'main' === $query_type ) {
			$post_type = get_post_type();
		}

		$taxonomies = $this->get_instance_value( 'tax_badge_' . $post_type );

		$terms = [];

		/*
		 * get_the_terms() reads the term cache the posts query already primed (ordered by
		 * name, like wp_get_post_terms()), so this costs no query per post.
		 */
		foreach ( array_filter( (array) $taxonomies ) as $taxonomy ) {
			$terms_tax = get_the_terms( get_the_ID(), $taxonomy );

			if ( is_array( $terms_tax ) ) {
				$terms = array_merge( $terms, $terms_tax );
			}
		}

		if ( empty( $terms ) || is_wp_error( $terms ) ) {
			return;
		}

		$max_terms = $this->get_instance_value( 'max_terms' );

		if ( $max_terms ) {
			$terms = array_slice( $terms, 0, $max_terms );
		}

		$terms = PP_Helper::apply_deprecated_filter(
			'ppe_posts_terms',
			'powerpack_elements_posts_terms',
			$terms,
			[],
			'2.9.10'
		);

		$link_terms = $this->get_instance_value( 'post_taxonomy_link' );

		if ( 'yes' === $link_terms ) {
			$format = '<span class="pp-post-term"><a href="%2$s">%1$s</a></span>';
		} else {
			$format = '<span class="pp-post-term">%1$s</span>';
		}

		PP_Helper::do_deprecated_action(
			'ppe_before_single_post_terms',
			'powerpack_elements_before_single_post_terms',
			[ get_the_ID(), $settings ],
			'2.9.10'
		);
		?>
		<div class="pp-post-terms-wrap">
			<span class="pp-post-terms">
				<?php
				foreach ( $terms as $term ) {
					printf( wp_kses_post( $format ), esc_html( $term->name ), esc_url( get_term_link( (int) $term->term_id ) ) );
				}

				PP_Helper::do_deprecated_action(
					'ppe_single_post_terms',
					'powerpack_elements_single_post_terms',
					[ get_the_ID(), $settings ],
					'2.9.10'
				);
				?>
			</span>
		</div>
		<?php
		PP_Helper::do_deprecated_action(
			'ppe_after_single_post_terms',
			'powerpack_elements_after_single_post_terms',
			[ get_the_ID(), $settings ],
			'2.9.10'
		);
	}

	/**
	 * Render post meta output on the frontend.
	 *
	 * Written in PHP and used to generate the final HTML.
	 *
	 * @access protected
	 */
	protected function render_meta_item( $item_type = '' ) {
		$skin     = $this->get_id();
		$settings = $this->parent->get_settings_for_display();

		if ( '' === $item_type ) {
			return;
		}

		$show_item           = $this->get_instance_value( 'show_' . $item_type );
		$item_link           = $this->get_instance_value( $item_type . '_link' );
		$item_prefix         = $this->get_instance_value( $item_type . '_prefix' );
		$hide_empty_comments = $this->get_instance_value( 'hide_empty_comments' );

		if ( 'yes' !== $show_item ) {
			return;
		}

		if ( 'comments' === $item_type && 'yes' === $hide_empty_comments && '0' === get_comments_number() ) {
			return;
		}

		$post_id          = get_the_ID();
		$item_type        = sanitize_key( $item_type );
		$item_icon        = $this->get_instance_value( $item_type . '_icon' );
		$select_item_icon = $this->get_instance_value( 'select_' . $item_type . '_icon' );

		$migrated = isset( $settings['__fa4_migrated'][ $skin . '_select_' . $item_type . '_icon' ] );
		$is_new   = empty( $settings[ $skin . '_' . $item_type . '_icon' ] ) && Icons_Manager::is_migration_allowed();

		PP_Helper::do_deprecated_action(
			"ppe_before_single_post_{$item_type}",
			"powerpack_elements_before_single_post_{$item_type}",
			[ $post_id, $settings ],
			'2.9.10'
		);
		?>
		<span class="pp-post-<?php echo esc_attr( $item_type ); ?>">
			<?php
			if ( $item_icon || ! empty( $select_item_icon['value'] ) ) { ?>
				<span class="pp-icon">
				<?php
				if ( $is_new || $migrated ) {
					Icons_Manager::render_icon( $select_item_icon, [
						'class' => 'pp-meta-icon',
						'aria-hidden' => 'true',
					] );
				} else { ?>
					<span class="pp-meta-icon <?php echo esc_attr( $item_icon ); ?>" aria-hidden="true"></span>
					<?php
				} ?>
				</span>
				<?php
			}

			if ( $item_prefix ) {
				?>
				<span class="pp-meta-prefix">
				<?php
					echo esc_html( $item_prefix );
				?>
				</span>
				<?php
			}
			?>
			<span class="pp-meta-text">
				<?php
				if ( 'author' === $item_type ) {
					if ( ! $item_prefix ) {
						echo '<span class="elementor-screen-only">' . esc_html__( 'Author:', 'powerpack-lite-for-elementor' ) . ' </span>';
					}
					echo wp_kses_post( $this->get_post_author( $item_link ) );
				} elseif ( 'date' === $item_type ) {
					if ( ! $item_prefix ) {
						echo '<span class="elementor-screen-only">' . esc_html__( 'Published on:', 'powerpack-lite-for-elementor' ) . ' </span>';
					}
					if ( PP_Helper::is_tribe_events_post( get_the_ID() ) && function_exists( 'tribe_get_start_date' ) ) {
						$date_format = $this->get_instance_value( 'date_format_select' );
						$date_custom_format = $this->get_instance_value( 'date_custom_format' );

						if ( 'custom' === $date_format && $date_custom_format ) {
							$date_format = $date_custom_format;
						}

						$post_date = tribe_get_start_time( get_the_ID(), $date_format );
					} else {
						$post_date = $this->get_post_date();
					}

					$time_tag = '<time datetime="' . esc_attr( get_the_date( 'c' ) ) . '">' . wp_kses_post( $post_date ) . '</time>';

					if ( 'yes' === $item_link ) {
						echo '<a href="' . esc_url( get_permalink() ) . '">' . $time_tag . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					} else {
						echo $time_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
				} elseif ( 'comments' === $item_type ) {
					if ( ! $item_prefix ) {
						echo '<span class="elementor-screen-only">' . esc_html__( 'Comments:', 'powerpack-lite-for-elementor' ) . ' </span>';
					}
					echo wp_kses_post( $this->get_post_comments() );
				}
				?>
			</span>
		</span>
		<span class="pp-meta-separator" aria-hidden="true"></span>
		<?php
		PP_Helper::do_deprecated_action(
			"ppe_after_single_post_{$item_type}",
			"powerpack_elements_after_single_post_{$item_type}",
			[ $post_id, $settings ],
			'2.9.10'
		);
		?>
		<?php
	}

	/**
	 * Get the current post's author, linked to their archive or as plain text.
	 *
	 * @access protected
	 *
	 * @param string $author_link 'yes' to link the name to the author archive.
	 *
	 * @return string Author name or link HTML.
	 */
	protected function get_post_author( $author_link = '' ) {
		// Display names are free text the author edits; keep their brackets out of the_content's shortcode pass.
		if ( 'yes' === $author_link ) {
			return PP_Helper::neutralize_shortcodes( get_the_author_posts_link() );
		} else {
			return PP_Helper::neutralize_shortcodes( get_the_author() );
		}
	}

	/**
	 * Get the comment count text for the current post.
	 *
	 * @access protected
	 *
	 * @return string Text such as "2 Comments", after the powerpack_elements_posts_comments filter.
	 */
	protected function get_post_comments() {
		$post_id = get_the_ID();

		/**
		 * Comments Filter
		 *
		 * Filters the output for comments
		 *
		 * @since 1.4.11.0
		 * @param string    $comments       The original text
		 * @param int       get_the_id()    The post ID
		 */
		$comments = get_comments_number_text();
		$comments = PP_Helper::apply_deprecated_filter(
			'ppe_posts_comments',
			'powerpack_elements_posts_comments',
			$comments,
			[ $post_id ],
			'2.9.10'
		);

		return $comments;
	}

	/**
	 * Get post date
	 *
	 * @access protected
	 */
	protected function get_post_date( $date_link = '' ) {
		$date_type         = $this->get_instance_value( 'date_format' );
		$date_format       = $this->get_instance_value( 'date_format_select' );
		$date_custom_format = $this->get_instance_value( 'date_custom_format' );
		$date              = '';
		$post_id           = get_the_ID();

		if ( 'custom' === $date_format && $date_custom_format ) {
			$date_format = $date_custom_format;
		}

		if ( 'ago' === $date_type ) {
			$date = sprintf(
				/* translators: %s: Human-readable time difference (e.g., "5 minutes"). */
				esc_html_x(
					'%s ago',
					'human-readable time difference',
					'powerpack-lite-for-elementor'
				),
				esc_html(
					// Both sides are real Unix timestamps; current_time( 'timestamp' ) is shifted by the site's UTC offset.
					human_time_diff(
						get_the_time( 'U' ),
						time()
					)
				)
			);
		} elseif ( 'modified' === $date_type ) {
			$date = get_the_modified_date( $date_format, get_the_ID() );
		} elseif ( 'key' === $date_type ) {
			$date_meta_key = $this->get_instance_value( 'date_meta_key' );

			/*
			 * Protected keys, meaning the leading-underscore convention plus
			 * anything a plugin has registered as protected, hold internal state
			 * that was never meant for the front end, so they are not readable
			 * from here.
			 */
			if ( $date_meta_key && ! is_protected_meta( $date_meta_key, 'post' ) ) {
				$date = get_post_meta( get_the_ID(), $date_meta_key, true );
			}

			if ( $date && is_scalar( $date ) ) {
				// Read the stored value as site-local time, so wp_date() does not shift it across midnight.
				$date_object = date_create_immutable( (string) $date, wp_timezone() );

				$date = $date_object ? wp_date( $date_format ? $date_format : get_option( 'date_format' ), $date_object->getTimestamp() ) : '';
			} else {
				$date = '';
			}
		} else {
			$date = get_the_date( $date_format );
		}

		if ( '' === $date ) {
			$date = get_the_date( $date_format );
		}

		return PP_Helper::apply_deprecated_filter(
			'ppe_posts_date',
			'powerpack_elements_posts_date',
			$date,
			[ $post_id ],
			'2.9.10'
		);
	}

	/**
	 * Render post thumbnail output on the frontend.
	 *
	 * Written in PHP and used to generate the final HTML.
	 *
	 * @access protected
	 */
	protected function get_post_thumbnail() {
		$settings              = $this->parent->get_settings_for_display();
		$image                 = $this->get_instance_value( 'show_thumbnail' );
		$hover_animation       = $this->get_instance_value( 'thumbnail_hover_animation' );
		$fallback_image        = $this->get_instance_value( 'fallback_image' );
		$fallback_image_custom = $this->get_instance_value( 'fallback_image_custom' );
		$post_type_name        = $settings['post_type'];

		if ( 'yes' !== $image ) {
			return;
		}

		if ( has_post_thumbnail() || 'attachment' === $post_type_name ) {

			if ( 'attachment' === $post_type_name ) {
				$image_id = get_the_ID();
			} else {
				$image_id = get_post_thumbnail_id( get_the_ID() );
			}

			$setting_key              = $this->get_control_id( 'thumbnail' );
			$settings[ $setting_key ] = [
				'id' => $image_id,
			];

			if ( $hover_animation ) {
				$settings['hover_animation'] = $hover_animation;
			}

			$thumbnail_html = Group_Control_Image_Size::get_attachment_image_html( $settings, $setting_key );

		} elseif ( 'default' === $fallback_image ) {

			$image_class    = ! empty( $hover_animation ) ? 'elementor-animation-' . $hover_animation : '';
			$thumbnail_url  = Utils::get_placeholder_image_src();
			$thumbnail_html = '<img class="' . esc_attr( $image_class ) . '" src="' . esc_url( $thumbnail_url ) . '" alt="" />';

		} elseif ( 'custom' === $fallback_image ) {

			$custom_image_id          = $fallback_image_custom['id'];
			$setting_key              = $this->get_control_id( 'thumbnail' );
			$settings[ $setting_key ] = [
				'id' => $custom_image_id,
			];

			if ( $hover_animation ) {
				$settings['hover_animation'] = $hover_animation;
			}
			$thumbnail_html = Group_Control_Image_Size::get_attachment_image_html( $settings, $setting_key );

		}

		if ( empty( $thumbnail_html ) ) {
			return;
		}

		return $thumbnail_html;
	}

	/**
	 * Render post title output on the frontend.
	 *
	 * Written in PHP and used to generate the final HTML.
	 *
	 * @access protected
	 */
	protected function render_post_title() {
		$settings = $this->parent->get_settings_for_display();

		$show_post_title      = $this->get_instance_value( 'post_title' );
		$title_tag            = PP_Helper::validate_html_tag( $this->get_instance_value( 'title_html_tag' ) );
		$title_link           = $this->get_instance_value( 'post_title_link' );
		$title_link_key       = 'title-link-' . get_the_ID();
		$title_link_target    = $this->get_instance_value( 'post_title_link_target' );
		$post_title_separator = $this->get_instance_value( 'post_title_separator' );

		if ( 'yes' !== $show_post_title ) {
			return;
		}

		$post_id    = get_the_ID();
		// The title is printed in the host page's content; keep its brackets out of the_content's shortcode pass.
		$post_title = PP_Helper::neutralize_shortcodes( get_the_title() );
		/**
		 * Post Title Filter
		 *
		 * Filters post title
		 *
		 * @since 1.4.11.0
		 * @param string    $post_title     The original text
		 * @param int       get_the_id()    The post ID
		 */
		$post_title = PP_Helper::apply_deprecated_filter(
			'ppe_posts_title',
			'powerpack_elements_posts_title',
			$post_title,
			[ $post_id ],
			'2.9.10'
		);
		if ( $post_title ) {
			?>
			<?php
			$title_id = 'pp-post-title-' . get_the_ID() . '-' . $this->parent->get_id();

			PP_Helper::do_deprecated_action(
				'ppe_before_single_post_title',
				'powerpack_elements_before_single_post_title',
				[ get_the_ID(), $settings ],
				'2.9.10'
			);
			?>
			<<?php PP_Helper::print_validated_html_tag( $title_tag ); ?> class="pp-post-title" id="<?php echo esc_attr( $title_id ); ?>">
				<?php
				if ( 'yes' === $title_link ) {
					$title_link_atts = [];

					$title_link_atts['href'] = PP_Helper::apply_deprecated_filter(
						'ppe_posts_title_link',
						'powerpack_elements_posts_title_link',
						get_the_permalink(),
						[ $post_id ],
						'2.9.10'
					);

					if ( 'yes' === $title_link_target ) {
						$title_link_atts['target'] = '_blank';
					}

					$title_link_atts = PP_Helper::apply_deprecated_filter(
						'ppe_posts_title_link_atts',
						'powerpack_elements_posts_title_link_atts',
						$title_link_atts,
						[ $post_id ],
						'2.9.10'
					);

					$this->parent->add_render_attribute( $title_link_key, $title_link_atts );

					$post_title = '<a ' . $this->parent->get_render_attribute_string( $title_link_key ) . '>' . $post_title . '</a>';
				}

				echo wp_kses_post( $post_title );
				?>
			</<?php PP_Helper::print_validated_html_tag( $title_tag ); ?>>
			<?php
			if ( 'yes' === $post_title_separator ) {
				?>
				<div class="pp-post-separator-wrap">
					<div class="pp-post-separator"></div>
				</div>
				<?php
			}
		}

		PP_Helper::do_deprecated_action(
			'ppe_after_single_post_title',
			'powerpack_elements_after_single_post_title',
			[ get_the_ID(), $settings ],
			'2.9.10'
		);
	}

	/**
	 * Accessibility attributes for a post's image link.
	 *
	 * When the title links to the same post, the image link is a second tab stop and a
	 * second announcement for one destination, so it is taken out of both. Otherwise it
	 * is the only link and is named by the post title.
	 *
	 * @since 3.3.0
	 * @access protected
	 *
	 * @return array Attributes for the image <a>.
	 */
	protected function get_image_link_a11y_attributes() {
		$title_attr = PP_Helper::neutralize_shortcodes( the_title_attribute( 'echo=0' ) );
		$attributes = [ 'title' => $title_attr ];

		if ( 'yes' === $this->get_instance_value( 'post_title' ) && 'yes' === $this->get_instance_value( 'post_title_link' ) ) {
			$attributes['aria-hidden'] = 'true';
			$attributes['tabindex']    = '-1';
		} else {
			$attributes['aria-label'] = $title_attr;
		}

		return $attributes;
	}

	/**
	 * Render post thumbnail output on the frontend.
	 *
	 * Written in PHP and used to generate the final HTML.
	 *
	 * @access protected
	 */
	protected function render_post_thumbnail() {
		$settings = $this->parent->get_settings_for_display();

		$image_wrap_tag = 'div';
		$image_wrap_key = 'image-wrap-' . get_the_ID();
		$image_link     = $this->get_instance_value( 'thumbnail_link' );
		$thumbnail_html = $this->get_post_thumbnail();
		$post_id        = get_the_ID();

		if ( empty( $thumbnail_html ) ) {
			return;
		}

		$this->parent->add_render_attribute( $image_wrap_key, 'class', 'pp-post-thumbnail-wrap' );

		if ( 'yes' === $image_link ) {
			$image_link_atts   = [];
			$image_wrap_tag    = 'a';
			$image_link_target = $this->get_instance_value( 'thumbnail_link_target' );

			$image_link_atts['href'] = PP_Helper::apply_deprecated_filter(
				'ppe_posts_image_link',
				'powerpack_elements_posts_image_link',
				get_the_permalink(),
				[ $post_id ],
				'2.9.10'
			);

			if ( 'yes' === $image_link_target ) {
				$image_link_atts['target'] = '_blank';
			}

			$image_link_atts = array_merge( $image_link_atts, $this->get_image_link_a11y_attributes() );

			$image_link_atts = PP_Helper::apply_deprecated_filter(
				'ppe_posts_image_link_atts',
				'powerpack_elements_posts_image_link_atts',
				$image_link_atts,
				[ $post_id ],
				'2.9.10'
			);

			$this->parent->add_render_attribute( $image_wrap_key, $image_link_atts );
		}

		PP_Helper::do_deprecated_action(
			'ppe_before_single_post_thumbnail',
			'powerpack_elements_before_single_post_thumbnail',
			[ get_the_ID(), $settings ],
			'2.9.10'
		);
		?>
		<div class="pp-post-thumbnail">
			<<?php PP_Helper::print_validated_html_tag( $image_wrap_tag ); ?> <?php $this->parent->print_render_attribute_string( $image_wrap_key ); ?>>
				<?php
				// wp_kses_post() would strip srcset, sizes and decoding, so every device got the full-size file.
				echo PP_Helper::kses_image( $thumbnail_html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by kses_image().
				?>
			</<?php PP_Helper::print_validated_html_tag( $image_wrap_tag ); ?>>
		</div>
		<?php
		PP_Helper::do_deprecated_action(
			'ppe_after_single_post_thumbnail',
			'powerpack_elements_after_single_post_thumbnail',
			[ get_the_ID(), $settings ],
			'2.9.10'
		);
	}

	/**
	 * Get post excerpt length.
	 *
	 * Returns the length of post excerpt.
	 *
	 * @since 1.7.0
	 * @access public
	 */
	public function pp_excerpt_length_filter() {
		return $this->get_instance_value( 'excerpt_length' );
	}

	/**
	 * Get post excerpt with limited words.
	 *
	 * Returns the excerpt with limit.
	 *
	 * @since 2.7.11
	 * @access public
	 */
	public function pp_post_excerpt() {
		if ( ( \Elementor\Plugin::instance()->editor->is_edit_mode() ) || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) {
			$limit = $this->pp_excerpt_length_filter();
		} else {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress hook.
			$limit = apply_filters( 'excerpt_length', 20 );
		}
		$limit   = absint( $limit );
		$excerpt = explode( ' ', get_the_excerpt(), $limit + 1 );

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress hook.
		$excerpt_more = apply_filters( 'excerpt_more', ' ...' );

		// Only a word past the limit means the excerpt was cut short.
		if ( count( $excerpt ) > $limit ) {
			array_pop( $excerpt );
			$excerpt = implode( ' ', $excerpt ) . $excerpt_more;
		} else {
			$excerpt = implode( ' ', $excerpt );
		}

		$excerpt = preg_replace( '`\[[^\]]*\]`', '', $excerpt );

		return wpautop( $excerpt );
	}

	/**
	 * Get post excerpt end text.
	 *
	 * Returns the string to append to post excerpt.
	 *
	 * @param string $more returns string.
	 * @since 1.7.0
	 * @access public
	 */
	public function pp_excerpt_more_filter( $more ) {
		return ' ...';
	}

	/**
	 * Render post content.
	 *
	 * @param boolean     $with_wrapper - Whether to wrap the content with a div.
	 * @param boolean     $with_css - Decides whether to print inline CSS before the post content.
	 *
	 * @return void
	 */
	public function render_post_content( $with_wrapper = false, $with_css = true ) {
		static $did_posts = [];
		static $level = 0;

		$post = get_post();

		if ( post_password_required( $post->ID ) ) {
			// PHPCS - `get_the_password_form`. is safe.
			echo get_the_password_form( $post->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			return;
		}

		// Avoid recursion
		if ( isset( $did_posts[ $post->ID ] ) ) {
			return;
		}

		$level++;
		$did_posts[ $post->ID ] = true;
		// End avoid recursion

		$editor = PP_Helper::elementor()->editor;
		$is_edit_mode = $editor->is_edit_mode();

		if ( PP_Helper::elementor()->preview->is_preview_mode( $post->ID ) ) {
			$content = PP_Helper::elementor()->preview->builder_wrapper( '' ); // XSS ok
		} else {
			// Set edit mode as false, so don't render settings and etc. use the $is_edit_mode to indicate if we need the CSS inline
			$editor->set_edit_mode( false );

			// Print manually (and don't use `the_content()`) because it's within another `the_content` filter, and the Elementor filter has been removed to avoid recursion.
			PP_Atomic_Template_Styles::ensure_styles( $post->ID );

			$content = PP_Helper::elementor()->frontend->get_builder_content( $post->ID, $with_css );

			PP_Helper::elementor()->frontend->remove_content_filter();

			if ( empty( $content ) ) {
				// Split to pages.
				setup_postdata( $post );

				$content = get_the_content();

				// Front-end content (e.g. a bbPress topic) shows its shortcodes as text, as on its own page.
				if ( ! PP_Helper::post_can_run_shortcodes( $post ) ) {
					$content = PP_Helper::neutralize_shortcodes( $content );
				}

				/** This filter is documented in wp-includes/post-template.php */
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress hook.
				$content = apply_filters( 'the_content', $content );

				// The host page's the_content runs do_shortcode again, which would run [[escaped]] shortcodes.
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Content is already escaped by the_content.
				echo PP_Helper::encode_shortcode_brackets( $content );

				wp_link_pages( [
					'before' => '<div class="page-links elementor-page-links"><span class="page-links-title elementor-page-links-title">' . esc_html__( 'Pages:', 'powerpack-lite-for-elementor' ) . '</span>',
					'after' => '</div>',
					'link_before' => '<span>',
					'link_after' => '</span>',
					'pagelink' => '<span class="elementor-screen-only">' . esc_html__( 'Page', 'powerpack-lite-for-elementor' ) . ' </span>%',
					'separator' => '<span class="elementor-screen-only">, </span>',
				] );

				PP_Helper::elementor()->frontend->add_content_filter();

				$level--;

				// Restore edit mode state
				PP_Helper::elementor()->editor->set_edit_mode( $is_edit_mode );

				return;
			} else {
				PP_Helper::elementor()->frontend->remove_content_filters();
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress hook.
				$content = apply_filters( 'the_content', $content );
				PP_Helper::elementor()->frontend->restore_content_filters();
			}
		}

		// Restore edit mode state
		PP_Helper::elementor()->editor->set_edit_mode( $is_edit_mode );

		if ( $with_wrapper ) {
			echo '<div class="elementor-post__content">';
			echo wp_kses_post( balanceTags( $content, true ) );
			echo '</div>';
		} else {
			echo wp_kses_post( $content );
		}

		$level--;

		if ( 0 === $level ) {
			$did_posts = [];
		}
	}

	/**
	 * Get post excerpt.
	 *
	 * Returns the post excerpt HTML wrap.
	 *
	 * @since 1.7.0
	 * @access public
	 */
	public function render_excerpt() {
		$settings       = $this->parent->get_settings_for_display();
		$show_excerpt   = $this->get_instance_value( 'show_excerpt' );
		$excerpt_length = $this->get_instance_value( 'excerpt_length' );
		$content_type   = $this->get_instance_value( 'content_type' );
		$content_length = $this->get_instance_value( 'content_length' );

		if ( 'yes' !== $show_excerpt ) {
			return;
		}

		// A NUMBER control can save its value as a string.
		if ( 'excerpt' === $content_type && 0 === absint( $excerpt_length ) ) {
			return;
		}

		PP_Helper::do_deprecated_action(
			'ppe_before_single_post_excerpt',
			'powerpack_elements_before_single_post_excerpt',
			[ get_the_ID(), $settings ],
			'2.9.10'
		);
		?>
		<div class="pp-post-excerpt">
			<?php
			if ( 'full' === $content_type ) {
				$this->render_post_content( false, false );
			} elseif ( 'content' === $content_type ) {
				$more = '...';
				$more = PP_Helper::apply_deprecated_filter(
					'pp_posts_content_limit_more',
					'powerpack_elements_posts_content_limit_more',
					$more,
					[],
					'2.9.10'
				);

				// Shortcodes are dropped, as in core's excerpt, and leftover brackets kept out of the_content's shortcode pass.
				$post_content = wp_trim_words(
					strip_shortcodes( get_the_content() ),
					$content_length,
					$more
				);

				echo PP_Helper::neutralize_shortcodes( wp_kses_post( $post_content ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by wp_kses_post().
			} else {
				add_filter( 'excerpt_length', [ $this, 'pp_excerpt_length_filter' ], 20 );
				add_filter( 'excerpt_more', [ $this, 'pp_excerpt_more_filter' ], 20 );

				echo wp_kses_post( $this->pp_post_excerpt() );

				remove_filter( 'excerpt_length', [ $this, 'pp_excerpt_length_filter' ], 20 );
				remove_filter( 'excerpt_more', [ $this, 'pp_excerpt_more_filter' ], 20 );
			}
			?>
		</div>
		<?php
		PP_Helper::do_deprecated_action(
			'ppe_after_single_post_excerpt',
			'powerpack_elements_after_single_post_excerpt',
			[ get_the_ID(), $settings ],
			'2.9.10'
		);
	}

	/**
	 * Render button icon output on the frontend.
	 *
	 * Written in PHP and used to generate the final HTML.
	 *
	 * @access protected
	 */
	protected function render_button_icon() {
		$skin             = $this->get_id();
		$settings         = $this->parent->get_settings_for_display();
		$show_button      = $this->get_instance_value( 'show_button' );

		if ( 'yes' !== $show_button ) {
			return;
		}

		$button_icon          = $this->get_instance_value( 'button_icon' );
		$select_button_icon   = $this->get_instance_value( 'select_button_icon' );
		$button_icon_position = $this->get_instance_value( 'button_icon_position' );
		$button_icon_align    = ( 'before' === $button_icon_position ) ? 'left' : 'right';

		$migrated = isset( $settings['__fa4_migrated'][ $skin . '_select_button_icon' ] );
		$is_new   = empty( $settings[ $skin . '_button_icon' ] ) && Icons_Manager::is_migration_allowed();

		// No icon chosen: print nothing rather than an empty span.
		if ( $is_new || $migrated ) {
			if ( empty( $select_button_icon['value'] ) ) {
				return;
			}
			?>
			<span class="pp-button-icon elementor-button-icon elementor-align-icon-<?php echo esc_attr( $button_icon_align ); ?>">
				<?php Icons_Manager::render_icon( $select_button_icon, [ 'aria-hidden' => 'true' ] ); ?>
			</span>
			<?php
		} elseif ( $button_icon ) { ?>
			<span class="pp-button-icon elementor-button-icon elementor-align-icon-<?php echo esc_attr( $button_icon_align ); ?>">
				<i class="<?php echo esc_attr( $button_icon ); ?>" aria-hidden="true"></i>
			</span>
			<?php
		}
	}

	/**
	 * Render button output on the frontend.
	 *
	 * Written in PHP and used to generate the final HTML.
	 *
	 * @access protected
	 */
	protected function render_button() {
		$skin             = $this->get_id();
		$settings         = $this->parent->get_settings_for_display();
		$show_button      = $this->get_instance_value( 'show_button' );
		$button_animation = $this->get_instance_value( 'button_animation' );

		if ( 'yes' !== $show_button ) {
			return;
		}

		$button_text          = ! empty( $settings[ $skin . '_button_text' ] ) ? $settings[ $skin . '_button_text' ] : $this->get_instance_value( 'button_text' );
		$button_icon_position = $this->get_instance_value( 'button_icon_position' );
		$button_size          = $this->get_instance_value( 'button_size' );
		$button_link_target   = $this->get_instance_value( 'button_link_target' );

		$classes = [
			'pp-posts-button',
			'elementor-button',
			'elementor-size-' . $button_size,
		];

		if ( $button_animation ) {
			$classes[] = 'elementor-animation-' . $button_animation;
		}

		/**
		 * Button Text Filter
		 *
		 * Filters the text for the button. Applied before the accessible name is
		 * built, so the name always starts with the text that is shown.
		 *
		 * @since 1.4.11.0
		 * @param string    $button_text    The original text
		 * @param int       get_the_id()    The post ID
		 */
		$button_text = PP_Helper::apply_deprecated_filter(
			'ppe_posts_button_text',
			'powerpack_elements_posts_button_text',
			$button_text,
			[ get_the_ID() ],
			'2.9.10'
		);

		$title_attribute = PP_Helper::neutralize_shortcodes( the_title_attribute( 'echo=0' ) );
		$visible_text    = trim( wp_strip_all_tags( (string) $button_text ) );

		/*
		 * Every button reads the same, so the name adds the post title. It starts with the
		 * visible text, so speech users can say what they see (WCAG 2.5.3); "Read more
		 * about" is only the fallback for an icon-only button.
		 */
		if ( '' !== $visible_text ) {
			/* translators: 1: visible button text, 2: post title */
			$aria_label = sprintf( __( '%1$s: %2$s', 'powerpack-lite-for-elementor' ), $visible_text, $title_attribute );
		} else {
			/* translators: %1$s: post title */
			$aria_label = sprintf( __( 'Read more about %1$s', 'powerpack-lite-for-elementor' ), $title_attribute );
		}

		$post_id = get_the_ID();

		$button_link = PP_Helper::apply_deprecated_filter(
			'ppe_posts_button_link',
			'powerpack_elements_posts_button_link',
			get_the_permalink(),
			[ $post_id ],
			'2.9.10'
		);

		$aria_label = PP_Helper::apply_deprecated_filter(
			'ppe_posts_button_aria_label',
			'powerpack_elements_posts_button_aria_label',
			$aria_label,
			[ $post_id ],
			'2.9.10'
		);

		$this->parent->add_render_attribute(
			'button-' . $post_id,
			[
				'class'      => implode( ' ', $classes ),
				'href'       => $button_link,
				'aria-label' => $aria_label,
			]
		);

		if ( 'yes' === $button_link_target ) {
			$this->parent->add_render_attribute( 'button-' . get_the_ID(), 'target', '_blank' );
		}

		PP_Helper::do_deprecated_action(
			'ppe_before_single_post_button',
			'powerpack_elements_before_single_post_button',
			[ get_the_ID(), $settings ],
			'2.9.10'
		);
		?>
		<a <?php $this->parent->print_render_attribute_string( 'button-' . get_the_ID() ); ?>>
			<?php if ( 'before' === $button_icon_position ) {
				$this->render_button_icon();
			} ?>
			<?php if ( $button_text ) { ?>
				<span class="pp-button-text">
					<?php echo wp_kses_post( $button_text ); ?>
				</span>
			<?php } ?>
			<?php if ( 'after' === $button_icon_position ) {
				$this->render_button_icon();
			} ?>
		</a>
		<?php
		PP_Helper::do_deprecated_action(
			'ppe_after_single_post_button',
			'powerpack_elements_after_single_post_button',
			[ get_the_ID(), $settings ],
			'2.9.10'
		);
	}

	/**
	 * Render one page of posts for the AJAX handler.
	 *
	 * @access public
	 *
	 * @param string $filter   Term slug to filter by.
	 * @param string $taxonomy Taxonomy of that term.
	 * @param string $search   Search string.
	 *
	 * @return string Posts HTML.
	 */
	public function render_ajax_post_body( $filter = '', $taxonomy = '', $search = '' ) {
		ob_start();
		$this->parent->query_posts( $filter, $taxonomy, $search );

		$query = $this->parent->get_query();

		while ( $query->have_posts() ) {
			$query->the_post();

			$this->render_post_body();
		}

		wp_reset_postdata();

		return ob_get_clean();
	}

	/**
	 * Render the pagination for the AJAX handler, after render_ajax_post_body().
	 *
	 * @access public
	 *
	 * @return string Pagination HTML.
	 */
	public function render_ajax_pagination() {
		ob_start();
		$this->render_pagination();
		return ob_get_clean();
	}

	/**
	 * Render the "nothing found" message for the AJAX handler, when the query found no posts.
	 *
	 * @access public
	 *
	 * @param string $filter   Term slug to filter by.
	 * @param string $taxonomy Taxonomy of that term.
	 * @param string $search   Search string.
	 *
	 * @return string Message HTML, or an empty string when posts were found.
	 */
	public function render_ajax_not_found( $filter = '', $taxonomy = '', $search = '' ) {
		ob_start();
		$this->parent->query_posts( $filter, $taxonomy, $search );

		$query = $this->parent->get_query();

		if ( ! $query->found_posts ) {
			$this->render_search();
		}
		return ob_get_clean();
	}

	/**
	 * Get Pagination.
	 *
	 * Returns the Pagination HTML.
	 *
	 * @since 1.7.0
	 * @access public
	 */
	public function render_pagination() {
		$settings  = $this->parent->get_settings_for_display();

		$pagination_type    = $this->get_instance_value( 'pagination_type' );
		$page_limit         = $this->get_instance_value( 'pagination_page_limit' );
		$pagination_shorten = $this->get_instance_value( 'pagination_numbers_shorten' );

		if ( 'none' === $pagination_type ) {
			return;
		}

		// Get current page number.
		$paged = $this->parent->get_paged();

		$query       = $this->parent->get_query();
		$total_pages = $query->max_num_pages;
		$total_pages_pagination = $query->max_num_pages;

		if ( 2 > $total_pages ) {
			return;
		}

		$has_numbers   = in_array( $pagination_type, [ 'numbers', 'numbers_and_prev_next' ], true );
		$has_prev_next = ( 'numbers_and_prev_next' === $pagination_type );
		$is_load_more  = ( 'load_more' === $pagination_type );

		$links = [];

		if ( $has_numbers ) {

			$current_page = $paged;
			if ( ! $current_page ) {
				$current_page = 1;
			}

			$paginate_args = [
				'type'      => 'array',
				'current'   => $current_page,
				'total'     => $total_pages,
				'prev_next' => false,
				'show_all'  => 'yes' !== $pagination_shorten,
			];
		}

		if ( $has_prev_next ) {
			$prev_label = $this->get_instance_value( 'pagination_prev_label' );
			$next_label = $this->get_instance_value( 'pagination_next_label' );

			$paginate_args['prev_next'] = true;

			if ( $prev_label ) {
				// paginate_links() prints these as they are, so the HTML a label may hold is filtered here.
				$paginate_args['prev_text'] = wp_kses_post( $prev_label );
			}
			if ( $next_label ) {
				$paginate_args['next_text'] = wp_kses_post( $next_label );
			}
		}

		if ( $has_numbers || $has_prev_next ) {

			if ( is_singular() && ! is_front_page() && ! is_singular( 'page' ) ) {
				global $wp_rewrite;
				if ( $wp_rewrite->using_permalinks() ) {
					$paginate_args['base']   = trailingslashit( get_permalink() ) . '%_%';
					$paginate_args['format'] = user_trailingslashit( '%#%', 'single_paged' );
				} else {
					$paginate_args['format'] = '?page=%#%';
				}
			}

			$links = paginate_links( $paginate_args );

		}

		if ( ! $is_load_more ) {
			$pagination_ajax = $this->get_instance_value( 'pagination_ajax' );
			$query_type      = $settings['query_type'];
			$pagination_type = 'standard';

			if ( 'yes' === $pagination_ajax && 'main' !== $query_type ) {
				$pagination_type = 'ajax';
			}
			?>
			<nav class="pp-posts-pagination pp-posts-pagination-<?php echo esc_attr( $pagination_type ); ?> elementor-pagination" role="navigation" aria-label="<?php esc_attr_e( 'Pagination', 'powerpack-lite-for-elementor' ); ?>" data-total="<?php echo esc_attr( $total_pages_pagination ); ?>">
				<?php
				// paginate_links() carries every query key of the request, and esc_url() keeps
				// square brackets, so a visitor could put a shortcode in the URL that
				// the_content would then run. Encode the brackets before printing.
				echo PP_Helper::encode_shortcode_brackets( implode( PHP_EOL, $links ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by paginate_links(), escaped by core.
				?>
			</nav>
			<?php
		}
	}

	/**
	 * Classes for the outer posts container.
	 *
	 * @access public
	 *
	 * @return array Class names.
	 */
	public function get_posts_outer_wrap_classes() {
		$layout          = $this->get_instance_value( 'layout' );
		$pagination_type = $this->get_instance_value( 'pagination_type' );
		$dots_position   = $this->get_instance_value( 'dots_position' );

		$classes = [
			'pp-posts-container',
		];

		if ( 'carousel' === $layout ) {
			$classes[] = 'swiper-container-wrap';

			if ( $dots_position ) {
				$classes[] = 'swiper-container-wrap-dots-' . $dots_position;
			}
		}

		if ( 'infinite' === $pagination_type ) {
			$classes[] = 'pp-posts-infinite-scroll';
		}

		return PP_Helper::apply_deprecated_filter(
			'ppe_posts_outer_wrap_classes',
			'powerpack_elements_posts_outer_wrap_classes',
			$classes,
			[],
			'2.9.10'
		);
	}

	/**
	 * Classes for the posts wrapper.
	 *
	 * @access public
	 *
	 * @return array Class names.
	 */
	public function get_posts_wrap_classes() {
		$layout = $this->get_instance_value( 'layout' );

		$classes = [
			'pp-posts',
			'pp-posts-skin-' . $this->get_id(),
		];

		if ( 'yes' === $this->get_instance_value( 'button_alignment' ) ) {
			$classes[] = 'pp-posts-align-buttons';
		}

		if ( 'carousel' === $layout ) {
			$classes[] = 'pp-posts-carousel';
			$classes[] = 'pp-swiper-slider';
			$classes[] = 'swiper';
		} elseif ( 'masonry' === $layout ) {
			$classes[] = 'pp-posts-masonry';
			$classes[] = 'pp-posts-grid';
		} else {
			$classes[] = 'elementor-grid';
			$classes[] = 'pp-posts-grid';
		}

		return PP_Helper::apply_deprecated_filter(
			'ppe_posts_wrap_classes',
			'powerpack_elements_posts_wrap_classes',
			$classes,
			[],
			'2.9.10'
		);
	}

	/**
	 * Classes for each post's outer wrapper.
	 *
	 * @access public
	 *
	 * @return string Space-separated class names.
	 */
	public function get_item_wrap_classes() {
		$layout = $this->get_instance_value( 'layout' );

		$classes = [ 'pp-post-wrap' ];

		if ( 'carousel' === $layout ) {
			$classes[] = 'pp-carousel-item-wrap swiper-slide';
		} elseif ( 'masonry' === $layout ) {
			$classes[] = 'pp-grid-item-wrap';
		} else {
			$classes[] = 'pp-grid-item-wrap elementor-grid-item';
		}

		return implode( ' ', $classes );
	}

	/**
	 * Classes for each post's inner item.
	 *
	 * @access public
	 *
	 * @return string Space-separated class names.
	 */
	public function get_item_classes() {
		$layout = $this->get_instance_value( 'layout' );

		$classes = [];

		$classes[] = 'pp-post';

		if ( 'carousel' === $layout ) {
			$classes[] = 'pp-carousel-item';
		} else {
			$classes[] = 'pp-grid-item';
		}

		return implode( ' ', $classes );
	}

	/**
	 * Sort content parts or meta items by their Order controls.
	 *
	 * @access public
	 *
	 * @param array $items Item names, e.g. from Module::get_post_parts().
	 *
	 * @return array|null Item name => order, lowest first; null when $items is empty.
	 */
	public function get_ordered_items( $items ) {

		if ( ! $items ) {
			return;
		}

		$ordered_items = [];

		foreach ( $items as $item ) {
			$order = $this->get_instance_value( $item . '_order' );

			$order = ( $order ) ? $order : 1;

			$ordered_items[ $item ] = $order;
		}

		asort( $ordered_items );

		return $ordered_items;
	}

	/**
	 * Render post meta output on the frontend.
	 *
	 * Written in PHP and used to generate the final HTML.
	 *
	 * @access protected
	 */
	protected function render_post_meta() {
		$settings  = $this->parent->get_settings_for_display();
		$post_meta = $this->get_instance_value( 'post_meta' );

		if ( 'yes' === $post_meta ) {
			PP_Helper::do_deprecated_action(
				'ppe_before_single_post_meta',
				'powerpack_elements_before_single_post_meta',
				[ get_the_ID(), $settings ],
				'2.9.10'
			);
			?>
			<div class="pp-post-meta">
				<?php
					$meta_items = $this->get_ordered_items( Module::get_meta_items() );

				foreach ( $meta_items as $meta_item => $index ) {
					if ( 'author' === $meta_item ) {
						// Post Author
						$this->render_meta_item( 'author' );
					}

					if ( 'date' === $meta_item ) {
						// Post Date
						$this->render_meta_item( 'date' );
					}

					if ( 'comments' === $meta_item ) {
						// Post Comments
						$this->render_meta_item( 'comments' );
					}
				}
				?>
			</div>
			<?php
			PP_Helper::do_deprecated_action(
				'ppe_after_single_post_meta',
				'powerpack_elements_after_single_post_meta',
				[ get_the_ID(), $settings ],
				'2.9.10'
			);
		}
	}

	/**
	 * Open the markup shared by every skin's post item.
	 *
	 * Prints the item wrapper, the inner item and the hooks around them, so each
	 * skin only renders what goes inside. Close it with render_post_body_close().
	 *
	 * @since 3.3.0
	 * @access protected
	 *
	 * @param string $extra_class Extra class for the inner item, e.g. a state class.
	 */
	protected function render_post_body_open( $extra_class = '' ) {
		$settings = $this->parent->get_settings_for_display();
		$layout   = $this->get_instance_value( 'layout' );

		$item_attrs = 'class="' . esc_attr( trim( $this->get_item_classes() . ' ' . $extra_class ) ) . '" role="article"';

		// Name the article by its title only when the title is printed, so the reference never dangles.
		if ( 'yes' === $this->get_instance_value( 'post_title' ) && '' !== get_the_title() ) {
			$item_attrs .= ' aria-labelledby="' . esc_attr( 'pp-post-title-' . get_the_ID() . '-' . $this->parent->get_id() ) . '"';
		}

		PP_Helper::do_deprecated_action(
			'ppe_before_single_post_wrap',
			'powerpack_elements_before_single_post_wrap',
			[ get_the_ID(), $settings ],
			'2.9.10'
		);
		?>
		<?php if ( 'carousel' === $layout ) : ?>
		<div <?php post_class( $this->get_item_wrap_classes() ); ?> role="group" aria-roledescription="slide">
		<?php else : ?>
		<div <?php post_class( $this->get_item_wrap_classes() ); ?>>
		<?php endif; ?>
			<?php
			PP_Helper::do_deprecated_action(
				'ppe_before_single_post',
				'powerpack_elements_before_single_post',
				[ get_the_ID(), $settings ],
				'2.9.10'
			);
			?>
			<div <?php echo $item_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>>
		<?php
	}

	/**
	 * Close the markup opened by render_post_body_open().
	 *
	 * @since 3.3.0
	 * @access protected
	 */
	protected function render_post_body_close() {
		$settings = $this->parent->get_settings_for_display();
		?>
			</div>
			<?php
			PP_Helper::do_deprecated_action(
				'ppe_after_single_post',
				'powerpack_elements_after_single_post',
				[ get_the_ID(), $settings ],
				'2.9.10'
			);
			?>
		</div>
		<?php
		PP_Helper::do_deprecated_action(
			'ppe_after_single_post_wrap',
			'powerpack_elements_after_single_post_wrap',
			[ get_the_ID(), $settings ],
			'2.9.10'
		);
	}

	/**
	 * Render the content parts a skin places together, in the order set in the Order section.
	 *
	 * @since 3.3.0
	 * @access protected
	 *
	 * @param array $parts Parts to render, from Module::get_post_parts(). Parts not listed are skipped.
	 */
	protected function render_content_parts( $parts ) {
		$content_parts = $this->get_ordered_items( Module::get_post_parts() );

		foreach ( $content_parts as $part => $index ) {
			if ( ! in_array( $part, $parts, true ) ) {
				continue;
			}

			switch ( $part ) {
				case 'thumbnail':
					$this->render_post_thumbnail();
					break;
				case 'terms':
					$this->render_terms();
					break;
				case 'title':
					$this->render_post_title();
					break;
				case 'meta':
					$this->render_post_meta();
					break;
				case 'excerpt':
					$this->render_excerpt();
					break;
				case 'button':
					$this->render_button();
					break;
			}
		}
	}

	/**
	 * Render post body output on the frontend.
	 *
	 * Written in PHP and used to generate the final HTML.
	 *
	 * @access protected
	 */
	protected function render_post_body() {
		$settings           = $this->parent->get_settings_for_display();
		$thumbnail_location = $this->get_instance_value( 'thumbnail_location' );
		$parts              = [ 'terms', 'title', 'meta', 'excerpt' ];

		if ( 'inside' === $thumbnail_location ) {
			$parts[] = 'thumbnail';
		}

		$this->render_post_body_open();

		if ( 'outside' === $thumbnail_location ) {
			$this->render_post_thumbnail();
		}

		PP_Helper::do_deprecated_action(
			'ppe_before_single_post_content',
			'powerpack_elements_before_single_post_content',
			[ get_the_ID(), $settings ],
			'2.9.10'
		);
		?>
		<div class="pp-post-content-wrap">
			<div class="pp-post-content">
				<?php $this->render_content_parts( $parts ); ?>
			</div>
			<?php
			// The button sits below the content in every position, so "Read More Button" order has no effect here.
			$this->render_button();
			?>
		</div>
		<?php
		PP_Helper::do_deprecated_action(
			'ppe_after_single_post_content',
			'powerpack_elements_after_single_post_content',
			[ get_the_ID(), $settings ],
			'2.9.10'
		);

		$this->render_post_body_close();
	}

	/**
	 * Render Search Form HTML.
	 *
	 * Returns the Search Form HTML.
	 *
	 * @since 1.4.11.0
	 * @access public
	 */
	public function render_search() {
		$settings = $this->parent->get_settings_for_display();
		?>
		<div class="pp-posts-empty">
			<?php if ( $settings['nothing_found_message'] ) { ?>
				<p><?php echo wp_kses_post( $settings['nothing_found_message'] ); ?></p>
			<?php } ?>

			<?php if ( 'yes' === $settings['show_search_form'] ) { ?>
				<?php
				// The form reflects the visitor's ?s= value; keep it out of the_content's shortcode pass.
				echo PP_Helper::encode_shortcode_brackets( get_search_form( [ 'echo' => false ] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core search form, escaped by core.
				?>
			<?php } ?>
		</div>
		<?php
	}

	/**
	 * Carousel Settings.
	 *
	 * @access public
	 */
	public function slider_settings() {
		$center_mode     = $this->get_instance_value( 'center_mode' );
		$autoplay        = $this->get_instance_value( 'autoplay' );
		$autoplay_speed  = $this->get_instance_value( 'autoplay_speed' );
		$arrows          = $this->get_instance_value( 'arrows' );
		$dots            = $this->get_instance_value( 'dots' );
		$animation_speed = $this->get_instance_value( 'animation_speed' );
		$infinite_loop   = $this->get_instance_value( 'infinite_loop' );
		$pause_on_hover  = $this->get_instance_value( 'pause_on_hover' );

		$effect = ( $this->get_instance_value( 'carousel_effect' ) ) ? $this->get_instance_value( 'carousel_effect' ) : 'slide';

		$col_spacing   = $this->get_instance_value( 'posts_horizontal_spacing' );
		$space_between = ( isset( $col_spacing['size'] ) && '' !== $col_spacing['size'] ) ? $col_spacing['size'] : 25;

		if ( 'slide' === $effect ) {
			$control_col      = $this->get_control_id( 'columns' );
			$control_col_tab  = $this->get_control_id( 'columns_tablet' );
			$control_col_mob  = $this->get_control_id( 'columns_mobile' );
			$display_settings = $this->parent->get_settings_for_display();

			$slides_to_show          = ( ! empty( $display_settings[ $control_col ] ) ) ? absint( $display_settings[ $control_col ] ) : ( ( ! empty( $this->get_instance_value( 'columns' ) ) ) ? absint( $this->get_instance_value( 'columns' ) ) : 3 );
			$slides_to_show_tablet   = ( ! empty( $display_settings[ $control_col_tab ] ) ) ? absint( $display_settings[ $control_col_tab ] ) : ( ( ! empty( $this->get_instance_value( 'columns_tablet' ) ) ) ? absint( $this->get_instance_value( 'columns_tablet' ) ) : 2 );
			$slides_to_show_mobile   = ( ! empty( $display_settings[ $control_col_mob ] ) ) ? absint( $display_settings[ $control_col_mob ] ) : ( ( ! empty( $this->get_instance_value( 'columns_mobile' ) ) ) ? absint( $this->get_instance_value( 'columns_mobile' ) ) : 1 );
			$slides_to_scroll        = ( ! empty( $this->get_instance_value( 'slides_to_scroll' ) ) ) ? absint( $this->get_instance_value( 'slides_to_scroll' ) ) : 1;
			$slides_to_scroll_tablet = ( ! empty( $this->get_instance_value( 'slides_to_scroll_tablet' ) ) ) ? absint( $this->get_instance_value( 'slides_to_scroll_tablet' ) ) : 1;
			$slides_to_scroll_mobile = ( ! empty( $this->get_instance_value( 'slides_to_scroll_mobile' ) ) ) ? absint( $this->get_instance_value( 'slides_to_scroll_mobile' ) ) : 1;
		} else {
			$slides_to_show          = 1;
			$slides_to_show_tablet   = 1;
			$slides_to_show_mobile   = 1;
			$slides_to_scroll        = 1;
			$slides_to_scroll_tablet = 1;
			$slides_to_scroll_mobile = 1;
		}

		$slider_options = [
			'direction'        => 'horizontal',
			'effect'           => $effect,
			'speed'            => ( $animation_speed ) ? absint( $animation_speed ) : 600,
			'slides_per_view'  => $slides_to_show,
			'slides_to_scroll' => $slides_to_scroll,
			'space_between'    => $space_between,
			'centered_slides'  => ( 'yes' === $center_mode ),
			'loop'             => ( 'yes' === $infinite_loop ),
		];

		if ( 'yes' === $autoplay ) {
			$slider_options['autoplay'] = 'yes';

			$autoplay_speed = ( $autoplay_speed ) ? $autoplay_speed : 999999;

			$slider_options['autoplay_speed']       = $autoplay_speed;
			$slider_options['pause_on_hover']       = ( 'yes' === $pause_on_hover ) ? 'yes' : '';
			$slider_options['pause_on_interaction'] = ( 'yes' === $this->get_instance_value( 'pause_on_interaction' ) );
		}

		/*
		 * Swiper 8 registers its a11y module with enabled:true, so without this flag the
		 * arrows, dots and slides are named in Swiper's own hardcoded English. The flag
		 * swaps in PP_Helper::get_carousel_a11y_strings() and brings the keyboard module
		 * with it.
		 */
		$slider_options['a11y'] = 'yes';

		if ( 'yes' === $dots ) {
			$slider_options['pagination'] = 'bullets';
		}

		if ( 'yes' === $arrows ) {
			$slider_options['show_arrows'] = true;
		}

		$breakpoints = PP_Helper::elementor()->breakpoints->get_active_breakpoints();

		foreach ( $breakpoints as $device => $breakpoint ) {
			if ( in_array( $device, [ 'mobile', 'tablet', 'desktop' ], true ) ) {
				switch ( $device ) {
					case 'desktop':
						$slider_options['slides_per_view'] = $slides_to_show;
						$slider_options['slides_to_scroll'] = $slides_to_scroll;
						break;
					case 'tablet':
						$slider_options['slides_per_view_tablet'] = $slides_to_show_tablet;
						$slider_options['slides_to_scroll_tablet'] = $slides_to_scroll_tablet;
						break;
					case 'mobile':
						$slider_options['slides_per_view_mobile'] = $slides_to_show_mobile;
						$slider_options['slides_to_scroll_mobile'] = $slides_to_scroll_mobile;
						break;
				}
			} else {
				$device_col = $this->get_control_id( 'columns_' . $device );
				if ( ! empty( $display_settings[ $device_col ] ) ) {
					$slider_options[ 'slides_per_view_' . $device ] = absint( $display_settings[ $device_col ] );
				} elseif ( ( ! empty( $this->get_instance_value( 'columns_' . $device ) ) ) ) {
					$slider_options[ 'slides_per_view_' . $device ] = absint( $this->get_instance_value( 'columns_' . $device ) );
				}

				if ( ( ! empty( $this->get_instance_value( 'slides_to_scroll_' . $device ) ) ) ) {
					$slider_options[ 'slides_to_scroll_' . $device ] = absint( $this->get_instance_value( 'slides_to_scroll_' . $device ) );
				}
			}

			// Per-breakpoint slide gap for every active breakpoint (incl. custom ones).
			if ( 'desktop' !== $device ) {
				$device_spacing = $this->get_instance_value( 'posts_horizontal_spacing_' . $device );

				if ( isset( $device_spacing['size'] ) && '' !== $device_spacing['size'] ) {
					$slider_options[ 'space_between_' . $device ] = $device_spacing['size'];
				}
			}
		}

		$this->parent->add_render_attribute(
			'posts-wrap',
			[
				'data-slider-settings' => wp_json_encode( $slider_options ),
			]
		);
	}

	/**
	 * Render the carousel dots.
	 *
	 * Written in PHP and used to generate the final HTML.
	 *
	 * @access protected
	 */
	protected function render_dots() {
		$dots   = $this->get_instance_value( 'dots' );
		$layout = $this->get_instance_value( 'layout' );

		if ( 'carousel' !== $layout ) {
			return;
		}

		if ( 'yes' === $dots ) {
			?>
			<!-- Add Pagination -->
			<div class="swiper-pagination swiper-pagination-<?php echo esc_attr( $this->parent->get_id() ); ?>"></div>
			<?php
		}
	}

	/**
	 * Render the carousel arrows.
	 *
	 * Written in PHP and used to generate the final HTML.
	 *
	 * @access protected
	 */
	protected function render_arrows() {
		if ( 'carousel' !== $this->get_instance_value( 'layout' ) ) {
			return;
		}

		PP_Helper::render_arrows(
			$this->parent,
			[
				'prefix'        => $this->get_id() . '_',
				// The slides wrapper, which is what Swiper points the arrows at too once it runs.
				'aria_controls' => 'pp-posts-carousel-' . $this->parent->get_id(),
			]
		);
	}

	/**
	 * Whether the posts can change in place (AJAX pagination).
	 *
	 * That is the only thing that announces into the .pp-posts-status live region,
	 * so the region is printed only when it is on.
	 *
	 * @since 3.3.0
	 * @access protected
	 *
	 * @return bool
	 */
	protected function has_ajax_updates() {
		if ( 'carousel' === $this->get_instance_value( 'layout' ) ) {
			return false;
		}

		$settings        = $this->parent->get_settings_for_display();
		$pagination_type = $this->get_instance_value( 'pagination_type' );

		if ( in_array( $pagination_type, [ 'load_more', 'infinite' ], true ) ) {
			return true;
		}

		return in_array( $pagination_type, [ 'numbers', 'numbers_and_prev_next' ], true )
			&& 'yes' === $this->get_instance_value( 'pagination_ajax' )
			&& 'main' !== $settings['query_type'];
	}

	/**
	 * Render posts grid widget output on the frontend.
	 *
	 * Written in PHP and used to generate the final HTML.
	 *
	 * @access protected
	 */
	public function render() {
		$settings = $this->parent->get_settings_for_display();

		$query_type          = $settings['query_type'];
		$layout              = $this->get_instance_value( 'layout' );
		$pagination_type     = $this->get_instance_value( 'pagination_type' );
		$pagination_position = $this->get_instance_value( 'pagination_position' );
		$equal_height        = $this->get_instance_value( 'equal_height' );
		$direction           = $this->get_instance_value( 'direction' );
		$skin                = $this->get_id();
		$posts_outer_wrap    = $this->get_posts_outer_wrap_classes();
		$posts_wrap          = $this->get_posts_wrap_classes();
		$page_id             = '';
		if ( null !== \Elementor\Plugin::$instance->documents->get_current() ) {
			$page_id = \Elementor\Plugin::$instance->documents->get_current()->get_main_id();
		}

		$this->parent->add_render_attribute( 'posts-container', 'class', $posts_outer_wrap );
		if ( 'carousel' === $layout ) {
			$this->parent->add_render_attribute( 'posts-container', 'role', 'region' );
			$this->parent->add_render_attribute( 'posts-container', 'aria-roledescription', 'carousel' );
			$this->parent->add_render_attribute( 'posts-container', 'aria-label', esc_attr__( 'Posts Carousel', 'powerpack-lite-for-elementor' ) );
		}

		/*
		 * A grid is not a landmark: every Posts widget on a page added another region with
		 * the same "Posts" name.
		 */

		$this->parent->add_render_attribute( 'posts-wrap', 'class', $posts_wrap );

		if ( 'carousel' === $layout ) {
			if ( 'yes' === $equal_height ) {
				$this->parent->add_render_attribute( 'posts-wrap', 'data-equal-height', 'yes' );
			}
			if ( 'right' === $direction ) {
				$this->parent->add_render_attribute( 'posts-wrap', 'dir', 'rtl' );
			}
		}

		$this->parent->add_render_attribute(
			'posts-wrap',
			[
				'data-query-type' => $query_type,
				'data-layout'     => $layout,
				'data-page'       => $page_id,
				'data-skin'       => $skin,
			]
		);

		$filter   = '';
		$taxonomy = '';

		$this->parent->query_posts( $filter, $taxonomy );
		$query = $this->parent->get_query();

		if ( 'carousel' === $layout ) {
			$this->slider_settings();
		}

		if ( ! $query->found_posts ) {
			?>
			<div <?php echo wp_kses_post( $this->parent->get_render_attribute_string( 'posts-container' ) ); ?>>
			<?php
			$this->render_search();
			?>
			</div>
			<?php
			return;
		}

		PP_Helper::do_deprecated_action(
			'ppe_before_posts_outer_wrap',
			'powerpack_elements_before_posts_outer_wrap',
			[ $settings ],
			'2.9.10'
		);
		?>
		<div <?php echo wp_kses_post( $this->parent->get_render_attribute_string( 'posts-container' ) ); ?>>
			<?php
			PP_Helper::do_deprecated_action(
				'ppe_before_posts_wrap',
				'powerpack_elements_before_posts_wrap',
				[ $settings ],
				'2.9.10'
			);
			?>

			<?php if ( 'carousel' !== $layout ) { ?>
				<?php if ( ( 'numbers' === $pagination_type || 'numbers_and_prev_next' === $pagination_type ) && ( 'top' === $pagination_position || 'top-bottom' === $pagination_position ) ) { ?>
				<div class="pp-posts-pagination-wrap pp-posts-pagination-top">
					<?php
						$this->render_pagination();
					?>
				</div>
				<?php } ?>
			<?php } ?>

			<div <?php echo wp_kses_post( $this->parent->get_render_attribute_string( 'posts-wrap' ) ); ?>>
				<?php if ( 'carousel' === $layout ) : ?>
					<div class="swiper-wrapper" id="<?php echo esc_attr( 'pp-posts-carousel-' . $this->parent->get_id() ); ?>">
				<?php endif; ?>
					<?php
					$i = 1;
					$first_post_title = '';

					if ( $query->have_posts() ) :
						while ( $query->have_posts() ) :
							$query->the_post();

							if ( 1 === $i ) {
								$first_post_title = PP_Helper::neutralize_shortcodes( get_the_title() );
							}

							$this->render_post_body();

							$i++;

						endwhile;
					endif;
					wp_reset_postdata();
					?>
				<?php if ( 'carousel' === $layout ) : ?>
					</div>
				<?php endif; ?>
			</div>
			<?php
				$this->render_dots();

				$this->render_arrows();

			if ( 'carousel' === $layout ) {
				$initial_status = PP_Helper::get_slide_status_text(
					1,
					max( 1, $i - 1 ),
					! empty( $first_post_title ) ? $first_post_title : ''
				);
				printf(
					'<div class="elementor-screen-only pp-post-carousel-status" aria-live="polite" aria-atomic="true" id="pp-post-carousel-status-%1$s">%2$s</div>',
					esc_attr( $this->parent->get_id() ),
					esc_html( $initial_status )
				);
			}
			?>
			<?php if ( $this->has_ajax_updates() ) { ?>
			<div class="elementor-screen-only pp-posts-status" aria-live="polite" aria-atomic="true"></div>
			<?php } ?>

			<?php
			PP_Helper::do_deprecated_action(
				'ppe_after_posts_wrap',
				'powerpack_elements_after_posts_wrap',
				[ $settings ],
				'2.9.10'
			);
			?>

			<?php if ( 'load_more' === $pagination_type || 'infinite' === $pagination_type ) { ?>
			<div class="pp-posts-loader"></div>
			<?php } ?>

			<?php
			if ( 'load_more' === $pagination_type || 'infinite' === $pagination_type ) {
				$pagination_bottom = true;
			} elseif ( ( 'numbers' === $pagination_type || 'numbers_and_prev_next' === $pagination_type ) && ( '' === $pagination_position || 'bottom' === $pagination_position || 'top-bottom' === $pagination_position ) ) {
				$pagination_bottom = true;
			} else {
				$pagination_bottom = false;
			}
			?>

			<?php if ( 'carousel' !== $layout ) { ?>
				<?php if ( $pagination_bottom ) { ?>
				<div class="pp-posts-pagination-wrap pp-posts-pagination-bottom">
					<?php
						$this->render_pagination();
					?>
				</div>
				<?php } ?>
			<?php } ?>
		</div>

		<?php
		PP_Helper::do_deprecated_action(
			'ppe_after_posts_outer_wrap',
			'powerpack_elements_after_posts_outer_wrap',
			[ $settings ],
			'2.9.10'
		);
		?>
		<?php
	}
}
