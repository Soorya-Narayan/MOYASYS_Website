<?php
/**
 * Moyasys Controls theme bootstrap.
 *
 * Structure:
 *   inc/strings.php       interface labels (EN/AR)
 *   inc/lang.php          /en/ and /ar/ routing, current language, URL helpers
 *   inc/settings.php      Settings → Moyasys (contact details, keys, email)
 *   inc/post-types.php    Solutions, Industries, Inquiries
 *   inc/fields.php        bilingual field schemas, getters and admin meta boxes
 *   inc/template-tags.php output helpers used by templates
 *   inc/seo.php           titles, meta, hreflang, Open Graph, JSON-LD, sitemap
 *   inc/assets.php        styles, scripts, fonts, security headers
 *   inc/form.php          inquiry REST endpoint, spam checks, SMTP email
 *   inc/inquiries-admin.php  inquiries list, detail view, CSV export
 *   inc/setup.php         one-click default content installer
 *   inc/cleanup.php       removes WordPress extras not used by this site
 *
 * @package Moyasys
 */

defined( 'ABSPATH' ) || exit;

define( 'MOY_VERSION', '1.0.10' );
define( 'MOY_DIR', get_template_directory() );
define( 'MOY_URI', get_template_directory_uri() );

foreach ( array( 'strings', 'lang', 'settings', 'post-types', 'fields', 'template-tags', 'seo', 'assets', 'form', 'inquiries-admin', 'setup', 'cleanup' ) as $moy_file ) {
	require_once MOY_DIR . '/inc/' . $moy_file . '.php';
}

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'custom-logo', array( 'height' => 88, 'width' => 300, 'flex-width' => true, 'flex-height' => true ) );
		add_theme_support( 'html5', array( 'script', 'style', 'gallery', 'caption' ) );
		add_image_size( 'moy-hero', 1920, 1080, true );
		add_image_size( 'moy-card', 1280, 720, true );
		add_image_size( 'moy-circle', 600, 600, true );
	}
);
