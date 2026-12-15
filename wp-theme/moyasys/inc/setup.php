<?php
/**
 * Appearance → Moyasys setup: one-click installer that creates the Home and Contact pages,
 * the Solutions and Industries, and fills every field (English + Arabic) with the approved
 * Phase 1 content from inc/default-content.json.
 * Also available from WP-CLI:  wp eval 'moy_install_defaults();'
 *
 * @package Moyasys
 */

defined( 'ABSPATH' ) || exit;

function moy_default_content() {
	$json = file_get_contents( MOY_DIR . '/inc/default-content.json' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	return json_decode( $json, true );
}

/** Finds a page by slug or creates it. */
function moy_ensure_page( $slug, $title, $template = '' ) {
	$page = get_page_by_path( $slug, OBJECT, 'page' );
	if ( ! $page ) {
		$id = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => $title,
				'post_name'   => $slug,
			)
		);
	} else {
		$id = $page->ID;
		if ( 'publish' !== $page->post_status ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
		}
	}
	if ( $template ) {
		update_post_meta( $id, '_wp_page_template', $template );
	}
	return (int) $id;
}

/** Merges default fields into a post's field array. Existing values are kept unless $overwrite. */
function moy_fill_fields( $post_id, $defaults, $overwrite ) {
	$cur = get_post_meta( $post_id, '_moy', true );
	$cur = is_array( $cur ) ? $cur : array();
	foreach ( $defaults as $k => $v ) {
		if ( $overwrite || ! isset( $cur[ $k ] ) || '' === $cur[ $k ] ) {
			$cur[ $k ] = $v;
		}
	}
	update_post_meta( $post_id, '_moy', $cur );
}

/** Installs the default content. Returns a list of what was done. */
function moy_install_defaults( $overwrite = false, $remove_samples = true ) {
	$data = moy_default_content();
	$log  = array();

	// Pages.
	$home    = moy_ensure_page( 'home', 'Home' );
	$contact = moy_ensure_page( 'contact', 'Contact Us', 'templates/contact.php' );
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $home );
	moy_fill_fields( $home, $data['front'], $overwrite );
	moy_fill_fields( $contact, $data['contact'], $overwrite );
	$log[] = 'Home and Contact pages ready (Home is the front page).';

	// Solutions and industries.
	foreach ( array( 'moy_solution' => 'solutions', 'moy_industry' => 'industries' ) as $type => $key ) {
		$created = 0;
		foreach ( $data[ $key ] as $item ) {
			$existing = get_page_by_path( $item['slug'], OBJECT, $type );
			if ( $existing && ! $overwrite ) {
				continue;
			}
			$args = array(
				'post_type'   => $type,
				'post_status' => 'publish',
				'post_title'  => $item['title']['en'],
				'post_name'   => $item['slug'],
				'menu_order'  => $item['order'],
			);
			if ( $existing ) {
				$args['ID'] = $existing->ID;
			}
			$id     = wp_insert_post( $args );
			$fields = array(
				'main.title.ar' => $item['title']['ar'],
				'main.desc.en'  => $item['desc']['en'],
				'main.desc.ar'  => $item['desc']['ar'],
				'main.art'      => $item['art'],
			);
			if ( isset( $item['tech'] ) ) {
				$fields += array(
					'main.tech.en'    => $item['tech']['en'],
					'main.tech.ar'    => $item['tech']['ar'],
					'main.markets.en' => $item['markets']['en'],
					'main.markets.ar' => $item['markets']['ar'],
				);
			}
			moy_fill_fields( $id, $fields, true );
			++$created;
		}
		$log[] = sprintf( '%s: %d added or updated.', ucfirst( $key ), $created );
	}

	// Settings: fill empty values only (never overwrite real contact details or passwords).
	$opts = (array) get_option( 'moy_settings', array() );
	foreach ( $data['settings'] as $k => $v ) {
		if ( ! isset( $opts[ $k ] ) || '' === $opts[ $k ] ) {
			$opts[ $k ] = $v;
		}
	}
	update_option( 'moy_settings', $opts );
	$log[] = 'Settings filled where empty (Settings → Moyasys).';

	if ( $remove_samples ) {
		foreach ( array( array( 'hello-world', 'post' ), array( 'sample-page', 'page' ), array( 'privacy-policy', 'page' ) ) as $s ) {
			$p = get_page_by_path( $s[0], OBJECT, $s[1] );
			if ( $p && 'draft' !== $p->post_status && $p->ID !== $home && $p->ID !== $contact ) {
				wp_trash_post( $p->ID );
			}
		}
		$log[] = 'WordPress sample content moved to Trash.';
	}

	update_option( 'permalink_structure', '/%postname%/' );
	update_option( 'blogdescription', 'Industrial automation, control systems and monitoring solutions' );
	update_option( 'default_comment_status', 'closed' );
	update_option( 'show_avatars', 0 );
	flush_rewrite_rules();
	$log[] = 'Permalinks set and rebuilt.';
	update_option( 'moy_setup_done', MOY_VERSION );
	return $log;
}

add_action(
	'admin_menu',
	function () {
		add_theme_page( 'Moyasys setup', 'Moyasys setup', 'manage_options', 'moyasys-setup', 'moy_setup_page' );
	}
);

function moy_setup_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	echo '<div class="wrap"><h1>Moyasys setup</h1>';
	$log = get_transient( 'moy_setup_log' );
	if ( $log ) {
		delete_transient( 'moy_setup_log' );
		echo '<div class="notice notice-success"><p><strong>Done.</strong></p><ul style="list-style:disc;margin-left:20px">';
		foreach ( $log as $l ) {
			echo '<li>' . esc_html( $l ) . '</li>';
		}
		echo '</ul><p><a class="button button-primary" href="' . esc_url( home_url( '/en/' ) ) . '" target="_blank">View English site</a> <a class="button" href="' . esc_url( home_url( '/ar/' ) ) . '" target="_blank">View Arabic site</a></p></div>';
	}
	echo '<p>Creates the Home and Contact pages, the 6 Solutions and 6 Industries, and fills all English and Arabic text with the approved Phase 1 content. Safe to run again: existing text is kept unless you tick "Overwrite".</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'moy_setup' );
	echo '<input type="hidden" name="action" value="moy_setup">';
	echo '<p><label><input type="checkbox" name="overwrite" value="1"> Overwrite text that has already been edited (resets pages, solutions and industries to the defaults)</label></p>';
	echo '<p><label><input type="checkbox" name="samples" value="1" checked> Move WordPress sample post and pages to Trash</label></p>';
	submit_button( 'Install default content' );
	echo '</form>';
	echo '<h2>After installing</h2><ol style="list-style:decimal;margin-left:20px">'
		. '<li>Settings → Moyasys: enter the real phone, WhatsApp, email, address and the form email settings.</li>'
		. '<li>Appearance → Customize → Site Identity: upload the logo (and a white version for the footer) and the site icon.</li>'
		. '<li>Pages → Home: replace texts and add hero photos. Solutions / Industries: add featured images.</li>'
		. '<li>Settings → Moyasys → Send test email, then submit the form on the Contact page once.</li></ol></div>';
}

add_action(
	'admin_post_moy_setup',
	function () {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'moy_setup' ) ) {
			wp_die( 'Not allowed' );
		}
		$log = moy_install_defaults( ! empty( $_POST['overwrite'] ), ! empty( $_POST['samples'] ) );
		set_transient( 'moy_setup_log', $log, 120 );
		wp_safe_redirect( admin_url( 'themes.php?page=moyasys-setup' ) );
		exit;
	}
);

// Reminder until setup has been run.
add_action(
	'admin_notices',
	function () {
		if ( get_option( 'moy_setup_done' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( $screen && 'appearance_page_moyasys-setup' === $screen->id ) {
			return;
		}
		echo '<div class="notice notice-info"><p><strong>Moyasys theme:</strong> install the website content in one click. <a class="button button-primary" href="' . esc_url( admin_url( 'themes.php?page=moyasys-setup' ) ) . '">Open Moyasys setup</a></p></div>';
	}
);
