<?php
/**
 * Inquiry form: POST /wp-json/moyasys/v1/inquiry
 *
 * Order of checks: origin → honeypot → minimum fill time → rate limit → validation →
 * Cloudflare Turnstile → save as an Inquiry (so nothing is lost) → email the team (SMTP)
 * → bilingual acknowledgement to the visitor.
 * Inquiries older than 24 months are deleted automatically (privacy policy promise).
 *
 * @package Moyasys
 */

defined( 'ABSPATH' ) || exit;

const MOY_INQ_TYPES = array(
	'expert'  => 'Talk to an Expert',
	'quote'   => 'Request a Quote',
	'general' => 'General Inquiry',
	'partner' => 'Partnership / Supplier',
);

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'moyasys/v1',
			'/inquiry',
			array(
				'methods'             => 'POST',
				'callback'            => 'moy_handle_inquiry',
				'permission_callback' => '__return_true',
			)
		);
	}
);

function moy_inq_fail( $status, $code, $field = null ) {
	$body = array( 'ok' => false, 'code' => $code );
	if ( $field ) {
		$body['field'] = $field;
	}
	return new WP_REST_Response( $body, $status );
}

/** Recipients for an inquiry type (array of emails). */
function moy_recipients( $type ) {
	$list = (string) moy_opt( 'recipient_' . $type );
	if ( '' === trim( $list ) ) {
		$list = (string) moy_opt( 'recipient_general' );
	}
	if ( '' === trim( $list ) ) {
		$list = (string) moy_opt( 'email' );
	}
	if ( '' === trim( $list ) ) {
		$list = get_option( 'admin_email' );
	}
	return array_values( array_filter( array_map( 'sanitize_email', array_map( 'trim', explode( ',', $list ) ) ) ) );
}

function moy_handle_inquiry( WP_REST_Request $req ) {
	// 1. Origin: only accept posts from this website.
	$origin = $req->get_header( 'origin' );
	if ( ! $origin ) {
		$origin = $req->get_header( 'referer' );
	}
	if ( $origin ) {
		$host = wp_parse_url( $origin, PHP_URL_HOST );
		if ( $host && strtolower( $host ) !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
			return moy_inq_fail( 403, 'origin' );
		}
	}

	$p = function ( $k, $max ) use ( $req ) {
		$v = $req->get_param( $k );
		return is_string( $v ) ? mb_substr( trim( wp_check_invalid_utf8( $v ) ), 0, $max ) : '';
	};

	// 2. Honeypot and 3. too-fast submissions: pretend success so bots learn nothing.
	if ( '' !== $p( 'website', 200 ) ) {
		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}
	$ts = (int) $p( 'ts', 20 );
	if ( $ts > 0 ) {
		// Preferred: client sends monotonic elapsed ms (< 1e9), avoiding client/server clock skew.
		// Fallback for cached JS sending Unix epoch ms (>= 1e12): ignore negative diffs from fast client clocks.
		$elapsed = $ts < 1000000000 ? $ts : ( time() * 1000 - $ts );
		if ( $elapsed >= 0 && $elapsed < 3000 ) {
			return new WP_REST_Response( array( 'ok' => true ), 200 );
		}
	}

	// 4. Rate limit: 5 submissions per 10 minutes per visitor (IP stored only as a hash).
	$ip      = isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) : ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
	$ip_hash = substr( hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) ), 0, 16 );
	$rk      = 'moy_rate_' . $ip_hash;
	$hits    = array_filter( (array) get_transient( $rk ), fn( $t ) => $t > time() - 600 );
	if ( count( $hits ) >= 5 ) {
		return moy_inq_fail( 429, 'rate' );
	}
	$hits[] = time();
	set_transient( $rk, $hits, 600 );

	// 5. Validation.
	$lang    = 'ar' === $p( 'lang', 2 ) ? 'ar' : 'en';
	$type    = array_key_exists( $p( 'type', 20 ), MOY_INQ_TYPES ) ? $p( 'type', 20 ) : 'general';
	$areas   = wp_list_pluck( moy_items( 'moy_solution' ), 'post_title', 'post_name' );
	$area    = $p( 'area', 60 );
	$area    = ( isset( $areas[ $area ] ) || 'other' === $area ) ? $area : '';
	$name    = sanitize_text_field( $p( 'name', 120 ) );
	$company = sanitize_text_field( $p( 'company', 160 ) );
	$email   = sanitize_email( $p( 'email', 160 ) );
	$phone   = sanitize_text_field( $p( 'phone', 25 ) );
	$country = sanitize_text_field( $p( 'country', 60 ) );
	$message = sanitize_textarea_field( $p( 'message', 4000 ) );
	if ( '' === $name ) {
		return moy_inq_fail( 422, 'required', 'name' );
	}
	if ( ! is_email( $email ) ) {
		return moy_inq_fail( 422, 'email', 'email' );
	}
	if ( ! preg_match( '/^\+?[0-9\s\-()]{7,20}$/', $phone ) ) {
		return moy_inq_fail( 422, 'phone', 'phone' );
	}
	if ( '' === $message ) {
		return moy_inq_fail( 422, 'required', 'message' );
	}
	if ( '1' !== $p( 'consent', 1 ) ) {
		return moy_inq_fail( 422, 'consent', 'consent' );
	}

	// 6. CAPTCHA (only when a Turnstile secret is configured).
	$secret = (string) moy_opt( 'turnstile_secret' );
	if ( $secret ) {
		$token = $p( 'cf-turnstile-response', 2048 );
		if ( '' === $token ) {
			return moy_inq_fail( 422, 'captcha', 'captcha' );
		}
		$res = wp_remote_post(
			'https://challenges.cloudflare.com/turnstile/v0/siteverify',
			array(
				'timeout' => 10,
				'body'    => array( 'secret' => $secret, 'response' => $token, 'remoteip' => $ip ),
			)
		);
		$ok  = ! is_wp_error( $res ) && ! empty( json_decode( wp_remote_retrieve_body( $res ), true )['success'] );
		if ( ! $ok ) {
			return moy_inq_fail( 422, 'captcha', 'captcha' );
		}
	}

	// 7. Save first, so the inquiry is never lost.
	$ref  = strtoupper( wp_date( 'ymd' ) . '-' . substr( bin2hex( random_bytes( 3 ) ), 0, 5 ) );
	$data = array(
		'ref'      => $ref,
		'type'     => $type,
		'area'     => $area,
		'area_txt' => 'other' === $area ? 'Other / Not sure' : ( $areas[ $area ] ?? '' ),
		'name'     => $name,
		'company'  => $company,
		'email'    => $email,
		'phone'    => $phone,
		'country'  => $country,
		'message'  => $message,
		'lang'     => $lang,
		'ip_hash'  => $ip_hash,
		'mail'     => 'pending',
	);
	$post_id = wp_insert_post(
		array(
			'post_type'   => 'moy_inquiry',
			'post_status' => 'publish',
			'post_title'  => $ref . ' – ' . $name . ( $company ? " ($company)" : '' ),
		),
		true
	);
	if ( is_wp_error( $post_id ) ) {
		return moy_inq_fail( 500, 'store' );
	}
	update_post_meta( $post_id, '_moy_inq', $data );

	// 8. Email the team, then acknowledge the visitor.
	$sent           = moy_send_inquiry_email( $data );
	$data['mail']   = $sent ? 'sent' : 'failed';
	$data['mailer'] = $sent ? '' : ( $GLOBALS['moy_mail_error'] ?? '' );
	update_post_meta( $post_id, '_moy_inq', $data );
	if ( moy_opt( 'auto_reply' ) ) {
		moy_send_ack_email( $data );
	}

	return new WP_REST_Response( array( 'ok' => true, 'ref' => $ref ), 200 );
}

function moy_inquiry_rows( $d ) {
	return array(
		'Reference'        => $d['ref'],
		'Inquiry type'     => MOY_INQ_TYPES[ $d['type'] ] ?? $d['type'],
		'Solution area'    => $d['area_txt'] ? $d['area_txt'] : '—',
		'Name'             => $d['name'],
		'Company'          => $d['company'] ? $d['company'] : '—',
		'Email'            => $d['email'],
		'Phone / WhatsApp' => $d['phone'],
		'Country'          => $d['country'] ? $d['country'] : '—',
		'Page language'    => 'ar' === $d['lang'] ? 'Arabic' : 'English',
	);
}

function moy_send_inquiry_email( $d ) {
	$rows = '';
	$text = "New website inquiry\n\n";
	foreach ( moy_inquiry_rows( $d ) as $k => $v ) {
		$rows .= '<tr><td style="padding:8px 12px;background:#f0f5fa;font-weight:600;width:170px">' . esc_html( $k ) . '</td><td style="padding:8px 12px">' . esc_html( $v ) . '</td></tr>';
		$text .= "$k: $v\n";
	}
	$html = '<div style="font-family:Arial,sans-serif;font-size:14px;color:#1e293b">'
		. '<h2 style="color:#062848;margin:0 0 12px">New website inquiry: ' . esc_html( MOY_INQ_TYPES[ $d['type'] ] ) . '</h2>'
		. '<table style="border-collapse:collapse;border:1px solid #eaf2f6">' . $rows . '</table>'
		. '<h3 style="color:#062848;margin:18px 0 6px">Message</h3>'
		. '<div style="white-space:pre-wrap;border:1px solid #eaf2f6;padding:12px;border-radius:6px" dir="auto">' . esc_html( $d['message'] ) . '</div>'
		. '<p style="color:#5e768b;font-size:12px;margin-top:16px">Reply to this email to answer the customer directly. All inquiries are also saved under Inquiries in the website admin.</p></div>';
	$subject = '[Website] ' . MOY_INQ_TYPES[ $d['type'] ] . ' – ' . $d['name'] . ( $d['company'] ? ' (' . $d['company'] . ')' : '' ) . ' – ' . $d['ref'];
	$GLOBALS['moy_alt_body'] = $text . "\nMessage:\n" . $d['message'] . "\n";
	return wp_mail(
		moy_recipients( $d['type'] ),
		$subject,
		$html,
		array( 'Content-Type: text/html; charset=UTF-8', 'Reply-To: ' . $d['name'] . ' <' . $d['email'] . '>' )
	);
}

function moy_send_ack_email( $d ) {
	$n    = esc_html( $d['name'] );
	$ref  = esc_html( $d['ref'] );
	$html = '<div style="font-family:Arial,sans-serif;font-size:15px;color:#1e293b;line-height:1.6">'
		. "<p>Dear $n,</p><p>Thank you for contacting Moyasys Controls. We have received your inquiry (reference <b>$ref</b>) and an engineer will contact you within one business day.</p>"
		. '<p>Kind regards,<br>Moyasys Controls</p><hr style="border:0;border-top:1px solid #eaf2f6;margin:20px 0">'
		. '<div dir="rtl" style="text-align:right;font-family:Tahoma,Arial,sans-serif">'
		. "<p>عزيزي/عزيزتي {$n}،</p><p>شكرًا لتواصلك مع شركة موياسيس كونترولز. تم استلام استفسارك (رقم المرجع <b>$ref</b>) وسيتواصل معك أحد مهندسينا خلال يوم عمل واحد.</p>"
		. '<p>مع أطيب التحيات،<br>شركة موياسيس كونترولز</p></div></div>';
	$to                      = moy_recipients( $d['type'] );
	$GLOBALS['moy_alt_body'] = "Thank you for contacting Moyasys Controls. Your reference is {$d['ref']}. An engineer will contact you within one business day.";
	return wp_mail(
		$d['email'],
		'We received your inquiry | تم استلام استفسارك – ' . $d['ref'],
		$html,
		array( 'Content-Type: text/html; charset=UTF-8', 'Reply-To: Moyasys Controls <' . ( $to[0] ?? moy_opt( 'email' ) ) . '>' )
	);
}

// ---------------------------------------------------------------- SMTP + sender
add_action(
	'phpmailer_init',
	function ( $mailer ) {
		$host = (string) moy_opt( 'smtp_host' );
		if ( $host ) {
			$mailer->isSMTP();
			$mailer->Host       = $host;
			$mailer->Port       = (int) ( moy_opt( 'smtp_port' ) ? moy_opt( 'smtp_port' ) : 587 );
			$mailer->SMTPAuth   = (bool) moy_opt( 'smtp_user' );
			$mailer->Username   = (string) moy_opt( 'smtp_user' );
			$mailer->Password   = (string) moy_opt( 'smtp_pass' );
			$mailer->SMTPSecure = 'ssl' === moy_opt( 'smtp_secure' ) ? 'ssl' : 'tls';
			$mailer->Timeout    = 15;
		}
		if ( ! empty( $GLOBALS['moy_alt_body'] ) ) {
			$mailer->AltBody         = $GLOBALS['moy_alt_body'];
			$GLOBALS['moy_alt_body'] = '';
		}
	}
);

add_filter(
	'wp_mail_from',
	function ( $from ) {
		$f = (string) moy_opt( 'from_email' );
		return is_email( $f ) ? $f : $from;
	}
);
add_filter(
	'wp_mail_from_name',
	function ( $name ) {
		$n = (string) moy_opt( 'from_name' );
		return $n ? $n : $name;
	}
);
add_action(
	'wp_mail_failed',
	function ( $err ) {
		$GLOBALS['moy_mail_error'] = $err->get_error_message();
		error_log( '[moyasys] mail failed: ' . $err->get_error_message() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
	}
);

// ---------------------------------------------------------------- retention (24 months)
add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'moy_purge_inquiries' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'moy_purge_inquiries' );
		}
	}
);
add_action(
	'moy_purge_inquiries',
	function () {
		$old = get_posts(
			array(
				'post_type'      => 'moy_inquiry',
				'post_status'    => 'any',
				'posts_per_page' => 200,
				'fields'         => 'ids',
				'date_query'     => array( array( 'before' => '24 months ago' ) ),
			)
		);
		foreach ( $old as $id ) {
			wp_delete_post( $id, true );
		}
	}
);
