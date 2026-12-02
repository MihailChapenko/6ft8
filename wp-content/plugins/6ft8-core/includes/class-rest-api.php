<?php
/**
 * Registers the cc/v1 REST routes from §16. Routes exist and respond, but most
 * callbacks are stubs in CC_Lead_Handler/CC_Lead_Admin until Phase 3/4.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CC_REST_API {

	private static ?CC_REST_API $instance = null;

	public static function instance(): CC_REST_API {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes(): void {
		$namespace = 'cc/v1';
		$handler   = CC_Lead_Handler::instance();
		$admin     = CC_Lead_Admin::instance();

		// Public endpoints (§16.1).
		register_rest_route(
			$namespace,
			'/leads',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $handler, 'submit_lead' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			$namespace,
			'/applications',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $handler, 'submit_application' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			$namespace,
			'/projects',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'list_projects' ),
				'permission_callback' => '__return_true',
			)
		);

		// Authenticated admin endpoints (§16.2) — all require edit_cc_leads;
		// Sales-role row scoping to assigned_to is enforced inside each callback.
		register_rest_route(
			$namespace,
			'/admin/leads',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $admin, 'get_leads' ),
				'permission_callback' => array( $admin, 'check_permission' ),
			)
		);

		register_rest_route(
			$namespace,
			'/admin/leads/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $admin, 'get_lead' ),
					'permission_callback' => array( $admin, 'check_permission' ),
				),
				array(
					'methods'             => 'PATCH',
					'callback'            => array( $admin, 'update_lead' ),
					'permission_callback' => array( $admin, 'check_permission' ),
				),
			)
		);

		register_rest_route(
			$namespace,
			'/admin/leads/(?P<id>\d+)/notes',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $admin, 'add_note' ),
				'permission_callback' => array( $admin, 'check_permission' ),
			)
		);

		register_rest_route(
			$namespace,
			'/admin/leads/(?P<id>\d+)/resend-email',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $admin, 'resend_email' ),
				'permission_callback' => array( $admin, 'check_permission' ),
			)
		);

		register_rest_route(
			$namespace,
			'/admin/leads/export',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $admin, 'export_leads' ),
				'permission_callback' => array( $admin, 'check_permission' ),
			)
		);

		register_rest_route(
			$namespace,
			'/admin/attachments/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $admin, 'get_attachment' ),
				'permission_callback' => array( $admin, 'check_permission' ),
			)
		);
	}

	/** TODO (Phase 2): filterable project query per §16.1 (service, type, city, year, page). */
	public function list_projects( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		return new WP_Error( 'cc_not_implemented', __( 'Not implemented yet.', '6ft8-core' ), array( 'status' => 501 ) );
	}
}
