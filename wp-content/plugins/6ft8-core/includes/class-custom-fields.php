<?php
/**
 * Custom fields for the service, project, testimonial, team_member and
 * job_posting CPTs (§14.3). Not in the original §8 file list, but §23.5
 * ("Register custom fields") needs a home and the ACF/Meta Box plugin
 * choice (§6.3) hasn't been made yet, so this registers plain post meta
 * plus a minimal classic meta box — functional, not the polished repeater
 * UI ACF would give; swap out once that plugin decision is made.
 *
 * Gallery and before_after_pairs (§14.3) are implemented via a small
 * wp.media()-based picker — see assets/admin/project-media.js. The service
 * "icon" field is still skipped (lower priority, same picker pattern would
 * apply if needed later). testimonial/team_member "photo" uses the
 * featured image (both CPTs already `support('thumbnail')`) rather than a
 * separate meta field — §14.3 lists "photo (image)" for both, which the
 * featured image satisfies without a redundant field.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CC_Custom_Fields {

	private static ?CC_Custom_Fields $instance = null;

	public static function instance(): CC_Custom_Fields {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'init', array( __CLASS__, 'register_meta' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post_service', array( $this, 'save_service_meta' ) );
		add_action( 'save_post_project', array( $this, 'save_project_meta' ) );
		add_action( 'save_post_job_posting', array( $this, 'save_job_posting_meta' ) );
		add_action( 'save_post_testimonial', array( $this, 'save_testimonial_meta' ) );
		add_action( 'save_post_team_member', array( $this, 'save_team_member_meta' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_media_picker' ) );
	}

	/**
	 * Only loads wp.media() + our picker JS on the project edit screen —
	 * no need to pull the whole media library UI into every admin page.
	 */
	public function enqueue_media_picker( string $hook ): void {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || 'project' !== get_post_type() ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_script( 'cc-project-media', CC_CORE_URL . 'assets/admin/project-media.js', array(), CC_CORE_VERSION, true );
		wp_enqueue_style( 'cc-project-media', CC_CORE_URL . 'assets/admin/project-media.css', array(), CC_CORE_VERSION );
	}

	public static function register_meta(): void {
		register_post_meta(
			'service',
			'cc_short_description',
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_textarea_field',
				'auth_callback'     => array( __CLASS__, 'can_edit' ),
			)
		);

		register_post_meta(
			'service',
			'cc_included_items',
			array(
				'type'          => 'array',
				'single'        => true,
				'show_in_rest'  => array(
					'schema' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'string' ),
					),
				),
				'auth_callback' => array( __CLASS__, 'can_edit' ),
			)
		);

		register_post_meta(
			'service',
			'cc_faq',
			array(
				'type'          => 'array',
				'single'        => true,
				'show_in_rest'  => array(
					'schema' => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'question' => array( 'type' => 'string' ),
								'answer'   => array( 'type' => 'string' ),
							),
						),
					),
				),
				'auth_callback' => array( __CLASS__, 'can_edit' ),
			)
		);

		foreach ( array( 'cc_completion_year', 'cc_project_size', 'cc_duration', 'cc_budget_range' ) as $key ) {
			register_post_meta(
				'project',
				$key,
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => 'sanitize_text_field',
					'auth_callback'     => array( __CLASS__, 'can_edit' ),
				)
			);
		}

		foreach ( array( 'cc_challenge', 'cc_solution', 'cc_result' ) as $key ) {
			register_post_meta(
				'project',
				$key,
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => 'wp_kses_post',
					'auth_callback'     => array( __CLASS__, 'can_edit' ),
				)
			);
		}

		register_post_meta(
			'project',
			'cc_is_featured',
			array(
				'type'          => 'boolean',
				'single'        => true,
				'show_in_rest'  => true,
				'auth_callback' => array( __CLASS__, 'can_edit' ),
			)
		);

		register_post_meta(
			'project',
			'cc_client_testimonial_id',
			array(
				'type'              => 'integer',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'absint',
				'auth_callback'     => array( __CLASS__, 'can_edit' ),
			)
		);

		register_post_meta(
			'project',
			'cc_gallery',
			array(
				'type'          => 'array',
				'single'        => true,
				'show_in_rest'  => array(
					'schema' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'integer' ),
					),
				),
				'auth_callback' => array( __CLASS__, 'can_edit' ),
			)
		);

		register_post_meta(
			'project',
			'cc_before_after_pairs',
			array(
				'type'          => 'array',
				'single'        => true,
				'show_in_rest'  => array(
					'schema' => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'before_id' => array( 'type' => 'integer' ),
								'after_id'  => array( 'type' => 'integer' ),
								'caption'   => array( 'type' => 'string' ),
							),
						),
					),
				),
				'auth_callback' => array( __CLASS__, 'can_edit' ),
			)
		);

		register_post_meta(
			'job_posting',
			'cc_location',
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => array( __CLASS__, 'can_edit' ),
			)
		);

		register_post_meta(
			'job_posting',
			'cc_closing_date',
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => array( __CLASS__, 'can_edit' ),
			)
		);

		register_post_meta(
			'job_posting',
			'cc_summary',
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_textarea_field',
				'auth_callback'     => array( __CLASS__, 'can_edit' ),
			)
		);

		register_post_meta(
			'job_posting',
			'cc_is_active',
			array(
				'type'          => 'boolean',
				'single'        => true,
				'default'       => true,
				'show_in_rest'  => true,
				'auth_callback' => array( __CLASS__, 'can_edit' ),
			)
		);

		register_post_meta(
			'testimonial',
			'cc_client_role_project',
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => array( __CLASS__, 'can_edit' ),
			)
		);

		register_post_meta(
			'testimonial',
			'cc_rating',
			array(
				'type'              => 'integer',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'absint',
				'auth_callback'     => array( __CLASS__, 'can_edit' ),
			)
		);

		register_post_meta(
			'testimonial',
			'cc_permission_granted',
			array(
				'type'          => 'boolean',
				'single'        => true,
				'show_in_rest'  => true,
				'auth_callback' => array( __CLASS__, 'can_edit' ),
			)
		);

		register_post_meta(
			'team_member',
			'cc_role_title',
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => array( __CLASS__, 'can_edit' ),
			)
		);

		register_post_meta(
			'team_member',
			'cc_bio',
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_textarea_field',
				'auth_callback'     => array( __CLASS__, 'can_edit' ),
			)
		);

		register_post_meta(
			'team_member',
			'cc_display_order',
			array(
				'type'              => 'integer',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'absint',
				'auth_callback'     => array( __CLASS__, 'can_edit' ),
			)
		);
	}

	public static function can_edit(): bool {
		return current_user_can( 'edit_posts' );
	}

	public function add_meta_boxes(): void {
		add_meta_box( 'cc_service_fields', __( '6ft8: Service Details', '6ft8-core' ), array( $this, 'render_service_meta_box' ), 'service', 'normal', 'high' );
		add_meta_box( 'cc_project_fields', __( '6ft8: Project Details', '6ft8-core' ), array( $this, 'render_project_meta_box' ), 'project', 'normal', 'high' );
		add_meta_box( 'cc_job_posting_fields', __( '6ft8: Job Posting Details', '6ft8-core' ), array( $this, 'render_job_posting_meta_box' ), 'job_posting', 'normal', 'high' );
		add_meta_box( 'cc_testimonial_fields', __( '6ft8: Testimonial Details', '6ft8-core' ), array( $this, 'render_testimonial_meta_box' ), 'testimonial', 'normal', 'high' );
		add_meta_box( 'cc_team_member_fields', __( '6ft8: Team Member Details', '6ft8-core' ), array( $this, 'render_team_member_meta_box' ), 'team_member', 'normal', 'high' );
	}

	public function render_service_meta_box( WP_Post $post ): void {
		wp_nonce_field( 'cc_save_service_meta', 'cc_service_meta_nonce' );

		$short_description = get_post_meta( $post->ID, 'cc_short_description', true );
		$included_items    = get_post_meta( $post->ID, 'cc_included_items', true );
		$faq               = get_post_meta( $post->ID, 'cc_faq', true );

		$included_items_text = is_array( $included_items ) ? implode( "\n", $included_items ) : '';
		$faq_text            = is_array( $faq ) ? implode(
			"\n\n",
			array_map(
				static function ( $pair ) {
					return 'Q: ' . ( $pair['question'] ?? '' ) . "\nA: " . ( $pair['answer'] ?? '' );
				},
				$faq
			)
		) : '';
		?>
		<p>
			<label for="cc_short_description"><strong><?php esc_html_e( 'Short description', '6ft8-core' ); ?></strong></label><br />
			<textarea id="cc_short_description" name="cc_short_description" rows="2" style="width:100%;"><?php echo esc_textarea( $short_description ); ?></textarea>
		</p>
		<p>
			<label for="cc_included_items"><strong><?php esc_html_e( 'What\'s included (one item per line)', '6ft8-core' ); ?></strong></label><br />
			<textarea id="cc_included_items" name="cc_included_items" rows="5" style="width:100%;"><?php echo esc_textarea( $included_items_text ); ?></textarea>
		</p>
		<p>
			<label for="cc_faq"><strong><?php esc_html_e( 'FAQ — "Q: ..." then "A: ..." per pair, blank line between pairs', '6ft8-core' ); ?></strong></label><br />
			<textarea id="cc_faq" name="cc_faq" rows="8" style="width:100%;"><?php echo esc_textarea( $faq_text ); ?></textarea>
		</p>
		<?php
	}

	public function render_project_meta_box( WP_Post $post ): void {
		wp_nonce_field( 'cc_save_project_meta', 'cc_project_meta_nonce' );

		$year        = get_post_meta( $post->ID, 'cc_completion_year', true );
		$size        = get_post_meta( $post->ID, 'cc_project_size', true );
		$duration    = get_post_meta( $post->ID, 'cc_duration', true );
		$budget      = get_post_meta( $post->ID, 'cc_budget_range', true );
		$challenge   = get_post_meta( $post->ID, 'cc_challenge', true );
		$solution    = get_post_meta( $post->ID, 'cc_solution', true );
		$result      = get_post_meta( $post->ID, 'cc_result', true );
		$is_featured = get_post_meta( $post->ID, 'cc_is_featured', true );
		$testimonial = get_post_meta( $post->ID, 'cc_client_testimonial_id', true );

		$budget_options = array(
			''          => __( '— None —', '6ft8-core' ),
			'under_25k' => __( 'Under $25k', '6ft8-core' ),
			'25k_100k'  => __( '$25k–$100k', '6ft8-core' ),
			'100k_500k' => __( '$100k–$500k', '6ft8-core' ),
			'over_500k' => __( 'Over $500k', '6ft8-core' ),
			'not_sure'  => __( 'Not sure', '6ft8-core' ),
		);
		?>
		<p>
			<label for="cc_completion_year"><strong><?php esc_html_e( 'Completion year', '6ft8-core' ); ?></strong></label>
			<input type="number" id="cc_completion_year" name="cc_completion_year" value="<?php echo esc_attr( $year ); ?>" style="width:8rem;" />
		</p>
		<p>
			<label for="cc_project_size"><strong><?php esc_html_e( 'Project size', '6ft8-core' ); ?></strong></label>
			<input type="text" id="cc_project_size" name="cc_project_size" value="<?php echo esc_attr( $size ); ?>" placeholder="2,400 sq ft" />
		</p>
		<p>
			<label for="cc_duration"><strong><?php esc_html_e( 'Duration', '6ft8-core' ); ?></strong></label>
			<input type="text" id="cc_duration" name="cc_duration" value="<?php echo esc_attr( $duration ); ?>" placeholder="6 months" />
		</p>
		<p>
			<label for="cc_budget_range"><strong><?php esc_html_e( 'Budget range (not shown publicly by default, §14.3)', '6ft8-core' ); ?></strong></label><br />
			<select id="cc_budget_range" name="cc_budget_range">
				<?php foreach ( $budget_options as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $budget, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p>
			<label for="cc_challenge"><strong><?php esc_html_e( 'Challenge', '6ft8-core' ); ?></strong></label><br />
			<textarea id="cc_challenge" name="cc_challenge" rows="3" style="width:100%;"><?php echo esc_textarea( $challenge ); ?></textarea>
		</p>
		<p>
			<label for="cc_solution"><strong><?php esc_html_e( 'Solution', '6ft8-core' ); ?></strong></label><br />
			<textarea id="cc_solution" name="cc_solution" rows="3" style="width:100%;"><?php echo esc_textarea( $solution ); ?></textarea>
		</p>
		<p>
			<label for="cc_result"><strong><?php esc_html_e( 'Result', '6ft8-core' ); ?></strong></label><br />
			<textarea id="cc_result" name="cc_result" rows="3" style="width:100%;"><?php echo esc_textarea( $result ); ?></textarea>
		</p>
		<p>
			<label><input type="checkbox" name="cc_is_featured" value="1" <?php checked( $is_featured, true ); ?> /> <strong><?php esc_html_e( 'Featured on homepage', '6ft8-core' ); ?></strong></label>
		</p>
		<p>
			<label for="cc_client_testimonial_id"><strong><?php esc_html_e( 'Client testimonial', '6ft8-core' ); ?></strong></label><br />
			<?php
			// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_dropdown_pages() escapes its own output.
			wp_dropdown_pages(
				array(
					'post_type'        => 'testimonial',
					'name'             => 'cc_client_testimonial_id',
					'selected'         => $testimonial,
					'show_option_none' => __( '— None —', '6ft8-core' ),
				)
			);
			// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
			?>
		</p>

		<?php $this->render_gallery_field( $post ); ?>
		<?php $this->render_before_after_field( $post ); ?>
		<?php
	}

	private function render_gallery_field( WP_Post $post ): void {
		$ids = get_post_meta( $post->ID, 'cc_gallery', true );
		$ids = is_array( $ids ) ? array_map( 'absint', $ids ) : array();
		?>
		<p><strong><?php esc_html_e( 'Gallery (§14.3)', '6ft8-core' ); ?></strong></p>
		<input type="hidden" id="cc_gallery_ids" name="cc_gallery_ids" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>" />
		<div id="cc-gallery-preview" class="cc-gallery-preview">
			<?php foreach ( $ids as $id ) : ?>
				<?php echo $this->render_gallery_thumb( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_gallery_thumb() escapes its own output. ?>
			<?php endforeach; ?>
		</div>
		<p><button type="button" class="button" id="cc-gallery-add"><?php esc_html_e( 'Add Images', '6ft8-core' ); ?></button></p>
		<?php
	}

	private function render_gallery_thumb( int $id ): string {
		$thumb = wp_get_attachment_image( $id, 'thumbnail' );

		if ( ! $thumb ) {
			return '';
		}

		return '<span class="cc-gallery-thumb" data-id="' . esc_attr( $id ) . '">' . $thumb . '<button type="button" class="cc-gallery-remove" aria-label="' . esc_attr__( 'Remove', '6ft8-core' ) . '">&times;</button></span>';
	}

	private function render_before_after_field( WP_Post $post ): void {
		$pairs = get_post_meta( $post->ID, 'cc_before_after_pairs', true );
		$pairs = is_array( $pairs ) ? $pairs : array();
		?>
		<p><strong><?php esc_html_e( 'Before / After Pairs (§14.3)', '6ft8-core' ); ?></strong></p>
		<div id="cc-before-after-rows">
			<?php foreach ( array_values( $pairs ) as $index => $pair ) : ?>
				<?php echo $this->render_before_after_row( $index, (int) ( $pair['before_id'] ?? 0 ), (int) ( $pair['after_id'] ?? 0 ), (string) ( $pair['caption'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_before_after_row() escapes its own output. ?>
			<?php endforeach; ?>
		</div>
		<template id="cc-ba-row-template">
			<?php echo $this->render_before_after_row( '__INDEX__', 0, 0, '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</template>
		<p><button type="button" class="button" id="cc-ba-add-row"><?php esc_html_e( 'Add Before/After Pair', '6ft8-core' ); ?></button></p>
		<?php
	}

	private function render_before_after_row( $index, int $before_id, int $after_id, string $caption ): string {
		ob_start();
		?>
		<div class="cc-ba-row" style="display:flex;gap:0.75rem;align-items:center;margin-bottom:0.75rem;padding:0.75rem;border:1px solid #dcdcde;">
			<input type="hidden" class="cc-ba-before-id" name="cc_before_after[<?php echo esc_attr( $index ); ?>][before_id]" value="<?php echo esc_attr( $before_id ); ?>" />
			<input type="hidden" class="cc-ba-after-id" name="cc_before_after[<?php echo esc_attr( $index ); ?>][after_id]" value="<?php echo esc_attr( $after_id ); ?>" />
			<span class="cc-ba-before-preview"><?php echo $before_id ? wp_get_attachment_image( $before_id, 'thumbnail' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() escapes its own output. ?></span>
			<button type="button" class="button cc-ba-pick-before"><?php esc_html_e( 'Choose Before', '6ft8-core' ); ?></button>
			<span class="cc-ba-after-preview"><?php echo $after_id ? wp_get_attachment_image( $after_id, 'thumbnail' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<button type="button" class="button cc-ba-pick-after"><?php esc_html_e( 'Choose After', '6ft8-core' ); ?></button>
			<input type="text" name="cc_before_after[<?php echo esc_attr( $index ); ?>][caption]" value="<?php echo esc_attr( $caption ); ?>" placeholder="<?php esc_attr_e( 'Caption', '6ft8-core' ); ?>" />
			<button type="button" class="button cc-ba-remove-row"><?php esc_html_e( 'Remove', '6ft8-core' ); ?></button>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	public function save_service_meta( int $post_id ): void {
		if ( ! isset( $_POST['cc_service_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cc_service_meta_nonce'] ) ), 'cc_save_service_meta' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( isset( $_POST['cc_short_description'] ) ) {
			update_post_meta( $post_id, 'cc_short_description', sanitize_textarea_field( wp_unslash( $_POST['cc_short_description'] ) ) );
		}

		if ( isset( $_POST['cc_included_items'] ) ) {
			$raw   = sanitize_textarea_field( wp_unslash( $_POST['cc_included_items'] ) );
			$lines = preg_split( '/\r\n|\r|\n/', $raw );
			$items = array_values( array_filter( array_map( 'sanitize_text_field', $lines ) ) );
			update_post_meta( $post_id, 'cc_included_items', $items );
		}

		if ( isset( $_POST['cc_faq'] ) ) {
			$raw = sanitize_textarea_field( wp_unslash( $_POST['cc_faq'] ) );
			update_post_meta( $post_id, 'cc_faq', self::parse_faq_text( $raw ) );
		}
	}

	public function save_project_meta( int $post_id ): void {
		if ( ! isset( $_POST['cc_project_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cc_project_meta_nonce'] ) ), 'cc_save_project_meta' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$text_fields = array( 'cc_project_size', 'cc_duration', 'cc_budget_range' );
		foreach ( $text_fields as $field ) {
			if ( isset( $_POST[ $field ] ) ) {
				update_post_meta( $post_id, $field, sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) );
			}
		}

		if ( isset( $_POST['cc_completion_year'] ) ) {
			update_post_meta( $post_id, 'cc_completion_year', absint( $_POST['cc_completion_year'] ) );
		}

		foreach ( array( 'cc_challenge', 'cc_solution', 'cc_result' ) as $field ) {
			if ( isset( $_POST[ $field ] ) ) {
				update_post_meta( $post_id, $field, wp_kses_post( wp_unslash( $_POST[ $field ] ) ) );
			}
		}

		update_post_meta( $post_id, 'cc_is_featured', ! empty( $_POST['cc_is_featured'] ) );

		if ( isset( $_POST['cc_client_testimonial_id'] ) ) {
			update_post_meta( $post_id, 'cc_client_testimonial_id', absint( $_POST['cc_client_testimonial_id'] ) );
		}

		if ( isset( $_POST['cc_gallery_ids'] ) ) {
			$ids = array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['cc_gallery_ids'] ) ) ) ) );
			update_post_meta( $post_id, 'cc_gallery', array_values( $ids ) );
		}

		if ( isset( $_POST['cc_before_after'] ) && is_array( $_POST['cc_before_after'] ) ) {
			$pairs = array();

			foreach ( wp_unslash( $_POST['cc_before_after'] ) as $row ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- wp_unslash() applied to the whole array here; each field (before_id/after_id/caption) is individually sanitized inside the loop below.
				$before_id = absint( $row['before_id'] ?? 0 );
				$after_id  = absint( $row['after_id'] ?? 0 );

				if ( ! $before_id && ! $after_id ) {
					continue; // Skip empty rows (e.g. a row added then left unfilled).
				}

				$pairs[] = array(
					'before_id' => $before_id,
					'after_id'  => $after_id,
					'caption'   => sanitize_text_field( $row['caption'] ?? '' ),
				);
			}

			update_post_meta( $post_id, 'cc_before_after_pairs', $pairs );
		}
	}

	public function render_job_posting_meta_box( WP_Post $post ): void {
		wp_nonce_field( 'cc_save_job_posting_meta', 'cc_job_posting_meta_nonce' );

		$location      = get_post_meta( $post->ID, 'cc_location', true );
		$closing_date  = get_post_meta( $post->ID, 'cc_closing_date', true );
		$summary       = get_post_meta( $post->ID, 'cc_summary', true );
		$is_active     = get_post_meta( $post->ID, 'cc_is_active', true );
		$is_active_set = metadata_exists( 'post', $post->ID, 'cc_is_active' );
		?>
		<p>
			<label for="cc_location"><strong><?php esc_html_e( 'Location', '6ft8-core' ); ?></strong></label>
			<input type="text" id="cc_location" name="cc_location" value="<?php echo esc_attr( $location ); ?>" placeholder="Calgary, AB" style="width:100%;" />
		</p>
		<p>
			<label for="cc_closing_date"><strong><?php esc_html_e( 'Closing date', '6ft8-core' ); ?></strong></label>
			<input type="date" id="cc_closing_date" name="cc_closing_date" value="<?php echo esc_attr( $closing_date ); ?>" />
		</p>
		<p>
			<label for="cc_summary"><strong><?php esc_html_e( 'Summary', '6ft8-core' ); ?></strong></label><br />
			<textarea id="cc_summary" name="cc_summary" rows="3" style="width:100%;"><?php echo esc_textarea( $summary ); ?></textarea>
		</p>
		<p>
			<label><input type="checkbox" name="cc_is_active" value="1" <?php checked( $is_active_set ? $is_active : true ); ?> /> <strong><?php esc_html_e( 'Open (accepting applications)', '6ft8-core' ); ?></strong></label>
			<br /><span class="description"><?php esc_html_e( 'Unchecked here or automatically once the closing date has passed (cc_close_expired_job_postings) hides this posting from the Careers archive.', '6ft8-core' ); ?></span>
		</p>
		<?php
	}

	public function save_job_posting_meta( int $post_id ): void {
		if ( ! isset( $_POST['cc_job_posting_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cc_job_posting_meta_nonce'] ) ), 'cc_save_job_posting_meta' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( isset( $_POST['cc_location'] ) ) {
			update_post_meta( $post_id, 'cc_location', sanitize_text_field( wp_unslash( $_POST['cc_location'] ) ) );
		}

		if ( isset( $_POST['cc_closing_date'] ) ) {
			update_post_meta( $post_id, 'cc_closing_date', sanitize_text_field( wp_unslash( $_POST['cc_closing_date'] ) ) );
		}

		if ( isset( $_POST['cc_summary'] ) ) {
			update_post_meta( $post_id, 'cc_summary', sanitize_textarea_field( wp_unslash( $_POST['cc_summary'] ) ) );
		}

		update_post_meta( $post_id, 'cc_is_active', ! empty( $_POST['cc_is_active'] ) );
	}

	public function render_testimonial_meta_box( WP_Post $post ): void {
		wp_nonce_field( 'cc_save_testimonial_meta', 'cc_testimonial_meta_nonce' );

		$role_project       = get_post_meta( $post->ID, 'cc_client_role_project', true );
		$rating             = get_post_meta( $post->ID, 'cc_rating', true );
		$permission_granted = get_post_meta( $post->ID, 'cc_permission_granted', true );
		?>
		<p>
			<label for="cc_client_role_project"><strong><?php esc_html_e( 'Client role / project', '6ft8-core' ); ?></strong></label>
			<input type="text" id="cc_client_role_project" name="cc_client_role_project" value="<?php echo esc_attr( $role_project ); ?>" placeholder="<?php esc_attr_e( 'Homeowner, Riverside Kitchen Remodel', '6ft8-core' ); ?>" style="width:100%;" />
		</p>
		<p>
			<label for="cc_rating"><strong><?php esc_html_e( 'Rating (1-5)', '6ft8-core' ); ?></strong></label>
			<input type="number" id="cc_rating" name="cc_rating" value="<?php echo esc_attr( $rating ); ?>" min="1" max="5" style="width:6rem;" />
		</p>
		<p>
			<label><input type="checkbox" name="cc_permission_granted" value="1" <?php checked( $permission_granted, true ); ?> /> <strong><?php esc_html_e( 'Written permission to publish this name/photo has been obtained (§11.5)', '6ft8-core' ); ?></strong></label>
			<br /><span class="description"><?php esc_html_e( 'Unchecked testimonials are never shown publicly, regardless of status.', '6ft8-core' ); ?></span>
		</p>
		<p class="description"><?php esc_html_e( 'The client\'s name is the post title; the quote is the main content editor; the photo is the featured image.', '6ft8-core' ); ?></p>
		<?php
	}

	public function save_testimonial_meta( int $post_id ): void {
		if ( ! isset( $_POST['cc_testimonial_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cc_testimonial_meta_nonce'] ) ), 'cc_save_testimonial_meta' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( isset( $_POST['cc_client_role_project'] ) ) {
			update_post_meta( $post_id, 'cc_client_role_project', sanitize_text_field( wp_unslash( $_POST['cc_client_role_project'] ) ) );
		}

		if ( isset( $_POST['cc_rating'] ) ) {
			update_post_meta( $post_id, 'cc_rating', min( 5, absint( $_POST['cc_rating'] ) ) );
		}

		update_post_meta( $post_id, 'cc_permission_granted', ! empty( $_POST['cc_permission_granted'] ) );
	}

	public function render_team_member_meta_box( WP_Post $post ): void {
		wp_nonce_field( 'cc_save_team_member_meta', 'cc_team_member_meta_nonce' );

		$role_title    = get_post_meta( $post->ID, 'cc_role_title', true );
		$bio           = get_post_meta( $post->ID, 'cc_bio', true );
		$display_order = get_post_meta( $post->ID, 'cc_display_order', true );
		?>
		<p>
			<label for="cc_role_title"><strong><?php esc_html_e( 'Role / title', '6ft8-core' ); ?></strong></label>
			<input type="text" id="cc_role_title" name="cc_role_title" value="<?php echo esc_attr( $role_title ); ?>" placeholder="<?php esc_attr_e( 'Site Supervisor', '6ft8-core' ); ?>" style="width:100%;" />
		</p>
		<p>
			<label for="cc_bio"><strong><?php esc_html_e( 'Short bio', '6ft8-core' ); ?></strong></label><br />
			<textarea id="cc_bio" name="cc_bio" rows="3" style="width:100%;"><?php echo esc_textarea( $bio ); ?></textarea>
		</p>
		<p>
			<label for="cc_display_order"><strong><?php esc_html_e( 'Display order (lower shows first)', '6ft8-core' ); ?></strong></label>
			<input type="number" id="cc_display_order" name="cc_display_order" value="<?php echo esc_attr( $display_order ); ?>" min="0" style="width:6rem;" />
		</p>
		<p class="description"><?php esc_html_e( 'The member\'s name is the post title; the photo is the featured image.', '6ft8-core' ); ?></p>
		<?php
	}

	public function save_team_member_meta( int $post_id ): void {
		if ( ! isset( $_POST['cc_team_member_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cc_team_member_meta_nonce'] ) ), 'cc_save_team_member_meta' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( isset( $_POST['cc_role_title'] ) ) {
			update_post_meta( $post_id, 'cc_role_title', sanitize_text_field( wp_unslash( $_POST['cc_role_title'] ) ) );
		}

		if ( isset( $_POST['cc_bio'] ) ) {
			update_post_meta( $post_id, 'cc_bio', sanitize_textarea_field( wp_unslash( $_POST['cc_bio'] ) ) );
		}

		if ( isset( $_POST['cc_display_order'] ) ) {
			update_post_meta( $post_id, 'cc_display_order', absint( $_POST['cc_display_order'] ) );
		}
	}

	private static function parse_faq_text( string $text ): array {
		$pairs  = array();
		$blocks = preg_split( '/\r?\n\r?\n/', trim( $text ) );

		foreach ( $blocks as $block ) {
			if ( ! preg_match( '/Q:\s*(.+?)\s*\n\s*A:\s*(.+)/s', trim( $block ), $matches ) ) {
				continue;
			}

			$pairs[] = array(
				'question' => sanitize_text_field( $matches[1] ),
				'answer'   => sanitize_textarea_field( $matches[2] ),
			);
		}

		return $pairs;
	}
}
