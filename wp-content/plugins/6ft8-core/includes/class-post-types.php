<?php
/**
 * Registers the custom post types from §14.1 of the spec.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CC_Post_Types {

	private static ?CC_Post_Types $instance = null;

	public static function instance(): CC_Post_Types {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'init', array( __CLASS__, 'register_all' ) );
	}

	public static function register_all(): void {
		self::register_service();
		self::register_project();
		self::register_testimonial();
		self::register_team_member();
		self::register_job_posting();
	}

	private static function register_service(): void {
		register_post_type(
			'service',
			array(
				'labels'       => self::labels( __( 'Service', '6ft8-core' ), __( 'Services', '6ft8-core' ) ),
				'public'       => true,
				'has_archive'  => true,
				'rewrite'      => array( 'slug' => 'services' ),
				'menu_icon'    => 'dashicons-hammer',
				'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes' ),
				'show_in_rest' => true,
			)
		);
	}

	private static function register_project(): void {
		register_post_type(
			'project',
			array(
				'labels'       => self::labels( __( 'Project', '6ft8-core' ), __( 'Projects', '6ft8-core' ) ),
				'public'       => true,
				'has_archive'  => true,
				'rewrite'      => array( 'slug' => 'projects' ),
				'menu_icon'    => 'dashicons-admin-multisite',
				'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
				'show_in_rest' => true,
			)
		);
	}

	private static function register_testimonial(): void {
		register_post_type(
			'testimonial',
			array(
				'labels'             => self::labels( __( 'Testimonial', '6ft8-core' ), __( 'Testimonials', '6ft8-core' ) ),
				'public'             => true,
				'publicly_queryable' => false, // no single page by default (§14.1)
				'has_archive'        => false,
				'rewrite'            => false,
				'menu_icon'          => 'dashicons-format-quote',
				'supports'           => array( 'title', 'thumbnail' ),
				'show_in_rest'       => true,
			)
		);
	}

	private static function register_team_member(): void {
		register_post_type(
			'team_member',
			array(
				'labels'             => self::labels( __( 'Team Member', '6ft8-core' ), __( 'Team', '6ft8-core' ) ),
				'public'             => true,
				'publicly_queryable' => false, // no single page by default (§14.1)
				'has_archive'        => false,
				'rewrite'            => false,
				'menu_icon'          => 'dashicons-groups',
				'supports'           => array( 'title', 'thumbnail' ),
				'show_in_rest'       => true,
			)
		);
	}

	private static function register_job_posting(): void {
		register_post_type(
			'job_posting',
			array(
				'labels'       => self::labels( __( 'Job Posting', '6ft8-core' ), __( 'Job Postings', '6ft8-core' ) ),
				'public'       => true,
				'has_archive'  => true,
				'rewrite'      => array( 'slug' => 'careers' ),
				'menu_icon'    => 'dashicons-businessperson',
				'supports'     => array( 'title', 'editor' ),
				'show_in_rest' => true,
			)
		);
	}

	private static function labels( string $singular, string $plural ): array {
		return array(
			'name'          => $plural,
			'singular_name' => $singular,
			/* translators: %s: singular label */
			'add_new_item'  => sprintf( __( 'Add New %s', '6ft8-core' ), $singular ),
			/* translators: %s: singular label */
			'edit_item'     => sprintf( __( 'Edit %s', '6ft8-core' ), $singular ),
			/* translators: %s: plural label */
			'all_items'     => sprintf( __( 'All %s', '6ft8-core' ), $plural ),
			/* translators: %s: plural label */
			'search_items'  => sprintf( __( 'Search %s', '6ft8-core' ), $plural ),
			/* translators: %s: lowercase plural label */
			'not_found'     => sprintf( __( 'No %s found.', '6ft8-core' ), strtolower( $plural ) ),
		);
	}
}
