<?php
namespace PowerpackElementsLite\Modules\ThemeElements\Widgets;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Css_Filter;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Typography;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use PowerpackElementsLite\Classes\PP_Helper;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Featured Image widget.
 *
 * The featured image of the post being shown, with an optional fallback
 * image for posts that have none.
 *
 * @since 3.3.0
 */
class Featured_Image extends Theme_Widget {

	/**
	 * Widget name.
	 *
	 * @since 3.3.0
	 * @return string
	 */
	public function get_name() {
		return parent::get_widget_name( 'Featured_Image' );
	}

	/**
	 * Widget title.
	 *
	 * @since 3.3.0
	 * @return string
	 */
	public function get_title() {
		return parent::get_widget_title( 'Featured_Image' );
	}

	/**
	 * Widget icon.
	 *
	 * @since 3.3.0
	 * @return string
	 */
	public function get_icon() {
		return parent::get_widget_icon( 'Featured_Image' );
	}

	/**
	 * Widget keywords.
	 *
	 * @since 3.3.0
	 * @return array
	 */
	public function get_keywords() {
		return parent::get_widget_keywords( 'Featured_Image' );
	}

	/**
	 * Styles the widget needs.
	 *
	 * @since 3.3.0
	 * @return array
	 */
	public function get_style_depends() {
		return [ 'widget-pp-featured-image' ];
	}

	/**
	 * Register controls.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	protected function register_controls() {
		$this->register_content_controls();
		$this->register_image_style_controls();
		$this->register_caption_style_controls();
	}

	/**
	 * Content tab.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	protected function register_content_controls() {
		$this->start_controls_section(
			'section_image',
			[
				'label' => esc_html__( 'Image', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			[
				'name'    => 'image',
				'default' => 'large',
			]
		);

		$this->add_control(
			'fallback_image',
			[
				'label'       => esc_html__( 'Fallback Image', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::MEDIA,
				'default'     => [
					'url' => '',
				],
				'description' => esc_html__( 'Shown for posts that have no featured image. With none chosen, those posts show nothing here.', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'caption',
			[
				'label'   => esc_html__( 'Caption', 'powerpack-lite-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'options' => [
					''           => esc_html__( 'None', 'powerpack-lite-for-elementor' ),
					'attachment' => esc_html__( 'Image caption', 'powerpack-lite-for-elementor' ),
				],
				'default' => '',
			]
		);

		$this->add_control(
			'link_to',
			[
				'label'     => esc_html__( 'Link', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => [
					''       => esc_html__( 'None', 'powerpack-lite-for-elementor' ),
					'post'   => esc_html__( 'Post', 'powerpack-lite-for-elementor' ),
					'file'   => esc_html__( 'Media File', 'powerpack-lite-for-elementor' ),
					'custom' => esc_html__( 'Custom URL', 'powerpack-lite-for-elementor' ),
				],
				'default'   => '',
				'separator' => 'before',
			]
		);

		$this->add_control(
			'open_lightbox',
			[
				'label'       => esc_html__( 'Lightbox', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'description' => sprintf(
					/* translators: 1: Link open tag, 2: Link close tag. */
					esc_html__( 'Manage your site’s lightbox settings in the %1$sLightbox panel%2$s.', 'powerpack-lite-for-elementor' ),
					'<a href="javascript: $e.run( \'panel/global/open\' ).then( () => $e.route( \'panel/global/settings-lightbox\' ) )">',
					'</a>'
				),
				'default'     => 'default',
				'options'     => [
					'default' => esc_html__( 'Default', 'powerpack-lite-for-elementor' ),
					'yes'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
					'no'      => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				],
				'condition'   => [
					'link_to' => 'file',
				],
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
				'separator' => 'before',
				'selectors' => [
					'{{WRAPPER}} .pp-featured-image' => 'text-align: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style tab: the image.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	protected function register_image_style_controls() {
		$this->start_controls_section(
			'section_image_style',
			[
				'label' => esc_html__( 'Image', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'width',
			[
				'label'      => esc_html__( 'Width', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
				'range'      => [
					'px' => [
						'min' => 1,
						'max' => 1000,
					],
					'%'  => [
						'min' => 1,
						'max' => 100,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-featured-image img' => 'width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'max_width',
			[
				'label'      => esc_html__( 'Max Width', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
				'range'      => [
					'px' => [
						'min' => 1,
						'max' => 1000,
					],
					'%'  => [
						'min' => 1,
						'max' => 100,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-featured-image img' => 'max-width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'height',
			[
				'label'      => esc_html__( 'Height', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'vh', 'custom' ],
				'range'      => [
					'px' => [
						'min' => 1,
						'max' => 1000,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-featured-image img' => 'height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		// Only means something once a height is set; cover crops the image to fill it.
		$this->add_responsive_control(
			'object_fit',
			[
				'label'     => esc_html__( 'Object Fit', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => [
					''        => esc_html__( 'Default', 'powerpack-lite-for-elementor' ),
					'fill'    => esc_html__( 'Fill', 'powerpack-lite-for-elementor' ),
					'cover'   => esc_html__( 'Cover', 'powerpack-lite-for-elementor' ),
					'contain' => esc_html__( 'Contain', 'powerpack-lite-for-elementor' ),
				],
				'default'   => '',
				'condition' => [
					'height[size]!' => '',
				],
				'selectors' => [
					'{{WRAPPER}} .pp-featured-image img' => 'object-fit: {{VALUE}};',
				],
			]
		);

		$this->start_controls_tabs( 'image_effects' );

		$this->start_controls_tab(
			'image_effects_normal',
			[
				'label' => esc_html__( 'Normal', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'opacity',
			[
				'label'     => esc_html__( 'Opacity', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => [
					'px' => [
						'max'  => 1,
						'min'  => 0.1,
						'step' => 0.01,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .pp-featured-image img' => 'opacity: {{SIZE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Css_Filter::get_type(),
			[
				'name'     => 'css_filters',
				'selector' => '{{WRAPPER}} .pp-featured-image img',
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'image_effects_hover',
			[
				'label' => esc_html__( 'Hover', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'opacity_hover',
			[
				'label'     => esc_html__( 'Opacity', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => [
					'px' => [
						'max'  => 1,
						'min'  => 0.1,
						'step' => 0.01,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .pp-featured-image:hover img' => 'opacity: {{SIZE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Css_Filter::get_type(),
			[
				'name'     => 'css_filters_hover',
				'selector' => '{{WRAPPER}} .pp-featured-image:hover img',
			]
		);

		$this->add_control(
			'hover_transition',
			[
				'label'     => esc_html__( 'Transition Duration', 'powerpack-lite-for-elementor' ) . ' (s)',
				'type'      => Controls_Manager::SLIDER,
				'range'     => [
					'px' => [
						'min'  => 0,
						'max'  => 3,
						'step' => 0.1,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .pp-featured-image img' => 'transition-duration: {{SIZE}}s',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'      => 'image_border',
				'selector'  => '{{WRAPPER}} .pp-featured-image img',
				'separator' => 'before',
			]
		);

		$this->add_responsive_control(
			'image_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-featured-image img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'image_box_shadow',
				'selector' => '{{WRAPPER}} .pp-featured-image img',
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style tab: the caption.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	protected function register_caption_style_controls() {
		$this->start_controls_section(
			'section_caption_style',
			[
				'label'     => esc_html__( 'Caption', 'powerpack-lite-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					'caption!' => '',
				],
			]
		);

		$this->add_responsive_control(
			'caption_align',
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
					'{{WRAPPER}} .pp-featured-image-caption' => 'text-align: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'caption_color',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => [
					'default' => Global_Colors::COLOR_TEXT,
				],
				'selectors' => [
					'{{WRAPPER}} .pp-featured-image-caption' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'caption_typography',
				'global'   => [
					'default' => Global_Typography::TYPOGRAPHY_TEXT,
				],
				'selector' => '{{WRAPPER}} .pp-featured-image-caption',
			]
		);

		$this->add_responsive_control(
			'caption_spacing',
			[
				'label'      => esc_html__( 'Spacing', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 100,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-featured-image-caption' => 'margin-top: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * The image to show: the post's featured image, else the fallback.
	 *
	 * @since 3.3.0
	 * @param array $settings Widget settings.
	 * @return int Attachment ID, or 0.
	 */
	protected function get_image_id( $settings ) {
		$post_id  = get_the_ID();
		$image_id = $post_id ? (int) get_post_thumbnail_id( $post_id ) : 0;

		if ( ! $image_id && ! empty( $settings['fallback_image']['id'] ) ) {
			$image_id = (int) $settings['fallback_image']['id'];
		}

		return $image_id && wp_attachment_is_image( $image_id ) ? $image_id : 0;
	}

	/**
	 * Print the image.
	 *
	 * Nothing on the site when there is no image; the editor says why
	 * instead of leaving an empty box.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	protected function render_widget() {
		$settings = $this->get_settings_for_display();
		$image_id = $this->get_image_id( $settings );

		if ( ! $image_id ) {
			$this->render_editor_placeholder( [
				'title' => $this->get_title(),
				'body'  => get_the_ID()
					? esc_html__( 'This post has no featured image. Choose a Fallback Image to show something in its place.', 'powerpack-lite-for-elementor' )
					: esc_html__( 'Shows the featured image of the post being viewed. There is no post here to take it from.', 'powerpack-lite-for-elementor' ),
			] );

			return;
		}

		// The image group control reads its image from the settings, under its own name.
		$image_settings          = $settings;
		$image_settings['image'] = [
			'id'  => $image_id,
			'url' => wp_get_attachment_image_url( $image_id, 'full' ),
		];

		$image = Group_Control_Image_Size::get_attachment_image_html( $image_settings, 'image' );

		if ( ! $image ) {
			return;
		}

		$caption  = 'attachment' === $settings['caption'] ? wp_get_attachment_caption( $image_id ) : '';
		$link_to  = $settings['link_to'];
		$no_alt   = '' === trim( (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ) );
		$title    = wp_strip_all_tags( (string) get_the_title() );
		$has_link = false;

		if ( 'post' === $link_to && get_the_ID() ) {
			$this->add_render_attribute( 'link', 'href', esc_url( get_permalink() ) );
			$has_link = true;

			// A link holding only an image with no alt text would have no name.
			if ( $no_alt && '' !== $title ) {
				$this->add_render_attribute( 'link', 'aria-label', $title );
			}
		} elseif ( 'file' === $link_to ) {
			$this->add_render_attribute( 'link', 'href', esc_url( wp_get_attachment_image_url( $image_id, 'full' ) ) );
			$this->add_lightbox_data_attributes( 'link', $image_id, $settings['open_lightbox'], $this->get_id() );
			$has_link = true;

			if ( $no_alt && '' !== $title && 'no' !== $settings['open_lightbox'] ) {
				/* translators: %s: post title */
				$this->add_render_attribute( 'link', 'aria-label', sprintf( __( 'Open image in lightbox: %s', 'powerpack-lite-for-elementor' ), $title ) );
			} elseif ( $no_alt && '' !== $title ) {
				$this->add_render_attribute( 'link', 'aria-label', $title );
			}
		} elseif ( 'custom' === $link_to && ! empty( $settings['link']['url'] ) ) {
			$this->add_link_attributes( 'link', $settings['link'] );
			$has_link = true;

			if ( $no_alt && '' !== $title ) {
				$this->add_render_attribute( 'link', 'aria-label', $title );
			}
		}

		$this->add_render_attribute( 'wrapper', 'class', 'pp-featured-image' );

		/*
		 * One of two fixed tags, never a setting, so it is printed as is:
		 * the tag validator would turn figure into div and leave the
		 * figcaption stranded.
		 */
		$tag   = '' !== trim( (string) $caption ) ? 'figure' : 'div';
		$image = PP_Helper::kses_image( $image );

		// No whitespace inside the link: it would show as an underlined gap beside the image.
		if ( $has_link ) {
			$image = '<a ' . $this->get_render_attribute_string( 'link' ) . '>' . $image . '</a>';
		}
		?>
		<<?php echo 'figure' === $tag ? 'figure' : 'div'; ?> <?php $this->print_render_attribute_string( 'wrapper' ); ?>>
			<?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image escaped by PP_Helper::kses_image(), link attributes by Elementor. ?>
			<?php if ( 'figure' === $tag ) : ?>
				<figcaption class="pp-featured-image-caption"><?php echo wp_kses_post( $caption ); ?></figcaption>
			<?php endif; ?>
		</<?php echo 'figure' === $tag ? 'figure' : 'div'; ?>>
		<?php
	}
}
