<?php
/**
 * Supplies real Service, FAQPage and JobPosting JSON-LD schema (§23.8) for
 * service and job_posting posts, generated from our own structured fields
 * (§14.3) rather than hand-authored per post.
 *
 * Hooks the public `rank_math/json_ld` filter rather than writing to Rank
 * Math's internal `rank_math_schema_*` postmeta format directly — that
 * filter is the documented integration point for third-party schema data,
 * and using it means this class is a soft integration, not a hard
 * dependency: if Rank Math isn't installed, the filter never fires and
 * this code simply never runs (see CLAUDE.md for why Rank Math itself was
 * installed instead of hand-rolling schema here, per §6.3/user choice).
 *
 * LocalBusiness and Breadcrumb schema (the other two §23.8 items) are
 * Rank Math's own built-in output, configured via Settings → Titles & Meta
 * → Local SEO and the breadcrumbs toggle — nothing custom needed for those.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CC_SEO_Schema {

	private static ?CC_SEO_Schema $instance = null;

	public static function instance(): CC_SEO_Schema {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_filter( 'rank_math/json_ld', array( $this, 'add_schema' ), 10, 2 );
	}

	public function add_schema( array $data, $jsonld ): array {
		if ( empty( $jsonld->post_id ) ) {
			return $data;
		}

		$post_type = get_post_type( $jsonld->post_id );

		if ( 'service' === $post_type ) {
			return $this->add_service_schema( $data, (int) $jsonld->post_id );
		}

		if ( 'job_posting' === $post_type ) {
			return $this->add_job_posting_schema( $data, (int) $jsonld->post_id );
		}

		return $data;
	}

	private function add_service_schema( array $data, int $post_id ): array {
		$short_description = get_post_meta( $post_id, 'cc_short_description', true );
		$faq               = get_post_meta( $post_id, 'cc_faq', true );

		$data['cc-service'] = array(
			'@type'       => 'Service',
			'name'        => get_the_title( $post_id ),
			'description' => $short_description ? $short_description : wp_trim_words( get_post_field( 'post_content', $post_id ), 40 ),
			'serviceType' => get_the_title( $post_id ),
			'provider'    => array( '@id' => home_url( '/' ) . '#organization' ),
			'areaServed'  => array(
				'@type' => 'City',
				'name'  => 'Calgary',
			),
		);

		if ( is_array( $faq ) && ! empty( $faq ) ) {
			$data['cc-faq'] = array(
				'@type'      => 'FAQPage',
				'mainEntity' => array_values(
					array_map(
						static function ( $pair ) {
							return array(
								'@type'          => 'Question',
								'name'           => $pair['question'] ?? '',
								'acceptedAnswer' => array(
									'@type' => 'Answer',
									'text'  => $pair['answer'] ?? '',
								),
							);
						},
						$faq
					)
				),
			);
		}

		return $data;
	}

	private function add_job_posting_schema( array $data, int $post_id ): array {
		$is_active = metadata_exists( 'post', $post_id, 'cc_is_active' ) ? get_post_meta( $post_id, 'cc_is_active', true ) : true;

		// A closed posting shouldn't advertise itself as an open job in
		// search results, even though the page itself stays reachable.
		if ( ! $is_active ) {
			return $data;
		}

		$closing_date = get_post_meta( $post_id, 'cc_closing_date', true );

		// cc_location is a free-text display field (e.g. "Calgary, AB" —
		// see its meta box placeholder) rather than separate city/region
		// fields, so split on the first comma rather than duplicating the
		// whole string into both addressLocality and addressRegion.
		$location_parts = array_map( 'trim', explode( ',', (string) get_post_meta( $post_id, 'cc_location', true ), 2 ) );
		$locality       = ! empty( $location_parts[0] ) ? $location_parts[0] : 'Calgary';
		$region         = ! empty( $location_parts[1] ) ? $location_parts[1] : 'AB';

		$job_posting = array(
			'@type'              => 'JobPosting',
			'title'              => get_the_title( $post_id ),
			'description'        => wp_strip_all_tags( get_post_field( 'post_content', $post_id ) ),
			'datePosted'         => get_the_date( 'c', $post_id ),
			'employmentType'     => $this->employment_type_for( $post_id ),
			'hiringOrganization' => array( '@id' => home_url( '/' ) . '#organization' ),
			'jobLocation'        => array(
				'@type'   => 'Place',
				'address' => array(
					'@type'           => 'PostalAddress',
					'addressLocality' => $locality,
					'addressRegion'   => $region,
					'addressCountry'  => 'CA',
				),
			),
		);

		if ( $closing_date ) {
			$job_posting['validThrough'] = gmdate( 'c', strtotime( $closing_date ) );
		}

		$data['cc-job-posting'] = $job_posting;

		return $data;
	}

	/**
	 * Maps the job_type taxonomy (full-time/part-time/contract, §14.2) to
	 * schema.org's JobPosting employmentType enum. Falls back to
	 * FULL_TIME — Google's own guidance is that an approximate value
	 * beats omitting the (effectively required) property entirely.
	 */
	private function employment_type_for( int $post_id ): string {
		$terms = get_the_terms( $post_id, 'job_type' );

		if ( empty( $terms ) || is_wp_error( $terms ) ) {
			return 'FULL_TIME';
		}

		$map = array(
			'full-time' => 'FULL_TIME',
			'part-time' => 'PART_TIME',
			'contract'  => 'CONTRACTOR',
		);

		return $map[ $terms[0]->slug ] ?? 'FULL_TIME';
	}
}
