<?php
/**
 * SEO: page titles, meta descriptions, canonical + hreflang (en/ar), Open Graph,
 * structured data (JSON-LD) and a bilingual sitemap at /sitemap.xml.
 * If Yoast SEO or Rank Math is installed later, the theme leaves titles/meta/canonical to it
 * but keeps hreflang and the bilingual sitemap.
 *
 * @package Moyasys
 */

defined( 'ABSPATH' ) || exit;

function moy_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || class_exists( 'RankMath' );
}

/** Title and description of the current view. */
function moy_seo_meta() {
	if ( is_404() ) {
		return array( moy_t( 'nf_title' ), moy_t( 'nf_p' ) );
	}
	$id    = get_queried_object_id();
	$title = $id ? moy_post_field( $id, 'seo.title' ) : '';
	$desc  = $id ? moy_post_field( $id, 'seo.description' ) : '';
	if ( ! $title && $id ) {
		$name  = 'ar' === moy_lang() ? moy_post_field( $id, 'ar.title', 'ar' ) : '';
		$title = ( $name ? $name : get_the_title( $id ) ) . ' | ' . moy_t( 'brand_name' );
	}
	return array( $title ? $title : moy_t( 'brand_name' ), $desc );
}

add_filter(
	'pre_get_document_title',
	function ( $t ) {
		return moy_seo_plugin_active() ? $t : moy_seo_meta()[0];
	}
);

remove_action( 'wp_head', 'rel_canonical' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );

add_action(
	'wp_head',
	function () {
		list( $title, $desc ) = moy_seo_meta();
		$lang                 = moy_lang();
		$url                  = moy_url_for( $lang );
		if ( is_404() ) {
			echo '<meta name="robots" content="noindex">' . "\n";
			return;
		}
		if ( ! moy_seo_plugin_active() ) {
			if ( $desc ) {
				echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
			}
			echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
			$og = array(
				'og:type'        => 'website',
				'og:site_name'   => moy_t( 'brand_name' ),
				'og:title'       => $title,
				'og:description' => $desc,
				'og:url'         => $url,
				'og:image'       => MOY_URI . '/assets/img/og-image.jpg',
				'og:locale'      => 'ar' === $lang ? 'ar_SA' : 'en_US',
			);
			foreach ( $og as $k => $v ) {
				if ( $v ) {
					echo '<meta property="' . esc_attr( $k ) . '" content="' . esc_attr( $v ) . '">' . "\n";
				}
			}
			echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
		}
		foreach ( MOY_LANGS as $l ) {
			echo '<link rel="alternate" hreflang="' . esc_attr( $l ) . '" href="' . esc_url( moy_url_for( $l ) ) . '">' . "\n";
		}
		echo '<link rel="alternate" hreflang="x-default" href="' . esc_url( moy_url_for( 'en' ) ) . '">' . "\n";

		// Structured data.
		$home  = home_url( '/' );
		$graph = array(
			array(
				'@type'         => 'Organization',
				'@id'           => $home . '#org',
				'name'          => moy_t( 'brand_name' ),
				'alternateName' => 'ar' === $lang ? 'Moyasys Controls' : 'شركة موياسيس كونترولز',
				'url'           => $home,
				'logo'         => MOY_URI . '/assets/img/logo.svg',
				'email'        => moy_opt( 'email' ),
				'contactPoint' => array(
					'@type'             => 'ContactPoint',
					'telephone'         => moy_opt( 'phone_tel' ),
					'contactType'       => 'sales',
					'areaServed'        => 'SA',
					'availableLanguage' => array( 'English', 'Arabic' ),
				),
			),
			array(
				'@type'      => 'WebSite',
				'@id'        => $home . '#site',
				'url'        => $home,
				'name'       => moy_t( 'brand_name' ),
				'inLanguage' => array( 'en', 'ar' ),
				'publisher'  => array( '@id' => $home . '#org' ),
			),
			array(
				'@type'       => is_page_template( 'templates/contact.php' ) ? 'ContactPage' : 'WebPage',
				'url'         => $url,
				'name'        => $title,
				'description' => $desc,
				'inLanguage'  => $lang,
				'isPartOf'    => array( '@id' => $home . '#site' ),
			),
		);
		if ( ! is_front_page() ) {
			$graph[] = array(
				'@type'           => 'BreadcrumbList',
				'itemListElement' => array(
					array( '@type' => 'ListItem', 'position' => 1, 'name' => moy_t( 'crumb_home' ), 'item' => moy_url() ),
					array( '@type' => 'ListItem', 'position' => 2, 'name' => wp_strip_all_tags( $title ), 'item' => $url ),
				),
			);
		}
		echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
	},
	2
);

// ---------------------------------------------------------------- sitemap
add_filter( 'wp_sitemaps_enabled', '__return_false' );

add_action(
	'init',
	function () {
		add_rewrite_rule( '^sitemap\.xml$', 'index.php?moy_sitemap=1', 'top' );
	}
);
add_filter(
	'query_vars',
	function ( $v ) {
		$v[] = 'moy_sitemap';
		return $v;
	}
);

add_action(
	'template_redirect',
	function () {
		if ( ! get_query_var( 'moy_sitemap' ) ) {
			return;
		}
		$front = (int) get_option( 'page_on_front' );
		$pages = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => 200, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
		header( 'Content-Type: application/xml; charset=UTF-8' );
		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
		foreach ( $pages as $p ) {
			$path = $p->ID === $front ? '' : get_page_uri( $p ) . '/';
			foreach ( MOY_LANGS as $l ) {
				echo "  <url>\n    <loc>" . esc_url( home_url( "/$l/$path" ) ) . "</loc>\n";
				echo '    <lastmod>' . esc_html( get_post_modified_time( 'Y-m-d', true, $p ) ) . "</lastmod>\n";
				foreach ( MOY_LANGS as $alt ) {
					echo '    <xhtml:link rel="alternate" hreflang="' . esc_attr( $alt ) . '" href="' . esc_url( home_url( "/$alt/$path" ) ) . '"/>' . "\n";
				}
				echo '    <xhtml:link rel="alternate" hreflang="x-default" href="' . esc_url( home_url( "/en/$path" ) ) . '"/>' . "\n";
				echo "  </url>\n";
			}
		}
		echo "</urlset>\n";
		exit;
	},
	0
);

add_filter(
	'robots_txt',
	function ( $out, $public ) {
		if ( $public ) {
			$out .= "\nSitemap: " . home_url( '/sitemap.xml' ) . "\n";
		}
		return $out;
	},
	10,
	2
);
