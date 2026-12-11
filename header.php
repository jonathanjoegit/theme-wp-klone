<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#080b10">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header">
	<?php $logo = klone_option( 'logo', get_template_directory_uri() . '/assets/img/logo-transparent.png' ); if ( ! $logo ) { $logo = get_template_directory_uri() . '/assets/img/logo-transparent.png'; } ?>
	<a class="site-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="KLONE, home"><img src="<?php echo esc_url( $logo ); ?>" alt="KLONE"></a>
	<button class="menu-toggle" id="menu-toggle" type="button" aria-expanded="false" aria-controls="site-nav">Menu <span aria-hidden="true">☰</span></button>
	<nav class="site-nav" id="site-nav" aria-label="Main navigation">
		<?php
		$navigation = array(
			'music' => array( 'nav_music', 'Music', 'nav_music_url', '#music' ),
			'videos' => array( 'nav_videos', 'Videos', 'nav_videos_url', '#videos' ),
			'tour' => array( 'nav_tour', 'Tour Dates', 'nav_tour_url', '#tour' ),
			'store' => array( 'nav_store', 'Store', 'store_url', 'https://kloneofficialshop.bigcartel.com/' ),
			'newsletter' => array( 'nav_newsletter', 'Newsletter', 'nav_newsletter_url', '#newsletter' ),
			'contact' => array( 'nav_contact', 'Contact', 'nav_contact_url', '#contact' ),
		);
		foreach ( klone_home_section_order() as $slug ) :
			if ( ! klone_enabled( 'show_' . $slug, true ) || ! isset( $navigation[ $slug ] ) ) { continue; }
			$item = $navigation[ $slug ];
			$label = klone_option( $item[0], $item[1] );
			$raw_url = klone_option( $item[2], $item[3] );
			$url = klone_link_option( $item[2], $item[3] );
			$is_external = klone_link_is_external( $raw_url );
			if ( '' === $label || '' === $url ) { continue; }
		?>
		<a href="<?php echo esc_url( $url ); ?>"<?php if ( $is_external ) : ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>><?php echo esc_html( $label ); ?></a>
		<?php endforeach; ?>
		<div class="mobile-social" role="group" aria-label="Social media"><?php klone_social_links( 'mobile' ); ?></div>
	</nav>
	<div class="header-social" role="group" aria-label="Header social media links">
		<?php klone_social_links( 'header' ); ?>
	</div>
</header>
<main id="main">
