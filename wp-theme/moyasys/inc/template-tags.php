<?php
/**
 * Output helpers used by the templates.
 *
 * @package Moyasys
 */

defined( 'ABSPATH' ) || exit;

/** Inline SVG icon (stroke style). */
function moy_icon( $name, $class = '' ) {
	static $icons = array(
		'phone'    => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/>',
		'mail'     => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
		'pin'      => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>',
		'clock'    => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
		'building' => '<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4M8 6h.01M16 6h.01M12 6h.01M12 10h.01M12 14h.01M16 10h.01M16 14h.01M8 10h.01M8 14h.01"/>',
		'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'chev'     => '<path d="m9 18 6-6-6-6"/>',
		'chevl'    => '<path d="m15 18-6-6 6-6"/>',
		'menu'     => '<path d="M3 6h18M3 12h18M3 18h18"/>',
		'up'       => '<path d="m18 15-6-6-6 6"/>',
		'check'    => '<path d="M20 6 9 17l-5-5"/>',
	);
	$sw = 'check' === $name ? '3' : ( 'up' === $name ? '2.4' : '2' );
	return '<svg class="' . esc_attr( $class ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . $sw . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $icons[ $name ] . '</svg>';
}

function moy_whatsapp_icon() {
	return '<svg viewBox="0 0 32 32" aria-hidden="true" focusable="false"><path fill="currentColor" d="M16 3C9 3 3.3 8.6 3.3 15.6c0 2.2.6 4.4 1.7 6.3L3.2 28.8l7.1-1.8c1.8 1 3.8 1.5 5.8 1.5 7 0 12.7-5.7 12.7-12.6C28.8 8.6 23 3 16 3zm0 23.1c-1.9 0-3.8-.5-5.4-1.5l-.4-.2-4.2 1.1 1.1-4.1-.3-.4c-1.1-1.7-1.6-3.6-1.6-5.5C5.2 9.7 10 4.9 16 4.9s10.8 4.8 10.8 10.7S21.9 26.1 16 26.1zm5.9-8c-.3-.2-1.9-.9-2.2-1-.3-.1-.5-.2-.7.2-.2.3-.8 1-1 1.2-.2.2-.4.2-.7.1-.3-.2-1.4-.5-2.6-1.6-1-.9-1.6-1.9-1.8-2.2-.2-.3 0-.5.1-.7l.5-.6c.2-.2.2-.4.3-.6.1-.2 0-.4 0-.6l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6c-.2 0-.6.1-.9.4-.3.3-1.2 1.1-1.2 2.8s1.2 3.2 1.4 3.5c.2.2 2.4 3.6 5.8 5 .8.4 1.4.6 1.9.7.8.3 1.5.2 2.1.1.6-.1 1.9-.8 2.2-1.5.3-.8.3-1.4.2-1.5-.1-.2-.3-.3-.6-.4z"/></svg>';
}

/** Placeholder logo mark (gear). Replaced automatically when a logo is set in Appearance → Customize → Site Identity. */
function moy_logo_mark( $color = '#062848', $accent = '#1183bf' ) {
	return '<svg viewBox="0 0 40 40" width="44" height="44" aria-hidden="true" focusable="false"><path fill="' . esc_attr( $color ) . '" fill-rule="evenodd" d="M20.00,5.50 L22.89,1.73 L25.72,2.41 L26.58,7.08 L28.52,8.27 L33.08,6.92 L34.97,9.13 L32.92,13.42 L33.79,15.52 L38.27,17.11 L38.50,20.00 L34.32,22.27 L33.79,24.48 L36.48,28.40 L34.97,30.87 L30.25,30.25 L28.52,31.73 L28.40,36.48 L25.72,37.59 L22.27,34.32 L20.00,34.50 L17.11,38.27 L14.28,37.59 L13.42,32.92 L11.48,31.73 L6.92,33.08 L5.03,30.87 L7.08,26.58 L6.21,24.48 L1.73,22.89 L1.50,20.00 L5.68,17.73 L6.21,15.52 L3.52,11.60 L5.03,9.13 L9.75,9.75 L11.48,8.27 L11.60,3.52 L14.28,2.41 L17.73,5.68 Z M27.2,20 A7.2,7.2 0 1 0 12.8,20 A7.2,7.2 0 1 0 27.2,20 Z"/><circle cx="20" cy="20" r="4.2" fill="' . esc_attr( $accent ) . '"/><path d="M20 9.5v5M20 25.5v5M9.5 20h5M25.5 20h5" stroke="' . esc_attr( $color ) . '" stroke-width="2.2" stroke-linecap="round"/></svg>';
}

/** Brand block for header (dark on white) or footer (white on navy). */
function moy_brand( $footer = false ) {
	$label = moy_t( 'brand_name' ) . ' – ' . moy_t( 'nav_home' );
	echo '<a class="brand" href="' . esc_url( moy_url() ) . '" aria-label="' . esc_attr( $label ) . '">';
	$logo_id = (int) get_theme_mod( 'custom_logo' );
	$footer_logo = (int) get_theme_mod( 'moy_footer_logo' );
	if ( $footer && $footer_logo ) {
		echo wp_get_attachment_image( $footer_logo, 'medium', false, array( 'class' => 'brand-img', 'alt' => '' ) );
	} elseif ( ! $footer && $logo_id ) {
		echo wp_get_attachment_image( $logo_id, 'medium', false, array( 'class' => 'brand-img', 'alt' => '' ) );
	} else {
		echo $footer ? moy_logo_mark( '#ffffff', '#7fc3ea' ) : moy_logo_mark(); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG.
		echo '<span class="brand-text" dir="ltr">MOYASYS<small>Controls</small></span>';
	}
	echo '</a>';
}

/** Navigation items for header and footer. Stage 2: replace anchors with real pages here. */
function moy_nav_items() {
	return array(
		array( 'home', moy_t( 'nav_home' ), '' ),
		array( 'about', moy_t( 'nav_about' ), '#about' ),
		array( 'solutions', moy_t( 'nav_solutions' ), '#solutions' ),
		array( 'industries', moy_t( 'nav_industries' ), '#industries' ),
		array( 'contact', moy_t( 'nav_contact' ), 'contact/' ),
	);
}

function moy_current_nav() {
	if ( is_front_page() ) {
		return 'home';
	}
	if ( is_page_template( 'templates/contact.php' ) ) {
		return 'contact';
	}
	return '';
}

/** URL of the contact page in the current language (with optional query string). */
function moy_contact_url( $query = '' ) {
	$pages = get_pages( array( 'meta_key' => '_wp_page_template', 'meta_value' => 'templates/contact.php', 'number' => 1 ) );
	$slug  = $pages ? get_page_uri( $pages[0] ) : 'contact';
	return moy_url( $slug . '/' . ( $query ? '?' . $query : '' ) );
}

/** Turns a field link (e.g. "contact/?type=expert", "#solutions") into a full URL. */
function moy_link( $path ) {
	if ( 0 === strpos( (string) $path, 'contact/' ) ) {
		$q = (string) wp_parse_url( $path, PHP_URL_QUERY );
		return moy_contact_url( $q );
	}
	return moy_url( $path );
}

function moy_whatsapp_url() {
	$num = moy_opt( 'whatsapp' );
	return 'https://wa.me/' . rawurlencode( $num ) . '?text=' . rawurlencode( moy_opt( 'wa_text' ) );
}

/** Inline style with the illustration and (optional) photo as CSS variables. */
function moy_bg_style( $image_id, $art, $size = 'moy-card' ) {
	$style = '--art:url(' . esc_url( MOY_URI . '/assets/img/art/' . $art . '.svg' ) . ');';
	if ( $image_id ) {
		$src = wp_get_attachment_image_url( (int) $image_id, $size );
		if ( $src ) {
			$style .= '--photo:url(' . esc_url( $src ) . ');';
		}
	}
	return $style;
}

/** Splits text on blank lines into <p> elements. */
function moy_paragraphs( $text ) {
	$out = '';
	foreach ( preg_split( "/\n\s*\n/", trim( (string) $text ) ) as $p ) {
		if ( '' !== trim( $p ) ) {
			$out .= '<p>' . nl2br( esc_html( trim( $p ) ) ) . '</p>';
		}
	}
	return $out;
}

function moy_section_head( $kicker, $title, $lead, $id ) {
	echo '<div class="section-head reveal">';
	if ( $kicker ) {
		echo '<span class="kicker">' . esc_html( $kicker ) . '</span>';
	}
	echo '<h2 class="h2" id="' . esc_attr( $id ) . '">' . esc_html( $title ) . '</h2><hr class="rule">';
	if ( $lead ) {
		echo '<p class="lead">' . esc_html( $lead ) . '</p>';
	}
	echo '</div>';
}

// Footer logo option (white version) in Appearance → Customize → Site Identity.
add_action(
	'customize_register',
	function ( $wpc ) {
		$wpc->add_setting( 'moy_footer_logo', array( 'sanitize_callback' => 'absint' ) );
		$wpc->add_control(
			new WP_Customize_Media_Control(
				$wpc,
				'moy_footer_logo',
				array(
					'label'     => 'Footer logo (white version, for the dark footer)',
					'section'   => 'title_tagline',
					'mime_type' => 'image',
				)
			)
		);
	}
);
