<?php
/**
 * Staff notification / client confirmation emails (§10.1 step 8-9, §12).
 *
 * Dispatch is synchronous on submit (see the §18.3 note on why these two
 * hooks do not ride the 5-minute cron); CC_Lead_Handler fires
 * `do_action( 'cc_send_staff_notification', $lead_id )` and
 * `do_action( 'cc_send_client_confirmation', $lead_id )` once a lead is saved.
 * Failed sends are logged via CC_Leads_DB::insert_email_log() and retried by
 * the `cc_retry_failed_emails` scheduled task.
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

	public function send_staff_notification( int $lead_id ): void {
		$lead = CC_Leads_DB::get_lead( $lead_id );

		if ( ! $lead ) {
			return;
		}

		if ( 'job_application' === $lead['lead_type'] ) {
			$this->send_staff_application_notification( $lead, $lead_id );
			return;
		}

		$recipient = $this->determine_recipient( $lead['lead_type'], $lead['project_type'] ?? '' );
		$service   = $lead['service_id'] ? get_the_title( (int) $lead['service_id'] ) : '';

		$vars = array(
			'name'             => $lead['full_name'],
			'phone'            => $lead['phone'],
			'email'            => $lead['email'],
			'service'          => $service ? $service : __( 'Not specified', '6ft8-core' ),
			'location'         => $lead['location'] ? $lead['location'] : __( 'Not specified', '6ft8-core' ),
			'budget'           => $this->format_choice( $lead['budget_range'] ?? '' ),
			'timeframe'        => $this->format_choice( $lead['start_timeframe'] ?? '' ),
			'source'           => $lead['referral_source'] ? $lead['referral_source'] : __( 'Not specified', '6ft8-core' ),
			'description'      => $lead['message'],
			'attachment_count' => count( CC_Leads_DB::get_attachments_for_lead( $lead_id ) ),
			'admin_lead_url'   => admin_url( 'admin.php?page=cc-leads&lead_id=' . $lead_id ),
		);

		if ( 'quote' === $lead['lead_type'] ) {
			$project_type_label = $this->format_choice( $lead['project_type'] ?? '' );
			$project_type_label = $project_type_label ? $project_type_label : __( 'residential', '6ft8-core' );
			$location           = $lead['location'] ? $lead['location'] : '';

			/* translators: 1: residential or commercial, 2: visitor's name, 3: city */
			$subject = sprintf( __( 'New %1$s quote request - %2$s (%3$s)', '6ft8-core' ), $project_type_label, $lead['full_name'], $location );
		} else {
			/* translators: %s: visitor's name */
			$subject = sprintf( __( 'New contact message - %s', '6ft8-core' ), $lead['full_name'] );
		}

		$body = $this->render_template( 'staff-new-lead', $vars );

		$this->send( $lead_id, $recipient, 'staff-new-lead', $subject, $body );
	}

	public function send_client_confirmation( int $lead_id ): void {
		$lead = CC_Leads_DB::get_lead( $lead_id );

		if ( ! $lead ) {
			return;
		}

		if ( 'job_application' === $lead['lead_type'] ) {
			$this->send_application_confirmation( $lead, $lead_id );
			return;
		}

		$service   = $lead['service_id'] ? get_the_title( (int) $lead['service_id'] ) : __( 'your project', '6ft8-core' );
		$city      = $lead['location'] ? $lead['location'] : __( 'your area', '6ft8-core' );
		$timeframe = $this->format_choice( $lead['start_timeframe'] ?? '' );
		$timeframe = $timeframe ? $timeframe : __( 'To be discussed', '6ft8-core' );

		$company = wp_parse_args(
			get_option( CC_Settings::OPTION_COMPANY, array() ),
			array(
				'phone'   => '[phone]',
				'address' => '[address]',
				'licence' => '[licence-number]',
			)
		);

		$vars = array(
			'name'           => $lead['full_name'],
			'company_name'   => get_bloginfo( 'name' ),
			'service'        => $service,
			'city'           => $city,
			'timeframe'      => $timeframe,
			'phone'          => $company['phone'],
			'licence_number' => $company['licence'],
			'address'        => $company['address'],
			'website'        => home_url( '/' ),
		);

		$subject = sprintf(
			/* translators: %s: company name */
			__( 'We received your request - %s', '6ft8-core' ),
			get_bloginfo( 'name' )
		);

		$body = $this->render_template( 'client-confirmation', $vars );

		$this->send( $lead_id, $lead['email'], 'client-confirmation', $subject, $body );
	}

	/**
	 * Job application variant of send_staff_notification() (§9.8). A
	 * separate method/template rather than reusing staff-new-lead.php — that
	 * template's "Location"/"Budget"/"Timeframe" fields don't apply to an
	 * application and would just render "Not specified" noise.
	 */
	private function send_staff_application_notification( array $lead, int $lead_id ): void {
		$recipient = $this->determine_recipient( 'job_application', '' );
		$position  = $lead['service_id'] ? get_the_title( (int) $lead['service_id'] ) : __( 'General Application (no specific posting)', '6ft8-core' );

		$vars = array(
			'name'             => $lead['full_name'],
			'phone'            => $lead['phone'],
			'email'            => $lead['email'],
			'position'         => $position,
			'message'          => $lead['message'] ? $lead['message'] : __( 'No message provided.', '6ft8-core' ),
			'attachment_count' => count( CC_Leads_DB::get_attachments_for_lead( $lead_id ) ),
			'admin_lead_url'   => admin_url( 'admin.php?page=cc-leads&lead_id=' . $lead_id ),
		);

		$subject = sprintf(
			/* translators: 1: applicant's name, 2: position title */
			__( 'New job application - %1$s (%2$s)', '6ft8-core' ),
			$lead['full_name'],
			$position
		);

		$body = $this->render_template( 'staff-new-application', $vars );

		$this->send( $lead_id, $recipient, 'staff-new-application', $subject, $body );
	}

	/** Job application variant of send_client_confirmation() (§9.8). */
	private function send_application_confirmation( array $lead, int $lead_id ): void {
		$position = $lead['service_id'] ? get_the_title( (int) $lead['service_id'] ) : __( 'the position you applied for', '6ft8-core' );

		$company = wp_parse_args(
			get_option( CC_Settings::OPTION_COMPANY, array() ),
			array( 'phone' => '[phone]' )
		);

		$vars = array(
			'name'         => $lead['full_name'],
			'company_name' => get_bloginfo( 'name' ),
			'position'     => $position,
			'phone'        => $company['phone'],
			'website'      => home_url( '/' ),
		);

		$subject = sprintf(
			/* translators: %s: company name */
			__( 'We received your application - %s', '6ft8-core' ),
			get_bloginfo( 'name' )
		);

		$body = $this->render_template( 'client-application-confirmation', $vars );

		$this->send( $lead_id, $lead['email'], 'client-application-confirmation', $subject, $body );
	}

	/** Re-attempts every row in wp_cc_email_log with status = 'failed' (§18.2 cc_retry_failed_emails). */
	public function retry_failed_emails(): void {
		foreach ( CC_Leads_DB::get_failed_emails( 20 ) as $log_row ) {
			if ( ! $log_row['lead_id'] ) {
				continue;
			}

			if ( in_array( $log_row['template'], array( 'staff-new-lead', 'staff-new-application' ), true ) ) {
				$this->send_staff_notification( (int) $log_row['lead_id'] );
			} elseif ( in_array( $log_row['template'], array( 'client-confirmation', 'client-application-confirmation' ), true ) ) {
				$this->send_client_confirmation( (int) $log_row['lead_id'] );
			}
		}
	}

	private function send( int $lead_id, string $recipient, string $template, string $subject, string $body ): void {
		$sent = wp_mail( $recipient, $subject, $body );

		CC_Leads_DB::insert_email_log( $lead_id, $recipient, $template, $sent ? 'sent' : 'failed' );
	}

	private function render_template( string $template, array $vars ): string {
		$file = CC_CORE_PATH . "templates/emails/{$template}.php";

		if ( ! file_exists( $file ) ) {
			return '';
		}

		extract( $vars, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- template variables are a fixed, known set documented in each template file's docblock, not arbitrary user input.

		ob_start();
		include $file;
		return (string) ob_get_clean();
	}

	/**
	 * Lead routing (§11.1). Defaults to the site admin email for every
	 * recipient until a real routing table is configured via the
	 * `cc_core_routing_table` option (Phase 4 settings page writes to the
	 * same option key — see CC_Settings::OPTION_ROUTING).
	 */
	private function determine_recipient( string $lead_type, string $project_type ): string {
		$routing = get_option( CC_Settings::OPTION_ROUTING, array() );
		$admin   = get_bloginfo( 'admin_email' );

		$key = 'quote' === $lead_type
			? ( 'commercial' === $project_type ? 'commercial' : 'residential' )
			: $lead_type;

		$recipient = $routing[ $key ] ?? '';

		return is_email( $recipient ) ? $recipient : $admin;
	}

	private function format_choice( string $value ): string {
		return $value ? ucwords( str_replace( '_', ' ', $value ) ) : '';
	}
}
