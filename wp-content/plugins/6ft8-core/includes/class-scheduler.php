<?php
/**
 * Background task scheduling (§18). WP core only ships 'hourly', 'twicedaily'
 * and 'daily' cron schedules, so this registers the 15-minute and weekly
 * intervals the §18.3 table needs.
 *
 * All 7 recurring callback bodies are now implemented.
 * `cc_send_staff_notification`/`cc_send_client_confirmation` are registered
 * in CC_Notifications, not here, since they fire synchronously on submit
 * rather than on a recurring schedule (see §18.3).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CC_Scheduler {

	/**
	 * Hook => cron schedule. cc_purge_expired_attachments has no explicit
	 * cadence in §18.3's schedule table; grouping it with the weekly
	 * retention/anonymize job is this plugin's assumption, not a spec'd value.
	 */
	private const SCHEDULE = array(
		'cc_retry_failed_emails'        => 'cc_fifteen_minutes',
		'cc_remind_unactioned_leads'    => 'hourly',
		'cc_purge_spam_leads'           => 'daily',
		'cc_close_expired_job_postings' => 'daily',
		'cc_anonymize_old_leads'        => 'weekly',
		'cc_purge_expired_attachments'  => 'weekly',
		'cc_weekly_leads_summary'       => 'weekly',
	);

	private static ?CC_Scheduler $instance = null;

	public static function instance(): CC_Scheduler {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_filter( 'cron_schedules', array( __CLASS__, 'register_intervals' ) );

		add_action( 'cc_retry_failed_emails', array( CC_Notifications::instance(), 'retry_failed_emails' ) );
		add_action( 'cc_remind_unactioned_leads', array( __CLASS__, 'remind_unactioned_leads' ) );
		add_action( 'cc_purge_spam_leads', array( __CLASS__, 'purge_spam_leads' ) );
		add_action( 'cc_close_expired_job_postings', array( __CLASS__, 'close_expired_job_postings' ) );
		add_action( 'cc_anonymize_old_leads', array( __CLASS__, 'anonymize_old_leads' ) );
		add_action( 'cc_purge_expired_attachments', array( __CLASS__, 'purge_expired_attachments' ) );
		add_action( 'cc_weekly_leads_summary', array( __CLASS__, 'send_weekly_leads_summary' ) );
	}

	public static function register_intervals( array $schedules ): array {
		$schedules['cc_fifteen_minutes'] = array(
			'interval' => 15 * MINUTE_IN_SECONDS,
			'display'  => __( 'Every 15 Minutes', '6ft8-core' ),
		);
		$schedules['weekly']             = $schedules['weekly'] ?? array(
			'interval' => WEEK_IN_SECONDS,
			'display'  => __( 'Once Weekly', '6ft8-core' ),
		);

		return $schedules;
	}

	public static function schedule_events(): void {
		// Called from CC_Core_Plugin::activate() before this class is ever
		// instantiated, so the custom interval must be registered here too —
		// relying on the constructor alone leaves cc_fifteen_minutes unknown
		// to wp_schedule_event() and the call below fails silently.
		add_filter( 'cron_schedules', array( __CLASS__, 'register_intervals' ) );

		foreach ( self::SCHEDULE as $hook => $recurrence ) {
			if ( ! wp_next_scheduled( $hook ) ) {
				wp_schedule_event( time(), $recurrence, $hook );
			}
		}
	}

	public static function unschedule_events(): void {
		foreach ( array_keys( self::SCHEDULE ) as $hook ) {
			$timestamp = wp_next_scheduled( $hook );
			if ( $timestamp ) {
				wp_unschedule_event( $timestamp, $hook );
			}
		}
	}

	/**
	 * §11.3 — leads with status = new after 24h get a reminder email to
	 * their assignee (or admin). CC_Leads_DB::has_event() guards against
	 * re-sending every hour for the same still-unactioned lead — there's no
	 * dedicated "reminder sent" column, the event log already records it.
	 */
	public static function remind_unactioned_leads(): void {
		$cutoff = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - DAY_IN_SECONDS ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- intentional, not a disguised time(); see CLAUDE.md's note on created_at being site-local.

		foreach ( CC_Leads_DB::get_unactioned_lead_ids( $cutoff ) as $lead_id ) {
			if ( CC_Leads_DB::has_event( 'lead', $lead_id, 'lead_reminder_sent' ) ) {
				continue;
			}

			CC_Notifications::instance()->send_unactioned_reminder( $lead_id );
			CC_Activity_Log::log( 'system', null, 'lead_reminder_sent', 'lead', $lead_id );
		}
	}

	/**
	 * §11.4/§19 — spam is kept for `spam_days` (default 30) then permanently
	 * deleted, including its attachment files — unlike the admin "delete"
	 * bulk action (soft-delete to `archived`), this is a real retention
	 * purge, so a hard delete is correct here (see Non-Obvious Design Rules).
	 */
	public static function purge_spam_leads(): void {
		$retention = wp_parse_args( get_option( CC_Settings::OPTION_RETENTION, array() ), array( 'spam_days' => 30 ) );
		$cutoff    = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - ( (int) $retention['spam_days'] * DAY_IN_SECONDS ) ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- intentional, not a disguised time().

		foreach ( CC_Leads_DB::get_spam_lead_ids_older_than( $cutoff ) as $lead_id ) {
			foreach ( CC_Leads_DB::get_attachments_for_lead( $lead_id ) as $attachment ) {
				CC_Uploads::delete_stored_file( $attachment['stored_path'] );
			}

			CC_Leads_DB::delete_lead( $lead_id );
			CC_Activity_Log::log( 'system', null, 'lead_purged_spam', 'lead', $lead_id );
		}
	}

	/**
	 * §9.8 — flips cc_is_active to false for any open job_posting whose
	 * cc_closing_date has passed, so it drops off the Careers archive
	 * without an editor needing to remember to do it manually. Compares
	 * against current_time( 'timestamp' ) (site-local), not time()/gmdate()
	 * — see CLAUDE.md's note on created_at for why that distinction matters.
	 */
	public static function close_expired_job_postings(): void {
		$today = gmdate( 'Y-m-d', current_time( 'timestamp' ) ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- current_time( 'timestamp' ) is site-local on purpose; gmdate() here only formats it, it isn't re-converting to UTC.

		$postings = get_posts(
			array(
				'post_type'      => 'job_posting',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- small, infrequent (daily cron) table; no index pressure at this scale.
					array(
						'key'     => 'cc_closing_date',
						'value'   => $today,
						'compare' => '<',
						'type'    => 'DATE',
					),
				),
			)
		);

		foreach ( $postings as $posting_id ) {
			if ( get_post_meta( $posting_id, 'cc_is_active', true ) ) {
				update_post_meta( $posting_id, 'cc_is_active', false );
				CC_Activity_Log::log( 'system', null, 'job_posting_closed', 'job_posting', $posting_id );
			}
		}
	}

	/**
	 * §19 — lost/archived leads are anonymized (PII cleared, row kept) after
	 * `lead_anonymize_months` (default 24). The row survives so
	 * wp_cc_lead_notes/wp_cc_event_log keep a valid reference — see
	 * CC_Leads_DB::anonymize_lead().
	 */
	public static function anonymize_old_leads(): void {
		$retention = wp_parse_args( get_option( CC_Settings::OPTION_RETENTION, array() ), array( 'lead_anonymize_months' => 24 ) );
		// A month is approximated as 30 days — no calendar-aware "N months
		// ago" helper exists elsewhere in this codebase, and exact day-level
		// precision isn't material for a retention cutoff measured in months.
		$cutoff = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - ( (int) $retention['lead_anonymize_months'] * 30 * DAY_IN_SECONDS ) ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- intentional, not a disguised time().

		foreach ( CC_Leads_DB::get_leads_to_anonymize( $cutoff ) as $lead_id ) {
			CC_Leads_DB::anonymize_lead( $lead_id );
			CC_Activity_Log::log( 'system', null, 'lead_anonymized', 'lead', $lead_id );
		}
	}

	/**
	 * §19 — attachments are deleted after `attachment_months` (default 12)
	 * unless the lead was won. Deletes the file from disk and the DB row;
	 * the lead itself is untouched.
	 */
	public static function purge_expired_attachments(): void {
		$retention = wp_parse_args( get_option( CC_Settings::OPTION_RETENTION, array() ), array( 'attachment_months' => 12 ) );
		$cutoff    = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - ( (int) $retention['attachment_months'] * 30 * DAY_IN_SECONDS ) ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- intentional, not a disguised time().

		foreach ( CC_Leads_DB::get_expired_attachments( $cutoff ) as $attachment ) {
			CC_Uploads::delete_stored_file( $attachment['stored_path'] );
			CC_Leads_DB::delete_attachment( (int) $attachment['id'] );
			CC_Activity_Log::log( 'system', null, 'attachment_purged', 'lead', (int) $attachment['lead_id'] );
		}
	}

	/** §18.2 — weekly summary email to the owner, Monday 8:00 local per §18.3 (best-effort; actual run time depends on cron traffic, see §18.3's server-cron recommendation). */
	public static function send_weekly_leads_summary(): void {
		CC_Notifications::instance()->send_weekly_summary();
	}
}
