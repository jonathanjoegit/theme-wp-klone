<?php
/**
 * KLONE — thème adapté de la base WordPress Klonosphere.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'klone', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	set_post_thumbnail_size( 1200, 630, true );
} );

add_action( 'wp_enqueue_scripts', function () {
	$version = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'klone-fonts', 'https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;500;600;700;800&family=DM+Sans:wght@400;500;600;700&display=swap', array(), null );
	wp_enqueue_style( 'klone-theme', get_stylesheet_uri(), array( 'klone-fonts' ), $version );
	wp_enqueue_script( 'klone-theme', get_template_directory_uri() . '/assets/js/app.js', array(), $version, array( 'in_footer' => true, 'strategy' => 'defer' ) );
} );

/** Return a saved text or URL setting, with its supplied initial value. */
function klone_option( $key, $default = '' ) {
	$value = get_theme_mod( 'klone_' . $key, $default );
	return is_string( $value ) ? $value : $default;
}
function klone_enabled( $key, $default = true ) {
	return (bool) get_theme_mod( 'klone_' . $key, $default );
}

/** Sections controlled from the single homepage structure screen. */
function klone_home_section_labels() {
	return array(
		'music' => 'Music',
		'videos' => 'Videos',
		'tour' => 'Tour Dates',
		'store' => 'Store',
		'newsletter' => 'Newsletter',
		'contact' => 'Contact',
	);
}

/** Return the saved section order, keeping newly added sections at the end. */
function klone_home_section_order() {
	$labels = klone_home_section_labels();
	$raw = get_theme_mod( 'klone_section_order', null );
	$saved = is_string( $raw ) ? json_decode( $raw, true ) : array();
	$order = array();
	if ( is_array( $saved ) ) {
		foreach ( $saved as $slug ) {
			if ( is_string( $slug ) && isset( $labels[ $slug ] ) && ! in_array( $slug, $order, true ) ) { $order[] = $slug; }
		}
	}
	return array_merge( $order, array_values( array_diff( array_keys( $labels ), $order ) ) );
}

/** Keep numbered section eyebrows aligned with visible sections after reordering. */
function klone_section_eyebrow( $slug, $key, $default ) {
	$text = klone_option( $key, $default );
	if ( ! preg_match( '/^\s*\d+\s*\/\s*/', $text ) ) { return $text; }
	$number = 0;
	foreach ( klone_home_section_order() as $ordered_slug ) {
		if ( ! klone_enabled( 'show_' . $ordered_slug, true ) ) { continue; }
		$number++;
		if ( $slug === $ordered_slug ) { break; }
	}
	return preg_replace( '/^\s*\d+\s*\/\s*/', sprintf( '%02d / ', $number ), $text, 1 );
}

function klone_link_option( $key, $default = '' ) {
	$url = klone_option( $key, $default );
	if ( '' === $url ) { return ''; }
	if ( 0 === strpos( $url, '#' ) ) { return home_url( '/' ) . $url; }
	if ( 0 === strpos( $url, '//' ) ) { return set_url_scheme( $url ); }
	if ( wp_parse_url( $url, PHP_URL_SCHEME ) ) { return $url; }
	return home_url( $url );
}
function klone_link_is_external( $url ) {
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	$site_host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
	return '' !== $host && $host !== $site_host;
}
/** Open external links in page content and embeds safely in a new tab. */
function klone_external_links_new_tab( $html ) {
	if ( ! is_string( $html ) || '' === $html || ! class_exists( 'WP_HTML_Tag_Processor' ) ) { return $html; }
	$processor = new WP_HTML_Tag_Processor( $html );
	while ( $processor->next_tag( 'A' ) ) {
		$url = $processor->get_attribute( 'href' );
		if ( ! is_string( $url ) || ! klone_link_is_external( $url ) ) { continue; }
		$processor->set_attribute( 'target', '_blank' );
		$rel = strtolower( (string) $processor->get_attribute( 'rel' ) );
		$rel_tokens = preg_split( '/\s+/', trim( $rel ), -1, PREG_SPLIT_NO_EMPTY );
		$rel_tokens[] = 'noopener';
		$rel_tokens[] = 'noreferrer';
		$processor->set_attribute( 'rel', implode( ' ', array_unique( $rel_tokens ) ) );
	}
	return $processor->get_updated_html();
}
add_filter( 'the_content', 'klone_external_links_new_tab', 20 );
function klone_sanitize_embed_markup( $value ) {
	return is_string( $value ) ? trim( $value ) : '';
}
/** Make Songkick's embedded widget use the site's dark palette, including previously saved embed code. */
function klone_songkick_markup( $markup ) {
	if ( ! is_string( $markup ) || '' === trim( $markup ) ) { return ''; }
	$attributes = array(
		'data-theme' => 'dark',
		'data-detect-style' => 'off',
		'data-background-color' => 'rgba(8,11,16,1)',
		'data-font-color' => 'rgba(243,240,236,1)',
		'data-button-bg-color' => 'rgba(181,155,100,1)',
		'data-button-text-color' => 'rgba(8,11,16,1)',
	);
	foreach ( $attributes as $name => $value ) {
		$quoted_name = preg_quote( $name, '/' );
		if ( preg_match( '/\\b' . $quoted_name . '\\s*=\\s*"[^"]*"/i', $markup ) ) {
			$markup = preg_replace( '/\\b' . $quoted_name . '\\s*=\\s*"[^"]*"/i', $name . '="' . $value . '"', $markup, 1 );
		} else {
			$markup = preg_replace( '/<a\\b/i', '<a ' . $name . '="' . $value . '"', $markup, 1 );
		}
	}
	return $markup;
}
function klone_youtube_video_id( $url ) {
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	$path = (string) wp_parse_url( $url, PHP_URL_PATH );
	if ( ! in_array( $host, array( 'youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtu.be', 'youtube-nocookie.com', 'www.youtube-nocookie.com' ), true ) ) { return ''; }
	$id = '';
	if ( 'youtu.be' === $host || 'www.youtu.be' === $host ) {
		$id = trim( $path, '/' );
	} else {
		parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
		if ( ! empty( $query['v'] ) ) { $id = $query['v']; }
		elseif ( preg_match( '#^/(?:embed|shorts|live)/([A-Za-z0-9_-]{6,20})#', $path, $matches ) ) { $id = $matches[1]; }
	}
	return preg_match( '/^[A-Za-z0-9_-]{6,20}$/', $id ) ? $id : '';
}
function klone_youtube_iframe( $id, $title ) {
	if ( ! preg_match( '/^[A-Za-z0-9_-]{6,20}$/', $id ) ) { return ''; }
	return sprintf( '<iframe src="https://www.youtube-nocookie.com/embed/%1$s?rel=0" title="%2$s" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>', esc_attr( $id ), esc_attr( $title ) );
}
function klone_social_links( $context = 'header' ) {
	$networks = array(
		'facebook' => array( 'Facebook', 'https://www.facebook.com/KLONEBAND', '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="11" fill="#1877f2"/><path fill="#fff" d="M13.7 21v-8h2.7l.4-3.1h-3.1V8c0-.9.3-1.5 1.6-1.5H17V3.7c-.3 0-1.3-.1-2.5-.1-2.5 0-4.2 1.5-4.2 4.3v2.1H7.5V13h2.8v8z"/></svg>' ),
		'instagram' => array( 'Instagram', 'https://www.instagram.com/', '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.5" cy="6.5" r="1.2" fill="currentColor"/></svg>' ),
		'spotify' => array( 'Spotify', 'https://open.spotify.com/search/KLONE', '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="11" fill="#1ed760"/><path d="M5.5 9c4.5-1.4 9.7-.8 13.3 1.3M6.5 12c3.7-1.1 8-.6 11 1.1M7.3 15c2.8-.8 5.9-.4 8.2.8" fill="none" stroke="#07120b" stroke-width="1.6" stroke-linecap="round"/></svg>' ),
		'youtube' => array( 'YouTube', 'https://www.youtube.com/@KLONEBAND', '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#f00" d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.6 12 3.6 12 3.6s-7.5 0-9.4.5A3 3 0 0 0 .5 6.2 31 31 0 0 0 0 12a31 31 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 0 0 2.1-2.1A31 31 0 0 0 24 12a31 31 0 0 0-.5-5.8Z"/><path fill="#fff" d="m9.6 15.6 6.2-3.6-6.2-3.6z"/></svg>' ),
		'tiktok' => array( 'TikTok', '', '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#25f4ee" d="M19.6 7.1a6.8 6.8 0 0 1-4.1-1.4v9.1a6.1 6.1 0 1 1-5.3-6.1v3.2a2.9 2.9 0 1 0 2.1 2.8V2.5h3.2c.3 2.3 1.8 4.1 4.1 4.5z"/><path fill="#fe2c55" d="M18.1 8.6a6.7 6.7 0 0 1-2.6-1.1v8.7a6.1 6.1 0 1 1-5.3-6.1v3.2a2.9 2.9 0 1 0 2.1 2.8V4.9h3.2c.3 1.8 1.2 3 2.6 3.7z"/><path fill="#fff" d="M17.9 7.2a6.7 6.7 0 0 1-2.4-3.1h-2.3v11.4a2.9 2.9 0 1 1-2.9-2.9c.4 0 .8.1 1.1.2V9.5a6.1 6.1 0 1 0 5 6V8.8c.8.5 1.7.8 2.7.9V7.3z"/></svg>' ),
	);
	foreach ( $networks as $key => $network ) {
		$url = klone_option( 'social_' . $key, $network[1] );
		if ( ! klone_enabled( 'social_' . $key . '_show', true ) || '' === $url || '#' === trim( $url ) ) { continue; }
		printf( '<a class="social-icon social-%1$s" href="%2$s" target="_blank" rel="noopener noreferrer" aria-label="%3$s" title="%3$s">%4$s</a>', esc_attr( $key ), esc_url( $url ), esc_attr( $network[0] ), $network[2] );
	}
}

// Editors and administrators can edit pages; reuse this core capability for theme settings.
add_filter( 'map_meta_cap', function ( $caps, $cap, $user_id ) {
	if ( 'customize' === $cap && user_can( $user_id, 'edit_pages' ) ) { return array( 'edit_pages' ); }
	return $caps;
}, 10, 3 );

/** Complete editable field map shared by the Customizer and the KLONE settings screen. */
function klone_content_fields() {
	return array(
		'branding' => array( 'Identité et menu', array(
			'logo' => array( 'Logo KLONE', 'image', get_template_directory_uri() . '/assets/img/logo-transparent.png' ),
			'hero_kicker' => array( 'Texte au-dessus du titre', 'text', 'The new album' ),
			'hero_title' => array( 'Titre principal', 'text', 'The Moon Is Witness' ),
			'hero_date' => array( 'Date / label sous le titre', 'text', 'March 12, 2027 · V2 Records' ),
			'hero_image' => array( 'Image de fond de l’accueil', 'image', get_template_directory_uri() . '/assets/img/album.jpg' ),
			'hero_music_label' => array( 'Bouton accueil : musique', 'text', 'Discover the album' ),
			'hero_music_url' => array( 'Bouton accueil : lien musique', 'url', '#music' ),
			'hero_store_label' => array( 'Bouton accueil : boutique', 'text', 'Music & merch' ),
			'hero_scroll_label' => array( 'Texte du lien pour faire défiler', 'text', 'Explore' ), 'hero_scroll_url' => array( 'Destination du lien pour faire défiler', 'url', '#music' ),
			'nav_music' => array( 'Menu : musique', 'text', 'Music' ), 'nav_music_url' => array( 'Menu : destination musique', 'url', '#music' ),
			'nav_videos' => array( 'Menu : vidéos', 'text', 'Videos' ), 'nav_videos_url' => array( 'Menu : destination vidéos', 'url', '#videos' ),
			'nav_tour' => array( 'Menu : dates', 'text', 'Tour Dates' ), 'nav_tour_url' => array( 'Menu : destination dates', 'url', '#tour' ),
			'nav_store' => array( 'Menu : boutique (lien direct vers le store)', 'text', 'Store' ),
			'nav_newsletter' => array( 'Menu : newsletter', 'text', 'Newsletter' ), 'nav_newsletter_url' => array( 'Menu : destination newsletter', 'url', '#newsletter' ),
			'nav_contact' => array( 'Menu : contact', 'text', 'Contact' ), 'nav_contact_url' => array( 'Menu : destination contact', 'url', '#contact' ),
		) ),
		'album' => array( 'Album', array(
			'album_eyebrow' => array( 'Petit titre', 'text', '01 / The new record' ),
			'album_heading' => array( 'Titre de section', 'text', 'Music' ),
			'album_title' => array( 'Titre de l’album', 'text', 'The Moon Is Witness' ),
			'album_release' => array( 'Date de sortie et label', 'text', '12 March 2027 · V2 Records' ),
			'album_description' => array( 'Présentation de l’album', 'textarea', 'Nine tracks exploring the space between light and darkness. Produced by Francis Castes. Available on vinyl LP and CD digipack.' ),
			'album_tracks' => array( 'Liste des titres (un titre par ligne)', 'textarea', "Emergence\nWavering\nUnchained\nMirage\nThe Guardian Of Your Sun\nMoonlight\nSeeds Of Silence\nMolt\nLost Horizon" ),
			'album_image' => array( 'Pochette de l’album', 'image', get_template_directory_uri() . '/assets/img/album.jpg' ),
			'music_url' => array( 'Lien du bouton éditions', 'url', '#store' ),
			'music_button' => array( 'Texte du bouton', 'text', 'Explore editions' ),
			'presave_label' => array( 'Texte du bouton pré-enregistrement', 'text', 'Pre-save the new album' ),
			'presave_url' => array( 'Lien du pré-enregistrement', 'url', 'https://orcd.co/the-moon-is-witness-klone' ),
		) ),
		'videos' => array( 'Vidéos YouTube', array(
			'videos_eyebrow' => array( 'Petit titre', 'text', '02 / Watch' ), 'videos_heading' => array( 'Titre de section', 'text', 'Videos' ), 'videos_intro' => array( 'Texte d’introduction', 'textarea', 'Official music videos, visualizers and live performances.' ),
			'video_1_title' => array( 'Vidéo 1 : titre', 'text', 'Unchained' ), 'video_1_label' => array( 'Vidéo 1 : type / date', 'text', 'Visualizer · October 23, 2026' ), 'video_1_url' => array( 'Vidéo 1 : lien YouTube (une URL de vidéo crée un lecteur intégré)', 'url', 'https://www.youtube.com/@KLONEBAND' ), 'video_1_embed' => array( 'Vidéo 1 : code HTML YouTube (facultatif)', 'html', '' ), 'video_1_image' => array( 'Vidéo 1 : miniature', 'image', get_template_directory_uri() . '/assets/img/album.jpg' ),
			'video_2_title' => array( 'Vidéo 2 : titre', 'text', 'Mirage' ), 'video_2_label' => array( 'Vidéo 2 : type / date', 'text', 'Official video · Coming soon' ), 'video_2_url' => array( 'Vidéo 2 : lien YouTube (une URL de vidéo crée un lecteur intégré)', 'url', 'https://www.youtube.com/@KLONEBAND' ), 'video_2_embed' => array( 'Vidéo 2 : code HTML YouTube (facultatif)', 'html', '' ), 'video_2_image' => array( 'Vidéo 2 : miniature', 'image', get_template_directory_uri() . '/assets/img/album.jpg' ),
			'video_3_title' => array( 'Vidéo 3 : titre', 'text', 'Live at Motocultor' ), 'video_3_label' => array( 'Vidéo 3 : type / date', 'text', 'Live performance' ), 'video_3_url' => array( 'Vidéo 3 : lien YouTube', 'url', 'https://www.youtube.com/watch?v=hmJmMVVC3Zk' ), 'video_3_embed' => array( 'Vidéo 3 : code HTML YouTube (facultatif)', 'html', '' ), 'video_3_image' => array( 'Vidéo 3 : miniature', 'image', get_template_directory_uri() . '/assets/img/album.jpg' ),
			'videos_note' => array( 'Texte sous les vidéos', 'textarea', 'Update video titles, labels, thumbnails and YouTube links here.' ),
		) ),
		'tour' => array( 'Dates de concert', array(
			'tour_eyebrow' => array( 'Petit titre', 'text', '03 / On the road' ), 'tour_heading' => array( 'Titre de section', 'text', 'Tour Dates' ), 'tour_intro' => array( 'Texte à côté du titre', 'textarea', 'Upcoming shows, cities and ticket information.' ),
			'tour_status' => array( 'Message / statut', 'text', '2026 / 2027 — SHOW ANNOUNCEMENTS COMING SOON' ), 'tour_description' => array( 'Texte sous le statut', 'textarea', 'Confirmed concerts and official ticket links will appear here once the touring schedule is validated.' ),
			'tour_button' => array( 'Texte du bouton', 'text', 'Get tour updates' ), 'tour_url' => array( 'Destination du bouton des dates (URL externe ou #ancre)', 'url', 'https://www.songkick.com/artists/487951-klone' ),
			'tour_embed_html' => array( 'Code HTML Songkick', 'html', '<a href="https://www.songkick.com/artists/487951-klone" class="songkick-widget" data-theme="dark" data-track-button="on" data-detect-style="off" data-background-color="rgba(8,11,16,1)" data-font-color="rgba(243,240,236,1)" data-button-bg-color="rgba(181,155,100,1)" data-button-text-color="rgba(8,11,16,1)" data-locale="en" data-other-artists="on" data-share-button="on" data-country-filter="on" data-rsvp="on" data-request-show="on" data-past-events="on" data-past-events-offtour="on" data-remind-me="off" style="display:none;"></a><script src="//widget-app.songkick.com/injector/10240683"></script>' ),
		) ),
		'store' => array( 'Boutique externe', array(
			'store_eyebrow' => array( 'Petit titre', 'text', '04 / Official merch' ), 'store_heading' => array( 'Titre de section', 'text', 'Store' ), 'store_description' => array( 'Texte de la section', 'textarea', 'Records, vinyl and official KLONE apparel.' ), 'store_button' => array( 'Texte du bouton (section)', 'text', 'Visit the store' ),
			'store_url' => array( 'Destination boutique (section et menu)', 'url', 'https://kloneofficialshop.bigcartel.com/' ),
		) ),
		'newsletter' => array( 'Newsletter (formulaire à ajouter plus tard)', array(
			'newsletter_eyebrow' => array( 'Petit titre', 'text', '05 / Stay in touch' ), 'newsletter_heading' => array( 'Titre de section', 'text', 'Subscribe' ), 'newsletter_description' => array( 'Texte éditable (tu ajouteras le formulaire plus tard)', 'textarea', 'New music. Videos. Tour dates. Merch drops. Straight to your inbox.' ), 'newsletter_note' => array( 'Texte complémentaire', 'textarea', 'Demo form: no addresses are collected. To launch, connect a mailing list provider, privacy policy and subscription consent.' ), 'newsletter_embed_html' => array( 'Code HTML formulaire newsletter (à ajouter plus tard)', 'html', '' ),
		) ),
		'contacts' => array( 'Contacts et réseaux sociaux', array(
			'contact_eyebrow' => array( 'Petit titre', 'text', '06 / Get in touch' ), 'contact_heading' => array( 'Titre de section', 'text', 'Contact' ),
			'contact_1_role' => array( 'Contact 1 : catégorie', 'text', 'Management' ), 'contact_1_name' => array( 'Contact 1 : nom', 'text', 'Klonosphere' ), 'contact_1_description' => array( 'Contact 1 : description', 'text', 'Management and general enquiries' ), 'contact_1_email' => array( 'Contact 1 : e-mail', 'email_or_text', 'klonosphere@hotmail.com' ),
			'contact_2_role' => array( 'Contact 2 : catégorie', 'text', 'Record label' ), 'contact_2_name' => array( 'Contact 2 : nom', 'text', 'V2 Records' ), 'contact_2_description' => array( 'Contact 2 : description', 'text', 'New album, label and distribution enquiries' ), 'contact_2_email' => array( 'Contact 2 : e-mail ou texte à afficher', 'email_or_text', 'Direct email to be confirmed' ),
			'contact_3_role' => array( 'Contact 3 : catégorie', 'text', 'Booking / France' ), 'contact_3_name' => array( 'Contact 3 : nom', 'text', 'BASE PROD' ), 'contact_3_description' => array( 'Contact 3 : description', 'text', 'French live dates and festivals' ), 'contact_3_email' => array( 'Contact 3 : e-mail ou texte à afficher', 'email_or_text', 'Direct email to be confirmed' ),
			'contact_4_role' => array( 'Contact 4 : catégorie', 'text', 'Booking / International' ), 'contact_4_name' => array( 'Contact 4 : nom', 'text', 'International booking' ), 'contact_4_description' => array( 'Contact 4 : description', 'text', 'Worldwide live dates and festivals' ), 'contact_4_email' => array( 'Contact 4 : e-mail ou texte à afficher', 'email_or_text', 'Agency details to be confirmed' ),
			'social_facebook_show' => array( 'Afficher Facebook', 'checkbox', true ), 'social_facebook' => array( 'Facebook URL externe', 'external_url', 'https://www.facebook.com/KLONEBAND' ),
			'social_instagram_show' => array( 'Afficher Instagram', 'checkbox', true ), 'social_instagram' => array( 'Instagram URL externe', 'external_url', 'https://www.instagram.com/' ),
			'social_spotify_show' => array( 'Afficher Spotify', 'checkbox', true ), 'social_spotify' => array( 'Spotify URL externe', 'external_url', 'https://open.spotify.com/search/KLONE' ),
			'social_youtube_show' => array( 'Afficher YouTube', 'checkbox', true ), 'social_youtube' => array( 'YouTube URL externe', 'external_url', 'https://www.youtube.com/@KLONEBAND' ),
			'social_tiktok_show' => array( 'Afficher TikTok', 'checkbox', true ), 'social_tiktok' => array( 'TikTok URL externe', 'external_url', '' ),
		) ),
		'footer' => array( 'Pied de page', array(
			'footer_copy' => array( 'Texte de copyright (l’année reste automatique)', 'text', 'KLONE · Official website concept' ),
			'footer_store_label' => array( 'Texte du lien boutique', 'text', 'Official store' ),
			'footer_store_url' => array( 'Destination du lien boutique (URL externe ou #ancre)', 'url', get_theme_mod( 'klone_store_url', 'https://kloneofficialshop.bigcartel.com/' ) ),
			'footer_tour_label' => array( 'Texte du lien Tour Dates', 'text', 'Tour dates' ),
			'footer_tour_url' => array( 'Destination du lien Tour Dates (URL externe ou #ancre)', 'url', get_theme_mod( 'klone_tour_url', 'https://www.songkick.com/artists/487951-klone' ) ),
			'footer_contact_label' => array( 'Texte du lien contact', 'text', 'Contact' ), 'footer_contact_url' => array( 'Destination du lien contact (URL externe ou #ancre)', 'url', '#contact' ),
		) ),
	);
}

/** Labels visible in the admin so editors know what kind of value each field expects. */
function klone_field_type_label( $type ) {
	$labels = array(
		'text' => 'Texte court',
		'textarea' => 'Texte long',
		'url' => 'Lien (URL ou #ancre)',
		'external_url' => 'URL externe',
		'image' => 'Image (médiathèque)',
		'checkbox' => 'Afficher / masquer',
		'html' => 'Code d’intégration (administrateur)',
		'email_or_text' => 'Adresse e-mail ou texte de remplacement',
	);
	return isset( $labels[ $type ] ) ? $labels[ $type ] : 'Texte';
}

add_action( 'customize_register', function ( $customize ) {
	$customize->add_panel( 'klone_content', array(
		'title' => 'Contenu KLONE', 'priority' => 30, 'capability' => 'edit_pages',
	) );
	$fields = klone_content_fields();
	foreach ( $fields as $section_id => $section ) {
		$customize->add_section( 'klone_' . $section_id, array( 'title' => $section[0], 'panel' => 'klone_content', 'capability' => 'edit_pages' ) );
		foreach ( $section[1] as $key => $field ) {
			$type = $field[1];
			$sanitize = 'html' === $type ? 'klone_sanitize_embed_markup' : ( 'url' === $type || 'external_url' === $type || 'image' === $type ? 'esc_url_raw' : ( 'checkbox' === $type ? 'rest_sanitize_boolean' : ( 'textarea' === $type ? 'sanitize_textarea_field' : 'sanitize_text_field' ) ) );
			$capability = 'html' === $type ? 'unfiltered_html' : 'edit_pages';
			$customize->add_setting( 'klone_' . $key, array( 'default' => $field[2], 'capability' => $capability, 'sanitize_callback' => $sanitize ) );
			$control_type = 'html' === $type ? 'textarea' : ( 'email_or_text' === $type ? 'text' : ( 'external_url' === $type ? 'url' : $type ) );
			$customize->add_control( 'klone_' . $key, array( 'label' => $field[0], 'section' => 'klone_' . $section_id, 'type' => $control_type, 'capability' => $capability ) );
		}
	}
} );

add_action( 'admin_menu', function () {
	add_menu_page( 'Guide KLONE', 'Guide du site', 'edit_posts', 'klone-guide', 'klone_admin_guide', 'dashicons-welcome-learn-more', 4 );
	add_submenu_page( 'klone-guide', 'Sections et ordre', 'Sections et ordre', 'edit_pages', 'klone-structure', 'klone_home_structure_page' );
	add_submenu_page( 'klone-guide', 'Modifier le site KLONE', 'Modifier le site', 'edit_pages', 'klone-content', 'klone_site_settings_page' );
	add_submenu_page( 'klone-guide', 'Personnaliser le site KLONE', 'Aperçu personnalisé', 'edit_pages', 'klone-customizer', 'klone_open_customizer' );
} );

add_action( 'admin_post_klone_save_home_structure', 'klone_save_home_structure' );
function klone_save_home_structure() {
	if ( ! current_user_can( 'edit_pages' ) ) { wp_die( 'Vous n’avez pas l’autorisation de modifier le site.', 403 ); }
	check_admin_referer( 'klone_save_home_structure' );
	$labels = klone_home_section_labels();
	$raw_order = isset( $_POST['klone_section_order'] ) && is_string( $_POST['klone_section_order'] ) ? wp_unslash( $_POST['klone_section_order'] ) : '[]';
	$requested = json_decode( $raw_order, true );
	$order = array();
	if ( is_array( $requested ) ) {
		foreach ( $requested as $slug ) {
			if ( is_string( $slug ) && isset( $labels[ $slug ] ) && ! in_array( $slug, $order, true ) ) { $order[] = $slug; }
		}
	}
	$order = array_merge( $order, array_values( array_diff( array_keys( $labels ), $order ) ) );
	set_theme_mod( 'klone_section_order', wp_json_encode( $order ) );

	$visibility = isset( $_POST['klone_section_visibility'] ) && is_array( $_POST['klone_section_visibility'] ) ? wp_unslash( $_POST['klone_section_visibility'] ) : array();
	foreach ( array_merge( array( 'hero' ), array_keys( $labels ) ) as $slug ) {
		$value = isset( $visibility[ $slug ] ) && is_scalar( $visibility[ $slug ] ) && '1' === (string) $visibility[ $slug ] ? 1 : 0;
		set_theme_mod( 'klone_show_' . $slug, $value );
	}
	wp_safe_redirect( add_query_arg( array( 'page' => 'klone-structure', 'updated' => '1' ), admin_url( 'admin.php' ) ) );
	exit;
}

function klone_home_structure_page() {
	if ( ! current_user_can( 'edit_pages' ) ) { wp_die( 'Vous n’avez pas l’autorisation de modifier le site.', 403 ); }
	$labels = klone_home_section_labels();
	$order = klone_home_section_order();
	?>
	<div class="wrap">
		<h1>Sections et ordre de la page d’accueil</h1>
		<p>Choisissez les sections visibles et leur ordre. Le bandeau d’accueil reste en haut ; les liens du menu suivent l’ordre des sections.</p>
		<?php if ( isset( $_GET['updated'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['updated'] ) ) ) : ?><div class="notice notice-success is-dismissible"><p>La structure de la page d’accueil a été enregistrée.</p></div><?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="klone-home-structure-form">
			<input type="hidden" name="action" value="klone_save_home_structure">
			<?php wp_nonce_field( 'klone_save_home_structure' ); ?>
			<input type="hidden" name="klone_section_order" id="klone-section-order" value="<?php echo esc_attr( wp_json_encode( $order ) ); ?>">
			<table class="widefat striped" style="max-width:850px;margin-top:18px"><thead><tr><th scope="col">Afficher</th><th scope="col">Section</th><th scope="col">Ordre</th></tr></thead><tbody data-klone-section-list>
			<tr><td><label><input type="checkbox" name="klone_section_visibility[hero]" value="1" <?php checked( klone_enabled( 'show_hero', true ) ); ?>> <span class="screen-reader-text">Afficher le bandeau d’accueil</span></label></td><th scope="row">Accueil (bandeau, reste en haut)</th><td>Fixe</td></tr>
				<?php foreach ( $order as $index => $slug ) : ?>
				<tr data-klone-section-row data-slug="<?php echo esc_attr( $slug ); ?>">
					<td><label><input type="checkbox" name="klone_section_visibility[<?php echo esc_attr( $slug ); ?>]" value="1" <?php checked( klone_enabled( 'show_' . $slug, true ) ); ?>> <span class="screen-reader-text">Afficher <?php echo esc_html( $labels[ $slug ] ); ?></span></label></td>
					<th scope="row"><?php echo esc_html( $labels[ $slug ] ); ?></th>
					<td><button type="button" class="button" data-klone-move="up" aria-label="Monter <?php echo esc_attr( $labels[ $slug ] ); ?>" <?php disabled( 0 === $index ); ?>>Monter ↑</button> <button type="button" class="button" data-klone-move="down" aria-label="Descendre <?php echo esc_attr( $labels[ $slug ] ); ?>" <?php disabled( $index === count( $order ) - 1 ); ?>>Descendre ↓</button></td>
				</tr>
				<?php endforeach; ?>
			</tbody></table>
			<p id="klone-section-order-status" class="description" role="status" aria-live="polite" aria-atomic="true"></p>
			<?php submit_button( 'Enregistrer la structure' ); ?>
		</form>
	</div>
	<?php
}

function klone_open_customizer() {
	if ( ! current_user_can( 'edit_pages' ) ) { wp_die( 'Vous n’avez pas l’autorisation de modifier le site.' ); }
	wp_safe_redirect( admin_url( 'customize.php?autofocus[panel]=klone_content' ) );
	exit;
}

function klone_save_site_content() {
	if ( ! current_user_can( 'edit_pages' ) ) { wp_die( 'Vous n’avez pas l’autorisation de modifier le site.' ); }
	$fields = klone_content_fields();
	$section_id = isset( $_POST['section'] ) && is_string( $_POST['section'] ) ? sanitize_key( wp_unslash( $_POST['section'] ) ) : '';
	if ( ! isset( $fields[ $section_id ] ) ) { wp_die( 'Rubrique inconnue.', 400 ); }
	check_admin_referer( 'klone_save_site_content_' . $section_id );
	$posted = isset( $_POST['klone_settings'] ) && is_array( $_POST['klone_settings'] ) ? wp_unslash( $_POST['klone_settings'] ) : array();
	foreach ( $fields[ $section_id ][1] as $key => $field ) {
		$type = $field[1];
		if ( 'html' === $type && ! current_user_can( 'unfiltered_html' ) ) { continue; }
		if ( 'checkbox' === $type ) {
			$value = isset( $posted[ $key ] ) && is_scalar( $posted[ $key ] ) && '1' === (string) $posted[ $key ] ? 1 : 0;
		} elseif ( isset( $posted[ $key ] ) && is_scalar( $posted[ $key ] ) ) {
			$raw = (string) $posted[ $key ];
			if ( 'html' === $type ) { $value = klone_sanitize_embed_markup( $raw ); }
			elseif ( 'image' === $type || 'url' === $type || 'external_url' === $type ) { $value = esc_url_raw( $raw ); }
			elseif ( 'textarea' === $type ) { $value = sanitize_textarea_field( $raw ); }
			else { $value = sanitize_text_field( $raw ); }
		} else {
			continue;
		}
		set_theme_mod( 'klone_' . $key, $value );
	}
	wp_safe_redirect( add_query_arg( array( 'page' => 'klone-content', 'section' => $section_id, 'updated' => '1' ), admin_url( 'admin.php' ) ) );
	exit;
}
add_action( 'admin_post_klone_save_site_content', 'klone_save_site_content' );

function klone_site_settings_page() {
	if ( ! current_user_can( 'edit_pages' ) ) { wp_die( 'Vous n’avez pas l’autorisation de modifier le site.' ); }
	$sections = klone_content_fields();
	$section_id = isset( $_GET['section'] ) && is_string( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : key( $sections );
	if ( ! isset( $sections[ $section_id ] ) ) { $section_id = key( $sections ); }
	$section = $sections[ $section_id ];
	$section_intros = array(
		'branding' => 'Logo du site, bandeau d’accueil et libellés ou destinations des liens du menu.',
		'album' => 'Pochette, présentation, titres et liens de l’album.',
		'videos' => 'Titres, dates, liens et miniatures des trois vidéos. Collez une URL YouTube dans « Lien » pour créer le lecteur.',
		'tour' => 'Informations et lien des dates de concert. Ce même lien est utilisé par « Tour Dates » dans le pied de page.',
		'store' => 'Présentation et adresse du site de la boutique.',
		'newsletter' => 'Textes de la rubrique. Le code du formulaire peut être ajouté plus tard par un administrateur.',
		'contacts' => 'Coordonnées et réseaux sociaux. Une adresse peut être remplacée par une mention si elle n’est pas encore connue.',
		'footer' => 'Réglez ici chaque libellé et destination du pied de page. Pour viser une section, saisissez son ancre, par exemple #dates ; pour un site externe, collez son adresse complète.',
	);
	?>
	<div class="wrap">
		<h1>Modifier le site KLONE</h1>
		<p>Choisis une rubrique ci-dessous. Chaque écran ne contient que les réglages correspondants. Enregistre avant de passer à une autre rubrique.</p>
		<nav class="nav-tab-wrapper" aria-label="Rubriques de modification du site">
			<?php foreach ( $sections as $slug => $tab_section ) : ?>
				<a class="nav-tab<?php echo $slug === $section_id ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( array( 'page' => 'klone-content', 'section' => $slug ), admin_url( 'admin.php' ) ) ); ?>"<?php if ( $slug === $section_id ) : ?> aria-current="page"<?php endif; ?>><?php echo esc_html( $tab_section[0] ); ?></a>
			<?php endforeach; ?>
		</nav>
		<?php if ( isset( $_GET['updated'] ) && is_string( $_GET['updated'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['updated'] ) ) ) : ?><div class="notice notice-success is-dismissible"><p>Les réglages de cette rubrique ont été enregistrés.</p></div><?php endif; ?>
		<h2><?php echo esc_html( $section[0] ); ?></h2>
		<p><?php echo esc_html( isset( $section_intros[ $section_id ] ) ? $section_intros[ $section_id ] : '' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="klone_save_site_content">
			<input type="hidden" name="section" value="<?php echo esc_attr( $section_id ); ?>">
			<?php wp_nonce_field( 'klone_save_site_content_' . $section_id ); ?>
			<section id="klone_<?php echo esc_attr( $section_id ); ?>" style="background:#fff;border:1px solid #dcdcde;padding:20px 24px;margin:22px 0;max-width:1100px">
				<?php foreach ( $section[1] as $key => $field ) :
					$type = $field[1];
					$value = get_theme_mod( 'klone_' . $key, $field[2] );
					$name = 'klone_settings[' . $key . ']';
					$id = 'klone-setting-' . $key;
				?>
				<div style="margin:18px 0;max-width:760px">
					<label for="<?php echo esc_attr( $id ); ?>" style="display:block;font-weight:600;margin-bottom:6px"><?php echo esc_html( $field[0] ); ?> <span class="description" style="font-weight:400">— <?php echo esc_html( klone_field_type_label( $type ) ); ?></span></label>
					<?php if ( 'checkbox' === $type ) : ?>
						<input id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" type="checkbox" value="1" <?php checked( (bool) $value ); ?>>
					<?php elseif ( 'html' === $type && ! current_user_can( 'unfiltered_html' ) ) : ?>
						<textarea id="<?php echo esc_attr( $id ); ?>" rows="9" class="large-text code" disabled><?php echo esc_textarea( (string) $value ); ?></textarea>
						<p class="description">Seul un compte autorisé par WordPress à ajouter du HTML non filtré peut modifier ce code.</p>
					<?php elseif ( 'textarea' === $type || 'html' === $type ) : ?>
						<textarea id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" rows="<?php echo 'html' === $type ? 9 : 4; ?>" class="large-text <?php echo 'html' === $type ? 'code' : ''; ?>"><?php echo esc_textarea( (string) $value ); ?></textarea>
					<?php elseif ( 'image' === $type ) : ?>
						<div style="display:flex;gap:8px;align-items:center"><input id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" type="url" value="<?php echo esc_attr( (string) $value ); ?>" class="regular-text klone-image-input"><button type="button" class="button klone-choose-image">Choisir une image</button></div>
						<?php if ( $value ) : ?><img src="<?php echo esc_url( $value ); ?>" alt="" style="display:block;max-width:220px;max-height:110px;object-fit:contain;margin-top:8px" class="klone-image-preview"><?php else : ?><img src="" alt="" style="display:none;max-width:220px;max-height:110px;object-fit:contain;margin-top:8px" class="klone-image-preview"><?php endif; ?>
					<?php elseif ( 'url' === $type || 'external_url' === $type ) : ?>
						<input id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" type="<?php echo 'external_url' === $type ? 'url' : 'text'; ?>" value="<?php echo esc_attr( (string) $value ); ?>" class="regular-text" placeholder="<?php echo 'external_url' === $type ? 'https://…' : 'https://… ou #dates'; ?>">
					<?php else : ?>
						<input id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" type="text" value="<?php echo esc_attr( (string) $value ); ?>" class="regular-text">
					<?php endif; ?>
				</div>
				<?php endforeach; ?>
			</section>
			<?php submit_button( 'Enregistrer « ' . $section[0] . ' »' ); ?>
		</form>
	</div>
	<?php
}

add_action( 'admin_enqueue_scripts', function () {
	$page = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	if ( 'klone-content' === $page ) { wp_enqueue_media(); }
	if ( in_array( $page, array( 'klone-content', 'klone-structure' ), true ) ) {
		wp_enqueue_script( 'klone-admin', get_template_directory_uri() . '/assets/js/admin.js', array( 'jquery' ), wp_get_theme()->get( 'Version' ), true );
	}
} );

function klone_admin_guide() {
	if ( ! current_user_can( 'edit_posts' ) ) { return; }
	$cards = array(
		array( 'Sections et ordre', 'klone-structure', 'Choisir les sections visibles, leur ordre sur la page d’accueil et celui du menu.' ),
		array( 'Identité et menu', 'branding', 'Modifier le logo, les textes de l’accueil et les libellés et liens du menu.' ),
		array( 'Album', 'album', 'Changer le visuel, le titre, la date, le texte, la liste des pistes et le bouton de pré-enregistrement.' ),
		array( 'Vidéos YouTube', 'videos', 'Modifier les titres, les miniatures et les liens des vidéos.' ),
		array( 'Dates de concert', 'tour', 'Modifier le texte et la destination du bouton dans la rubrique Dates. Le lien du pied de page se règle séparément.' ),
		array( 'Boutique', 'store', 'Modifier le texte et le lien vers la boutique.' ),
		array( 'Newsletter', 'newsletter', 'Modifier les textes de la newsletter.' ),
		array( 'Contacts et réseaux sociaux', 'contacts', 'Modifier les coordonnées et les liens sociaux affichés sur le site.' ),
		array( 'Pied de page', 'footer', 'Modifier les textes et destinations des liens Boutique, Tour Dates et Contact (URL ou ancre comme #dates).' ),
	);
	echo '<div class="wrap"><h1>Bienvenue dans l’administration de KLONE</h1><p>Les réglages du site se trouvent dans « Modifier le site ». Les pages et les articles restent modifiables depuis l’éditeur WordPress.</p><p><a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=klone-content' ) ) . '">Ouvrir les réglages KLONE</a></p><div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px;max-width:1100px">';
	foreach ( $cards as $card ) {
		$url = 'klone-structure' === $card[1] ? admin_url( 'admin.php?page=klone-structure' ) : add_query_arg( array( 'page' => 'klone-content', 'section' => $card[1] ), admin_url( 'admin.php' ) );
		printf( '<section style="background:#fff;border:1px solid #dcdcde;padding:20px"><h2 style="margin-top:0;font-size:18px"><a href="%1$s">%2$s →</a></h2><p>%3$s</p></section>', esc_url( $url ), esc_html( $card[0] ), esc_html( $card[2] ) );
	}
	echo '</div><p style="margin-top:24px">Les rôles Administrateur et Éditeur peuvent modifier les textes, images et liens. Le code d’intégration HTML (Songkick, lecteur et newsletter) est réservé aux comptes autorisés par WordPress à ajouter du HTML non filtré, généralement les Administrateurs.</p></div>';
}
