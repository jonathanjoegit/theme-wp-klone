</main>
<footer class="site-footer">
	<?php $footer_logo = klone_option( 'logo', get_template_directory_uri() . '/assets/img/logo-transparent.png' ); if ( ! $footer_logo ) { $footer_logo = get_template_directory_uri() . '/assets/img/logo-transparent.png'; } ?>
	<a class="footer-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo esc_url( $footer_logo ); ?>" alt="KLONE"></a>
	<div class="footer-links">
		<?php
		$footer_items = array(
			'store' => array( 'footer_store_label', 'Official store', 'store_url', 'https://kloneofficialshop.bigcartel.com/' ),
			'tour' => array( 'footer_tour_label', 'Tour dates', 'tour_url', 'https://www.bandsintown.com/a/211737-klone' ),
			'contact' => array( 'footer_contact_label', 'Contact', 'footer_contact_url', '#contact' ),
		);
		foreach ( klone_home_section_order() as $slug ) :
			if ( ! klone_enabled( 'show_' . $slug, true ) || ! isset( $footer_items[ $slug ] ) ) { continue; }
			$item = $footer_items[ $slug ];
			$label = klone_option( $item[0], $item[1] );
			$url = 'contact' === $slug ? klone_link_option( $item[2], $item[3] ) : klone_option( $item[2], $item[3] );
			if ( '' === $label || '' === $url ) { continue; }
		?>
		<a href="<?php echo esc_url( $url ); ?>"<?php if ( 'contact' !== $slug ) : ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>><?php echo esc_html( $label ); ?></a>
		<?php endforeach; ?>
	</div>
	<div class="footer-social" role="group" aria-label="Footer social media links"><?php klone_social_links( 'footer' ); ?></div>
	<small>© <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php echo esc_html( klone_option( 'footer_copy', 'KLONE · Official website concept' ) ); ?></small>
</footer>
<?php wp_footer(); ?>
</body>
</html>
