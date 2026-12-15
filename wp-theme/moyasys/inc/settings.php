<?php
/**
 * Settings → Moyasys: company contact details, form delivery, analytics and security keys.
 * Stored in the single option `moy_settings`. Bilingual values use "key.en" / "key.ar".
 * Secrets may instead be defined in wp-config.php (recommended), e.g.:
 *   define( 'MOY_SMTP_PASS', '…' );  define( 'MOY_TURNSTILE_SECRET', '…' );
 *
 * @package Moyasys
 */

defined( 'ABSPATH' ) || exit;

/** Settings schema: section => [ key => [label, type, bilingual?, help] ]. */
function moy_settings_schema() {
	return array(
		'Company contact details' => array(
			'phone_display' => array( 'Phone (as displayed)', 'text', false, 'e.g. +966 11 123 4567' ),
			'phone_tel'     => array( 'Phone (for dialling)', 'text', false, 'Digits with country code, e.g. +966111234567' ),
			'whatsapp'      => array( 'WhatsApp number', 'text', false, 'Digits only with country code, no + or spaces, e.g. 966501234567' ),
			'email'         => array( 'Public email', 'email', false, '' ),
			'address'       => array( 'Office address', 'textarea', true, 'One line per row' ),
			'location'      => array( 'Country / city line', 'text', true, '' ),
			'region'        => array( 'Region served', 'text', true, '' ),
			'hours'         => array( 'Working hours', 'text', true, '' ),
			'map_query'     => array( 'Google Maps search or address', 'text', false, 'What Google Maps should search for, e.g. the full address or "Company name, City"' ),
			'wa_text'       => array( 'WhatsApp greeting message', 'text', true, 'Pre-filled text when a visitor opens WhatsApp' ),
			'footer_about'  => array( 'Footer description', 'textarea', true, '' ),
		),
		'Inquiry form delivery' => array(
			'recipient_expert'  => array( 'Send "Talk to an Expert" to', 'text', false, 'One or more emails, comma-separated' ),
			'recipient_quote'   => array( 'Send "Request a Quote" to', 'text', false, '' ),
			'recipient_general' => array( 'Send "General Inquiry" to', 'text', false, '' ),
			'recipient_partner' => array( 'Send "Partnership / Supplier" to', 'text', false, '' ),
			'from_email'        => array( 'From address', 'email', false, 'Must be on a domain authorised for your SMTP service (SPF/DKIM)' ),
			'from_name'         => array( 'From name', 'text', false, '' ),
			'auto_reply'        => array( 'Send acknowledgement email to the visitor', 'checkbox', false, '' ),
		),
		'SMTP (outgoing email)' => array(
			'smtp_host'   => array( 'SMTP host', 'text', false, 'Leave empty to use the server\'s default mail. Example: email-smtp.me-central-1.amazonaws.com' ),
			'smtp_port'   => array( 'SMTP port', 'text', false, '587 (STARTTLS) or 465 (SSL)' ),
			'smtp_secure' => array( 'Encryption', 'select:tls=TLS (port 587),ssl=SSL (port 465)', false, '' ),
			'smtp_user'   => array( 'SMTP username', 'text', false, '' ),
			'smtp_pass'   => array( 'SMTP password', 'password', false, 'Better: define MOY_SMTP_PASS in wp-config.php and leave this empty' ),
		),
		'Analytics & spam protection' => array(
			'ga4'              => array( 'Google Analytics 4 Measurement ID', 'text', false, 'Format G-XXXXXXXXXX. Loads only after the visitor accepts analytics cookies.' ),
			'turnstile_site'   => array( 'Cloudflare Turnstile site key', 'text', false, 'Leave both Turnstile keys empty to disable the check' ),
			'turnstile_secret' => array( 'Cloudflare Turnstile secret key', 'password', false, 'Or define MOY_TURNSTILE_SECRET in wp-config.php' ),
		),
	);
}

/** Read a setting (bilingual keys resolve to the current language, falling back to English). */
function moy_opt( $key, $lang = null ) {
	static $opts = null;
	if ( null === $opts ) {
		$opts = (array) get_option( 'moy_settings', array() );
	}
	$const = 'MOY_' . strtoupper( $key );
	if ( defined( $const ) ) {
		return constant( $const );
	}
	if ( array_key_exists( $key, $opts ) ) {
		return $opts[ $key ];
	}
	$lang = $lang ? $lang : moy_lang();
	if ( isset( $opts[ $key . '.' . $lang ] ) && '' !== $opts[ $key . '.' . $lang ] ) {
		return $opts[ $key . '.' . $lang ];
	}
	return isset( $opts[ $key . '.en' ] ) ? $opts[ $key . '.en' ] : '';
}

add_action(
	'admin_menu',
	function () {
		add_options_page( 'Moyasys settings', 'Moyasys', 'manage_options', 'moyasys', 'moy_settings_page' );
	}
);

add_action(
	'admin_init',
	function () {
		register_setting(
			'moyasys',
			'moy_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => 'moy_sanitize_settings',
			)
		);
	}
);

function moy_sanitize_settings( $input ) {
	$old = (array) get_option( 'moy_settings', array() );
	$out = array();
	foreach ( moy_settings_schema() as $fields ) {
		foreach ( $fields as $key => $f ) {
			$type  = $f[1];
			$names = $f[2] ? array( $key . '.en', $key . '.ar' ) : array( $key );
			foreach ( $names as $name ) {
				$v = isset( $input[ $name ] ) ? wp_unslash( $input[ $name ] ) : '';
				switch ( $type ) {
					case 'checkbox':
						$out[ $name ] = $v ? '1' : '';
						break;
					case 'email':
						$out[ $name ] = sanitize_email( $v );
						break;
					case 'textarea':
						$out[ $name ] = sanitize_textarea_field( $v );
						break;
					case 'password':
						// Empty means "keep the saved value".
						$out[ $name ] = '' === $v && isset( $old[ $name ] ) ? $old[ $name ] : sanitize_text_field( $v );
						break;
					default:
						$out[ $name ] = sanitize_text_field( $v );
				}
			}
		}
	}
	$out['whatsapp'] = preg_replace( '/\D+/', '', $out['whatsapp'] );
	return array_merge( $old, $out );
}

function moy_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$opts = (array) get_option( 'moy_settings', array() );
	echo '<div class="wrap moy-admin"><h1>Moyasys settings</h1>';
	echo '<p>Contact details and labels shown on the website, in English and Arabic. Changes appear on the site immediately after saving.</p>';
	echo '<form method="post" action="options.php">';
	settings_fields( 'moyasys' );
	foreach ( moy_settings_schema() as $section => $fields ) {
		echo '<h2>' . esc_html( $section ) . '</h2><table class="form-table" role="presentation">';
		foreach ( $fields as $key => $f ) {
			list( $label, $type, $bilingual, $help ) = $f;
			echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>';
			if ( defined( 'MOY_' . strtoupper( $key ) ) ) {
				echo '<em>Set in wp-config.php</em>';
			} elseif ( $bilingual ) {
				echo '<div class="moy-bi">';
				foreach ( array( 'en' => 'English', 'ar' => 'العربية' ) as $l => $ln ) {
					echo '<label class="moy-bi-col" ' . ( 'ar' === $l ? 'dir="rtl"' : '' ) . '><span>' . esc_html( $ln ) . '</span>';
					moy_admin_input( 'moy_settings[' . $key . '.' . $l . ']', $opts[ $key . '.' . $l ] ?? '', $type, 'ar' === $l );
					echo '</label>';
				}
				echo '</div>';
			} else {
				moy_admin_input( 'moy_settings[' . $key . ']', $opts[ $key ] ?? '', $type, false );
			}
			if ( $help ) {
				echo '<p class="description">' . esc_html( $help ) . '</p>';
			}
			echo '</td></tr>';
		}
		echo '</table>';
	}
	submit_button();
	echo '</form>';
	echo '<hr><h2>Test email</h2><p>Sends a test message to the "General Inquiry" recipients using the settings above.</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'moy_test_email' );
	echo '<input type="hidden" name="action" value="moy_test_email">';
	submit_button( 'Send test email', 'secondary', 'submit', false );
	echo '</form></div>';
}

/** Shared admin input renderer (also used by the page/post meta boxes). */
function moy_admin_input( $name, $value, $type, $rtl ) {
	$dir = $rtl ? ' dir="rtl"' : '';
	if ( 'textarea' === $type ) {
		printf( '<textarea class="large-text" rows="3" name="%s"%s>%s</textarea>', esc_attr( $name ), $dir, esc_textarea( $value ) );
	} elseif ( 'checkbox' === $type ) {
		printf( '<input type="checkbox" name="%s" value="1" %s>', esc_attr( $name ), checked( $value, '1', false ) );
	} elseif ( 0 === strpos( $type, 'select:' ) ) {
		echo '<select name="' . esc_attr( $name ) . '">';
		foreach ( explode( ',', substr( $type, 7 ) ) as $opt ) {
			list( $k, $l ) = array_pad( explode( '=', $opt, 2 ), 2, '' );
			printf( '<option value="%s" %s>%s</option>', esc_attr( $k ), selected( $value, $k, false ), esc_html( $l ? $l : $k ) );
		}
		echo '</select>';
	} elseif ( 'password' === $type ) {
		printf( '<input type="password" class="regular-text" name="%s" value="" autocomplete="new-password" placeholder="%s">', esc_attr( $name ), $value ? '•••••••• (saved, leave empty to keep)' : '' );
	} else {
		printf( '<input type="%s" class="large-text" name="%s" value="%s"%s>', esc_attr( 'email' === $type ? 'email' : 'text' ), esc_attr( $name ), esc_attr( $value ), $dir );
	}
}

// Test email.
add_action(
	'admin_post_moy_test_email',
	function () {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'moy_test_email' ) ) {
			wp_die( 'Not allowed' );
		}
		$to = moy_recipients( 'general' );
		$ok = wp_mail( $to, 'Moyasys website: test email', "This is a test email from the Moyasys website settings page.\nIf you received it, outgoing email works." );
		$msg = $ok ? 'Test email sent to ' . implode( ', ', $to ) . '.' : 'Sending failed. Check the SMTP settings. Error: ' . ( $GLOBALS['moy_mail_error'] ?? 'unknown' );
		set_transient( 'moy_notice_' . get_current_user_id(), array( $ok ? 'success' : 'error', $msg ), 60 );
		wp_safe_redirect( admin_url( 'options-general.php?page=moyasys' ) );
		exit;
	}
);

add_action(
	'admin_notices',
	function () {
		$key = 'moy_notice_' . get_current_user_id();
		$n   = get_transient( $key );
		if ( $n ) {
			delete_transient( $key );
			printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $n[0] ), esc_html( $n[1] ) );
		}
	}
);
