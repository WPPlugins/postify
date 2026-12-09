<?php
/**
 * An archive page shown with a Postify layout (Settings › Archive Pages), in
 * a classic theme: the theme's header and footer around the layout.
 *
 * Block themes use the "Postify Archive" template instead, which can be
 * edited in the Site Editor. This file stays their fallback on WordPress
 * versions without plugin block templates.
 *
 * Override it by copying it to `postify/archive.php` in the theme.
 *
 * @package Postify
 */

use ThemeAtelier\Postify\Frontend\Helpers\PostifyArchives;

if (!defined('ABSPATH')) {
	exit;
}

// Rendered before the page's <head> so the stylesheets the layout enqueues
// print there rather than in the footer.
$postify_content = PostifyArchives::render_content();

if (function_exists('wp_is_block_theme') && wp_is_block_theme()) {
	$postify_header = do_blocks('<!-- wp:template-part {"slug":"header","tagName":"header"} /-->');
	$postify_footer = do_blocks('<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->');
	?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo('charset'); ?>" />
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks">
	<?php
	echo $postify_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered blocks of the theme's header.
	?>
	<main class="wp-block-group postify-archive-main">
		<?php echo $postify_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped as it was rendered. ?>
	</main>
	<?php
	echo $postify_footer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered blocks of the theme's footer.
	?>
</div>
<?php wp_footer(); ?>
</body>
</html>
	<?php
	return;
}

get_header();
?>
<main id="primary" class="site-main postify-archive-main">
	<?php echo $postify_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped as it was rendered. ?>
</main>
<?php
get_footer();
