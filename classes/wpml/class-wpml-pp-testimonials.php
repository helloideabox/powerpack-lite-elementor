<?php

class WPML_PP_Testimonials extends WPML_Elementor_Module_With_Items {

	/**
	 * @return string
	 */
	public function get_items_field() {
		return 'testimonials';
	}

	public function get_fields() {
		return [
			'content',
			'name',
			'position',
			'rating',
			'link' => [ 'url' ],
		];
	}

	protected function get_title( $field ) {
		switch( $field ) {
			case 'content':
				return esc_html__( 'Testimonials - Content', 'powerpack-lite-for-elementor' );
			case 'name':
				return esc_html__( 'Testimonials - User Name', 'powerpack-lite-for-elementor' );
			case 'position':
				return esc_html__( 'Testimonials - User Position', 'powerpack-lite-for-elementor' );
			case 'rating':
				return esc_html__( 'Testimonials - User Rating', 'powerpack-lite-for-elementor' );
			case 'url':
				return esc_html__( 'Testimonials - Link', 'powerpack-lite-for-elementor' );
			default:
				return '';
		}
	}

	protected function get_editor_type( $field ) {
		switch( $field ) {
			case 'content':
				return 'AREA';
			case 'name':
				return 'LINE';
			case 'position':
				return 'LINE';
			case 'rating':
				return 'LINE';
			case 'url':
				return 'LINK';
			default:
				return '';
		}
	}

}
