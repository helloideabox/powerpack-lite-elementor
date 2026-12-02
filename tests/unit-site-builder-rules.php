<?php
/**
 * PP_Site_Builder_Rules matching and resolution.
 *
 * Runs against hand-built request contexts, so no WordPress is needed.
 *
 * @package PowerPackElementsLite
 */

require __DIR__ . '/helpers.php';

define( 'ABSPATH', true );

/*
 * A filter registry just big enough for rules to plug into the engine the way
 * they do in WordPress.
 */
$GLOBALS['pp_filters'] = [];
function add_filter( $tag, $callback, $priority = 10, $args = 1 ) { $GLOBALS['pp_filters'][ $tag ][] = [ $callback, $args ]; }
function apply_filters( $tag, $value, ...$rest ) {
	foreach ( isset( $GLOBALS['pp_filters'][ $tag ] ) ? $GLOBALS['pp_filters'][ $tag ] : [] as list( $callback, $args ) ) {
		$value = call_user_func_array( $callback, array_slice( array_merge( [ $value ], $rest ), 0, $args ) );
	}
	return $value;
}
function __( $text ) { return $text; }
function did_action( $hook ) { return 0; }

require dirname( __DIR__ ) . '/classes/site-builder/class-pp-site-builder-rules.php';
require dirname( __DIR__ ) . '/classes/site-builder/class-pp-site-builder.php';

use PowerpackElementsLite\Classes\PP_Site_Builder_Rules as R;
use PowerpackElementsLite\Classes\PP_Site_Builder as SB;

/**
 * A request context with everything off.
 *
 * @param array $over Keys to set.
 * @return array
 */
function ctx( $over = [] ) {
	return array_merge( [
		'front_page' => false,
		'blog'       => false,
		'search'     => false,
		'not_found'  => false,
		'singular'   => null,
		'archive'    => null,
	], $over );
}

/**
 * An include-only rule set.
 *
 * @param string ...$rules Rule paths.
 * @return array
 */
function inc( ...$rules ) {
	return [ 'include' => $rules, 'exclude' => [] ];
}

/**
 * An index entry.
 *
 * @param int   $id       Template ID.
 * @param array $rules    Rule set.
 * @param int   $priority Priority.
 * @param int   $modified Modified timestamp.
 * @return array
 */
function entry( $id, $rules, $priority = 10, $modified = 100 ) {
	return compact( 'id', 'rules', 'priority', 'modified' );
}

$page     = ctx( [ 'singular' => [ 'post_type' => 'page', 'id' => 5 ] ] );
$post     = ctx( [ 'singular' => [ 'post_type' => 'post', 'id' => 9 ] ] );
$front    = ctx( [ 'front_page' => true, 'singular' => [ 'post_type' => 'page', 'id' => 2 ] ] );
$shop     = ctx( [ 'archive' => [ 'kind' => 'post_type', 'post_type' => 'product', 'taxonomy' => '', 'term_id' => 0 ] ] );
$prod_cat = ctx( [ 'archive' => [ 'kind' => 'taxonomy', 'post_type' => 'product', 'taxonomy' => 'product_cat', 'term_id' => 12 ] ] );
$shared   = ctx( [ 'archive' => [ 'kind' => 'taxonomy', 'post_type' => '', 'taxonomy' => 'topic', 'term_id' => 3 ] ] );
$author   = ctx( [ 'archive' => [ 'kind' => 'author', 'post_type' => '', 'taxonomy' => '', 'term_id' => 0 ] ] );
$search   = ctx( [ 'search' => true ] );

echo "\nsanitize\n";
pp_check( 'non-array becomes empty lists', R::sanitize( 'entire_site' ), [ 'include' => [], 'exclude' => [] ] );
pp_check( 'lowercased, trimmed and deduplicated', R::sanitize( inc( ' Entire_Site ', 'entire_site' ) )['include'], [ 'entire_site' ] );
pp_check( 'path traversal dropped', R::sanitize( inc( '../singular', 'singular//page' ) )['include'], [] );
pp_check( 'more than four segments dropped', R::sanitize( inc( 'archive/taxonomy/cat/1/x' ) )['include'], [] );
pp_check( 'non-string entries dropped', R::sanitize( [ 'include' => [ 5, [ 'x' ], 'search' ] ] )['include'], [ 'search' ] );
pp_check( 'unknown groups dropped', array_keys( R::sanitize( [ 'include' => [], 'other' => [ 'x' ] ] ) ), [ 'include', 'exclude' ] );

echo "\nrule_matches\n";
pp_check( 'entire_site matches a search', R::rule_matches( 'entire_site', $search ), true );
pp_check( 'front_page only on the front page', [ R::rule_matches( 'front_page', $front ), R::rule_matches( 'front_page', $page ) ], [ true, false ] );
pp_check( 'singular matches any single post', [ R::rule_matches( 'singular', $page ), R::rule_matches( 'singular', $post ), R::rule_matches( 'singular', $shop ) ], [ true, true, false ] );
pp_check( 'singular/page only pages', [ R::rule_matches( 'singular/page', $page ), R::rule_matches( 'singular/page', $post ) ], [ true, false ] );
pp_check( 'singular/page/5 only that page', [ R::rule_matches( 'singular/page/5', $page ), R::rule_matches( 'singular/page/6', $page ) ], [ true, false ] );
pp_check( 'archive matches any archive', [ R::rule_matches( 'archive', $shop ), R::rule_matches( 'archive', $author ), R::rule_matches( 'archive', $page ) ], [ true, true, false ] );
pp_check( 'archive/product covers its categories', [ R::rule_matches( 'archive/product', $shop ), R::rule_matches( 'archive/product', $prod_cat ) ], [ true, true ] );
pp_check( 'shared taxonomy belongs to no post type', R::rule_matches( 'archive/post', $shared ), false );
pp_check( 'archive/taxonomy any taxonomy archive', [ R::rule_matches( 'archive/taxonomy', $prod_cat ), R::rule_matches( 'archive/taxonomy', $shop ) ], [ true, false ] );
pp_check( 'archive/taxonomy/{tax}', [ R::rule_matches( 'archive/taxonomy/product_cat', $prod_cat ), R::rule_matches( 'archive/taxonomy/category', $prod_cat ) ], [ true, false ] );
pp_check( 'archive/taxonomy/{tax}/{term}', [ R::rule_matches( 'archive/taxonomy/product_cat/12', $prod_cat ), R::rule_matches( 'archive/taxonomy/product_cat/13', $prod_cat ) ], [ true, false ] );
pp_check( 'archive/author', [ R::rule_matches( 'archive/author', $author ), R::rule_matches( 'archive/author', $shop ) ], [ true, false ] );
pp_check( 'unknown rule falls through to the filter (false)', R::rule_matches( 'user/logged_in', $page ), false );

echo "\nexclusions\n";
$landing_excluded = [ 'include' => [ 'entire_site' ], 'exclude' => [ 'singular/page/5' ] ];
pp_check( 'exclusion beats inclusion', R::matches( $landing_excluded, $page ), false );
pp_check( 'other pages still match', R::matches( $landing_excluded, $front ), true );
pp_check( 'exclusion alone never matches', R::matches( [ 'include' => [], 'exclude' => [ 'search' ] ], $page ), false );

echo "\nresolve\n";
pp_check( 'nothing matches => 0', R::resolve( [ entry( 1, inc( 'search' ) ) ], $page ), 0 );
pp_check( 'empty index => 0', R::resolve( [], $page ), 0 );
pp_check( 'higher priority wins', R::resolve( [ entry( 1, inc( 'entire_site' ), 20 ), entry( 2, inc( 'front_page' ), 10 ) ], $front ), 1 );
pp_check( 'equal priority: more specific rule wins even when older', R::resolve( [ entry( 1, inc( 'entire_site' ), 10, 900 ), entry( 2, inc( 'front_page' ), 10, 100 ) ], $front ), 2 );
pp_check( 'equal priority and specificity: newer wins', R::resolve( [ entry( 1, inc( 'entire_site' ), 10, 100 ), entry( 2, inc( 'entire_site' ), 10, 200 ) ], $page ), 2 );
pp_check( 'full tie: higher ID wins regardless of order', [ R::resolve( [ entry( 3, inc( 'entire_site' ) ), entry( 7, inc( 'entire_site' ) ) ], $page ), R::resolve( [ entry( 7, inc( 'entire_site' ) ), entry( 3, inc( 'entire_site' ) ) ], $page ) ], [ 7, 7 ] );
pp_check( 'most specific matching rule of a set counts', R::resolve( [ entry( 1, inc( 'entire_site', 'singular/page/5' ), 10, 100 ), entry( 2, inc( 'singular/page' ), 10, 900 ) ], $page ), 1 );
pp_check( 'excluded template loses to a broader one', R::resolve( [ entry( 1, inc( 'entire_site' ) ), entry( 2, $landing_excluded, 10, 900 ) ], $page ), 1 );

echo "\nsingular_in\n";
$shirt    = ctx( [ 'singular' => [ 'post_type' => 'product', 'id' => 40, 'terms' => [ 'product_cat' => [ 7, 3 ], 'product_tag' => [ 9 ] ] ] ] );
$untagged = ctx( [ 'singular' => [ 'post_type' => 'product', 'id' => 41 ] ] );
pp_check( 'in its own category', R::rule_matches( 'singular_in/product_cat/7', $shirt ), true );
pp_check( 'in a parent category (ancestors listed)', R::rule_matches( 'singular_in/product_cat/3', $shirt ), true );
pp_check( 'not in another category', R::rule_matches( 'singular_in/product_cat/8', $shirt ), false );
pp_check( 'term from the wrong taxonomy', R::rule_matches( 'singular_in/product_tag/7', $shirt ), false );
pp_check( 'needs a term', R::rule_matches( 'singular_in/product_cat', $shirt ), false );
pp_check( 'post with no terms', R::rule_matches( 'singular_in/product_cat/7', $untagged ), false );
pp_check( 'never on an archive', R::rule_matches( 'singular_in/product_cat/7', $prod_cat ), false );
pp_check(
	'category beats all products, one product beats category',
	[
		R::resolve( [ entry( 1, inc( 'singular/product' ), 10, 900 ), entry( 2, inc( 'singular_in/product_cat/7' ), 10, 100 ) ], $shirt ),
		R::resolve( [ entry( 2, inc( 'singular_in/product_cat/7' ), 10, 900 ), entry( 3, inc( 'singular/product/40' ), 10, 100 ) ], $shirt ),
	],
	[ 2, 3 ]
);
pp_check( 'rescaled order kept: a taxonomy beats its post type', R::resolve( [ entry( 1, inc( 'archive/product' ), 10, 900 ), entry( 2, inc( 'archive/taxonomy/product_cat' ), 10, 100 ) ], $prod_cat ), 2 );

echo "\nPro-only rules\n";
$pro  = [ 'singular/page/5', 'singular_in/category/3', 'archive/taxonomy/category/3' ];
$free = [ 'entire_site', 'front_page', 'blog', 'search', 'not_found', 'singular', 'singular/page', 'archive', 'archive/post', 'archive/author', 'archive/date', 'archive/taxonomy/category' ];
pp_check( 'rules naming one post or term are Pro', array_map( [ SB::class, 'is_pro_rule' ], $pro ), [ true, true, true ] );
pp_check( 'rules naming a kind of page are free', array_filter( array_map( [ SB::class, 'is_pro_rule' ], $free ) ), [] );
pp_check( 'a rule from Pro still matches here', R::rule_matches( 'singular/page/5', $page ), true );
pp_check( 'a stored priority still decides, as in Pro', R::resolve( [ entry( 1, inc( 'entire_site' ), 20 ), entry( 2, inc( 'front_page' ), 10 ) ], $front ), 1 );

echo "\nContent types: the rules each takes, as in Pro\n";
$types = SB::get_type_definitions();
foreach ( [ 'single' => 'pp-single', 'archive' => 'pp-archive', 'search_results' => 'pp-search-results', 'not_found' => 'pp-not-found' ] as $type => $document ) {
	pp_check( "$type is a content type with Pro's document type", [ $types[ $type ]['group'], SB::get_document_type( $type ) ], [ 'content', $document ] );
	pp_check( "$type offers Full width then Canvas", SB::get_layouts( $type ), [ 'full_width', 'canvas' ] );
}
pp_check( 'header and footer take any rule', [ SB::rule_allowed( 'header', 'entire_site' ), SB::rule_allowed( 'footer', 'singular/page/5' ) ], [ true, true ] );
pp_check( 'an unknown type or empty rule takes nothing', [ SB::rule_allowed( 'nope', 'entire_site' ), SB::rule_allowed( 'header', '' ) ], [ false, false ] );
foreach ( [ 'singular/post', 'singular/page', 'front_page', 'singular/page/5', 'singular_in/category/3' ] as $rule ) {
	pp_check( "single takes $rule", SB::rule_allowed( 'single', $rule ), true );
}
foreach ( [ 'singular', 'entire_site', 'archive', 'blog', 'search', 'not_found', 'singular_in/category' ] as $rule ) {
	pp_check( "single refuses $rule", SB::rule_allowed( 'single', $rule ), false );
}
foreach ( [ 'archive', 'blog', 'archive/post', 'archive/author', 'archive/date', 'archive/taxonomy', 'archive/taxonomy/category', 'archive/taxonomy/category/3' ] as $rule ) {
	pp_check( "archive takes $rule", SB::rule_allowed( 'archive', $rule ), true );
}
foreach ( [ 'entire_site', 'singular/post', 'search', 'front_page' ] as $rule ) {
	pp_check( "archive refuses $rule", SB::rule_allowed( 'archive', $rule ), false );
}
pp_check( 'search results takes only the search page', [ SB::rule_allowed( 'search_results', 'search' ), SB::rule_allowed( 'search_results', 'blog' ) ], [ true, false ] );
pp_check( '404 takes only the 404 page', [ SB::rule_allowed( 'not_found', 'not_found' ), SB::rule_allowed( 'not_found', 'entire_site' ) ], [ true, false ] );
pp_check( 'pages come with a warning, posts do not', [ isset( $types['single']['rule_warnings']['singular/page'] ), isset( $types['single']['rule_warnings']['singular/post'] ) ], [ true, false ] );
pp_check( 'Single takes several places in Add New', ! empty( $types['single']['multiple_places'] ), true );

pp_summary();
