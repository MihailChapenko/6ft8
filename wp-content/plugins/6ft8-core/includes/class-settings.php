<?php
/**
 * Company settings and lead routing configuration (§13.4, §11.1).
 *
 * Registers the options and a bare settings page now so other classes have
 * something to read via get_option(); the actual settings form fields are
 * Phase 4 work.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CC_Settings {

	public const OPTION_COMPANY   = 'cc_core_company_info';
	public const OPTION_ROUTING   = 'cc_core_routing_table';
	public const OPTION_RETENTION = 'cc_core_retention_policy';

	private static ?CC_Settings $instance = null;

	public static function instance(): CC_Settings {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
	}

	public function register_settings(): void {
		register_setting(
			'cc_core',
			self::OPTION_COMPANY,
			array(
				'type'    => 'object',
				'default' => array(),
			)
		);
		register_setting(
			'cc_core',
			self::OPTION_ROUTING,
			array(
				'type'    => 'object',
				'default' => array(),
			)
		);
		register_setting(
			'cc_core',
			self::OPTION_RETENTION,
			array(
				'type'    => 'object',
				'default' => array(),
			)
		);
	}

	public function register_menu(): void {
		add_submenu_page(
			'cc-leads',
			__( 'Settings', '6ft8-core' ),
			__( 'Settings', '6ft8-core' ),
			'manage_options',
			'cc-core-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/** TODO (Phase 4): company info, routing table, retention periods per §13.4. */
	public function render_settings_page(): void {
		echo '<div class="wrap"><h1>' . esc_html__( '6ft8 Core Settings', '6ft8-core' ) . '</h1>';
		echo '<p>' . esc_html__( 'Settings UI is not implemented yet (Phase 4).', '6ft8-core' ) . '</p></div>';
	}
}
