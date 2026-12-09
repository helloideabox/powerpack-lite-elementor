<?php
namespace PowerpackElementsLite\Classes;

use Elementor\Controls_Manager;

/**
 * Elementor document types for the content Site Builder templates: Single,
 * Archive, Search Results and 404 Page.
 *
 * Loaded from 'elementor/documents/register'. What the editor previews each
 * one with is read back by PP_Site_Builder_Content_Preview.
 *
 * @package PowerPack Lite for Elementor
 * @since 3.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PP_Site_Builder_Single_Document
 *
 * @since 3.3.0
 */
class PP_Site_Builder_Single_Document extends PP_Site_Builder_Page_Document {
	const TEMPLATE_TYPE = 'single';

	/**
	 * Pick a post type, then optionally the post of it the editor shows.
	 *
	 * One post picker per post type, since a picker searches one type.
	 *
	 * @since 3.3.0
	 * @return array[]
	 */
	protected static function preview_controls() {
		$post_types = PP_Site_Builder::get_content_post_types();
		$options    = [ '' => esc_html__( 'From display rules', 'powerpack-lite-for-elementor' ) ];

		foreach ( $post_types as $post_type ) {
			$options[ $post_type->name ] = esc_html( $post_type->labels->singular_name );
		}

		$controls = [
			[
				'name'    => 'pp_preview_post_type',
				'control' => [
					'label'       => esc_html__( 'Preview With', 'powerpack-lite-for-elementor' ),
					'type'        => Controls_Manager::SELECT,
					'default'     => '',
					'options'     => $options,
					'description' => esc_html__( 'From display rules uses the newest post of the first type this template shows on.', 'powerpack-lite-for-elementor' ),
				],
			],
		];

		foreach ( $post_types as $post_type ) {
			$controls[] = [
				'name'    => 'pp_preview_post_' . $post_type->name,
				'control' => [
					/* translators: %s: post type name, e.g. "Page" */
					'label'       => esc_html( sprintf( __( 'Which %s', 'powerpack-lite-for-elementor' ), $post_type->labels->singular_name ) ),
					'type'        => 'pp-query',
					'label_block' => true,
					'multiple'    => false,
					'query_type'  => 'posts',
					'object_type' => $post_type->name,
					'placeholder' => esc_html__( 'The newest one', 'powerpack-lite-for-elementor' ),
					'condition'   => [ 'pp_preview_post_type' => $post_type->name ],
				],
			];
		}

		return $controls;
	}
}

/**
 * PP_Site_Builder_Archive_Document
 *
 * @since 3.3.0
 */
class PP_Site_Builder_Archive_Document extends PP_Site_Builder_Page_Document {
	const TEMPLATE_TYPE = 'archive';

	/**
	 * Pick the kind of archive the editor shows, and a term for a term archive.
	 *
	 * @since 3.3.0
	 * @return array[]
	 */
	protected static function preview_controls() {
		$options = [
			''     => esc_html__( 'From display rules', 'powerpack-lite-for-elementor' ),
			'post' => esc_html__( 'Blog page', 'powerpack-lite-for-elementor' ),
		];

		foreach ( PP_Site_Builder::get_content_post_types() as $post_type ) {
			if ( $post_type->has_archive ) {
				/* translators: %s: post type name, e.g. "Projects" */
				$options[ $post_type->name ] = esc_html( sprintf( __( '%s archive', 'powerpack-lite-for-elementor' ), $post_type->labels->name ) );
			}
		}

		$options['term']   = esc_html__( 'A category, tag or other term', 'powerpack-lite-for-elementor' );
		$options['author'] = esc_html__( 'Author archive', 'powerpack-lite-for-elementor' );
		$options['date']   = esc_html__( 'Date archive', 'powerpack-lite-for-elementor' );

		return [
			[
				'name'    => 'pp_preview_archive',
				'control' => [
					'label'       => esc_html__( 'Preview As', 'powerpack-lite-for-elementor' ),
					'type'        => Controls_Manager::SELECT,
					'default'     => '',
					'options'     => $options,
					'description' => esc_html__( 'From display rules shows the first archive this template shows on.', 'powerpack-lite-for-elementor' ),
				],
			],
			[
				'name'    => 'pp_preview_term',
				'control' => [
					'label'       => esc_html__( 'Which Term', 'powerpack-lite-for-elementor' ),
					'type'        => 'pp-query',
					'label_block' => true,
					'multiple'    => false,
					'query_type'  => 'terms',
					'condition'   => [ 'pp_preview_archive' => 'term' ],
				],
			],
		];
	}
}

/**
 * PP_Site_Builder_Search_Results_Document
 *
 * @since 3.3.0
 */
class PP_Site_Builder_Search_Results_Document extends PP_Site_Builder_Page_Document {
	const TEMPLATE_TYPE = 'search_results';

	/**
	 * The search the editor shows results for.
	 *
	 * @since 3.3.0
	 * @return array[]
	 */
	protected static function preview_controls() {
		return [
			[
				'name'    => 'pp_preview_search',
				'control' => [
					'label'       => esc_html__( 'Preview Search For', 'powerpack-lite-for-elementor' ),
					'type'        => Controls_Manager::TEXT,
					'label_block' => true,
					'description' => esc_html__( 'With nothing here, a word from your newest post is searched for.', 'powerpack-lite-for-elementor' ),
				],
			],
		];
	}
}

/**
 * PP_Site_Builder_Not_Found_Document
 *
 * Previews as a 404 with nothing to pick.
 *
 * @since 3.3.0
 */
class PP_Site_Builder_Not_Found_Document extends PP_Site_Builder_Page_Document {
	const TEMPLATE_TYPE = 'not_found';
}
