<?php
namespace PowerpackElementsLite\Classes;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

class PP_Elements_WPML {
	/**
	 * Controls added by PowerPack extensions.
	 *
	 * These live on Elementor's 'common' element, so they exist on every widget
	 * rather than on one widget type. WPML keys translatable fields by widget
	 * type, so they are appended to every registered widget instead.
	 *
	 * @since 3.0.1
	 * @var array
	 */
	private $extension_fields = [];

    public function __construct() {
		add_filter( 'wpml_elementor_widgets_to_translate', array( $this, 'translate_fields' ) );
	}

	/**
	 * Get the translatable fields added by PowerPack extensions.
	 *
	 * @since 3.0.1
	 *
	 * @return array
	 */
	private function get_extension_fields() {
		if ( empty( $this->extension_fields ) ) {
			$this->extension_fields = [
				[
					'field'       => 'pp_custom_cursor_text',
					'type'        => esc_html__( 'PowerPack Custom Cursor - Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				'pp_wrapper_link' => [
					'field'       => 'url',
					'field_id'    => 'pp_wrapper_link_url',
					'type'        => esc_html__( 'PowerPack Wrapper Link - URL', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINK',
				],
			];
		}

		return $this->extension_fields;
	}

	public function translate_fields ( $widgets ) {
		$widgets['pp-advanced-accordion']   = [
			'conditions'        => [ 'widgetType' => 'pp-advanced-accordion' ],
			'fields'            => [],
			'integration-class' => 'WPML_PP_Advanced_Accordion',
		];
		$widgets[ 'pp-business-hours' ]       = [
			'conditions'        => [ 'widgetType' => 'pp-business-hours' ],
			'fields'            => [],
			'integration-class' => [
				'WPML_PP_Business_Hours',
				'WPML_PP_Business_Hours_Custom',
			],
		];
		$widgets['pp-buttons']              = [
			'conditions'        => [ 'widgetType' => 'pp-buttons' ],
			'fields'            => [],
			'integration-class' => 'WPML_PP_Buttons',
		];
		$widgets['pp-charts']               = [
			'conditions'        => [ 'widgetType' => 'pp-charts' ],
			'fields'            => [
				[
					'field'       => 'labels',
					'type'        => esc_html__( 'Charts - Labels', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'AREA',
				],
				[
					'field'       => 'chart_title',
					'type'        => esc_html__( 'Charts - Chart Title', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'x_axis_title',
					'type'        => esc_html__( 'Charts - X-Axis Title', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'y_axis_title',
					'type'        => esc_html__( 'Charts - Y-Axis Title', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'y_axis_labels_prefix',
					'type'        => esc_html__( 'Charts - Y-Axis Labels Prefix', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'y_axis_labels_suffix',
					'type'        => esc_html__( 'Charts - Y-Axis Labels Suffix', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
			],
			'integration-class' => [
				'WPML_PP_Charts_Dataset_Colors',
				'WPML_PP_Charts_Dataset',
			],
		];
		$widgets[ 'pp-contact-form-7' ]       = [
			'conditions' => [ 'widgetType' => 'pp-contact-form-7' ],
			'fields'     => [
				[
					'field'       => 'form_title_text',
					'type'        => esc_html__( 'Contact Form 7 - Title', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'form_description_text',
					'type'        => esc_html__( 'Contact Form 7 - Description', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'AREA'
				],
			],
		];
		$widgets['pp-content-ticker']       = [
			'conditions'        => [ 'widgetType' => 'pp-content-ticker' ],
			'fields'            => [
				[
					'field'       => 'heading',
					'type'        => esc_html__( 'Content Ticker - Heading Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'datetime_separator',
					'type'        => esc_html__( 'Content Ticker - Date Time Separator', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
			],
			'integration-class' => 'WPML_PP_Content_Ticker',
		];
		$widgets['pp-countdown'] = [
			'conditions' => [ 'widgetType' => 'pp-countdown' ],
			'fields'     => [
				[
					'field'       => 'fixed_expire_message',
					'type'        => esc_html__( 'Countdown - Fixed Expiry Message', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				'fixed_redirect_link' => [
					'field'       => 'url',
					'type'        => esc_html__( 'Countdown - Fixed Redirect Link', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'label_years_plural',
					'type'        => esc_html__( 'Countdown - Years in Plural', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'label_years_singular',
					'type'        => esc_html__( 'Countdown - Years in Singular', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'label_months_plural',
					'type'        => esc_html__( 'Countdown - Months in Plural', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'label_months_singular',
					'type'        => esc_html__( 'Countdown - Months in Singular', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'label_days_plural',
					'type'        => esc_html__( 'Countdown - Days in Plural', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'label_days_singular',
					'type'        => esc_html__( 'Countdown - Days in Singular', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'label_hours_plural',
					'type'        => esc_html__( 'Countdown - Hours in Plural', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'label_hours_singular',
					'type'        => esc_html__( 'Countdown - Hours in Singular', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'label_minutes_plural',
					'type'        => esc_html__( 'Countdown - Minutes in Plural', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'label_minutes_singular',
					'type'        => esc_html__( 'Countdown - Minutes in Singular', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'label_seconds_plural',
					'type'        => esc_html__( 'Countdown - Seconds in Plural', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'label_seconds_singular',
					'type'        => esc_html__( 'Countdown - Seconds in Singular', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
			],
		];
		$widgets['pp-content-reveal']       = [
			'conditions' => [ 'widgetType' => 'pp-content-reveal' ],
			'fields'     => [
				[
					'field'       => 'content',
					'type'        => esc_html__( 'Content Reveal - Content Type = Content', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'VISUAL',
				],
				[
					'field'       => 'button_text_closed',
					'type'        => esc_html__( 'Content Reveal - Content Unreveal Label', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'button_text_open',
					'type'        => esc_html__( 'Content Reveal - Content Reveal Label', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
			],
		];
		$widgets[ 'pp-counter' ]              = [
			'conditions' => [ 'widgetType' => 'pp-counter' ],
			'fields'     => [
				[
					'field'       => 'starting_number',
					'type'        => esc_html__( 'Counter - Starting Number', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'ending_number',
					'type'        => esc_html__( 'Counter - Ending Number', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'number_prefix',
					'type'        => esc_html__( 'Counter - Number Prefix', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'number_suffix',
					'type'        => esc_html__( 'Counter - Number Suffix', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'counter_title',
					'type'        => esc_html__( 'Counter - Title', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'counter_subtitle',
					'type'        => esc_html__( 'Counter - Subtitle', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
			],
		];
		$widgets[ 'pp-divider' ]              = [
			'conditions' => [ 'widgetType' => 'pp-divider' ],
			'fields'     => [
				[
					'field'       => 'divider_text',
					'type'        => esc_html__( 'Divider - Divider Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
			],
		];
		$widgets[ 'pp-dual-heading' ]         = [
			'conditions' => [ 'widgetType' => 'pp-dual-heading' ],
			'fields'     => [
				[
					'field'       => 'first_text',
					'type'        => esc_html__( 'Dual Heading - First Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'AREA',
				],
				[
					'field'       => 'second_text',
					'type'        => esc_html__( 'Dual Heading - Second Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'AREA',
				],
				'link' => [
					'field'       => 'url',
					'type'        => esc_html__( 'Dual Heading - Link', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINK',
				],
			],
		];
		$widgets['pp-fancy-heading']        = [
			'conditions' => [ 'widgetType' => 'pp-fancy-heading' ],
			'fields'     => [
				[
					'field'       => 'heading_text',
					'type'        => esc_html__( 'Fancy Heading - Heading Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'AREA',
				],
				'link' => [
					'field'       => 'url',
					'type'        => esc_html__( 'Fancy Heading - Link', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINK',
				],
			],
		];
		$widgets['pp-flipbox']              = [
			'conditions' => [ 'widgetType' => 'pp-flipbox' ],
			'fields'     => [
				[
					'field'       => 'icon_text',
					'type'        => esc_html__( 'Flip Box - Front Icon Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'title_front',
					'type'        => esc_html__( 'Flip Box - Front Title', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'description_front',
					'type'        => esc_html__( 'Flip Box - Front Description', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'icon_text_back',
					'type'        => esc_html__( 'Flip Box - Back Icon Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'title_back',
					'type'        => esc_html__( 'Flip Box - Back Title', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'description_back',
					'type'        => esc_html__( 'Flip Box - Back Description', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				'link' => [
					'field'       => 'url',
					'type'        => esc_html__( 'Flip Box - Link', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINK',
				],
				[
					'field'       => 'flipbox_button_text',
					'type'        => esc_html__( 'Flip Box - Button Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
			],
		];
		$widgets['pp-fluent-forms']         = [
			'conditions' => [ 'widgetType' => 'pp-fluent-forms' ],
			'fields'     => [
				[
					'field'       => 'form_title_custom',
					'type'        => esc_html__( 'Fluent Forms - Title', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'form_description_custom',
					'type'        => esc_html__( 'Fluent Forms - Description', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'AREA',
				],
			],
		];
		$widgets['pp-formidable-forms']     = [
			'conditions' => [ 'widgetType' => 'pp-formidable-forms' ],
			'fields'     => [
				[
					'field'       => 'form_title_custom',
					'type'        => esc_html__( 'Formidable Forms - Title', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'form_description_custom',
					'type'        => esc_html__( 'Formidable Forms - Description', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'AREA',
				],
			],
		];
		$widgets['pp-forminator-forms']     = [
			'conditions' => [ 'widgetType' => 'pp-forminator-forms' ],
			'fields'     => [
				[
					'field'       => 'form_title_custom',
					'type'        => esc_html__( 'Forminator Forms - Title', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'form_description_custom',
					'type'        => esc_html__( 'Forminator Forms - Description', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'AREA',
				],
			],
		];
		$widgets[ 'pp-gravity-forms' ]        = [
			'conditions' => [ 'widgetType' => 'pp-gravity-forms' ],
			'fields'     => [
				[
					'field'       => 'form_title_custom',
					'type'        => esc_html__( 'Gravity Forms - Title', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'form_description_custom',
					'type'        => esc_html__( 'Gravity Forms - Description', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'AREA'
				],
			],
		];
		$widgets[ 'pp-image-hotspots' ]       = [
			'conditions' => [ 'widgetType' => 'pp-image-hotspots' ],
			'fields'     => [],
			'integration-class' => 'WPML_PP_Image_Hotspots'
		];
		$widgets[ 'pp-icon-list' ]            = [
			'conditions' => [ 'widgetType' => 'pp-icon-list' ],
			'fields'     => [],
			'integration-class' => 'WPML_PP_Icon_List'
		];
		$widgets['pp-image-accordion']      = [
			'conditions'        => [ 'widgetType' => 'pp-image-accordion' ],
			'fields'            => [],
			'integration-class' => 'WPML_PP_Image_Accordion',
		];
		$widgets[ 'pp-image-comparison' ]     = [
			'conditions' => [ 'widgetType' => 'pp-image-comparison' ],
			'fields'     => [
				[
					'field'       => 'before_label',
					'type'        => esc_html__( 'Image Comparision - Before Label', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'after_label',
					'type'        => esc_html__( 'Image Comparision - After Label', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				
			],
		];
		$widgets[ 'pp-info-box' ]             = [
			'conditions' => [ 'widgetType' => 'pp-info-box' ],
			'fields'     => [
				[
					'field'       => 'icon_text',
					'type'        => esc_html__( 'Info Box - Icon Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'heading',
					'type'        => esc_html__( 'Info Box - Title', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'sub_heading',
					'type'        => esc_html__( 'Info Box - Subtitle', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'description',
					'type'        => esc_html__( 'Info Box - Description', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'AREA'
				],
				'link' => [
					'field'       => 'url',
					'type'        => esc_html__( 'Info Box - Link', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINK'
				],
				[
					'field'       => 'button_text',
					'type'        => esc_html__( 'Info Box - Button Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				
			],
		];
		$widgets[ 'pp-info-box-carousel' ]    = [
			'conditions' => [ 'widgetType' => 'pp-info-box-carousel' ],
			'fields'     => [],
			'integration-class' => 'WPML_PP_Info_Box_Carousel'
		];
		$widgets[ 'pp-info-list' ]            = [
			'conditions' => [ 'widgetType' => 'pp-info-list' ],
			'fields'     => [],
			'integration-class' => 'WPML_PP_Info_List'
		];
		$widgets[ 'pp-info-table' ]           = [
			'conditions' => [ 'widgetType' => 'pp-info-table' ],
			'fields'     => [
				[
					'field'       => 'icon_text',
					'type'        => esc_html__( 'Info Table - Icon Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'heading',
					'type'        => esc_html__( 'Info Table - Title', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'sub_heading',
					'type'        => esc_html__( 'Info Table - Subtitle', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'description',
					'type'        => esc_html__( 'Info Table - Description', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'AREA'
				],
				[
					'field'       => 'sale_badge_text',
					'type'        => esc_html__( 'Info Table - Sale Badge Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				'link' => [
					'field'       => 'url',
					'type'        => esc_html__( 'Info Table - Link', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINK'
				],
				[
					'field'       => 'button_text',
					'type'        => esc_html__( 'Info Table - Button Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				
			],
		];
		$widgets[ 'pp-instafeed' ]            = [
			'conditions' => [ 'widgetType' => 'pp-instafeed' ],
			'fields'     => [
				[
					'field'       => 'insta_link_title',
					'type'        => esc_html__( 'Instagram Feed - Link Title', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				'insta_profile_url' => [
					'field'       => 'url',
					'type'        => esc_html__( 'Instagram Feed - Instagram Profile URL', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
			],
		];
		$widgets[ 'pa-link-effects' ]         = [
			'conditions' => [ 'widgetType' => 'pa-link-effects' ],
			'fields'     => [
				[
					'field'       => 'text',
					'type'        => esc_html__( 'Link Effects - Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'secondary_text',
					'type'        => esc_html__( 'Link Effects - Secondary Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				'link' => [
					'field'       => 'url',
					'type'        => esc_html__( 'Link Effects - Link', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINK'
				],
			],
		];
		$widgets[ 'pp-logo-carousel' ]        = [
			'conditions' => [ 'widgetType' => 'pp-logo-carousel' ],
			'fields'     => [],
			'integration-class' => 'WPML_PP_Logo_Carousel'
		];
		$widgets[ 'pp-logo-grid' ]            = [
			'conditions' => [ 'widgetType' => 'pp-logo-grid' ],
			'fields'     => [],
			'integration-class' => 'WPML_PP_Logo_Grid'
		];
		$widgets[ 'pp-ninja-forms' ]          = [
			'conditions' => [ 'widgetType' => 'pp-ninja-forms' ],
			'fields'     => [
				[
					'field'       => 'form_title_custom',
					'type'        => esc_html__( 'Ninja Forms - Title', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'form_description_custom',
					'type'        => esc_html__( 'Ninja Forms - Description', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'AREA'
				],
			],
		];
		$widgets['pp-posts']                = [
			'conditions' => [ 'widgetType' => 'pp-posts' ],
			'fields'     => [
				[
					'field'       => 'query_id',
					'type'        => esc_html__( 'Posts - Query Id', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'nothing_found_message',
					'type'        => esc_html__( 'Posts - Nothing Found Message', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'AREA',
				],
				[
					'field'       => 'classic_post_terms_separator',
					'type'        => esc_html__( 'Posts: Classic - Terms Separator', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'card_post_terms_separator',
					'type'        => esc_html__( 'Posts: Card - Terms Separator', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'checkerboard_post_terms_separator',
					'type'        => esc_html__( 'Posts: Checkerboard - Terms Separator', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'creative_post_terms_separator',
					'type'        => esc_html__( 'Posts: Creative - Terms Separator', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'event_post_terms_separator',
					'type'        => esc_html__( 'Posts: Event - Terms Separator', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'news_post_terms_separator',
					'type'        => esc_html__( 'Posts: News - Terms Separator', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'overlap_post_terms_separator',
					'type'        => esc_html__( 'Posts: Overlap - Terms Separator', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'portfolio_post_terms_separator',
					'type'        => esc_html__( 'Posts: Portfolio - Terms Separator', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'classic_post_meta_separator',
					'type'        => esc_html__( 'Posts: Classic - Post Meta Separator', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'card_post_meta_separator',
					'type'        => esc_html__( 'Posts: Card - Post Meta Separator', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'checkerboard_post_meta_separator',
					'type'        => esc_html__( 'Posts: Checkerboard - Post Meta Separator', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'creative_post_meta_separator',
					'type'        => esc_html__( 'Posts: Creative - Post Meta Separator', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'event_post_meta_separator',
					'type'        => esc_html__( 'Posts: Event - Post Meta Separator', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'news_post_meta_separator',
					'type'        => esc_html__( 'Posts: News - Post Meta Separator', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'overlap_post_meta_separator',
					'type'        => esc_html__( 'Posts: Overlap - Post Meta Separator', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'portfolio_post_meta_separator',
					'type'        => esc_html__( 'Posts: Portfolio - Post Meta Separator', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'classic_author_prefix',
					'type'        => esc_html__( 'Posts: Classic - Author Prefix', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'card_author_prefix',
					'type'        => esc_html__( 'Posts: Card - Author Prefix', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'checkerboard_author_prefix',
					'type'        => esc_html__( 'Posts: Checkerboard - Author Prefix', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'creative_author_prefix',
					'type'        => esc_html__( 'Posts: Creative - Author Prefix', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'event_author_prefix',
					'type'        => esc_html__( 'Posts: Event - Author Prefix', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'news_author_prefix',
					'type'        => esc_html__( 'Posts: News - Author Prefix', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'overlap_author_prefix',
					'type'        => esc_html__( 'Posts: Overlap - Author Prefix', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'portfolio_author_prefix',
					'type'        => esc_html__( 'Posts: Portfolio - Author Prefix', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'classic_date_prefix',
					'type'        => esc_html__( 'Posts: Classic - Date Prefix', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'card_date_prefix',
					'type'        => esc_html__( 'Posts: Card - Date Prefix', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'checkerboard_date_prefix',
					'type'        => esc_html__( 'Posts: Checkerboard - Date Prefix', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'creative_date_prefix',
					'type'        => esc_html__( 'Posts: Creative - Date Prefix', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'event_date_prefix',
					'type'        => esc_html__( 'Posts: Event - Date Prefix', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'news_date_prefix',
					'type'        => esc_html__( 'Posts: News - Date Prefix', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'overlap_date_prefix',
					'type'        => esc_html__( 'Posts: Overlap - Date Prefix', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'portfolio_date_prefix',
					'type'        => esc_html__( 'Posts: Portfolio - Date Prefix', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'classic_button_text',
					'type'        => esc_html__( 'Posts: Classic - Read More Button Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'card_button_text',
					'type'        => esc_html__( 'Posts: Card - Read More Button Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'checkerboard_button_text',
					'type'        => esc_html__( 'Posts: Checkerboard - Read More Button Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'creative_button_text',
					'type'        => esc_html__( 'Posts: Creative - Read More Button Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'event_button_text',
					'type'        => esc_html__( 'Posts: Event - Read More Button Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'news_button_text',
					'type'        => esc_html__( 'Posts: News - Read More Button Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'overlap_button_text',
					'type'        => esc_html__( 'Posts: Overlap - Read More Button Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'portfolio_button_text',
					'type'        => esc_html__( 'Posts: Portfolio - Read More Button Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'classic_pagination_prev_label',
					'type'        => esc_html__( 'Posts: Classic - Pagination Prev Label', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'card_pagination_prev_label',
					'type'        => esc_html__( 'Posts: Card - Pagination Prev Label', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'checkerboard_pagination_prev_label',
					'type'        => esc_html__( 'Posts: Checkerboard - Pagination Prev Label', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'creative_pagination_prev_label',
					'type'        => esc_html__( 'Posts: Creative - Pagination Prev Label', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'event_pagination_prev_label',
					'type'        => esc_html__( 'Posts: Event - Pagination Prev Label', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'news_pagination_prev_label',
					'type'        => esc_html__( 'Posts: News - Pagination Prev Label', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'overlap_pagination_prev_label',
					'type'        => esc_html__( 'Posts: Overlap - Pagination Prev Label', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'portfolio_pagination_prev_label',
					'type'        => esc_html__( 'Posts: Portfolio - Pagination Prev Label', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'classic_pagination_next_label',
					'type'        => esc_html__( 'Posts: Classic - Pagination Next Label', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'card_pagination_next_label',
					'type'        => esc_html__( 'Posts: Card - Pagination Next Label', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'checkerboard_pagination_next_label',
					'type'        => esc_html__( 'Posts: Checkerboard - Pagination Next Label', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'creative_pagination_next_label',
					'type'        => esc_html__( 'Posts: Creative - Pagination Next Label', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'event_pagination_next_label',
					'type'        => esc_html__( 'Posts: Event - Pagination Next Label', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'news_pagination_next_label',
					'type'        => esc_html__( 'Posts: News - Pagination Next Label', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'overlap_pagination_next_label',
					'type'        => esc_html__( 'Posts: Overlap - Pagination Next Label', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'portfolio_pagination_next_label',
					'type'        => esc_html__( 'Posts: Portfolio - Pagination Next Label', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
			],
		];
		$widgets[ 'pp-price-menu' ]           = [
			'conditions' => [ 'widgetType' => 'pp-price-menu' ],
			'fields'     => [],
			'integration-class' => 'WPML_PP_Price_Menu'
		];
		$widgets[ 'pp-pricing-table' ]        = [
			'conditions' => [ 'widgetType' => 'pp-pricing-table' ],
			'fields'     => [
				[
					'field'       => 'table_title',
					'type'        => esc_html__( 'Pricing Table - Title', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'table_subtitle',
					'type'        => esc_html__( 'Pricing Table - Subtitle', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'table_price',
					'type'        => esc_html__( 'Pricing Table - Price', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'table_original_price',
					'type'        => esc_html__( 'Pricing Table - Origibal Price', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'table_duration',
					'type'        => esc_html__( 'Pricing Table - Duration', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'ribbon_title',
					'type'        => esc_html__( 'Pricing Table - Ribbon Title', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'table_button_text',
					'type'        => esc_html__( 'Pricing Table - Button Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				'link' => [
					'field'       => 'url',
					'type'        => esc_html__( 'Pricing Table - Link', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINK'
				],
				[
					'field'       => 'table_additional_info',
					'type'        => esc_html__( 'Pricing Table - Additional Info', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'AREA',
				],
				[
					'field'       => 'currency_symbol_custom',
					'type'        => esc_html__( 'Pricing Table - Custom Currency Symbol', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
			],
			'integration-class' => 'WPML_PP_Pricing_Table',
		];
		$widgets[ 'pp-promo-box' ]            = [
			'conditions' => [ 'widgetType' => 'pp-promo-box' ],
			'fields'     => [
				[
					'field'       => 'heading',
					'type'        => esc_html__( 'Promo Box - Heading', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'sub_heading',
					'type'        => esc_html__( 'Promo Box - Sub Heading', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'content',
					'type'        => esc_html__( 'Promo Box - Description', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'AREA'
				],
				[
					'field'       => 'button_text',
					'type'        => esc_html__( 'Promo Box - Button Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				'link' => [
					'field'       => 'url',
					'type'        => esc_html__( 'Promo Box - link', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINK'
				],
			],
		];
		$widgets['pp-scroll-image']         = [
			'conditions' => [ 'widgetType' => 'pp-scroll-image' ],
			'fields'     => [
				'link' => [
					'field'       => 'url',
					'type'        => esc_html__( 'Scroll Image - URL', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINK',
				],
			],
		];
		$widgets['pp-random-image']         = [
			'conditions' => [ 'widgetType' => 'pp-random-image' ],
			'fields'     => [
				'link' => [
					'field'       => 'url',
					'type'        => esc_html__( 'Random Image - URL', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINK',
				],
			],
		];
		$widgets['pp-marquee']              = [
			'conditions'        => [ 'widgetType' => 'pp-marquee' ],
			'fields'            => [
				[
					'field'       => 'separator_text',
					'type'        => esc_html__( 'Marquee - Separator Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				'posts_link' => [
					'field'       => 'url',
					'type'        => esc_html__( 'Marquee - Posts Link', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
			],
			'integration-class' => 'WPML_PP_Marquee',
		];
		$widgets[ 'pp-team-member' ]          = [
			'conditions' => [ 'widgetType' => 'pp-team-member' ],
			'fields'     => [
				[
					'field'       => 'team_member_name',
					'type'        => esc_html__( 'Team Member - Name', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'team_member_position',
					'type'        => esc_html__( 'Team Member - Position', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'team_member_description',
					'type'        => esc_html__( 'Team Member - Description', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'VISUAL'
				],
				'link' => [
					'field'       => 'url',
					'type'        => esc_html__( 'Team Member - URL', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINK',
				],
			],
			'integration-class' => 'WPML_PP_Team_Member'
		];
		$widgets[ 'pp-team-member-carousel' ] = [
			'conditions' => [ 'widgetType' => 'pp-team-member-carousel' ],
			'fields'     => [],
			'integration-class' => 'WPML_PP_Team_Member_Carousel'
		];
		$widgets['pp-testimonials']         = [
			'conditions'        => [ 'widgetType' => 'pp-testimonials' ],
			'fields'            => [],
			'integration-class' => 'WPML_PP_Testimonials',
		];
		$widgets['pp-woo-products']         = [
			'conditions' => [ 'widgetType' => 'pp-woo-products' ],
			'fields'     => [
				[
					'field'       => 'sale_badge_custom_text',
					'type'        => esc_html__( 'Woo Products - Sale Badge Custom Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'featured_badge_custom_text',
					'type'        => esc_html__( 'Woo Products - Featured Badge Custom Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'no_products_message',
					'type'        => esc_html__( 'Woo Products - No Products Message', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'AREA',
				],
				[
					'field'       => 'add_to_cart_simple_text',
					'type'        => esc_html__( 'Woo Products - Add to Cart Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'add_to_cart_variable_text',
					'type'        => esc_html__( 'Woo Products - Select Options Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'add_to_cart_group_text',
					'type'        => esc_html__( 'Woo Products - View Products Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'add_to_cart_read_more_text',
					'type'        => esc_html__( 'Woo Products - Read More Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'out_of_stock_text',
					'type'        => esc_html__( 'Woo Products - Out of Stock Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'pagination_prev_label',
					'type'        => esc_html__( 'Woo Products - Pagination Previous Label', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'pagination_next_label',
					'type'        => esc_html__( 'Woo Products - Pagination Next Label', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
			],
		];
		$widgets['pp-twitter-buttons']      = [
			'conditions' => [ 'widgetType' => 'pp-twitter-buttons' ],
			'fields'     => [
				[
					'field'       => 'profile',
					'type'        => esc_html__( 'Twitter Button - Profile URL or Username', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'recipient_id',
					'type'        => esc_html__( 'Twitter Button - Recipient Id', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'default_text',
					'type'        => esc_html__( 'Twitter Button - Default Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'hashtag_url',
					'type'        => esc_html__( 'Twitter Button - Hashtag URL or #hashtag', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'via',
					'type'        => esc_html__( 'Twitter Button - Via (twitter handler)', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'share_text',
					'type'        => esc_html__( 'Twitter Button - Custom Share Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'share_url',
					'type'        => esc_html__( 'Twitter Button - Custom Share URL', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINK',
				],
				[
					'field'       => 'button_label',
					'type'        => esc_html__( 'Twitter Button - Button Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
			],
		];
		$widgets['pp-twitter-grid']         = [
			'conditions' => [ 'widgetType' => 'pp-twitter-grid' ],
			'fields'     => [
				[
					'field'       => 'url',
					'type'        => esc_html__( 'Twitter Grid - Collection URL', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'tweet_limit',
					'type'        => esc_html__( 'Twitter Grid - Tweet Limit', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
			],
		];
		$widgets['pp-twitter-timeline']     = [
			'conditions' => [ 'widgetType' => 'pp-twitter-timeline' ],
			'fields'     => [
				[
					'field'       => 'username',
					'type'        => esc_html__( 'Twitter Timeline - Username', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'tweet_limit',
					'type'        => esc_html__( 'Twitter Timeline - Tweet Limit', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
			],
		];
		$widgets['pp-twitter-tweet']        = [
			'conditions' => [ 'widgetType' => 'pp-twitter-tweet' ],
			'fields'     => [
				[
					'field'       => 'tweet_url',
					'type'        => esc_html__( 'Twitter Tweet - Tweet URL', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINK',
				],
			],
		];
		$widgets[ 'pp-wpforms' ]              = [
			'conditions' => [ 'widgetType' => 'pp-wpforms' ],
			'fields'     => [
				[
					'field'       => 'form_title_custom',
					'type'        => esc_html__( 'WPForms - Title', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE'
				],
				[
					'field'       => 'form_description_custom',
					'type'        => esc_html__( 'WPForms - Description', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'AREA'
				],
			],
		];
		$widgets['pp-progress-bar'] = [
			'conditions' => [ 'widgetType' => 'pp-progress-bar' ],
			'fields'     => [
				[
					'field'       => 'bar_label',
					'type'        => esc_html__( 'Progress Bar - Label (Single)', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'half_circle_prefix',
					'type'        => esc_html__( 'Progress Bar - Half Circle Prefix Label', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'half_circle_suffix',
					'type'        => esc_html__( 'Progress Bar - Half Circle Suffix Label', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
			],
			'integration-class' => 'WPML_PP_Progress_Bar',
		];
		$widgets['pp-interactive-circle'] = [
			'conditions' => [ 'widgetType' => 'pp-interactive-circle' ],
			'fields'     => [],
			'integration-class' => 'WPML_PP_Interactive_Circle',
		];
		$widgets['pp-event-calendar'] = [
			'conditions'        => [ 'widgetType' => 'pp-event-calendar' ],
			'fields'            => [
				[
					'field'       => 'allday_text',
					'type'        => esc_html__( 'Event Calendar - All Day Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'read_more_text',
					'type'        => esc_html__( 'Event Calendar - Read More Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'prev_button_text',
					'type'        => esc_html__( 'Event Calendar - Previous Button Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'next_button_text',
					'type'        => esc_html__( 'Event Calendar - Next Button Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'prev_year_button_text',
					'type'        => esc_html__( 'Event Calendar - Previous Year Button Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
				[
					'field'       => 'next_year_button_text',
					'type'        => esc_html__( 'Event Calendar - Next Year Button Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
			],
			'integration-class' => [
				'WPML_PP_Event_Calendar_Events',
				'WPML_PP_Event_Calendar_Popup_Fields',
			],
		];
		$widgets['pp-slide-menu'] = [
			'conditions' => [ 'widgetType' => 'pp-slide-menu' ],
			'fields'     => [
				[
					'field'       => 'back_text',
					'type'        => esc_html__( 'Slide Menu - Back Text', 'powerpack-lite-for-elementor' ),
					'editor_type' => 'LINE',
				],
			],
		];

		$this->init_classes();

		// PowerPack extensions attach their controls to Elementor's 'common' element,
		// so they can appear on any widget. WPML matches translatable fields by widget
		// type, so the extension fields are appended to every registered widget. Fields
		// with no value on a given widget are skipped by WPML at registration time.
		$extension_fields = $this->get_extension_fields();

		foreach ( $widgets as $widget_type => $widget ) {
			if ( ! isset( $widget['fields'] ) || ! is_array( $widget['fields'] ) ) {
				continue;
			}

			$widgets[ $widget_type ]['fields'] = array_merge( $widget['fields'], $extension_fields );
		}

		return $widgets;
	}
	
	private function init_classes() {
		require_once POWERPACK_ELEMENTS_LITE_PATH . 'classes/wpml/class-wpml-pp-advanced-accordion.php';
		require_once POWERPACK_ELEMENTS_LITE_PATH . 'classes/wpml/class-wpml-pp-business-hours.php';
		require_once POWERPACK_ELEMENTS_LITE_PATH . 'classes/wpml/class-wpml-pp-buttons.php';
		require_once POWERPACK_ELEMENTS_LITE_PATH . 'classes/wpml/class-wpml-pp-charts.php';
		require_once POWERPACK_ELEMENTS_LITE_PATH . 'classes/wpml/class-wpml-pp-content-ticker.php';
		require_once POWERPACK_ELEMENTS_LITE_PATH . 'classes/wpml/class-wpml-pp-event-calendar.php';
		require_once POWERPACK_ELEMENTS_LITE_PATH . 'classes/wpml/class-wpml-pp-image-hotspots.php';
		require_once POWERPACK_ELEMENTS_LITE_PATH . 'classes/wpml/class-wpml-pp-icon-list.php';
		require_once POWERPACK_ELEMENTS_LITE_PATH . 'classes/wpml/class-wpml-pp-image-accordion.php';
		require_once POWERPACK_ELEMENTS_LITE_PATH . 'classes/wpml/class-wpml-pp-info-box-carousel.php';
		require_once POWERPACK_ELEMENTS_LITE_PATH . 'classes/wpml/class-wpml-pp-info-list.php';
		require_once POWERPACK_ELEMENTS_LITE_PATH . 'classes/wpml/class-wpml-pp-logo-carousel.php';
		require_once POWERPACK_ELEMENTS_LITE_PATH . 'classes/wpml/class-wpml-pp-logo-grid.php';
		require_once POWERPACK_ELEMENTS_LITE_PATH . 'classes/wpml/class-wpml-pp-marquee.php';
		require_once POWERPACK_ELEMENTS_LITE_PATH . 'classes/wpml/class-wpml-pp-price-menu.php';
		require_once POWERPACK_ELEMENTS_LITE_PATH . 'classes/wpml/class-wpml-pp-pricing-table.php';
		require_once POWERPACK_ELEMENTS_LITE_PATH . 'classes/wpml/class-wpml-pp-team-member.php';
		require_once POWERPACK_ELEMENTS_LITE_PATH . 'classes/wpml/class-wpml-pp-team-member-carousel.php';
		require_once POWERPACK_ELEMENTS_LITE_PATH . 'classes/wpml/class-wpml-pp-testimonials.php';
		require_once POWERPACK_ELEMENTS_LITE_PATH . 'classes/wpml/class-wpml-pp-progress-bar.php';
		require_once POWERPACK_ELEMENTS_LITE_PATH . 'classes/wpml/class-wpml-pp-interactive-circle.php';
	}
}

$powerpack_elements_wpml = new PP_Elements_WPML();
