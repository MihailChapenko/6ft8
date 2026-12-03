<?php
/**
 * Project archive filtering (§9.4: service type, project type, city, year)
 * and job_posting archive scoping (§9.8: only open postings). Not in the
 * original §8 file list — added as the home for this.
 *
 * Modifies the main query via pre_get_posts rather than running a second
 * WP_Query, so WordPress's own pagination keeps working untouched.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'pre_get_posts', 'cc_filter_project_archive_query' );

function cc_filter_project_archive_query( WP_Query $query ): void {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( 'project' ) ) {
		return;
	}

	$tax_query = array();

	$taxonomy_filters = array(
		'service_type' => 'service_type',
		'project_type' => 'project_type',
		'city'         => 'project_city',
	);

	foreach ( $taxonomy_filters as $get_key => $taxonomy ) {
		if ( empty( $_GET[ $get_key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a GET archive filter, not a state-changing action.
			continue;
		}

		$tax_query[] = array(
			'taxonomy' => $taxonomy,
			'field'    => 'slug',
			'terms'    => sanitize_title( wp_unslash( $_GET[ $get_key ] ) ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		);
	}

	if ( ! empty( $tax_query ) ) {
		$query->set( 'tax_query', $tax_query );
	}

	if ( ! empty( $_GET['year'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$query->set( 'meta_key', 'cc_completion_year' );
		$query->set( 'meta_value', absint( $_GET['year'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	$query->set( 'posts_per_page', 9 );
}

/**
 * Distinct cc_completion_year values across published projects, newest
 * first, for the archive filter dropdown. Cached — this runs on every
 * project archive page view but only changes when a project is saved.
 */
function cc_get_distinct_project_years(): array {
	$cached = wp_cache_get( 'cc_distinct_project_years', 'cc_theme' );

	if ( false !== $cached ) {
		return $cached;
	}

	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- distinct-meta-value aggregation has no WP_Query/get_posts() equivalent; result is cached above.
	$years = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT DISTINCT pm.meta_value FROM {$wpdb->postmeta} pm
			 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
			 WHERE pm.meta_key = 'cc_completion_year'
			   AND p.post_type = %s AND p.post_status = 'publish'
			   AND pm.meta_value != ''
			 ORDER BY pm.meta_value DESC",
			'project'
		)
	);

	$years = array_map( 'absint', $years );

	wp_cache_set( 'cc_distinct_project_years', $years, 'cc_theme', HOUR_IN_SECONDS );

	return $years;
}

add_action(
	'save_post_project',
	static function (): void {
		wp_cache_delete( 'cc_distinct_project_years', 'cc_theme' );
	}
);

/**
 * Scopes the Careers archive to open postings only (§9.8). A posting counts
 * as open if cc_is_active is explicitly true, OR the meta row doesn't exist
 * at all (legacy postings saved before this field existed) — only an
 * explicit false (set here by cc_close_expired_job_postings, or by an editor
 * unchecking "Open") excludes it.
 */
add_action( 'pre_get_posts', 'cc_filter_job_posting_archive_query' );

function cc_filter_job_posting_archive_query( WP_Query $query ): void {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( 'job_posting' ) ) {
		return;
	}

	$query->set(
		'meta_query', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- small CPT, no pagination concerns at this scale.
		array(
			'relation' => 'OR',
			array(
				'key'   => 'cc_is_active',
				'value' => '1',
			),
			array(
				'key'     => 'cc_is_active',
				'compare' => 'NOT EXISTS',
			),
		)
	);
	$query->set( 'orderby', 'date' );
	$query->set( 'order', 'DESC' );
}
