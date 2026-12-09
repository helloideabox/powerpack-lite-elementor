<?php
namespace PowerpackElementsLite\Classes;

/**
 * Real content in the editor for the content Site Builder templates.
 *
 * A Single or Archive template is edited on its own URL, where there is no
 * post or archive, so a widget that shows the current post would show a
 * placeholder. Around each widget this swaps the main query and $post for
 * what the template previews with, and puts them back after. The same as
 * PowerPack Pro's, so a template previews the same in both.
 *
 * What is previewed comes from the template's Preview settings, or, left on
 * "From display rules", from the first place the template shows. Only ever in
 * the editor and its preview: the live site renders against the real request.
 *
 * @package PowerPack Lite for Elementor
 * @since 3.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PP_Site_Builder_Content_Preview
 */
final class PP_Site_Builder_Content_Preview {

	/**
	 * Globals saved by each switch, newest last. Null for a widget that
	 * needed no switch, so every after-render has a before to match.
	 *
	 * @var array
	 * @since 3.3.0
	 */
	private static $stack = [];

	/**
	 * Content template type per document ID, looked up once a request.
	 *
	 * @var array
	 * @since 3.3.0
	 */
	private static $types = [];

	/**
	 * Preview query per document, built on the first widget and rewound for
	 * the rest: Elementor fires its hook for every widget on the page.
	 *
	 * @var \WP_Query[]
	 * @since 3.3.0
	 */
	private static $queries = [];

	/**
	 * Initialize hooks.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	public static function init() {
		if ( ! did_action( 'elementor/loaded' ) ) {
			return;
		}

		add_action( 'elementor/frontend/widget/before_render', __CLASS__ . '::switch_query' );
		add_action( 'elementor/frontend/widget/after_render', __CLASS__ . '::restore_query' );

		// Also fire when the editor re-renders one widget, which skips the hooks above.
		add_action( 'powerpack_theme_widget_before_render', __CLASS__ . '::switch_query' );
		add_action( 'powerpack_theme_widget_after_render', __CLASS__ . '::restore_query' );
	}

	/**
	 * Whether the editor is editing this document: the editor itself, or its
	 * preview of this document.
	 *
	 * Not the preview of a post that a Single template wraps: the template
	 * renders there around the real post, which its widgets must show.
	 *
	 * @since 3.3.0
	 * @param \Elementor\Core\Base\Document $document Document being rendered.
	 * @return bool
	 */
	private static function is_editing( $document ) {
		return PP_Helper::is_edit_mode() || PP_Helper::is_preview_mode( (int) $document->get_main_id() );
	}

	/**
	 * Content template type a document edits, or ''.
	 *
	 * @since 3.3.0
	 * @param int $document_id Document post ID.
	 * @return string
	 */
	public static function template_type( $document_id ) {
		$document_id = (int) $document_id;

		if ( ! isset( self::$types[ $document_id ] ) ) {
			$type = PP_Site_Builder::POST_TYPE === get_post_type( $document_id ) ? get_post_meta( $document_id, PP_Site_Builder::META_TYPE, true ) : '';

			self::$types[ $document_id ] = in_array( $type, PP_Site_Builder_Render::TYPES, true ) ? $type : '';
		}

		return self::$types[ $document_id ];
	}

	/**
	 * The query a content template previews with, or null for none.
	 *
	 * @since 3.3.0
	 * @param string $type     Template type.
	 * @param array  $settings Document settings.
	 * @param array  $rules    The template's display rules.
	 * @return array|null WP_Query args. An empty 'pp_404' key asks for a 404.
	 */
	public static function preview_args( $type, $settings, $rules ) {
		$settings = is_array( $settings ) ? $settings : [];
		$rules    = PP_Site_Builder_Rules::sanitize( $rules );

		switch ( $type ) {
			case 'single':
				return self::single_args( $settings, $rules['include'] );

			case 'archive':
				return self::archive_args( $settings, $rules['include'] );

			case 'search_results':
				$search = isset( $settings['pp_preview_search'] ) ? trim( (string) $settings['pp_preview_search'] ) : '';

				return [ 's' => '' !== $search ? $search : self::sample_word() ];

			case 'not_found':
				return [ 'pp_404' => true ];
		}

		return null;
	}

	/**
	 * The post a Single template previews with.
	 *
	 * The one picked in the settings, else the newest of the picked type,
	 * else what the first display rule names, else the newest post.
	 *
	 * @since 3.3.0
	 * @param array $settings Document settings.
	 * @param array $include  Include rules.
	 * @return array|null
	 */
	private static function single_args( $settings, $include ) {
		$post_types = PP_Site_Builder::get_content_post_types();
		$post_type  = isset( $settings['pp_preview_post_type'] ) ? (string) $settings['pp_preview_post_type'] : '';
		$id         = 0;

		if ( isset( $post_types[ $post_type ] ) ) {
			$key = 'pp_preview_post_' . $post_type;
			$id  = ! empty( $settings[ $key ] ) && get_post_type( (int) $settings[ $key ] ) === $post_type ? (int) $settings[ $key ] : self::newest( [ 'post_type' => $post_type ] );
		} else {
			foreach ( $include as $rule ) {
				$id = self::post_for_rule( $rule, $post_types );

				if ( $id ) {
					break;
				}
			}

			$id = $id ? $id : self::newest( [ 'post_type' => 'post' ] );
		}

		if ( ! $id ) {
			return null;
		}

		// A page is only a page to WordPress when asked for as one.
		return 'page' === get_post_type( $id ) ? [ 'page_id' => $id ] : [
			'p'         => $id,
			'post_type' => get_post_type( $id ),
		];
	}

	/**
	 * A post a Single template's rule would show on, or 0.
	 *
	 * @since 3.3.0
	 * @param string           $rule       Rule path.
	 * @param \WP_Post_Type[] $post_types Post types a Single template takes.
	 * @return int
	 */
	private static function post_for_rule( $rule, $post_types ) {
		$parts = explode( '/', $rule );

		if ( 'front_page' === $rule ) {
			return 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
		}

		if ( 'singular' === $parts[0] && isset( $parts[1], $post_types[ $parts[1] ] ) ) {
			if ( isset( $parts[2] ) && get_post_type( (int) $parts[2] ) === $parts[1] ) {
				return (int) $parts[2];
			}

			return self::newest( [ 'post_type' => $parts[1] ] );
		}

		if ( 'singular_in' === $parts[0] && isset( $parts[2] ) ) {
			$taxonomy = get_taxonomy( $parts[1] );

			return $taxonomy ? self::newest( [
				'post_type' => array_values( array_intersect( (array) $taxonomy->object_type, array_keys( $post_types ) ) ),
				'tax_query' => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					[
						'taxonomy' => $parts[1],
						'terms'    => (int) $parts[2],
					],
				],
			] ) : 0;
		}

		return 0;
	}

	/**
	 * The archive an Archive template previews as.
	 *
	 * The kind picked in the settings, else the first display rule's, else
	 * the blog page. Built from query vars, not a tax_query, so WordPress
	 * sees a real archive: its term or author is the queried object.
	 *
	 * @since 3.3.0
	 * @param array $settings Document settings.
	 * @param array $include  Include rules.
	 * @return array
	 */
	private static function archive_args( $settings, $include ) {
		$kind = isset( $settings['pp_preview_archive'] ) ? (string) $settings['pp_preview_archive'] : '';
		$term = 0;

		if ( 'term' === $kind ) {
			$term = ! empty( $settings['pp_preview_term'] ) ? (int) $settings['pp_preview_term'] : 0;
		} elseif ( '' === $kind && $include ) {
			$parts = explode( '/', $include[0] );

			if ( 'archive' === $parts[0] && isset( $parts[1] ) ) {
				if ( 'taxonomy' === $parts[1] ) {
					$kind = 'term';
					$term = isset( $parts[3] ) ? (int) $parts[3] : self::first_term( isset( $parts[2] ) ? $parts[2] : 'category' );
				} else {
					$kind = $parts[1];
				}
			}
		}

		if ( 'term' === $kind ) {
			$object   = $term ? get_term( $term ) : null;
			$taxonomy = $object && ! is_wp_error( $object ) ? get_taxonomy( $object->taxonomy ) : null;

			if ( $taxonomy ) {
				return $taxonomy->query_var ? [ $taxonomy->query_var => $object->slug ] : [
					'taxonomy' => $object->taxonomy,
					'term'     => $object->slug,
				];
			}
		}

		if ( 'author' === $kind ) {
			$post = get_post( self::newest( [ 'post_type' => 'post' ] ) );

			if ( $post ) {
				return [ 'author' => (int) $post->post_author ];
			}
		}

		if ( 'date' === $kind ) {
			$post = get_post( self::newest( [ 'post_type' => 'post' ] ) );

			if ( $post ) {
				return [ 'year' => (int) get_the_date( 'Y', $post ) ];
			}
		}

		$post_types = PP_Site_Builder::get_content_post_types();

		if ( 'post' !== $kind && isset( $post_types[ $kind ] ) && $post_types[ $kind ]->has_archive ) {
			return [ 'post_type' => $kind ];
		}

		/*
		 * Posts, which have no archive of their own, are the blog page to
		 * WordPress. Not an empty query: WP_Query runs none for empty args.
		 */
		return [ 'post_type' => 'post' ];
	}

	/**
	 * The ID of the newest published post a query finds, or 0.
	 *
	 * @since 3.3.0
	 * @param array $args WP_Query args.
	 * @return int
	 */
	private static function newest( $args ) {
		$ids = get_posts( $args + [
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		] );

		return $ids ? (int) $ids[0] : 0;
	}

	/**
	 * A taxonomy's term with the most posts, or 0.
	 *
	 * @since 3.3.0
	 * @param string $taxonomy Taxonomy.
	 * @return int
	 */
	private static function first_term( $taxonomy ) {
		$terms = get_terms( [
			'taxonomy' => $taxonomy,
			'number'   => 1,
			'orderby'  => 'count',
			'order'    => 'DESC',
			'fields'   => 'ids',
		] );

		return $terms && ! is_wp_error( $terms ) ? (int) $terms[0] : 0;
	}

	/**
	 * A word from the newest post's title, so a preview search finds something.
	 *
	 * @since 3.3.0
	 * @return string
	 */
	private static function sample_word() {
		$title = get_the_title( self::newest( [ 'post_type' => 'post' ] ) );
		$words = preg_split( '/\s+/u', wp_strip_all_tags( (string) $title ), -1, PREG_SPLIT_NO_EMPTY );

		usort( $words, function ( $a, $b ) {
			return mb_strlen( $b ) - mb_strlen( $a );
		} );

		return $words ? $words[0] : 'a';
	}

	/**
	 * A document's preview query, or null when it needs none.
	 *
	 * @since 3.3.0
	 * @param \Elementor\Core\Base\Document $document Document being rendered.
	 * @return \WP_Query|null
	 */
	private static function preview_query( $document ) {
		$id = (int) $document->get_main_id();

		if ( ! array_key_exists( $id, self::$queries ) ) {
			$type = self::template_type( $id );
			$args = $type ? self::preview_args( $type, $document->get_settings(), get_post_meta( $id, PP_Site_Builder::META_RULES, true ) ) : null;

			if ( null === $args ) {
				self::$queries[ $id ] = null;
			} elseif ( isset( $args['pp_404'] ) ) {
				self::$queries[ $id ] = new \WP_Query();
				self::$queries[ $id ]->set_404();
			} else {
				// The editor renders over admin-ajax, where WordPress lists drafts and scheduled posts too.
				if ( 'single' !== $type ) {
					$args += [ 'post_status' => 'publish' ];
				}

				/*
				 * Nor does it call any query the blog page there. Said before the
				 * posts are fetched, so the blog page gets its sticky posts first,
				 * as on the site.
				 */
				$blog = function ( $query ) {
					if ( ! $query->is_archive && ! $query->is_singular && ! $query->is_search ) {
						$query->is_home = true;
					}
				};

				if ( 'archive' === $type ) {
					add_action( 'pre_get_posts', $blog, PHP_INT_MAX );
				}

				self::$queries[ $id ] = new \WP_Query( $args );

				remove_action( 'pre_get_posts', $blog, PHP_INT_MAX );
			}
		}

		return self::$queries[ $id ];
	}

	/**
	 * Swap in the preview query before a widget renders.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	public static function switch_query() {
		self::switch_for( \Elementor\Plugin::$instance->documents->get_current() );
	}

	/**
	 * Swap in a document's preview query, if it has one and the editor is
	 * editing it. Pair every call with restore_query().
	 *
	 * Left alone when the preview query is already in place: the document
	 * switches it around its whole render, and rewinding it again for a
	 * widget inside would restart a loop still running over it.
	 *
	 * @since 3.3.0
	 * @param \Elementor\Core\Base\Document|null $document Document being rendered.
	 * @return void
	 */
	public static function switch_for( $document ) {
		$query = $document && self::is_editing( $document ) ? self::preview_query( $document ) : null;

		if ( ! $query || $GLOBALS['wp_query'] === $query ) {
			self::$stack[] = null;
			return;
		}

		global $wp_query, $post;

		self::$stack[] = [ $wp_query, $post ];

		$query->rewind_posts();
		$wp_query = $query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		if ( $wp_query->is_singular() && $wp_query->post ) {
			$post = $wp_query->post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			setup_postdata( $post );
		}
	}

	/**
	 * Put the real query back after a widget renders.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	public static function restore_query() {
		$saved = array_pop( self::$stack );

		if ( ! $saved ) {
			return;
		}

		global $wp_query, $post;

		list( $wp_query, $post ) = $saved; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		if ( $post ) {
			setup_postdata( $post );
		}
	}
}

PP_Site_Builder_Content_Preview::init();
