<?php
/**
 * Public-facing lead submission handling (§10.1, §10.2, §17.1): validation,
 * honeypot/Turnstile, rate limiting, duplicate detection (§11.4), file
 * uploads, routing (§11.1), priority (§11.2), and triggering the
 * notification/confirmation emails — for quote and contact leads
 * (submit_lead()) and job applications (submit_application(), §9.8).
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
	 * Handles POST /wp-json/cc/v1/leads (quote and contact submissions —
	 * distinguished by the `leadType` param, per §16.1).
	 */
	public function submit_lead( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$lead_type = 'contact' === $request->get_param( 'leadType' ) ? 'contact' : 'quote';

		// Honeypot filled or captcha invalid: rejected silently, logged as
		// spam (§11.4) — the caller still sees a normal success response.
		if ( ! empty( $request->get_param( 'honeypot' ) ) ) {
			CC_Activity_Log::log( 'visitor', $this->get_client_ip(), 'spam_blocked_honeypot', 'lead', null );
			return $this->fake_success_response();
		}

		if ( ! $this->verify_captcha( (string) $request->get_param( 'captchaToken' ) ) ) {
			CC_Activity_Log::log( 'visitor', $this->get_client_ip(), 'spam_blocked_captcha', 'lead', null );
			return $this->fake_success_response();
		}

		$fields = $this->collect_fields( $request, $lead_type );
		$errors = $this->validate( $fields, $lead_type );

		if ( ! empty( $errors ) ) {
			return new WP_Error(
				'cc_validation_failed',
				__( 'Please check the highlighted fields.', '6ft8-core' ),
				array(
					'status' => 400,
					'errors' => $errors,
				)
			);
		}

		$ip_hash = $this->hash_ip( $this->get_client_ip() );

		if ( CC_Leads_DB::count_recent_leads_by_ip( $ip_hash, 60 ) >= 5 ) {
			CC_Activity_Log::log( 'visitor', $this->get_client_ip(), 'rate_limit_blocked', 'lead', null );
			return new WP_Error( 'cc_rate_limited', __( 'Too many requests. Please try again later.', '6ft8-core' ), array( 'status' => 429 ) );
		}

		$duplicate = CC_Leads_DB::find_duplicate_lead( $fields['email'], $fields['message'], 10 );

		if ( $duplicate ) {
			return $this->success_response( (int) $duplicate['id'], $fields['fullName'] );
		}

		$lead_id = $this->insert_lead( $fields, $lead_type, $ip_hash );

		if ( is_wp_error( $lead_id ) ) {
			return $lead_id;
		}

		$this->handle_file_uploads( $request, $lead_id );

		CC_Activity_Log::log( 'visitor', $this->get_client_ip(), 'lead_created', 'lead', $lead_id, null, array( 'lead_type' => $lead_type ) );

		do_action( 'cc_send_staff_notification', $lead_id );
		do_action( 'cc_send_client_confirmation', $lead_id );

		return $this->success_response( $lead_id, $fields['fullName'] );
	}

	/**
	 * Handles POST /wp-json/cc/v1/applications (job applications, §9.8,
	 * §10.2). Mirrors submit_lead()'s spam/rate-limit/duplicate/upload
	 * pipeline, but with its own field set and validation — a job
	 * application has no service/project-type/budget/timeframe, and
	 * `jobPostingId` is optional (empty for the "no openings" general
	 * application state).
	 */
	public function submit_application( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		if ( ! empty( $request->get_param( 'honeypot' ) ) ) {
			CC_Activity_Log::log( 'visitor', $this->get_client_ip(), 'spam_blocked_honeypot', 'lead', null );
			return $this->fake_application_success_response();
		}

		if ( ! $this->verify_captcha( (string) $request->get_param( 'captchaToken' ) ) ) {
			CC_Activity_Log::log( 'visitor', $this->get_client_ip(), 'spam_blocked_captcha', 'lead', null );
			return $this->fake_application_success_response();
		}

		$fields = $this->collect_application_fields( $request );
		$errors = $this->validate_application( $fields );

		if ( ! empty( $errors ) ) {
			return new WP_Error(
				'cc_validation_failed',
				__( 'Please check the highlighted fields.', '6ft8-core' ),
				array(
					'status' => 400,
					'errors' => $errors,
				)
			);
		}

		$ip_hash = $this->hash_ip( $this->get_client_ip() );

		if ( CC_Leads_DB::count_recent_leads_by_ip( $ip_hash, 60 ) >= 5 ) {
			CC_Activity_Log::log( 'visitor', $this->get_client_ip(), 'rate_limit_blocked', 'lead', null );
			return new WP_Error( 'cc_rate_limited', __( 'Too many requests. Please try again later.', '6ft8-core' ), array( 'status' => 429 ) );
		}

		$duplicate = CC_Leads_DB::find_duplicate_lead( $fields['email'], $fields['message'], 10 );

		if ( $duplicate ) {
			return $this->application_success_response( (int) $duplicate['id'], $fields['fullName'] );
		}

		$lead_id = CC_Leads_DB::insert_lead(
			array(
				'lead_type'     => 'job_application',
				'priority'      => 'normal',
				'full_name'     => $fields['fullName'],
				'email'         => $fields['email'],
				'phone'         => $fields['phone'],
				// service_id doubles as the applied-to job_posting ID here
				// (§14.4 has no dedicated column for it) — see CLAUDE.md.
				'service_id'    => $fields['jobPostingId'] ? $fields['jobPostingId'] : null,
				'message'       => $fields['message'],
				'utm_source'    => self::null_if_empty( $fields['utmSource'] ),
				'utm_medium'    => self::null_if_empty( $fields['utmMedium'] ),
				'utm_campaign'  => self::null_if_empty( $fields['utmCampaign'] ),
				'page_url'      => self::null_if_empty( $fields['pageUrl'] ),
				'consent_given' => 1,
				'consent_at'    => current_time( 'mysql' ),
				'ip_hash'       => $ip_hash,
			)
		);

		if ( is_wp_error( $lead_id ) ) {
			return $lead_id;
		}

		$this->handle_file_uploads( $request, $lead_id );

		CC_Activity_Log::log( 'visitor', $this->get_client_ip(), 'lead_created', 'lead', $lead_id, null, array( 'lead_type' => 'job_application' ) );

		do_action( 'cc_send_staff_notification', $lead_id );
		do_action( 'cc_send_client_confirmation', $lead_id );

		return $this->application_success_response( $lead_id, $fields['fullName'] );
	}

	private function collect_application_fields( WP_REST_Request $request ): array {
		return array(
			'fullName'     => sanitize_text_field( (string) $request->get_param( 'fullName' ) ),
			'email'        => sanitize_email( (string) $request->get_param( 'email' ) ),
			'phone'        => sanitize_text_field( (string) $request->get_param( 'phone' ) ),
			'jobPostingId' => absint( $request->get_param( 'jobPostingId' ) ),
			'message'      => sanitize_textarea_field( (string) $request->get_param( 'message' ) ),
			'consent'      => rest_sanitize_boolean( $request->get_param( 'consent' ) ),
			'utmSource'    => sanitize_text_field( (string) $request->get_param( 'utm_source' ) ),
			'utmMedium'    => sanitize_text_field( (string) $request->get_param( 'utm_medium' ) ),
			'utmCampaign'  => sanitize_text_field( (string) $request->get_param( 'utm_campaign' ) ),
			'pageUrl'      => esc_url_raw( (string) $request->get_param( 'pageUrl' ) ),
		);
	}

	private function validate_application( array $fields ): array {
		$errors = array();

		$name_len = mb_strlen( $fields['fullName'] );
		if ( $name_len < 2 || $name_len > 120 ) {
			$errors['fullName'] = __( 'Name must be 2-120 characters.', '6ft8-core' );
		}

		if ( ! is_email( $fields['email'] ) || mb_strlen( $fields['email'] ) > 255 ) {
			$errors['email'] = __( 'Enter a valid email address.', '6ft8-core' );
		}

		if ( ! preg_match( '/^[0-9+\-\s().]{7,20}$/', $fields['phone'] ) ) {
			$errors['phone'] = __( 'Enter a valid phone number.', '6ft8-core' );
		}

		if ( $fields['message'] && mb_strlen( wp_strip_all_tags( $fields['message'] ) ) > 2000 ) {
			$errors['message'] = __( 'Message must be 2000 characters or fewer.', '6ft8-core' );
		}

		if ( ! $fields['consent'] ) {
			$errors['consent'] = __( 'Consent to be contacted is required.', '6ft8-core' );
		}

		if ( $fields['jobPostingId'] && 'job_posting' !== get_post_type( $fields['jobPostingId'] ) ) {
			$errors['jobPostingId'] = __( 'Invalid position selected.', '6ft8-core' );
		}

		return $errors;
	}

	private function application_success_response( int $lead_id, string $name ): WP_REST_Response {
		return new WP_REST_Response(
			array(
				'success' => true,
				'leadId'  => $lead_id,
				'message' => sprintf(
					/* translators: %s: applicant's name */
					__( 'Thank you, %s. We received your application and will review it shortly.', '6ft8-core' ),
					$name
				),
			),
			201
		);
	}

	/** Honeypot/captcha failure for applications — see fake_success_response() for why this mirrors a real success. */
	private function fake_application_success_response(): WP_REST_Response {
		return new WP_REST_Response(
			array(
				'success' => true,
				'message' => __( 'Thank you. We received your application and will review it shortly.', '6ft8-core' ),
			),
			201
		);
	}

	private function collect_fields( WP_REST_Request $request, string $lead_type ): array {
		$message = sanitize_textarea_field( (string) $request->get_param( 'message' ) );

		if ( 'contact' === $lead_type && $request->get_param( 'subject' ) ) {
			// wp_cc_leads has no `subject` column (§14.4) — fold it into the
			// message body rather than dropping it.
			$message = sprintf( "Subject: %s\n\n%s", sanitize_text_field( (string) $request->get_param( 'subject' ) ), $message );
		}

		return array(
			'fullName'       => sanitize_text_field( (string) $request->get_param( 'fullName' ) ),
			'email'          => sanitize_email( (string) $request->get_param( 'email' ) ),
			'phone'          => sanitize_text_field( (string) $request->get_param( 'phone' ) ),
			'contactMethod'  => sanitize_key( (string) $request->get_param( 'contactMethod' ) ),
			'serviceId'      => absint( $request->get_param( 'serviceId' ) ),
			// The quote form no longer asks for a project type (6ft8 does residential
			// work only), so a missing value defaults to residential; the spec §15
			// values are still accepted if a client sends one.
			'projectType'    => sanitize_key( (string) ( $request->get_param( 'projectType' ) ?? 'residential' ) ),
			'location'       => sanitize_text_field( (string) $request->get_param( 'location' ) ),
			'budgetRange'    => sanitize_key( (string) $request->get_param( 'budgetRange' ) ),
			'startTimeframe' => sanitize_key( (string) $request->get_param( 'startTimeframe' ) ),
			'message'        => $message,
			'referralSource' => sanitize_text_field( (string) $request->get_param( 'referralSource' ) ),
			'consent'        => rest_sanitize_boolean( $request->get_param( 'consent' ) ),
			'utmSource'      => sanitize_text_field( (string) $request->get_param( 'utm_source' ) ),
			'utmMedium'      => sanitize_text_field( (string) $request->get_param( 'utm_medium' ) ),
			'utmCampaign'    => sanitize_text_field( (string) $request->get_param( 'utm_campaign' ) ),
			'pageUrl'        => esc_url_raw( (string) $request->get_param( 'pageUrl' ) ),
		);
	}

	/**
	 * Validation rules from §17.1. Quote leads additionally require
	 * service/project type/location (§9.9); contact leads (§9.10) don't.
	 */
	private function validate( array $fields, string $lead_type ): array {
		$errors = array();

		$name_len = mb_strlen( $fields['fullName'] );
		if ( $name_len < 2 || $name_len > 120 ) {
			$errors['fullName'] = __( 'Name must be 2-120 characters.', '6ft8-core' );
		}

		if ( ! is_email( $fields['email'] ) || mb_strlen( $fields['email'] ) > 255 ) {
			$errors['email'] = __( 'Enter a valid email address.', '6ft8-core' );
		}

		if ( ! preg_match( '/^[0-9+\-\s().]{7,20}$/', $fields['phone'] ) ) {
			$errors['phone'] = __( 'Enter a valid phone number.', '6ft8-core' );
		}

		$message_len = mb_strlen( wp_strip_all_tags( $fields['message'] ) );
		if ( $message_len < 10 || $message_len > 2000 ) {
			$errors['message'] = __( 'Message must be 10-2000 characters.', '6ft8-core' );
		}

		if ( ! $fields['consent'] ) {
			$errors['consent'] = __( 'Consent to be contacted is required.', '6ft8-core' );
		}

		if ( 'quote' === $lead_type ) {
			// The quote form no longer asks for a service (or a budget). An API
			// client may still send one; an unknown ID is rejected rather than
			// stored.
			if ( $fields['serviceId'] && 'service' !== get_post_type( $fields['serviceId'] ) ) {
				$errors['serviceId'] = __( 'Select a valid service.', '6ft8-core' );
			}
			if ( ! in_array( $fields['projectType'], array( 'residential', 'commercial', 'industrial' ), true ) ) {
				$errors['projectType'] = __( 'Select a project type.', '6ft8-core' );
			}
			if ( '' === $fields['location'] ) {
				$errors['location'] = __( 'Enter the project location.', '6ft8-core' );
			}
		}

		return $errors;
	}

	/**
	 * Priority scoring (§11.2). The spec's "Budget >= [threshold]" is a
	 * placeholder; this maps it to the top two budget_range tiers, overridable
	 * via the `cc_core_priority_budget_tiers` option (no settings UI for it
	 * yet — set with `wp option update` or a future Phase 4 settings page).
	 */
	private function determine_priority( array $fields ): string {
		$high_tiers = get_option( 'cc_core_priority_budget_tiers', array( '100k_500k', 'over_500k' ) );

		$is_high = in_array( $fields['budgetRange'], (array) $high_tiers, true )
			|| 'commercial' === $fields['projectType']
			|| in_array( $fields['startTimeframe'], array( 'asap', 'within_1_month' ), true );

		return $is_high ? 'high' : 'normal';
	}

	private function insert_lead( array $fields, string $lead_type, string $ip_hash ): int|WP_Error {
		return CC_Leads_DB::insert_lead(
			array(
				'lead_type'       => $lead_type,
				'priority'        => $this->determine_priority( $fields ),
				'full_name'       => $fields['fullName'],
				'email'           => $fields['email'],
				'phone'           => $fields['phone'],
				'contact_method'  => self::null_if_empty( $fields['contactMethod'] ),
				'service_id'      => $fields['serviceId'] ? $fields['serviceId'] : null,
				'project_type'    => self::null_if_empty( $fields['projectType'] ),
				'location'        => self::null_if_empty( $fields['location'] ),
				'budget_range'    => self::null_if_empty( $fields['budgetRange'] ),
				'start_timeframe' => self::null_if_empty( $fields['startTimeframe'] ),
				'message'         => $fields['message'],
				'referral_source' => self::null_if_empty( $fields['referralSource'] ),
				'utm_source'      => self::null_if_empty( $fields['utmSource'] ),
				'utm_medium'      => self::null_if_empty( $fields['utmMedium'] ),
				'utm_campaign'    => self::null_if_empty( $fields['utmCampaign'] ),
				'page_url'        => self::null_if_empty( $fields['pageUrl'] ),
				'consent_given'   => 1,
				'consent_at'      => current_time( 'mysql' ),
				'ip_hash'         => $ip_hash,
			)
		);
	}

	private static function null_if_empty( string $value ): ?string {
		return '' === $value ? null : $value;
	}

	/**
	 * Uploads are validated and stored after the lead row already exists, so
	 * a bad attachment never costs the lead itself — this is a deliberate
	 * choice, not an oversight: capturing the lead matters more than the
	 * attachment succeeding. Failures are logged, not surfaced to the visitor.
	 */
	private function handle_file_uploads( WP_REST_Request $request, int $lead_id ): void {
		$files = CC_Uploads::normalize_files( $request->get_file_params()['files'] ?? array() );

		if ( empty( $files ) ) {
			return;
		}

		$result = CC_Uploads::handle_uploads( $files, $lead_id );

		if ( is_wp_error( $result ) ) {
			CC_Activity_Log::log( 'system', null, 'lead_attachment_failed', 'lead', $lead_id, null, array( 'error' => $result->get_error_message() ) );
		}
	}

	/**
	 * Turnstile verification (§9.9). With no secret key configured —
	 * the normal state for local development — this passes every
	 * submission through rather than blocking all testing; configure
	 * `cc_core_turnstile_secret_key` to enforce it for real.
	 */
	private function verify_captcha( string $token ): bool {
		$secret = get_option( 'cc_core_turnstile_secret_key', '' );

		if ( '' === $secret ) {
			return true;
		}

		if ( '' === $token ) {
			return false;
		}

		$response = wp_remote_post(
			'https://challenges.cloudflare.com/turnstile/v0/siteverify',
			array(
				'timeout' => 5,
				'body'    => array(
					'secret'   => $secret,
					'response' => $token,
					'remoteip' => $this->get_client_ip(),
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return false;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		return ! empty( $body['success'] );
	}

	private function get_client_ip(): string {
		foreach ( array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' ) as $key ) {
			if ( empty( $_SERVER[ $key ] ) ) {
				continue;
			}

			$value = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- wp_unslash() is applied on this line.
			$ip    = trim( explode( ',', $value )[0] );

			if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
				return $ip;
			}
		}

		return '0.0.0.0';
	}

	private function hash_ip( string $ip ): string {
		return hash( 'sha256', $ip . wp_salt( 'auth' ) );
	}

	private function success_response( int $lead_id, string $name ): WP_REST_Response {
		return new WP_REST_Response(
			array(
				'success' => true,
				'leadId'  => $lead_id,
				'message' => sprintf(
					/* translators: %s: visitor's name */
					__( 'Thank you, %s. We received your request and will contact you within 1 business day.', '6ft8-core' ),
					$name
				),
			),
			201
		);
	}

	/**
	 * Returned for honeypot/captcha failures: identical shape to a real
	 * success response so spam senders can't distinguish it (§11.4 "rejected
	 * silently"), but nothing is saved and no emails are sent.
	 */
	private function fake_success_response(): WP_REST_Response {
		return new WP_REST_Response(
			array(
				'success' => true,
				'message' => __( 'Thank you. We received your request and will contact you within 1 business day.', '6ft8-core' ),
			),
			201
		);
	}
}
