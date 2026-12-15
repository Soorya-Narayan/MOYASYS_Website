<?php
/**
 * Bilingual editable fields.
 *
 * Each page/post stores its fields in one meta value `_moy` (an array):
 *   'hero.0.title.en' => 'Advanced Industrial…'   bilingual text
 *   'hero.0.title.ar' => 'حلول متقدمة…'
 *   'hero.0.image'    => 123                      language-neutral (image ID, link)
 *
 * Schemas below decide which boxes appear in the editor. To add a field: add it to the
 * schema, then output it in the template with moy_field() / moy_post_field().
 *
 * Field definition: key => [ label, type, lang, help ]
 *   type: text | textarea | richtext | link | image | select:key=Label,key2=Label2
 *   lang: true = English + Arabic, false = one value for both, 'ar' = Arabic only
 *         (English comes from the WordPress title/content)
 *
 * @package Moyasys
 */

defined( 'ABSPATH' ) || exit;

function moy_art_options() {
	return 'select:water=Water,flow=Flow,marine=Marine,industrial=Industrial,control=Control panel,environmental=Environmental';
}

/** Schemas for pages, chosen by role (front page, contact template, any other page). */
function moy_page_schemas() {
	$seo = array(
		'label'  => 'Search engines (SEO)',
		'fields' => array(
			'title'       => array( 'Page title in Google (max ~60 characters)', 'text', true, '' ),
			'description' => array( 'Description in Google (140–160 characters)', 'textarea', true, '' ),
		),
	);
	return array(
		'front'   => array(
			'hero'      => array(
				'label'  => 'Hero slider (top of the page)',
				'repeat' => 4,
				'item'   => 'Slide',
				'fields' => array(
					'eyebrow'    => array( 'Small heading above the title', 'text', true, '' ),
					'title'      => array( 'Title', 'text', true, 'Slide 1 title is the main H1 heading of the page' ),
					'text'       => array( 'Text', 'textarea', true, '' ),
					'btn1_label' => array( 'Blue button text', 'text', true, '' ),
					'btn1_link'  => array( 'Blue button link', 'link', false, 'e.g. contact/?type=expert or #solutions' ),
					'btn2_label' => array( 'White button text', 'text', true, '' ),
					'btn2_link'  => array( 'White button link', 'link', false, '' ),
					'image'      => array( 'Background photo (1920×1080)', 'image', false, 'Leave empty to use the built-in illustration' ),
				),
			),
			'about'     => array(
				'label'  => 'About section',
				'fields' => array(
					'kicker' => array( 'Small blue label', 'text', true, '' ),
					'title'  => array( 'Heading', 'text', true, '' ),
					'text'   => array( 'Text (blank line = new paragraph)', 'textarea', true, '' ),
				),
			),
			'stats'     => array(
				'label'  => 'Highlight cards (under About)',
				'repeat' => 4,
				'item'   => 'Card',
				'fields' => array(
					'title' => array( 'Title', 'text', true, '' ),
					'text'  => array( 'Text', 'text', true, '' ),
				),
			),
			'sol'       => array(
				'label'  => 'Solutions section heading',
				'note'   => 'The cards themselves are edited under Solutions in the left menu.',
				'fields' => array(
					'kicker' => array( 'Small blue label', 'text', true, '' ),
					'title'  => array( 'Heading', 'text', true, '' ),
					'lead'   => array( 'Intro text', 'textarea', true, '' ),
				),
			),
			'ind'       => array(
				'label'  => 'Industries section heading',
				'note'   => 'The industries themselves are edited under Industries in the left menu.',
				'fields' => array(
					'kicker' => array( 'Small blue label', 'text', true, '' ),
					'title'  => array( 'Heading', 'text', true, '' ),
					'lead'   => array( 'Intro text', 'textarea', true, '' ),
				),
			),
			'why'       => array(
				'label'  => 'Why Moyasys section',
				'fields' => array(
					'kicker' => array( 'Small blue label', 'text', true, '' ),
					'title'  => array( 'Heading', 'text', true, '' ),
					'text'   => array( 'Text', 'textarea', true, '' ),
				),
			),
			'why_items' => array(
				'label'  => 'Why Moyasys checklist',
				'repeat' => 5,
				'item'   => 'Point',
				'fields' => array(
					'title' => array( 'Title', 'text', true, 'Leave empty to hide this point' ),
					'text'  => array( 'Text', 'text', true, '' ),
				),
			),
			'cta'       => array(
				'label'  => 'Call-to-action banner (bottom of the page)',
				'fields' => array(
					'title' => array( 'Heading', 'text', true, '' ),
					'text'  => array( 'Text', 'textarea', true, '' ),
				),
			),
			'seo'       => $seo,
		),
		'contact' => array(
			'hero'  => array(
				'label'  => 'Page header',
				'fields' => array(
					'title' => array( 'Heading', 'text', true, '' ),
					'sub'   => array( 'Text under the heading', 'text', true, '' ),
					'image' => array( 'Background photo (1920×600)', 'image', false, '' ),
				),
			),
			'intro' => array(
				'label'  => 'Contact details column',
				'note'   => 'Phone, email, address and hours are edited in Settings → Moyasys.',
				'fields' => array(
					'kicker' => array( 'Small blue label', 'text', true, '' ),
					'title'  => array( 'Heading', 'text', true, '' ),
					'text'   => array( 'Intro text', 'textarea', true, '' ),
				),
			),
			'form'  => array(
				'label'  => 'Inquiry form',
				'fields' => array(
					'title' => array( 'Form heading', 'text', true, '' ),
					'text'  => array( 'Form intro', 'text', true, '' ),
				),
			),
			'seo'   => $seo,
		),
		'page'    => array(
			'ar'  => array(
				'label'  => 'Arabic version',
				'note'   => 'The English title and text are edited above. Enter the Arabic version here.',
				'fields' => array(
					'title'   => array( 'Arabic title', 'text', 'ar', '' ),
					'content' => array( 'Arabic text', 'richtext', 'ar', '' ),
				),
			),
			'seo' => $seo,
		),
	);
}

/** Schemas for Solutions and Industries. English title/image use the WordPress title and featured image. */
function moy_post_schemas() {
	return array(
		'moy_solution' => array(
			'main' => array(
				'label'  => 'Card content',
				'note'   => 'English title = the title above. Photo = "Featured image" (1280×720). Order = "Order" under Page Attributes.',
				'fields' => array(
					'title'   => array( 'Arabic title', 'text', 'ar', '' ),
					'desc'    => array( 'Short description', 'textarea', true, '' ),
					'tech'    => array( 'Technologies (separate with ·)', 'textarea', true, '' ),
					'markets' => array( 'Markets served (separate with ·)', 'textarea', true, '' ),
					'art'     => array( 'Illustration when there is no photo', moy_art_options(), false, '' ),
				),
			),
		),
		'moy_industry' => array(
			'main' => array(
				'label'  => 'Industry content',
				'note'   => 'English title = the title above. Photo = "Featured image" (600×600, shown as a circle).',
				'fields' => array(
					'title' => array( 'Arabic title', 'text', 'ar', '' ),
					'desc'  => array( 'Short description', 'textarea', true, '' ),
					'art'   => array( 'Illustration when there is no photo', moy_art_options(), false, '' ),
				),
			),
		),
	);
}

/** Which schema applies to a post (or null). */
function moy_schema_for( $post ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return null;
	}
	$posts = moy_post_schemas();
	if ( isset( $posts[ $post->post_type ] ) ) {
		return $posts[ $post->post_type ];
	}
	if ( 'page' !== $post->post_type ) {
		return null;
	}
	$pages = moy_page_schemas();
	if ( (int) get_option( 'page_on_front' ) === $post->ID ) {
		return $pages['front'];
	}
	if ( 'templates/contact.php' === get_page_template_slug( $post ) ) {
		return $pages['contact'];
	}
	return $pages['page'];
}

// ---------------------------------------------------------------- getters

/** Raw stored field array for a post. */
function moy_data( $post_id ) {
	static $cache = array();
	if ( ! isset( $cache[ $post_id ] ) ) {
		$d                  = get_post_meta( $post_id, '_moy', true );
		$cache[ $post_id ] = is_array( $d ) ? $d : array();
	}
	return $cache[ $post_id ];
}

/**
 * Field value in the current language with English fallback.
 * moy_post_field( $id, 'hero.0.title' ), moy_post_field( $id, 'hero.0.image' )
 */
function moy_post_field( $post_id, $key, $lang = null ) {
	$lang = $lang ? $lang : moy_lang();
	$d    = moy_data( $post_id );
	if ( 'title' === $key ) {
		if ( 'en' !== $lang ) {
			foreach ( array( "main.title.$lang", "ar.title.$lang", "title.$lang" ) as $k ) {
				if ( isset( $d[ $k ] ) && '' !== $d[ $k ] ) {
					return $d[ $k ];
				}
			}
		}
		return get_the_title( $post_id );
	}
	if ( isset( $d[ "$key.$lang" ] ) && '' !== $d[ "$key.$lang" ] ) {
		return $d[ "$key.$lang" ];
	}
	if ( 'content' === $key ) {
		if ( 'en' !== $lang && isset( $d[ "ar.content.$lang" ] ) && '' !== $d[ "ar.content.$lang" ] ) {
			return apply_filters( 'the_content', $d[ "ar.content.$lang" ] );
		}
		return apply_filters( 'the_content', get_post_field( 'post_content', $post_id ) );
	}
	if ( isset( $d[ "$key.en" ] ) && '' !== $d[ "$key.en" ] ) {
		return $d[ "$key.en" ];
	}
	return isset( $d[ $key ] ) ? $d[ $key ] : '';
}

/** Field of the page being viewed. */
function moy_field( $key, $lang = null ) {
	return moy_post_field( get_queried_object_id(), $key, $lang );
}

// ---------------------------------------------------------------- admin UI

// Classic editing screen for pages and our content types (meta boxes work best there).
add_filter(
	'use_block_editor_for_post_type',
	function ( $use, $type ) {
		return in_array( $type, array( 'page', 'moy_solution', 'moy_industry', 'moy_inquiry' ), true ) ? false : $use;
	},
	10,
	2
);

add_action(
	'add_meta_boxes',
	function ( $post_type, $post ) {
		$schema = moy_schema_for( $post );
		if ( ! $schema ) {
			return;
		}
		$first = true;
		foreach ( $schema as $gkey => $group ) {
			add_meta_box(
				'moy_' . $gkey,
				$group['label'],
				function ( $p ) use ( $gkey, $group, &$first ) {
					if ( $first ) {
						wp_nonce_field( 'moy_fields', 'moy_fields_nonce' );
						$first = false;
					}
					moy_render_group( $p, $gkey, $group );
				},
				$post_type,
				'normal',
				'high'
			);
		}
	},
	10,
	2
);

function moy_render_group( $post, $gkey, $group ) {
	$d = moy_data( $post->ID );
	if ( ! empty( $group['note'] ) ) {
		echo '<p class="moy-note">' . esc_html( $group['note'] ) . '</p>';
	}
	$repeat = isset( $group['repeat'] ) ? (int) $group['repeat'] : 0;
	$items  = $repeat ? range( 0, $repeat - 1 ) : array( null );
	foreach ( $items as $i ) {
		$prefix = null === $i ? $gkey : "$gkey.$i";
		if ( null !== $i ) {
			$sum = $d[ "$prefix.title.en" ] ?? '';
			printf( '<details class="moy-item"%s><summary>%s %d%s</summary>', 0 === $i ? ' open' : '', esc_html( $group['item'] ), $i + 1, $sum ? ': ' . esc_html( wp_trim_words( $sum, 8 ) ) : '' );
		}
		foreach ( $group['fields'] as $fkey => $f ) {
			moy_render_field( "$prefix.$fkey", $f, $d );
		}
		if ( null !== $i ) {
			echo '</details>';
		}
	}
}

function moy_render_field( $key, $f, $d ) {
	list( $label, $type, $lang, $help ) = array_pad( $f, 4, '' );
	echo '<div class="moy-field"><div class="moy-label">' . esc_html( $label ) . '</div>';
	if ( 'image' === $type ) {
		$id  = (int) ( $d[ $key ] ?? 0 );
		$src = $id ? wp_get_attachment_image_url( $id, 'medium' ) : '';
		printf(
			'<div class="moy-image"><input type="hidden" name="moy[%1$s]" value="%2$s"><img src="%3$s" alt=""%4$s><button type="button" class="button moy-pick">Choose image</button> <button type="button" class="button-link moy-clear"%4$s>Remove</button></div>',
			esc_attr( $key ),
			$id ? esc_attr( $id ) : '',
			esc_url( $src ),
			$src ? '' : ' hidden'
		);
	} elseif ( true === $lang ) {
		echo '<div class="moy-bi">';
		foreach ( array( 'en' => 'English', 'ar' => 'العربية' ) as $l => $ln ) {
			echo '<label class="moy-bi-col"' . ( 'ar' === $l ? ' dir="rtl"' : '' ) . '><span>' . esc_html( $ln ) . '</span>';
			moy_admin_input( "moy[$key.$l]", $d[ "$key.$l" ] ?? '', 'link' === $type ? 'text' : $type, 'ar' === $l );
			echo '</label>';
		}
		echo '</div>';
	} elseif ( 'ar' === $lang ) {
		if ( 'richtext' === $type ) {
			echo '<div dir="rtl" class="moy-rich">';
			wp_editor( $d[ "$key.ar" ] ?? '', 'moy_' . md5( $key ), array( 'textarea_name' => "moy[$key.ar]", 'textarea_rows' => 12, 'media_buttons' => true ) );
			echo '</div>';
		} else {
			echo '<div dir="rtl">';
			moy_admin_input( "moy[$key.ar]", $d[ "$key.ar" ] ?? '', $type, true );
			echo '</div>';
		}
	} else {
		moy_admin_input( "moy[$key]", $d[ $key ] ?? '', 'link' === $type ? 'text' : $type, false );
	}
	if ( $help ) {
		echo '<p class="description">' . esc_html( $help ) . '</p>';
	}
	echo '</div>';
}

add_action(
	'save_post',
	function ( $post_id, $post ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! isset( $_POST['moy_fields_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['moy_fields_nonce'] ) ), 'moy_fields' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		$schema = moy_schema_for( $post );
		if ( ! $schema ) {
			return;
		}
		$in  = isset( $_POST['moy'] ) && is_array( $_POST['moy'] ) ? wp_unslash( $_POST['moy'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitised per field below.
		$out = moy_data( $post_id );
		foreach ( $schema as $gkey => $group ) {
			$repeat = isset( $group['repeat'] ) ? (int) $group['repeat'] : 0;
			$items  = $repeat ? range( 0, $repeat - 1 ) : array( null );
			foreach ( $items as $i ) {
				$prefix = null === $i ? $gkey : "$gkey.$i";
				foreach ( $group['fields'] as $fkey => $f ) {
					$type  = $f[1];
					$lang  = $f[2];
					$names = true === $lang ? array( "$prefix.$fkey.en", "$prefix.$fkey.ar" ) : ( 'ar' === $lang ? array( "$prefix.$fkey.ar" ) : array( "$prefix.$fkey" ) );
					foreach ( $names as $name ) {
						$out[ $name ] = moy_sanitize_field( $in[ $name ] ?? '', $type );
					}
				}
			}
		}
		update_post_meta( $post_id, '_moy', $out );
	},
	10,
	2
);

function moy_sanitize_field( $v, $type ) {
	$v = is_string( $v ) ? $v : '';
	if ( 'image' === $type ) {
		return $v ? absint( $v ) : '';
	}
	if ( 'textarea' === $type ) {
		return sanitize_textarea_field( $v );
	}
	if ( 'richtext' === $type ) {
		return wp_kses_post( $v );
	}
	if ( 'link' === $type ) {
		$v = trim( $v );
		return preg_match( '~^(#[\w-]+|[\w\-/]*/?(\?[\w=&%.\-]*)?(#[\w-]+)?|https?://\S+|mailto:\S+|tel:\+?[\d]+)$~', $v ) ? $v : '';
	}
	if ( 0 === strpos( $type, 'select:' ) ) {
		$allowed = array_map( fn( $o ) => explode( '=', $o, 2 )[0], explode( ',', substr( $type, 7 ) ) );
		return in_array( $v, $allowed, true ) ? $v : $allowed[0];
	}
	return sanitize_text_field( $v );
}

// Admin assets for our edit screens and the settings page.
add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		$screen = get_current_screen();
		$ours   = $screen && ( in_array( $screen->post_type, array( 'page', 'moy_solution', 'moy_industry', 'moy_inquiry' ), true ) || 'settings_page_moyasys' === $hook || 'appearance_page_moyasys-setup' === $hook );
		if ( ! $ours ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'moy-admin', MOY_URI . '/assets/css/admin.css', array(), MOY_VERSION );
		wp_enqueue_script( 'moy-admin', MOY_URI . '/assets/js/admin.js', array( 'jquery' ), MOY_VERSION, true );
	}
);

// On the Home and Contact pages the main text editor is not used: hide it and link to both languages.
add_action(
	'edit_form_after_title',
	function ( $post ) {
		if ( 'page' !== $post->post_type || 'publish' !== $post->post_status ) {
			return;
		}
		$front = (int) get_option( 'page_on_front' ) === $post->ID;
		$uri   = $front ? '' : get_page_uri( $post ) . '/';
		printf(
			'<p class="moy-viewlinks">View on the website: <a href="%1$s" target="_blank">English</a> · <a href="%2$s" target="_blank">العربية</a></p>',
			esc_url( home_url( '/en/' . $uri ) ),
			esc_url( home_url( '/ar/' . $uri ) )
		);
		if ( $front || 'templates/contact.php' === get_page_template_slug( $post ) ) {
			echo '<style>#postdivrich{display:none}</style>';
		}
	}
);
