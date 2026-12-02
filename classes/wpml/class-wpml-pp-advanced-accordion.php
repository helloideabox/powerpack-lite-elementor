<?php
/**
 * WPML translation support for the Advanced Accordion widget's tabs repeater.
 *
 * @package PowerPack Lite for Elementor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * WPML integration for the Advanced Accordion widget.
 */
class WPML_PP_Advanced_Accordion extends WPML_Elementor_Module_With_Items {

	/**
	 * Retrieve the repeater control holding the translatable items.
	 *
	 * @access public
	 *
	 * @return string Repeater control name.
	 */
	public function get_items_field() {
		return 'tabs';
	}

	/**
	 * Retrieve the repeater sub-fields exposed for translation.
	 *
	 * @access public
	 *
	 * @return array Translatable field names.
	 */
	public function get_fields() {
		return [
			'tab_title',
			'accordion_content',
		];
	}

	/**
	 * Retrieve the label shown for a field in the WPML translation editor.
	 *
	 * @access protected
	 *
	 * @param string $field Repeater sub-field name.
	 * @return string Field title, or an empty string for unknown fields.
	 */
	protected function get_title( $field ) {
		switch ( $field ) {
			case 'tab_title':
				return esc_html__( 'Advanced Accordion - Item Title', 'powerpack-lite-for-elementor' );
			case 'accordion_content':
				return esc_html__( 'Advanced Accordion - Item Content', 'powerpack-lite-for-elementor' );
			default:
				return '';
		}
	}

	/**
	 * Retrieve the WPML editor type used for a field.
	 *
	 * @access protected
	 *
	 * @param string $field Repeater sub-field name.
	 * @return string Editor type (LINE, AREA or VISUAL), or an empty string for unknown fields.
	 */
	protected function get_editor_type( $field ) {
		switch ( $field ) {
			case 'tab_title':
				return 'LINE';
			case 'accordion_content':
				return 'VISUAL';
			default:
				return '';
		}
	}
}
