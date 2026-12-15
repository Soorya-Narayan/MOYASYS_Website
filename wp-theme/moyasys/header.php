<?php
/**
 * Site header.
 *
 * @package Moyasys
 */

defined( 'ABSPATH' ) || exit;
$moy_cur = moy_current_nav();
?><!doctype html>
<html <?php language_attributes(); ?> class="no-js">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php echo esc_html( moy_t( 'skip' ) ); ?></a>
<header class="site-header">
	<div class="container header-inner">
		<?php moy_brand(); ?>
		<nav class="main-nav" id="main-nav" aria-label="<?php echo esc_attr( moy_t( 'menu' ) ); ?>">
			<ul>
				<?php foreach ( moy_nav_items() as $moy_item ) : ?>
					<?php $moy_href = 'contact/' === $moy_item[2] ? moy_contact_url() : moy_url( $moy_item[2] ); ?>
					<li><a href="<?php echo esc_url( $moy_href ); ?>"<?php echo $moy_cur === $moy_item[0] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $moy_item[1] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>
		<div class="header-tools">
			<a class="lang-switch" href="<?php echo esc_url( moy_switch_url() ); ?>" hreflang="<?php echo esc_attr( moy_other_lang() ); ?>" lang="<?php echo esc_attr( moy_other_lang() ); ?>" aria-label="<?php echo esc_attr( moy_t( 'other_label_aria' ) ); ?>"><?php echo esc_html( moy_t( 'other_label' ) ); ?></a>
			<a class="btn btn-primary btn-sm" href="<?php echo esc_url( moy_contact_url( 'type=quote' ) ); ?>"><?php echo esc_html( moy_t( 'quote_btn' ) ); ?></a>
		</div>
		<button class="nav-toggle" type="button" aria-controls="main-nav" aria-expanded="false" aria-label="<?php echo esc_attr( moy_t( 'menu' ) ); ?>"><?php echo moy_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	</div>
</header>
