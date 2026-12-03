<?php
/**
 * Background task scheduling (§18). WP core only ships 'hourly', 'twicedaily'
 * and 'daily' cron schedules, so this registers the 15-minute and weekly
 * intervals the §18.3 table needs.
 *
 * `cc_retry_failed_emails` and `cc_close_expired_job_postings` have real
 * bodies; `cc_remind_unactioned_leads`, `cc_purge_spam_leads`,
 * `cc_anonymize_old_leads`, `cc_purge_expired_attachments`, and
 * `cc_weekly_leads_summary` are still no-op stubs (Phase 4/5 retention work).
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

	/** TODO (Phase 3/4): §11.3 — leads with status = new after 24h. */
	public static function remind_unactioned_leads(): void {}

	/** TODO (Phase 3/4): §11.4/§19 — spam older than 30 days. */
	public static function purge_spam_leads(): void {}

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

	/** TODO (Phase 4): §19 — anonymize lost/archived leads after the retention period. */
	public static function anonymize_old_leads(): void {}

	/** TODO (Phase 4): §19 — delete attachments after the retention period unless the lead is won. */
	public static function purge_expired_attachments(): void {}

	/** TODO (Phase 4): §18.2 — weekly summary email to the owner. */
	public static function send_weekly_leads_summary(): void {}
}
