<?php
/**
 * A page rendered from a Site Builder template.
 *
 * Used for the content templates. What goes in the middle, and in which
 * layout, is set by the renderer that took the request: see
 * PP_Site_Builder_Render::set_page(). The same file as PowerPack Pro's.
 *
 * The classic theme branches match Elementor's own Full Width and Canvas
 * page templates.
 *
 * @package PowerPack Lite for Elementor
 * @since 3.3.0
 */

use PowerpackElementsLite\Classes\PP_Site_Builder_Render as Render;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$pp_page = Render::page();

if ( ! $pp_page ) {
	return;
}

$pp_layout = $pp_page['layout'];

/*
 * Canvas, and any layout on a block theme, print the document themselves:
 * the first has no theme around it at all, and a block theme has no
 * header.php or footer.php to call.
 */
if ( 'canvas' === $pp_layout || Render::is_block_theme() ) {
	if ( 'canvas' === $pp_layout ) {
		\Elementor\Plugin::$instance->frontend->add_body_class( 'elementor-template-canvas' );
	}
	?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<?php if ( ! current_theme_supports( 'title-tag' ) ) : ?>
		<title><?php echo esc_html( wp_get_document_title() ); ?></title>
	<?php endif; ?>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
	<?php
	wp_body_open();

	if ( 'canvas' === $pp_layout ) {
		do_action( 'elementor/page_templates/canvas/before_content' );
		Render::print_main();
		do_action( 'elementor/page_templates/canvas/after_content' );
	} else {
		echo '<div class="wp-site-blocks">';
		block_template_part( 'header' );
		Render::print_main( true );
		block_template_part( 'footer' );
		echo '</div>';
	}

	wp_footer();
	?>
</body>
</html>
	<?php
	return;
}

if ( 'full_width' === $pp_layout ) {
	\Elementor\Plugin::$instance->frontend->add_body_class( 'elementor-template-full-width' );
}

get_header( $pp_page['header'] );

if ( 'full_width' === $pp_layout ) {
	do_action( 'elementor/page_templates/header-footer/before_content' );
}

Render::print_main();

if ( 'full_width' === $pp_layout ) {
	do_action( 'elementor/page_templates/header-footer/after_content' );
}

get_footer( $pp_page['header'] );
