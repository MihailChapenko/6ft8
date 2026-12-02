<?php
/**
 * Custom table schema (§14.4-14.8) and a thin, prepared-statement data layer.
 *
 * Business logic (validation, routing, spam checks) lives in CC_Lead_Handler;
 * this class only knows how to read/write rows.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CC_Leads_DB {

	public static function leads_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'cc_leads';
	}

	public static function notes_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'cc_lead_notes';
	}

	public static function attachments_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'cc_lead_attachments';
	}

	public static function event_log_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'cc_event_log';
	}

	public static function email_log_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'cc_email_log';
	}

	/**
	 * Creates/updates all custom tables via dbDelta() and records the schema
	 * version (§23.3) so a future version bump can re-run migrations.
	 */
	public static function create_tables(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$leads           = self::leads_table();
		$notes           = self::notes_table();
		$attachments     = self::attachments_table();
		$event_log       = self::event_log_table();
		$email_log       = self::email_log_table();

		$sql = "CREATE TABLE {$leads} (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  lead_type       VARCHAR(32)  NOT NULL,
  status          VARCHAR(32)  NOT NULL DEFAULT 'new',
  priority        VARCHAR(16)  NOT NULL DEFAULT 'normal',
  full_name       VARCHAR(255) NOT NULL,
  email           VARCHAR(255) NOT NULL,
  phone           VARCHAR(64)  NOT NULL,
  contact_method  VARCHAR(16)  NULL,
  service_id      BIGINT UNSIGNED NULL,
  project_type    VARCHAR(32)  NULL,
  location        VARCHAR(255) NULL,
  budget_range    VARCHAR(64)  NULL,
  start_timeframe VARCHAR(64)  NULL,
  message         TEXT         NULL,
  referral_source VARCHAR(64)  NULL,
  utm_source      VARCHAR(128) NULL,
  utm_medium      VARCHAR(128) NULL,
  utm_campaign    VARCHAR(128) NULL,
  page_url        VARCHAR(500) NULL,
  consent_given   TINYINT(1)   NOT NULL DEFAULT 0,
  consent_at      DATETIME     NULL,
  ip_hash         CHAR(64)     NULL,
  assigned_to     BIGINT UNSIGNED NULL,
  is_spam         TINYINT(1)   NOT NULL DEFAULT 0,
  created_at      DATETIME     NOT NULL,
  updated_at      DATETIME     NOT NULL,
  PRIMARY KEY  (id),
  KEY idx_status (status),
  KEY idx_type_created (lead_type, created_at),
  KEY idx_email (email),
  KEY idx_assigned (assigned_to),
  KEY idx_service (service_id)
) {$charset_collate};

CREATE TABLE {$notes} (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  lead_id     BIGINT UNSIGNED NOT NULL,
  user_id     BIGINT UNSIGNED NOT NULL,
  note        TEXT NOT NULL,
  created_at  DATETIME NOT NULL,
  PRIMARY KEY  (id),
  KEY idx_lead (lead_id)
) {$charset_collate};

CREATE TABLE {$attachments} (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  lead_id       BIGINT UNSIGNED NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  stored_path   VARCHAR(500) NOT NULL,
  mime_type     VARCHAR(100) NOT NULL,
  size_bytes    BIGINT UNSIGNED NOT NULL,
  created_at    DATETIME NOT NULL,
  PRIMARY KEY  (id),
  KEY idx_lead (lead_id)
) {$charset_collate};

CREATE TABLE {$event_log} (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  actor_type   VARCHAR(32)  NOT NULL,
  actor_id     VARCHAR(64)  NULL,
  action       VARCHAR(255) NOT NULL,
  entity_type  VARCHAR(64)  NOT NULL,
  entity_id    BIGINT UNSIGNED NULL,
  before_json  JSON NULL,
  after_json   JSON NULL,
  created_at   DATETIME NOT NULL,
  PRIMARY KEY  (id),
  KEY idx_entity (entity_type, entity_id),
  KEY idx_created (created_at)
) {$charset_collate};

CREATE TABLE {$email_log} (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  lead_id        BIGINT UNSIGNED NULL,
  recipient      VARCHAR(255) NOT NULL,
  template       VARCHAR(64)  NOT NULL,
  status         VARCHAR(32)  NOT NULL,
  error_message  TEXT NULL,
  sent_at        DATETIME NULL,
  created_at     DATETIME NOT NULL,
  PRIMARY KEY  (id),
  KEY idx_lead (lead_id),
  KEY idx_status (status)
) {$charset_collate};";

		dbDelta( $sql );

		update_option( 'cc_core_db_version', CC_CORE_DB_VERSION );
	}

	public static function insert_lead( array $data ): int|WP_Error {
		global $wpdb;

		$now = current_time( 'mysql' );

		$row = wp_parse_args(
			$data,
			array(
				'status'     => 'new',
				'priority'   => 'normal',
				'is_spam'    => 0,
				'created_at' => $now,
				'updated_at' => $now,
			)
		);

		$inserted = $wpdb->insert( self::leads_table(), $row );

		if ( false === $inserted ) {
			return new WP_Error( 'cc_lead_insert_failed', __( 'Could not save the lead.', '6ft8-core' ) );
		}

		return (int) $wpdb->insert_id;
	}

	public static function get_lead( int $lead_id ): ?array {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', self::leads_table(), $lead_id ),
			ARRAY_A
		);

		return null === $row ? null : $row;
	}

	public static function update_lead( int $lead_id, array $data ): bool {
		global $wpdb;

		$data['updated_at'] = current_time( 'mysql' );

		$updated = $wpdb->update( self::leads_table(), $data, array( 'id' => $lead_id ) );

		return false !== $updated;
	}

	/**
	 * Builds the WHERE fragments + params shared by list_leads()/count_leads().
	 *
	 * @param array $args Optional keys: status, lead_type, assigned_to, search.
	 * @return array{0: array<string>, 1: array<mixed>}
	 */
	private static function build_lead_filters( array $args ): array {
		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['status'] ) ) {
			$where[]  = 'status = %s';
			$params[] = $args['status'];
		}

		if ( ! empty( $args['lead_type'] ) ) {
			$where[]  = 'lead_type = %s';
			$params[] = $args['lead_type'];
		}

		if ( ! empty( $args['assigned_to'] ) ) {
			$where[]  = 'assigned_to = %d';
			$params[] = (int) $args['assigned_to'];
		}

		if ( ! empty( $args['search'] ) ) {
			global $wpdb;
			$like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where[]  = '(full_name LIKE %s OR email LIKE %s OR phone LIKE %s OR message LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		return array( $where, $params );
	}

	/**
	 * Lists leads with optional filtering, sorting and pagination.
	 *
	 * @param array $args Optional keys: status, lead_type, assigned_to, search,
	 *                     orderby (created_at|status|priority), order (ASC|DESC),
	 *                     per_page, paged.
	 */
	public static function list_leads( array $args = array() ): array {
		global $wpdb;

		list( $where, $params ) = self::build_lead_filters( $args );

		$orderby_column = in_array( $args['orderby'] ?? '', array( 'created_at', 'status', 'priority' ), true ) ? $args['orderby'] : 'created_at';
		$order          = 'ASC' === strtoupper( $args['order'] ?? '' ) ? 'ASC' : 'DESC';

		$per_page = isset( $args['per_page'] ) ? max( 1, (int) $args['per_page'] ) : 20;
		$paged    = isset( $args['paged'] ) ? max( 1, (int) $args['paged'] ) : 1;
		$offset   = ( $paged - 1 ) * $per_page;

		// $where/$orderby_column/$order are never user input directly — see
		// build_lead_filters() and the in_array()/strtoupper() checks above —
		// so the only dynamic values reaching prepare() are %i/%s/%d params.
		$sql = 'SELECT * FROM %i WHERE ' . implode( ' AND ', $where )
			. " ORDER BY {$orderby_column} {$order} LIMIT %d OFFSET %d";

		array_unshift( $params, self::leads_table() );
		$params[] = $per_page;
		$params[] = $offset;

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- see comment above; $sql has no concatenated user input.
		return $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A );
	}

	/**
	 * Counts leads matching the same filters as list_leads(), for pagination.
	 *
	 * @param array $args Optional keys: status, lead_type, assigned_to, search.
	 */
	public static function count_leads( array $args = array() ): int {
		global $wpdb;

		list( $where, $params ) = self::build_lead_filters( $args );

		$sql = 'SELECT COUNT(*) FROM %i WHERE ' . implode( ' AND ', $where );
		array_unshift( $params, self::leads_table() );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- see list_leads() above; $where has no concatenated user input.
		return (int) $wpdb->get_var( $wpdb->prepare( $sql, $params ) );
	}

	/**
	 * Counts leads created within the last $seconds, optionally scoped to one
	 * assignee — used by the dashboard widget's "new this week" figure.
	 */
	public static function count_created_since( int $seconds, ?int $assigned_to = null ): int {
		global $wpdb;

		// current_time( 'timestamp' ), not time(): created_at is stored via
		// current_time( 'mysql' ) (site-local time), so the cutoff must be
		// computed the same way or this never matches — see list_leads().
		$since = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - $seconds ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- intentional, not a disguised time().

		if ( $assigned_to ) {
			return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE created_at >= %s AND assigned_to = %d', self::leads_table(), $since, $assigned_to ) );
		}

		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE created_at >= %s', self::leads_table(), $since ) );
	}

	public static function insert_note( int $lead_id, int $user_id, string $note ): int|WP_Error {
		global $wpdb;

		$inserted = $wpdb->insert(
			self::notes_table(),
			array(
				'lead_id'    => $lead_id,
				'user_id'    => $user_id,
				'note'       => $note,
				'created_at' => current_time( 'mysql' ),
			)
		);

		if ( false === $inserted ) {
			return new WP_Error( 'cc_note_insert_failed', __( 'Could not save the note.', '6ft8-core' ) );
		}

		return (int) $wpdb->insert_id;
	}

	public static function get_notes_for_lead( int $lead_id ): array {
		global $wpdb;

		return $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM %i WHERE lead_id = %d ORDER BY created_at ASC', self::notes_table(), $lead_id ),
			ARRAY_A
		);
	}

	public static function insert_attachment( int $lead_id, string $original_name, string $stored_path, string $mime_type, int $size_bytes ): int|WP_Error {
		global $wpdb;

		$inserted = $wpdb->insert(
			self::attachments_table(),
			array(
				'lead_id'       => $lead_id,
				'original_name' => $original_name,
				'stored_path'   => $stored_path,
				'mime_type'     => $mime_type,
				'size_bytes'    => $size_bytes,
				'created_at'    => current_time( 'mysql' ),
			)
		);

		if ( false === $inserted ) {
			return new WP_Error( 'cc_attachment_insert_failed', __( 'Could not save the attachment.', '6ft8-core' ) );
		}

		return (int) $wpdb->insert_id;
	}

	public static function get_attachments_for_lead( int $lead_id ): array {
		global $wpdb;

		return $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM %i WHERE lead_id = %d ORDER BY created_at ASC', self::attachments_table(), $lead_id ),
			ARRAY_A
		);
	}

	public static function get_attachment( int $attachment_id ): ?array {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', self::attachments_table(), $attachment_id ),
			ARRAY_A
		);

		return null === $row ? null : $row;
	}

	/**
	 * Counts leads from the same hashed IP within the given lookback window,
	 * for rate limiting (§11.4).
	 */
	public static function count_recent_leads_by_ip( string $ip_hash, int $minutes ): int {
		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE ip_hash = %s AND created_at >= %s',
				self::leads_table(),
				$ip_hash,
				// current_time( 'timestamp' ), not time(): created_at is stored
				// via current_time( 'mysql' ) (site-local time), so the cutoff
				// must be computed in the same local time or this never matches.
				gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - ( $minutes * MINUTE_IN_SECONDS ) ) // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- intentional: current_time() is the correct call here, not a disguised time().
			)
		);
	}

	/**
	 * Finds a duplicate submission: same email + same message within the
	 * lookback window (§11.4 — 10 minutes).
	 */
	public static function find_duplicate_lead( string $email, string $message, int $minutes ): ?array {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE email = %s AND message = %s AND created_at >= %s ORDER BY created_at DESC LIMIT 1',
				self::leads_table(),
				$email,
				$message,
				// current_time( 'timestamp' ), not time(): created_at is stored
				// via current_time( 'mysql' ) (site-local time), so the cutoff
				// must be computed in the same local time or this never matches.
				gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - ( $minutes * MINUTE_IN_SECONDS ) ) // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- intentional: current_time() is the correct call here, not a disguised time().
			),
			ARRAY_A
		);

		return null === $row ? null : $row;
	}

	public static function insert_email_log( ?int $lead_id, string $recipient, string $template, string $status ): int|WP_Error {
		global $wpdb;

		$inserted = $wpdb->insert(
			self::email_log_table(),
			array(
				'lead_id'    => $lead_id,
				'recipient'  => $recipient,
				'template'   => $template,
				'status'     => $status,
				'sent_at'    => 'sent' === $status ? current_time( 'mysql' ) : null,
				'created_at' => current_time( 'mysql' ),
			)
		);

		if ( false === $inserted ) {
			return new WP_Error( 'cc_email_log_insert_failed', __( 'Could not record the email log entry.', '6ft8-core' ) );
		}

		return (int) $wpdb->insert_id;
	}

	public static function update_email_log_status( int $email_log_id, string $status, ?string $error_message = null ): bool {
		global $wpdb;

		$updated = $wpdb->update(
			self::email_log_table(),
			array(
				'status'        => $status,
				'error_message' => $error_message,
				'sent_at'       => 'sent' === $status ? current_time( 'mysql' ) : null,
			),
			array( 'id' => $email_log_id )
		);

		return false !== $updated;
	}

	public static function get_failed_emails( int $limit = 20 ): array {
		global $wpdb;

		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM %i WHERE status = 'failed' ORDER BY created_at ASC LIMIT %d", self::email_log_table(), $limit ),
			ARRAY_A
		);
	}
}
