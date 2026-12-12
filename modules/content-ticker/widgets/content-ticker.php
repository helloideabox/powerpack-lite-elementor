<?php
namespace PowerpackElementsLite\Modules\ContentTicker\Widgets;

use PowerpackElementsLite\Base\Powerpack_Widget;
use PowerpackElementsLite\Classes\PP_Helper;
use PowerpackElementsLite\Classes\PP_Config;
use PowerpackElementsLite\Classes\PP_Posts_Helper;

// Elementor Classes
use Elementor\Controls_Manager;
use Elementor\Utils;
use Elementor\Icons_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;
use Elementor\Modules\DynamicTags\Module as TagsModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Content Ticker Widget
 */
class Content_Ticker extends Powerpack_Widget {

	/**
	 * Number of rendered items, used in the initial slide status.
	 *
	 * @since 3.1.0
	 * @var int
	 */
	public $total_slides = 1;

	/**
	 * Plain-text title of the first item, appended to the initial slide status.
	 *
	 * @since 3.1.0
	 * @var string
	 */
	public $first_slide_label = '';

	/**
	 * Posts query render() runs to count the items before any markup is printed,
	 * read back by render_source_posts().
	 *
	 * @since 3.3.0
	 * @var \WP_Query|null
	 */
	protected $posts_query = null;

	/**
	 * Retrieve content ticker widget name.
	 *
	 * @access public
	 *
	 * @return string Widget name.
	 */
	public function get_name() {
		return parent::get_widget_name( 'Content_Ticker' );
	}

	/**
	 * Retrieve content ticker widget title.
	 *
	 * @access public
	 *
	 * @return string Widget title.
	 */
	public function get_title() {
		return parent::get_widget_title( 'Content_Ticker' );
	}

	/**
	 * Retrieve content ticker widget icon.
	 *
	 * @access public
	 *
	 * @return string Widget icon.
	 */
	public function get_icon() {
		return parent::get_widget_icon( 'Content_Ticker' );
	}

	/**
	 * Get widget keywords.
	 *
	 * Retrieve the list of keywords the widget belongs to.
	 *
	 * @since 1.4.13.1
	 * @access public
	 *
	 * @return array Widget keywords.
	 */
	public function get_keywords() {
		return parent::get_widget_keywords( 'Content_Ticker' );
	}

	/**
	 * Retrieve the list of scripts the content ticker widget depended on.
	 *
	 * Used to set scripts dependencies required to run the widget.
	 *
	 * @return array Widget scripts dependencies.
	 */
	public function get_script_depends() {
		return [
			'swiper',
			'pp-carousel',
		];
	}

	/**
	 * Get style dependencies.
	 *
	 * Retrieve the list of style dependencies the widget requires.
	 *
	 * @since 2.8.0
	 * @access public
	 *
	 * @return array Widget style dependencies.
	 */
	public function get_style_depends(): array {
		return [ 'e-swiper', 'pp-swiper', 'widget-pp-content-ticker' ];
	}

	public function has_widget_inner_wrapper(): bool {
		return ! PP_Helper::is_feature_active( 'e_optimized_markup' );
	}

	/**
	 * Whether the widget's output can change without the page being saved.
	 *
	 * The posts source renders a live query, so Elementor must never cache the markup.
	 *
	 * @since 3.3.0
	 * @access protected
	 *
	 * @return bool
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * Register content ticker widget controls.
	 *
	 * Adds different input fields to allow the user to change and customize the widget settings.
	 *
	 * @since 2.0.3
	 * @access protected
	 */
	protected function register_controls() {
		/* Content Tab */
		$this->register_content_general_controls();
		$this->register_content_meta_controls();
		$this->register_content_ticker_items_controls();
		$this->register_query_section_controls();
		$this->register_content_heading_controls();
		$this->register_content_ticker_settings_controls();

		/* Style Tab */
		$this->register_style_heading_controls();
		$this->register_style_content_controls();
		$this->register_style_image_controls();
		$this->register_style_arrows_controls();
	}

	/**
	 * Register Content Ticker General Controls.
	 *
	 * @access protected
	 */
	protected function register_content_general_controls() {
		/**
		 * Content Tab: General
		 */
		$this->start_controls_section(
			'section_general',
			[
				'label' => __( 'General', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'source',
			[
				'label'   => __( 'Source', 'powerpack-lite-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'options' => [
					'custom' => __( 'Custom', 'powerpack-lite-for-elementor' ),
					'posts'  => __( 'Posts', 'powerpack-lite-for-elementor' ),
				],
				'default' => 'posts',
			]
		);

		$this->add_control(
			'link_type',
			[
				'label'   => __( 'Link Type', 'powerpack-lite-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'options' => [
					''      => __( 'None', 'powerpack-lite-for-elementor' ),
					'title' => __( 'Title', 'powerpack-lite-for-elementor' ),
					'image' => __( 'Image', 'powerpack-lite-for-elementor' ),
					'both'  => __( 'Title + Image', 'powerpack-lite-for-elementor' ),
				],
				'default' => '',
			]
		);

		$this->add_control(
			'posts_count',
			[
				'label'     => __( 'Posts Count', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 4,
				'min'       => 1,
				'condition' => [
					'source' => 'posts',
				],
			]
		);

		$this->add_control(
			'post_image',
			[
				'label'        => __( 'Post Image', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'show',
				'label_on'     => __( 'Show', 'powerpack-lite-for-elementor' ),
				'label_off'    => __( 'Hide', 'powerpack-lite-for-elementor' ),
				'return_value' => 'show',
				'condition'    => [
					'source' => 'posts',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			[
				'name'      => 'image_size',
				'label'     => __( 'Image Size', 'powerpack-lite-for-elementor' ),
				'default'   => 'medium_large',
				'condition' => [
					'source'     => 'posts',
					'post_image' => 'show',
				],
			]
		);

		$this->add_responsive_control(
			'layout',
			[
				'label'                => __( 'Layout', 'powerpack-lite-for-elementor' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => [
					'row'    => [
						'title' => __( 'Inline', 'powerpack-lite-for-elementor' ),
						'icon'  => is_rtl() ? 'eicon-arrow-left' : 'eicon-arrow-right',
					],
					'column' => [
						'title' => __( 'Stacked', 'powerpack-lite-for-elementor' ),
						'icon'  => 'eicon-arrow-down',
					],
				],
				'default'              => 'row',
				'mobile_default'       => 'column',
				'toggle'               => false,
				'selectors_dictionary' => [
					'row'    => 'flex-direction: row; --pp-content-ticker-heading-min-width: auto; --pp-content-ticker-heading-arrow: block; --pp-content-ticker-nav-justify: normal;',
					'column' => 'flex-direction: column; --pp-content-ticker-heading-min-width: 100%; --pp-content-ticker-heading-arrow: none; --pp-content-ticker-nav-justify: center;',
				],
				'selectors'            => [
					'{{WRAPPER}} .pp-content-ticker-container' => '{{VALUE}}',
				],
			]
		);

		$this->add_control(
			'title_html_tag',
			[
				'label'   => __( 'Title HTML Tag', 'powerpack-lite-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => [
					'h1'   => __( 'H1', 'powerpack-lite-for-elementor' ),
					'h2'   => __( 'H2', 'powerpack-lite-for-elementor' ),
					'h3'   => __( 'H3', 'powerpack-lite-for-elementor' ),
					'h4'   => __( 'H4', 'powerpack-lite-for-elementor' ),
					'h5'   => __( 'H5', 'powerpack-lite-for-elementor' ),
					'h6'   => __( 'H6', 'powerpack-lite-for-elementor' ),
					'div'  => __( 'div', 'powerpack-lite-for-elementor' ),
					'span' => __( 'span', 'powerpack-lite-for-elementor' ),
					'p'    => __( 'p', 'powerpack-lite-for-elementor' ),
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Register Content Ticker Post Meta Controls.
	 *
	 * @access protected
	 */
	protected function register_content_meta_controls() {
		/**
		 * Content Tab: Post Meta
		 */
		$this->start_controls_section(
			'section_post_meta',
			[
				'label'     => __( 'Post Meta', 'powerpack-lite-for-elementor' ),
				'condition' => [
					'source' => 'posts',
				],
			]
		);

		$this->add_control(
			'post_meta',
			[
				'label'              => __( 'Post Meta', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::SWITCHER,
				'default'            => '',
				'label_on'           => __( 'Show', 'powerpack-lite-for-elementor' ),
				'label_off'          => __( 'Hide', 'powerpack-lite-for-elementor' ),
				'return_value'       => 'yes',
				'frontend_available' => true,
				'condition'          => [
					'source' => 'posts',
				],
			]
		);

		$this->add_control(
			'post_date',
			[
				'label'              => __( 'Date', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::SWITCHER,
				'default'            => '',
				'label_on'           => __( 'Show', 'powerpack-lite-for-elementor' ),
				'label_off'          => __( 'Hide', 'powerpack-lite-for-elementor' ),
				'return_value'       => 'yes',
				'condition'          => [
					'source'    => 'posts',
					'post_meta' => 'yes',
				],
			]
		);

		$this->add_control(
			'post_time',
			[
				'label'              => __( 'Time', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::SWITCHER,
				'default'            => '',
				'label_on'           => __( 'Show', 'powerpack-lite-for-elementor' ),
				'label_off'          => __( 'Hide', 'powerpack-lite-for-elementor' ),
				'return_value'       => 'yes',
				'condition'          => [
					'source'    => 'posts',
					'post_meta' => 'yes',
				],
			]
		);

		$this->add_control(
			'datetime_separator',
			[
				'label'       => __( 'Date Time Separator', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => false,
				'default'     => 'at',
				'condition'   => [
					'source'    => 'posts',
					'post_meta' => 'yes',
					'post_time' => 'yes',
				],
			]
		);

		$this->add_control(
			'datetime_icon',
			[
				'label'            => __( 'Date Time Icon', 'powerpack-lite-for-elementor' ),
				'type'             => Controls_Manager::ICONS,
				'label_block'      => false,
				'skin'             => 'inline',
				'default'          => [
					'value'   => 'fas fa-calendar-alt',
					'library' => 'fa-solid',
				],
				'recommended'     => [
					'fa-regular' => [
						'calendar',
						'calendar-alt',
						'calendar-check',
						'calendar-day',
						'clock',
					],
					'fa-solid'   => [
						'calendar',
						'calendar-alt',
						'calendar-check',
						'clock',
					],
				],
				'conditions'       => [
					'relation' => 'and',
					'terms'    => [
						[
							'name'     => 'source',
							'operator' => '==',
							'value'    => 'posts',
						],
						[
							'name'     => 'post_meta',
							'operator' => '==',
							'value'    => 'yes',
						],
						[
							'relation' => 'or',
							'terms'    => [
								[
									'name'     => 'post_date',
									'operator' => '==',
									'value'    => 'yes',
								],
								[
									'name'     => 'post_time',
									'operator' => '==',
									'value'    => 'yes',
								],
							],
						],
					],
				],
			]
		);

		$this->add_control(
			'post_author',
			[
				'label'              => __( 'Author', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::SWITCHER,
				'default'            => 'yes',
				'return_value'       => 'yes',
				'frontend_available' => true,
				'condition'          => [
					'source'    => 'posts',
					'post_meta' => 'yes',
				],
			]
		);

		$this->add_control(
			'select_author_icon',
			[
				'label'            => __( 'Author Icon', 'powerpack-lite-for-elementor' ),
				'type'             => Controls_Manager::ICONS,
				'fa4compatibility' => 'author_icon',
				'label_block'      => false,
				'skin'             => 'inline',
				'default'          => [
					'value'   => 'fas fa-user',
					'library' => 'fa-solid',
				],
				'recommended'     => [
					'fa-regular' => [
						'user',
						'user-circle',
					],
					'fa-solid'   => [
						'user',
						'user-alt',
						'user-check',
						'user-circle',
						'user-graduate',
						'user-md',
						'user-nurse',
						'user-secret',
						'user-tie',
					],
				],
				'condition'        => [
					'source'      => 'posts',
					'post_author' => 'yes',
					'post_meta'   => 'yes',
				],
			]
		);

		$this->add_control(
			'post_category',
			[
				'label'              => __( 'Category', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::SWITCHER,
				'default'            => 'yes',
				'return_value'       => 'yes',
				'frontend_available' => true,
				'condition'          => [
					'source'    => 'posts',
					'post_meta' => 'yes',
				],
			]
		);

		$this->add_control(
			'select_category_icon',
			[
				'label'            => __( 'Category Icon', 'powerpack-lite-for-elementor' ),
				'type'             => Controls_Manager::ICONS,
				'fa4compatibility' => 'category_icon',
				'label_block'      => false,
				'skin'             => 'inline',
				'default'          => [
					'value'   => 'fas fa-folder-open',
					'library' => 'fa-solid',
				],
				'recommended'     => [
					'fa-regular' => [
						'folder',
						'folder-open',
					],
					'fa-solid'   => [
						'folder',
						'folder-open',
						'tag',
					],
				],
				'condition'        => [
					'source'        => 'posts',
					'post_category' => 'yes',
					'post_meta'     => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Register Content Ticker Items Controls.
	 *
	 * @access protected
	 */
	protected function register_content_ticker_items_controls() {
		/**
		 * Content Tab: Ticker Items
		 */
		$this->start_controls_section(
			'section_ticker_items',
			[
				'label'     => __( 'Ticker Items', 'powerpack-lite-for-elementor' ),
				'condition' => [
					'source' => 'custom',
				],
			]
		);

		$repeater = new Repeater();

		$repeater->start_controls_tabs( 'ticker_items_tabs' );

		$repeater->start_controls_tab( 'tab_ticker_items_content', [ 'label' => __( 'Content', 'powerpack-lite-for-elementor' ) ] );

			$repeater->add_control(
				'ticker_title',
				[
					'label'       => __( 'Title', 'powerpack-lite-for-elementor' ),
					'type'        => Controls_Manager::TEXT,
					'label_block' => false,
					'default'     => '',
				]
			);

			$repeater->add_control(
				'link',
				[
					'label'       => __( 'Link', 'powerpack-lite-for-elementor' ),
					'type'        => Controls_Manager::URL,
					'dynamic'     => [
						'active'     => true,
						'categories' => [
							TagsModule::POST_META_CATEGORY,
							TagsModule::URL_CATEGORY,
						],
					],
					'placeholder' => 'https://www.your-link.com',
					'default'     => [
						'url' => '',
					],
				]
			);

		$repeater->end_controls_tab();

		$repeater->start_controls_tab( 'tab_ticker_items_image', [ 'label' => __( 'Image', 'powerpack-lite-for-elementor' ) ] );

		$repeater->add_control(
			'ticker_image',
			[
				'label'        => __( 'Show Image', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'label_on'     => __( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => __( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
			]
		);

		$repeater->add_control(
			'image',
			[
				'label'      => __( 'Choose Image', 'powerpack-lite-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::MEDIA,
				'default'    => [
					'url' => \Elementor\Utils::get_placeholder_image_src(),
				],
				'conditions' => [
					'terms' => [
						[
							'name'     => 'ticker_image',
							'operator' => '==',
							'value'    => 'yes',
						],
					],
				],
			]
		);

		$repeater->add_group_control(
			Group_Control_Image_Size::get_type(),
			[
				'name'       => 'image',
				'exclude'    => [ 'custom' ],
				'include'    => [],
				'default'    => 'large',
				'conditions' => [
					'terms' => [
						[
							'name'     => 'ticker_image',
							'operator' => '==',
							'value'    => 'yes',
						],
					],
				],
			]
		);

		$repeater->end_controls_tab();

		$repeater->end_controls_tabs();

		$this->add_control(
			'items',
			[
				'label'       => '',
				'type'        => Controls_Manager::REPEATER,
				'default'     => [
					[
						'ticker_title' => __( 'Content Ticker Item 1', 'powerpack-lite-for-elementor' ),
					],
					[
						'ticker_title' => __( 'Content Ticker Item 2', 'powerpack-lite-for-elementor' ),
					],
					[
						'ticker_title' => __( 'Content Ticker Item 3', 'powerpack-lite-for-elementor' ),
					],
					[
						'ticker_title' => __( 'Content Ticker Item 4', 'powerpack-lite-for-elementor' ),
					],
				],
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ ticker_title }}}',
				'condition'   => [
					'source' => 'custom',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Register Content Query Controls.
	 *
	 * @access protected
	 */
	protected function register_query_section_controls() {
		/**
		 * Content Tab: Query
		 */
		$this->start_controls_section(
			'section_post_query',
			[
				'label'     => __( 'Query', 'powerpack-lite-for-elementor' ),
				'condition' => [
					'source' => 'posts',
				],
			]
		);

		$this->add_control(
			'post_type',
			[
				'label'     => __( 'Post Type', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => PP_Posts_Helper::get_post_types(),
				'default'   => 'post',
				'condition' => [
					'source' => 'posts',
				],
			]
		);

		$post_types = PP_Posts_Helper::get_post_types();

		foreach ( $post_types as $post_type_slug => $post_type_label ) {

			$taxonomy = PP_Posts_Helper::get_post_taxonomies( $post_type_slug );

			if ( ! empty( $taxonomy ) ) {

				foreach ( $taxonomy as $index => $tax ) {

					$terms = get_terms( $index );

					$tax_terms = [];

					if ( ! empty( $terms ) ) {

						foreach ( $terms as $term_index => $term_obj ) {

							$tax_terms[ $term_obj->term_id ] = $term_obj->name;
						}

						if ( 'post_tag' === $index ) {
							$tax_control_key = 'tags';
						} elseif ( 'category' === $index ) {
							$tax_control_key = 'categories';
						} else {
							$tax_control_key = $index . '_' . $post_type_slug;
						}

						// Taxonomy filter type
						$this->add_control(
							$index . '_' . $post_type_slug . '_filter_type',
							[
								/* translators: %s Label */
								'label'       => sprintf( __( '%s Filter Type', 'powerpack-lite-for-elementor' ), $tax->label ),
								'type'        => Controls_Manager::SELECT,
								'default'     => 'IN',
								'label_block' => true,
								'options'     => [
									/* translators: %s label */
									'IN'     => sprintf( __( 'Include %s', 'powerpack-lite-for-elementor' ), $tax->label ),
									/* translators: %s label */
									'NOT IN' => sprintf( __( 'Exclude %s', 'powerpack-lite-for-elementor' ), $tax->label ),
								],
								'separator'   => 'before',
								'condition'   => [
									'source'    => 'posts',
									'post_type' => $post_type_slug,
								],
							]
						);

						// Add control for all taxonomies.
						/*
						$this->add_control(
							$tax_control_key,
							[
								'label'       => $tax->label,
								'type'        => Controls_Manager::SELECT2,
								'multiple'    => true,
								'default'     => '',
								'label_block' => true,
								'options'     => $tax_terms,
								'condition'   => [
									'source'    => 'posts',
									'post_type' => $post_type_slug,
								],
							]
						);*/

						$this->add_control(
							$tax_control_key,
							[
								'label'        => $tax->label,
								'type'         => 'pp-query',
								'post_type'    => $post_type_slug,
								'options'      => [],
								'label_block'  => true,
								'multiple'     => true,
								'query_type'   => 'terms',
								'object_type'  => $index,
								'include_type' => true,
								'condition'    => [
									'source'    => 'posts',
									'post_type' => $post_type_slug,
								],
							]
						);

					}
				}
			}
		}

		$this->add_control(
			'author_filter_type',
			[
				'label'       => __( 'Authors Filter Type', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'author__in',
				'label_block' => true,
				'separator'   => 'before',
				'options'     => [
					'author__in'     => __( 'Include Authors', 'powerpack-lite-for-elementor' ),
					'author__not_in' => __( 'Exclude Authors', 'powerpack-lite-for-elementor' ),
				],
				'condition'   => [
					'source' => 'posts',
				],
			]
		);

		$this->add_control(
			'authors',
			[
				'label'       => __( 'Authors', 'powerpack-lite-for-elementor' ),
				'type'        => 'pp-query',
				'label_block' => true,
				'multiple'    => true,
				'query_type'  => 'authors',
				'condition'   => [
					'source' => 'posts',
				],
			]
		);

		$post_types = PP_Posts_Helper::get_post_types();

		foreach ( $post_types as $post_type_slug => $post_type_label ) {

			$posts_all = PP_Posts_Helper::get_all_posts_by_type( $post_type_slug );

			if ( 'post' === $post_type_slug ) {
				$posts_control_key = 'exclude_posts';
			} else {
				$posts_control_key = $post_type_slug . '_filter';
			}

			$this->add_control(
				$post_type_slug . '_filter_type',
				[
					'label'       => sprintf(
						/* translators: %s: Post type label. */
						esc_html__( '%s Filter Type', 'powerpack-lite-for-elementor' ),
						esc_html( $post_type_label )
					),
					'type'        => Controls_Manager::SELECT,
					'default'     => 'post__not_in',
					'label_block' => true,
					'separator'   => 'before',
					'options'     => [
						'post__in'     => sprintf(
							/* translators: %s: Post type label. */
							esc_html__( 'Include %s', 'powerpack-lite-for-elementor' ),
							esc_html( $post_type_label )
						),
						'post__not_in' => sprintf(
							/* translators: %s: Post type label. */
							esc_html__( 'Exclude %s', 'powerpack-lite-for-elementor' ),
							esc_html( $post_type_label )
						),
					],
					'condition'   => [
						'source'    => 'posts',
						'post_type' => $post_type_slug,
					],
				]
			);

			// $this->add_control(
			// $posts_control_key,
			// [
			// * translators: %s Label */
			// 'label'       => $post_type_label,
			// 'type'        => Controls_Manager::SELECT2,
			// 'default'     => '',
			// 'multiple'     => true,
			// 'label_block' => true,
			// 'options'     => $posts_all,
			// 'condition'   => [
			// 'source'    => 'posts',
			// 'post_type' => $post_type_slug,
			// ],
			// ]
			// );

			$this->add_control(
				$posts_control_key,
				[
					/* translators: %s Label */
					'label'       => $post_type_label,
					'type'        => 'pp-query',
					'default'     => '',
					'multiple'    => true,
					'label_block' => true,
					'query_type'  => 'posts',
					'object_type' => $post_type_slug,
					'condition'   => [
						'source'    => 'posts',
						'post_type' => $post_type_slug,
					],
				]
			);
		}

		$this->add_control(
			'select_date',
			[
				'label'       => __( 'Date', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => [
					'anytime' => __( 'All', 'powerpack-lite-for-elementor' ),
					'today'   => __( 'Past Day', 'powerpack-lite-for-elementor' ),
					'week'    => __( 'Past Week', 'powerpack-lite-for-elementor' ),
					'month'   => __( 'Past Month', 'powerpack-lite-for-elementor' ),
					'quarter' => __( 'Past Quarter', 'powerpack-lite-for-elementor' ),
					'year'    => __( 'Past Year', 'powerpack-lite-for-elementor' ),
					'exact'   => __( 'Custom', 'powerpack-lite-for-elementor' ),
				],
				'default'     => 'anytime',
				'label_block' => false,
				'multiple'    => false,
				'separator'   => 'before',
				'condition'   => [
					'source' => 'posts',
				],
			]
		);

		$this->add_control(
			'date_before',
			[
				'label'       => __( 'Before', 'powerpack-lite-for-elementor' ),
				'description' => __( 'Setting a ‘Before’ date will show all the posts published until the chosen date (inclusive).', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::DATE_TIME,
				'label_block' => false,
				'multiple'    => false,
				'placeholder' => __( 'Choose', 'powerpack-lite-for-elementor' ),
				'condition'   => [
					'source'      => 'posts',
					'select_date' => 'exact',
				],
			]
		);

		$this->add_control(
			'date_after',
			[
				'label'       => __( 'After', 'powerpack-lite-for-elementor' ),
				'description' => __( 'Setting an ‘After’ date will show all the posts published since the chosen date (inclusive).', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::DATE_TIME,
				'label_block' => false,
				'multiple'    => false,
				'placeholder' => __( 'Choose', 'powerpack-lite-for-elementor' ),
				'condition'   => [
					'source'      => 'posts',
					'select_date' => 'exact',
				],
			]
		);

		$this->add_control(
			'order',
			[
				'label'     => __( 'Order', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => [
					'DESC' => __( 'Descending', 'powerpack-lite-for-elementor' ),
					'ASC'  => __( 'Ascending', 'powerpack-lite-for-elementor' ),
				],
				'default'   => 'DESC',
				'separator' => 'before',
				'condition' => [
					'source' => 'posts',
				],
			]
		);

		$this->add_control(
			'orderby',
			[
				'label'     => __( 'Order By', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => [
					'date'          => __( 'Date', 'powerpack-lite-for-elementor' ),
					'modified'      => __( 'Last Modified Date', 'powerpack-lite-for-elementor' ),
					'rand'          => __( 'Random', 'powerpack-lite-for-elementor' ),
					'comment_count' => __( 'Comment Count', 'powerpack-lite-for-elementor' ),
					'title'         => __( 'Title', 'powerpack-lite-for-elementor' ),
					'ID'            => __( 'Post ID', 'powerpack-lite-for-elementor' ),
					'author'        => __( 'Post Author', 'powerpack-lite-for-elementor' ),
				],
				'default'   => 'date',
				'condition' => [
					'source' => 'posts',
				],
			]
		);

		$this->add_control(
			'sticky_posts',
			[
				'label'        => __( 'Sticky Posts', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'label_on'     => __( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => __( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'separator'    => 'before',
				'condition'    => [
					'source' => 'posts',
				],
			]
		);

		$this->add_control(
			'all_sticky_posts',
			[
				'label'        => __( 'Show Only Sticky Posts', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'label_on'     => __( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => __( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'condition'    => [
					'source'       => 'posts',
					'sticky_posts' => 'yes',
				],
			]
		);

		$this->add_control(
			'offset',
			[
				'label'       => __( 'Offset', 'powerpack-lite-for-elementor' ),
				'description' => __( 'Use this setting to skip this number of initial posts', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => '',
				'separator'   => 'before',
				'condition'   => [
					'source' => 'posts',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Register Content Ticker Heading Controls.
	 *
	 * @access protected
	 */
	protected function register_content_heading_controls() {
		/**
		 * Content Tab: Heading
		 */
		$this->start_controls_section(
			'section_heading',
			[
				'label' => __( 'Header', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'show_heading',
			[
				'label'        => __( 'Show Heading', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'label_on'     => __( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => __( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
			]
		);

		$this->add_control(
			'heading',
			[
				'label'     => __( 'Heading Text', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Trending Now', 'powerpack-lite-for-elementor' ),
				'condition' => [
					'show_heading' => 'yes',
				],
			]
		);

		$this->add_control(
			'selected_icon',
			[
				'label'            => __( 'Icon', 'powerpack-lite-for-elementor' ),
				'type'             => Controls_Manager::ICONS,
				'fa4compatibility' => 'heading_icon',
				'default'          => [
					'value'   => 'fas fa-bolt',
					'library' => 'fa-solid',
				],
				'condition'        => [
					'show_heading' => 'yes',
				],
			]
		);

		$this->add_control(
			'heading_icon_position',
			[
				'label'       => __( 'Icon Position', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::CHOOSE,
				'label_block' => false,
				'toggle'      => false,
				'default'     => 'left',
				// 'left' and 'right' put the icon before and after the text, which flips on
				// RTL sites, so they are offered as Before and After and the icons swap.
				'options'     => [
					'left'  => [
						'title' => __( 'Before', 'powerpack-lite-for-elementor' ),
						'icon'  => is_rtl() ? 'eicon-h-align-right' : 'eicon-h-align-left',
					],
					'right' => [
						'title' => __( 'After', 'powerpack-lite-for-elementor' ),
						'icon'  => is_rtl() ? 'eicon-h-align-left' : 'eicon-h-align-right',
					],
				],
				'condition'   => [
					'show_heading' => 'yes',
				],
			]
		);

		$this->add_control(
			'heading_arrow',
			[
				'label'        => __( 'Arrow', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'label_on'     => __( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => __( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'condition'    => [
					'show_heading' => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Register Content Ticker Settings Controls.
	 *
	 * @access protected
	 */
	protected function register_content_ticker_settings_controls() {
		/**
		 * Content Tab: Ticker Settings
		 */
		$this->start_controls_section(
			'section_additional_options',
			[
				'label' => __( 'Ticker Settings', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'ticker_effect',
			[
				'label'       => __( 'Effect', 'powerpack-lite-for-elementor' ),
				'description' => __( 'Sets transition effect', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'fade',
				'options'     => [
					'slide' => __( 'Slide', 'powerpack-lite-for-elementor' ),
					'fade'  => __( 'Fade', 'powerpack-lite-for-elementor' ),
				],
			]
		);

		$this->add_control(
			'slider_speed',
			[
				'label'       => __( 'Slider Speed', 'powerpack-lite-for-elementor' ),
				'description' => __( 'Duration of transition between slides (in ms)', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::SLIDER,
				'default'     => [ 'size' => 400 ],
				'range'       => [
					'px' => [
						'min'  => 100,
						'max'  => 3000,
						'step' => 1,
					],
				],
				'size_units'  => '',
			]
		);

		$this->add_control(
			'autoplay',
			[
				'label'              => __( 'Autoplay', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::SWITCHER,
				'default'            => 'yes',
				'label_on'           => __( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'          => __( 'No', 'powerpack-lite-for-elementor' ),
				'return_value'       => 'yes',
				'frontend_available' => true,
			]
		);

		$this->add_control(
			'pause_on_interaction',
			[
				'label'        => __( 'Pause on Interaction', 'powerpack-lite-for-elementor' ),
				'description'  => __( 'Disables autoplay completely on first interaction with the carousel.', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'label_on'     => __( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => __( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'condition'    => [
					'autoplay' => 'yes',
				],
			]
		);

		$this->add_control(
			'autoplay_speed',
			[
				'label'              => __( 'Autoplay Speed', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::NUMBER,
				'default'            => 3000,
				'min'                => 500,
				'max'                => 5000,
				'step'               => 1,
				'frontend_available' => true,
				'condition'          => [
					'autoplay' => 'yes',
				],
			]
		);

		$this->add_control(
			'loop',
			[
				'label'              => __( 'Infinite Loop', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::SWITCHER,
				'default'            => 'yes',
				'label_on'           => __( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'          => __( 'No', 'powerpack-lite-for-elementor' ),
				'return_value'       => 'yes',
				'frontend_available' => true,
			]
		);

		$this->add_control(
			'grab_cursor',
			[
				'label'              => __( 'Grab Cursor', 'powerpack-lite-for-elementor' ),
				'description'        => __( 'Shows grab cursor when you hover over the slider', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::SWITCHER,
				'default'            => '',
				'label_on'           => __( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'          => __( 'No', 'powerpack-lite-for-elementor' ),
				'return_value'       => 'yes',
				'frontend_available' => true,
			]
		);

		$this->add_control(
			'navigation_heading',
			[
				'label'     => __( 'Navigation', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'arrows',
			[
				'label'        => __( 'Arrows', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'label_on'     => __( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => __( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
			]
		);

		$this->end_controls_section();
	}


	/**
	 * Register Content Ticker Heading Controls in Style Tabs.
	 *
	 * @access protected
	 */
	protected function register_style_heading_controls() {
		/**
		 * Style Tab: Heading
		 */
		$this->start_controls_section(
			'section_heading_style',
			[
				'label'     => __( 'Header', 'powerpack-lite-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					'show_heading' => 'yes',
				],
			]
		);

		// The saved 'left' and 'right' print flex-start and flex-end, which follow the
		// writing direction, so they are offered as Start and End and the icons swap on
		// RTL sites. The saved values stay as they are, so existing pages don't change.
		$start_icon = is_rtl() ? 'eicon-text-align-right' : 'eicon-text-align-left';
		$end_icon   = is_rtl() ? 'eicon-text-align-left' : 'eicon-text-align-right';

		$this->add_control(
			'heading_alignment',
			[
				'label'     => __( 'Alignment', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => [
					'left'   => [
						'title' => __( 'Start', 'powerpack-lite-for-elementor' ),
						'icon'  => $start_icon,
					],
					'center' => [
						'title' => __( 'Center', 'powerpack-lite-for-elementor' ),
						'icon'  => 'eicon-text-align-center',
					],
					'right'  => [
						'title' => __( 'End', 'powerpack-lite-for-elementor' ),
						'icon'  => $end_icon,
					],
				],
				'default'   => 'left',
				'prefix_class' => 'pp-content-ticker-heading-',
			]
		);

		$this->add_responsive_control(
			'heading_padding',
			[
				'label'      => __( 'Padding', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-content-ticker-heading' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'heading_bg',
			[
				'label'     => __( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-content-ticker-heading' => 'background-color: {{VALUE}}',
					'{{WRAPPER}} .pp-content-ticker-heading:after' => 'border-inline-start-color: {{VALUE}}',
				],
				'condition' => [
					'show_heading' => 'yes',
				],
			]
		);

		$this->add_control(
			'heading_color',
			[
				'label'     => __( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => [
					'{{WRAPPER}} .pp-content-ticker-heading' => 'color: {{VALUE}}',
					'{{WRAPPER}} .pp-content-ticker-heading .pp-icon svg' => 'fill: {{VALUE}}',
				],
				'condition' => [
					'show_heading' => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'        => 'heading_border',
				'label'       => __( 'Border', 'powerpack-lite-for-elementor' ),
				'placeholder' => '1px',
				'default'     => '1px',
				'selector'    => '{{WRAPPER}} .pp-content-ticker-heading',
				'condition'   => [
					'show_heading' => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'heading_typography',
				'label'    => __( 'Typography', 'powerpack-lite-for-elementor' ),
				'selector' => '{{WRAPPER}} .pp-content-ticker-heading',
			]
		);

		$this->add_responsive_control(
			'heading_width',
			[
				'label'      => __( 'Width', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'range'      => [
					'px' => [
						'min'  => 20,
						'max'  => 500,
						'step' => 1,
					],
				],
				'size_units' => [ 'px', '%' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-content-ticker-heading' => 'width: {{SIZE}}{{UNIT}};',
				],
				'condition'  => [
					'show_heading' => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Register Content Ticker Content Controls in Style Tabs.
	 *
	 * @access protected
	 */
	protected function register_style_content_controls() {
		/**
		 * Style Tab: Content
		 */
		$this->start_controls_section(
			'section_content_ticker_style',
			[
				'label' => __( 'Content', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'content_padding',
			[
				'label'      => __( 'Padding', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-content-ticker-wrap' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->start_controls_tabs( 'content_tabs' );

		$this->start_controls_tab( 'tab_content_normal', [ 'label' => __( 'Normal', 'powerpack-lite-for-elementor' ) ] );

		$this->add_control(
			'content_bg',
			[
				'label'     => __( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-content-ticker-container' => 'background-color: {{VALUE}}',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'        => 'content_border',
				'label'       => __( 'Border', 'powerpack-lite-for-elementor' ),
				'placeholder' => '1px',
				'default'     => '1px',
				'selector'    => '{{WRAPPER}} .pp-content-ticker-container',
			]
		);

		$this->add_control(
			'content_border_radius',
			[
				'label'      => __( 'Border Radius', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-content-ticker-container' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'heading_title',
			[
				'label'     => __( 'Title', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'title_text_color',
			[
				'label'     => __( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-content-ticker-item-title' => 'color: {{VALUE}}',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'title_typography',
				'label'    => __( 'Typography', 'powerpack-lite-for-elementor' ),
				'selector' => '{{WRAPPER}} .pp-content-ticker-item-title',
			]
		);

		$this->add_responsive_control(
			'title_margin_bottom',
			[
				'label'      => __( 'Bottom Spacing', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 100,
						'step' => 1,
					],
				],
				'size_units' => [ 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-content-ticker-item-title' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'heading_meta',
			[
				'label'     => __( 'Post Meta', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => [
					'source'    => 'posts',
					'post_meta' => 'yes',
				],
			]
		);

		$this->add_control(
			'meta_color',
			[
				'label'     => __( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-content-ticker-meta' => 'color: {{VALUE}}',
					'{{WRAPPER}} .pp-content-ticker-meta .pp-icon svg' => 'fill: {{VALUE}}',
				],
				'condition' => [
					'source'    => 'posts',
					'post_meta' => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'      => 'meta_typography',
				'label'     => __( 'Typography', 'powerpack-lite-for-elementor' ),
				'selector'  => '{{WRAPPER}} .pp-content-ticker-meta',
				'condition' => [
					'source'    => 'posts',
					'post_meta' => 'yes',
				],
			]
		);

		$this->add_control(
			'meta_items_spacing',
			[
				'label'      => __( 'Items Spacing', 'powerpack-lite-for-elementor' ),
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
					'{{WRAPPER}} .pp-content-ticker-meta > span:not(:last-child)' => 'margin-inline-end: {{SIZE}}{{UNIT}};',
				],
				'condition'  => [
					'source'    => 'posts',
					'post_meta' => 'yes',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_content_hover', [ 'label' => __( 'Hover', 'powerpack-lite-for-elementor' ) ] );

		$this->add_control(
			'content_bg_hover',
			[
				'label'     => __( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-content-ticker-container:hover' => 'background-color: {{VALUE}}',
				],
			]
		);

		$this->add_control(
			'content_border_color_hover',
			[
				'label'     => __( 'Border Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-content-ticker-container:hover' => 'border-color: {{VALUE}}',
				],
			]
		);

		$this->add_control(
			'content_title_color_hover',
			[
				'label'     => __( 'Title Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-content-ticker-item-title:hover' => 'color: {{VALUE}}',
				],
			]
		);

		$this->add_control(
			'meta_color_hover',
			[
				'label'     => __( 'Post Meta Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-content-ticker-meta > span:hover' => 'color: {{VALUE}}',
					'{{WRAPPER}} .pp-content-ticker-meta > span:hover .pp-icon svg' => 'fill: {{VALUE}}',
				],
				'condition' => [
					'source'    => 'posts',
					'post_meta' => 'yes',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * Register Content Ticker Image Controls in Style Tabs.
	 *
	 * @access protected
	 */
	protected function register_style_image_controls() {
		/**
		 * Style Tab: Image
		 */
		$this->start_controls_section(
			'section_image_style',
			[
				'label' => __( 'Image', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'        => 'image_border',
				'label'       => __( 'Border', 'powerpack-lite-for-elementor' ),
				'placeholder' => '1px',
				'default'     => '1px',
				'selector'    => '{{WRAPPER}} .pp-content-ticker-image',
			]
		);

		$this->add_control(
			'image_border_radius',
			[
				'label'      => __( 'Border Radius', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-content-ticker-image, {{WRAPPER}} .pp-content-ticker-image img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'image_width',
			[
				'label'      => __( 'Width', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 500,
						'step' => 1,
					],
				],
				'size_units' => [ 'px', '%' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-content-ticker-image' => 'width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'image_margin',
			[
				'label'       => __( 'Margin', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::DIMENSIONS,
				'size_units'  => [ 'px', '%' ],
				'placeholder' => [
					'top'    => '',
					'right'  => '',
					'bottom' => '',
					'left'   => '',
				],
				'selectors'   => [
					'{{WRAPPER}} .pp-content-ticker-image' => 'margin-top: {{TOP}}{{UNIT}}; margin-left: {{LEFT}}{{UNIT}}; margin-right: {{RIGHT}}{{UNIT}}; margin-bottom: {{BOTTOM}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Register Content Ticker Arrows Controls in Style Tabs.
	 *
	 * @access protected
	 */
	protected function register_style_arrows_controls() {
		/**
		 * Style Tab: Arrows
		 * -------------------------------------------------
		 */
		$this->start_controls_section(
			'section_arrows_style',
			[
				'label'     => __( 'Arrows', 'powerpack-lite-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					'arrows' => 'yes',
				],
			]
		);

		$this->add_control(
			'select_arrow',
			[
				'label'                  => __( 'Choose Arrow', 'powerpack-lite-for-elementor' ),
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
			]
		);

		$this->add_responsive_control(
			'arrows_size',
			[
				'label'      => __( 'Arrows Size', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'default'    => [ 'size' => '22' ],
				'range'      => [
					'px' => [
						'min'  => 15,
						'max'  => 100,
						'step' => 1,
					],
				],
				'size_units' => [ 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .elementor-swiper-button' => 'font-size: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->start_controls_tabs( 'tabs_arrows_style' );

		$this->start_controls_tab(
			'tab_arrows_normal',
			[
				'label' => __( 'Normal', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'arrows_bg_color_normal',
			[
				'label'     => __( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .elementor-swiper-button' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'arrows_color_normal',
			[
				'label'     => __( 'Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .elementor-swiper-button' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'        => 'arrows_border_normal',
				'label'       => __( 'Border', 'powerpack-lite-for-elementor' ),
				'placeholder' => '1px',
				'default'     => '1px',
				'selector'    => '{{WRAPPER}} .elementor-swiper-button',
			]
		);

		$this->add_control(
			'arrows_border_radius_normal',
			[
				'label'      => __( 'Border Radius', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em' ],
				'selectors'  => [
					'{{WRAPPER}} .elementor-swiper-button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_arrows_hover',
			[
				'label' => __( 'Hover', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'arrows_bg_color_hover',
			[
				'label'     => __( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .elementor-swiper-button:hover' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'arrows_color_hover',
			[
				'label'     => __( 'Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .elementor-swiper-button:hover' => 'color: {{VALUE}};',
					'{{WRAPPER}} .elementor-swiper-button:hover svg' => 'fill: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'arrows_border_color_hover',
			[
				'label'     => __( 'Border Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .elementor-swiper-button:hover' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'arrows_spacing',
			[
				'label'      => __( 'Spacing', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'default'    => [ 'size' => '' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 100,
						'step' => 1,
					],
				],
				'size_units' => [ 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .elementor-swiper-button-prev' => 'margin-inline-end: {{SIZE}}{{UNIT}};',
				],
				'separator'  => 'before',
			]
		);

		$this->add_responsive_control(
			'arrows_padding',
			[
				'label'      => __( 'Padding', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'selectors'  => [
					'{{WRAPPER}} .elementor-swiper-button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();

	}

	/**
	 * Slider Settings.
	 *
	 * @access public
	 */
	public function slider_settings() {
		$settings = $this->get_settings_for_display();

		$slider_options = [
			'direction'       => 'horizontal',
			'speed'           => ( $settings['slider_speed']['size'] ) ? $settings['slider_speed']['size'] : 400,
			'effect'          => ( $settings['ticker_effect'] ) ? $settings['ticker_effect'] : 'fade',
			'slides_per_view' => 1,
			'auto_height'     => false,
			'loop'            => ( 'yes' === $settings['loop'] ) ? 'yes' : '',
		];

		if ( 'yes' === $settings['grab_cursor'] ) {
			$slider_options['grab_cursor'] = true;
		}

		if ( 'yes' === $settings['autoplay'] ) {
			$autoplay_speed = 999999;
			$slider_options['autoplay'] = 'yes';

			if ( ! empty( $settings['autoplay_speed'] ) ) {
				$autoplay_speed = $settings['autoplay_speed'];
			}

			$slider_options['autoplay_speed'] = $autoplay_speed;
			$slider_options['pause_on_interaction'] = ( 'yes' === $settings['pause_on_interaction'] ) ? 'yes' : '';
		}

		// Always on: with the Arrows setting off they still render for keyboard users (see render()).
		$slider_options['show_arrows'] = true;

		// Translated Swiper a11y strings. Swiper's keyboard module listens on the whole document,
		// so arrow keys pressed while reading the page would move the ticker.
		$slider_options['a11y']     = 'yes';
		$slider_options['keyboard'] = 'no';

		$this->add_render_attribute(
			'content-ticker',
			[
				'data-slider-settings' => wp_json_encode( $slider_options ),
			]
		);
	}

	/**
	 * Render content ticker widget output on the frontend.
	 *
	 * Written in PHP and used to generate the final HTML.
	 *
	 * @access protected
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();

		// Count the items before any markup, so an empty ticker prints nothing at all
		// rather than an empty carousel landmark, working arrows and "Slide 1 of 0".
		if ( 'posts' === $settings['source'] ) {
			$this->posts_query  = new \WP_Query( $this->get_posts_query_arguments() );
			$this->total_slides = $this->posts_query->post_count;
			$empty_message      = __( 'No posts match the query settings of this widget.', 'powerpack-lite-for-elementor' );
		} else {
			$this->posts_query  = null;
			$this->total_slides = count( $settings['items'] );
			$empty_message      = __( 'Add ticker items to show them here.', 'powerpack-lite-for-elementor' );
		}

		if ( ! $this->total_slides ) {
			$this->render_editor_placeholder( [
				'body' => $empty_message,
			] );

			return;
		}

		$has_heading = ( 'yes' === $settings['show_heading'] && $settings['heading'] );
		$heading_id  = 'pp-content-ticker-heading-' . $this->get_id();

		$this->first_slide_label = '';

		$this->add_render_attribute( 'content-ticker-container', 'class', 'pp-content-ticker-container' );
		$this->add_render_attribute( 'content-ticker-container', 'role', 'region' );
		$this->add_render_attribute( 'content-ticker-container', 'aria-roledescription', __( 'carousel', 'powerpack-lite-for-elementor' ) );

		// The visible heading names the region, so two tickers on one page are told apart.
		if ( $has_heading ) {
			$this->add_render_attribute( 'content-ticker-container', 'aria-labelledby', $heading_id );
		} else {
			$this->add_render_attribute( 'content-ticker-container', 'aria-label', __( 'Content Ticker', 'powerpack-lite-for-elementor' ) );
		}

		$this->add_render_attribute( 'content-ticker-navigation', 'class', 'pp-content-ticker-navigation' );

		// Arrows switched off still render so keyboard users can reach every item. While autoplay
		// runs they stay hidden until focused; without autoplay they are the only way to the other
		// items, so they stay visible.
		if ( 'yes' !== $settings['arrows'] && 'yes' === $settings['autoplay'] ) {
			$this->add_render_attribute( 'content-ticker-navigation', 'class', 'pp-content-ticker-navigation-auto' );
		}

		if ( 'yes' === $settings['show_heading'] && 'yes' === $settings['heading_arrow'] ) {
			$this->add_render_attribute( 'content-ticker-container', 'class', 'pp-content-ticker-heading-arrow' );
		}

		$this->add_render_attribute( 'content-ticker', 'class', [ 'pp-content-ticker', 'pp-swiper-slider' ] );

		$this->slider_settings();

		$this->add_render_attribute( 'content-ticker-wrap', 'class', [ 'pp-content-ticker-wrap', 'swiper-container-wrap' ] );

		if ( ! isset( $settings['heading_icon'] ) && ! Icons_Manager::is_migration_allowed() ) {
			// add old default
			$settings['heading_icon'] = 'fa fa-bolt';
		}

		$has_icon = ! empty( $settings['heading_icon'] );

		if ( $has_icon ) {
			$this->add_render_attribute( 'heading-icon-i', 'class', $settings['heading_icon'] );
			$this->add_render_attribute( 'heading-icon-i', 'aria-hidden', 'true' );
		}

		if ( ! $has_icon && ! empty( $settings['selected_icon']['value'] ) ) {
			$has_icon = true;
		}
		$migrated = isset( $settings['__fa4_migrated']['selected_icon'] );
		$is_new   = ! isset( $settings['heading_icon'] ) && Icons_Manager::is_migration_allowed();
		?>
		<div <?php $this->print_render_attribute_string( 'content-ticker-container' ); ?>>
			<?php if ( $has_heading ) { ?>
				<div class="pp-content-ticker-heading">
					<?php if ( $has_icon ) { ?>
						<?php
							$this->add_render_attribute(
								'heading-icon',
								'class',
								[
									'pp-content-ticker-heading-icon',
									'pp-icon',
								]
							);

						if ( 'right' === $settings['heading_icon_position'] ) {
							$this->add_render_attribute( 'heading-icon', 'class', 'pp-content-ticker-heading-icon-' . $settings['heading_icon_position'] );
						}
						?>
						<span <?php $this->print_render_attribute_string( 'heading-icon' ); ?>>
							<?php
							if ( $is_new || $migrated ) {
								Icons_Manager::render_icon( $settings['selected_icon'], [ 'aria-hidden' => 'true' ] );
							} elseif ( ! empty( $settings['heading_icon'] ) ) {
								?>
								<i <?php $this->print_render_attribute_string( 'heading-icon-i' ); ?>></i>
								<?php
							}
							?>
						</span>
					<?php } ?>
					<span class="pp-content-ticker-heading-text" id="<?php echo esc_attr( $heading_id ); ?>">
						<?php echo wp_kses_post( $settings['heading'] ); ?>
					</span>
				</div>
			<?php } ?>
			<div <?php $this->print_render_attribute_string( 'content-ticker-wrap' ); ?>>
				<div <?php $this->print_render_attribute_string( 'content-ticker' ); ?>>
					<div class="swiper-wrapper">
						<?php
						if ( 'posts' === $settings['source'] ) {
							$this->render_source_posts();
						} elseif ( 'custom' === $settings['source'] ) {
							$this->render_source_custom();
						}
						?>
					</div>
					<?php
					printf(
						'<div class="elementor-screen-only pp-content-ticker-status" aria-live="polite" id="pp-content-ticker-status-%1$s">%2$s</div>',
						esc_attr( $this->get_id() ),
						esc_html( PP_Helper::get_slide_status_text( 1, $this->total_slides, $this->first_slide_label ) )
					);
					?>
				</div>
			</div>
			<div <?php $this->print_render_attribute_string( 'content-ticker-navigation' ); ?>>
				<?php
					$this->render_arrows();
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render content ticker arrows output on the frontend.
	 *
	 * Written in PHP and used to generate the final HTML.
	 *
	 * @access protected
	 */
	protected function render_arrows() {
		$settings = $this->get_settings_for_display();

		$args = [
			'classes' => [ 'elementor-icon', 'elementor-swiper-button', 'elementor-swiper-button-{dir}', 'swiper-button-{dir}-{id}' ],
		];

		// With the setting off the arrows still render (render() decides whether they show), so the
		// toggle is bypassed and the icon falls back to the control's default.
		if ( 'yes' !== $settings['arrows'] ) {
			$args['toggle'] = '';
			$args['icon']   = ( ! empty( $settings['select_arrow']['value'] ) && ! empty( $settings['select_arrow']['library'] ) )
				? $settings['select_arrow']
				: [
					'value'   => 'fas fa-angle-right',
					'library' => 'fa-solid',
				];
		}

		PP_Helper::render_arrows( $this, $args );
	}

	/**
	 * Render custom content output on the frontend.
	 *
	 * Written in PHP and used to generate the final HTML.
	 *
	 * @access protected
	 */
	protected function render_source_custom() {
		$settings = $this->get_settings_for_display();

		$i = 1;

		foreach ( $settings['items'] as $index => $item ) {
			$item_key   = $this->get_repeater_setting_key( 'item', 'items', $index );
			$link_key   = $this->get_repeater_setting_key( 'link', 'items', $index );
			$title_key  = $this->get_repeater_setting_key( 'ticker_title', 'items', $index );
			$item_label = wp_strip_all_tags( $item['ticker_title'] );

			if ( 1 === $i ) {
				$this->first_slide_label = $item_label;
			}

			$this->add_render_attribute(
				$item_key,
				[
					'class'                => [
						'pp-content-ticker-item',
						'swiper-slide',
						'elementor-repeater-item-' . esc_attr( $item['_id'] ),
						'pp-content-ticker-content',
					],
					'role'                 => 'group',
					'aria-roledescription' => __( 'slide', 'powerpack-lite-for-elementor' ),
					'aria-label'           => PP_Helper::get_slide_label( $index + 1, $this->total_slides ),
					// Read by the carousel script to name the item in the slide status.
					'data-image-label'     => $item_label,
				]
			);

			$this->add_render_attribute( $title_key, 'class', 'pp-content-ticker-item-title' );

			if ( '' !== $settings['link_type'] && ! empty( $item['link']['url'] ) ) {
				$this->add_link_attributes( $link_key, $item['link'] );
			}
			?>
			<div <?php $this->print_render_attribute_string( $item_key ); ?>>
				<?php if ( 'yes' === $item['ticker_image'] && ! empty( $item['image']['url'] ) ) { ?>
					<div class="pp-content-ticker-image">
						<?php
						if ( ( 'image' === $settings['link_type'] || 'both' === $settings['link_type'] ) && ! empty( $item['link']['url'] ) ) {
							$img_link_key = 'img-link-' . $index;
							$this->add_link_attributes( $img_link_key, $item['link'] );

							// With Title + Image both links go to the same place, so the image link
							// is left out of the tab order and the accessibility tree.
							if ( 'both' === $settings['link_type'] ) {
								$this->add_render_attribute( $img_link_key, 'aria-hidden', 'true' );
								$this->add_render_attribute( $img_link_key, 'tabindex', '-1' );
							} else {
								// The plain-text title: markup the title field allows would otherwise be read out.
								$this->add_render_attribute( $img_link_key, 'aria-label', '' !== $item_label ? $item_label : __( 'View item', 'powerpack-lite-for-elementor' ) );
							}
							?>
							<a <?php $this->print_render_attribute_string( $img_link_key ); ?>>
								<?php echo PP_Helper::kses_image( Group_Control_Image_Size::get_attachment_image_html( $item ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by kses_image(). ?>
							</a>
							<?php
						} else {
							echo PP_Helper::kses_image( Group_Control_Image_Size::get_attachment_image_html( $item ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by kses_image().
						}
						?>
					</div>
				<?php } ?>
				<?php
				if ( '' !== $item['ticker_title'] ) {
					$title_tag      = PP_Helper::validate_html_tag( $settings['title_html_tag'] );
					$has_title_link = ( ( 'title' === $settings['link_type'] || 'both' === $settings['link_type'] ) && ! empty( $item['link']['url'] ) );
					?>
					<<?php echo esc_html( $title_tag ); ?> <?php $this->print_render_attribute_string( $title_key ); ?>>
						<?php
						if ( $has_title_link ) {
							?><a <?php $this->print_render_attribute_string( $link_key ); ?>><?php echo wp_kses_post( $item['ticker_title'] ); ?></a><?php
						} else {
							echo wp_kses_post( $item['ticker_title'] );
						}
						?>
					</<?php echo esc_html( $title_tag ); ?>>
					<?php
				}
				?>
			</div>
			<?php
			$i++;
		}
	}

	/**
	 * Render posts output on the frontend.
	 *
	 * Written in PHP and used to generate the final HTML. Reads the query render()
	 * already ran, so the item count is known before any markup is printed.
	 *
	 * @access protected
	 */
	protected function render_source_posts() {
		$settings    = $this->get_settings_for_display();
		$posts_query = $this->posts_query;

		if ( ! $posts_query instanceof \WP_Query ) {
			return;
		}

		$i = 1;

		// Each item looks up its featured image's attachment and metadata; prime
		// those caches in one go rather than with queries per item. An attachment
		// query's own posts are the images, so its caches are already primed.
		if ( 'show' === $settings['post_image'] && 'attachment' !== $settings['post_type'] ) {
			update_post_thumbnail_cache( $posts_query );
		}

		while ( $posts_query->have_posts() ) :
			$posts_query->the_post();

			$item_key   = 'content-ticker-item' . $i;
			$image_html = '';

			// Image Size is conditional on Post Image, so it is only in the display settings while the image shows.
			if ( 'show' === $settings['post_image'] && ( has_post_thumbnail() || 'attachment' === $settings['post_type'] ) ) {
				// Elementor resolves the image URL for the chosen size itself, and returns
				// nothing for an attachment that is not an image.
				$image_html = Group_Control_Image_Size::get_attachment_image_html(
					array_merge(
						$settings,
						[
							'image_size' => [
								'id' => ( 'attachment' === $settings['post_type'] ) ? get_the_ID() : get_post_thumbnail_id(),
							],
						]
					),
					'image_size'
				);
			}

			// Titles are printed in the host page's content; keep their brackets out of the_content's shortcode pass.
			$item_label = PP_Helper::neutralize_shortcodes( wp_strip_all_tags( get_the_title() ) );

			if ( 1 === $i ) {
				$this->first_slide_label = $item_label;
			}

			$this->add_render_attribute(
				$item_key,
				[
					'class'                => [
						'pp-content-ticker-item',
						'swiper-slide',
						'pp-content-ticker-item-' . intval( $i ),
						'pp-content-ticker-content',
					],
					'role'                 => 'group',
					'aria-roledescription' => __( 'slide', 'powerpack-lite-for-elementor' ),
					'aria-label'           => PP_Helper::get_slide_label( $i, $this->total_slides ),
					// Read by the carousel script to name the item in the slide status.
					'data-image-label'     => $item_label,
				]
			);
			?>
			<div <?php $this->print_render_attribute_string( $item_key ); ?>>
				<?php if ( '' !== $image_html ) { ?>
					<div class="pp-content-ticker-image">
						<?php
						if ( 'image' === $settings['link_type'] || 'both' === $settings['link_type'] ) {
							$img_link_key = 'img-link-' . $i;

							$this->add_render_attribute( $img_link_key, 'href', esc_url( get_permalink() ) );

							if ( 'both' === $settings['link_type'] ) {
								// The title link next to it already goes to the post.
								$this->add_render_attribute( $img_link_key, 'aria-hidden', 'true' );
								$this->add_render_attribute( $img_link_key, 'tabindex', '-1' );
							} else {
								// The plain-text title: markup in a post title would otherwise be read out.
								$this->add_render_attribute( $img_link_key, 'aria-label', '' !== $item_label ? $item_label : __( 'View item', 'powerpack-lite-for-elementor' ) );
							}
							?>
							<a <?php $this->print_render_attribute_string( $img_link_key ); ?>>
								<?php echo PP_Helper::kses_image( $image_html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by kses_image(). ?>
							</a>
							<?php
						} else {
							echo PP_Helper::kses_image( $image_html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by kses_image().
						}
						?>
					</div>
				<?php } ?>
				<div class="pp-content-ticker-item-title-wrap">
					<?php
					$title_tag      = PP_Helper::validate_html_tag( $settings['title_html_tag'] );
					$meta_id        = 'pp-content-ticker-meta-' . $this->get_id() . '-' . get_the_ID();
					$has_meta       = ( 'yes' === $settings['post_meta'] );
					$has_title_link = ( 'title' === $settings['link_type'] || 'both' === $settings['link_type'] );
					?>
					<<?php echo esc_html( $title_tag ); ?> class="pp-content-ticker-item-title">
						<?php
						if ( $has_title_link ) {
							$post_link_key = 'title-link-' . $i;
							$this->add_render_attribute( $post_link_key, 'href', esc_url( get_permalink() ) );
							if ( $has_meta ) {
								$this->add_render_attribute( $post_link_key, 'aria-describedby', $meta_id );
							}
							?><a <?php $this->print_render_attribute_string( $post_link_key ); ?>><?php echo PP_Helper::neutralize_shortcodes( wp_kses_post( get_the_title() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by wp_kses_post(). ?></a><?php
						} else {
							echo PP_Helper::neutralize_shortcodes( wp_kses_post( get_the_title() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by wp_kses_post().
						}
						?>
					</<?php echo esc_html( $title_tag ); ?>>
					<?php
					if ( $has_meta ) {
						$this->render_post_meta( $meta_id );
					}
					?>
				</div>
			</div>
			<?php
			$i++;
		endwhile;

		wp_reset_postdata();
	}

	/**
	 * Render the meta line (date and time, author, category) of the current post.
	 *
	 * @since 3.3.0
	 * @access protected
	 *
	 * @param string $meta_id Id of the meta line, which the title link points aria-describedby at.
	 */
	protected function render_post_meta( $meta_id ) {
		$settings = $this->get_settings_for_display();
		?>
		<div class="pp-content-ticker-meta" id="<?php echo esc_attr( $meta_id ); ?>">
			<?php if ( 'yes' === $settings['post_date'] || 'yes' === $settings['post_time'] ) { ?>
				<span class="pp-content-ticker-item-datetime">
					<span class="elementor-screen-only"><?php esc_html_e( 'Published:', 'powerpack-lite-for-elementor' ); ?></span>
					<?php if ( ! empty( $settings['datetime_icon']['value'] ) ) { ?>
						<span class="pp-content-ticker-meta-icon pp-icon">
							<?php Icons_Manager::render_icon( $settings['datetime_icon'], [ 'aria-hidden' => 'true' ] ); ?>
						</span>
					<?php } ?>
					<?php
					if ( 'yes' === $settings['post_date'] ) {
						echo esc_html( get_the_date() );
					}
					if ( 'yes' === $settings['post_date'] && 'yes' === $settings['post_time'] ) {
						echo ' ' . esc_html( $settings['datetime_separator'] ) . ' ';
					}
					if ( 'yes' === $settings['post_time'] ) {
						the_time();
					}
					?>
				</span>
			<?php } ?>
			<?php if ( 'yes' === $settings['post_author'] ) { ?>
				<span class="pp-content-author">
					<?php $this->render_meta_icon( 'select_author_icon', 'author_icon', 'fa fa-user' ); ?>
					<span class="elementor-screen-only"><?php esc_html_e( 'Author:', 'powerpack-lite-for-elementor' ); ?></span>
					<?php echo PP_Helper::neutralize_shortcodes( esc_html( get_the_author() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by esc_html(). ?>
				</span>
			<?php } ?>
			<?php if ( 'yes' === $settings['post_category'] ) { ?>
				<span class="pp-post-category">
					<?php $this->render_meta_icon( 'select_category_icon', 'category_icon', 'fa fa-folder-open' ); ?>
					<span class="elementor-screen-only"><?php esc_html_e( 'Category:', 'powerpack-lite-for-elementor' ); ?></span>
					<?php
					$category = get_the_category();
					if ( $category ) {
						echo esc_html( $category[0]->name );
					}
					?>
				</span>
			<?php } ?>
		</div>
		<?php
	}

	/**
	 * Render one post meta icon, from its icon control or from the Font Awesome 4
	 * setting that control migrated from.
	 *
	 * Each icon works out its own migration state and prints its own <i>: the author
	 * and category icons used to share one render attribute key, so every legacy icon
	 * carried the other's classes as well.
	 *
	 * @since 3.3.0
	 * @access protected
	 *
	 * @param string $control        Icon control name, e.g. 'select_author_icon'.
	 * @param string $legacy         Font Awesome 4 setting the control replaced, e.g. 'author_icon'.
	 * @param string $legacy_default Class that setting defaulted to before the migration.
	 */
	protected function render_meta_icon( $control, $legacy, $legacy_default ) {
		$settings          = $this->get_settings_for_display();
		$migration_allowed = Icons_Manager::is_migration_allowed();
		$has_legacy        = isset( $settings[ $legacy ] );
		$legacy_class      = $has_legacy ? $settings[ $legacy ] : ( $migration_allowed ? '' : $legacy_default );
		$use_control       = ( ! $has_legacy && $migration_allowed ) || isset( $settings['__fa4_migrated'][ $control ] );

		if ( empty( $legacy_class ) && empty( $settings[ $control ]['value'] ) ) {
			return;
		}
		?>
		<span class="pp-content-ticker-meta-icon pp-icon">
			<?php
			if ( $use_control ) {
				if ( ! empty( $settings[ $control ]['value'] ) ) {
					Icons_Manager::render_icon( $settings[ $control ], [ 'aria-hidden' => 'true' ] );
				}
			} elseif ( ! empty( $legacy_class ) ) {
				?>
				<i class="<?php echo esc_attr( $legacy_class ); ?>" aria-hidden="true"></i>
				<?php
			}
			?>
		</span>
		<?php
	}

	/**
	 * Get post query arguments.
	 *
	 * @access protected
	 */
	protected function get_posts_query_arguments() {
		$settings    = $this->get_settings();
		$posts_count = absint( $settings['posts_count'] );

		$settings['post_type'] = PP_Posts_Helper::sanitize_post_type( $settings['post_type'] );

		// Query Arguments
		$args = [
			'post_status'         => [ 'publish' ],
			'post_type'           => $settings['post_type'],
			'orderby'             => $settings['orderby'],
			'order'               => $settings['order'],
			'offset'              => $settings['offset'],
			'ignore_sticky_posts' => ( 'yes' === $settings['sticky_posts'] ) ? 0 : 1,
			'showposts'           => $posts_count,
			// The ticker never paginates, so the total match count is not needed.
			'no_found_rows'       => true,
		];

		// Author Filter
		if ( ! empty( $settings['authors'] ) ) {
			$author_filter_type = in_array( $settings['author_filter_type'], [ 'author__in', 'author__not_in' ], true ) ? $settings['author_filter_type'] : 'author__in';

			$args[ $author_filter_type ] = array_map( 'absint', (array) $settings['authors'] );
		}

		// Posts Filter
		$post_type = $settings['post_type'];

		if ( 'post' === $post_type ) {
			$posts_control_key = 'exclude_posts';
		} else {
			$posts_control_key = $post_type . '_filter';
		}

		if ( ! empty( $settings[ $posts_control_key ] ) ) {
			$posts_filter_type = ( isset( $settings[ $post_type . '_filter_type' ] ) && 'post__in' === $settings[ $post_type . '_filter_type' ] ) ? 'post__in' : 'post__not_in';

			$args[ $posts_filter_type ] = array_map( 'absint', (array) $settings[ $posts_control_key ] );
		}

		// Taxonomy Filter
		$taxonomy = PP_Posts_Helper::get_post_taxonomies( $post_type );

		if ( ! empty( $taxonomy ) && ! is_wp_error( $taxonomy ) ) {

			foreach ( $taxonomy as $index => $tax ) {

				if ( 'post_tag' === $index ) {
					$tax_control_key = 'tags';
				} elseif ( 'category' === $index ) {
					$tax_control_key = 'categories';
				} else {
					$tax_control_key = $index . '_' . $post_type;
				}

				if ( ! empty( $settings[ $tax_control_key ] ) ) {

					$operator = $settings[ $index . '_' . $post_type . '_filter_type' ];

					$args['tax_query'][] = [
						'taxonomy' => $index,
						'field'    => 'term_id',
						'terms'    => $settings[ $tax_control_key ],
						'operator' => $operator,
					];
				}
			}
		}

		if ( 'anytime' !== $settings['select_date'] ) {
			$select_date = $settings['select_date'];
			if ( ! empty( $select_date ) ) {
				$date_query = [];
				switch ( $select_date ) {
					case 'today':
						$date_query['after'] = '-1 day';
						break;

					case 'week':
						$date_query['after'] = '-1 week';
						break;

					case 'month':
						$date_query['after'] = '-1 month';
						break;

					case 'quarter':
						$date_query['after'] = '-3 month';
						break;

					case 'year':
						$date_query['after'] = '-1 year';
						break;

					case 'exact':
						$after_date = $settings['date_after'];
						if ( ! empty( $after_date ) ) {
							$date_query['after'] = $after_date;
						}
						$before_date = $settings['date_before'];
						if ( ! empty( $before_date ) ) {
							$date_query['before'] = $before_date;
						}
						$date_query['inclusive'] = true;
						break;
				}

				$args['date_query'] = $date_query;
			}
		}

		// Sticky Posts Filter
		if ( 'yes' === $settings['sticky_posts'] && 'yes' === $settings['all_sticky_posts'] ) {
			$post__in = get_option( 'sticky_posts' );

			$args['post__in'] = $post__in;
		}

		return $args;
	}
}
