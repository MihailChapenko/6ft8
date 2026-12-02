<?php
/**
 * Admin-side lead management (§13.1, §13.2) and the authenticated REST
 * endpoints under /wp-json/cc/v1/admin/* (§16.2).
 *
 * Phase 4 fills in: the leads list table (filters, search, bulk actions),
 * the detail view, CSV export, and the Sales-role row-level scoping to
 * assigned_to described in §13.5/§16.2.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CC_Lead_Admin {

	private static ?CC_Lead_Admin $instance = null;

	public static function instance(): CC_Lead_Admin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
	}

	public function register_menu(): void {
		add_menu_page(
			__( 'Leads', '6ft8-core' ),
			__( 'Leads', '6ft8-core' ),
			'edit_cc_leads',
			'cc-leads',
			array( $this, 'render_leads_page' ),
			'dashicons-email-alt',
			25
		);
	}

	/** TODO (Phase 4): list table with filters/search/bulk actions per §13.2. */
	public function render_leads_page(): void {
		echo '<div class="wrap"><h1>' . esc_html__( 'Leads', '6ft8-core' ) . '</h1>';
		echo '<p>' . esc_html__( 'Lead management is not implemented yet (Phase 4).', '6ft8-core' ) . '</p></div>';
	}

	/** TODO (Phase 4): GET /wp-json/cc/v1/admin/leads */
	public function get_leads( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		return new WP_Error( 'cc_not_implemented', __( 'Not implemented yet.', '6ft8-core' ), array( 'status' => 501 ) );
	}

	/** TODO (Phase 4): GET /wp-json/cc/v1/admin/leads/{id} */
	public function get_lead( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		return new WP_Error( 'cc_not_implemented', __( 'Not implemented yet.', '6ft8-core' ), array( 'status' => 501 ) );
	}

	/** TODO (Phase 4): PATCH /wp-json/cc/v1/admin/leads/{id} */
	public function update_lead( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		return new WP_Error( 'cc_not_implemented', __( 'Not implemented yet.', '6ft8-core' ), array( 'status' => 501 ) );
	}

	/** TODO (Phase 4): POST /wp-json/cc/v1/admin/leads/{id}/notes */
	public function add_note( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		return new WP_Error( 'cc_not_implemented', __( 'Not implemented yet.', '6ft8-core' ), array( 'status' => 501 ) );
	}

	/** TODO (Phase 3/4): POST /wp-json/cc/v1/admin/leads/{id}/resend-email */
	public function resend_email( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		return new WP_Error( 'cc_not_implemented', __( 'Not implemented yet.', '6ft8-core' ), array( 'status' => 501 ) );
	}

	/** TODO (Phase 4): GET /wp-json/cc/v1/admin/leads/export */
	public function export_leads( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		return new WP_Error( 'cc_not_implemented', __( 'Not implemented yet.', '6ft8-core' ), array( 'status' => 501 ) );
	}

	/** TODO (Phase 3): GET /wp-json/cc/v1/admin/attachments/{id} — authenticated download. */
	public function get_attachment( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		return new WP_Error( 'cc_not_implemented', __( 'Not implemented yet.', '6ft8-core' ), array( 'status' => 501 ) );
	}

	/**
	 * Permission check for the admin endpoints. Row-level "assigned leads
	 * only" scoping for the Sales role (§13.5, §16.2) is applied inside each
	 * callback above, not here, since it depends on the specific lead being
	 * accessed.
	 */
	public function check_permission(): bool {
		return current_user_can( 'edit_cc_leads' );
	}
}
