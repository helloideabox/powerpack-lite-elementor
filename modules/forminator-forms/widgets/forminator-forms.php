<?php
namespace PowerpackElementsLite\Modules\ForminatorForms\Widgets;

use PowerpackElementsLite\Base\Powerpack_Widget;
use PowerpackElementsLite\Classes\PP_Config;
use PowerpackElementsLite\Classes\PP_Helper;

// Elementor Classes.
use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Forminator Forms Widget
 */
class Forminator_Forms extends Powerpack_Widget {

	/**
	 * Prefix for selectors that compete with Forminator's own per-form styles.
	 *
	 * Forminator prints each form's fonts under '.forminator-ui#forminator-module-{id}',
	 * which no class-only selector can beat. ':not()' with an ID that never exists adds
	 * ID-level specificity without narrowing the match. '!important' would not do here:
	 * Elementor drops it from the declaration when a global typography preset is chosen.
	 *
	 * @since 3.3.0
	 */
	const FORM_SELECTOR = '{{WRAPPER}} .pp-forminator-forms .forminator-ui:not(#pp-forminator-form)';

	public function get_name() {
		return parent::get_widget_name( 'Forminator_Forms' );
	}

	public function get_title() {
		return parent::get_widget_title( 'Forminator_Forms' );
	}

	public function get_icon() {
		return parent::get_widget_icon( 'Forminator_Forms' );
	}

	/**
	 * Get widget keywords.
	 *
	 * Retrieve the list of keywords the Forminator Forms widget belongs to.
	 *
	 * @access public
	 *
	 * @return array Widget keywords.
	 */
	public function get_keywords() {
		return parent::get_widget_keywords( 'Forminator_Forms' );
	}

	protected function is_dynamic_content(): bool {
		return false;
	}

	/**
	 * Get style dependencies.
	 *
	 * Retrieve the list of style dependencies the widget requires.
	 *
	 * @since 3.1.4
	 * @access public
	 *
	 * @return array Widget style dependencies.
	 */
	public function get_style_depends(): array {
		return [ 'widget-pp-forminator-forms' ];
	}

	/**
	 * Get script dependencies.
	 *
	 * @access public
	 *
	 * @return array Widget script dependencies.
	 */
	public function get_script_depends(): array {
		return [ 'pp-forminator-forms' ];
	}

	public function has_widget_inner_wrapper(): bool {
		return ! PP_Helper::is_feature_active( 'e_optimized_markup' );
	}

	/**
	 * Register Forminator Forms widget controls.
	 *
	 * Adds different input fields to allow the user to change and customize the widget settings.
	 *
	 * @since 3.1.4
	 * @access protected
	 */
	protected function register_controls() {
		/* Content Tab */
		$this->register_content_forms_controls();
		$this->register_content_errors_controls();

		/* Style Tab */
		$this->register_style_form_container_controls();
		$this->register_style_title_controls();
		$this->register_style_label_controls();
		$this->register_style_input_controls();
		$this->register_style_field_description_controls();
		$this->register_style_placeholder_controls();
		$this->register_style_checkbox_controls();
		$this->register_style_select_controls();
		$this->register_style_section_divider_controls();
		$this->register_style_pagination_controls();
		$this->register_style_submit_button_controls();
		$this->register_style_errors_controls();
		$this->register_style_confirmation_controls();
	}

	/*-----------------------------------------------------------------------------------*/
	/*	Content Tab
	/*-----------------------------------------------------------------------------------*/

	protected function register_content_forms_controls() {
		$this->start_controls_section(
			'section_forminator_forms',
			[
				'label' => esc_html__( 'Forminator Forms', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'contact_form_list',
			[
				'label'       => esc_html__( 'Contact Form', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'label_block' => true,
				'options'     => PP_Helper::get_contact_forms( 'Forminator_Forms' ),
				'default'     => '0',
			]
		);

		$this->add_control(
			'custom_title_description',
			[
				'label'        => esc_html__( 'Custom Title & Description', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
			]
		);

		$this->add_control(
			'form_title_custom',
			[
				'label'       => esc_html__( 'Title', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'default'     => '',
				'condition'   => [
					'custom_title_description' => 'yes',
				],
			]
		);

		$this->add_control(
			'title_tag',
			[
				'label'       => esc_html__( 'Title HTML Tag', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => [
					'h1' => 'H1',
					'h2' => 'H2',
					'h3' => 'H3',
					'h4' => 'H4',
					'h5' => 'H5',
					'h6' => 'H6',
				],
				'default'     => 'h3',
				'description' => esc_html__( 'Choose the heading level that fits this form\'s position in the page outline, so screen reader users navigating by heading get an accurate structure.', 'powerpack-lite-for-elementor' ),
				'condition'   => [
					'custom_title_description' => 'yes',
				],
			]
		);

		$this->add_control(
			'form_description_custom',
			[
				'label'     => esc_html__( 'Description', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::TEXTAREA,
				'default'   => '',
				'condition' => [
					'custom_title_description' => 'yes',
				],
			]
		);

		$this->add_control(
			'labels_switch',
			[
				'label'        => esc_html__( 'Labels', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'label_on'     => esc_html__( 'Show', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'Hide', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'prefix_class' => 'pp-forminator-forms-labels-',
			]
		);

		$this->add_control(
			'placeholder_switch',
			[
				'label'        => esc_html__( 'Placeholder', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'label_on'     => esc_html__( 'Show', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'Hide', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Content Tab: Errors
	 * -------------------------------------------------
	 */
	protected function register_content_errors_controls() {
		$this->start_controls_section(
			'section_errors',
			[
				'label' => esc_html__( 'Errors', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'error_messages',
			[
				'label'                => esc_html__( 'Error Messages', 'powerpack-lite-for-elementor' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => 'show',
				'options'              => [
					'show' => esc_html__( 'Show', 'powerpack-lite-for-elementor' ),
					'hide' => esc_html__( 'Hide', 'powerpack-lite-for-elementor' ),
				],
				'selectors_dictionary' => [
					'show' => 'block',
					'hide' => 'none',
				],
				'selectors'            => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-error-message' => 'display: {{VALUE}} !important;',
				],
			]
		);

		$this->end_controls_section();
	}

	/*-----------------------------------------------------------------------------------*/
	/*	STYLE TAB
	/*-----------------------------------------------------------------------------------*/

	/**
	 * Style Tab: Form Container
	 * -------------------------------------------------
	 */
	protected function register_style_form_container_controls() {
		$this->start_controls_section(
			'section_form_container_style',
			[
				'label' => esc_html__( 'Form Container', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'form_max_width',
			[
				'label'      => esc_html__( 'Max Width', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
				'range'      => [
					'px' => [
						'min'  => 100,
						'max'  => 1400,
						'step' => 1,
					],
					'%'  => [
						'min'  => 10,
						'max'  => 100,
						'step' => 1,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-custom-form' => 'max-width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'form_alignment',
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
				'selectors_dictionary' => [
					'left'   => '0 auto 0 0',
					'center' => '0 auto',
					'right'  => '0 0 0 auto',
				],
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-custom-form' => 'margin: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'form_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-custom-form' => 'background-color: {{VALUE}} !important;',
				],
			]
		);

		// Forminator styles the form container by ID (#forminator-module-{id}),
		// so the container's background, border, radius and padding need !important to win.
		// Background and border colour are only output there for forms using Forminator's
		// default or custom colours, not "inherit from theme", but must still win in that case.
		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'           => 'form_border',
				'label'          => esc_html__( 'Border', 'powerpack-lite-for-elementor' ),
				'selector'       => '{{WRAPPER}} .pp-forminator-forms .forminator-custom-form',
				'fields_options' => [
					'border' => [
						'selectors' => [
							'{{SELECTOR}}' => 'border-style: {{VALUE}} !important;',
						],
					],
					'width'  => [
						'selectors' => [
							'{{SELECTOR}}' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
						],
					],
					'color'  => [
						'selectors' => [
							'{{SELECTOR}}' => 'border-color: {{VALUE}} !important;',
						],
					],
				],
			]
		);

		$this->add_control(
			'form_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-custom-form' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'form_box_shadow',
				'selector' => '{{WRAPPER}} .pp-forminator-forms .forminator-custom-form',
			]
		);

		$this->add_responsive_control(
			'form_padding',
			[
				'label'      => esc_html__( 'Padding', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-custom-form' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style Tab: Form Title & Description
	 * -------------------------------------------------
	 */
	protected function register_style_title_controls() {
		$this->start_controls_section(
			'section_form_title_style',
			[
				'label'     => esc_html__( 'Title & Description', 'powerpack-lite-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					'custom_title_description' => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'heading_alignment',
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
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms-heading' => 'text-align: {{VALUE}};',
				],
				'condition' => [
					'custom_title_description' => 'yes',
				],
			]
		);

		$this->add_control(
			'title_heading',
			[
				'label'     => esc_html__( 'Title', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => [
					'custom_title_description' => 'yes',
				],
			]
		);

		$this->add_control(
			'form_title_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-contact-form .pp-forminator-forms-title' => 'color: {{VALUE}};',
				],
				'condition' => [
					'custom_title_description' => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'      => 'form_title_typography',
				'label'     => esc_html__( 'Typography', 'powerpack-lite-for-elementor' ),
				'selector'  => '{{WRAPPER}} .pp-contact-form .pp-forminator-forms-title',
				'condition' => [
					'custom_title_description' => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'form_title_margin',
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
					'{{WRAPPER}} .pp-contact-form .pp-forminator-forms-title' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition'          => [
					'custom_title_description' => 'yes',
				],
			]
		);

		$this->add_control(
			'description_heading',
			[
				'label'     => esc_html__( 'Description', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => [
					'custom_title_description' => 'yes',
				],
			]
		);

		$this->add_control(
			'form_description_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-contact-form .pp-forminator-forms-description' => 'color: {{VALUE}};',
				],
				'condition' => [
					'custom_title_description' => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'      => 'form_description_typography',
				'label'     => esc_html__( 'Typography', 'powerpack-lite-for-elementor' ),
				'global'    => [
					'default' => Global_Typography::TYPOGRAPHY_ACCENT,
				],
				'selector'  => '{{WRAPPER}} .pp-contact-form .pp-forminator-forms-description',
				'condition' => [
					'custom_title_description' => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'form_description_margin',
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
					'{{WRAPPER}} .pp-contact-form .pp-forminator-forms-description' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition'          => [
					'custom_title_description' => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style Tab: Labels
	 * -------------------------------------------------
	 */
	protected function register_style_label_controls() {
		$this->start_controls_section(
			'section_label_style',
			[
				'label' => esc_html__( 'Labels', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'text_color_label',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-label, {{WRAPPER}} .pp-forminator-forms .forminator-label span' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'typography_label',
				'label'    => esc_html__( 'Typography', 'powerpack-lite-for-elementor' ),
				'global'   => [
					'default' => Global_Typography::TYPOGRAPHY_ACCENT,
				],
				'selector' => self::FORM_SELECTOR . ' .forminator-label',
			]
		);

		$this->add_responsive_control(
			'label_spacing',
			[
				'label'      => esc_html__( 'Margin Bottom', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 50,
						'step' => 1,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-label' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'required_indicator_heading',
			[
				'label'     => esc_html__( 'Required Asterisk', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'required_color',
			[
				'label'     => esc_html__( 'Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-required' => 'color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_control(
			'sub_label_heading',
			[
				'label'     => esc_html__( 'Sub-label / Info', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'sub_label_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-label--info' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'sub_label_typography',
				'label'    => esc_html__( 'Typography', 'powerpack-lite-for-elementor' ),
				'selector' => self::FORM_SELECTOR . ' .forminator-label--info',
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style Tab: Input & Textarea
	 * -------------------------------------------------
	 */
	protected function register_style_input_controls() {
		$this->start_controls_section(
			'section_fields_style',
			[
				'label' => esc_html__( 'Input & Textarea', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'input_alignment',
			[
				'label'     => esc_html__( 'Text Alignment', 'powerpack-lite-for-elementor' ),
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
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-input, {{WRAPPER}} .pp-forminator-forms .forminator-textarea' => 'text-align: {{VALUE}};',
				],
			]
		);

		$this->start_controls_tabs( 'tabs_fields_style' );

		$this->start_controls_tab(
			'tab_fields_normal',
			[
				'label' => esc_html__( 'Normal', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'field_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-input, {{WRAPPER}} .pp-forminator-forms .forminator-textarea' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'field_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-input, {{WRAPPER}} .pp-forminator-forms .forminator-textarea' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'field_typography',
				'label'    => esc_html__( 'Typography', 'powerpack-lite-for-elementor' ),
				'global'   => [
					'default' => Global_Typography::TYPOGRAPHY_ACCENT,
				],
				'selector' => self::FORM_SELECTOR . ' .forminator-input, ' . self::FORM_SELECTOR . ' .forminator-textarea',
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'        => 'field_border',
				'label'       => esc_html__( 'Border', 'powerpack-lite-for-elementor' ),
				'placeholder' => '1px',
				'default'     => '1px',
				'selector'    => '{{WRAPPER}} .pp-forminator-forms .forminator-input, {{WRAPPER}} .pp-forminator-forms .forminator-textarea',
			]
		);

		$this->add_control(
			'field_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-input, {{WRAPPER}} .pp-forminator-forms .forminator-textarea' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'field_box_shadow',
				'selector' => '{{WRAPPER}} .pp-forminator-forms .forminator-input, {{WRAPPER}} .pp-forminator-forms .forminator-textarea',
			]
		);

		$this->add_responsive_control(
			'text_indent',
			[
				'label'      => esc_html__( 'Text Indent', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 60,
						'step' => 1,
					],
					'%'  => [
						'min'  => 0,
						'max'  => 30,
						'step' => 1,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-input, {{WRAPPER}} .pp-forminator-forms .forminator-textarea' => 'text-indent: {{SIZE}}{{UNIT}};',
				],
				'separator'  => 'before',
			]
		);

		$this->add_responsive_control(
			'input_width',
			[
				'label'      => esc_html__( 'Input Width', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 1200,
						'step' => 1,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-input' => 'width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'input_height',
			[
				'label'      => esc_html__( 'Input Height', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 100,
						'step' => 1,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-input' => 'height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'textarea_width',
			[
				'label'      => esc_html__( 'Textarea Width', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 1200,
						'step' => 1,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-textarea' => 'width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'textarea_height',
			[
				'label'      => esc_html__( 'Textarea Height', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 500,
						'step' => 1,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-textarea' => 'min-height: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'field_padding',
			[
				'label'      => esc_html__( 'Padding', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-input, {{WRAPPER}} .pp-forminator-forms .forminator-textarea' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'separator'  => 'before',
			]
		);

		$this->add_responsive_control(
			'field_spacing',
			[
				'label'      => esc_html__( 'Spacing', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 100,
						'step' => 1,
					],
				],
				// Forminator sets row spacing with up to six-class selectors per grid/size, so !important is needed.
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-row:not(:last-child), {{WRAPPER}} .pp-forminator-forms .forminator-row-inside:not(:last-child)' => 'margin-bottom: {{SIZE}}{{UNIT}} !important;',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_fields_focus',
			[
				'label' => esc_html__( 'Focus', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'focus_field_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-input:focus, {{WRAPPER}} .pp-forminator-forms .forminator-textarea:focus' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'focus_field_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-input:focus, {{WRAPPER}} .pp-forminator-forms .forminator-textarea:focus' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'focus_field_border',
				'label'    => esc_html__( 'Border', 'powerpack-lite-for-elementor' ),
				'selector' => '{{WRAPPER}} .pp-forminator-forms .forminator-input:focus, {{WRAPPER}} .pp-forminator-forms .forminator-textarea:focus',
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'focus_field_box_shadow',
				'selector' => '{{WRAPPER}} .pp-forminator-forms .forminator-input:focus, {{WRAPPER}} .pp-forminator-forms .forminator-textarea:focus',
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * Style Tab: Field Description
	 * -------------------------------------------------
	 */
	protected function register_style_field_description_controls() {
		$this->start_controls_section(
			'section_field_description_style',
			[
				'label' => esc_html__( 'Field Description', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'field_description_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-description' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'field_description_typography',
				'label'    => esc_html__( 'Typography', 'powerpack-lite-for-elementor' ),
				'selector' => self::FORM_SELECTOR . ' .forminator-description, ' . self::FORM_SELECTOR . ' .forminator-description p',
			]
		);

		$this->add_responsive_control(
			'field_description_spacing',
			[
				'label'      => esc_html__( 'Spacing', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 100,
						'step' => 1,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-description' => 'margin-top: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style Tab: Placeholder
	 * -------------------------------------------------
	 */
	protected function register_style_placeholder_controls() {
		$this->start_controls_section(
			'section_placeholder_style',
			[
				'label'     => esc_html__( 'Placeholder', 'powerpack-lite-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					'placeholder_switch' => 'yes',
				],
			]
		);

		$this->add_control(
			'text_color_placeholder',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms input::-webkit-input-placeholder, {{WRAPPER}} .pp-forminator-forms textarea::-webkit-input-placeholder' => 'color: {{VALUE}}; opacity: 1;',
					'{{WRAPPER}} .pp-forminator-forms input::-moz-placeholder, {{WRAPPER}} .pp-forminator-forms textarea::-moz-placeholder' => 'color: {{VALUE}}; opacity: 1;',
					'{{WRAPPER}} .pp-forminator-forms input:-ms-input-placeholder, {{WRAPPER}} .pp-forminator-forms textarea:-ms-input-placeholder' => 'color: {{VALUE}}; opacity: 1;',
				],
				'condition' => [
					'placeholder_switch' => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style Tab: Radio & Checkbox
	 * -------------------------------------------------
	 */
	protected function register_style_checkbox_controls() {
		$this->start_controls_section(
			'section_radio_checkbox_style',
			[
				'label' => esc_html__( 'Radio & Checkbox', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'custom_radio_checkbox',
			[
				'label'        => esc_html__( 'Custom Styles', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
			]
		);

		$this->add_responsive_control(
			'radio_checkbox_size',
			[
				'label'      => esc_html__( 'Size', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'default'    => [
					'size' => '18',
					'unit' => 'px',
				],
				'range'      => [
					'px' => [
						'min'  => 10,
						'max'  => 60,
						'step' => 1,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-checkbox .forminator-checkbox-box, {{WRAPPER}} .pp-forminator-forms .forminator-radio .forminator-radio-bullet' => 'width: {{SIZE}}{{UNIT}} !important; height: {{SIZE}}{{UNIT}} !important; min-width: {{SIZE}}{{UNIT}} !important;',
				],
				'condition'  => [
					'custom_radio_checkbox' => 'yes',
				],
			]
		);

		$this->add_control(
			'checkbox_border_radius',
			[
				'label'      => esc_html__( 'Checkbox Border Radius', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 30,
						'step' => 1,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-checkbox .forminator-checkbox-box' => 'border-radius: {{SIZE}}{{UNIT}} !important;',
				],
				'condition'  => [
					'custom_radio_checkbox' => 'yes',
				],
			]
		);

		$this->start_controls_tabs( 'tabs_radio_checkbox_style' );

		$this->start_controls_tab(
			'radio_checkbox_normal',
			[
				'label'     => esc_html__( 'Normal', 'powerpack-lite-for-elementor' ),
				'condition' => [
					'custom_radio_checkbox' => 'yes',
				],
			]
		);

		$this->add_control(
			'radio_checkbox_color',
			[
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-checkbox .forminator-checkbox-box, {{WRAPPER}} .pp-forminator-forms .forminator-radio .forminator-radio-bullet' => 'background-color: {{VALUE}} !important;',
				],
				'condition' => [
					'custom_radio_checkbox' => 'yes',
				],
			]
		);

		$this->add_control(
			'radio_checkbox_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-checkbox .forminator-checkbox-box, {{WRAPPER}} .pp-forminator-forms .forminator-radio .forminator-radio-bullet' => 'border-color: {{VALUE}} !important;',
				],
				'condition' => [
					'custom_radio_checkbox' => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'radio_checkbox_border_width',
			[
				'label'      => esc_html__( 'Border Width', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 10,
						'step' => 1,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-checkbox .forminator-checkbox-box, {{WRAPPER}} .pp-forminator-forms .forminator-radio .forminator-radio-bullet' => 'border-width: {{SIZE}}{{UNIT}} !important; border-style: solid;',
				],
				'condition'  => [
					'custom_radio_checkbox' => 'yes',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'radio_checkbox_checked',
			[
				'label'     => esc_html__( 'Checked', 'powerpack-lite-for-elementor' ),
				'condition' => [
					'custom_radio_checkbox' => 'yes',
				],
			]
		);

		$this->add_control(
			'radio_checkbox_bg_color_checked',
			[
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-checkbox input:checked + .forminator-checkbox-box, {{WRAPPER}} .pp-forminator-forms .forminator-radio input:checked + .forminator-radio-bullet' => 'background-color: {{VALUE}} !important;',
				],
				'condition' => [
					'custom_radio_checkbox' => 'yes',
				],
			]
		);

		$this->add_control(
			'radio_checkbox_border_color_checked',
			[
				'label'     => esc_html__( 'Border Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-checkbox input:checked + .forminator-checkbox-box, {{WRAPPER}} .pp-forminator-forms .forminator-radio input:checked + .forminator-radio-bullet' => 'border-color: {{VALUE}} !important;',
				],
				'condition' => [
					'custom_radio_checkbox' => 'yes',
				],
			]
		);

		$this->add_control(
			'radio_checkbox_check_color',
			[
				'label'     => esc_html__( 'Checkmark / Dot Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-checkbox input:checked + .forminator-checkbox-box:before' => 'color: {{VALUE}} !important;',
					'{{WRAPPER}} .pp-forminator-forms .forminator-radio input:checked + .forminator-radio-bullet:before' => 'background-color: {{VALUE}} !important;',
				],
				'condition' => [
					'custom_radio_checkbox' => 'yes',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control(
			'radio_checkbox_label_heading',
			[
				'label'     => esc_html__( 'Label', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'radio_checkbox_color_label',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-checkbox-label, {{WRAPPER}} .pp-forminator-forms .forminator-radio-label, {{WRAPPER}} .pp-forminator-forms .forminator-checkbox__label, {{WRAPPER}} .pp-forminator-forms .forminator-radio__label' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'radio_checkbox_typography_label',
				'label'    => esc_html__( 'Typography', 'powerpack-lite-for-elementor' ),
				'global'   => [
					'default' => Global_Typography::TYPOGRAPHY_ACCENT,
				],
				'selector' => self::FORM_SELECTOR . ' .forminator-checkbox-label, ' . self::FORM_SELECTOR . ' .forminator-radio-label, ' . self::FORM_SELECTOR . ' .forminator-checkbox__label, ' . self::FORM_SELECTOR . ' .forminator-checkbox__label p, ' . self::FORM_SELECTOR . ' .forminator-radio__label',
			]
		);

		$this->add_responsive_control(
			'radio_checkbox_item_spacing',
			[
				'label'      => esc_html__( 'Option Spacing', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 50,
						'step' => 1,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-checkbox, {{WRAPPER}} .pp-forminator-forms .forminator-radio' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'radio_checkbox_label_spacing',
			[
				'label'      => esc_html__( 'Label Spacing', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 40,
						'step' => 1,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-checkbox .forminator-checkbox-label, {{WRAPPER}} .pp-forminator-forms .forminator-radio .forminator-radio-label' => 'padding-inline-start: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style Tab: Select / Dropdown
	 * -------------------------------------------------
	 */
	protected function register_style_select_controls() {
		$this->start_controls_section(
			'section_select_style',
			[
				'label' => esc_html__( 'Select / Dropdown', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'select_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms select.forminator-select, {{WRAPPER}} .pp-forminator-forms .forminator-select2 + .select2-container .select2-selection' => 'background-color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_control(
			'select_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms select.forminator-select, {{WRAPPER}} .pp-forminator-forms .forminator-select2 + .select2-container .select2-selection .select2-selection__rendered' => 'color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'select_typography',
				'label'    => esc_html__( 'Typography', 'powerpack-lite-for-elementor' ),
				'selector' => self::FORM_SELECTOR . ' select.forminator-select, ' . self::FORM_SELECTOR . ' select.forminator-select2 + .select2-container .select2-selection, ' . self::FORM_SELECTOR . ' select.forminator-select2 + .select2-container .select2-selection .select2-selection__rendered',
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'select_border',
				'label'    => esc_html__( 'Border', 'powerpack-lite-for-elementor' ),
				'selector' => '{{WRAPPER}} .pp-forminator-forms select.forminator-select, {{WRAPPER}} .pp-forminator-forms .forminator-select2 + .select2-container .select2-selection',
			]
		);

		$this->add_control(
			'select_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms select.forminator-select, {{WRAPPER}} .pp-forminator-forms .forminator-select2 + .select2-container .select2-selection' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
				],
			]
		);

		$this->add_responsive_control(
			'select_padding',
			[
				'label'      => esc_html__( 'Padding', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms select.forminator-select, {{WRAPPER}} .pp-forminator-forms .forminator-select2 + .select2-container .select2-selection' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style Tab: Section Divider
	 * -------------------------------------------------
	 */
	protected function register_style_section_divider_controls() {
		$this->start_controls_section(
			'section_section_divider_style',
			[
				'label' => esc_html__( 'Section Divider', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'section_title_heading',
			[
				'label' => esc_html__( 'Title', 'powerpack-lite-for-elementor' ),
				'type'  => Controls_Manager::HEADING,
			]
		);

		$this->add_control(
			'section_title_color',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-row .forminator-title' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'section_title_typography',
				'label'    => esc_html__( 'Typography', 'powerpack-lite-for-elementor' ),
				'selector' => self::FORM_SELECTOR . ' .forminator-row .forminator-title',
			]
		);

		$this->add_responsive_control(
			'section_title_margin',
			[
				'label'      => esc_html__( 'Margin', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-row .forminator-title' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'section_subtitle_heading',
			[
				'label'     => esc_html__( 'Subtitle', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'section_subtitle_color',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-row .forminator-subtitle' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'section_subtitle_typography',
				'label'    => esc_html__( 'Typography', 'powerpack-lite-for-elementor' ),
				'selector' => self::FORM_SELECTOR . ' .forminator-row .forminator-subtitle',
			]
		);

		$this->add_responsive_control(
			'section_subtitle_margin',
			[
				'label'      => esc_html__( 'Margin', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-row .forminator-subtitle' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'section_divider_line_heading',
			[
				'label'     => esc_html__( 'Divider Line', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'section_divider_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms hr.forminator-border' => 'border-color: {{VALUE}} !important; border-top-color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_control(
			'section_divider_border_style',
			[
				'label'     => esc_html__( 'Border Style', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'solid',
				'options'   => [
					'solid'  => esc_html__( 'Solid', 'powerpack-lite-for-elementor' ),
					'double' => esc_html__( 'Double', 'powerpack-lite-for-elementor' ),
					'dotted' => esc_html__( 'Dotted', 'powerpack-lite-for-elementor' ),
					'dashed' => esc_html__( 'Dashed', 'powerpack-lite-for-elementor' ),
					'none'   => esc_html__( 'None', 'powerpack-lite-for-elementor' ),
				],
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms hr.forminator-border' => 'border-style: {{VALUE}} !important; border-top-style: {{VALUE}} !important;',
				],
			]
		);

		$this->add_responsive_control(
			'section_divider_border_width',
			[
				'label'      => esc_html__( 'Border Width', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min'  => 1,
						'max'  => 10,
						'step' => 1,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms hr.forminator-border' => 'border-width: {{SIZE}}{{UNIT}} !important; border-top-width: {{SIZE}}{{UNIT}} !important;',
				],
			]
		);

		$this->add_responsive_control(
			'section_divider_spacing',
			[
				'label'      => esc_html__( 'Margin', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms hr.forminator-border' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style Tab: Multi-Step / Pagination
	 * -------------------------------------------------
	 */
	protected function register_style_pagination_controls() {
		$this->start_controls_section(
			'section_pagination_style',
			[
				'label' => esc_html__( 'Multi-Step / Pagination', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'progress_bar_heading',
			[
				'label' => esc_html__( 'Progress Bar', 'powerpack-lite-for-elementor' ),
				'type'  => Controls_Manager::HEADING,
			]
		);

		$this->add_control(
			'progress_bar_bg_color',
			[
				'label'     => esc_html__( 'Track Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-pagination-progress' => 'background-color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_control(
			'progress_bar_fill_color',
			[
				'label'     => esc_html__( 'Fill Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-pagination-progress--bar' => 'background-color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_responsive_control(
			'progress_bar_height',
			[
				'label'      => esc_html__( 'Height', 'powerpack-lite-for-elementor' ),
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
					'{{WRAPPER}} .pp-forminator-forms .forminator-pagination-progress' => 'height: {{SIZE}}{{UNIT}} !important;',
				],
			]
		);

		$this->add_control(
			'progress_bar_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-pagination-progress, {{WRAPPER}} .pp-forminator-forms .forminator-pagination-progress--bar' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
				],
			]
		);

		$this->add_control(
			'steps_nav_heading',
			[
				'label'     => esc_html__( 'Steps Navigation', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'step_label_typography',
				'label'    => esc_html__( 'Step Label Typography', 'powerpack-lite-for-elementor' ),
				'selector' => self::FORM_SELECTOR . ' .forminator-pagination-steps .forminator-step .forminator-step-label',
			]
		);

		$this->add_control(
			'step_label_color',
			[
				'label'     => esc_html__( 'Step Label Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-pagination-steps .forminator-step .forminator-step-label' => 'color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_control(
			'step_label_color_active',
			[
				'label'     => esc_html__( 'Active Step Label Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-pagination-steps .forminator-step.forminator-current .forminator-step-label' => 'color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_control(
			'step_dot_bg_color',
			[
				'label'     => esc_html__( 'Step Dot Background', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-pagination-steps .forminator-step .forminator-step-dot' => 'background-color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_control(
			'step_dot_bg_color_active',
			[
				'label'     => esc_html__( 'Active Step Dot Background', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-pagination-steps .forminator-step.forminator-current .forminator-step-dot' => 'background-color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_control(
			'step_dot_text_color',
			[
				'label'     => esc_html__( 'Step Dot Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-pagination-steps .forminator-step .forminator-step-dot' => 'color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_control(
			'pagination_buttons_heading',
			[
				'label'     => esc_html__( 'Navigation Buttons (Prev / Next)', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'pagination_buttons_typography',
				'label'    => esc_html__( 'Typography', 'powerpack-lite-for-elementor' ),
				'selector' => self::FORM_SELECTOR . ' .forminator-pagination-footer .forminator-button',
			]
		);

		$this->start_controls_tabs( 'tabs_pagination_buttons_style' );

		$this->start_controls_tab(
			'tab_pagination_buttons_normal',
			[
				'label' => esc_html__( 'Normal', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'pagination_next_btn_color',
			[
				'label'     => esc_html__( 'Next Button Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-pagination-footer .forminator-button-next' => 'color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_control(
			'pagination_next_btn_bg',
			[
				'label'     => esc_html__( 'Next Button Background', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-pagination-footer .forminator-button-next' => 'background-color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_control(
			'pagination_prev_btn_color',
			[
				'label'     => esc_html__( 'Previous Button Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-pagination-footer .forminator-button-back' => 'color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_control(
			'pagination_prev_btn_bg',
			[
				'label'     => esc_html__( 'Previous Button Background', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-pagination-footer .forminator-button-back' => 'background-color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'pagination_buttons_border',
				'label'    => esc_html__( 'Border', 'powerpack-lite-for-elementor' ),
				'selector' => '{{WRAPPER}} .pp-forminator-forms .forminator-pagination-footer .forminator-button',
			]
		);

		$this->add_control(
			'pagination_buttons_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-pagination-footer .forminator-button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
				],
			]
		);

		$this->add_responsive_control(
			'pagination_buttons_padding',
			[
				'label'      => esc_html__( 'Padding', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-pagination-footer .forminator-button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_pagination_buttons_hover',
			[
				'label' => esc_html__( 'Hover', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'pagination_next_btn_color_hover',
			[
				'label'     => esc_html__( 'Next Button Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-pagination-footer .forminator-button-next:hover' => 'color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_control(
			'pagination_next_btn_bg_hover',
			[
				'label'     => esc_html__( 'Next Button Background', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-pagination-footer .forminator-button-next:hover' => 'background-color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_control(
			'pagination_prev_btn_color_hover',
			[
				'label'     => esc_html__( 'Previous Button Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-pagination-footer .forminator-button-back:hover' => 'color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_control(
			'pagination_prev_btn_bg_hover',
			[
				'label'     => esc_html__( 'Previous Button Background', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-pagination-footer .forminator-button-back:hover' => 'background-color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_control(
			'pagination_buttons_border_color_hover',
			[
				'label'     => esc_html__( 'Border Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-pagination-footer .forminator-button:hover' => 'border-color: {{VALUE}} !important;',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * Style Tab: Submit Button
	 * -------------------------------------------------
	 */
	protected function register_style_submit_button_controls() {
		$this->start_controls_section(
			'section_submit_button_style',
			[
				'label' => esc_html__( 'Submit Button', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'button_alignment',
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
						'title' => esc_html__( 'Justified', 'powerpack-lite-for-elementor' ),
						'icon'  => 'eicon-text-align-justify',
					],
				],
				'default'      => '',
				'prefix_class' => 'pp-forminator-forms-button-',
				'selectors'    => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-row-last, {{WRAPPER}} .pp-forminator-forms .forminator-button-submit' => 'text-align: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'button_width_type',
			[
				'label'        => esc_html__( 'Width', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'custom',
				'options'      => [
					'full-width' => esc_html__( 'Full Width', 'powerpack-lite-for-elementor' ),
					'custom'     => esc_html__( 'Custom', 'powerpack-lite-for-elementor' ),
				],
				'prefix_class' => 'pp-forminator-forms-btn-',
			]
		);

		$this->add_responsive_control(
			'button_width',
			[
				'label'      => esc_html__( 'Custom Width', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 1200,
						'step' => 1,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-button-submit' => 'width: {{SIZE}}{{UNIT}} !important;',
				],
				'condition'  => [
					'button_width_type' => 'custom',
				],
			]
		);

		$this->start_controls_tabs( 'tabs_button_style' );

		$this->start_controls_tab(
			'tab_button_normal',
			[
				'label' => esc_html__( 'Normal', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'button_text_color_normal',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-button-submit' => 'color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_control(
			'button_bg_color_normal',
			[
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-button-submit' => 'background-color: {{VALUE}} !important;',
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
				'selector'  => self::FORM_SELECTOR . ' .forminator-button-submit',
				'separator' => 'before',
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'        => 'button_border_normal',
				'label'       => esc_html__( 'Border', 'powerpack-lite-for-elementor' ),
				'placeholder' => '1px',
				'default'     => '1px',
				'selector'    => '{{WRAPPER}} .pp-forminator-forms .forminator-button-submit',
			]
		);

		$this->add_control(
			'button_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-button-submit' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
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
					'{{WRAPPER}} .pp-forminator-forms .forminator-button-submit' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
				],
			]
		);

		$this->add_responsive_control(
			'button_margin',
			[
				'label'      => esc_html__( 'Margin Top', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 100,
						'step' => 1,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-button-submit' => 'margin-top: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'      => 'button_box_shadow',
				'selector'  => '{{WRAPPER}} .pp-forminator-forms .forminator-button-submit',
				'separator' => 'before',
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_button_hover',
			[
				'label' => esc_html__( 'Hover', 'powerpack-lite-for-elementor' ),
			]
		);

		$this->add_control(
			'button_text_color_hover',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-button-submit:hover' => 'color: {{VALUE}} !important;',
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
					'{{WRAPPER}} .pp-forminator-forms .forminator-button-submit:hover' => 'background-color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_control(
			'button_border_color_hover',
			[
				'label'     => esc_html__( 'Border Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-button-submit:hover' => 'border-color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'button_box_shadow_hover',
				'selector' => '{{WRAPPER}} .pp-forminator-forms .forminator-button-submit:hover',
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * Style Tab: Errors
	 * -------------------------------------------------
	 */
	protected function register_style_errors_controls() {
		$this->start_controls_section(
			'section_error_style',
			[
				'label' => esc_html__( 'Error Messages', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'field_error_heading',
			[
				'label' => esc_html__( 'Field Error Message', 'powerpack-lite-for-elementor' ),
				'type'  => Controls_Manager::HEADING,
			]
		);

		$this->add_control(
			'error_message_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-error-message' => 'color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'error_message_typography',
				'label'    => esc_html__( 'Typography', 'powerpack-lite-for-elementor' ),
				'selector' => self::FORM_SELECTOR . ' .forminator-error-message',
			]
		);

		$this->add_responsive_control(
			'error_message_spacing',
			[
				'label'      => esc_html__( 'Spacing', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 50,
						'step' => 1,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-error-message' => 'margin-top: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'error_field_heading',
			[
				'label'     => esc_html__( 'Field Error State', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'error_field_input_border_color',
			[
				'label'     => esc_html__( 'Input Border Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-has_error .forminator-input, {{WRAPPER}} .pp-forminator-forms .forminator-has_error .forminator-textarea, {{WRAPPER}} .pp-forminator-forms .forminator-has_error .select2-selection, {{WRAPPER}} .pp-forminator-forms .forminator-input[aria-invalid="true"], {{WRAPPER}} .pp-forminator-forms .forminator-textarea[aria-invalid="true"]' => 'border-color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_control(
			'error_field_input_border_width',
			[
				'label'     => esc_html__( 'Input Border Width', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 1,
				'min'       => 1,
				'max'       => 10,
				'step'      => 1,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-has_error .forminator-input, {{WRAPPER}} .pp-forminator-forms .forminator-has_error .forminator-textarea, {{WRAPPER}} .pp-forminator-forms .forminator-has_error .select2-selection, {{WRAPPER}} .pp-forminator-forms .forminator-input[aria-invalid="true"], {{WRAPPER}} .pp-forminator-forms .forminator-textarea[aria-invalid="true"]' => 'border-width: {{VALUE}}px !important;',
				],
			]
		);

		$this->add_control(
			'form_error_box_heading',
			[
				'label'     => esc_html__( 'Form Error Box', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'form_error_box_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-response-message.forminator-error' => 'color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_control(
			'form_error_box_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-response-message.forminator-error' => 'background-color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'form_error_box_border',
				'label'    => esc_html__( 'Border', 'powerpack-lite-for-elementor' ),
				'selector' => '{{WRAPPER}} .pp-forminator-forms .forminator-response-message.forminator-error',
			]
		);

		$this->add_control(
			'form_error_box_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-response-message.forminator-error' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
				],
			]
		);

		$this->add_responsive_control(
			'form_error_box_padding',
			[
				'label'      => esc_html__( 'Padding', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-response-message.forminator-error' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style Tab: Confirmation Message
	 * -------------------------------------------------
	 */
	protected function register_style_confirmation_controls() {
		$this->start_controls_section(
			'section_confirmation_style',
			[
				'label' => esc_html__( 'Confirmation Message', 'powerpack-lite-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'confirmation_typography',
				'label'    => esc_html__( 'Typography', 'powerpack-lite-for-elementor' ),
				'selector' => self::FORM_SELECTOR . ' .forminator-response-message, ' . self::FORM_SELECTOR . ' .forminator-response-message p',
			]
		);

		$this->add_control(
			'confirmation_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-response-message.forminator-success, {{WRAPPER}} .pp-forminator-forms .forminator-response-message' => 'color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_control(
			'confirmation_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-response-message.forminator-success, {{WRAPPER}} .pp-forminator-forms .forminator-response-message' => 'background-color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'        => 'confirmation_border',
				'label'       => esc_html__( 'Border', 'powerpack-lite-for-elementor' ),
				'placeholder' => '1px',
				'default'     => '1px',
				'selector'    => '{{WRAPPER}} .pp-forminator-forms .forminator-response-message.forminator-success, {{WRAPPER}} .pp-forminator-forms .forminator-response-message',
			]
		);

		$this->add_control(
			'confirmation_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-response-message.forminator-success, {{WRAPPER}} .pp-forminator-forms .forminator-response-message' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'confirmation_box_shadow',
				'selector' => '{{WRAPPER}} .pp-forminator-forms .forminator-response-message.forminator-success, {{WRAPPER}} .pp-forminator-forms .forminator-response-message',
			]
		);

		$this->add_responsive_control(
			'confirmation_padding',
			[
				'label'      => esc_html__( 'Padding', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-forminator-forms .forminator-response-message.forminator-success, {{WRAPPER}} .pp-forminator-forms .forminator-response-message' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Render Forminator Forms widget output on the frontend.
	 *
	 * Written in PHP and used to generate the final HTML.
	 *
	 * @since 3.1.4
	 * @access protected
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();

		$this->add_render_attribute( 'contact-form', 'class', [
			'pp-contact-form',
			'pp-forminator-forms',
		] );

		if ( 'yes' !== $settings['placeholder_switch'] ) {
			$this->add_render_attribute( 'contact-form', 'class', 'placeholder-hide' );
		}

		if ( 'yes' === $settings['custom_title_description'] ) {
			$this->add_render_attribute( 'contact-form', 'class', 'title-description-hide' );
		}

		if ( 'yes' === $settings['custom_radio_checkbox'] ) {
			$this->add_render_attribute( 'contact-form', 'class', 'pp-custom-radio-checkbox' );
		}

		if ( class_exists( 'Forminator' ) || class_exists( 'Forminator_API' ) || defined( 'FORMINATOR_VERSION' ) ) {
			if ( ! empty( $settings['contact_form_list'] ) ) {
				$widget_id = $this->get_id();
				$has_title = ( 'yes' === $settings['custom_title_description'] && ! empty( $settings['form_title_custom'] ) );
				$has_desc  = ( 'yes' === $settings['custom_title_description'] && ! empty( $settings['form_description_custom'] ) );
				$title_id  = 'pp-forminator-form-title-' . $widget_id;
				$desc_id   = 'pp-forminator-form-desc-' . $widget_id;

				$title_tag = PP_Helper::validate_html_tag( ! empty( $settings['title_tag'] ) ? $settings['title_tag'] : 'h3' );

				$this->add_render_attribute( 'contact-form', [
					'role'       => 'region',
					'aria-label' => $has_title ? esc_attr( $settings['form_title_custom'] ) : esc_attr( $this->get_title() ),
				] );
				?>
				<div <?php $this->print_render_attribute_string( 'contact-form' ); ?>>
					<?php if ( $has_title || $has_desc ) { ?>
						<div class="pp-forminator-forms-heading">
							<?php if ( $has_title ) { ?>
								<<?php PP_Helper::print_validated_html_tag( $title_tag ); ?> id="<?php echo esc_attr( $title_id ); ?>" class="pp-contact-form-title pp-forminator-forms-title">
									<?php echo esc_html( $settings['form_title_custom'] ); ?>
								</<?php PP_Helper::print_validated_html_tag( $title_tag ); ?>>
							<?php } ?>
							<?php if ( $has_desc ) { ?>
								<div id="<?php echo esc_attr( $desc_id ); ?>" class="pp-contact-form-description pp-forminator-forms-description" role="text">
									<?php echo $this->parse_text_editor( $settings['form_description_custom'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</div>
							<?php } ?>
						</div>
					<?php } ?>
					<?php
					$form_id    = absint( $settings['contact_form_list'] );
					$is_preview = PP_Helper::is_edit_mode();
					if ( function_exists( 'forminator_form' ) ) {
						echo PP_Helper::encode_shortcode_brackets( forminator_form( $form_id, $is_preview ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					} else {
						echo PP_Helper::encode_shortcode_brackets( do_shortcode( '[forminator_form id="' . $form_id . '"]' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Form plugin markup.
					}
					?>
					<div id="pp-forminator-forms-status-<?php echo esc_attr( $widget_id ); ?>" class="elementor-screen-only" role="status" aria-live="polite" aria-atomic="true"></div>
				</div>
				<?php
			} else {
				/* translators: %1$s: Widget title. */
				$placeholder = sprintf( esc_html__( 'Click here to edit the "%1$s" settings and choose a contact form from the dropdown list.', 'powerpack-lite-for-elementor' ), esc_attr( $this->get_title() ) );

				$this->render_editor_placeholder(
					[
						'title' => esc_html__( 'No Contact Form Selected!', 'powerpack-lite-for-elementor' ),
						'body'  => $placeholder,
					]
				);
			}
		}
	}
}

