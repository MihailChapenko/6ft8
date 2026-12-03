<?php
/**
 * Admin-side lead management (§13.1, §13.2) and the authenticated REST
 * endpoints under /wp-json/cc/v1/admin/* (§16.2).
 *
 * Row-level "assigned leads only" scoping for the Sales role (§13.5) is
 * applied to every method here, not just the capability check: a user
 * whose roles don't include administrator/editor is scoped to
 * assigned_to = their own ID, both in the list table and every single-lead
 * lookup (list/detail/update/notes/attachments).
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
		add_action( 'admin_post_cc_export_leads', array( $this, 'handle_export_csv' ) );
		add_action( 'wp_dashboard_setup', array( $this, 'register_dashboard_widget' ) );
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

	/**
	 * Returns the current user's ID if they should be scoped to their own
	 * assigned leads (§13.5 — anyone without the administrator/editor role),
	 * or null if they can see everything.
	 */
	public static function current_scope_user_id(): ?int {
		$user = wp_get_current_user();

		if ( array_intersect( array( 'administrator', 'editor' ), $user->roles ) ) {
			return null;
		}

		return $user->ID;
	}

	public static function lead_belongs_to_user( int $lead_id, int $user_id ): bool {
		$lead = CC_Leads_DB::get_lead( $lead_id );

		return $lead && (int) $lead['assigned_to'] === $user_id;
	}

	/**
	 * Dispatches between the list table and the single-lead detail view —
	 * both live under the same admin menu page, per §13.1.
	 */
	public function render_leads_page(): void {
		$lead_id = isset( $_GET['lead_id'] ) ? absint( $_GET['lead_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- navigation param, not a state change.

		if ( $lead_id ) {
			$this->render_detail_view( $lead_id );
			return;
		}

		$this->render_list_view();
	}

	private function render_list_view(): void {
		$scope_user_id = self::current_scope_user_id();
		$table         = new CC_Leads_List_Table( $scope_user_id );
		$table->prepare_items();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Leads', '6ft8-core' ); ?></h1>
			<form method="get">
				<input type="hidden" name="page" value="cc-leads" />
				<?php
				$table->search_box( __( 'Search leads', '6ft8-core' ), 'cc-lead-search' );
				wp_nonce_field( 'bulk-leads' );
				$table->display();
				?>
			</form>
		</div>
		<?php
	}

	private function render_detail_view( int $lead_id ): void {
		$scope_user_id = self::current_scope_user_id();

		if ( $scope_user_id && ! self::lead_belongs_to_user( $lead_id, $scope_user_id ) ) {
			wp_die( esc_html__( 'You can only view leads assigned to you.', '6ft8-core' ), '', array( 'response' => 403 ) );
		}

		$notice = $this->handle_detail_post( $lead_id, $scope_user_id );

		$lead = CC_Leads_DB::get_lead( $lead_id );

		if ( ! $lead ) {
			wp_die( esc_html__( 'Lead not found.', '6ft8-core' ), '', array( 'response' => 404 ) );
		}

		$notes       = CC_Leads_DB::get_notes_for_lead( $lead_id );
		$attachments = CC_Leads_DB::get_attachments_for_lead( $lead_id );
		// service_id doubles as the applied-to job_posting ID for job_application
		// leads (§14.4 has no separate column for it) — see Non-Obvious Design Rules.
		$service       = $lead['service_id'] ? get_the_title( (int) $lead['service_id'] ) : '';
		$service_label = 'job_application' === $lead['lead_type']
			? __( 'Position Applied For', '6ft8-core' )
			: __( 'Service', '6ft8-core' );
		$back_url      = admin_url( 'admin.php?page=cc-leads' );

		$statuses   = array( 'new', 'contacted', 'site_visit', 'quoted', 'won', 'lost', 'spam', 'archived' );
		$assignable = get_users( array( 'capability' => 'edit_cc_leads' ) );
		?>
		<div class="wrap">
			<h1>
				<?php echo esc_html( $lead['full_name'] ); ?>
				<a href="<?php echo esc_url( $back_url ); ?>" class="page-title-action"><?php esc_html_e( '&larr; All Leads', '6ft8-core' ); ?></a>
			</h1>

			<?php if ( $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $notice ); ?></p></div>
			<?php endif; ?>

			<div id="cc-lead-detail">
				<table class="form-table">
					<tr><th><?php esc_html_e( 'Email', '6ft8-core' ); ?></th><td><a href="<?php echo esc_attr( 'mailto:' . $lead['email'] ); ?>"><?php echo esc_html( $lead['email'] ); ?></a></td></tr>
					<tr><th><?php esc_html_e( 'Phone', '6ft8-core' ); ?></th><td><a href="<?php echo esc_attr( 'tel:' . $lead['phone'] ); ?>"><?php echo esc_html( $lead['phone'] ); ?></a></td></tr>
					<tr><th><?php esc_html_e( 'Type', '6ft8-core' ); ?></th><td><?php echo esc_html( ucwords( str_replace( '_', ' ', $lead['lead_type'] ) ) ); ?></td></tr>
					<?php if ( $service ) : ?>
						<tr><th><?php echo esc_html( $service_label ); ?></th><td><?php echo esc_html( $service ); ?></td></tr>
					<?php endif; ?>
					<?php if ( $lead['project_type'] ) : ?>
						<tr><th><?php esc_html_e( 'Project Type', '6ft8-core' ); ?></th><td><?php echo esc_html( ucfirst( $lead['project_type'] ) ); ?></td></tr>
					<?php endif; ?>
					<?php if ( $lead['location'] ) : ?>
						<tr><th><?php esc_html_e( 'Location', '6ft8-core' ); ?></th><td><?php echo esc_html( $lead['location'] ); ?></td></tr>
					<?php endif; ?>
					<?php if ( $lead['start_timeframe'] ) : ?>
						<tr><th><?php esc_html_e( 'Timeframe', '6ft8-core' ); ?></th><td><?php echo esc_html( ucwords( str_replace( '_', ' ', $lead['start_timeframe'] ) ) ); ?></td></tr>
					<?php endif; ?>
					<tr><th><?php esc_html_e( 'Message', '6ft8-core' ); ?></th><td><?php echo nl2br( esc_html( $lead['message'] ) ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Received', '6ft8-core' ); ?></th><td><?php echo esc_html( mysql2date( 'F j, Y g:i a', $lead['created_at'] ) ); ?></td></tr>
				</table>

				<?php if ( ! empty( $attachments ) ) : ?>
					<h2><?php esc_html_e( 'Attachments', '6ft8-core' ); ?></h2>
					<ul>
						<?php foreach ( $attachments as $attachment ) : ?>
							<li>
								<a href="<?php echo esc_url( rest_url( 'cc/v1/admin/attachments/' . $attachment['id'] ) ); ?>">
									<?php echo esc_html( $attachment['original_name'] ); ?>
								</a>
								(<?php echo esc_html( size_format( (int) $attachment['size_bytes'] ) ); ?>)
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<h2><?php esc_html_e( 'Status &amp; Assignment', '6ft8-core' ); ?></h2>
				<form method="post">
					<?php wp_nonce_field( 'cc_update_lead_' . $lead_id ); ?>
					<input type="hidden" name="cc_action" value="update_lead" />
					<table class="form-table">
						<tr>
							<th><label for="cc_status"><?php esc_html_e( 'Status', '6ft8-core' ); ?></label></th>
							<td>
								<select name="status" id="cc_status">
									<?php foreach ( $statuses as $status ) : ?>
										<option value="<?php echo esc_attr( $status ); ?>" <?php selected( $lead['status'], $status ); ?>>
											<?php echo esc_html( ucwords( str_replace( '_', ' ', $status ) ) ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
						<?php if ( ! $scope_user_id ) : // Sales users can't reassign leads to others. ?>
							<tr>
								<th><label for="cc_assigned_to"><?php esc_html_e( 'Assigned To', '6ft8-core' ); ?></label></th>
								<td>
									<select name="assigned_to" id="cc_assigned_to">
										<option value=""><?php esc_html_e( 'Unassigned', '6ft8-core' ); ?></option>
										<?php foreach ( $assignable as $user ) : ?>
											<option value="<?php echo esc_attr( $user->ID ); ?>" <?php selected( (int) $lead['assigned_to'], $user->ID ); ?>>
												<?php echo esc_html( $user->display_name ); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</td>
							</tr>
						<?php endif; ?>
					</table>
					<?php submit_button( __( 'Save', '6ft8-core' ) ); ?>
				</form>

				<h2><?php esc_html_e( 'Notes', '6ft8-core' ); ?></h2>
				<?php foreach ( $notes as $note ) : ?>
					<?php $author = get_userdata( (int) $note['user_id'] ); ?>
					<p>
						<strong><?php echo esc_html( $author ? $author->display_name : __( 'Unknown', '6ft8-core' ) ); ?></strong>
						&middot; <?php echo esc_html( mysql2date( 'M j, Y g:i a', $note['created_at'] ) ); ?><br />
						<?php echo nl2br( esc_html( $note['note'] ) ); ?>
					</p>
				<?php endforeach; ?>
				<?php if ( empty( $notes ) ) : ?>
					<p><em><?php esc_html_e( 'No notes yet.', '6ft8-core' ); ?></em></p>
				<?php endif; ?>

				<form method="post">
					<?php wp_nonce_field( 'cc_add_note_' . $lead_id ); ?>
					<input type="hidden" name="cc_action" value="add_note" />
					<textarea name="note" rows="3" style="width:100%;max-width:600px;" required></textarea>
					<?php submit_button( __( 'Add Note', '6ft8-core' ) ); ?>
				</form>

				<h2><?php esc_html_e( 'Notifications', '6ft8-core' ); ?></h2>
				<form method="post">
					<?php wp_nonce_field( 'cc_resend_' . $lead_id ); ?>
					<input type="hidden" name="cc_action" value="resend_staff" />
					<?php submit_button( __( 'Resend Staff Notification', '6ft8-core' ), 'secondary' ); ?>
				</form>
				<form method="post">
					<?php wp_nonce_field( 'cc_resend_' . $lead_id ); ?>
					<input type="hidden" name="cc_action" value="resend_client" />
					<?php submit_button( __( 'Resend Client Confirmation', '6ft8-core' ), 'secondary' ); ?>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Handles the detail view's three POST forms (status/assignment update,
	 * add note, resend email) inline, without redirecting — WordPress has
	 * already sent the admin-page HTML headers by the time this page
	 * callback runs, so a wp_safe_redirect() here would fail.
	 */
	private function handle_detail_post( int $lead_id, ?int $scope_user_id ): string {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';

		if ( 'POST' !== $method || empty( $_POST['cc_action'] ) ) {
			return '';
		}

		$action = sanitize_key( wp_unslash( $_POST['cc_action'] ) );

		if ( 'update_lead' === $action && check_admin_referer( 'cc_update_lead_' . $lead_id ) ) {
			$data = array( 'status' => sanitize_key( wp_unslash( $_POST['status'] ?? 'new' ) ) );

			if ( ! $scope_user_id && isset( $_POST['assigned_to'] ) ) {
				$assigned_to         = absint( $_POST['assigned_to'] );
				$data['assigned_to'] = $assigned_to ? $assigned_to : null;
			}

			CC_Leads_DB::update_lead( $lead_id, $data );
			CC_Activity_Log::log( 'user', (string) get_current_user_id(), 'lead_updated', 'lead', $lead_id, null, $data );

			return __( 'Lead updated.', '6ft8-core' );
		}

		if ( 'add_note' === $action && check_admin_referer( 'cc_add_note_' . $lead_id ) && ! empty( $_POST['note'] ) ) {
			CC_Leads_DB::insert_note( $lead_id, get_current_user_id(), sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) );

			return __( 'Note added.', '6ft8-core' );
		}

		if ( 'resend_staff' === $action && check_admin_referer( 'cc_resend_' . $lead_id ) ) {
			do_action( 'cc_send_staff_notification', $lead_id );

			return __( 'Staff notification resent.', '6ft8-core' );
		}

		if ( 'resend_client' === $action && check_admin_referer( 'cc_resend_' . $lead_id ) ) {
			do_action( 'cc_send_client_confirmation', $lead_id );

			return __( 'Client confirmation resent.', '6ft8-core' );
		}

		return '';
	}

	public function handle_export_csv(): void {
		check_admin_referer( 'cc_export_leads' );

		if ( ! current_user_can( 'edit_cc_leads' ) ) {
			wp_die( esc_html__( 'You do not have permission to export leads.', '6ft8-core' ), '', array( 'response' => 403 ) );
		}

		$args = array(
			'status'    => sanitize_key( wp_unslash( $_GET['status'] ?? '' ) ),
			'lead_type' => sanitize_key( wp_unslash( $_GET['lead_type'] ?? '' ) ),
			'per_page'  => 10000,
			'paged'     => 1,
		);

		$scope_user_id = self::current_scope_user_id();
		if ( $scope_user_id ) {
			$args['assigned_to'] = $scope_user_id;
		}

		$leads = CC_Leads_DB::list_leads( $args );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="leads-' . gmdate( 'Y-m-d' ) . '.csv"' );

		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- streaming a CSV response body, not a file on disk.

		fputcsv( $out, array( 'ID', 'Date', 'Type', 'Name', 'Email', 'Phone', 'Service', 'Project Type', 'Location', 'Status', 'Priority', 'Assigned To', 'Message' ) );

		foreach ( $leads as $lead ) {
			$assignee = $lead['assigned_to'] ? get_userdata( (int) $lead['assigned_to'] ) : null;
			$service  = $lead['service_id'] ? get_the_title( (int) $lead['service_id'] ) : '';

			fputcsv(
				$out,
				array(
					$lead['id'],
					$lead['created_at'],
					$lead['lead_type'],
					$lead['full_name'],
					$lead['email'],
					$lead['phone'],
					$service,
					$lead['project_type'],
					$lead['location'],
					$lead['status'],
					$lead['priority'],
					$assignee ? $assignee->display_name : '',
					$lead['message'],
				)
			);
		}

		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	public function register_dashboard_widget(): void {
		if ( ! current_user_can( 'edit_cc_leads' ) ) {
			return;
		}

		wp_add_dashboard_widget( 'cc_leads_summary', __( 'Leads Summary', '6ft8-core' ), array( $this, 'render_dashboard_widget' ) );
	}

	public function render_dashboard_widget(): void {
		$scope_user_id = self::current_scope_user_id();
		$base_args     = $scope_user_id ? array( 'assigned_to' => $scope_user_id ) : array();
		$new_this_week = CC_Leads_DB::count_created_since( WEEK_IN_SECONDS, $scope_user_id );

		echo '<p>' . esc_html(
			sprintf(
				/* translators: %d: number of new leads */
				_n( '%d new lead this week', '%d new leads this week', $new_this_week, '6ft8-core' ),
				$new_this_week
			)
		) . '</p>';

		echo '<table class="widefat"><tbody>';
		foreach ( array( 'new', 'contacted', 'site_visit', 'quoted', 'won', 'lost' ) as $status ) {
			$count = CC_Leads_DB::count_leads( array_merge( $base_args, array( 'status' => $status ) ) );
			echo '<tr><td>' . esc_html( ucwords( str_replace( '_', ' ', $status ) ) ) . '</td><td>' . esc_html( $count ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	/** GET /wp-json/cc/v1/admin/leads */
	public function get_leads( WP_REST_Request $request ): WP_REST_Response {
		$page = (int) $request->get_param( 'page' );

		$args = array(
			'status'    => $request->get_param( 'status' ),
			'lead_type' => $request->get_param( 'lead_type' ),
			'search'    => $request->get_param( 'search' ),
			'paged'     => $page ? $page : 1,
		);

		$scope_user_id = self::current_scope_user_id();
		if ( $scope_user_id ) {
			$args['assigned_to'] = $scope_user_id;
		} elseif ( $request->get_param( 'assigned_to' ) ) {
			$args['assigned_to'] = (int) $request->get_param( 'assigned_to' );
		}

		return new WP_REST_Response(
			array(
				'leads' => CC_Leads_DB::list_leads( $args ),
				'total' => CC_Leads_DB::count_leads( $args ),
			)
		);
	}

	/** GET /wp-json/cc/v1/admin/leads/{id} */
	public function get_lead( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$lead_id = (int) $request->get_param( 'id' );
		$denied  = $this->deny_unless_accessible( $lead_id );

		if ( $denied ) {
			return $denied;
		}

		$lead = CC_Leads_DB::get_lead( $lead_id );

		return new WP_REST_Response(
			array(
				'lead'        => $lead,
				'notes'       => CC_Leads_DB::get_notes_for_lead( $lead_id ),
				'attachments' => CC_Leads_DB::get_attachments_for_lead( $lead_id ),
			)
		);
	}

	/** PATCH /wp-json/cc/v1/admin/leads/{id} */
	public function update_lead( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$lead_id = (int) $request->get_param( 'id' );
		$denied  = $this->deny_unless_accessible( $lead_id );

		if ( $denied ) {
			return $denied;
		}

		$data = array();

		if ( null !== $request->get_param( 'status' ) ) {
			$data['status'] = sanitize_key( $request->get_param( 'status' ) );
		}

		if ( null !== $request->get_param( 'priority' ) ) {
			$data['priority'] = sanitize_key( $request->get_param( 'priority' ) );
		}

		if ( null !== $request->get_param( 'assignedTo' ) && ! self::current_scope_user_id() ) {
			$assigned_to         = absint( $request->get_param( 'assignedTo' ) );
			$data['assigned_to'] = $assigned_to ? $assigned_to : null;
		}

		if ( empty( $data ) ) {
			return new WP_Error( 'cc_no_fields', __( 'No updatable fields provided.', '6ft8-core' ), array( 'status' => 400 ) );
		}

		CC_Leads_DB::update_lead( $lead_id, $data );
		CC_Activity_Log::log( 'user', (string) get_current_user_id(), 'lead_updated', 'lead', $lead_id, null, $data );

		return new WP_REST_Response( array( 'lead' => CC_Leads_DB::get_lead( $lead_id ) ) );
	}

	/** POST /wp-json/cc/v1/admin/leads/{id}/notes */
	public function add_note( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$lead_id = (int) $request->get_param( 'id' );
		$denied  = $this->deny_unless_accessible( $lead_id );

		if ( $denied ) {
			return $denied;
		}

		$note = sanitize_textarea_field( (string) $request->get_param( 'note' ) );

		if ( '' === $note ) {
			return new WP_Error( 'cc_empty_note', __( 'Note text is required.', '6ft8-core' ), array( 'status' => 400 ) );
		}

		$note_id = CC_Leads_DB::insert_note( $lead_id, get_current_user_id(), $note );

		if ( is_wp_error( $note_id ) ) {
			return $note_id;
		}

		return new WP_REST_Response( array( 'notes' => CC_Leads_DB::get_notes_for_lead( $lead_id ) ), 201 );
	}

	/** POST /wp-json/cc/v1/admin/leads/{id}/resend-email */
	public function resend_email( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$lead_id = (int) $request->get_param( 'id' );
		$denied  = $this->deny_unless_accessible( $lead_id );

		if ( $denied ) {
			return $denied;
		}

		$which = 'client' === $request->get_param( 'which' ) ? 'client' : 'staff';

		do_action( 'client' === $which ? 'cc_send_client_confirmation' : 'cc_send_staff_notification', $lead_id );

		return new WP_REST_Response( array( 'resent' => $which ) );
	}

	/** GET /wp-json/cc/v1/admin/leads/export — same CSV as handle_export_csv(), as a REST response. */
	public function export_leads( WP_REST_Request $request ): WP_REST_Response {
		$args = array(
			'status'    => $request->get_param( 'status' ),
			'lead_type' => $request->get_param( 'lead_type' ),
			'per_page'  => 10000,
			'paged'     => 1,
		);

		$scope_user_id = self::current_scope_user_id();
		if ( $scope_user_id ) {
			$args['assigned_to'] = $scope_user_id;
		}

		return new WP_REST_Response( array( 'leads' => CC_Leads_DB::list_leads( $args ) ) );
	}

	/**
	 * GET /wp-json/cc/v1/admin/attachments/{id} — authenticated download.
	 * Streams the file directly and exits rather than returning a normal
	 * JSON REST response, since this serves binary file content.
	 */
	public function get_attachment( WP_REST_Request $request ): ?WP_Error {
		$attachment = CC_Leads_DB::get_attachment( (int) $request->get_param( 'id' ) );

		if ( ! $attachment ) {
			return new WP_Error( 'cc_attachment_not_found', __( 'Attachment not found.', '6ft8-core' ), array( 'status' => 404 ) );
		}

		$denied = $this->deny_unless_accessible( (int) $attachment['lead_id'] );

		if ( $denied ) {
			return $denied;
		}

		$upload_dir = wp_upload_dir();
		$path       = trailingslashit( $upload_dir['basedir'] ) . $attachment['stored_path'];
		$real_base  = realpath( trailingslashit( $upload_dir['basedir'] ) . 'cc-private' );
		$real_path  = realpath( $path );

		if ( ! $real_path || ! $real_base || 0 !== strpos( $real_path, $real_base ) ) {
			return new WP_Error( 'cc_attachment_not_found', __( 'Attachment not found.', '6ft8-core' ), array( 'status' => 404 ) );
		}

		header( 'Content-Type: ' . $attachment['mime_type'] );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $attachment['original_name'] ) . '"' );
		header( 'Content-Length: ' . filesize( $real_path ) );

		// Streaming a validated local file path directly avoids loading the
		// whole attachment into memory; WP_Filesystem has no streaming
		// equivalent, and there's no "output" here needing escaping.
		readfile( $real_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile, WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * Shared Sales row-scoping check for the REST endpoints above: returns a
	 * 403 WP_Error if the current user is scoped to their own leads and this
	 * one isn't assigned to them, else null.
	 */
	private function deny_unless_accessible( int $lead_id ): ?WP_Error {
		$scope_user_id = self::current_scope_user_id();

		if ( $scope_user_id && ! self::lead_belongs_to_user( $lead_id, $scope_user_id ) ) {
			return new WP_Error( 'cc_forbidden', __( 'You can only access leads assigned to you.', '6ft8-core' ), array( 'status' => 403 ) );
		}

		return null;
	}

	/**
	 * Permission check for the admin endpoints. Row-level "assigned leads
	 * only" scoping for the Sales role (§13.5, §16.2) happens inside each
	 * callback above via deny_unless_accessible(), since it depends on the
	 * specific lead being accessed.
	 */
	public function check_permission(): bool {
		return current_user_can( 'edit_cc_leads' );
	}
}
