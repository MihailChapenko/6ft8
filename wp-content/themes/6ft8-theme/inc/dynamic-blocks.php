<?php
/**
 * Small server-rendered blocks used by the homepage patterns. Hand-writing
 * core/query's block-comment JSON is easy to get subtly wrong and hard to
 * debug outside the block editor; a render_callback gives the same dynamic
 * result with plain, safe PHP and our exact .cc-card markup.
 *
 * These only use core post fields (title/content/excerpt/thumbnail/taxonomy)
 * — custom fields (ACF) aren't registered yet, so service/testimonial detail
 * fields like "short_description" or "rating" (§14.3) aren't available here.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cc_theme_icon( string $name ): string {
	$icons = array(
		'headset'  => '<path d="M3 13a9 9 0 0 1 18 0v5a2 2 0 0 1-2 2h-1a1 1 0 0 1-1-1v-4a1 1 0 0 1 1-1h2M3 13v4a1 1 0 0 0 1 1h1a1 1 0 0 0 1-1v-4a1 1 0 0 0-1-1H3"/>',
		'document' => '<path d="M6 2h8l4 4v16H6z"/><path d="M9 13l2 2 4-4"/>',
		'gear'     => '<circle cx="12" cy="12" r="3"/><path d="M19.4 13a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.6V19a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1-1.6 1.7 1.7 0 0 0-1.9.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.6-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.6-1 1.7 1.7 0 0 0-.3-1.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.9.3H9a1.7 1.7 0 0 0 1-1.6V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.6 1.7 1.7 0 0 0 1.9-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.9V9a1.7 1.7 0 0 0 1.6 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
		'search'   => '<circle cx="10" cy="10" r="6.5"/><path d="M19 19l-4.5-4.5"/>',
		'check'    => '<circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.5 2.5L16 9"/>',
	);

	$path = $icons[ $name ] ?? $icons['check'];

	return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}

add_action(
	'init',
	function () {
		register_block_type(
			'cc/service-cards',
			array( 'render_callback' => 'cc_render_service_cards' )
		);
		register_block_type(
			'cc/project-cards',
			array( 'render_callback' => 'cc_render_project_cards' )
		);
		register_block_type(
			'cc/testimonial',
			array( 'render_callback' => 'cc_render_testimonial' )
		);
		register_block_type(
			'cc/latest-posts',
			array( 'render_callback' => 'cc_render_latest_posts' )
		);
		register_block_type(
			'cc/service-detail',
			array( 'render_callback' => 'cc_render_service_detail' )
		);
		register_block_type(
			'cc/project-detail',
			array( 'render_callback' => 'cc_render_project_detail' )
		);
	}
);

/**
 * Finds the service_type term that corresponds to a `service` post. There is
 * no explicit relation field for this in §14.3 — service_type only attaches
 * to project/testimonial (§14.2) — so this assumes each service's slug
 * matches a service_type term of the same slug (see seeded "kitchen-remodel"
 * term/posts). Returns null if no matching term exists yet.
 */
function cc_find_service_type_term( WP_Post $service ): ?WP_Term {
	$term = get_term_by( 'slug', $service->post_name, 'service_type' );

	return ( $term instanceof WP_Term ) ? $term : null;
}

function cc_render_service_cards(): string {
	$services = get_posts(
		array(
			'post_type'      => 'service',
			'posts_per_page' => 6,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
		)
	);

	ob_start();
	?>
	<div style="padding:0 clamp(1.25rem,4vw,3rem) clamp(3rem,6vw,5rem);max-width:1280px;margin:0 auto;">
		<?php if ( empty( $services ) ) : ?>
			<p><?php esc_html_e( 'Services will appear here once they are added in the dashboard.', '6ft8-theme' ); ?></p>
		<?php else : ?>
			<div class="cc-card-grid">
				<?php foreach ( $services as $service ) : ?>
					<div class="cc-card">
						<span class="cc-card__icon"><?php echo cc_theme_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static, trusted icon markup. ?></span>
						<h3><?php echo esc_html( get_the_title( $service ) ); ?></h3>
						<p><?php echo esc_html( wp_trim_words( $service->post_content, 14 ) ); ?></p>
						<a class="cc-learn-more" href="<?php echo esc_url( get_permalink( $service ) ); ?>">
							<?php esc_html_e( 'Learn More', '6ft8-theme' ); ?> &rarr;
						</a>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

function cc_render_project_cards(): string {
	$projects = get_posts(
		array(
			'post_type'      => 'project',
			'posts_per_page' => 3,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);

	ob_start();
	?>
	<div style="background:var(--wp--preset--color--charcoal-darker);padding:0 clamp(1.25rem,4vw,3rem);">
	<div style="max-width:1280px;margin:0 auto;">
		<?php if ( empty( $projects ) ) : ?>
			<p style="color:#fff;"><?php esc_html_e( 'Projects will appear here once they are published.', '6ft8-theme' ); ?></p>
		<?php else : ?>
			<div class="cc-project-row">
				<?php foreach ( $projects as $project ) : ?>
					<?php $cities = get_the_terms( $project, 'project_city' ); ?>
					<a class="cc-project-card" href="<?php echo esc_url( get_permalink( $project ) ); ?>">
						<div class="cc-project-card__body">
							<?php if ( ! empty( $cities ) && ! is_wp_error( $cities ) ) : ?>
								<span class="cc-project-card__tag"><?php echo esc_html( $cities[0]->name ); ?></span>
							<?php endif; ?>
							<h3><?php echo esc_html( get_the_title( $project ) ); ?></h3>
						</div>
					</a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
	</div>
	<?php
	return (string) ob_get_clean();
}

function cc_render_testimonial(): string {
	$testimonials = get_posts(
		array(
			'post_type'      => 'testimonial',
			'posts_per_page' => 1,
			'orderby'        => 'rand',
		)
	);

	$testimonial = $testimonials[0] ?? null;

	$quote = $testimonial ? wp_trim_words( $testimonial->post_content, 40 ) : __( 'The 6ft8 team was professional from the first site visit through final walkthrough. Clear communication and quality work throughout.', '6ft8-theme' );
	$name  = $testimonial ? get_the_title( $testimonial ) : __( 'A. Smith, Homeowner', '6ft8-theme' );

	ob_start();
	?>
	<div style="padding:0 clamp(1.25rem,4vw,3rem) clamp(3rem,6vw,5rem);max-width:960px;margin:0 auto;">
		<div class="cc-testimonial">
			<div class="cc-testimonial__avatar"><?php echo esc_html( strtoupper( substr( $name, 0, 1 ) ) ); ?></div>
			<div>
				<span class="cc-testimonial__quote-mark">&ldquo;</span>
				<blockquote><?php echo esc_html( $quote ); ?></blockquote>
				<cite><?php echo esc_html( $name ); ?></cite>
			</div>
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}

function cc_render_latest_posts(): string {
	$posts = get_posts(
		array(
			'post_type'      => 'post',
			'posts_per_page' => 3,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);

	ob_start();
	?>
	<div style="padding:0 clamp(1.25rem,4vw,3rem) clamp(3rem,6vw,5rem);max-width:1280px;margin:0 auto;">
		<?php if ( empty( $posts ) ) : ?>
			<p><?php esc_html_e( 'Blog posts will appear here once they are published.', '6ft8-theme' ); ?></p>
		<?php else : ?>
			<div class="cc-card-grid" style="border:none;background:transparent;">
				<?php foreach ( $posts as $post ) : ?>
					<div class="cc-card" style="border:1px solid var(--wp--preset--color--border);">
						<span style="font-size:0.8rem;color:var(--wp--preset--color--body-gray);">
							<?php echo esc_html( get_the_date( '', $post ) ); ?>
						</span>
						<h3><?php echo esc_html( get_the_title( $post ) ); ?></h3>
						<p><?php echo esc_html( wp_trim_words( $post->post_content, 16 ) ); ?></p>
						<a class="cc-learn-more" href="<?php echo esc_url( get_permalink( $post ) ); ?>">
							<?php esc_html_e( 'Read More', '6ft8-theme' ); ?> &rarr;
						</a>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Single service page body (§9.3): hero, overview, included items, related
 * projects/testimonials (via cc_find_service_type_term()), and FAQ. The
 * process-steps and quote-cta sections are added as sibling pattern blocks
 * in templates/single-service.html, not here, since they're generic/reused.
 */
function cc_render_service_detail(): string {
	$service = get_queried_object();

	if ( ! ( $service instanceof WP_Post ) ) {
		return '';
	}

	$short_description = get_post_meta( $service->ID, 'cc_short_description', true );
	$included_items    = get_post_meta( $service->ID, 'cc_included_items', true );
	$faq               = get_post_meta( $service->ID, 'cc_faq', true );
	$term              = cc_find_service_type_term( $service );

	$related_projects     = array();
	$related_testimonials = array();

	if ( $term ) {
		$related_projects     = get_posts(
			array(
				'post_type'      => 'project',
				'posts_per_page' => 3,
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- small CPT, no pagination concerns at this scale.
					array(
						'taxonomy' => 'service_type',
						'field'    => 'term_id',
						'terms'    => $term->term_id,
					),
				),
			)
		);
		$related_testimonials = get_posts(
			array(
				'post_type'      => 'testimonial',
				'posts_per_page' => 2,
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- small CPT, no pagination concerns at this scale.
					array(
						'taxonomy' => 'service_type',
						'field'    => 'term_id',
						'terms'    => $term->term_id,
					),
				),
			)
		);
	}

	ob_start();
	?>
	<div class="cc-cta-banner">
		<div style="max-width:1280px;margin:0 auto;">
			<span class="cc-eyebrow"><?php esc_html_e( 'Service', '6ft8-theme' ); ?></span>
			<h1 style="color:#fff;font-size:clamp(2rem,4vw,3rem);margin:0 0 1rem;"><?php echo esc_html( get_the_title( $service ) ); ?></h1>
			<?php if ( $short_description ) : ?>
				<p style="max-width:620px;"><?php echo esc_html( $short_description ); ?></p>
			<?php endif; ?>
		</div>
	</div>

	<div style="padding:clamp(3rem,6vw,5rem) clamp(1.25rem,4vw,3rem);max-width:720px;margin:0 auto;">
		<?php echo wp_kses_post( wpautop( $service->post_content ) ); ?>

		<?php if ( ! empty( $included_items ) && is_array( $included_items ) ) : ?>
			<h2 style="font-size:1.5rem;"><?php esc_html_e( "What's Included", '6ft8-theme' ); ?></h2>
			<ul style="display:grid;gap:0.6rem;padding-left:1.25rem;">
				<?php foreach ( $included_items as $item ) : ?>
					<li><?php echo esc_html( $item ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>

	<?php if ( ! empty( $related_projects ) ) : ?>
		<div style="background:var(--wp--preset--color--charcoal-darker);padding:clamp(3rem,6vw,5rem) clamp(1.25rem,4vw,3rem);">
			<div style="max-width:1280px;margin:0 auto;">
				<span class="cc-eyebrow"><?php esc_html_e( 'Related Work', '6ft8-theme' ); ?></span>
				<h2 style="color:#fff;font-size:clamp(1.5rem,4vw,2rem);margin:0 0 2rem;"><?php esc_html_e( 'Projects Like This One', '6ft8-theme' ); ?></h2>
				<div class="cc-project-row">
					<?php foreach ( $related_projects as $project ) : ?>
						<a class="cc-project-card" href="<?php echo esc_url( get_permalink( $project ) ); ?>">
							<div class="cc-project-card__body">
								<h3><?php echo esc_html( get_the_title( $project ) ); ?></h3>
							</div>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
	<?php endif; ?>

	<?php if ( ! empty( $related_testimonials ) ) : ?>
		<div style="padding:clamp(3rem,6vw,5rem) clamp(1.25rem,4vw,3rem);max-width:960px;margin:0 auto;display:grid;gap:1.5rem;">
			<?php foreach ( $related_testimonials as $testimonial ) : ?>
				<div class="cc-testimonial">
					<div class="cc-testimonial__avatar"><?php echo esc_html( strtoupper( substr( get_the_title( $testimonial ), 0, 1 ) ) ); ?></div>
					<div>
						<span class="cc-testimonial__quote-mark">&ldquo;</span>
						<blockquote><?php echo esc_html( wp_trim_words( $testimonial->post_content, 40 ) ); ?></blockquote>
						<cite><?php echo esc_html( get_the_title( $testimonial ) ); ?></cite>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ( ! empty( $faq ) && is_array( $faq ) ) : ?>
		<div style="padding:0 clamp(1.25rem,4vw,3rem) clamp(3rem,6vw,5rem);max-width:720px;margin:0 auto;">
			<h2 style="font-size:1.5rem;"><?php esc_html_e( 'Frequently Asked Questions', '6ft8-theme' ); ?></h2>
			<div class="cc-faq">
				<?php foreach ( $faq as $i => $pair ) : ?>
					<details <?php echo 0 === $i ? 'open' : ''; ?>>
						<summary><?php echo esc_html( $pair['question'] ?? '' ); ?></summary>
						<p class="cc-faq__answer"><?php echo esc_html( $pair['answer'] ?? '' ); ?></p>
					</details>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>
	<?php
	return (string) ob_get_clean();
}

/**
 * Single project page body (§9.4): meta row, gallery placeholder,
 * challenge/solution/result, services used (via the service_type terms
 * already attached to the project, §14.2 — no separate "services used"
 * field exists), client testimonial, and prev/next navigation. "Team
 * credits" from §9.4 is skipped — no field or relation for it exists yet.
 */
function cc_render_project_detail(): string {
	$project = get_queried_object();

	if ( ! ( $project instanceof WP_Post ) ) {
		return '';
	}

	$year           = get_post_meta( $project->ID, 'cc_completion_year', true );
	$size           = get_post_meta( $project->ID, 'cc_project_size', true );
	$duration       = get_post_meta( $project->ID, 'cc_duration', true );
	$challenge      = get_post_meta( $project->ID, 'cc_challenge', true );
	$solution       = get_post_meta( $project->ID, 'cc_solution', true );
	$result         = get_post_meta( $project->ID, 'cc_result', true );
	$testimonial_id = (int) get_post_meta( $project->ID, 'cc_client_testimonial_id', true );

	$cities   = get_the_terms( $project, 'project_city' );
	$services = get_the_terms( $project, 'service_type' );

	$prev = get_previous_post();
	$next = get_next_post();

	ob_start();
	?>
	<div class="cc-cta-banner">
		<div style="max-width:1280px;margin:0 auto;">
			<span class="cc-eyebrow"><?php esc_html_e( 'Project', '6ft8-theme' ); ?></span>
			<h1 style="color:#fff;font-size:clamp(2rem,4vw,3rem);margin:0 0 1.5rem;"><?php echo esc_html( get_the_title( $project ) ); ?></h1>
			<div style="display:flex;flex-wrap:wrap;gap:2rem;">
				<?php if ( ! empty( $cities ) && ! is_wp_error( $cities ) ) : ?>
					<div><span class="cc-stats-bar__label"><?php esc_html_e( 'Location', '6ft8-theme' ); ?></span><br /><?php echo esc_html( $cities[0]->name ); ?></div>
				<?php endif; ?>
				<?php if ( $year ) : ?>
					<div><span class="cc-stats-bar__label"><?php esc_html_e( 'Completed', '6ft8-theme' ); ?></span><br /><?php echo esc_html( $year ); ?></div>
				<?php endif; ?>
				<?php if ( $size ) : ?>
					<div><span class="cc-stats-bar__label"><?php esc_html_e( 'Size', '6ft8-theme' ); ?></span><br /><?php echo esc_html( $size ); ?></div>
				<?php endif; ?>
				<?php if ( $duration ) : ?>
					<div><span class="cc-stats-bar__label"><?php esc_html_e( 'Duration', '6ft8-theme' ); ?></span><br /><?php echo esc_html( $duration ); ?></div>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<div style="padding:clamp(3rem,6vw,5rem) clamp(1.25rem,4vw,3rem);max-width:1280px;margin:0 auto;">
		<p style="color:var(--wp--preset--color--body-gray);font-size:0.85rem;">
			<?php esc_html_e( 'Project gallery — photos pending (§23.7); lightbox and before/after slider are a later Phase 2 addition.', '6ft8-theme' ); ?>
		</p>
		<div class="cc-project-row">
			<div class="cc-project-card" style="aspect-ratio:3/2;"></div>
			<div class="cc-project-card" style="aspect-ratio:3/2;"></div>
			<div class="cc-project-card" style="aspect-ratio:3/2;"></div>
		</div>
	</div>

	<?php if ( $challenge || $solution || $result ) : ?>
		<div style="padding:0 clamp(1.25rem,4vw,3rem) clamp(3rem,6vw,5rem);max-width:720px;margin:0 auto;display:grid;gap:2rem;">
			<?php if ( $challenge ) : ?>
				<div><h2 style="font-size:1.3rem;"><?php esc_html_e( 'Challenge', '6ft8-theme' ); ?></h2><p><?php echo wp_kses_post( $challenge ); ?></p></div>
			<?php endif; ?>
			<?php if ( $solution ) : ?>
				<div><h2 style="font-size:1.3rem;"><?php esc_html_e( 'Solution', '6ft8-theme' ); ?></h2><p><?php echo wp_kses_post( $solution ); ?></p></div>
			<?php endif; ?>
			<?php if ( $result ) : ?>
				<div><h2 style="font-size:1.3rem;"><?php esc_html_e( 'Result', '6ft8-theme' ); ?></h2><p><?php echo wp_kses_post( $result ); ?></p></div>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ( ! empty( $services ) && ! is_wp_error( $services ) ) : ?>
		<div style="padding:0 clamp(1.25rem,4vw,3rem) clamp(3rem,6vw,5rem);max-width:720px;margin:0 auto;">
			<h2 style="font-size:1.3rem;"><?php esc_html_e( 'Services Used', '6ft8-theme' ); ?></h2>
			<div style="display:flex;flex-wrap:wrap;gap:0.6rem;">
				<?php foreach ( $services as $service_term ) : ?>
					<span style="border:1px solid var(--wp--preset--color--border);padding:0.4rem 0.9rem;font-size:0.9rem;"><?php echo esc_html( $service_term->name ); ?></span>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>

	<?php if ( $testimonial_id && get_post( $testimonial_id ) ) : ?>
		<?php $testimonial_post = get_post( $testimonial_id ); ?>
		<div style="padding:0 clamp(1.25rem,4vw,3rem) clamp(3rem,6vw,5rem);max-width:960px;margin:0 auto;">
			<div class="cc-testimonial">
				<div class="cc-testimonial__avatar"><?php echo esc_html( strtoupper( substr( get_the_title( $testimonial_post ), 0, 1 ) ) ); ?></div>
				<div>
					<span class="cc-testimonial__quote-mark">&ldquo;</span>
					<blockquote><?php echo esc_html( wp_trim_words( $testimonial_post->post_content, 40 ) ); ?></blockquote>
					<cite><?php echo esc_html( get_the_title( $testimonial_post ) ); ?></cite>
				</div>
			</div>
		</div>
	<?php endif; ?>

	<?php if ( $prev || $next ) : ?>
		<div style="padding:0 clamp(1.25rem,4vw,3rem) clamp(3rem,6vw,5rem);max-width:1280px;margin:0 auto;display:flex;justify-content:space-between;gap:1rem;border-top:1px solid var(--wp--preset--color--border);padding-top:2rem;">
			<div>
				<?php if ( $prev ) : ?>
					<a class="cc-learn-more" href="<?php echo esc_url( get_permalink( $prev ) ); ?>">&larr; <?php echo esc_html( get_the_title( $prev ) ); ?></a>
				<?php endif; ?>
			</div>
			<div style="text-align:right;">
				<?php if ( $next ) : ?>
					<a class="cc-learn-more" href="<?php echo esc_url( get_permalink( $next ) ); ?>"><?php echo esc_html( get_the_title( $next ) ); ?> &rarr;</a>
				<?php endif; ?>
			</div>
		</div>
	<?php endif; ?>
	<?php
	return (string) ob_get_clean();
}
