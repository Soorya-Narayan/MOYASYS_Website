<?php
/**
 * Template Name: Contact
 *
 * Contact page: details from Settings → Moyasys, texts from this page's fields,
 * form posts to /wp-json/moyasys/v1/inquiry (inc/form.php).
 *
 * @package Moyasys
 */

defined( 'ABSPATH' ) || exit;
get_header();

$moy_req     = '<span class="req" aria-hidden="true">*</span><span class="visually-hidden"> (' . esc_html( moy_t( 'required' ) ) . ')</span>';
$moy_address = trim( (string) moy_opt( 'address' ) );
?>
<main id="main">
<section class="page-hero" style="<?php echo esc_attr( moy_bg_style( moy_field( 'hero.image' ), 'hero-1', 'moy-hero' ) ); ?>">
	<div class="container">
		<nav class="breadcrumb" aria-label="Breadcrumb"><a href="<?php echo esc_url( moy_url() ); ?>"><?php echo esc_html( moy_t( 'crumb_home' ) ); ?></a> / <span aria-current="page"><?php echo esc_html( moy_field( 'hero.title' ) ); ?></span></nav>
		<h1><?php echo esc_html( moy_field( 'hero.title' ) ); ?></h1>
		<?php if ( moy_field( 'hero.sub' ) ) : ?>
			<p><?php echo esc_html( moy_field( 'hero.sub' ) ); ?></p>
		<?php endif; ?>
	</div>
</section>

<section class="section section-tint">
	<div class="container contact-grid">
		<div class="contact-info">
			<span class="kicker"><?php echo esc_html( moy_field( 'intro.kicker' ) ); ?></span>
			<h2 class="h2"><?php echo esc_html( moy_field( 'intro.title' ) ); ?></h2>
			<p><?php echo esc_html( moy_field( 'intro.text' ) ); ?></p>
			<dl class="details">
				<?php if ( $moy_address || moy_opt( 'location' ) ) : ?>
					<dt><?php echo moy_icon( 'pin' ); // phpcs:ignore ?><?php echo esc_html( moy_t( 'lbl_location' ) ); ?></dt>
					<dd><?php echo nl2br( esc_html( trim( $moy_address . "\n" . moy_opt( 'location' ) ) ) ); ?></dd>
				<?php endif; ?>
				<?php if ( moy_opt( 'region' ) ) : ?>
					<dt><?php echo moy_icon( 'building' ); // phpcs:ignore ?><?php echo esc_html( moy_t( 'lbl_region' ) ); ?></dt>
					<dd><?php echo esc_html( moy_opt( 'region' ) ); ?></dd>
				<?php endif; ?>
				<dt><?php echo moy_icon( 'phone' ); // phpcs:ignore ?><?php echo esc_html( moy_t( 'lbl_phone' ) ); ?></dt>
				<dd><a class="ltr" href="tel:<?php echo esc_attr( moy_opt( 'phone_tel' ) ); ?>"><?php echo esc_html( moy_opt( 'phone_display' ) ); ?></a></dd>
				<?php if ( moy_opt( 'email' ) ) : ?>
					<dt><?php echo moy_icon( 'mail' ); // phpcs:ignore ?><?php echo esc_html( moy_t( 'lbl_email' ) ); ?></dt>
					<dd><a href="mailto:<?php echo esc_attr( moy_opt( 'email' ) ); ?>"><?php echo esc_html( moy_opt( 'email' ) ); ?></a></dd>
				<?php endif; ?>
				<?php if ( moy_opt( 'hours' ) ) : ?>
					<dt><?php echo moy_icon( 'clock' ); // phpcs:ignore ?><?php echo esc_html( moy_t( 'lbl_hours' ) ); ?></dt>
					<dd><?php echo esc_html( moy_opt( 'hours' ) ); ?></dd>
				<?php endif; ?>
			</dl>
			<?php if ( moy_opt( 'map_query' ) ) : ?>
			<?php
			$moy_map_q      = rawurlencode( (string) moy_opt( 'map_query' ) );
			$moy_google_url = 'https://www.google.com/maps/search/?api=1&query=' . $moy_map_q;
			$moy_apple_url  = 'https://maps.apple.com/?q=' . $moy_map_q;
			?>
			<div class="map-box">
				<button type="button" class="map-placeholder" data-map="<?php echo esc_attr( moy_opt( 'map_query' ) ); ?>" data-title="<?php echo esc_attr( moy_t( 'lbl_location' ) ); ?>">
					<span><?php echo moy_icon( 'pin', 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><b><?php echo esc_html( moy_t( 'map_btn' ) ); ?></b><small><?php echo esc_html( moy_t( 'map_note' ) ); ?></small></span>
				</button>
			</div>
			<div class="map-links">
				<a class="map-link" href="<?php echo esc_url( $moy_apple_url ); ?>" target="_blank" rel="noopener"><?php echo moy_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( moy_t( 'map_open_apple' ) ); ?></span> ↗</a>
				<a class="map-link" href="<?php echo esc_url( $moy_google_url ); ?>" target="_blank" rel="noopener"><?php echo moy_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( moy_t( 'map_open_google' ) ); ?></span> ↗</a>
			</div>
			<?php endif; ?>
		</div>

		<div class="form-card">
			<h2 class="h2"><?php echo esc_html( moy_field( 'form.title' ) ); ?></h2>
			<p><?php echo esc_html( moy_field( 'form.text' ) ); ?></p>
			<form id="inquiry-form" action="<?php echo esc_url( rest_url( 'moyasys/v1/inquiry' ) ); ?>" method="post" novalidate>
				<input type="hidden" name="lang" value="<?php echo esc_attr( moy_lang() ); ?>">
				<input type="hidden" name="ts" value="">
				<div class="hp" aria-hidden="true"><label for="f-website">Website</label><input id="f-website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
				<div class="form-grid">
					<div class="field full">
						<label for="f-type"><?php echo esc_html( moy_t( 'f_type' ) ); ?></label>
						<select id="f-type" name="type">
							<?php foreach ( moy_t( 'types' ) as $moy_v => $moy_l ) : ?>
								<option value="<?php echo esc_attr( $moy_v ); ?>"><?php echo esc_html( $moy_l ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="field">
						<label for="f-name"><?php echo esc_html( moy_t( 'f_name' ) ); ?> <?php echo $moy_req; // phpcs:ignore ?></label>
						<input id="f-name" name="name" type="text" required maxlength="120" autocomplete="name" placeholder="<?php echo esc_attr( moy_t( 'ph_name' ) ); ?>">
						<div class="err" role="alert"></div>
					</div>
					<div class="field">
						<label for="f-company"><?php echo esc_html( moy_t( 'f_company' ) ); ?></label>
						<input id="f-company" name="company" type="text" maxlength="160" autocomplete="organization" placeholder="<?php echo esc_attr( moy_t( 'ph_company' ) ); ?>">
					</div>
					<div class="field">
						<label for="f-email"><?php echo esc_html( moy_t( 'f_email' ) ); ?> <?php echo $moy_req; // phpcs:ignore ?></label>
						<input id="f-email" name="email" type="email" required maxlength="160" autocomplete="email" placeholder="<?php echo esc_attr( moy_t( 'ph_email' ) ); ?>">
						<div class="err" role="alert"></div>
					</div>
					<div class="field">
						<label for="f-phone"><?php echo esc_html( moy_t( 'f_phone' ) ); ?> <?php echo $moy_req; // phpcs:ignore ?></label>
						<input id="f-phone" name="phone" type="tel" required maxlength="25" autocomplete="tel" placeholder="<?php echo esc_attr( moy_t( 'ph_phone' ) ); ?>">
						<div class="err" role="alert"></div>
					</div>
					<div class="field">
						<label for="f-country"><?php echo esc_html( moy_t( 'f_country' ) ); ?></label>
						<select id="f-country" name="country">
							<?php foreach ( moy_t( 'countries' ) as $moy_c ) : ?>
								<option><?php echo esc_html( $moy_c ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="field">
						<label for="f-area"><?php echo esc_html( moy_t( 'f_area' ) ); ?></label>
						<select id="f-area" name="area">
							<option value=""><?php echo esc_html( moy_t( 'area_ph' ) ); ?></option>
							<?php foreach ( moy_items( 'moy_solution' ) as $moy_p ) : ?>
								<option value="<?php echo esc_attr( $moy_p->post_name ); ?>"><?php echo esc_html( moy_post_field( $moy_p->ID, 'title' ) ); ?></option>
							<?php endforeach; ?>
							<option value="other"><?php echo esc_html( moy_t( 'areas_other' ) ); ?></option>
						</select>
					</div>
					<div class="field full">
						<label for="f-msg"><?php echo esc_html( moy_t( 'f_msg' ) ); ?> <?php echo $moy_req; // phpcs:ignore ?></label>
						<textarea id="f-msg" name="message" required maxlength="4000" placeholder="<?php echo esc_attr( moy_t( 'ph_msg' ) ); ?>"></textarea>
						<div class="err" role="alert"></div>
					</div>
				</div>
				<div class="consent">
					<input id="f-consent" name="consent" type="checkbox" value="1" required>
					<div><label for="f-consent"><?php echo esc_html( moy_t( 'consent' ) ); ?></label>
						<details><summary><?php echo esc_html( moy_t( 'privacy_link' ) ); ?></summary><p style="margin:6px 0 0"><?php echo esc_html( moy_t( 'privacy_text' ) ); ?> <a href="<?php echo esc_url( moy_url( 'privacy-policy/' ) ); ?>"><?php echo esc_html( moy_t( 'privacy_read_full' ) ); ?></a></p></details>
						<div class="err" role="alert"></div></div>
				</div>
				<div class="cf-turnstile" data-theme="light"></div>
				<div class="form-actions">
					<button class="btn btn-primary btn-square btn-progress" type="submit">
						<span class="btn-prog-label"><?php echo esc_html( moy_t( 'submit' ) ); ?></span>
						<span class="btn-prog-bar" aria-hidden="true"><span class="btn-prog-track"><span class="btn-prog-fill"></span></span><span class="btn-prog-state"></span></span>
					</button>
					<p class="form-note"><?php echo esc_html( moy_t( 'form_note' ) ); ?></p>
				</div>
				<div class="form-status" role="status" tabindex="-1"></div>
			</form>
		</div>
	</div>
</section>
</main>
<?php
get_footer();
