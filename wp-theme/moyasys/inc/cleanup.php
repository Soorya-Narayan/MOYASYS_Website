<?php
/**
 * Removes WordPress features this site does not use (blog, comments, emojis, XML-RPC…),
 * which keeps the admin simple for the client and reduces attack surface.
 *
 * @package Moyasys
 */

defined( 'ABSPATH' ) || exit;

// Head clutter.
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
remove_action( 'admin_print_styles', 'print_emoji_styles' );
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'feed_links', 2 );
remove_action( 'wp_head', 'feed_links_extra', 3 );
remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
remove_action( 'wp_head', 'rest_output_link_wp_head' );
add_filter( 'the_generator', '__return_empty_string' );

// No block styles on the front end (the theme has its own CSS).
add_action(
	'wp_enqueue_scripts',
	function () {
		wp_dequeue_style( 'wp-block-library' );
		wp_dequeue_style( 'wp-block-library-theme' );
		wp_dequeue_style( 'classic-theme-styles' );
		wp_dequeue_style( 'global-styles' );
	},
	100
);

// XML-RPC off.
add_filter( 'xmlrpc_enabled', '__return_false' );

// Hide user list from the public REST API.
add_filter(
	'rest_endpoints',
	function ( $endpoints ) {
		if ( ! is_user_logged_in() ) {
			unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		}
		return $endpoints;
	}
);

// Comments off everywhere.
add_filter( 'comments_open', '__return_false', 20 );
add_filter( 'pings_open', '__return_false', 20 );
add_filter( 'comments_array', '__return_empty_array', 10 );

// Blog is not used in Phase 1: hide Posts and Comments from the admin menu.
add_action(
	'admin_menu',
	function () {
		remove_menu_page( 'edit.php' );
		remove_menu_page( 'edit-comments.php' );
	}
);
add_action(
	'admin_bar_menu',
	function ( $bar ) {
		$bar->remove_node( 'comments' );
		$bar->remove_node( 'new-post' );
	},
	100
);

// Author, date and attachment archives are not used: send them home.
add_action(
	'template_redirect',
	function () {
		if ( is_author() || is_date() || is_attachment() || is_search() || ( is_single() && 'post' === get_post_type() ) || is_category() || is_tag() ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	},
	2
);

// Simpler dashboard for the client.
add_action(
	'wp_dashboard_setup',
	function () {
		remove_meta_box( 'dashboard_primary', 'dashboard', 'side' );
		remove_meta_box( 'dashboard_quick_press', 'dashboard', 'side' );
		remove_meta_box( 'dashboard_activity', 'dashboard', 'normal' );
		wp_add_dashboard_widget(
			'moy_help',
			'Moyasys website: where to edit',
			function () {
				$links = array(
					'post.php?post=' . (int) get_option( 'page_on_front' ) . '&action=edit' => 'Home page texts and hero photos',
					'edit.php?post_type=moy_solution' => 'Solutions (cards on the Home page)',
					'edit.php?post_type=moy_industry' => 'Industries (circles on the Home page)',
					'edit.php?post_type=page'         => 'Pages (Contact page texts)',
					'edit.php?post_type=moy_inquiry'  => 'Inquiries received from the website',
					'options-general.php?page=moyasys' => 'Phone, WhatsApp, email, address, form email settings',
					'customize.php'                   => 'Logo and site icon',
				);
				echo '<ul>';
				foreach ( $links as $u => $l ) {
					echo '<li><a href="' . esc_url( admin_url( $u ) ) . '">' . esc_html( $l ) . '</a></li>';
				}
				echo '</ul><p>Every text has an English and an Arabic box side by side. Fill in both.</p>';
			}
		);
	}
);
