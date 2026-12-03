<?php
/**
 * Theme setup for 6ft8-theme.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CC_THEME_VERSION', wp_get_theme()->get( 'Version' ) );

require get_theme_file_path( 'inc/dynamic-blocks.php' );
require get_theme_file_path( 'inc/archive-filters.php' );
require get_theme_file_path( 'inc/analytics.php' );
require get_theme_file_path( 'inc/cookie-consent.php' );

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'wp-block-styles' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'editor-styles' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'automatic-feed-links' );

		register_nav_menus(
			array(
				'primary' => __( 'Primary Navigation', '6ft8-theme' ),
				'footer'  => __( 'Footer Navigation', '6ft8-theme' ),
			)
		);
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( '6ft8-theme-style', get_stylesheet_uri(), array(), CC_THEME_VERSION );
		wp_enqueue_style( '6ft8-theme-components', get_theme_file_uri( 'assets/css/style.css' ), array( '6ft8-theme-style' ), CC_THEME_VERSION );
		wp_enqueue_script( '6ft8-theme-nav', get_theme_file_uri( 'assets/js/nav.js' ), array(), CC_THEME_VERSION, true );
		wp_enqueue_script( '6ft8-theme-forms', get_theme_file_uri( 'assets/js/forms.js' ), array(), CC_THEME_VERSION, true );

		// Matches cookie-consent.php's own skip condition — no point loading this once a choice already exists.
		if ( ! cc_cookie_consent_decided() ) {
			wp_enqueue_script( '6ft8-theme-cookie-consent', get_theme_file_uri( 'assets/js/cookie-consent.js' ), array(), CC_THEME_VERSION, true );
		}

		// Only on single-project pages — nowhere else uses the gallery/lightbox or before-after slider.
		if ( is_singular( 'project' ) ) {
			wp_enqueue_script( '6ft8-theme-lightbox', get_theme_file_uri( 'assets/js/lightbox.js' ), array(), CC_THEME_VERSION, true );
			wp_enqueue_script( '6ft8-theme-before-after', get_theme_file_uri( 'assets/js/before-after.js' ), array(), CC_THEME_VERSION, true );
		}
	}
);

add_action(
	'init',
	function () {
		register_block_pattern_category(
			'6ft8',
			array( 'label' => __( '6ft8 Sections', '6ft8-theme' ) )
		);

		$patterns = array( 'hero', 'stats-bar', 'services-grid', 'why-choose-us', 'process-steps', 'faq-accordion', 'project-grid', 'service-area', 'latest-news', 'testimonial-slider', 'quote-cta', 'quote-form', 'contact-form', 'contact-info' );

		foreach ( $patterns as $pattern ) {
			$file = get_theme_file_path( "patterns/{$pattern}.php" );
			if ( file_exists( $file ) ) {
				register_block_pattern(
					"6ft8-theme/{$pattern}",
					require $file
				);
			}
		}
	}
);
