<?php
/**
 * Site footer, floating WhatsApp button, back-to-top and cookie consent.
 *
 * @package Moyasys
 */

defined( 'ABSPATH' ) || exit;
$moy_email = moy_opt( 'email' );
?>
<footer class="site-footer">
	<div class="container footer-top">
		<div>
			<?php moy_brand( true ); ?>
			<p><?php echo esc_html( moy_opt( 'footer_about' ) ); ?></p>
		</div>
		<div>
			<h3><?php echo esc_html( moy_t( 'explore' ) ); ?></h3>
			<ul>
				<?php foreach ( array_slice( moy_nav_items(), 1 ) as $moy_item ) : ?>
					<?php $moy_href = 'contact/' === $moy_item[2] ? moy_contact_url() : home_url( '/' . moy_lang() . '/' ) . $moy_item[2]; ?>
					<li><a href="<?php echo esc_url( $moy_href ); ?>"><?php echo esc_html( $moy_item[1] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</div>
		<div>
			<h3><?php echo esc_html( moy_t( 'connect' ) ); ?></h3>
			<ul>
				<li><a href="<?php echo esc_url( moy_contact_url() ); ?>"><?php echo esc_html( moy_t( 'nav_contact' ) ); ?></a></li>
				<?php if ( $moy_email ) : ?>
					<li><a href="mailto:<?php echo esc_attr( $moy_email ); ?>"><?php echo esc_html( $moy_email ); ?></a></li>
				<?php endif; ?>
				<li><a href="<?php echo esc_url( moy_whatsapp_url() ); ?>" target="_blank" rel="noopener">WhatsApp ↗</a></li>
			</ul>
		</div>
		<div>
			<h3><?php echo esc_html( moy_t( 'lbl_phone' ) ); ?></h3>
			<ul>
				<li><a class="ltr" href="tel:<?php echo esc_attr( moy_opt( 'phone_tel' ) ); ?>"><?php echo esc_html( moy_opt( 'phone_display' ) ); ?></a></li>
				<li><span><?php echo esc_html( moy_opt( 'hours' ) ); ?></span></li>
			</ul>
		</div>
	</div>
	<div class="container footer-bottom">
		<span>© <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php echo esc_html( moy_t( 'brand_name' ) ); ?>. <?php echo esc_html( moy_t( 'rights' ) ); ?> · <a href="<?php echo esc_url( moy_url( 'privacy-policy/' ) ); ?>"><?php echo esc_html( moy_t( 'privacy_policy' ) ); ?></a> · <button type="button" data-open-consent><?php echo esc_html( moy_t( 'cookie_settings' ) ); ?></button></span>
		<span><?php echo esc_html( moy_t( 'credit' ) ); ?> <a href="https://www.mexautomation.in" rel="noopener" target="_blank">MEX AI</a></span>
	</div>
</footer>
<button class="to-top" type="button" aria-label="<?php echo esc_attr( moy_t( 'to_top' ) ); ?>"><?php echo moy_icon( 'up' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
<a class="wa-float" href="<?php echo esc_url( moy_whatsapp_url() ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( moy_t( 'wa_float' ) ); ?>"><?php echo moy_whatsapp_icon(); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( moy_t( 'wa_float' ) ); ?></span></a>
<div class="consent-bar" role="dialog" aria-live="polite" aria-label="<?php echo esc_attr( moy_t( 'cookie_settings' ) ); ?>">
	<p><?php echo esc_html( moy_t( 'consent_text' ) ); ?></p>
	<div class="consent-actions">
		<button class="btn btn-primary" type="button" data-consent="granted"><?php echo esc_html( moy_t( 'accept' ) ); ?></button>
		<button class="btn btn-outline" type="button" data-consent="denied"><?php echo esc_html( moy_t( 'reject' ) ); ?></button>
	</div>
</div>
<?php wp_footer(); ?>
</body>
</html>
