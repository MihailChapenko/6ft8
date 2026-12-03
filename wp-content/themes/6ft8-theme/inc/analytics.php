<?php
/**
 * GA4 analytics (§23.9) — loads only when a Measurement ID is configured
 * in Settings AND cookie consent has been given (§19: "analytics and
 * marketing tags load only after consent"). No cookie consent banner
 * exists yet (that's Phase 6, §23.12), so nothing currently sets the
 * `cc_analytics_consent` cookie this checks for — the integration is
 * fully wired up and ready, but stays inert until that banner ships and
 * sets it. Not in the original §8 file list — added as the home for this.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cc_analytics_has_consent(): bool {
	if ( ! isset( $_COOKIE['cc_analytics_consent'] ) ) {
		return false;
	}

	return '1' === sanitize_text_field( wp_unslash( $_COOKIE['cc_analytics_consent'] ) );
}

add_action(
	'wp_enqueue_scripts',
	function () {
		$measurement_id = get_option( 'cc_core_ga4_measurement_id', '' );

		if ( ! $measurement_id || ! cc_analytics_has_consent() ) {
			return;
		}

		wp_enqueue_script( 'cc-ga4', 'https://www.googletagmanager.com/gtag/js?id=' . rawurlencode( $measurement_id ), array(), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- external Google-hosted script; Google manages its own cache-busting, a WP ?ver= query param doesn't apply.
		wp_add_inline_script(
			'cc-ga4',
			'window.dataLayer = window.dataLayer || []; function gtag(){ dataLayer.push(arguments); } gtag("js", new Date()); gtag("config", ' . wp_json_encode( $measurement_id ) . ');'
		);
		wp_enqueue_script( '6ft8-theme-analytics', get_theme_file_uri( 'assets/js/analytics.js' ), array( 'cc-ga4' ), CC_THEME_VERSION, true );
	}
);
