<?php
namespace PowerpackElementsLite\Modules\ThemeElements\Widgets;

use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Post Info widget.
 *
 * A list of facts about the post being shown: its date, author, terms,
 * comment count, reading time, or text of your own. Each is an item of a
 * repeater, so they can be reordered, styled and linked one by one.
 *
 * @since 3.3.0
 */
class Post_Info extends Theme_Widget {

	/**
	 * Icon each item type shows by default.
	 *
	 * @since 3.3.0
	 */
	const DEFAULT_ICONS = [
		'date'         => [
			'value'   => 'far fa-calendar',
			'library' => 'fa-regular',
		],
		'modified'     => [
			'value'   => 'far fa-calendar-check',
			'library' => 'fa-regular',
		],
		'author'       => [
			'value'   => 'far fa-user',
			'library' => 'fa-regular',
		],
		'terms'        => [
			'value'   => 'fas fa-tags',
			'library' => 'fa-solid',
		],
		'comments'     => [
			'value'   => 'far fa-comment',
			'library' => 'fa-regular',
		],
		'reading_time' => [
			'value'   => 'far fa-clock',
			'library' => 'fa-regular',
		],
		'custom'       => [
			'value'   => 'fas fa-info-circle',
			'library' => 'fa-solid',
		],
	];

	/**
	 * Widget name.
	 *
	 * @since 3.3.0
	 * @return string
	 */
	public function get_name() {
		return parent::get_widget_name( 'Post_Info' );
	}

	/**
	 * Widget title.
	 *
	 * @since 3.3.0
	 * @return string
	 */
	public function get_title() {
		return parent::get_widget_title( 'Post_Info' );
	}

	/**
	 * Widget icon.
	 *
	 * @since 3.3.0
	 * @return string
	 */
	public function get_icon() {
		return parent::get_widget_icon( 'Post_Info' );
	}

	/**
	 * Widget keywords.
	 *
	 * @since 3.3.0
	 * @return array
	 */
	public function get_keywords() {
		return parent::get_widget_keywords( 'Post_Info' );
	}

	/**
	 * Styles the widget needs.
	 *
	 * @since 3.3.0
	 * @return array
	 */
	public function get_style_depends() {
		return [ 'widget-pp-post-info' ];
	}

	/**
	 * Item types and their names.
	 *
	 * @since 3.3.0
	 * @return array
	 */
	protected function get_item_types() {
		return [
			'date'         => esc_html__( 'Date', 'powerpack-lite-for-elementor' ),
			'modified'     => esc_html__( 'Last Modified', 'powerpack-lite-for-elementor' ),
			'author'       => esc_html__( 'Author', 'powerpack-lite-for-elementor' ),
			'terms'        => esc_html__( 'Terms', 'powerpack-lite-for-elementor' ),
			'comments'     => esc_html__( 'Comments', 'powerpack-lite-for-elementor' ),
			'reading_time' => esc_html__( 'Reading Time', 'powerpack-lite-for-elementor' ),
			'custom'       => esc_html__( 'Custom', 'powerpack-lite-for-elementor' ),
		];
	}

	/**
	 * Register controls.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	protected function register_controls() {
		$this->register_items_controls();
		$this->register_layout_controls();
		$this->register_items_style_controls();
		$this->register_icon_style_controls();
		$this->register_avatar_style_controls();
	}

	/**
	 * Content tab: the items.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	protected function register_items_controls() {
		$this->start_controls_section(
			'section_items',
			[
				'label' => esc_html__( 'Items', 'powerpack-lite-for-elementor' ),
			]
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'type',
			[
				'label'   => esc_html__( 'Type', 'powerpack-lite-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'options' => $this->get_item_types(),
				'default' => 'date',
			]
		);

		// Examples from a fixed date, so the list reads the same every day.
		$example = strtotime( '2026-03-21 14:30:00' );

		$repeater->add_control(
			'date_format',
			[
				'label'     => esc_html__( 'Date Format', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => [
					''       => esc_html__( 'Site default', 'powerpack-lite-for-elementor' ),
					'F j, Y' => date_i18n( 'F j, Y', $example ),
					'Y-m-d'  => date_i18n( 'Y-m-d', $example ),
					'm/d/Y'  => date_i18n( 'm/d/Y', $example ),
					'd/m/Y'  => date_i18n( 'd/m/Y', $example ),
					'human'  => esc_html__( 'Time ago (e.g. 3 days ago)', 'powerpack-lite-for-elementor' ),
					'custom' => esc_html__( 'Custom', 'powerpack-lite-for-elementor' ),
				],
				'default'   => '',
				'condition' => [
					'type' => [ 'date', 'modified' ],
				],
			]
		);

		$repeater->add_control(
			'custom_date_format',
			[
				'label'       => esc_html__( 'Custom Format', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'F j, Y',
				'description' => sprintf(
					/* translators: 1: Link open tag, 2: Link close tag. */
					esc_html__( 'Uses PHP date characters. %1$sDocumentation on date formatting%2$s.', 'powerpack-lite-for-elementor' ),
					'<a href="https://wordpress.org/documentation/article/customize-date-and-time-format/" target="_blank" rel="noopener">',
					'</a>'
				),
				'condition'   => [
					'type'        => [ 'date', 'modified' ],
					'date_format' => 'custom',
				],
			]
		);

		$repeater->add_control(
			'taxonomy',
			[
				'label'     => esc_html__( 'Taxonomy', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => $this->get_taxonomy_options(),
				'default'   => 'category',
				'condition' => [
					'type' => 'terms',
				],
			]
		);

		$repeater->add_control(
			'term_separator',
			[
				'label'     => esc_html__( 'Separator', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => ', ',
				'condition' => [
					'type' => 'terms',
				],
			]
		);

		$repeater->add_control(
			'show_avatar',
			[
				'label'     => esc_html__( 'Avatar', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SWITCHER,
				'condition' => [
					'type' => 'author',
				],
			]
		);

		$repeater->add_control(
			'words_per_minute',
			[
				'label'     => esc_html__( 'Words Per Minute', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 50,
				'max'       => 1000,
				'default'   => 200,
				'condition' => [
					'type' => 'reading_time',
				],
			]
		);

		$repeater->add_control(
			'custom_text',
			[
				'label'       => esc_html__( 'Text', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => [
					'active' => true,
				],
				'label_block' => true,
				'condition'   => [
					'type' => 'custom',
				],
			]
		);

		$repeater->add_control(
			'before',
			[
				'label'       => esc_html__( 'Text Before', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => esc_html__( 'e.g. By', 'powerpack-lite-for-elementor' ),
				'condition'   => [
					'type!' => 'custom',
				],
			]
		);

		$repeater->add_control(
			'link',
			[
				'label'       => esc_html__( 'Link', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => esc_html__( 'Date links to its day\'s posts, author to their posts, terms to their archives, comments to the comment section.', 'powerpack-lite-for-elementor' ),
				'condition'   => [
					'type' => [ 'date', 'author', 'terms', 'comments' ],
				],
			]
		);

		$repeater->add_control(
			'custom_url',
			[
				'label'     => esc_html__( 'Link', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::URL,
				'dynamic'   => [
					'active' => true,
				],
				'condition' => [
					'type' => 'custom',
				],
			]
		);

		$repeater->add_control(
			'show_icon',
			[
				'label'     => esc_html__( 'Icon', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => [
					'default' => esc_html__( 'Default', 'powerpack-lite-for-elementor' ),
					'custom'  => esc_html__( 'Custom', 'powerpack-lite-for-elementor' ),
					'none'    => esc_html__( 'None', 'powerpack-lite-for-elementor' ),
				],
				'default'   => 'default',
				'separator' => 'before',
			]
		);

		$repeater->add_control(
			'selected_icon',
			[
				'label'     => esc_html__( 'Choose Icon', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'condition' => [
					'show_icon' => 'custom',
				],
			]
		);

		$labels = wp_json_encode( array_map( 'html_entity_decode', $this->get_item_types() ) );

		$this->add_control(
			'items',
			[
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => [
					[ 'type' => 'author' ],
					[ 'type' => 'date' ],
					[ 'type' => 'comments' ],
				],
				'title_field' => '<# var ppTypes = ' . $labels . '; #>{{{ ppTypes[ type ] || type }}}',
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Public taxonomies a post can be filed under.
	 *
	 * @since 3.3.0
	 * @return array
	 */
	protected function get_taxonomy_options() {
		$options    = [];
		$taxonomies = get_taxonomies(
			[
				'public'  => true,
				'show_ui' => true,
			],
			'objects'
		);

		foreach ( $taxonomies as $taxonomy ) {
			if ( 'post_format' !== $taxonomy->name ) {
				$options[ $taxonomy->name ] = $taxonomy->labels->name;
			}
		}

		return $options;
	}

	/**
	 * Content tab: layout.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	protected function register_layout_controls() {
		$this->start_controls_section(
			'section_layout',
			[
				'label' => esc_html__( 'Layout', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'layout',
			[
				'label'   => esc_html__( 'Layout', 'powerpack-lite-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'options' => [
					'inline'  => esc_html__( 'Inline', 'powerpack-lite-for-elementor' ),
					'stacked' => esc_html__( 'Stacked', 'powerpack-lite-for-elementor' ),
				],
				'default' => 'inline',
			]
		);

		$this->add_responsive_control(
			'align',
			[
				'label'     => esc_html__( 'Alignment', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => [
					'start'  => [
						'title' => esc_html__( 'Start', 'powerpack-lite-for-elementor' ),
						'icon'  => 'eicon-text-align-left',
					],
					'center' => [
						'title' => esc_html__( 'Center', 'powerpack-lite-for-elementor' ),
						'icon'  => 'eicon-text-align-center',
					],
					'end'    => [
						'title' => esc_html__( 'End', 'powerpack-lite-for-elementor' ),
						'icon'  => 'eicon-text-align-right',
					],
				],
				'selectors' => [
					'{{WRAPPER}} .pp-post-info--inline'  => 'justify-content: {{VALUE}};',
					'{{WRAPPER}} .pp-post-info--stacked' => 'align-items: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'divider',
			[
				'label'     => esc_html__( 'Divider', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SWITCHER,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'divider_style',
			[
				'label'     => esc_html__( 'Style', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => [
					'solid'  => esc_html__( 'Solid', 'powerpack-lite-for-elementor' ),
					'double' => esc_html__( 'Double', 'powerpack-lite-for-elementor' ),
					'dotted' => esc_html__( 'Dotted', 'powerpack-lite-for-elementor' ),
					'dashed' => esc_html__( 'Dashed', 'powerpack-lite-for-elementor' ),
				],
				'default'   => 'solid',
				'condition' => [
					'divider' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .pp-post-info--inline .pp-post-info-item:not(:last-child)'  => 'border-inline-end-style: {{VALUE}};',
					'{{WRAPPER}} .pp-post-info--stacked .pp-post-info-item:not(:last-child)' => 'border-bottom-style: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'divider_weight',
			[
				'label'      => esc_html__( 'Weight', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'default'    => [
					'size' => 1,
				],
				'range'      => [
					'px' => [
						'min' => 1,
						'max' => 10,
					],
				],
				'condition'  => [
					'divider' => 'yes',
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-post-info--inline .pp-post-info-item:not(:last-child)'  => 'border-inline-end-width: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .pp-post-info--stacked .pp-post-info-item:not(:last-child)' => 'border-bottom-width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'divider_color',
			[
				'label'     => esc_html__( 'Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ddd',
				'condition' => [
					'divider' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .pp-post-info--inline .pp-post-info-item:not(:last-child)'  => 'border-inline-end-color: {{VALUE}};',
					'{{WRAPPER}} .pp-post-info--stacked .pp-post-info-item:not(:last-child)' => 'border-bottom-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style tab: the items.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	protected function register_items_style_controls() {
		$this->start_controls_section(
			'section_items_style',
			[
				'label' => esc_html__( 'Items', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		// Split either side of each item, so a divider sits in the middle of the space.
		$this->add_responsive_control(
			'space_between',
			[
				'label'      => esc_html__( 'Space Between', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 60,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-post-info--inline'  => 'row-gap: calc({{SIZE}}{{UNIT}} / 2);',
					'{{WRAPPER}} .pp-post-info--inline .pp-post-info-item:not(:last-child)' => 'padding-inline-end: calc({{SIZE}}{{UNIT}} / 2); margin-inline-end: calc({{SIZE}}{{UNIT}} / 2);',
					'{{WRAPPER}} .pp-post-info--stacked .pp-post-info-item:not(:last-child)' => 'padding-bottom: calc({{SIZE}}{{UNIT}} / 2); margin-bottom: calc({{SIZE}}{{UNIT}} / 2);',
				],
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
					'{{WRAPPER}} .pp-post-info-item' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'link_color',
			[
				'label'     => esc_html__( 'Link Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-post-info-item a' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'link_hover_color',
			[
				'label'     => esc_html__( 'Link Hover Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-post-info-item a:hover, {{WRAPPER}} .pp-post-info-item a:focus' => 'color: {{VALUE}};',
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
				'selector' => '{{WRAPPER}} .pp-post-info-item',
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style tab: icons.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	protected function register_icon_style_controls() {
		$this->start_controls_section(
			'section_icon_style',
			[
				'label' => esc_html__( 'Icon', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'icon_color',
			[
				'label'     => esc_html__( 'Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => [
					'default' => Global_Colors::COLOR_PRIMARY,
				],
				'selectors' => [
					'{{WRAPPER}} .pp-post-info-icon'     => 'color: {{VALUE}};',
					'{{WRAPPER}} .pp-post-info-icon svg' => 'fill: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'icon_size',
			[
				'label'      => esc_html__( 'Size', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min' => 6,
						'max' => 60,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-post-info-icon' => 'font-size: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'icon_spacing',
			[
				'label'      => esc_html__( 'Spacing', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 40,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-post-info-item' => 'column-gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style tab: the author's avatar.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	protected function register_avatar_style_controls() {
		$this->start_controls_section(
			'section_avatar_style',
			[
				'label' => esc_html__( 'Avatar', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'avatar_size',
			[
				'label'      => esc_html__( 'Size', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min' => 12,
						'max' => 96,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-post-info-avatar' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'avatar_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'custom' ],
				'range'      => [
					'%' => [
						'min' => 0,
						'max' => 50,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-post-info-avatar' => 'border-radius: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/* ---------------------------------------------------------------------
	 * Output
	 * ------------------------------------------------------------------ */

	/**
	 * Print the list.
	 *
	 * Items with nothing to say, such as terms on a post filed under none,
	 * are left out rather than printed empty.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	protected function render_widget() {
		$post = get_post();

		if ( ! $post ) {
			$this->render_editor_placeholder( [
				'title' => $this->get_title(),
				'body'  => esc_html__( 'Shows details of the post being viewed. There is no post here to take them from.', 'powerpack-lite-for-elementor' ),
			] );

			return;
		}

		$settings = $this->get_settings_for_display();
		$items    = [];

		foreach ( ! empty( $settings['items'] ) ? $settings['items'] : [] as $item ) {
			$html = $this->get_item_html( $item, $post );

			if ( '' !== $html ) {
				$items[] = $html;
			}
		}

		if ( ! $items ) {
			$this->render_editor_placeholder( [
				'title' => $this->get_title(),
				'body'  => esc_html__( 'None of the items has anything to show for this post.', 'powerpack-lite-for-elementor' ),
			] );

			return;
		}

		$layout = 'stacked' === $settings['layout'] ? 'stacked' : 'inline';

		$this->add_render_attribute( 'list', 'class', [ 'pp-post-info', 'pp-post-info--' . $layout ] );
		?>
		<ul <?php $this->print_render_attribute_string( 'list' ); ?>>
			<?php echo implode( '', $items ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each item escaped in get_item_html(). ?>
		</ul>
		<?php
	}

	/**
	 * One item's markup, or '' when it has nothing to show.
	 *
	 * @since 3.3.0
	 * @param array    $item Repeater item.
	 * @param \WP_Post $post Post being shown.
	 * @return string
	 */
	protected function get_item_html( $item, $post ) {
		$type  = isset( $item['type'] ) ? $item['type'] : '';
		$value = $this->get_item_value( $item, $post );

		if ( '' === $value ) {
			return '';
		}

		$parts  = [];
		$avatar = 'author' === $type && ! empty( $item['show_avatar'] ) ? get_avatar( $post->post_author, 96, '', '', [ 'class' => 'pp-post-info-avatar' ] ) : '';

		// The avatar takes the icon's place; both would say "author" twice.
		if ( $avatar ) {
			$parts[] = $avatar;
		} else {
			$icon = $this->get_icon_html( $item, $type );

			if ( '' !== $icon ) {
				$parts[] = $icon;
			}
		}

		$text = '';

		if ( 'custom' !== $type && ! empty( $item['before'] ) ) {
			$text .= '<span class="pp-post-info-before">' . esc_html( $item['before'] ) . '</span> ';
		}

		$parts[] = '<span class="pp-post-info-text">' . $text . $value . '</span>';

		return sprintf(
			'<li class="pp-post-info-item pp-post-info-item--%1$s elementor-repeater-item-%2$s">%3$s</li>',
			esc_attr( str_replace( '_', '-', $type ) ),
			esc_attr( isset( $item['_id'] ) ? $item['_id'] : '' ),
			implode( '', $parts )
		);
	}

	/**
	 * An item's value, escaped and linked where asked, or '' for none.
	 *
	 * @since 3.3.0
	 * @param array    $item Repeater item.
	 * @param \WP_Post $post Post being shown.
	 * @return string
	 */
	protected function get_item_value( $item, $post ) {
		$link = ! empty( $item['link'] );

		switch ( isset( $item['type'] ) ? $item['type'] : '' ) {
			case 'date':
				$date = $this->get_date_html( $item, $post, false );

				return $link ? $this->link( get_day_link( get_the_date( 'Y', $post ), get_the_date( 'm', $post ), get_the_date( 'd', $post ) ), $date ) : $date;

			case 'modified':
				return $this->get_date_html( $item, $post, true );

			case 'author':
				$name = esc_html( get_the_author_meta( 'display_name', $post->post_author ) );

				if ( '' === $name ) {
					return '';
				}

				return $link ? $this->link( get_author_posts_url( $post->post_author ), $name ) : $name;

			case 'terms':
				return $this->get_terms_html( $item, $post, $link );

			case 'comments':
				return $this->get_comments_html( $post, $link );

			case 'reading_time':
				$minutes = $this->get_reading_minutes( $post, ! empty( $item['words_per_minute'] ) ? (int) $item['words_per_minute'] : 200 );

				/* translators: %s: number of minutes */
				return esc_html( sprintf( _n( '%s min read', '%s min read', $minutes, 'powerpack-lite-for-elementor' ), number_format_i18n( $minutes ) ) );

			case 'custom':
				$text = ! empty( $item['custom_text'] ) ? wp_kses_post( $item['custom_text'] ) : '';

				if ( '' === $text || empty( $item['custom_url']['url'] ) ) {
					return $text;
				}

				$key = 'custom-link-' . ( isset( $item['_id'] ) ? $item['_id'] : '' );
				$this->add_link_attributes( $key, $item['custom_url'] );

				return '<a ' . $this->get_render_attribute_string( $key ) . '>' . $text . '</a>';
		}

		return '';
	}

	/**
	 * A link around already escaped text.
	 *
	 * @since 3.3.0
	 * @param string $url  URL.
	 * @param string $html Escaped text.
	 * @return string
	 */
	protected function link( $url, $html ) {
		return $url ? '<a href="' . esc_url( $url ) . '">' . $html . '</a>' : $html;
	}

	/**
	 * The published or modified date in a <time> element.
	 *
	 * @since 3.3.0
	 * @param array    $item     Repeater item.
	 * @param \WP_Post $post     Post being shown.
	 * @param bool     $modified Whether to show the modified date.
	 * @return string
	 */
	protected function get_date_html( $item, $post, $modified ) {
		$format = isset( $item['date_format'] ) ? $item['date_format'] : '';

		if ( 'custom' === $format ) {
			$format = ! empty( $item['custom_date_format'] ) ? $item['custom_date_format'] : '';
		}

		$timestamp = $modified ? get_post_modified_time( 'U', true, $post ) : get_post_time( 'U', true, $post );

		if ( 'human' === $format ) {
			/* translators: %s: how long ago, e.g. "3 days" */
			$text = sprintf( __( '%s ago', 'powerpack-lite-for-elementor' ), human_time_diff( $timestamp, time() ) );
		} else {
			$text = $modified ? get_the_modified_date( $format, $post ) : get_the_date( $format, $post );
		}

		return sprintf(
			'<time datetime="%1$s">%2$s</time>',
			esc_attr( $modified ? get_the_modified_date( 'c', $post ) : get_the_date( 'c', $post ) ),
			esc_html( $text )
		);
	}

	/**
	 * The post's terms in one taxonomy, or '' when it has none.
	 *
	 * @since 3.3.0
	 * @param array    $item Repeater item.
	 * @param \WP_Post $post Post being shown.
	 * @param bool     $link Whether to link each term.
	 * @return string
	 */
	protected function get_terms_html( $item, $post, $link ) {
		$taxonomy = ! empty( $item['taxonomy'] ) ? $item['taxonomy'] : 'category';

		if ( ! taxonomy_exists( $taxonomy ) || ! is_object_in_taxonomy( $post->post_type, $taxonomy ) ) {
			return '';
		}

		$terms = get_the_terms( $post, $taxonomy );

		if ( ! $terms || is_wp_error( $terms ) ) {
			return '';
		}

		$names = [];

		foreach ( $terms as $term ) {
			$name    = esc_html( $term->name );
			$url     = $link ? get_term_link( $term ) : '';
			$names[] = $url && ! is_wp_error( $url ) ? $this->link( $url, $name ) : $name;
		}

		$separator = isset( $item['term_separator'] ) ? $item['term_separator'] : ', ';

		return implode( esc_html( $separator ), $names );
	}

	/**
	 * The comment count, or '' where comments are closed and there are none.
	 *
	 * @since 3.3.0
	 * @param \WP_Post $post Post being shown.
	 * @param bool     $link Whether to link to the comments.
	 * @return string
	 */
	protected function get_comments_html( $post, $link ) {
		$count = (int) get_comments_number( $post );

		if ( ! $count && ! comments_open( $post ) ) {
			return '';
		}

		$text = $count
			/* translators: %s: number of comments */
			? sprintf( _n( '%s comment', '%s comments', $count, 'powerpack-lite-for-elementor' ), number_format_i18n( $count ) )
			: __( 'No comments', 'powerpack-lite-for-elementor' );

		return $link ? $this->link( get_comments_link( $post ), esc_html( $text ) ) : esc_html( $text );
	}

	/**
	 * Minutes it takes to read the post, at least one.
	 *
	 * @since 3.3.0
	 * @param \WP_Post $post             Post being shown.
	 * @param int      $words_per_minute Reading speed.
	 * @return int
	 */
	protected function get_reading_minutes( $post, $words_per_minute ) {
		$text  = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
		$words = preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY );

		/**
		 * Filter the number of words a post's reading time is worked out from.
		 *
		 * @since 3.3.0
		 * @param int      $count Words counted, split on white space.
		 * @param \WP_Post $post  Post.
		 */
		$count = (int) apply_filters( 'powerpack_post_info_word_count', count( $words ), $post );

		return max( 1, (int) ceil( $count / max( 1, $words_per_minute ) ) );
	}

	/**
	 * An item's icon, or '' for none.
	 *
	 * @since 3.3.0
	 * @param array  $item Repeater item.
	 * @param string $type Item type.
	 * @return string
	 */
	protected function get_icon_html( $item, $type ) {
		$choice = ! empty( $item['show_icon'] ) ? $item['show_icon'] : 'default';

		if ( 'none' === $choice ) {
			return '';
		}

		if ( 'custom' === $choice ) {
			$icon = ! empty( $item['selected_icon']['value'] ) ? $item['selected_icon'] : null;
		} else {
			$icon = isset( self::DEFAULT_ICONS[ $type ] ) ? self::DEFAULT_ICONS[ $type ] : null;
		}

		if ( ! $icon ) {
			return '';
		}

		ob_start();
		Icons_Manager::render_icon( $icon, [ 'aria-hidden' => 'true' ] );
		$html = ob_get_clean();

		return '' !== trim( $html ) ? '<span class="pp-post-info-icon" aria-hidden="true">' . $html . '</span>' : '';
	}
}
