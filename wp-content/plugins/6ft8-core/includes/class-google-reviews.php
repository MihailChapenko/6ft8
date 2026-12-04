<?php
/**
 * Google reviews for the company's Google Business Profile, loaded live from
 * the Places API (New) — Place Details with the `reviews` field. Reviews are
 * never copied into the database: the theme renders whatever Google returns,
 * with Google's required author + "Google" attribution.
 *
 * Config (options, no hardcoded secrets):
 * - cc_core_maps_api_key            the existing Maps key (needs Places API (New) enabled)
 * - cc_core_google_place_id         the business's Place ID
 * - cc_core_google_reviews_exclude  array of author display names to hide
 *
 * The response is cached briefly in a transient so page views don't each
 * trigger a billed API call; a failed call is cached for a shorter time so a
 * Google outage doesn't add latency to every request.
 *
 * @package 6ft8-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CC_Google_Reviews {

	const TRANSIENT     = 'cc_google_reviews';
	const CACHE_TTL     = 6 * HOUR_IN_SECONDS;
	const ERROR_TTL     = 15 * MINUTE_IN_SECONDS;
	const ENDPOINT_BASE = 'https://places.googleapis.com/v1/places/';

	/**
	 * Place summary plus reviews, newest first, with excluded authors removed.
	 *
	 * @return array{rating: float, count: int, url: string, reviews: array<int, array>}|null
	 *         Null when not configured or Google could not be reached.
	 */
	public static function get(): ?array {
		$data = get_transient( self::TRANSIENT );

		if ( false === $data ) {
			$data = self::fetch();
			set_transient( self::TRANSIENT, $data ? $data : array(), $data ? self::CACHE_TTL : self::ERROR_TTL );
		}

		if ( empty( $data ) ) {
			return null;
		}

		$exclude         = array_map( 'strtolower', (array) get_option( 'cc_core_google_reviews_exclude', array() ) );
		$data['reviews'] = array_values(
			array_filter(
				$data['reviews'],
				static fn( array $r ): bool => ! in_array( strtolower( $r['author'] ), $exclude, true )
			)
		);

		return $data;
	}

	private static function fetch(): ?array {
		$key      = (string) get_option( 'cc_core_maps_api_key', '' );
		$place_id = (string) get_option( 'cc_core_google_place_id', '' );

		if ( '' === $key || '' === $place_id ) {
			return null;
		}

		$response = wp_remote_get(
			self::ENDPOINT_BASE . rawurlencode( $place_id ) . '?languageCode=en',
			array(
				'timeout' => 5,
				'headers' => array(
					'X-Goog-Api-Key'   => $key,
					'X-Goog-FieldMask' => 'rating,userRatingCount,googleMapsUri,reviews',
				),
			)
		);

		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return null;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) ) {
			return null;
		}

		$reviews = array();
		foreach ( (array) ( $body['reviews'] ?? array() ) as $r ) {
			$text = (string) ( $r['text']['text'] ?? '' );
			if ( '' === trim( $text ) ) {
				continue; // Rating-only reviews have nothing to quote.
			}
			$reviews[] = array(
				'author'     => (string) ( $r['authorAttribution']['displayName'] ?? '' ),
				'author_url' => (string) ( $r['authorAttribution']['uri'] ?? '' ),
				'rating'     => (int) ( $r['rating'] ?? 0 ),
				'text'       => $text,
				'relative'   => (string) ( $r['relativePublishTimeDescription'] ?? '' ),
				'published'  => (string) ( $r['publishTime'] ?? '' ),
				'review_url' => (string) ( $r['googleMapsUri'] ?? '' ),
			);
		}

		usort( $reviews, static fn( array $a, array $b ): int => strcmp( $b['published'], $a['published'] ) );

		return array(
			'rating'  => (float) ( $body['rating'] ?? 0 ),
			'count'   => (int) ( $body['userRatingCount'] ?? 0 ),
			'url'     => (string) ( $body['googleMapsUri'] ?? '' ),
			'reviews' => $reviews,
		);
	}
}

// A new Place ID or API key must not keep serving the old place's cached reviews.
foreach ( array( 'cc_core_google_place_id', 'cc_core_maps_api_key' ) as $cc_option ) {
	add_action( "update_option_{$cc_option}", static fn() => delete_transient( CC_Google_Reviews::TRANSIENT ) );
	add_action( "add_option_{$cc_option}", static fn() => delete_transient( CC_Google_Reviews::TRANSIENT ) );
}
