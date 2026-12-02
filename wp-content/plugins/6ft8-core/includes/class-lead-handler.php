<?php
/**
 * Public-facing lead submission handling (§10.1, §10.2, §17.1).
 *
 * Phase 3 fills in: field validation, honeypot/Turnstile checks, rate limiting,
 * duplicate detection (§11.4), file upload handling, lead routing (§11.1) and
 * priority scoring (§11.2), and dispatching the notification/confirmation
 * emails (see CC_Notifications).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CC_Lead_Handler {

	private static ?CC_Lead_Handler $instance = null;

	public static function instance(): CC_Lead_Handler {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {}

	/**
	 * Handles POST /wp-json/cc/v1/leads (quote and contact submissions).
	 * TODO (Phase 3): implement per §10.1/§17.1.
	 */
	public function submit_lead( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		return new WP_Error( 'cc_not_implemented', __( 'Lead submission is not implemented yet.', '6ft8-core' ), array( 'status' => 501 ) );
	}

	/**
	 * Handles POST /wp-json/cc/v1/applications (job applications).
	 * TODO (Phase 3): implement per §10.2/§9.8.
	 */
	public function submit_application( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		return new WP_Error( 'cc_not_implemented', __( 'Job applications are not implemented yet.', '6ft8-core' ), array( 'status' => 501 ) );
	}
}
