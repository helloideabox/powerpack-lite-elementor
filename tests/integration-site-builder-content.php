<?php
/**
 * Content Site Builder templates on a real site: Single, Archive, Search
 * Results and 404 Page. Which rules each type takes, which template a
 * request gets, the page they render in, layouts, and what the editor
 * previews them with. The same checks as PowerPack Pro's, less what only
 * Pro offers, plus Lite's own: Pro-only rules refused on create, kept when
 * already stored.
 *
 * Boots WordPress with Lite active in place of Pro for this run only: Lite
 * steps aside while Pro is loaded. Nothing in the database changes.
 *
 * @package PowerPackElementsLite
 */

require __DIR__ . '/helpers.php';

/*
 * Swap Pro for Lite in the active plugins this request sees. Preloaded into
 * $wp_filter, which WordPress turns into hooks when it loads plugin.php.
 */
$GLOBALS['wp_filter']['option_active_plugins'][10][] = [
	'function'      => function ( $plugins ) {
		$plugins   = array_values( array_diff( (array) $plugins, [ 'powerpack-elements/powerpack-elements.php' ] ) );
		$plugins[] = 'powerpack-lite-for-elementor/powerpack-lite-elementor.php';

		return array_values( array_unique( $plugins ) );
	},
	'accepted_args' => 1,
];

pp_boot_wp();

if ( ! defined( 'POWERPACK_ELEMENTS_LITE_VER' ) || defined( 'POWERPACK_ELEMENTS_VER' ) || ! class_exists( 'PowerpackElementsLite\Classes\PP_Site_Builder_Render' ) ) {
	fwrite( STDERR, "Lite did not load in place of Pro.\n" );
	exit( 1 );
}

use PowerpackElementsLite\Classes\PP_Site_Builder as SB;
use PowerpackElementsLite\Classes\PP_Site_Builder_Render as Render;
use PowerpackElementsLite\Classes\PP_Site_Builder_REST as Rest;
use PowerpackElementsLite\Classes\PP_Site_Builder_Content_Preview as Preview;

pp_become_admin();

$created = [];

/**
 * A content template with a heading that says which one rendered.
 *
 * @param string $type    Template type.
 * @param array  $include Include rules.
 * @param string $marker  Heading text.
 * @param string $layout  Page layout, or '' for the type's default.
 * @param array  $exclude Exclude rules.
 * @return int
 */
function sbc_template( $type, $include, $marker, $layout = '', $exclude = [] ) {
	$data = [
		[
			'id'       => substr( md5( $marker ), 0, 7 ),
			'elType'   => 'container',
			'settings' => [],
			'elements' => [
				[
					'id'         => substr( md5( $marker . 'h' ), 0, 7 ),
					'elType'     => 'widget',
					'widgetType' => 'heading',
					'settings'   => [ 'title' => $marker ],
					'elements'   => [],
				],
			],
		],
	];

	$id = wp_insert_post( [ 'post_type' => SB::POST_TYPE, 'post_status' => 'publish', 'post_title' => 'SBCT ' . $marker ] );

	foreach ( [
		SB::META_TYPE              => $type,
		SB::META_RULES             => [ 'include' => $include, 'exclude' => $exclude ],
		'_elementor_edit_mode'     => 'builder',
		'_elementor_template_type' => SB::get_document_type( $type ),
		'_elementor_page_settings' => $layout ? [ 'pp_page_layout' => $layout ] : [],
		'_elementor_data'          => wp_slash( wp_json_encode( $data ) ),
	] as $key => $value ) {
		update_post_meta( $id, $key, $value );
	}

	$GLOBALS['created'][] = $id;

	return $id;
}

/**
 * Point the main query at a request and resolve it as 'wp' would.
 *
 * @param array    $vars Query vars.
 * @param callable $then Optional, run on the new query before it resolves (to make it a 404).
 * @return void
 */
function sbc_go_to( $vars, $then = null ) {
	$GLOBALS['wp_the_query'] = new WP_Query( $vars );
	$GLOBALS['wp_query']     = $GLOBALS['wp_the_query'];

	if ( $then ) {
		call_user_func( $then, $GLOBALS['wp_query'] );
	}

	$GLOBALS['post']             = $GLOBALS['wp_query']->post;
	$GLOBALS['wp_actions']['wp'] = 1;

	SB::reset();

	$reset = new ReflectionClass( Render::class );
	foreach ( [ 'type' => '', 'template' => 0, 'content' => 0, 'page' => null ] as $name => $value ) {
		$property = $reset->getProperty( $name );
		$property->setAccessible( true );
		$property->setValue( null, $value );
	}

	remove_filter( 'template_include', 'PowerpackElementsLite\Classes\PP_Site_Builder_Render::template_include', 999 );
	remove_filter( 'body_class', 'PowerpackElementsLite\Classes\PP_Site_Builder_Render::body_class' );

	Render::resolve();
}

/**
 * Output of a callable.
 *
 * @param callable $callback Callback.
 * @return string
 */
function sbc_capture( $callback ) {
	ob_start();
	call_user_func( $callback );

	return ob_get_clean();
}

/**
 * Rule option values offered to a type, flattened.
 *
 * @param string $type Template type.
 * @return array Map of value to option.
 */
function sbc_options( $type ) {
	$request = new WP_REST_Request( 'GET' );
	$request->set_param( 'type', $type );

	$options = [];

	foreach ( Rest::get_rule_options( $request )->get_data()['groups'] as $group ) {
		foreach ( $group['options'] as $option ) {
			$options[ $option['value'] ] = $option;
		}
	}

	return $options;
}

/**
 * Create a template through REST.
 *
 * @param string     $type  Template type.
 * @param array|null $rules Rules to send.
 * @return int|string Template ID, or the error code.
 */
function sbc_create( $type, $rules ) {
	$request = new WP_REST_Request( 'POST' );
	$request->set_param( 'type', $type );
	$request->set_param( 'title', 'SBCT created' );
	$request->set_param( 'rules', $rules );

	$response = Rest::create_template( $request );

	if ( is_wp_error( $response ) ) {
		return $response->get_error_code();
	}

	$GLOBALS['created'][] = $response->get_data()['id'];

	return $response->get_data()['id'];
}

$sbc_post = get_posts( [ 'post_type' => 'post', 'posts_per_page' => 1 ] );
$sbc_post = $sbc_post ? $sbc_post[0] : null;
$sbc_page = get_posts( [ 'post_type' => 'page', 'posts_per_page' => 1, 'post__not_in' => [ (int) get_option( 'page_on_front' ) ] ] );
$sbc_page = $sbc_page ? $sbc_page[0] : null;
$sbc_cat  = $sbc_post ? get_the_category( $sbc_post->ID ) : [];
$sbc_cat  = $sbc_cat ? $sbc_cat[0] : null;

if ( ! $sbc_post || ! $sbc_page || ! $sbc_cat ) {
	echo "This site needs a published post in a category and a page; nothing to test.\n";
	pp_summary();
	exit;
}

add_filter( 'pp_site_builder/defer_to_elementor_pro', '__return_false', 99 );

try {
	echo "\nTypes\n";
	$types = SB::get_type_definitions();
	foreach ( [ 'single' => 'pp-single', 'archive' => 'pp-archive', 'search_results' => 'pp-search-results', 'not_found' => 'pp-not-found' ] as $type => $document ) {
		pp_check( "$document registered", (bool) \Elementor\Plugin::$instance->documents->get_document_type( $document, false ), true );
	}

	$listed = [];
	foreach ( Rest::get_templates()->get_data()['types'] as $type ) {
		$listed[ $type['value'] ] = $type;
	}
	pp_check( 'the screen gets the content types', [ $listed['single']['group'], $listed['not_found']['group'] ], [ 'content', 'content' ] );
	pp_check( 'with the fixed rule and the multi-select flag', [ $listed['search_results']['fixedRule'], $listed['not_found']['fixedRule'], $listed['single']['multiplePlaces'], $listed['archive']['multiplePlaces'] ], [ 'search', 'not_found', true, false ] );

	echo "\nRule options\n";
	$single_options = sbc_options( 'single' );
	pp_check( 'single picker has no "All singular"', isset( $single_options['singular'] ), false );
	pp_check( 'it lists posts and pages', isset( $single_options['singular/post'], $single_options['singular/page'] ), true );
	pp_check( 'pages come with a warning', is_string( $single_options['singular/page']['warning'] ) && '' !== $single_options['singular/page']['warning'], true );
	pp_check( 'posts do not', $single_options['singular/post']['warning'], null );
	pp_check( '"In Categories" is listed, locked', isset( $single_options['singular_in/category'] ) && $single_options['singular_in/category']['pro'], true );
	pp_check( 'and no archives', array_filter( array_keys( $single_options ), function ( $value ) { return 0 === strpos( $value, 'archive' ); } ), [] );
	$archive_options = sbc_options( 'archive' );
	pp_check( 'archive picker has archives and the blog only', [ isset( $archive_options['archive'], $archive_options['blog'], $archive_options['archive/taxonomy/category'] ), isset( $archive_options['entire_site'] ), isset( $archive_options['singular/post'] ) ], [ true, false, false ] );
	pp_check( 'header picker unchanged', isset( sbc_options( 'header' )['entire_site'] ), true );

	echo "\nREST\n";
	pp_check( 'a Single for all singular is refused', sbc_create( 'single', [ 'include' => [ 'singular' ], 'exclude' => [] ] ), 'pp_site_builder_rule_not_allowed' );
	pp_check( 'a Single for one category is Pro', sbc_create( 'single', [ 'include' => [ 'singular_in/category/' . $sbc_cat->term_id ], 'exclude' => [] ] ), 'pp_site_builder_rule_pro' );
	$made = sbc_create( 'single', [ 'include' => [ 'singular/post', 'singular/page' ], 'exclude' => [] ] );
	pp_check( 'a Single for posts and pages works, and starts inactive', is_int( $made ) ? [ get_post_status( $made ), get_post_meta( $made, SB::META_RULES, true )['include'] ] : $made, [ 'draft', [ 'singular/post', 'singular/page' ] ] );
	$made = sbc_create( 'not_found', [ 'include' => [ 'entire_site' ], 'exclude' => [] ] );
	pp_check( 'a 404 template gets the 404 page whatever is sent', is_int( $made ) ? [ get_post_status( $made ), get_post_meta( $made, SB::META_RULES, true )['include'], get_post_meta( $made, '_elementor_template_type', true ) ] : $made, [ 'draft', [ 'not_found' ], 'pp-not-found' ] );

	echo "\nWhich template a page gets\n";
	$t_posts   = sbc_template( 'single', [ 'singular/post' ], 'SBCT-POSTS' );
	$t_in_cat  = sbc_template( 'single', [ 'singular_in/category/' . $sbc_cat->term_id ], 'SBCT-IN-CAT', 'canvas' );
	$t_archive = sbc_template( 'archive', [ 'archive' ], 'SBCT-ARCHIVE' );
	$t_search  = sbc_template( 'search_results', [ 'search' ], 'SBCT-SEARCH', 'theme' );
	$t_404     = sbc_template( 'not_found', [ 'not_found' ], 'SBCT-404' );
	SB::rebuild_index();

	sbc_go_to( [ 'p' => $sbc_post->ID ] );
	pp_check( 'a post is single', Render::request_type(), 'single' );
	pp_check( 'a category rule from Pro still beats the all-posts one', SB::get_template_for( 'single' ), $t_in_cat );
	pp_check( 'serving it', [ Render::handles( 'single' ), has_filter( 'template_include', 'PowerpackElementsLite\Classes\PP_Site_Builder_Render::template_include' ) ], [ true, 999 ] );
	pp_check( 'body class names the type', in_array( 'pp-site-builder-single', Render::body_class( [] ), true ), true );

	sbc_go_to( [ 'page_id' => $sbc_page->ID ] );
	pp_check( 'a page is single too', Render::request_type(), 'single' );
	pp_check( 'but no posts template reaches it', [ SB::get_template_for( 'single' ), Render::handles( 'single' ) ], [ 0, false ] );

	$t_pages = sbc_template( 'single', [ 'singular/page' ], 'SBCT-PAGES', '', [ 'singular/page/' . $sbc_page->ID ] );
	SB::rebuild_index();
	sbc_go_to( [ 'page_id' => $sbc_page->ID ] );
	pp_check( 'a pages template leaves out the page it excludes', SB::get_template_for( 'single' ), 0 );

	update_post_meta( $t_pages, SB::META_RULES, [ 'include' => [ 'singular/page' ], 'exclude' => [] ] );
	SB::rebuild_index();
	sbc_go_to( [ 'page_id' => $sbc_page->ID ] );
	pp_check( 'and takes it once not excluded', SB::get_template_for( 'single' ), $t_pages );

	sbc_go_to( [ 'cat' => $sbc_cat->term_id ] );
	pp_check( 'a category is an archive', [ Render::request_type(), SB::get_template_for( 'archive' ) ], [ 'archive', $t_archive ] );

	sbc_go_to( [ 'post_type' => 'post' ] );
	pp_check( 'so is the blog page', [ Render::request_type(), SB::get_template_for( 'archive' ) ], [ 'archive', $t_archive ] );

	sbc_go_to( [ 's' => 'a' ] );
	pp_check( 'a search gets the search template, not the archive one', [ Render::request_type(), Render::handles( 'search_results' ), Render::handles( 'archive' ) ], [ 'search_results', true, false ] );

	sbc_go_to( [ 'p' => 999999999 ], function ( $query ) {
		$query->set_404();
	} );
	pp_check( 'a 404 gets the 404 template', [ Render::request_type(), Render::handles( 'not_found' ) ], [ 'not_found', true ] );

	if ( SB::has_woocommerce() ) {
		$product = get_posts( [ 'post_type' => 'product', 'posts_per_page' => 1 ] );

		if ( $product ) {
			sbc_go_to( [ 'p' => $product[0]->ID, 'post_type' => 'product' ] );
			pp_check( 'a product is left alone, as in Pro', [ Render::request_type(), Render::handles( 'single' ) ], [ '', false ] );
		}

		sbc_go_to( [ 'post_type' => 'product' ] );
		pp_check( 'so is the shop', Render::request_type(), '' );
		pp_check( 'single refuses products', SB::rule_allowed( 'single', 'singular/product' ), false );
	}

	add_filter( 'pp_site_builder/defer_to_elementor_pro', '__return_true', 100 );
	sbc_go_to( [ 'p' => $sbc_post->ID ] );
	pp_check( 'steps aside where Elementor Pro has a single template', Render::handles( 'single' ), false );
	remove_filter( 'pp_site_builder/defer_to_elementor_pro', '__return_true', 100 );

	echo "\nLayouts and markup\n";
	pp_check( 'no layout set is Full width', SB::get_layout( $t_posts ), 'full_width' );
	pp_check( 'Canvas when set', SB::get_layout( $t_in_cat ), 'canvas' );
	pp_check( 'Theme, which content types do not offer, falls back to Full width', SB::get_layout( $t_search ), 'full_width' );

	sbc_go_to( [ 'p' => $sbc_post->ID ] );
	pp_check( 'template_include hands over Lite\'s page template', Render::template_include( 'single.php' ), POWERPACK_ELEMENTS_LITE_PATH . 'templates/site-builder/page.php' );
	pp_check( 'with the template\'s layout', Render::page()['layout'], 'canvas' );

	$html = sbc_capture( function () {
		include Render::page_template();
	} );
	pp_check( 'canvas page prints the template', false !== strpos( $html, 'SBCT-IN-CAT' ), true );
	pp_check( 'inside a main landmark', 1 === substr_count( $html, '<main class="pp-site-builder-main">' ), true );
	pp_check( 'and nothing of the posts template', false === strpos( $html, 'SBCT-POSTS' ), true );
	pp_check( 'the post is the current post while it renders', get_the_ID(), $sbc_post->ID );
	wp_reset_postdata();

	sbc_go_to( [ 'cat' => $sbc_cat->term_id ] );
	$before = $GLOBALS['wp_query']->current_post;
	sbc_capture( 'PowerpackElementsLite\Classes\PP_Site_Builder_Render::render_main' );
	pp_check( 'an archive\'s loop is left for its widgets', $GLOBALS['wp_query']->current_post, $before );

	echo "\nEditor preview\n";
	pp_check( 'Single from display rules: the page it names', Preview::preview_args( 'single', [], [ 'include' => [ 'singular/page/' . $sbc_page->ID ] ] ), [ 'page_id' => $sbc_page->ID ] );
	pp_check( 'Single with a post picked', Preview::preview_args( 'single', [ 'pp_preview_post_type' => 'post', 'pp_preview_post_post' => $sbc_post->ID ], [] ), [ 'p' => $sbc_post->ID, 'post_type' => 'post' ] );
	pp_check( 'Archive from a category rule', Preview::preview_args( 'archive', [], [ 'include' => [ 'archive/taxonomy/category/' . $sbc_cat->term_id ] ] ), [ 'category_name' => $sbc_cat->slug ] );
	pp_check( 'Archive with nothing to go on is the blog page', Preview::preview_args( 'archive', [], [ 'include' => [ 'archive' ] ] ), [ 'post_type' => 'post' ] );
	pp_check( 'Search with a term set', Preview::preview_args( 'search_results', [ 'pp_preview_search' => 'hello' ], [] ), [ 's' => 'hello' ] );
	pp_check( '404 previews as a 404', Preview::preview_args( 'not_found', [], [] ), [ 'pp_404' => true ] );
	pp_check( 'only content templates are previewed here', [ Preview::template_type( $t_posts ), Preview::template_type( 0 ) ], [ 'single', '' ] );

	$document = \Elementor\Plugin::$instance->documents->get( $t_posts, false );
	$controls = $document ? $document->get_controls() : [];
	pp_check( 'the Single document has Pro\'s layout and preview controls', [ get_class( $document ), isset( $controls['pp_page_layout'], $controls['pp_preview_post_type'], $controls['pp_preview_post_post'], $controls['pp_store_apply_preview'] ) ], [ 'PowerpackElementsLite\Classes\PP_Site_Builder_Single_Document', true ] );
	pp_check( 'its layout defaults to Full width', isset( $controls['pp_page_layout']['default'] ) ? $controls['pp_page_layout']['default'] : null, 'full_width' );
	pp_check( 'it is titled from the type', $document::get_title(), 'PowerPack Single' );
} finally {
	foreach ( $created as $id ) {
		wp_delete_post( $id, true );
	}

	SB::rebuild_index();
}

pp_summary();
