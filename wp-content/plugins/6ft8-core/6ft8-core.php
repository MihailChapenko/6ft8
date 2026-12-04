<?php
/**
 * Plugin Name: 6ft8 Core
 * Plugin URI: https://[domain]
 * Description: Custom post types, taxonomies and lead-capture tooling for the 6ft8 Construction website. See construction_website_spec.md for the full spec.
 * Version: 0.1.0
 * Requires PHP: 8.2
 * Requires at least: 6.4
 * Author: 6ft8 Construction
 * Text Domain: 6ft8-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CC_CORE_VERSION', '0.1.0' );
define( 'CC_CORE_DB_VERSION', '1.0.0' );
define( 'CC_CORE_PATH', plugin_dir_path( __FILE__ ) );
define( 'CC_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once CC_CORE_PATH . 'includes/class-post-types.php';
require_once CC_CORE_PATH . 'includes/class-taxonomies.php';
require_once CC_CORE_PATH . 'includes/class-custom-fields.php';
require_once CC_CORE_PATH . 'includes/class-leads-db.php';
require_once CC_CORE_PATH . 'includes/class-activity-log.php';
require_once CC_CORE_PATH . 'includes/class-uploads.php';
require_once CC_CORE_PATH . 'includes/class-lead-handler.php';
require_once CC_CORE_PATH . 'includes/class-leads-list-table.php';
require_once CC_CORE_PATH . 'includes/class-lead-admin.php';
require_once CC_CORE_PATH . 'includes/class-notifications.php';
require_once CC_CORE_PATH . 'includes/class-rest-api.php';
require_once CC_CORE_PATH . 'includes/class-scheduler.php';
require_once CC_CORE_PATH . 'includes/class-settings.php';
require_once CC_CORE_PATH . 'includes/class-seo-schema.php';
require_once CC_CORE_PATH . 'includes/class-security.php';
require_once CC_CORE_PATH . 'includes/class-google-reviews.php';

final class CC_Core_Plugin {

	private static ?CC_Core_Plugin $instance = null;

	public static function instance(): CC_Core_Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		CC_Post_Types::instance();
		CC_Taxonomies::instance();
		CC_Custom_Fields::instance();
		CC_Lead_Handler::instance();
		CC_Lead_Admin::instance();
		CC_Notifications::instance();
		CC_REST_API::instance();
		CC_Scheduler::instance();
		CC_Settings::instance();
		CC_SEO_Schema::instance();
		CC_Security::instance();
	}

	/**
	 * Runs once on plugin activation: registers CPTs/taxonomies so their rewrite
	 * rules exist before the flush below, creates the custom tables, adds the
	 * Sales role and the edit_cc_leads capability (§13.5), and schedules the
	 * recurring background tasks (§18).
	 */
	public static function activate(): void {
		CC_Post_Types::register_all();
		CC_Taxonomies::register_all();
		CC_Leads_DB::create_tables();
		self::create_roles_and_capabilities();
		CC_Scheduler::schedule_events();
		flush_rewrite_rules();
	}

	/**
	 * Unschedules background tasks and flushes rewrite rules. Roles, capabilities
	 * and all stored data are left in place — see uninstall.php for the (opt-in,
	 * non-destructive-by-default) uninstall behavior.
	 */
	public static function deactivate(): void {
		CC_Scheduler::unschedule_events();
		flush_rewrite_rules();
	}

	private static function create_roles_and_capabilities(): void {
		add_role(
			'cc_sales',
			__( 'Sales', '6ft8-core' ),
			array(
				'read'          => true,
				'edit_cc_leads' => true,
			)
		);

		foreach ( array( 'administrator', 'editor' ) as $role_name ) {
			$role = get_role( $role_name );
			if ( $role && ! $role->has_cap( 'edit_cc_leads' ) ) {
				$role->add_cap( 'edit_cc_leads' );
			}
		}
	}
}

register_activation_hook( __FILE__, array( 'CC_Core_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'CC_Core_Plugin', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'CC_Core_Plugin', 'instance' ) );
