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
 * Post Title widget.
 *
 * The title of the post being shown: the post itself on a single post or
 * page, the current item in a Loop Grid, or the sample post a Site Builder
 * template previews with in the editor.
 *
 * @since 3.3.0
 */
class Post_Title extends Theme_Widget {

	/**
	 * Widget name.
	 *
	 * @since 3.3.0
	 * @return string
	 */
	public function get_name() {
		return parent::get_widget_name( 'Post_Title' );
	}

	/**
	 * Widget title.
	 *
	 * @since 3.3.0
	 * @return string
	 */
	public function get_title() {
		return parent::get_widget_title( 'Post_Title' );
	}

	/**
	 * Widget icon.
	 *
	 * @since 3.3.0
	 * @return string
	 */
	public function get_icon() {
		return parent::get_widget_icon( 'Post_Title' );
	}

	/**
	 * Widget keywords.
	 *
	 * @since 3.3.0
	 * @return array
	 */
	public function get_keywords() {
		return parent::get_widget_keywords( 'Post_Title' );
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
			'link_to',
			[
				'label'       => esc_html__( 'Link', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => [
					''       => esc_html__( 'None', 'powerpack-lite-for-elementor' ),
					'post'   => esc_html__( 'Post', 'powerpack-lite-for-elementor' ),
					'custom' => esc_html__( 'Custom URL', 'powerpack-lite-for-elementor' ),
				],
				'default'     => '',
				'description' => esc_html__( 'Linking to the post suits a title in a list of posts. On the post itself, leave it off.', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'link',
			[
				'label'       => esc_html__( 'URL', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => [
					'active' => true,
				],
				'placeholder' => 'https://your-link.com',
				'condition'   => [
					'link_to' => 'custom',
				],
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
					'{{WRAPPER}} .pp-post-title' => 'text-align: {{VALUE}};',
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

		// The link too, or the theme's link colour would win over the title's.
		$this->add_control(
			'title_color',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => [
					'default' => Global_Colors::COLOR_PRIMARY,
				],
				'selectors' => [
					'{{WRAPPER}} .pp-post-title, {{WRAPPER}} .pp-post-title a' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'title_hover_color',
			[
				'label'     => esc_html__( 'Link Hover Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-post-title a:hover, {{WRAPPER}} .pp-post-title a:focus' => 'color: {{VALUE}};',
				],
				'condition' => [
					'link_to!' => '',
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
				'selector' => '{{WRAPPER}} .pp-post-title',
			]
		);

		$this->add_group_control(
			Group_Control_Text_Shadow::get_type(),
			[
				'name'     => 'text_shadow',
				'selector' => '{{WRAPPER}} .pp-post-title',
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Print the title.
	 *
	 * Nothing on the site when there is no post or it has no title; the
	 * editor says why instead of leaving an empty box.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	protected function render_widget() {
		$post_id = get_the_ID();
		$title   = $post_id ? get_the_title( $post_id ) : '';

		if ( '' === trim( wp_strip_all_tags( $title ) ) ) {
			$this->render_editor_placeholder( [
				'title' => $this->get_title(),
				'body'  => $post_id
					? esc_html__( 'This post has no title, so nothing shows here on the site.', 'powerpack-lite-for-elementor' )
					: esc_html__( 'Shows the title of the post being viewed. There is no post here to take it from.', 'powerpack-lite-for-elementor' ),
			] );

			return;
		}

		$settings = $this->get_settings_for_display();
		$tag      = PP_Helper::validate_html_tag( $settings['html_tag'] );
		$title    = wp_kses_post( $title );

		$this->add_render_attribute( 'title', 'class', 'pp-post-title' );

		if ( 'post' === $settings['link_to'] ) {
			$this->add_render_attribute( 'link', 'href', esc_url( get_permalink( $post_id ) ) );
		} elseif ( 'custom' === $settings['link_to'] && ! empty( $settings['link']['url'] ) ) {
			$this->add_link_attributes( 'link', $settings['link'] );
		}

		if ( $this->get_render_attributes( 'link' ) ) {
			$title = sprintf( '<a %1$s>%2$s</a>', $this->get_render_attribute_string( 'link' ), $title );
		}

		printf( '<%1$s %2$s>%3$s</%1$s>', $tag, $this->get_render_attribute_string( 'title' ), $title ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Tag validated, attributes escaped by Elementor, title through wp_kses_post().
	}
}
