<?php
namespace PowerpackElementsLite\Modules\ThemeElements\Widgets;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use PowerpackElementsLite\Classes\PP_Helper;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Post Content widget.
 *
 * The content of the post being shown, as the theme's single.php would
 * print it: through the_content, split into pages at <!--nextpage-->, behind
 * the password form when the post has a password. A post built with
 * Elementor prints its Elementor content instead.
 *
 * In the Elementor editor's preview of a post that a Single template wraps,
 * this is where the post's own editable content goes.
 *
 * @since 3.3.0
 */
class Post_Content extends Theme_Widget {

	/**
	 * Posts whose content is being printed, so a post that shows itself, or
	 * shows a post that shows it, stops instead of looping forever.
	 *
	 * @var array
	 * @since 3.3.0
	 */
	private static $printing = [];

	/**
	 * Widget name.
	 *
	 * @since 3.3.0
	 * @return string
	 */
	public function get_name() {
		return parent::get_widget_name( 'Post_Content' );
	}

	/**
	 * Widget title.
	 *
	 * @since 3.3.0
	 * @return string
	 */
	public function get_title() {
		return parent::get_widget_title( 'Post_Content' );
	}

	/**
	 * Widget icon.
	 *
	 * @since 3.3.0
	 * @return string
	 */
	public function get_icon() {
		return parent::get_widget_icon( 'Post_Content' );
	}

	/**
	 * Widget keywords.
	 *
	 * @since 3.3.0
	 * @return array
	 */
	public function get_keywords() {
		return parent::get_widget_keywords( 'Post_Content' );
	}

	/**
	 * Register controls.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			[
				'label' => esc_html__( 'Content', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'content_note',
			[
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Shows the content of the post being viewed. In a Single template, that is the post the template is used on.', 'powerpack-lite-for-elementor' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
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
					'{{WRAPPER}} .pp-post-content' => 'text-align: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_content_style',
			[
				'label' => esc_html__( 'Content', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'text_color',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => [
					'default' => Global_Colors::COLOR_TEXT,
				],
				'selectors' => [
					'{{WRAPPER}} .pp-post-content' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'typography',
				'global'   => [
					'default' => Global_Typography::TYPOGRAPHY_TEXT,
				],
				'selector' => '{{WRAPPER}} .pp-post-content',
			]
		);

		$this->add_control(
			'heading_color',
			[
				'label'     => esc_html__( 'Heading Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => [
					'{{WRAPPER}} .pp-post-content :is(h1, h2, h3, h4, h5, h6)' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'link_color',
			[
				'label'     => esc_html__( 'Link Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-post-content a' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'link_hover_color',
			[
				'label'     => esc_html__( 'Link Hover Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-post-content a:hover, {{WRAPPER}} .pp-post-content a:focus' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'paragraph_spacing',
			[
				'label'      => esc_html__( 'Paragraph Spacing', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'max' => 100,
					],
					'em' => [
						'max' => 10,
					],
					'rem' => [
						'max' => 10,
					],
				],
				'separator'  => 'before',
				'selectors'  => [
					'{{WRAPPER}} .pp-post-content p' => 'margin-block-end: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Print the content.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	protected function render_widget() {
		$post = get_post();

		if ( ! $post ) {
			$this->render_editor_placeholder( [
				'title' => $this->get_title(),
				'body'  => esc_html__( 'Shows the content of the post being viewed. There is no post here to take it from.', 'powerpack-lite-for-elementor' ),
			] );

			return;
		}

		if ( $this->shows_itself( $post ) ) {
			$this->render_editor_placeholder( [
				'title' => $this->get_title(),
				'body'  => in_array( $post->post_type, [ 'pp_template', 'elementor_library' ], true )
					? esc_html__( 'Shows the content of the post this template is used on.', 'powerpack-lite-for-elementor' )
					: esc_html__( 'This is the post\'s own content, so it cannot show itself here. Use it in a Single template.', 'powerpack-lite-for-elementor' ),
			] );

			return;
		}

		// The post being edited, inside the Single template that wraps it: the editor fills this in.
		if ( PP_Helper::is_preview_mode( $post->ID ) ) {
			echo '<div class="pp-post-content">' . \Elementor\Plugin::$instance->preview->builder_wrapper( '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor's own markup, attributes escaped by it.
			return;
		}

		echo '<div class="pp-post-content">';

		if ( post_password_required( $post ) ) {
			echo get_the_password_form( $post ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress core markup.
		} else {
			self::$printing[ $post->ID ] = true;

			$this->print_post_content( $post );

			unset( self::$printing[ $post->ID ] );
		}

		echo '</div>';
	}

	/**
	 * Whether the post is already being printed further up the page: it is
	 * the document this widget sits in, or this widget is inside its content.
	 *
	 * @since 3.3.0
	 * @param \WP_Post $post Post.
	 * @return bool
	 */
	private function shows_itself( $post ) {
		if ( isset( self::$printing[ $post->ID ] ) ) {
			return true;
		}

		$document = \Elementor\Plugin::$instance->documents->get_current();

		return $document && (int) $document->get_main_id() === (int) $post->ID;
	}

	/**
	 * Print a post's content, from Elementor if it was built with it.
	 *
	 * @since 3.3.0
	 * @param \WP_Post $post Post.
	 * @return void
	 */
	private function print_post_content( $post ) {
		$elementor = \Elementor\Plugin::$instance;
		$editor    = $elementor->editor;
		$frontend  = $elementor->frontend;

		// The post's elements print as on the site, not as editable elements of this template.
		$is_edit_mode = $editor->is_edit_mode();
		$editor->set_edit_mode( false );

		// Its CSS is already in the head on the site (Elementor adds it for the post being viewed).
		$content = $frontend->get_builder_content( $post->ID );

		$editor->set_edit_mode( $is_edit_mode );

		/*
		 * Elementor's own the_content filter would print the post's Elementor
		 * content a second time: it is meant for themes, which call the_content
		 * once, not for a widget inside Elementor content.
		 */
		$filter = [ $frontend, 'apply_builder_in_content' ];
		$had    = has_filter( 'the_content', $filter );

		if ( false !== $had ) {
			remove_filter( 'the_content', $filter, $had );
		}

		if ( '' !== $content ) {
			// Already HTML from Elementor: no paragraphs added to it.
			$frontend->remove_content_filters();

			/** This filter is documented in wp-includes/post-template.php */
			echo apply_filters( 'the_content', $content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the_content, core's filter, as the theme would print it.

			$frontend->restore_content_filters();
		} else {
			// Sets up the pages that get_the_content() and wp_link_pages() read.
			setup_postdata( $post );

			/** This filter is documented in wp-includes/post-template.php */
			echo apply_filters( 'the_content', get_the_content( null, false, $post ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the_content, core's filter, as the theme would print it.

			wp_link_pages( [
				'before'      => '<nav class="pp-post-content-pages" aria-label="' . esc_attr__( 'Post pages', 'powerpack-lite-for-elementor' ) . '"><span class="pp-post-content-pages-label">' . esc_html__( 'Pages:', 'powerpack-lite-for-elementor' ) . '</span>',
				'after'       => '</nav>',
				'link_before' => '<span>',
				'link_after'  => '</span>',
				'pagelink'    => '<span class="elementor-screen-only">' . esc_html__( 'Page', 'powerpack-lite-for-elementor' ) . ' </span>%',
			] );
		}

		if ( false !== $had ) {
			add_filter( 'the_content', $filter, $had );
		}
	}
}
