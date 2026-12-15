<?php
/**
 * Page not found.
 *
 * @package Moyasys
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main">
	<section class="notfound"><div class="container">
		<b>404</b>
		<h1><?php echo esc_html( moy_t( 'nf_h' ) ); ?></h1>
		<p><?php echo esc_html( moy_t( 'nf_p' ) ); ?></p>
		<a class="btn btn-primary" href="<?php echo esc_url( moy_url() ); ?>"><?php echo esc_html( moy_t( 'nf_btn' ) ); ?></a>
	</div></section>
</main>
<?php
get_footer();
