<?php
/**
 * Background task scheduling (§18). WP core only ships 'hourly', 'twicedaily'
 * and 'daily' cron schedules, so this registers the 15-minute and weekly
 * intervals the §18.3 table needs.
 *
 * Task callbacks are stubs for now — Phase 3/4 implement the actual work
 * (email retry, reminders, retention purges, job-posting expiry, the weekly
 * summary). `cc_send_staff_notification`/`cc_send_client_confirmation` are
 * registered in CC_Notifications, not here, since they fire synchronously on
 * submit rather than on a recurring schedule (see §18.3).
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

	/** TODO (Phase 4/5): §9.8 — close job_posting past closing_date. */
	public static function close_expired_job_postings(): void {}

	/** TODO (Phase 4): §19 — anonymize lost/archived leads after the retention period. */
	public static function anonymize_old_leads(): void {}

	/** TODO (Phase 4): §19 — delete attachments after the retention period unless the lead is won. */
	public static function purge_expired_attachments(): void {}

	/** TODO (Phase 4): §18.2 — weekly summary email to the owner. */
	public static function send_weekly_leads_summary(): void {}
}
