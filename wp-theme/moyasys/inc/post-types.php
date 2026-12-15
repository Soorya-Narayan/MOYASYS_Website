<?php
/**
 * Content types:
 *   moy_solution  – solution cards on the Home page (and Solutions page in Stage 2)
 *   moy_industry  – industry circles on the Home page (and Industries page in Stage 2)
 *   moy_inquiry   – messages received through the inquiry form (private)
 *
 * @package Moyasys
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		$common = array(
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_rest'        => false,
			'exclude_from_search' => true,
			'has_archive'         => false,
			'rewrite'             => false,
			'supports'            => array( 'title', 'thumbnail', 'page-attributes' ),
		);
		register_post_type(
			'moy_solution',
			array_merge(
				$common,
				array(
					'labels'        => moy_pt_labels( 'Solution', 'Solutions' ),
					'menu_icon'     => 'dashicons-admin-generic',
					'menu_position' => 21,
					'description'   => 'Solution cards shown on the Home page, in the order set by "Order".',
				)
			)
		);
		register_post_type(
			'moy_industry',
			array_merge(
				$common,
				array(
					'labels'        => moy_pt_labels( 'Industry', 'Industries' ),
					'menu_icon'     => 'dashicons-building',
					'menu_position' => 22,
				)
			)
		);
		register_post_type(
			'moy_inquiry',
			array(
				'labels'          => moy_pt_labels( 'Inquiry', 'Inquiries' ),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => true,
				'show_in_rest'    => false,
				'menu_icon'       => 'dashicons-email-alt',
				'menu_position'   => 3,
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'    => true,
				'rewrite'         => false,
			)
		);
	}
);

function moy_pt_labels( $one, $many ) {
	return array(
		'name'               => $many,
		'singular_name'      => $one,
		'add_new'            => 'Add ' . strtolower( $one ),
		'add_new_item'       => 'Add ' . strtolower( $one ),
		'edit_item'          => 'Edit ' . strtolower( $one ),
		'new_item'           => 'New ' . strtolower( $one ),
		'view_item'          => 'View ' . strtolower( $one ),
		'search_items'       => 'Search ' . strtolower( $many ),
		'not_found'          => 'No ' . strtolower( $many ) . ' found',
		'not_found_in_trash' => 'No ' . strtolower( $many ) . ' in Trash',
		'all_items'          => 'All ' . strtolower( $many ),
		'menu_name'          => $many,
	);
}

/** Published solutions or industries in display order. */
function moy_items( $type ) {
	return get_posts(
		array(
			'post_type'      => $type,
			'post_status'    => 'publish',
			'posts_per_page' => 50,
			'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			'no_found_rows'  => true,
		)
	);
}

// Show the order column in the admin lists.
foreach ( array( 'moy_solution', 'moy_industry' ) as $moy_pt ) {
	add_filter(
		"manage_{$moy_pt}_posts_columns",
		function ( $cols ) {
			$cols['menu_order'] = 'Order';
			$cols['moy_ar']     = 'Arabic title';
			return $cols;
		}
	);
	add_action(
		"manage_{$moy_pt}_posts_custom_column",
		function ( $col, $id ) {
			if ( 'menu_order' === $col ) {
				echo (int) get_post_field( 'menu_order', $id );
			} elseif ( 'moy_ar' === $col ) {
				echo '<span dir="rtl">' . esc_html( moy_post_field( $id, 'title', 'ar' ) ) . '</span>';
			}
		},
		10,
		2
	);
	add_action(
		'pre_get_posts',
		function ( $q ) use ( $moy_pt ) {
			if ( is_admin() && $q->is_main_query() && $moy_pt === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
				$q->set( 'orderby', 'menu_order title' );
				$q->set( 'order', 'ASC' );
			}
		}
	);
}
