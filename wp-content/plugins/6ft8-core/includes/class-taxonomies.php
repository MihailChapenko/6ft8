<?php
/**
 * Registers the taxonomies from §14.2 of the spec.
 *
 * The spec only explicitly marks service_type as hierarchical and project_city
 * as non-hierarchical. project_type and job_type are small, fixed vocabularies
 * (residential/commercial/industrial, full-time/part-time/contract) so they are
 * registered hierarchical (category-style checkbox UI) to discourage editors
 * from inventing new terms — revisit if that reads wrong once content is entered.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CC_Taxonomies {

	private static ?CC_Taxonomies $instance = null;

	public static function instance(): CC_Taxonomies {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'init', array( __CLASS__, 'register_all' ) );
	}

	public static function register_all(): void {
		self::register_service_type();
		self::register_project_type();
		self::register_project_city();
		self::register_job_type();
	}

	private static function register_service_type(): void {
		register_taxonomy(
			'service_type',
			array( 'project', 'testimonial' ),
			array(
				'labels'       => self::labels( __( 'Service Type', '6ft8-core' ), __( 'Service Types', '6ft8-core' ) ),
				'hierarchical' => true,
				'public'       => true,
				'show_in_rest' => true,
				'rewrite'      => array( 'slug' => 'service-type' ),
			)
		);
	}

	private static function register_project_type(): void {
		register_taxonomy(
			'project_type',
			array( 'project' ),
			array(
				'labels'       => self::labels( __( 'Project Type', '6ft8-core' ), __( 'Project Types', '6ft8-core' ) ),
				'hierarchical' => true,
				'public'       => true,
				'show_in_rest' => true,
				'rewrite'      => array( 'slug' => 'project-type' ),
			)
		);
	}

	private static function register_project_city(): void {
		register_taxonomy(
			'project_city',
			array( 'project' ),
			array(
				'labels'       => self::labels( __( 'City', '6ft8-core' ), __( 'Cities', '6ft8-core' ) ),
				'hierarchical' => false,
				'public'       => true,
				'show_in_rest' => true,
				'rewrite'      => array( 'slug' => 'project-city' ),
			)
		);
	}

	private static function register_job_type(): void {
		register_taxonomy(
			'job_type',
			array( 'job_posting' ),
			array(
				'labels'       => self::labels( __( 'Job Type', '6ft8-core' ), __( 'Job Types', '6ft8-core' ) ),
				'hierarchical' => true,
				'public'       => true,
				'show_in_rest' => true,
				'rewrite'      => array( 'slug' => 'job-type' ),
			)
		);
	}

	private static function labels( string $singular, string $plural ): array {
		return array(
			'name'          => $plural,
			'singular_name' => $singular,
			/* translators: %s: plural label */
			'search_items'  => sprintf( __( 'Search %s', '6ft8-core' ), $plural ),
			/* translators: %s: plural label */
			'all_items'     => sprintf( __( 'All %s', '6ft8-core' ), $plural ),
			/* translators: %s: singular label */
			'edit_item'     => sprintf( __( 'Edit %s', '6ft8-core' ), $singular ),
			/* translators: %s: singular label */
			'add_new_item'  => sprintf( __( 'Add New %s', '6ft8-core' ), $singular ),
		);
	}
}
