<?php
/**
 * Fallback template. The site has no blog in Phase 1, so this simply shows the page content.
 *
 * @package Moyasys
 */

defined( 'ABSPATH' ) || exit;
if ( is_page() ) {
	require __DIR__ . '/page.php';
	return;
}
get_header();
echo '<main id="main" class="section"><div class="container prose">';
while ( have_posts() ) {
	the_post();
	echo '<h1>' . esc_html( get_the_title() ) . '</h1>';
	the_content();
}
echo '</div></main>';
get_footer();
