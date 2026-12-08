<?php
namespace PowerpackElementsLite\Modules\QueryControl\Types;

use PowerpackElementsLite\Modules\QueryControl\Types\Type_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
 * \Modules\QueryControl\Types\Terms_Slug
 *
 * Like Terms, but stores term slugs instead of IDs, and searches only the
 * taxonomy the control names in 'object_type'. Woo - Products uses it, since
 * PowerPack Pro saves that widget's category and tag filters as slugs.
 */
class Terms_Slug extends Type_Base {

	/**
	 * Get Name
	 *
	 * Get the name of the module
	 *
	 * @return string
	 */
	public function get_name() {
		return 'terms-slug';
	}

	/**
	 * The taxonomy to search: the control's object_type when it names a
	 * registered taxonomy, otherwise every taxonomy.
	 *
	 * @param array $data Request data.
	 * @return string|array
	 */
	private function get_taxonomy( array $data ) {
		$taxonomy = isset( $data['object_type'] ) && is_string( $data['object_type'] ) ? sanitize_key( $data['object_type'] ) : '';

		return ( $taxonomy && taxonomy_exists( $taxonomy ) ) ? $taxonomy : get_taxonomies();
	}

	/**
	 * Gets autocomplete values
	 *
	 * @param array $data Request data.
	 * @return array
	 */
	public function get_autocomplete_values( array $data ) {
		$results = [];

		$terms = get_terms(
			[
				'taxonomy'   => $this->get_taxonomy( $data ),
				'search'     => $data['q'],
				'hide_empty' => false,
			]
		);

		if ( is_wp_error( $terms ) ) {
			return $results;
		}

		foreach ( $terms as $term ) {
			$taxonomy = get_taxonomy( $term->taxonomy );

			$results[] = [
				'id'   => $term->slug,
				'text' => $taxonomy->labels->singular_name . ': ' . $term->name,
			];
		}

		return $results;
	}

	/**
	 * Gets control values titles
	 *
	 * @param array $request Request data.
	 * @return array
	 */
	public function get_value_titles( array $request ) {
		$results = [];
		$slugs   = array_filter( array_map( 'sanitize_title', (array) $request['id'] ) );

		if ( empty( $slugs ) ) {
			return $results;
		}

		$terms = get_terms(
			[
				'taxonomy'   => $this->get_taxonomy( $request ),
				'slug'       => $slugs,
				'hide_empty' => false,
			]
		);

		if ( is_wp_error( $terms ) ) {
			return $results;
		}

		foreach ( $terms as $term ) {
			$results[ $term->slug ] = $term->name;
		}

		return $results;
	}
}
