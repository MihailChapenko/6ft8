<?php
/**
 * Theme setup for 6ft8-theme.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CC_THEME_VERSION', wp_get_theme()->get( 'Version' ) );

/**
 * CC_THEME_VERSION is a static string from style.css's header, so it never
 * changes when an asset file is edited — browsers keep serving the stale
 * cached copy at the same ?ver= URL. filemtime() ties the querystring to
 * the file's actual last-modified time instead, so every real edit busts
 * the cache automatically.
 */
function cc_theme_asset_version( string $relative_path ): string {
	$path = get_theme_file_path( $relative_path );

	return file_exists( $path ) ? (string) filemtime( $path ) : CC_THEME_VERSION;
}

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
		wp_enqueue_style( '6ft8-theme-style', get_stylesheet_uri(), array(), cc_theme_asset_version( 'style.css' ) );
		wp_enqueue_style( '6ft8-theme-components', get_theme_file_uri( 'assets/css/style.css' ), array( '6ft8-theme-style' ), cc_theme_asset_version( 'assets/css/style.css' ) );
		wp_enqueue_script( '6ft8-theme-nav', get_theme_file_uri( 'assets/js/nav.js' ), array(), cc_theme_asset_version( 'assets/js/nav.js' ), true );
		wp_enqueue_script( '6ft8-theme-interactions', get_theme_file_uri( 'assets/js/interactions.js' ), array(), cc_theme_asset_version( 'assets/js/interactions.js' ), true );
		wp_enqueue_script( '6ft8-theme-forms', get_theme_file_uri( 'assets/js/forms.js' ), array(), cc_theme_asset_version( 'assets/js/forms.js' ), true );

		// Matches cookie-consent.php's own skip condition — no point loading this once a choice already exists.
		if ( ! cc_cookie_consent_decided() ) {
			wp_enqueue_script( '6ft8-theme-cookie-consent', get_theme_file_uri( 'assets/js/cookie-consent.js' ), array(), cc_theme_asset_version( 'assets/js/cookie-consent.js' ), true );
		}

		// Only on single-project pages — nowhere else uses the gallery/lightbox or before-after slider.
		if ( is_singular( 'project' ) ) {
			wp_enqueue_script( '6ft8-theme-lightbox', get_theme_file_uri( 'assets/js/lightbox.js' ), array(), cc_theme_asset_version( 'assets/js/lightbox.js' ), true );
			wp_enqueue_script( '6ft8-theme-before-after', get_theme_file_uri( 'assets/js/before-after.js' ), array(), cc_theme_asset_version( 'assets/js/before-after.js' ), true );
		}

		// Only the homepage uses the Approach/Experience/Guarantee tab switcher.
		if ( is_front_page() ) {
			wp_enqueue_script( '6ft8-theme-about-tabs', get_theme_file_uri( 'assets/js/about-tabs.js' ), array(), cc_theme_asset_version( 'assets/js/about-tabs.js' ), true );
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

		$patterns = array( 'hero', 'about-intro', 'stats-bar', 'services-grid', 'why-choose-us', 'process-steps', 'faq-accordion', 'project-grid', 'service-area', 'testimonial-slider', 'quote-form', 'contact-form', 'contact-info' );

		foreach ( $patterns as $pattern ) {
			$file = get_theme_file_path( "inc/patterns/{$pattern}.php" );
			if ( file_exists( $file ) ) {
				register_block_pattern(
					"6ft8-theme/{$pattern}",
					require $file
				);
			}
		}
	}
);
