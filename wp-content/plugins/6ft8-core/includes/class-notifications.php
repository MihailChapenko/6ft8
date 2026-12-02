<?php
/**
 * Staff notification / client confirmation emails (§10.1 step 8-9, §12).
 *
 * Dispatch is synchronous on submit (see the §18.3 note on why these two
 * hooks do not ride the 5-minute cron); CC_Lead_Handler fires
 * `do_action( 'cc_send_staff_notification', $lead_id )` and
 * `do_action( 'cc_send_client_confirmation', $lead_id )` once a lead is saved.
 * Failed sends are expected to be logged via CC_Leads_DB::insert_email_log()
 * and retried by the `cc_retry_failed_emails` scheduled task.
 *
 * TODO (Phase 3): implement the method bodies below and wire the templates
 * in templates/emails/.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CC_Notifications {

	private static ?CC_Notifications $instance = null;

	public static function instance(): CC_Notifications {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'cc_send_staff_notification', array( $this, 'send_staff_notification' ) );
		add_action( 'cc_send_client_confirmation', array( $this, 'send_client_confirmation' ) );
	}

	/** TODO (Phase 3): render templates/emails/staff-new-lead.php and send via wp_mail(). */
	public function send_staff_notification( int $lead_id ): void {}

	/** TODO (Phase 3): render templates/emails/client-confirmation.php and send via wp_mail(). */
	public function send_client_confirmation( int $lead_id ): void {}

	/** TODO (Phase 3): re-attempt rows in wp_cc_email_log with status = 'failed'. */
	public function retry_failed_emails(): void {}
}
