</main>
<footer class="site-footer">
	<?php $footer_logo = klone_option( 'logo', get_template_directory_uri() . '/assets/img/logo-transparent.png' ); if ( ! $footer_logo ) { $footer_logo = get_template_directory_uri() . '/assets/img/logo-transparent.png'; } ?>
	<a class="footer-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo esc_url( $footer_logo ); ?>" alt="KLONE"></a>
	<nav class="footer-links" aria-label="Footer navigation">
		<?php
		$footer_items = array(
			'store' => array( 'footer_store_label', 'Official store', 'footer_store_url', klone_option( 'store_url', 'https://kloneofficialshop.bigcartel.com/' ) ),
			'tour' => array( 'footer_tour_label', 'Tour dates', 'footer_tour_url', klone_option( 'tour_url', 'https://www.songkick.com/artists/487951-klone' ) ),
			'contact' => array( 'footer_contact_label', 'Contact', 'footer_contact_url', '#contact' ),
		);
		foreach ( klone_home_section_order() as $slug ) :
			if ( ! klone_enabled( 'show_' . $slug, true ) || ! isset( $footer_items[ $slug ] ) ) { continue; }
			$item = $footer_items[ $slug ];
			$label = klone_option( $item[0], $item[1] );
			$raw_url = klone_option( $item[2], $item[3] );
			$url = klone_link_option( $item[2], $item[3] );
			$is_external = klone_link_is_external( $raw_url );
			if ( '' === $label || '' === $url ) { continue; }
		?>
		<a href="<?php echo esc_url( $url ); ?>"<?php if ( $is_external ) : ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>><?php echo esc_html( $label ); ?></a>
		<?php endforeach; ?>
	</nav>
	<div class="footer-social" role="group" aria-label="Footer social media links"><?php klone_social_links( 'footer' ); ?></div>
	<small>© <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php echo esc_html( klone_option( 'footer_copy', 'KLONE · Official website concept' ) ); ?></small>
</footer>
<?php wp_footer(); ?>
</body>
</html>
