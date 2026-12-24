<?php
/**
 * PowerPack WooCommerce Products.
 *
 * @package PowerpackElementsLite
 */

namespace PowerpackElementsLite\Modules\Woocommerce\Widgets;

use PowerpackElementsLite\Base\Powerpack_Widget;
use PowerpackElementsLite\Classes\PP_Helper;

use Elementor\Controls_Manager;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Image_Size;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Woo - Products widget.
 *
 * A product grid: the Grid layout and Skin 1 of PowerPack Pro's Woo - Products
 * widget. The Carousel layout, Skins 2 to 5, Quick View, the wishlist button,
 * the Main Query, Related, Upsells, Cross-Sells and Recently Viewed sources,
 * the Top Rated and Best Selling badges, the Swap Images hover effect and AJAX
 * pagination stay in Pro.
 *
 * Control names match Pro's, so a page keeps its settings when the site moves
 * to Pro. A widget saved with a Pro-only value keeps it and is drawn with the
 * nearest free equivalent, see the get_render_*() methods.
 */
class Woo_Products extends Powerpack_Widget {

	/**
	 * Number of products queried when the per page setting is missing or invalid.
	 *
	 * Matches the default of the 'products_per_page' control.
	 */
	const DEFAULT_PRODUCTS_PER_PAGE = 8;

	/**
	 * Skins this edition draws. Pro's Skins 2 to 5 are drawn as Skin 1.
	 */
	const FREE_SKINS = [ 'skin-1' ];

	/**
	 * Query sources this edition runs. Pro's other sources fall back to All Products.
	 */
	const FREE_SOURCES = [ 'all', 'custom', 'manual' ];

	/**
	 * Products query.
	 *
	 * @var \WP_Query|null
	 */
	private $query = null;

	/**
	 * Add to cart button labels, set while the loop runs.
	 *
	 * @var array
	 */
	private $add_to_cart_texts = [];

	/**
	 * Get the widget name Elementor stores in page data.
	 *
	 * @access public
	 *
	 * @return string Widget name.
	 */
	public function get_name() {
		return parent::get_widget_name( 'Woo_Products' );
	}

	/**
	 * Get the widget title shown in the panel.
	 *
	 * @access public
	 *
	 * @return string Widget title.
	 */
	public function get_title() {
		return parent::get_widget_title( 'Woo_Products' );
	}

	/**
	 * Get the widget icon shown in the panel.
	 *
	 * @access public
	 *
	 * @return string Widget icon.
	 */
	public function get_icon() {
		return parent::get_widget_icon( 'Woo_Products' );
	}

	/**
	 * Get widget keywords.
	 *
	 * @access public
	 *
	 * @return array Widget keywords.
	 */
	public function get_keywords() {
		return parent::get_widget_keywords( 'Woo_Products' );
	}

	/**
	 * Get the stylesheets this widget needs.
	 *
	 * @access public
	 *
	 * @return array Style handles.
	 */
	public function get_style_depends() {
		return [ 'widget-pp-woo-products' ];
	}

	/**
	 * Whether Elementor should wrap the widget in its own container.
	 *
	 * The widget renders its own wrapper, so the extra one is dropped whenever
	 * optimized markup is switched on.
	 *
	 * @access public
	 *
	 * @return bool
	 */
	public function has_widget_inner_wrapper(): bool {
		return ! PP_Helper::is_feature_active( 'e_optimized_markup' );
	}

	/**
	 * Product prices, stock and the cart change between visits, so the output
	 * must not be cached.
	 *
	 * @access protected
	 *
	 * @return bool
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * Get the products query built by query_posts().
	 *
	 * @access public
	 *
	 * @return \WP_Query|null Query object, or null before query_posts() has run.
	 */
	public function get_query() {
		return $this->query;
	}

	/**
	 * Get the label of a Pro-only select option.
	 *
	 * @access protected
	 *
	 * @param string $label Option label.
	 * @return string Label followed by "(Pro)".
	 */
	protected function get_pro_option_label( $label ) {
		return $label . ' (' . esc_html__( 'Pro', 'powerpack-lite-for-elementor' ) . ')';
	}

	/**
	 * Get the skin the widget actually renders.
	 *
	 * @access protected
	 *
	 * @param array $settings Widget settings.
	 * @return string Skin ID.
	 */
	protected function get_render_skin( $settings ) {
		$skin = isset( $settings['_skin'] ) ? $settings['_skin'] : '';

		return in_array( $skin, self::FREE_SKINS, true ) ? $skin : 'skin-1';
	}

	/**
	 * Get the query source the widget actually runs.
	 *
	 * @access protected
	 *
	 * @param array $settings Widget settings.
	 * @return string all|custom|manual.
	 */
	protected function get_render_source( $settings ) {
		return in_array( $settings['source'], self::FREE_SOURCES, true ) ? $settings['source'] : 'all';
	}

	/**
	 * Register the widget controls.
	 *
	 * @access protected
	 */
	protected function register_controls() {
		/* Content Tab */
		$this->register_content_layout_controls();
		$this->register_content_query_controls();
		$this->register_content_content_controls();
		$this->register_content_product_badges_controls();
		$this->register_image_controls();
		$this->register_content_pagination_controls();

		/* Style Tab */
		$this->register_style_layout_controls();
		$this->register_style_content_controls();
		$this->register_style_product_badges_controls();
		$this->register_style_pagination_controls();
	}

	/**
	 * Register the Layout section.
	 *
	 * @access protected
	 */
	protected function register_content_layout_controls() {

		$this->start_controls_section(
			'section_layout',
			[
				'label' => esc_html__( 'Layout', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		/*
		 * Pro registers its skins as Elementor skins, which store the choice in
		 * '_skin'. Lite has one skin, so it renders the widget itself and adds the
		 * control by hand under the same name, which keeps saved pages compatible.
		 */
		$this->add_control(
			'_skin',
			[
				'label'   => esc_html__( 'Skin', 'powerpack-lite-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'skin-1',
				'options' => [
					'skin-1' => esc_html__( 'Skin 1', 'powerpack-lite-for-elementor' ),
					'skin-2' => $this->get_pro_option_label( esc_html__( 'Skin 2', 'powerpack-lite-for-elementor' ) ),
					'skin-3' => $this->get_pro_option_label( esc_html__( 'Skin 3', 'powerpack-lite-for-elementor' ) ),
					'skin-4' => $this->get_pro_option_label( esc_html__( 'Skin 4', 'powerpack-lite-for-elementor' ) ),
					'skin-5' => $this->get_pro_option_label( esc_html__( 'Skin 5', 'powerpack-lite-for-elementor' ) ),
				],
			]
		);

		$this->add_control(
			'skin_pro_notice',
			[
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => PP_Helper::get_pro_feature_notice(
					esc_html__( 'Skins 2 to 5, with Add to Cart, Quick View and Wishlist buttons over the product image, are available in PowerPack Pro.', 'powerpack-lite-for-elementor' )
				),
				'content_classes' => 'upgrade-powerpack-notice elementor-panel-alert elementor-panel-alert-info',
				'condition'       => [
					'_skin' => [ 'skin-2', 'skin-3', 'skin-4', 'skin-5' ],
				],
			]
		);

		$this->add_control(
			'products_layout_type',
			[
				'label'   => esc_html__( 'Layout', 'powerpack-lite-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'grid',
				'options' => [
					'grid'   => esc_html__( 'Grid', 'powerpack-lite-for-elementor' ),
					'slider' => $this->get_pro_option_label( esc_html__( 'Carousel', 'powerpack-lite-for-elementor' ) ),
				],
			]
		);

		$this->add_control(
			'layout_pro_notice',
			[
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => PP_Helper::get_pro_feature_notice(
					esc_html__( 'The Carousel layout is available in PowerPack Pro.', 'powerpack-lite-for-elementor' )
				),
				'content_classes' => 'upgrade-powerpack-notice elementor-panel-alert elementor-panel-alert-info',
				'condition'       => [
					'products_layout_type' => 'slider',
				],
			]
		);

		$this->add_responsive_control(
			'products_columns',
			[
				'label'          => esc_html__( 'Columns', 'powerpack-lite-for-elementor' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '4',
				'tablet_default' => '3',
				'mobile_default' => '1',
				'options'        => [
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
					'5' => '5',
					'6' => '6',
				],
				'prefix_class'   => 'elementor-grid%s-',
				// The column count also lands in markup, as the columns-N class.
				'render_type'    => 'template',
			]
		);

		$this->add_control(
			'products_per_page',
			[
				'label'   => esc_html__( 'Products Per Page', 'powerpack-lite-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => '8',
				'min'     => 1,
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Register the Query section.
	 *
	 * @access protected
	 */
	protected function register_content_query_controls() {

		$this->start_controls_section(
			'section_query',
			[
				'label' => esc_html__( 'Query', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'source',
			[
				'label'   => esc_html__( 'Source', 'powerpack-lite-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'all',
				'options' => [
					'all'             => esc_html__( 'All Products', 'powerpack-lite-for-elementor' ),
					'custom'          => esc_html__( 'Custom Query', 'powerpack-lite-for-elementor' ),
					'manual'          => esc_html__( 'Manual Selection', 'powerpack-lite-for-elementor' ),
					'main'            => $this->get_pro_option_label( esc_html__( 'Main Query', 'powerpack-lite-for-elementor' ) ),
					'related'         => $this->get_pro_option_label( esc_html__( 'Related Products', 'powerpack-lite-for-elementor' ) ),
					'upsells'         => $this->get_pro_option_label( esc_html__( 'Upsells', 'powerpack-lite-for-elementor' ) ),
					'cross_sells'     => $this->get_pro_option_label( esc_html__( 'Cross-Sells', 'powerpack-lite-for-elementor' ) ),
					'recently_viewed' => $this->get_pro_option_label( esc_html__( 'Recently Viewed', 'powerpack-lite-for-elementor' ) ),
				],
			]
		);

		$this->add_control(
			'source_pro_notice',
			[
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => PP_Helper::get_pro_feature_notice(
					esc_html__( 'The Main Query, Related Products, Upsells, Cross-Sells and Recently Viewed sources are available in PowerPack Pro. Until then the widget shows All Products.', 'powerpack-lite-for-elementor' )
				),
				'content_classes' => 'upgrade-powerpack-notice elementor-panel-alert elementor-panel-alert-info',
				'condition'       => [
					'source' => [ 'main', 'related', 'upsells', 'cross_sells', 'recently_viewed' ],
				],
			]
		);

		$this->add_control(
			'category_filter_rule',
			[
				'label'     => esc_html__( 'Category Filter Rule', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'IN',
				'options'   => [
					'IN'     => esc_html__( 'Match Categories', 'powerpack-lite-for-elementor' ),
					'NOT IN' => esc_html__( 'Exclude Categories', 'powerpack-lite-for-elementor' ),
				],
				'condition' => [
					'source' => 'custom',
				],
			]
		);

		$this->add_control(
			'category_filter',
			[
				'label'        => esc_html__( 'Select Categories', 'powerpack-lite-for-elementor' ),
				'type'         => 'pp-query',
				'post_type'    => '',
				'options'      => [],
				'label_block'  => true,
				'multiple'     => true,
				'query_type'   => 'terms-slug',
				'object_type'  => 'product_cat',
				'include_type' => true,
				'condition'    => [
					'source' => 'custom',
				],
			]
		);

		$this->add_control(
			'tag_filter_rule',
			[
				'label'     => esc_html__( 'Tag Filter Rule', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'IN',
				'options'   => [
					'IN'     => esc_html__( 'Match Tags', 'powerpack-lite-for-elementor' ),
					'NOT IN' => esc_html__( 'Exclude Tags', 'powerpack-lite-for-elementor' ),
				],
				'condition' => [
					'source' => 'custom',
				],
			]
		);

		$this->add_control(
			'tag_filter',
			[
				'label'        => esc_html__( 'Select Tags', 'powerpack-lite-for-elementor' ),
				'type'         => 'pp-query',
				'post_type'    => '',
				'options'      => [],
				'label_block'  => true,
				'multiple'     => true,
				'query_type'   => 'terms-slug',
				'object_type'  => 'product_tag',
				'include_type' => true,
				'condition'    => [
					'source' => 'custom',
				],
			]
		);

		$this->add_control(
			'offset',
			[
				'label'       => esc_html__( 'Offset', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 0,
				'min'         => 0,
				'description' => esc_html__( 'Number of products to skip.', 'powerpack-lite-for-elementor' ),
				'condition'   => [
					'source' => 'custom',
				],
			]
		);

		$this->add_control(
			'query_manual_ids',
			[
				'label'       => esc_html__( 'Select Products', 'powerpack-lite-for-elementor' ),
				'type'        => 'pp-query',
				'label_block' => true,
				'multiple'    => true,
				'query_type'  => 'posts',
				'object_type' => 'product',
				'condition'   => [
					'source' => 'manual',
				],
			]
		);

		/* Exclude */
		$this->add_control(
			'query_exclude',
			[
				'label'     => esc_html__( 'Exclude', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => [
					'source' => [ 'all', 'custom' ],
				],
			]
		);

		$this->add_control(
			'query_exclude_ids',
			[
				'label'       => esc_html__( 'Select Products', 'powerpack-lite-for-elementor' ),
				'type'        => 'pp-query',
				'label_block' => true,
				'multiple'    => true,
				'query_type'  => 'posts',
				'object_type' => 'product',
				'description' => esc_html__( 'Select products to exclude from the query.', 'powerpack-lite-for-elementor' ),
				'condition'   => [
					'source' => [ 'all', 'custom' ],
				],
			]
		);

		$this->add_control(
			'query_exclude_current',
			[
				'label'        => esc_html__( 'Exclude Current Product', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'default'      => '',
				'description'  => esc_html__( 'Enable this option to remove current product from the query.', 'powerpack-lite-for-elementor' ),
				'condition'    => [
					'source' => [ 'all', 'custom' ],
				],
			]
		);

		/* Advanced Filter */
		$this->add_control(
			'query_advanced',
			[
				'label'     => esc_html__( 'Advanced', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'filter_by',
			[
				'label'   => esc_html__( 'Filter By', 'powerpack-lite-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => [
					''             => esc_html__( 'None', 'powerpack-lite-for-elementor' ),
					'featured'     => esc_html__( 'Featured', 'powerpack-lite-for-elementor' ),
					'sale'         => esc_html__( 'Sale', 'powerpack-lite-for-elementor' ),
					'top_rated'    => esc_html__( 'Top Rated', 'powerpack-lite-for-elementor' ),
					'best_selling' => esc_html__( 'Best Selling', 'powerpack-lite-for-elementor' ),
				],
			]
		);

		$this->add_control(
			'orderby',
			[
				'label'   => esc_html__( 'Order by', 'powerpack-lite-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'date',
				'options' => [
					'date'       => esc_html__( 'Date', 'powerpack-lite-for-elementor' ),
					'title'      => esc_html__( 'Title', 'powerpack-lite-for-elementor' ),
					'price'      => esc_html__( 'Price', 'powerpack-lite-for-elementor' ),
					'popularity' => esc_html__( 'Popularity', 'powerpack-lite-for-elementor' ),
					'rating'     => esc_html__( 'Rating', 'powerpack-lite-for-elementor' ),
					'rand'       => esc_html__( 'Random', 'powerpack-lite-for-elementor' ),
					'menu_order' => esc_html__( 'Menu Order', 'powerpack-lite-for-elementor' ),
					'post__in'   => esc_html__( 'Manual Selection', 'powerpack-lite-for-elementor' ),
				],
			]
		);

		$this->add_control(
			'order',
			[
				'label'     => esc_html__( 'Order', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'desc',
				'options'   => [
					'desc' => esc_html__( 'Descending', 'powerpack-lite-for-elementor' ),
					'asc'  => esc_html__( 'Ascending', 'powerpack-lite-for-elementor' ),
				],
				'condition' => [
					'orderby!' => 'post__in',
				],
			]
		);

		$this->add_control(
			'no_products_heading',
			[
				'label'     => esc_html__( 'If No Products Found', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'no_products_message',
			[
				'label'   => esc_html__( 'Display Message', 'powerpack-lite-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 3,
				'default' => esc_html__( 'No products were found matching your selection.', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Register the Content section.
	 *
	 * Which parts of a product appear, the title tag and link, and the Add to
	 * Cart button labels.
	 *
	 * @access protected
	 */
	protected function register_content_content_controls() {

		$this->start_controls_section(
			'section_content_field',
			[
				'label' => esc_html__( 'Content', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'show_category',
			[
				'label'        => esc_html__( 'Category', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Show', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'Hide', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			]
		);

		$this->add_control(
			'show_title',
			[
				'label'        => esc_html__( 'Title', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Show', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'Hide', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			]
		);

		$this->add_control(
			'title_html_tag',
			[
				'label'     => esc_html__( 'Title HTML Tag', 'powerpack-lite-for-elementor' ),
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
					'show_title' => 'yes',
				],
			]
		);

		$this->add_control(
			'link_title',
			[
				'label'        => esc_html__( 'Link Title to Product', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => [
					'show_title' => 'yes',
				],
			]
		);

		$this->add_control(
			'link_title_target',
			[
				'label'        => esc_html__( 'Open Link in a New Tab?', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'default'      => 'no',
				'condition'    => [
					'show_title' => 'yes',
					'link_title' => 'yes',
				],
			]
		);

		$this->add_control(
			'show_ratings',
			[
				'label'        => esc_html__( 'Ratings', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Show', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'Hide', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			]
		);

		$this->add_control(
			'show_price',
			[
				'label'        => esc_html__( 'Price', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Show', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'Hide', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			]
		);

		$this->add_control(
			'show_short_desc',
			[
				'label'        => esc_html__( 'Short Description', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Show', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'Hide', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'default'      => '',
				'separator'    => 'before',
			]
		);

		$this->add_control(
			'show_add_cart',
			[
				'label'        => esc_html__( 'Add to Cart', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Show', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'Hide', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			]
		);

		$this->add_control(
			'change_add_to_cart_text',
			[
				'label'        => esc_html__( 'Change Button Text', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => [
					'show_add_cart' => 'yes',
				],
			]
		);

		$button_texts = [
			'add_to_cart_simple_text'    => esc_html__( 'Add to Cart Text', 'powerpack-lite-for-elementor' ),
			'add_to_cart_variable_text'  => esc_html__( 'Select Options Text', 'powerpack-lite-for-elementor' ),
			'add_to_cart_group_text'     => esc_html__( 'View Products Text', 'powerpack-lite-for-elementor' ),
			'add_to_cart_read_more_text' => esc_html__( 'Read More Text', 'powerpack-lite-for-elementor' ),
		];

		foreach ( $button_texts as $control_name => $label ) {
			$this->add_control(
				$control_name,
				[
					'label'     => $label,
					'type'      => Controls_Manager::TEXT,
					'dynamic'   => [
						'active' => true,
					],
					'default'   => '',
					'condition' => [
						'show_add_cart'           => 'yes',
						'change_add_to_cart_text' => 'yes',
					],
				]
			);
		}

		$this->add_control(
			'out_of_stock_text',
			[
				'label'     => esc_html__( 'Out of Stock Text', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Out of Stock', 'powerpack-lite-for-elementor' ),
				'separator' => 'before',
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Register the Product Badges section.
	 *
	 * @access protected
	 */
	protected function register_content_product_badges_controls() {

		$this->start_controls_section(
			'section_content_product_badge',
			[
				'label' => esc_html__( 'Product Badges', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$badges = [
			'sale'     => [
				'label'   => esc_html__( 'Sale', 'powerpack-lite-for-elementor' ),
				'default' => 'left',
			],
			'featured' => [
				'label'   => esc_html__( 'Featured', 'powerpack-lite-for-elementor' ),
				'default' => '',
			],
		];

		foreach ( $badges as $badge => $args ) {
			$this->add_control(
				$badge . '_badge_heading',
				[
					'label'     => $args['label'],
					'type'      => Controls_Manager::HEADING,
					'separator' => 'sale' === $badge ? 'none' : 'before',
				]
			);

			$this->add_control(
				$badge . '_badge_position',
				[
					'label'   => esc_html__( 'Position', 'powerpack-lite-for-elementor' ),
					'type'    => Controls_Manager::SELECT,
					'options' => [
						''      => esc_html__( 'None', 'powerpack-lite-for-elementor' ),
						'left'  => esc_html__( 'Left', 'powerpack-lite-for-elementor' ),
						'right' => esc_html__( 'Right', 'powerpack-lite-for-elementor' ),
					],
					'default' => $args['default'],
				]
			);

			$this->add_control(
				$badge . '_badge_custom_text',
				[
					'label'       => esc_html__( 'Custom Text', 'powerpack-lite-for-elementor' ),
					'type'        => Controls_Manager::TEXT,
					'default'     => '',
					'description' => 'sale' === $badge ? esc_html__( 'Use [value] to show the discount percentage.', 'powerpack-lite-for-elementor' ) : '',
					'ai'          => [
						'active' => false,
					],
					'condition'   => [
						$badge . '_badge_position!' => '',
					],
				]
			);
		}

		$this->add_control(
			'badges_pro_notice',
			[
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => PP_Helper::get_pro_feature_notice(
					esc_html__( 'Top Rated and Best Selling badges are available in PowerPack Pro.', 'powerpack-lite-for-elementor' )
				),
				'content_classes' => 'upgrade-powerpack-notice elementor-panel-alert elementor-panel-alert-info',
				'separator'       => 'before',
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Register the Image section.
	 *
	 * @access protected
	 */
	protected function register_image_controls() {
		$this->start_controls_section(
			'section_design_image',
			[
				'label' => esc_html__( 'Image', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'link_image',
			[
				'label'        => esc_html__( 'Link to Product', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			]
		);

		$this->add_control(
			'link_image_target',
			[
				'label'        => esc_html__( 'Open Link in New Tab?', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'default'      => 'no',
				'condition'    => [
					'link_image' => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			[
				'name'    => 'thumbnail',
				'label'   => esc_html__( 'Image Size', 'powerpack-lite-for-elementor' ),
				'default' => 'woocommerce_thumbnail',
			]
		);

		$this->add_control(
			'products_hover_style',
			[
				'label'   => esc_html__( 'Image Hover Effect', 'powerpack-lite-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => [
					''     => esc_html__( 'None', 'powerpack-lite-for-elementor' ),
					'swap' => $this->get_pro_option_label( esc_html__( 'Swap Images', 'powerpack-lite-for-elementor' ) ),
					'zoom' => esc_html__( 'Zoom Image', 'powerpack-lite-for-elementor' ),
				],
			]
		);

		$this->add_control(
			'hover_style_pro_notice',
			[
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => PP_Helper::get_pro_feature_notice(
					esc_html__( 'Swap Images, which shows the first gallery image on hover, is available in PowerPack Pro.', 'powerpack-lite-for-elementor' )
				),
				'content_classes' => 'upgrade-powerpack-notice elementor-panel-alert elementor-panel-alert-info',
				'condition'       => [
					'products_hover_style' => 'swap',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Register the Pagination section.
	 *
	 * @access protected
	 */
	protected function register_content_pagination_controls() {

		$this->start_controls_section(
			'section_pagination_field',
			[
				'label' => esc_html__( 'Pagination', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'pagination_type',
			[
				'label'   => esc_html__( 'Type', 'powerpack-lite-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => [
					''              => esc_html__( 'None', 'powerpack-lite-for-elementor' ),
					'numbers'       => esc_html__( 'Numbers', 'powerpack-lite-for-elementor' ),
					'numbers_arrow' => esc_html__( 'Numbers + Pre/Next Arrow', 'powerpack-lite-for-elementor' ),
				],
			]
		);

		$this->add_control(
			'pagination_prev_label',
			[
				'label'     => esc_html__( 'Previous Label', 'powerpack-lite-for-elementor' ),
				'default'   => '←',
				'condition' => [
					'pagination_type' => 'numbers_arrow',
				],
			]
		);

		$this->add_control(
			'pagination_next_label',
			[
				'label'     => esc_html__( 'Next Label', 'powerpack-lite-for-elementor' ),
				'default'   => '→',
				'condition' => [
					'pagination_type' => 'numbers_arrow',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Register the Layout and Box style sections.
	 *
	 * @access protected
	 */
	protected function register_style_layout_controls() {
		$this->start_controls_section(
			'section_design_layout',
			[
				'label' => esc_html__( 'Layout', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'column_gap',
			[
				'label'      => esc_html__( 'Columns Gap', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'default'    => [
					'size' => 20,
				],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 100,
					],
				],
				'selectors'  => [
					'{{WRAPPER}}' => '--grid-column-gap: {{SIZE}}{{UNIT}}',
				],
			]
		);

		$this->add_responsive_control(
			'row_gap',
			[
				'label'      => esc_html__( 'Rows Gap', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'default'    => [
					'size' => 35,
				],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 100,
					],
				],
				'selectors'  => [
					'{{WRAPPER}}' => '--grid-row-gap: {{SIZE}}{{UNIT}}',
				],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_design_box',
			[
				'label' => esc_html__( 'Box', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'product_border',
				'label'    => esc_html__( 'Border', 'powerpack-lite-for-elementor' ),
				'selector' => '{{WRAPPER}} .pp-woo-product-wrapper',
			]
		);

		$this->add_responsive_control(
			'product_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-woo-product-wrapper' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'product_box_padding',
			[
				'label'      => esc_html__( 'Box Padding', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-woo-product-wrapper' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->start_controls_tabs( 'box_tabs_style' );

		$this->start_controls_tab(
			'box_normal',
			[
				'label' => esc_html__( 'Normal', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'product_box_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-woo-product-wrapper' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'product_box_shadow',
				'selector' => '{{WRAPPER}} .pp-woo-product-wrapper',
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'box_hover',
			[
				'label' => esc_html__( 'Hover', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'product_box_bg_color_hover',
			[
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} li.product:hover .pp-woo-product-wrapper' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'product_box_border_color_hover',
			[
				'label'     => esc_html__( 'Border Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} li.product:hover .pp-woo-product-wrapper' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'product_box_shadow_hover',
				'selector' => '{{WRAPPER}} li.product:hover .pp-woo-product-wrapper',
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * Add the color, typography and spacing controls for one summary entry.
	 *
	 * @access protected
	 *
	 * @param string $name     Control name prefix, e.g. 'product_title'.
	 * @param string $label    Heading label.
	 * @param string $toggle   Name of the switcher that shows the entry.
	 * @param string $selector CSS selector of the entry.
	 * @param string $typography Global typography default, or '' for none.
	 */
	protected function add_summary_style_controls( $name, $label, $toggle, $selector, $typography = '' ) {
		$condition = [
			$toggle => 'yes',
		];

		$this->add_control(
			$name . '_style',
			[
				'label'     => $label,
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => $condition,
			]
		);

		$this->add_control(
			$name . '_color',
			[
				'label'     => esc_html__( 'Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					$selector => 'color: {{VALUE}};',
				],
				'condition' => $condition,
			]
		);

		if ( 'product_title' === $name ) {
			$this->add_control(
				'product_title_hover_color',
				[
					'label'     => esc_html__( 'Hover Color', 'powerpack-lite-for-elementor' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => [
						'{{WRAPPER}} .pp-woocommerce .pp-loop-product__link:hover .woocommerce-loop-product__title' => 'color: {{VALUE}};',
					],
					'condition' => $condition,
				]
			);
		}

		if ( $typography ) {
			$this->add_group_control(
				Group_Control_Typography::get_type(),
				[
					'name'      => $name . '_typography',
					'global'    => [
						'default' => $typography,
					],
					'selector'  => $selector,
					'condition' => $condition,
				]
			);
		}

		$this->add_responsive_control(
			$name . '_spacing',
			[
				'label'      => esc_html__( 'Spacing', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'max' => 100,
					],
				],
				'selectors'  => [
					$selector => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
				'condition'  => $condition,
			]
		);
	}

	/**
	 * Register the Content style section.
	 *
	 * @access protected
	 */
	protected function register_style_content_controls() {

		$this->start_controls_section(
			'section_design_content',
			[
				'label' => esc_html__( 'Content', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'alignment',
			[
				'label'        => esc_html__( 'Alignment', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::CHOOSE,
				'options'      => [
					'left'    => [
						'title' => esc_html__( 'Left', 'powerpack-lite-for-elementor' ),
						'icon'  => 'eicon-text-align-left',
					],
					'center'  => [
						'title' => esc_html__( 'Center', 'powerpack-lite-for-elementor' ),
						'icon'  => 'eicon-text-align-center',
					],
					'right'   => [
						'title' => esc_html__( 'Right', 'powerpack-lite-for-elementor' ),
						'icon'  => 'eicon-text-align-right',
					],
					'justify' => [
						'title' => esc_html__( 'Justify', 'powerpack-lite-for-elementor' ),
						'icon'  => 'eicon-text-align-justify',
					],
				],
				'default'      => 'left',
				'prefix_class' => 'pp-woo%s--align-',
			]
		);

		$this->add_control(
			'product_content_bg_color',
			[
				'label'     => esc_html__( 'Content Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'separator' => 'before',
				'selectors' => [
					'{{WRAPPER}} .pp-woo-products-summary-wrap' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'product_content_padding',
			[
				'label'      => esc_html__( 'Content Padding', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-woo-products-summary-wrap' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_summary_style_controls(
			'product_category',
			esc_html__( 'Category', 'powerpack-lite-for-elementor' ),
			'show_category',
			'{{WRAPPER}} .pp-woocommerce .pp-woo-product-category',
			Global_Typography::TYPOGRAPHY_TEXT
		);

		$this->add_summary_style_controls(
			'product_title',
			esc_html__( 'Title', 'powerpack-lite-for-elementor' ),
			'show_title',
			'{{WRAPPER}} .pp-woocommerce .pp-loop-product__link, {{WRAPPER}} .pp-woocommerce .woocommerce-loop-product__title',
			Global_Typography::TYPOGRAPHY_PRIMARY
		);

		$this->add_summary_style_controls(
			'product_rating',
			esc_html__( 'Rating', 'powerpack-lite-for-elementor' ),
			'show_ratings',
			'{{WRAPPER}} .pp-woocommerce .star-rating, {{WRAPPER}} .pp-woocommerce .star-rating::before'
		);

		$this->add_summary_style_controls(
			'product_price',
			esc_html__( 'Price', 'powerpack-lite-for-elementor' ),
			'show_price',
			'{{WRAPPER}} .pp-woocommerce li.product .price',
			Global_Typography::TYPOGRAPHY_TEXT
		);

		$this->add_summary_style_controls(
			'product_short_desc',
			esc_html__( 'Short Description', 'powerpack-lite-for-elementor' ),
			'show_short_desc',
			'{{WRAPPER}} .pp-woocommerce .pp-woo-products-description',
			Global_Typography::TYPOGRAPHY_TEXT
		);

		$button          = '{{WRAPPER}} .pp-woocommerce .pp-woo-products-summary-wrap .button';
		$cart_condition  = [
			'show_add_cart' => 'yes',
		];

		$this->add_control(
			'product_add_cart_style',
			[
				'label'     => esc_html__( 'Add to Cart', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => $cart_condition,
			]
		);

		$this->add_responsive_control(
			'product_add_cart_padding',
			[
				'label'      => esc_html__( 'Padding', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
				'selectors'  => [
					$button => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition'  => $cart_condition,
			]
		);

		$this->start_controls_tabs( 'product_add_cart_tabs_style' );

		$this->start_controls_tab(
			'product_add_cart_normal',
			[
				'label'     => esc_html__( 'Normal', 'powerpack-lite-for-elementor' ),
				'condition' => $cart_condition,
			]
		);

		$this->add_control(
			'product_add_cart_color',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					$button => 'color: {{VALUE}};',
				],
				'condition' => $cart_condition,
			]
		);

		$this->add_control(
			'product_view_cart_color',
			[
				'label'     => esc_html__( 'View Cart Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-woocommerce .added_to_cart' => 'color: {{VALUE}};',
				],
				'condition' => $cart_condition,
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name'      => 'product_add_cart_background_color',
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'types'     => [ 'classic', 'gradient' ],
				'exclude'   => [ 'image' ],
				'selector'  => $button,
				'condition' => $cart_condition,
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'      => 'product_add_cart_border',
				'label'     => esc_html__( 'Border', 'powerpack-lite-for-elementor' ),
				'selector'  => $button,
				'condition' => $cart_condition,
			]
		);

		$this->add_control(
			'product_add_cart_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors'  => [
					$button => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition'  => $cart_condition,
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'      => 'product_add_cart_typography',
				'selector'  => $button,
				'global'    => [
					'default' => Global_Typography::TYPOGRAPHY_ACCENT,
				],
				'condition' => $cart_condition,
			]
		);

		$this->add_responsive_control(
			'product_add_cart_spacing',
			[
				'label'      => esc_html__( 'Spacing', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'max' => 100,
					],
				],
				'selectors'  => [
					$button => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
				'condition'  => $cart_condition,
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'product_add_cart_hover',
			[
				'label'     => esc_html__( 'Hover', 'powerpack-lite-for-elementor' ),
				'condition' => $cart_condition,
			]
		);

		$this->add_control(
			'product_add_cart_hover_color',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					$button . ':hover' => 'color: {{VALUE}};',
				],
				'condition' => $cart_condition,
			]
		);

		$this->add_control(
			'product_view_cart_hover_color',
			[
				'label'     => esc_html__( 'View Cart Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-woocommerce .added_to_cart:hover' => 'color: {{VALUE}};',
				],
				'condition' => $cart_condition,
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name'      => 'product_add_cart_background_hover_color',
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'types'     => [ 'classic', 'gradient' ],
				'exclude'   => [ 'image' ],
				'selector'  => $button . ':hover',
				'condition' => $cart_condition,
			]
		);

		$this->add_control(
			'product_add_cart_border_hover_color',
			[
				'label'     => esc_html__( 'Border Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					$button . ':hover' => 'border-color: {{VALUE}};',
				],
				'condition' => $cart_condition,
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control(
			'out_of_stock_style_heading',
			[
				'label'     => esc_html__( 'Out of Stock Text', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'out_of_stock_text_hover',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-woocommerce .pp-out-of-stock' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'out_of_stock_text_background_hover',
			[
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-woocommerce .pp-out-of-stock' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'out_of_stock_text_typography',
				'global'   => [
					'default' => Global_Typography::TYPOGRAPHY_TEXT,
				],
				'selector' => '{{WRAPPER}} .pp-woocommerce .pp-out-of-stock',
			]
		);

		$this->add_control(
			'out_of_stock_text_opacity',
			[
				'label'     => esc_html__( 'Opacity', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => [
					'px' => [
						'max'  => 1,
						'min'  => 0,
						'step' => 0.01,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .pp-woocommerce .pp-out-of-stock' => 'opacity: {{SIZE}}',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Register the Product Badges style section.
	 *
	 * @access protected
	 */
	protected function register_style_product_badges_controls() {

		$this->start_controls_section(
			'section_style_product_badges',
			[
				'label' => esc_html__( 'Product Badges', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'product_badge_margin',
			[
				'label'      => esc_html__( 'Margin', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
				'default'    => [
					'top'    => '10',
					'bottom' => '10',
					'left'   => '10',
					'right'  => '10',
					'unit'   => 'px',
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-badge-container' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$badges = [
			'sale'     => esc_html__( 'Sale', 'powerpack-lite-for-elementor' ),
			'featured' => esc_html__( 'Featured', 'powerpack-lite-for-elementor' ),
		];

		foreach ( $badges as $badge => $label ) {
			$selector  = '{{WRAPPER}} .pp-woocommerce .pp-' . $badge . '-badge';
			$condition = [
				$badge . '_badge_position!' => '',
			];

			$this->add_control(
				$badge . '_badge_style_heading',
				[
					'label'     => $label,
					'type'      => Controls_Manager::HEADING,
					'separator' => 'before',
					'condition' => $condition,
				]
			);

			$this->add_control(
				$badge . '_badge_style',
				[
					'label'        => esc_html__( 'Style', 'powerpack-lite-for-elementor' ),
					'type'         => Controls_Manager::SELECT,
					'options'      => [
						'circle' => esc_html__( 'Circle', 'powerpack-lite-for-elementor' ),
						'square' => esc_html__( 'Square', 'powerpack-lite-for-elementor' ),
						'ribbon' => esc_html__( 'Ribbon', 'powerpack-lite-for-elementor' ),
						'custom' => esc_html__( 'Custom', 'powerpack-lite-for-elementor' ),
					],
					'default'      => 'custom',
					'condition'    => $condition,
					'prefix_class' => 'pp-' . $badge . '-badge-',
				]
			);

			$this->add_control(
				$badge . '_badge_color',
				[
					'label'     => esc_html__( 'Color', 'powerpack-lite-for-elementor' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => [
						$selector => 'color: {{VALUE}};',
					],
					'condition' => $condition,
				]
			);

			$this->add_control(
				$badge . '_badge_bg_color',
				[
					'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => [
						$selector => 'background-color: {{VALUE}};',
					],
					'condition' => $condition,
				]
			);

			$this->add_group_control(
				Group_Control_Typography::get_type(),
				[
					'name'      => $badge . '_badge_typography',
					'global'    => [
						'default' => Global_Typography::TYPOGRAPHY_TEXT,
					],
					'selector'  => $selector,
					'condition' => $condition,
				]
			);

			$this->add_responsive_control(
				$badge . '_badge_size',
				[
					'label'      => esc_html__( 'Size', 'powerpack-lite-for-elementor' ),
					'type'       => Controls_Manager::SLIDER,
					'size_units' => [ 'px', 'em', 'rem', 'custom' ],
					'range'      => [
						'px' => [
							'min' => 20,
							'max' => 200,
						],
						'em' => [
							'min' => 1,
							'max' => 10,
						],
					],
					'default'    => [
						'size' => 2,
						'unit' => 'em',
					],
					'condition'  => array_merge(
						$condition,
						[
							$badge . '_badge_style' => [ 'circle', 'square', 'custom' ],
						]
					),
					'selectors'  => [
						$selector => 'min-height: {{SIZE}}{{UNIT}}; min-width: {{SIZE}}{{UNIT}}; line-height: {{SIZE}}{{UNIT}};',
					],
				]
			);

			$this->add_responsive_control(
				$badge . '_badge_radius',
				[
					'label'      => esc_html__( 'Rounded Corners', 'powerpack-lite-for-elementor' ),
					'type'       => Controls_Manager::DIMENSIONS,
					'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
					'condition'  => array_merge(
						$condition,
						[
							$badge . '_badge_style' => 'custom',
						]
					),
					'selectors'  => [
						$selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					],
				]
			);

			$this->add_responsive_control(
				$badge . '_badge_padding',
				[
					'label'      => esc_html__( 'Padding', 'powerpack-lite-for-elementor' ),
					'type'       => Controls_Manager::DIMENSIONS,
					'size_units' => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
					'selectors'  => [
						$selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					],
					'default'    => [
						'top'      => '2',
						'bottom'   => '2',
						'left'     => '10',
						'right'    => '10',
						'unit'     => 'px',
						'isLinked' => false,
					],
					'condition'  => array_merge(
						$condition,
						[
							$badge . '_badge_style' => 'custom',
						]
					),
				]
			);
		}

		$this->end_controls_section();
	}

	/**
	 * Register the Pagination style section.
	 *
	 * @access protected
	 */
	protected function register_style_pagination_controls() {

		$this->start_controls_section(
			'section_design_pagination',
			[
				'label'     => esc_html__( 'Pagination', 'powerpack-lite-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					'pagination_type!' => '',
				],
			]
		);

		$this->add_responsive_control(
			'pagination_align',
			[
				'label'        => esc_html__( 'Alignment', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::CHOOSE,
				'options'      => [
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
				'default'      => 'center',
				'prefix_class' => 'pp-woo-pagination%s-align-',
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'pagination_typography',
				'selector' => '{{WRAPPER}} nav.pp-woocommerce-pagination ul li > .page-numbers',
				'global'   => [
					'default' => Global_Typography::TYPOGRAPHY_ACCENT,
				],
			]
		);

		$link    = '{{WRAPPER}} nav.pp-woocommerce-pagination ul li .page-numbers';
		$hover   = $link . ':focus, ' . $link . ':hover';
		$current = '{{WRAPPER}} nav.pp-woocommerce-pagination ul li span.current';

		$this->start_controls_tabs( 'pagination_tabs_style' );

		$this->start_controls_tab(
			'pagination_normal',
			[
				'label' => esc_html__( 'Normal', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'pagination_color',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} nav.pp-woocommerce-pagination ul li > .page-numbers' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'pagination_background_color',
			[
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} nav.pp-woocommerce-pagination ul li > .page-numbers' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'pagination_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					$link . ', ' . $current => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'pagination_border_width',
			[
				'label'      => esc_html__( 'Border Width', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 10,
					],
				],
				'selectors'  => [
					$link => 'border-width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'pagination_hover',
			[
				'label' => esc_html__( 'Hover', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'pagination_hover_color',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => [
					$hover => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'pagination_background_hover_color',
			[
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					$hover => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'pagination_border_hover_color',
			[
				'label'     => esc_html__( 'Border Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					$hover => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'pagination_active',
			[
				'label' => esc_html__( 'Active', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'pagination_active_color',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => [
					$current => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'pagination_background_active_color',
			[
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					$current => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'pagination_border_active_color',
			[
				'label'     => esc_html__( 'Border Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					$current => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * Get the number of products per page.
	 *
	 * @access public
	 *
	 * @param array $settings Widget settings.
	 * @return int
	 */
	public function get_products_per_page( $settings ) {
		$limit = (int) $settings['products_per_page'];

		return $limit > 0 ? $limit : self::DEFAULT_PRODUCTS_PER_PAGE;
	}

	/**
	 * Whether the grid shows pagination.
	 *
	 * A widget saved with Pro's Carousel layout is drawn as a single grid page.
	 *
	 * @access public
	 *
	 * @param array $settings Widget settings.
	 * @return bool
	 */
	public function has_pagination( $settings ) {
		return 'slider' !== $settings['products_layout_type'] && ! empty( $settings['pagination_type'] );
	}

	/**
	 * Get the page of products to render.
	 *
	 * WordPress fills in the 'page' query var instead of 'paged' on singular
	 * pages and a static front page, so both are consulted.
	 *
	 * @access public
	 *
	 * @return int Page number, never lower than 1.
	 */
	public function get_current_page() {
		return max( 1, absint( get_query_var( 'paged' ) ), absint( get_query_var( 'page' ) ) );
	}

	/**
	 * Build and run the products query.
	 *
	 * @access public
	 *
	 * @param array $settings Widget settings.
	 */
	public function query_posts( $settings ) {
		$source                      = $this->get_render_source( $settings );
		$product_visibility_term_ids = wc_get_product_visibility_term_ids();
		$per_page                    = $this->get_products_per_page( $settings );
		$paginated                   = $this->has_pagination( $settings );

		$query_args = [
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => $per_page,
			'paged'          => $paginated ? $this->get_current_page() : 1,
			'post__not_in'   => [],
			'tax_query'      => [], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			'no_found_rows'  => ! $paginated,
		];

		// Price, popularity and rating sort on a meta value, which needs a
		// meta_key that get_catalog_ordering_args() does not set.
		$meta_orders = [
			'price'      => '_price',
			'popularity' => 'total_sales',
			'rating'     => '_wc_average_rating',
		];

		if ( isset( $meta_orders[ $settings['orderby'] ] ) ) {
			$query_args['meta_key'] = $meta_orders[ $settings['orderby'] ]; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$query_args['orderby']  = 'meta_value_num';
			$query_args['order']    = 'asc' === $settings['order'] ? 'ASC' : 'DESC';
		} elseif ( 'post__in' === $settings['orderby'] ) {
			$query_args['orderby'] = 'post__in';
		} else {
			$order         = ! empty( $settings['order'] ) ? $settings['order'] : 'desc';
			$ordering_args = WC()->query->get_catalog_ordering_args( $settings['orderby'], $order );

			$query_args['orderby'] = $ordering_args['orderby'];
			$query_args['order']   = $ordering_args['order'];
		}

		if ( 'sale' === $settings['filter_by'] ) {
			$query_args['post__in'] = array_merge( [ 0 ], wc_get_product_ids_on_sale() );
		} elseif ( 'featured' === $settings['filter_by'] ) {
			$query_args['tax_query'][] = [
				'taxonomy' => 'product_visibility',
				'field'    => 'term_taxonomy_id',
				'terms'    => $product_visibility_term_ids['featured'],
			];
		} elseif ( 'top_rated' === $settings['filter_by'] ) {
			$query_args['meta_key'] = '_wc_average_rating'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$query_args['orderby']  = 'meta_value_num';
			$query_args['order']    = 'DESC';
		} elseif ( 'best_selling' === $settings['filter_by'] ) {
			$query_args['meta_key'] = 'total_sales'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$query_args['orderby']  = 'meta_value_num';
			$query_args['order']    = 'DESC';
		}

		if ( 'custom' === $source ) {
			$taxonomies = [
				'product_cat' => [ 'category_filter', 'category_filter_rule' ],
				'product_tag' => [ 'tag_filter', 'tag_filter_rule' ],
			];

			foreach ( $taxonomies as $taxonomy => $keys ) {
				if ( empty( $settings[ $keys[0] ] ) ) {
					continue;
				}

				$query_args['tax_query'][] = [
					'taxonomy' => $taxonomy,
					'field'    => 'slug',
					'terms'    => array_map( 'sanitize_title', (array) $settings[ $keys[0] ] ),
					'operator' => 'NOT IN' === $settings[ $keys[1] ] ? 'NOT IN' : 'IN',
				];
			}

			$offset = absint( $settings['offset'] );

			if ( $offset > 0 ) {
				// WP_Query ignores 'paged' once 'offset' is set, so the offset of
				// each page is worked out here.
				$query_args['offset'] = $offset + ( ( $query_args['paged'] - 1 ) * $per_page );
			}
		}

		if ( 'manual' === $source ) {
			$manual_ids = array_filter( array_map( 'absint', (array) $settings['query_manual_ids'] ) );

			// Picking no products shows none, rather than the whole catalogue.
			$manual_ids = $manual_ids ? $manual_ids : [ 0 ];

			$query_args['post__in'] = isset( $query_args['post__in'] ) ? array_values( array_intersect( $query_args['post__in'], $manual_ids ) ) : $manual_ids;

			if ( empty( $query_args['post__in'] ) ) {
				$query_args['post__in'] = [ 0 ];
			}
		} else {
			if ( ! empty( $settings['query_exclude_ids'] ) ) {
				$query_args['post__not_in'] = array_filter( array_map( 'absint', (array) $settings['query_exclude_ids'] ) );
			}

			if ( 'yes' === $settings['query_exclude_current'] && get_the_ID() ) {
				$query_args['post__not_in'][] = get_the_ID();
			}
		}

		if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
			$query_args['tax_query'][] = [
				'taxonomy' => 'product_visibility',
				'field'    => 'term_taxonomy_id',
				'terms'    => $product_visibility_term_ids['outofstock'],
				'operator' => 'NOT IN',
			];
		}

		if ( ! empty( $product_visibility_term_ids['exclude-from-catalog'] ) ) {
			$query_args['tax_query'][] = [
				'taxonomy' => 'product_visibility',
				'field'    => 'term_taxonomy_id',
				'terms'    => $product_visibility_term_ids['exclude-from-catalog'],
				'operator' => 'NOT IN',
			];
		}

		/**
		 * Filters the Woo - Products query arguments.
		 *
		 * @param array $query_args Arguments about to be handed to WP_Query.
		 * @param array $settings   Widget settings.
		 */
		$query_args = apply_filters( 'powerpack_woo_products_query_args', $query_args, $settings );

		$this->query = new \WP_Query( $query_args );
	}

	/**
	 * Swap the add to cart label for the one set on the widget.
	 *
	 * Filter callback for 'woocommerce_product_add_to_cart_text', added only
	 * while the loop runs.
	 *
	 * @access public
	 *
	 * @param string      $text    Default button text.
	 * @param \WC_Product $product Product being rendered.
	 * @return string Button text.
	 */
	public function add_to_cart_button_text( $text, $product ) {
		$texts = $this->add_to_cart_texts;

		if ( $product->is_type( 'simple' ) ) {
			$text = $product->is_purchasable() && $product->is_in_stock() ? $texts['simple'] : $texts['read_more'];
		} elseif ( $product->is_type( 'variable' ) ) {
			$text = $product->is_purchasable() ? $texts['variable'] : $texts['read_more'];
		} elseif ( $product->is_type( 'grouped' ) ) {
			$text = $texts['grouped'];
		}

		return $text;
	}

	/**
	 * Keep the add to cart aria-label in step with the text set on the widget.
	 *
	 * WooCommerce builds the button's aria-label from its own wording, so a button
	 * relabelled "Buy now" would still be announced as "Add to cart" (WCAG 2.5.3).
	 *
	 * @access public
	 *
	 * @param string      $description Default aria-label.
	 * @param \WC_Product $product     Product being rendered.
	 * @return string Aria-label.
	 */
	public function add_to_cart_button_description( $description, $product ) {
		return sprintf(
			/* translators: 1: button text, for example "Buy now". 2: product name. */
			__( '%1$s: %2$s', 'powerpack-lite-for-elementor' ),
			wp_strip_all_tags( $product->add_to_cart_text() ),
			wp_strip_all_tags( $product->get_name() )
		);
	}

	/**
	 * Print the product badges for one side of the thumbnail.
	 *
	 * @access protected
	 *
	 * @param array       $settings Widget settings.
	 * @param string      $side     left|right.
	 * @param \WC_Product $product  Product being rendered.
	 */
	protected function render_badges( $settings, $side, $product ) {
		$badges = [];

		if ( $side === $settings['sale_badge_position'] && $product->is_on_sale() ) {
			$text = apply_filters( 'woocommerce_sale_flash', esc_html__( 'Sale!', 'powerpack-lite-for-elementor' ), get_post(), $product );

			if ( '' !== $settings['sale_badge_custom_text'] ) {
				$text = $settings['sale_badge_custom_text'];

				// Grouped products have no price of their own to compare.
				if ( ! $product->is_type( 'grouped' ) ) {
					if ( $product->is_type( 'variable' ) ) {
						$regular_price = (float) $product->get_variation_regular_price();
						$sale_price    = (float) $product->get_variation_sale_price();
					} else {
						$regular_price = (float) $product->get_regular_price();
						$sale_price    = (float) $product->get_sale_price();
					}

					// A free product can be on sale, so guard the division.
					if ( $regular_price > 0 ) {
						$percent = round( ( ( $regular_price - $sale_price ) / $regular_price ) * 100 );
						$text    = str_replace( '[value]', $percent, $text );
					}
				}
			}

			$badges['sale'] = $text;
		}

		if ( $side === $settings['featured_badge_position'] && $product->is_featured() ) {
			$badges['featured'] = '' !== $settings['featured_badge_custom_text'] ? $settings['featured_badge_custom_text'] : esc_html__( 'New', 'powerpack-lite-for-elementor' );
		}

		if ( empty( $badges ) ) {
			return;
		}

		echo '<div class="pp-badge-container pp-' . esc_attr( $side ) . '-badge-container">';

		foreach ( $badges as $badge => $text ) {
			printf(
				'<div class="pp-%1$s-badge-wrap"><span class="pp-%1$s-badge pp-%2$s-badge">%3$s</span></div>',
				esc_attr( $side ),
				esc_attr( $badge ),
				wp_kses_post( $text )
			);
		}

		echo '</div>';
	}

	/**
	 * Print the product's category.
	 *
	 * Shows the first category, or all of them when the
	 * 'powerpack_woo_products_all_categories' filter returns true.
	 *
	 * @access protected
	 */
	protected function render_category() {
		$terms = get_the_terms( get_the_ID(), 'product_cat' );

		if ( ! $terms || is_wp_error( $terms ) ) {
			return;
		}

		$names = wp_list_pluck( $terms, 'name' );

		/**
		 * Filters whether every product category is listed.
		 *
		 * @param bool $all Whether to list all categories. Default false, which shows the first one only.
		 */
		if ( ! apply_filters( 'powerpack_woo_products_all_categories', false ) ) {
			$names = [ $names[0] ];
		}
		?>
		<span class="pp-woo-product-category"><?php echo esc_html( implode( ', ', $names ) ); ?></span>
		<?php
	}

	/**
	 * Print the product's title.
	 *
	 * @access protected
	 *
	 * @param array $settings Widget settings.
	 */
	protected function render_title( $settings ) {
		$title_tag = PP_Helper::validate_html_tag( $settings['title_html_tag'] ? $settings['title_html_tag'] : 'h2' );
		$title     = sprintf(
			'<%1$s class="%2$s">%3$s</%1$s>',
			esc_html( $title_tag ),
			esc_attr( apply_filters( 'woocommerce_product_loop_title_classes', 'woocommerce-loop-product__title' ) ),
			PP_Helper::neutralize_shortcodes( esc_html( get_the_title() ) )
		);

		if ( 'yes' === $settings['link_title'] ) {
			printf(
				'<a href="%1$s"%2$s class="pp-loop-product__link">%3$s</a>',
				esc_url( get_the_permalink() ),
				'yes' === $settings['link_title_target'] ? ' target="_blank" rel="noopener"' : '',
				$title // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			);
		} else {
			echo $title; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		}
	}

	/**
	 * Print one product.
	 *
	 * Skin 1: the image with its badges, then the summary with the add to cart
	 * button inside it.
	 *
	 * @access protected
	 *
	 * @param array        $settings   Widget settings.
	 * @param string|array $image_size Thumbnail size.
	 */
	protected function render_product( $settings, $image_size ) {
		global $product;

		if ( empty( $product ) || ! $product->is_visible() ) {
			return;
		}

		$out_of_stock_text = $settings['out_of_stock_text'] ? $settings['out_of_stock_text'] : esc_html__( 'Out of Stock', 'powerpack-lite-for-elementor' );
		?>
		<li <?php wc_product_class( 'elementor-grid-item', $product ); ?>>
			<div class="pp-woo-product-wrapper">
				<div class="pp-woo-products-thumbnail-wrap">
					<?php
					$this->render_badges( $settings, 'left', $product );
					$this->render_badges( $settings, 'right', $product );

					if ( 'yes' === $settings['link_image'] ) {
						if ( 'yes' === $settings['link_image_target'] ) {
							echo '<a href="' . esc_url( get_the_permalink() ) . '" target="_blank" rel="noopener" class="woocommerce-LoopProduct-link woocommerce-loop-product__link">';
						} else {
							woocommerce_template_loop_product_link_open();
						}
					}

					// WooCommerce returns escaped markup; wp_kses_post() would strip srcset and sizes.
					echo woocommerce_get_product_thumbnail( $image_size ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

					if ( 'yes' === $settings['link_image'] ) {
						woocommerce_template_loop_product_link_close();
					}

					if ( ! $product->is_in_stock() ) {
						echo '<span class="pp-out-of-stock">' . esc_html( $out_of_stock_text ) . '</span>';
					}
					?>
				</div>
				<?php
				$structure = [];

				foreach ( [ 'show_category', 'show_title', 'show_ratings', 'show_price', 'show_short_desc', 'show_add_cart' ] as $toggle ) {
					if ( 'yes' === $settings[ $toggle ] ) {
						$structure[] = $toggle;
					}
				}

				if ( $structure ) {
					echo '<div class="pp-woo-products-summary-wrap">';

					foreach ( $structure as $entry ) {
						switch ( $entry ) {
							case 'show_category':
								$this->render_category();
								break;
							case 'show_title':
								$this->render_title( $settings );
								break;
							case 'show_ratings':
								woocommerce_template_loop_rating();
								break;
							case 'show_price':
								woocommerce_template_loop_price();
								break;
							case 'show_short_desc':
								if ( has_excerpt() ) {
									echo '<div class="pp-woo-products-description">' . wp_kses_post( get_the_excerpt() ) . '</div>';
								}
								break;
							case 'show_add_cart':
								woocommerce_template_loop_add_to_cart();
								break;
						}
					}

					echo '</div>';
				}
				?>
			</div>
		</li>
		<?php
	}

	/**
	 * Print the pagination links below the grid.
	 *
	 * The links reload the page. Pro's AJAX pagination is not part of Lite.
	 *
	 * @access protected
	 *
	 * @param array $settings Widget settings.
	 */
	protected function render_pagination( $settings ) {
		$per_page    = $this->get_products_per_page( $settings );
		$found       = (int) $this->query->found_posts;
		$offset      = 'custom' === $this->get_render_source( $settings ) ? absint( $settings['offset'] ) : 0;
		$total_pages = (int) ceil( max( 0, $found - $offset ) / $per_page );

		if ( $total_pages <= 1 ) {
			return;
		}

		$args = [
			'type'               => 'list',
			'current'            => $this->get_current_page(),
			'total'              => $total_pages,
			'end_size'           => 3,
			'mid_size'           => 3,
			'prev_next'          => 'numbers_arrow' === $settings['pagination_type'],
			// A bare "2" link reads as "Page 2".
			'before_page_number' => '<span class="elementor-screen-only">' . esc_html__( 'Page', 'powerpack-lite-for-elementor' ) . ' </span>',
		];

		if ( $args['prev_next'] ) {
			$prev_label = ! empty( $settings['pagination_prev_label'] ) ? $settings['pagination_prev_label'] : '&larr;';
			$next_label = ! empty( $settings['pagination_next_label'] ) ? $settings['pagination_next_label'] : '&rarr;';

			// The visible labels default to bare arrows, so say what the link does.
			$args['prev_text'] = '<span aria-hidden="true">' . wp_kses_post( $prev_label ) . '</span><span class="elementor-screen-only">' . esc_html__( 'Previous page', 'powerpack-lite-for-elementor' ) . '</span>';
			$args['next_text'] = '<span aria-hidden="true">' . wp_kses_post( $next_label ) . '</span><span class="elementor-screen-only">' . esc_html__( 'Next page', 'powerpack-lite-for-elementor' ) . '</span>';
		}

		/*
		 * paginate_links() builds the links from get_pagenum_link(), so they take
		 * the /page/2/ form on posts, pages and products alike. The /post-name/2/
		 * form that _wp_link_page() uses is redirected back to page 1 by
		 * redirect_canonical() on a single product or post.
		 */
		?>
		<nav class="pp-woocommerce-pagination" aria-label="<?php esc_attr_e( 'Products pagination', 'powerpack-lite-for-elementor' ); ?>">
			<?php
			// The links keep every query key of the request, brackets included, so encode
			// them or the_content would run a shortcode a visitor put in the URL.
			echo PP_Helper::encode_shortcode_brackets( wp_kses_post( paginate_links( $args ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by wp_kses_post().
			?>
		</nav>
		<?php
	}

	/**
	 * Render the widget.
	 *
	 * @access protected
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();

		$this->query_posts( $settings );

		if ( ! $this->query->have_posts() ) {
			?>
			<div class="pp-woo-products-empty pp-wooproducts-empty">
				<p><?php echo wp_kses_post( $settings['no_products_message'] ); ?></p>
			</div>
			<?php
			return;
		}

		$columns = absint( $settings['products_columns'] );
		$columns = $columns ? $columns : 4;

		$image_size = $settings['thumbnail_size'];

		if ( 'custom' === $image_size ) {
			$dimension  = $settings['thumbnail_custom_dimension'];
			$image_size = [ absint( $dimension['width'] ), absint( $dimension['height'] ) ];
		} elseif ( ! $image_size ) {
			$image_size = 'woocommerce_thumbnail';
		}

		$this->add_render_attribute(
			'wrapper',
			'class',
			[
				'pp-woocommerce',
				'pp-woo-products-grid',
				'pp-woo-skin-' . $this->get_render_skin( $settings ),
				'pp-woo-query-' . $this->get_render_source( $settings ),
			]
		);

		$this->add_render_attribute( 'inner', 'class', [ 'pp-woo-products-inner', 'columns-' . $columns ] );

		if ( 'zoom' === $settings['products_hover_style'] ) {
			$this->add_render_attribute( 'inner', 'class', 'pp-woo-product__hover-zoom' );
		}

		$change_text = 'yes' === $settings['show_add_cart'] && 'yes' === $settings['change_add_to_cart_text'];

		if ( $change_text ) {
			$this->add_to_cart_texts = [
				'simple'    => $settings['add_to_cart_simple_text'] ? $settings['add_to_cart_simple_text'] : esc_html__( 'Add to cart', 'powerpack-lite-for-elementor' ),
				'variable'  => $settings['add_to_cart_variable_text'] ? $settings['add_to_cart_variable_text'] : esc_html__( 'Select options', 'powerpack-lite-for-elementor' ),
				'grouped'   => $settings['add_to_cart_group_text'] ? $settings['add_to_cart_group_text'] : esc_html__( 'View products', 'powerpack-lite-for-elementor' ),
				'read_more' => $settings['add_to_cart_read_more_text'] ? $settings['add_to_cart_read_more_text'] : esc_html__( 'Read more', 'powerpack-lite-for-elementor' ),
			];

			add_filter( 'woocommerce_product_add_to_cart_text', [ $this, 'add_to_cart_button_text' ], 10, 2 );
			add_filter( 'woocommerce_product_add_to_cart_description', [ $this, 'add_to_cart_button_description' ], 10, 2 );
		}

		wc_set_loop_prop( 'columns', $columns );
		?>
		<div <?php $this->print_render_attribute_string( 'wrapper' ); ?>>
			<div <?php $this->print_render_attribute_string( 'inner' ); ?>>
				<ul class="products elementor-grid columns-<?php echo esc_attr( $columns ); ?>" aria-label="<?php esc_attr_e( 'Products', 'powerpack-lite-for-elementor' ); ?>">
					<?php
					while ( $this->query->have_posts() ) {
						$this->query->the_post();
						$this->render_product( $settings, $image_size );
					}
					?>
				</ul>
				<?php
				if ( $this->has_pagination( $settings ) ) {
					$this->render_pagination( $settings );
				}
				?>
			</div>
		</div>
		<?php
		if ( $change_text ) {
			remove_filter( 'woocommerce_product_add_to_cart_text', [ $this, 'add_to_cart_button_text' ], 10 );
			remove_filter( 'woocommerce_product_add_to_cart_description', [ $this, 'add_to_cart_button_description' ], 10 );
		}

		wc_reset_loop();
		wp_reset_postdata();
	}
}
