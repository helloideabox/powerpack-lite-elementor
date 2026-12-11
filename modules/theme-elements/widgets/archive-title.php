<?php
namespace PowerpackElementsLite\Modules\ThemeElements\Widgets;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Text_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use PowerpackElementsLite\Classes\PP_Helper;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Archive Title widget.
 *
 * The title of the archive being shown: a category, tag, author, date or
 * post type archive, the blog page, or the search results.
 *
 * @since 3.3.0
 */
class Archive_Title extends Theme_Widget {

	/**
	 * Widget name.
	 *
	 * @since 3.3.0
	 * @return string
	 */
	public function get_name() {
		return parent::get_widget_name( 'Archive_Title' );
	}

	/**
	 * Widget title.
	 *
	 * @since 3.3.0
	 * @return string
	 */
	public function get_title() {
		return parent::get_widget_title( 'Archive_Title' );
	}

	/**
	 * Widget icon.
	 *
	 * @since 3.3.0
	 * @return string
	 */
	public function get_icon() {
		return parent::get_widget_icon( 'Archive_Title' );
	}

	/**
	 * Widget keywords.
	 *
	 * @since 3.3.0
	 * @return array
	 */
	public function get_keywords() {
		return parent::get_widget_keywords( 'Archive_Title' );
	}

	/**
	 * Register controls.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_title',
			[
				'label' => esc_html__( 'Title', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'html_tag',
			[
				'label'   => esc_html__( 'HTML Tag', 'powerpack-lite-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'options' => [
					'h1'   => 'H1',
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'div'  => 'div',
					'span' => 'span',
					'p'    => 'p',
				],
				'default' => 'h1',
			]
		);

		$this->add_control(
			'show_prefix',
			[
				'label'       => esc_html__( 'Show Prefix', 'powerpack-lite-for-elementor' ),
				'description' => esc_html__( 'The kind of archive before its name, such as "Category:" or "Author:".', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
			]
		);

		$this->add_control(
			'search_title',
			[
				'label'       => esc_html__( 'Search Results Title', 'powerpack-lite-for-elementor' ),
				'description' => esc_html__( '{query} is replaced with what was searched for.', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'Search results for: {query}', 'powerpack-lite-for-elementor' ),
				'label_block' => true,
			]
		);

		$this->add_responsive_control(
			'align',
			[
				'label'     => esc_html__( 'Alignment', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => [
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
						'title' => esc_html__( 'Justified', 'powerpack-lite-for-elementor' ),
						'icon'  => 'eicon-text-align-justify',
					],
				],
				'selectors' => [
					'{{WRAPPER}} .pp-archive-title' => 'text-align: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_title_style',
			[
				'label' => esc_html__( 'Title', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'title_color',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => [
					'default' => Global_Colors::COLOR_PRIMARY,
				],
				'selectors' => [
					'{{WRAPPER}} .pp-archive-title' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'typography',
				'global'   => [
					'default' => Global_Typography::TYPOGRAPHY_PRIMARY,
				],
				'selector' => '{{WRAPPER}} .pp-archive-title',
			]
		);

		$this->add_group_control(
			Group_Control_Text_Shadow::get_type(),
			[
				'name'     => 'text_shadow',
				'selector' => '{{WRAPPER}} .pp-archive-title',
			]
		);

		$this->add_control(
			'prefix_heading',
			[
				'label'     => esc_html__( 'Prefix', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => [
					'show_prefix' => 'yes',
				],
			]
		);

		$this->add_control(
			'prefix_color',
			[
				'label'     => esc_html__( 'Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-archive-title-prefix' => 'color: {{VALUE}};',
				],
				'condition' => [
					'show_prefix' => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'      => 'prefix_typography',
				'selector'  => '{{WRAPPER}} .pp-archive-title-prefix',
				'condition' => [
					'show_prefix' => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * The archive's name and its prefix, such as "Category:", apart.
	 *
	 * Search results use the widget's own wording, with no prefix.
	 *
	 * @since 3.3.0
	 * @param array $settings Widget settings.
	 * @return array Name and prefix, both HTML; the name '' when this is no archive.
	 */
	private function get_parts( $settings ) {
		if ( is_search() ) {
			$format = isset( $settings['search_title'] ) && '' !== trim( $settings['search_title'] ) ? $settings['search_title'] : esc_html__( 'Search results for: {query}', 'powerpack-lite-for-elementor' );

			return [
				'name'   => str_replace( '{query}', '<span class="pp-archive-title-query">' . PP_Helper::neutralize_shortcodes( esc_html( get_search_query( false ) ) ) . '</span>', esc_html( $format ) ),
				'prefix' => '',
			];
		}

		// WordPress calls the blog page "Archives"; it has its own name.
		if ( is_home() ) {
			$page = (int) get_option( 'page_for_posts' );

			return [
				'name'   => $page ? esc_html( get_the_title( $page ) ) : esc_html__( 'Latest Posts', 'powerpack-lite-for-elementor' ),
				'prefix' => '',
			];
		}

		if ( ! is_archive() ) {
			return [
				'name'   => '',
				'prefix' => '',
			];
		}

		// Take the prefix out of the title, keeping what any filter made of it.
		$prefix  = '';
		$capture = function ( $value ) use ( &$prefix ) {
			$prefix = (string) $value;

			return '';
		};

		add_filter( 'get_the_archive_title_prefix', $capture, PHP_INT_MAX );
		$name = get_the_archive_title();
		remove_filter( 'get_the_archive_title_prefix', $capture, PHP_INT_MAX );

		return [
			'name'   => wp_kses_post( $name ),
			'prefix' => wp_kses_post( $prefix ),
		];
	}

	/**
	 * Print the title.
	 *
	 * Nothing on the site anywhere but an archive, the blog page or the
	 * search results; the editor says why instead.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	protected function render_widget() {
		$settings = $this->get_settings_for_display();
		$parts    = $this->get_parts( $settings );

		if ( '' === trim( wp_strip_all_tags( $parts['name'] ) ) && ! is_search() ) {
			$this->render_editor_placeholder( [
				'title' => $this->get_title(),
				'body'  => esc_html__( 'Shows the title of the archive or search results being viewed. Use it in an Archive or Search Results template.', 'powerpack-lite-for-elementor' ),
			] );

			return;
		}

		$title = $parts['name'];

		if ( 'yes' === $settings['show_prefix'] && '' !== $parts['prefix'] ) {
			$title = '<span class="pp-archive-title-prefix">' . $parts['prefix'] . '</span> ' . $title;
		}

		printf(
			'<%1$s class="pp-archive-title">%2$s</%1$s>',
			PP_Helper::validate_html_tag( $settings['html_tag'] ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Validated against a list.
			$title // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in get_parts().
		);
	}
}
