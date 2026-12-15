<?php
/**
 * Front-end styles, scripts, fonts and security headers.
 *
 * @package Moyasys
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'moyasys', MOY_URI . '/assets/css/main.css', array(), MOY_VERSION );
		wp_enqueue_script( 'moyasys', MOY_URI . '/assets/js/main.js', array(), MOY_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_add_inline_script(
			'moyasys',
			'window.SITE=' . wp_json_encode(
				array(
					'ga4'       => (string) moy_opt( 'ga4' ),
					'turnstile' => (string) moy_opt( 'turnstile_site' ),
					'formUrl'   => esc_url_raw( rest_url( 'moyasys/v1/inquiry' ) ),
				)
			) . ';',
			'before'
		);
	}
);

add_action(
	'wp_head',
	function () {
		$fonts = moy_is_rtl() ? array( 'plex-arabic-400', 'plex-arabic-700' ) : array( 'inter-400', 'inter-600' );
		foreach ( $fonts as $f ) {
			echo '<link rel="preload" href="' . esc_url( MOY_URI . '/assets/fonts/' . $f . '.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
		}
		echo '<meta name="theme-color" content="#062848">' . "\n";
		if ( ! has_site_icon() ) {
			echo '<link rel="icon" href="' . esc_url( MOY_URI . '/assets/img/favicon.svg' ) . '" type="image/svg+xml">' . "\n";
			echo '<link rel="apple-touch-icon" href="' . esc_url( MOY_URI . '/assets/img/apple-touch-icon.png' ) . '">' . "\n";
		}
	},
	1
);

// Security headers for public pages (the web server may also set these; duplicates are harmless).
add_action(
	'send_headers',
	function () {
		if ( is_admin() ) {
			return;
		}
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		header( 'Permissions-Policy: camera=(), microphone=(), geolocation=()' );
	}
);
