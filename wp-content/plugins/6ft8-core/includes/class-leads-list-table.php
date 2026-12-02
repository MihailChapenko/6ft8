<?php
/**
 * Leads list table (§13.2): columns, filters, search, bulk actions.
 * Not in the original §8 file list — added as the natural home for this.
 *
 * CSV export is deliberately NOT a bulk action here — WordPress has already
 * sent the admin-page HTML headers by the time this table renders, so
 * sending CSV Content-Type/Disposition headers from inside it is too late.
 * See CC_Lead_Admin::handle_export_csv(), which runs as a separate
 * admin-post.php request instead.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class CC_Leads_List_Table extends WP_List_Table {

	private ?int $scoped_to_user_id;

	public function __construct( ?int $scoped_to_user_id ) {
		parent::__construct(
			array(
				'singular' => 'lead',
				'plural'   => 'leads',
				'ajax'     => false,
			)
		);

		$this->scoped_to_user_id = $scoped_to_user_id;
	}

	public function get_columns(): array {
		return array(
			'cb'          => '<input type="checkbox" />',
			'created_at'  => __( 'Date', '6ft8-core' ),
			'full_name'   => __( 'Name', '6ft8-core' ),
			'lead_type'   => __( 'Type', '6ft8-core' ),
			'location'    => __( 'City', '6ft8-core' ),
			'status'      => __( 'Status', '6ft8-core' ),
			'priority'    => __( 'Priority', '6ft8-core' ),
			'assigned_to' => __( 'Assignee', '6ft8-core' ),
		);
	}

	public function get_sortable_columns(): array {
		return array(
			'created_at' => array( 'created_at', true ),
			'status'     => array( 'status', false ),
			'priority'   => array( 'priority', false ),
		);
	}

	public function get_bulk_actions(): array {
		return array(
			'mark_spam' => __( 'Mark as Spam', '6ft8-core' ),
			'archive'   => __( 'Archive (soft-delete)', '6ft8-core' ),
		);
	}

	protected function get_filters_from_request(): array {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- these are GET list filters/search, not a state-changing action; bulk actions (which do change state) are nonce-checked separately in process_bulk_action().
		$args = array();

		if ( ! empty( $_GET['status'] ) ) {
			$args['status'] = sanitize_key( wp_unslash( $_GET['status'] ) );
		}

		if ( ! empty( $_GET['lead_type'] ) ) {
			$args['lead_type'] = sanitize_key( wp_unslash( $_GET['lead_type'] ) );
		}

		if ( ! empty( $_GET['assigned_to'] ) ) {
			$args['assigned_to'] = absint( $_GET['assigned_to'] );
		}

		if ( ! empty( $_GET['s'] ) ) {
			$args['search'] = sanitize_text_field( wp_unslash( $_GET['s'] ) );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( $this->scoped_to_user_id ) {
			$args['assigned_to'] = $this->scoped_to_user_id;
		}

		return $args;
	}

	public function prepare_items(): void {
		$this->process_bulk_action();

		$per_page     = 20;
		$current_page = $this->get_pagenum();
		$args         = $this->get_filters_from_request();

		$args['orderby']  = sanitize_key( wp_unslash( $_GET['orderby'] ?? 'created_at' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$args['order']    = sanitize_key( wp_unslash( $_GET['order'] ?? 'desc' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$args['per_page'] = $per_page;
		$args['paged']    = $current_page;

		$total_items = CC_Leads_DB::count_leads( $args );

		$this->items = CC_Leads_DB::list_leads( $args );

		$this->set_pagination_args(
			array(
				'total_items' => $total_items,
				'per_page'    => $per_page,
				'total_pages' => (int) ceil( $total_items / $per_page ),
			)
		);

		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );
	}

	private function process_bulk_action(): void {
		$action = $this->current_action();

		if ( ! $action || ! in_array( $action, array( 'mark_spam', 'archive' ), true ) ) {
			return;
		}

		check_admin_referer( 'bulk-' . $this->_args['plural'] );

		if ( ! current_user_can( 'edit_cc_leads' ) ) {
			return;
		}

		$ids = array_map( 'absint', wp_unslash( $_REQUEST['lead'] ?? array() ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified via check_admin_referer() above.

		foreach ( $ids as $lead_id ) {
			if ( $this->scoped_to_user_id && ! CC_Lead_Admin::lead_belongs_to_user( $lead_id, $this->scoped_to_user_id ) ) {
				continue;
			}

			if ( 'mark_spam' === $action ) {
				CC_Leads_DB::update_lead( $lead_id, array( 'is_spam' => 1 ) );
			} elseif ( 'archive' === $action ) {
				// Soft-delete only — see §13.2: rows are never hard-deleted.
				CC_Leads_DB::update_lead( $lead_id, array( 'status' => 'archived' ) );
			}

			CC_Activity_Log::log( 'user', (string) get_current_user_id(), "lead_{$action}", 'lead', $lead_id );
		}
	}

	public function column_cb( $item ): string {
		return sprintf( '<input type="checkbox" name="lead[]" value="%d" />', (int) $item['id'] );
	}

	public function column_created_at( array $item ): string {
		return esc_html( mysql2date( 'Y-m-d g:i a', $item['created_at'] ) );
	}

	public function column_full_name( array $item ): string {
		$view_url = add_query_arg(
			array(
				'page'    => 'cc-leads',
				'lead_id' => (int) $item['id'],
			),
			admin_url( 'admin.php' )
		);

		return sprintf(
			'<strong><a href="%1$s">%2$s</a></strong><br /><span class="description">%3$s &middot; %4$s</span>',
			esc_url( $view_url ),
			esc_html( $item['full_name'] ),
			esc_html( $item['email'] ),
			esc_html( $item['phone'] )
		);
	}

	public function column_lead_type( array $item ): string {
		return esc_html( ucwords( str_replace( '_', ' ', $item['lead_type'] ) ) );
	}

	public function column_location( array $item ): string {
		return esc_html( $item['location'] ? $item['location'] : '—' );
	}

	public function column_status( array $item ): string {
		if ( $item['is_spam'] ) {
			return '<span class="cc-status-badge cc-status-badge--spam">' . esc_html__( 'Spam', '6ft8-core' ) . '</span>';
		}

		return '<span class="cc-status-badge">' . esc_html( ucwords( str_replace( '_', ' ', $item['status'] ) ) ) . '</span>';
	}

	public function column_priority( array $item ): string {
		$class = 'high' === $item['priority'] ? 'cc-status-badge--high' : '';
		return '<span class="cc-status-badge ' . esc_attr( $class ) . '">' . esc_html( ucfirst( $item['priority'] ) ) . '</span>';
	}

	public function column_assigned_to( array $item ): string {
		if ( ! $item['assigned_to'] ) {
			return '—';
		}

		$user = get_userdata( (int) $item['assigned_to'] );

		return $user ? esc_html( $user->display_name ) : '—';
	}

	protected function extra_tablenav( $which ): void {
		if ( 'top' !== $which ) {
			return;
		}

		$current_status = sanitize_key( wp_unslash( $_GET['status'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$current_type   = sanitize_key( wp_unslash( $_GET['lead_type'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$statuses = array( '', 'new', 'contacted', 'site_visit', 'quoted', 'won', 'lost', 'spam', 'archived' );
		$types    = array( '', 'quote', 'contact', 'job_application' );
		?>
		<div class="alignleft actions">
			<select name="status">
				<option value=""><?php esc_html_e( 'All statuses', '6ft8-core' ); ?></option>
				<?php foreach ( array_filter( $statuses ) as $status ) : ?>
					<option value="<?php echo esc_attr( $status ); ?>" <?php selected( $current_status, $status ); ?>>
						<?php echo esc_html( ucwords( str_replace( '_', ' ', $status ) ) ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<select name="lead_type">
				<option value=""><?php esc_html_e( 'All types', '6ft8-core' ); ?></option>
				<?php foreach ( array_filter( $types ) as $type ) : ?>
					<option value="<?php echo esc_attr( $type ); ?>" <?php selected( $current_type, $type ); ?>>
						<?php echo esc_html( ucwords( str_replace( '_', ' ', $type ) ) ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<?php submit_button( __( 'Filter', '6ft8-core' ), '', 'filter_action', false ); ?>
			<a class="button" href="
			<?php
			echo esc_url(
				add_query_arg(
					array(
						'status'    => $current_status,
						'lead_type' => $current_type,
					),
					wp_nonce_url( admin_url( 'admin-post.php?action=cc_export_leads' ), 'cc_export_leads' )
				)
			);
			?>
									">
				<?php esc_html_e( 'Export CSV', '6ft8-core' ); ?>
			</a>
		</div>
		<?php
	}
}
