<?php
namespace PowerpackElementsLite\Modules\ThemeElements\Widgets;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Archive Description widget.
 *
 * The description of the archive being shown: a category's or tag's
 * description, an author's biography, or a post type's description.
 *
 * @since 3.3.0
 */
class Archive_Description extends Theme_Widget {

	/**
	 * Widget name.
	 *
	 * @since 3.3.0
	 * @return string
	 */
	public function get_name() {
		return parent::get_widget_name( 'Archive_Description' );
	}

	/**
	 * Widget title.
	 *
	 * @since 3.3.0
	 * @return string
	 */
	public function get_title() {
		return parent::get_widget_title( 'Archive_Description' );
	}

	/**
	 * Widget icon.
	 *
	 * @since 3.3.0
	 * @return string
	 */
	public function get_icon() {
		return parent::get_widget_icon( 'Archive_Description' );
	}

	/**
	 * Widget keywords.
	 *
	 * @since 3.3.0
	 * @return array
	 */
	public function get_keywords() {
		return parent::get_widget_keywords( 'Archive_Description' );
	}

	/**
	 * Register controls.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_description',
			[
				'label' => esc_html__( 'Description', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'description_note',
			[
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Shows the description of the archive being viewed: a category\'s or tag\'s description, or an author\'s biography. Archives without one show nothing.', 'powerpack-lite-for-elementor' ),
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
					'{{WRAPPER}} .pp-archive-description' => 'text-align: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_description_style',
			[
				'label' => esc_html__( 'Description', 'powerpack-lite-for-elementor' ),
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
					'{{WRAPPER}} .pp-archive-description' => 'color: {{VALUE}};',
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
				'selector' => '{{WRAPPER}} .pp-archive-description',
			]
		);

		$this->add_control(
			'link_color',
			[
				'label'     => esc_html__( 'Link Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => [
					'{{WRAPPER}} .pp-archive-description a' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'link_hover_color',
			[
				'label'     => esc_html__( 'Link Hover Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-archive-description a:hover, {{WRAPPER}} .pp-archive-description a:focus' => 'color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * The archive's description as HTML, or ''.
	 *
	 * Term descriptions come with paragraphs already; an author's biography
	 * and a post type's description are plain text, so they get them here.
	 *
	 * @since 3.3.0
	 * @return string
	 */
	private function get_description() {
		if ( ! is_archive() ) {
			return '';
		}

		$description = (string) get_the_archive_description();

		if ( '' === trim( wp_strip_all_tags( $description ) ) ) {
			return '';
		}

		if ( false === stripos( $description, '<p' ) ) {
			$description = wpautop( $description );
		}

		return wp_kses_post( $description );
	}

	/**
	 * Print the description.
	 *
	 * Nothing on the site when there is none; the editor says why instead.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	protected function render_widget() {
		$description = $this->get_description();

		if ( '' === $description ) {
			$this->render_editor_placeholder( [
				'title' => $this->get_title(),
				'body'  => is_archive()
					? esc_html__( 'This archive has no description, so nothing shows here on the site.', 'powerpack-lite-for-elementor' )
					: esc_html__( 'Shows the description of the archive being viewed. Use it in an Archive template.', 'powerpack-lite-for-elementor' ),
			] );

			return;
		}

		echo '<div class="pp-archive-description">' . $description . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Through wp_kses_post() in get_description().
	}
}
