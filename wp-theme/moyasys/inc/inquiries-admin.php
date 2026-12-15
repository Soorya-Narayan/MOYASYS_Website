<?php
/**
 * Inquiries in the admin: list columns, read-only detail view, "handled" status, CSV export.
 *
 * @package Moyasys
 */

defined( 'ABSPATH' ) || exit;

function moy_inq( $post_id ) {
	$d = get_post_meta( $post_id, '_moy_inq', true );
	return is_array( $d ) ? $d : array();
}

add_filter(
	'manage_moy_inquiry_posts_columns',
	function () {
		return array(
			'cb'          => '<input type="checkbox">',
			'title'       => 'Inquiry',
			'moy_type'    => 'Type',
			'moy_contact' => 'Contact',
			'moy_country' => 'Country',
			'moy_status'  => 'Status',
			'date'        => 'Received',
		);
	}
);

add_action(
	'manage_moy_inquiry_posts_custom_column',
	function ( $col, $id ) {
		$d = moy_inq( $id );
		switch ( $col ) {
			case 'moy_type':
				echo esc_html( MOY_INQ_TYPES[ $d['type'] ?? '' ] ?? '' );
				if ( ! empty( $d['area_txt'] ) ) {
					echo '<br><small>' . esc_html( $d['area_txt'] ) . '</small>';
				}
				break;
			case 'moy_contact':
				echo '<a href="mailto:' . esc_attr( $d['email'] ?? '' ) . '">' . esc_html( $d['email'] ?? '' ) . '</a><br>' . esc_html( $d['phone'] ?? '' );
				break;
			case 'moy_country':
				echo esc_html( $d['country'] ?? '' );
				break;
			case 'moy_status':
				$handled = get_post_meta( $id, '_moy_handled', true );
				echo $handled ? '<span style="color:#008a20">Handled</span>' : '<strong>New</strong>';
				if ( 'failed' === ( $d['mail'] ?? '' ) ) {
					echo '<br><span style="color:#b32d2e">Email not delivered: saved here only</span>';
				}
				break;
		}
	},
	10,
	2
);

// Replace the title/editor screen with a read-only summary.
add_action(
	'add_meta_boxes_moy_inquiry',
	function () {
		remove_meta_box( 'submitdiv', 'moy_inquiry', 'side' );
		remove_meta_box( 'slugdiv', 'moy_inquiry', 'normal' );
		add_meta_box( 'moy_inq_view', 'Inquiry details', 'moy_inquiry_view', 'moy_inquiry', 'normal', 'high' );
		add_meta_box( 'moy_inq_status', 'Status', 'moy_inquiry_status_box', 'moy_inquiry', 'side', 'high' );
	}
);
add_action(
	'admin_head-post.php',
	function () {
		if ( 'moy_inquiry' === get_post_type() ) {
			echo '<style>#titlediv,#post-body-content .page-title-action{display:none}</style>';
		}
	}
);

function moy_inquiry_view( $post ) {
	$d = moy_inq( $post->ID );
	if ( ! $d ) {
		echo '<p>No data.</p>';
		return;
	}
	echo '<table class="moy-inq-table">';
	foreach ( moy_inquiry_rows( $d ) as $k => $v ) {
		echo '<tr><th>' . esc_html( $k ) . '</th><td>' . esc_html( $v ) . '</td></tr>';
	}
	echo '<tr><th>Received</th><td>' . esc_html( get_the_date( 'd M Y, H:i', $post ) ) . '</td></tr>';
	echo '<tr><th>Email to team</th><td>' . esc_html( ucfirst( $d['mail'] ?? '' ) ) . ( ! empty( $d['mailer'] ) ? ' – ' . esc_html( $d['mailer'] ) : '' ) . '</td></tr>';
	echo '</table><h3>Message</h3><div class="moy-inq-msg" dir="auto">' . esc_html( $d['message'] ?? '' ) . '</div>';
	$subject = rawurlencode( 'Re: your inquiry ' . ( $d['ref'] ?? '' ) . ' – Moyasys Controls' );
	echo '<p><a class="button button-primary" href="mailto:' . esc_attr( $d['email'] ?? '' ) . '?subject=' . esc_attr( $subject ) . '">Reply by email</a> ';
	$wa = preg_replace( '/\D+/', '', $d['phone'] ?? '' );
	if ( $wa ) {
		echo '<a class="button" target="_blank" rel="noopener" href="https://wa.me/' . esc_attr( $wa ) . '">Open WhatsApp</a>';
	}
	echo '</p>';
}

function moy_inquiry_status_box( $post ) {
	wp_nonce_field( 'moy_inq_status', 'moy_inq_status_nonce' );
	$h = get_post_meta( $post->ID, '_moy_handled', true );
	echo '<label><input type="checkbox" name="moy_handled" value="1" ' . checked( $h, '1', false ) . '> Handled</label>';
	echo '<p class="description">Tick when someone has replied.</p>';
	submit_button( 'Save', 'primary', 'save', false );
	echo ' <a class="submitdelete" style="color:#b32d2e;margin-left:8px" href="' . esc_url( get_delete_post_link( $post->ID ) ) . '">Move to Trash</a>';
}

add_action(
	'save_post_moy_inquiry',
	function ( $post_id ) {
		if ( ! isset( $_POST['moy_inq_status_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['moy_inq_status_nonce'] ) ), 'moy_inq_status' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( empty( $_POST['moy_handled'] ) ) {
			delete_post_meta( $post_id, '_moy_handled' );
		} else {
			update_post_meta( $post_id, '_moy_handled', '1' );
		}
	}
);

// "Export CSV" button above the list.
add_action(
	'manage_posts_extra_tablenav',
	function ( $which ) {
		if ( 'top' === $which && 'moy_inquiry' === get_current_screen()->post_type ) {
			$url = wp_nonce_url( admin_url( 'admin-post.php?action=moy_export_inquiries' ), 'moy_export' );
			echo '<div class="alignleft actions"><a class="button" href="' . esc_url( $url ) . '">Export all to Excel (CSV)</a></div>';
		}
	}
);

add_action(
	'admin_post_moy_export_inquiries',
	function () {
		if ( ! current_user_can( 'edit_posts' ) || ! check_admin_referer( 'moy_export' ) ) {
			wp_die( 'Not allowed' );
		}
		$ids = get_posts( array( 'post_type' => 'moy_inquiry', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids' ) );
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename=moyasys-inquiries-' . gmdate( 'Y-m-d' ) . '.csv' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // UTF-8 BOM so Excel shows Arabic correctly.
		fputcsv( $out, array( 'Received', 'Reference', 'Type', 'Solution area', 'Name', 'Company', 'Email', 'Phone', 'Country', 'Language', 'Message', 'Status' ) );
		foreach ( $ids as $id ) {
			$d = moy_inq( $id );
			$row = array(
				get_the_date( 'Y-m-d H:i', $id ),
				$d['ref'] ?? '',
				MOY_INQ_TYPES[ $d['type'] ?? '' ] ?? '',
				$d['area_txt'] ?? '',
				$d['name'] ?? '',
				$d['company'] ?? '',
				$d['email'] ?? '',
				$d['phone'] ?? '',
				$d['country'] ?? '',
				$d['lang'] ?? '',
				$d['message'] ?? '',
				get_post_meta( $id, '_moy_handled', true ) ? 'Handled' : 'New',
			);
			// Stop spreadsheet formula injection.
			$row = array_map( fn( $v ) => preg_match( '/^[=+\-@]/', (string) $v ) ? "'" . $v : $v, $row );
			fputcsv( $out, $row );
		}
		fclose( $out );
		exit;
	}
);

// Count of new inquiries in the menu.
add_action(
	'admin_menu',
	function () {
		global $menu;
		$new = get_posts(
			array(
				'post_type'      => 'moy_inquiry',
				'post_status'    => 'publish',
				'posts_per_page' => 99,
				'fields'         => 'ids',
				'meta_query'     => array( array( 'key' => '_moy_handled', 'compare' => 'NOT EXISTS' ) ),
			)
		);
		if ( ! $new ) {
			return;
		}
		foreach ( $menu as $i => $item ) {
			if ( 'edit.php?post_type=moy_inquiry' === $item[2] ) {
				$menu[ $i ][0] .= ' <span class="awaiting-mod">' . count( $new ) . '</span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			}
		}
	},
	99
);
