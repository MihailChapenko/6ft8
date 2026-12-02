<?php
/**
 * Writes rows to wp_cc_event_log (§14.7). Other classes call CC_Activity_Log::log()
 * directly — there is no separate "Activity Log" admin UI here yet (Phase 4).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CC_Activity_Log {

	public static function log( string $actor_type, ?string $actor_id, string $action, string $entity_type, ?int $entity_id = null, ?array $before = null, ?array $after = null ): void {
		global $wpdb;

		$wpdb->insert(
			CC_Leads_DB::event_log_table(),
			array(
				'actor_type'  => $actor_type,
				'actor_id'    => $actor_id,
				'action'      => $action,
				'entity_type' => $entity_type,
				'entity_id'   => $entity_id,
				'before_json' => null === $before ? null : wp_json_encode( $before ),
				'after_json'  => null === $after ? null : wp_json_encode( $after ),
				'created_at'  => current_time( 'mysql' ),
			)
		);
	}
}
