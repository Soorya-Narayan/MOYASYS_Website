<?php
/**
 * Standard page (used for Stage 2 pages such as About, Downloads, Privacy Policy).
 * English: WordPress title + content. Arabic: "Arabic version" box on the same page.
 *
 * @package Moyasys
 */

defined( 'ABSPATH' ) || exit;
get_header();
the_post();
$moy_id    = get_the_ID();
$moy_title = 'ar' === moy_lang() && moy_post_field( $moy_id, 'ar.title', 'ar' ) ? moy_post_field( $moy_id, 'ar.title', 'ar' ) : get_the_title();
$moy_body  = 'ar' === moy_lang() && moy_post_field( $moy_id, 'ar.content', 'ar' ) ? apply_filters( 'the_content', moy_post_field( $moy_id, 'ar.content', 'ar' ) ) : apply_filters( 'the_content', get_the_content() );
?>
<main id="main">
<section class="page-hero" style="<?php echo esc_attr( moy_bg_style( get_post_thumbnail_id(), 'hero-1', 'moy-hero' ) ); ?>">
	<div class="container">
		<nav class="breadcrumb" aria-label="Breadcrumb"><a href="<?php echo esc_url( moy_url() ); ?>"><?php echo esc_html( moy_t( 'crumb_home' ) ); ?></a> / <span aria-current="page"><?php echo esc_html( $moy_title ); ?></span></nav>
		<h1><?php echo esc_html( $moy_title ); ?></h1>
	</div>
</section>
<section class="section">
	<div class="container prose"><?php echo $moy_body; // phpcs:ignore -- filtered content. ?></div>
</section>
</main>
<?php
get_footer();
