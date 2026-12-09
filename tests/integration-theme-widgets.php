<?php
/**
 * Site Builder elements (the widgets that show the current post, archive or
 * site): registration, what each prints for the post being shown, escaping,
 * and switching them on when a Site Builder template is created.
 *
 * Widgets are built straight from their class, so a site that has them
 * switched off in its widget list still tests them. The same checks as
 * PowerPack Pro's, less the Posts widget's Main Query source, which only Pro
 * has.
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

if ( ! defined( 'POWERPACK_ELEMENTS_LITE_VER' ) || defined( 'POWERPACK_ELEMENTS_VER' ) || ! class_exists( 'PowerpackElementsLite\Modules\ThemeElements\Widgets\Post_Title' ) ) {
	fwrite( STDERR, "Lite did not load in place of Pro.\n" );
	exit( 1 );
}

use PowerpackElementsLite\Classes\PP_Config;
use PowerpackElementsLite\Classes\PP_Site_Builder as SB;
use PowerpackElementsLite\Classes\PP_Site_Builder_Rest as Rest;
use PowerpackElementsLite\Modules\ThemeElements\Widgets\Archive_Description;
use PowerpackElementsLite\Modules\ThemeElements\Widgets\Archive_Title;
use PowerpackElementsLite\Modules\ThemeElements\Widgets\Featured_Image;
use PowerpackElementsLite\Modules\ThemeElements\Widgets\Post_Content;
use PowerpackElementsLite\Modules\ThemeElements\Widgets\Post_Info;
use PowerpackElementsLite\Modules\ThemeElements\Widgets\Post_Title;

pp_become_admin();

/**
 * A widget's front-end output with these settings.
 *
 * @param string $class    Widget class.
 * @param array  $settings Settings.
 * @return string
 */
function sbw_render( $class, $settings = [] ) {
	$widget = new $class(
		[
			'id'         => substr( md5( wp_json_encode( $settings ) . $class ), 0, 7 ),
			'elType'     => 'widget',
			'widgetType' => ( new ReflectionClass( $class ) )->newInstanceWithoutConstructor()->get_name(),
			'settings'   => $settings,
		],
		[]
	);

	ob_start();
	$widget->print_element();

	return ob_get_clean();
}

/**
 * Make a post the one being shown.
 *
 * @param WP_Post|null $post Post, or null for none.
 * @return void
 */
function sbw_show( $post ) {
	$GLOBALS['wp_the_query'] = new WP_Query( $post ? [ 'p' => $post->ID, 'post_type' => $post->post_type ] : [ 'p' => -1 ] );
	$GLOBALS['wp_query']     = $GLOBALS['wp_the_query'];
	$GLOBALS['post']         = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

	if ( $post ) {
		setup_postdata( $post );
	}
}

$posts = get_posts( [ 'post_type' => 'post', 'posts_per_page' => 2 ] );

if ( count( $posts ) < 2 ) {
	echo "This site needs two published posts; nothing to test.\n";
	pp_summary();
	exit;
}

list( $first, $second ) = $posts;

$saved_modules = get_option( 'pp_elementor_modules' );
$created       = [];

try {
	echo "\nRegistration\n";
	$info = PP_Config::get_widget_info();
	pp_check( 'Post Title listed under Site Builder elements', isset( $info['Theme Elements']['Post_Title'] ), true );
	pp_check( 'the group has a heading on the Elements screen', PP_Config::get_widget_groups()['Theme Elements']['short'], 'Site Builder' );

	$widget = new Post_Title( [ 'id' => 'a1b2c3d', 'elType' => 'widget', 'widgetType' => 'pp-post-title', 'settings' => [] ], [] );
	pp_check( 'name', $widget->get_name(), 'pp-post-title' );
	pp_check( 'its own panel category', $widget->get_categories(), [ 'powerpack-theme-elements' ] );
	$dynamic = new ReflectionMethod( $widget, 'is_dynamic_content' );
	$dynamic->setAccessible( true );
	pp_check( 'never cached with the template', $dynamic->invoke( $widget ), true );

	echo "\nPost Title\n";
	sbw_show( $first );
	$html = sbw_render( Post_Title::class );
	pp_check( 'the post\'s title in an h1', false !== strpos( $html, '<h1 class="pp-post-title">' . get_the_title( $first ) . '</h1>' ), true );
	pp_check( 'no link by default', false === strpos( $html, '<a ' ), true );

	$html = sbw_render( Post_Title::class, [ 'html_tag' => 'h3', 'link_to' => 'post' ] );
	pp_check( 'linked to the post, inside the heading', false !== strpos( $html, '<h3 class="pp-post-title"><a href="' . esc_url( get_permalink( $first ) ) . '">' ), true );

	$html = sbw_render( Post_Title::class, [ 'link_to' => 'custom', 'link' => [ 'url' => 'https://example.com/x', 'is_external' => 'on' ] ] );
	pp_check( 'custom link', false !== strpos( $html, 'href="https://example.com/x"' ) && false !== strpos( $html, 'target="_blank"' ), true );

	$html = sbw_render( Post_Title::class, [ 'link_to' => 'custom', 'link' => [ 'url' => '' ] ] );
	pp_check( 'custom link with no URL prints no empty link', false === strpos( $html, '<a ' ), true );

	$html = sbw_render( Post_Title::class, [ 'html_tag' => 'script' ] );
	pp_check( 'a forged tag is refused', false === strpos( $html, '<script' ), true );

	sbw_show( $second );
	pp_check( 'follows the current post, as in a Loop Grid', false !== strpos( sbw_render( Post_Title::class ), get_the_title( $second ) ), true );

	$markup = function () {
		return 'Hello <em>world</em><script>alert(1)</script>';
	};
	add_filter( 'the_title', $markup );
	$html = sbw_render( Post_Title::class );
	remove_filter( 'the_title', $markup );
	pp_check( 'markup allowed in titles is kept', false !== strpos( $html, 'Hello <em>world</em>' ), true );
	pp_check( 'scripts are not', false === strpos( $html, '<script' ), true );

	sbw_show( null );
	$html = sbw_render( Post_Title::class );
	pp_check( 'no post: nothing on the site', false === strpos( $html, 'pp-post-title' ) && false === strpos( $html, 'pp-editor-placeholder' ), true );

	echo "\nFeatured Image\n";
	$with_image = get_posts( [ 'post_type' => 'post', 'posts_per_page' => 1, 'meta_key' => '_thumbnail_id' ] ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
	$no_image   = get_posts( [ 'post_type' => 'post', 'posts_per_page' => 1, 'meta_query' => [ [ 'key' => '_thumbnail_id', 'compare' => 'NOT EXISTS' ] ] ] ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query

	if ( ! $with_image || ! $no_image || ! wp_attachment_is_image( get_post_thumbnail_id( $with_image[0] ) ) ) {
		pp_note( 'Featured Image', 'needs a post with a featured image and one without; skipped' );
	} else {
		$with_image = $with_image[0];
		$no_image   = $no_image[0];
		$thumb      = (int) get_post_thumbnail_id( $with_image );

		sbw_show( $with_image );
		$html = sbw_render( Featured_Image::class );
		pp_check( 'the post\'s featured image', false !== strpos( $html, 'wp-image-' . $thumb ), true );
		pp_check( 'in a div when there is no caption', false !== strpos( $html, '<div class="pp-featured-image">' ) && false === strpos( $html, '<figure' ), true );
		pp_check( 'responsive sizes kept through escaping', false !== strpos( $html, 'srcset=' ) || ! wp_get_attachment_image_srcset( $thumb, 'large' ), true );
		pp_check( 'not linked by default', false === strpos( $html, '<a ' ), true );

		$html = sbw_render( Featured_Image::class, [ 'image_size' => 'thumbnail' ] );
		$small = wp_get_attachment_image_src( $thumb, 'thumbnail' );
		pp_check( 'the chosen size', false !== strpos( $html, 'width="' . $small[1] . '"' ), true );

		$html = sbw_render( Featured_Image::class, [ 'link_to' => 'post' ] );
		pp_check( 'linked to the post, link hugging the image', 1 === preg_match( '#<a href="' . preg_quote( esc_url( get_permalink( $with_image ) ), '#' ) . '"[^>]*><img#', $html ) && 1 === preg_match( '#<img\b[^>]*></a>#', $html ), true );

		$no_alt = function ( $value, $object_id, $meta_key ) use ( $thumb ) {
			return $object_id === $thumb && '_wp_attachment_image_alt' === $meta_key ? [ '' ] : $value;
		};
		add_filter( 'get_post_metadata', $no_alt, 10, 3 );
		$html = sbw_render( Featured_Image::class, [ 'link_to' => 'post' ] );
		pp_check( 'an image with no alt text gives its link the post title as a name', false !== strpos( $html, 'aria-label="' . esc_attr( wp_strip_all_tags( get_the_title( $with_image ) ) ) . '"' ), true );
		$html = sbw_render( Featured_Image::class, [ 'link_to' => 'file', 'open_lightbox' => 'yes' ] );
		pp_check( 'and says a lightbox opens when it does', false !== strpos( $html, 'aria-label="Open image in lightbox: ' ), true );
		remove_filter( 'get_post_metadata', $no_alt, 10 );

		$html = sbw_render( Featured_Image::class, [ 'link_to' => 'file', 'open_lightbox' => 'yes' ] );
		pp_check( 'media file link opens the full image in the lightbox', false !== strpos( $html, 'href="' . esc_url( wp_get_attachment_image_url( $thumb, 'full' ) ) . '"' ) && false !== strpos( $html, 'data-elementor-open-lightbox="yes"' ), true );

		$with_caption = function ( $caption, $id ) use ( $thumb ) {
			return $id === $thumb ? 'A <strong>caption</strong><script>x</script>' : $caption;
		};
		add_filter( 'wp_get_attachment_caption', $with_caption, 10, 2 );
		$html = sbw_render( Featured_Image::class, [ 'caption' => 'attachment' ] );
		remove_filter( 'wp_get_attachment_caption', $with_caption, 10 );
		pp_check( 'caption in a figure', false !== strpos( $html, '<figure class="pp-featured-image">' ) && false !== strpos( $html, '<figcaption class="pp-featured-image-caption">A <strong>caption</strong>' ), true );
		pp_check( 'caption escaped', false === strpos( $html, '<script' ), true );

		sbw_show( $no_image );
		$html = sbw_render( Featured_Image::class );
		pp_check( 'a post with no featured image: nothing on the site', false === strpos( $html, 'pp-featured-image' ), true );
		$html = sbw_render( Featured_Image::class, [ 'fallback_image' => [ 'id' => $thumb, 'url' => '' ] ] );
		pp_check( 'unless a fallback image is chosen', false !== strpos( $html, 'wp-image-' . $thumb ), true );
		$html = sbw_render( Featured_Image::class, [ 'fallback_image' => [ 'id' => $no_image->ID, 'url' => '' ] ] );
		pp_check( 'a fallback that is not an image is ignored', false === strpos( $html, 'pp-featured-image' ), true );
	}

	echo "\nPost Info\n";
	sbw_show( $first );
	$item = function ( $settings ) {
		return array_merge( [ '_id' => substr( md5( wp_json_encode( $settings ) ), 0, 7 ), 'link' => 'yes', 'show_icon' => 'default' ], $settings );
	};

	$html = sbw_render( Post_Info::class, [ 'items' => [ $item( [ 'type' => 'author' ] ), $item( [ 'type' => 'date' ] ) ] ] );
	pp_check( 'a list, inline by default', false !== strpos( $html, '<ul class="pp-post-info pp-post-info--inline">' ), true );
	pp_check( 'author linked to their posts', false !== strpos( $html, '<a href="' . esc_url( get_author_posts_url( $first->post_author ) ) . '">' . esc_html( get_the_author_meta( 'display_name', $first->post_author ) ) . '</a>' ), true );
	pp_check( 'date in a time element with a machine date', false !== strpos( $html, '<time datetime="' . esc_attr( get_the_date( 'c', $first ) ) . '">' . esc_html( get_the_date( '', $first ) ) . '</time>' ), true );
	pp_check( 'date linked to its day', false !== strpos( $html, esc_url( get_day_link( get_the_date( 'Y', $first ), get_the_date( 'm', $first ), get_the_date( 'd', $first ) ) ) ), true );
	pp_check( 'icons hidden from screen readers', 2 === substr_count( $html, '<span class="pp-post-info-icon" aria-hidden="true">' ), true );

	$html = sbw_render( Post_Info::class, [ 'layout' => 'stacked', 'items' => [ $item( [ 'type' => 'author', 'link' => '', 'show_icon' => 'none', 'show_avatar' => 'yes', 'before' => '<b>By</b>' ] ) ] ] );
	pp_check( 'stacked layout', false !== strpos( $html, 'pp-post-info--stacked' ), true );
	pp_check( 'link and icon can be turned off', false === strpos( $html, '<a ' ) && false === strpos( $html, 'pp-post-info-icon' ), true );
	pp_check( 'avatar is decorative, the name follows', 1 === preg_match( '#<img[^>]+alt=\'\'[^>]+pp-post-info-avatar|<img[^>]+pp-post-info-avatar[^>]+alt=\'\'#', $html ), true );
	pp_check( 'text before is escaped', false !== strpos( $html, '&lt;b&gt;By&lt;/b&gt;' ), true );
	$html = sbw_render( Post_Info::class, [ 'items' => [ $item( [ 'type' => 'author', 'show_avatar' => 'yes' ] ) ] ] );
	pp_check( 'the avatar takes the icon\'s place', false !== strpos( $html, 'pp-post-info-avatar' ) && false === strpos( $html, 'pp-post-info-icon' ), true );

	$html = sbw_render( Post_Info::class, [ 'items' => [ $item( [ 'type' => 'date', 'date_format' => 'custom', 'custom_date_format' => 'Y' ] ), $item( [ 'type' => 'modified', 'date_format' => 'human' ] ) ] ] );
	pp_check( 'custom date format', false !== strpos( $html, '>' . get_the_date( 'Y', $first ) . '</time>' ), true );
	pp_check( 'time ago', 1 === preg_match( '#<time datetime="[^"]+">[^<]+ ago</time>#', $html ), true );

	$cats = get_the_category( $first->ID );
	$html = sbw_render( Post_Info::class, [ 'items' => [ $item( [ 'type' => 'terms', 'taxonomy' => 'category', 'term_separator' => ' / ' ] ) ] ] );
	pp_check( 'terms linked to their archives', false !== strpos( $html, '<a href="' . esc_url( get_term_link( $cats[0] ) ) . '">' . esc_html( $cats[0]->name ) . '</a>' ), true );
	pp_check( 'with the chosen separator between them', count( $cats ) < 2 || false !== strpos( $html, '</a> / <a' ), true );
	$html = sbw_render( Post_Info::class, [ 'items' => [ $item( [ 'type' => 'terms', 'taxonomy' => 'product_cat' ] ) ] ] );
	pp_check( 'a taxonomy the post is not in shows nothing', false === strpos( $html, 'pp-post-info-item' ), true );

	$words = function () {
		return 450;
	};
	add_filter( 'powerpack_post_info_word_count', $words );
	$html = sbw_render( Post_Info::class, [ 'items' => [ $item( [ 'type' => 'reading_time', 'words_per_minute' => 200 ] ) ] ] );
	remove_filter( 'powerpack_post_info_word_count', $words );
	pp_check( 'reading time rounds up', false !== strpos( $html, '3 min read' ), true );

	$closed = function () {
		return false;
	};
	$none = function () {
		return 0;
	};
	add_filter( 'comments_open', $closed );
	add_filter( 'get_comments_number', $none );
	$html = sbw_render( Post_Info::class, [ 'items' => [ $item( [ 'type' => 'comments' ] ), $item( [ 'type' => 'author' ] ) ] ] );
	remove_filter( 'comments_open', $closed );
	pp_check( 'no "No comments" where comments are closed', false === strpos( $html, 'pp-post-info-item--comments' ) && false !== strpos( $html, 'pp-post-info-item--author' ), true );
	$html = sbw_render( Post_Info::class, [ 'items' => [ $item( [ 'type' => 'comments' ] ) ] ] );
	remove_filter( 'get_comments_number', $none );
	pp_check( 'but says so where they are open', false !== strpos( $html, 'No comments' ), true );

	$html = sbw_render( Post_Info::class, [ 'items' => [ $item( [ 'type' => 'custom', 'custom_text' => 'Hi <em>there</em><script>x</script>', 'custom_url' => [ 'url' => 'https://example.com/y' ] ] ) ] ] );
	pp_check( 'custom text, linked and escaped', false !== strpos( $html, 'href="https://example.com/y"' ) && false !== strpos( $html, 'Hi <em>there</em>' ) && false === strpos( $html, '<script' ), true );

	$html = sbw_render( Post_Info::class, [ 'items' => [ $item( [ 'type' => 'terms', 'taxonomy' => 'product_cat' ] ) ] ] );
	pp_check( 'nothing to show: no empty list on the site', false === strpos( $html, '<ul' ), true );

	sbw_show( null );
	pp_check( 'no post: nothing on the site', false === strpos( sbw_render( Post_Info::class, [ 'items' => [ $item( [ 'type' => 'author' ] ) ] ] ), '<ul' ), true );

	echo "\nPost Content\n";
	$elementor = \Elementor\Plugin::$instance;
	$pc_name   = ( new ReflectionClass( Post_Content::class ) )->newInstanceWithoutConstructor()->get_name();

	// Registered so Elementor can render it inside another post's Elementor content.
	if ( ! $elementor->widgets_manager->get_widget_types( $pc_name ) ) {
		$elementor->widgets_manager->register( new Post_Content() );
	}

	$classic = wp_insert_post( [
		'post_title'   => 'SBW classic',
		'post_status'  => 'publish',
		'post_content' => "First paragraph.\n\nSecond paragraph.<!--nextpage-->Page two.",
	] );
	$created[] = $classic;

	$marker = function ( $content ) {
		return $content . '<!-- the_content ran -->';
	};
	add_filter( 'the_content', $marker );
	sbw_show( get_post( $classic ) );
	$html = sbw_render( Post_Content::class );
	remove_filter( 'the_content', $marker );
	pp_check( 'the post\'s content, through the_content', false !== strpos( $html, '<div class="pp-post-content"><p>First paragraph.</p>' ) && false !== strpos( $html, '<!-- the_content ran -->' ), true );
	pp_check( 'only its first page', false === strpos( $html, 'Page two.' ), true );
	pp_check( 'links to its other pages, in a named nav', false !== strpos( $html, '<nav class="pp-post-content-pages" aria-label="Post pages">' ) && false !== strpos( $html, 'aria-current="page"' ), true );

	$locked = wp_insert_post( [
		'post_title'    => 'SBW locked',
		'post_status'   => 'publish',
		'post_password' => 'secret',
		'post_content'  => 'Hidden words.',
	] );
	$created[] = $locked;
	sbw_show( get_post( $locked ) );
	$html = sbw_render( Post_Content::class );
	pp_check( 'a password protected post shows the password form, not its content', false !== strpos( $html, 'post-password-form' ) && false === strpos( $html, 'Hidden words.' ), true );

	$built = function ( $title, $data ) use ( &$created ) {
		$id        = wp_insert_post( [ 'post_title' => $title, 'post_status' => 'publish', 'post_content' => 'Classic fallback text.' ] );
		$created[] = $id;
		update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		update_post_meta( $id, '_elementor_version', ELEMENTOR_VERSION );
		update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( $data ) ) );

		return get_post( $id );
	};
	$heading = [ 'id' => 'b1c2d3e', 'elType' => 'widget', 'widgetType' => 'heading', 'settings' => [ 'title' => 'Built with Elementor' ], 'elements' => [] ];
	$section = function ( $widgets ) {
		return [ [ 'id' => 'a1b2c3e', 'elType' => 'container', 'settings' => [], 'elements' => $widgets ] ];
	};

	$elementor_post = $built( 'SBW built', $section( [ $heading ] ) );
	sbw_show( $elementor_post );
	$html = sbw_render( Post_Content::class );
	pp_check( 'a post built with Elementor shows its Elementor content', false !== strpos( $html, 'Built with Elementor' ) && false === strpos( $html, 'Classic fallback text.' ), true );
	pp_check( 'once', substr_count( $html, 'data-elementor-id="' . $elementor_post->ID . '"' ), 1 );

	$self_post = $built( 'SBW self', $section( [ $heading, [ 'id' => 'c1d2e3f', 'elType' => 'widget', 'widgetType' => $pc_name, 'settings' => [], 'elements' => [] ] ] ) );
	sbw_show( $self_post );
	$html = sbw_render( Post_Content::class );
	pp_check( 'a post whose content holds Post Content prints once, not forever', substr_count( $html, 'Built with Elementor' ), 1 );

	$elementor->documents->switch_to_document( $elementor->documents->get( $self_post->ID ) );
	$html = sbw_render( Post_Content::class );
	$elementor->documents->restore_document();
	pp_check( 'on the page it would show, it shows nothing', false === strpos( $html, 'pp-post-content' ), true );

	sbw_show( null );
	pp_check( 'no post: nothing on the site', false === strpos( sbw_render( Post_Content::class ), 'pp-post-content' ), true );

	echo "\nArchive Title\n";
	$archive = function ( $args ) {
		$GLOBALS['wp_the_query'] = new WP_Query( $args );
		$GLOBALS['wp_query']     = $GLOBALS['wp_the_query'];
	};
	$cat = get_the_category( $first->ID )[0];

	$archive( [ 'cat' => $cat->term_id ] );
	$html = sbw_render( Archive_Title::class );
	pp_check( 'category archive: its name after a prefix you can style', false !== strpos( $html, '<h1 class="pp-archive-title"><span class="pp-archive-title-prefix">Category:</span> ' . esc_html( $cat->name ) . '</h1>' ), true );
	$html = sbw_render( Archive_Title::class, [ 'show_prefix' => '', 'html_tag' => 'h2' ] );
	pp_check( 'prefix can be turned off', false !== strpos( $html, '<h2 class="pp-archive-title">' . esc_html( $cat->name ) . '</h2>' ), true );

	$topic = function () {
		return 'Topic:';
	};
	add_filter( 'get_the_archive_title_prefix', $topic );
	$html = sbw_render( Archive_Title::class );
	remove_filter( 'get_the_archive_title_prefix', $topic );
	pp_check( 'a prefix changed by a filter is kept', false !== strpos( $html, '<span class="pp-archive-title-prefix">Topic:</span>' ), true );

	$archive( [ 'author' => (int) $first->post_author ] );
	pp_check( 'author archive', false !== strpos( sbw_render( Archive_Title::class ), 'Author:</span> ' . esc_html( get_the_author_meta( 'display_name', $first->post_author ) ) ), true );

	$archive( [ 's' => '<b>x</b>' ] );
	$html = sbw_render( Archive_Title::class );
	pp_check( 'search results say what was searched for, escaped', false !== strpos( $html, 'Search results for: <span class="pp-archive-title-query">&lt;b&gt;x&lt;/b&gt;</span>' ), true );
	$html = sbw_render( Archive_Title::class, [ 'search_title' => 'Found <i>{query}</i>' ] );
	pp_check( 'in your own words, also escaped', false !== strpos( $html, 'Found &lt;i&gt;<span class="pp-archive-title-query">' ), true );

	$archive( [ 'post_type' => 'post' ] );
	$blog = (int) get_option( 'page_for_posts' );
	pp_check( 'the blog page by its name, not "Archives"', false !== strpos( sbw_render( Archive_Title::class ), '<h1 class="pp-archive-title">' . ( $blog ? esc_html( get_the_title( $blog ) ) : 'Latest Posts' ) . '</h1>' ), true );

	sbw_show( $first );
	pp_check( 'a single post: nothing on the site', false === strpos( sbw_render( Archive_Title::class ), 'pp-archive-title' ), true );

	echo "\nArchive Description\n";
	$described = wp_insert_term( 'SBW described', 'category', [ 'description' => "A <a href=\"https://example.com\">linked</a> description.<script>x</script>\n\nSecond paragraph." ] );
	$bare      = wp_insert_term( 'SBW bare', 'category' );

	try {
		$archive( [ 'cat' => $described['term_id'] ] );
		$html = sbw_render( Archive_Description::class );
		pp_check( 'a category\'s description, in paragraphs', false !== strpos( $html, '<div class="pp-archive-description"><p>A <a href="https://example.com">linked</a> description.' ) && false !== strpos( $html, '<p>Second paragraph.</p>' ), true );
		pp_check( 'escaped', false === strpos( $html, '<script' ), true );

		$archive( [ 'cat' => $bare['term_id'] ] );
		pp_check( 'a category with none: nothing on the site', false === strpos( sbw_render( Archive_Description::class ), 'pp-archive-description' ), true );

		$bio = function ( $value, $user_id ) use ( $first ) {
			return (int) $user_id === (int) $first->post_author ? "Writes things.\n\nAnd more." : $value;
		};
		add_filter( 'get_the_author_description', $bio, 10, 2 );
		$archive( [ 'author' => (int) $first->post_author ] );
		$html = sbw_render( Archive_Description::class );
		remove_filter( 'get_the_author_description', $bio, 10 );
		pp_check( 'an author\'s biography, given paragraphs', false !== strpos( $html, '<p>Writes things.</p>' ) && false !== strpos( $html, '<p>And more.</p>' ), true );

		$archive( [ 's' => 'hello' ] );
		pp_check( 'search results: nothing', false === strpos( sbw_render( Archive_Description::class ), 'pp-archive-description' ), true );
	} finally {
		wp_delete_term( $described['term_id'], 'category' );
		wp_delete_term( $bare['term_id'], 'category' );
	}

	echo "\nSwitched on with a Site Builder template\n";
	$without = array_values( array_diff( (array) $saved_modules, [ 'pp-post-title' ] ) );

	if ( ! is_array( $saved_modules ) || ! $without ) {
		pp_note( 'widget list', 'this site has no saved widget list; switching on skipped' );
	} else {
		foreach ( [ 'header' => true, 'single' => true, 'cart' => false ] as $type => $expected ) {
			if ( ! SB::get_type_definition( $type ) ) {
				continue;
			}

			update_option( 'pp_elementor_modules', $without );

			$request = new WP_REST_Request( 'POST' );
			$request->set_param( 'type', $type );
			$request->set_param( 'title', 'SBW ' . $type );
			$response = Rest::create_template( $request );

			if ( ! is_wp_error( $response ) ) {
				$created[] = $response->get_data()['id'];
			}

			pp_check( "creating a $type template " . ( $expected ? 'switches Post Title on' : 'leaves it alone' ), in_array( 'pp-post-title', (array) get_option( 'pp_elementor_modules' ), true ), $expected );
		}
	}
} finally {
	foreach ( $created as $id ) {
		wp_delete_post( $id, true );
	}

	update_option( 'pp_elementor_modules', $saved_modules );
	SB::rebuild_index();
	wp_reset_postdata();
}

pp_summary();
