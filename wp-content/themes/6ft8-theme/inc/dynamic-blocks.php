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

/**
 * Company info from the plugin's settings (§13.4, 'cc_core_company_info'
 * option — owned by 6ft8-core, read here by its literal key rather than via
 * CC_Settings::OPTION_COMPANY so the theme doesn't hard-depend on the plugin
 * class existing).
 */
function cc_get_company_info(): array {
	$company = get_option( 'cc_core_company_info', array() );

	return wp_parse_args(
		is_array( $company ) ? $company : array(),
		array(
			'phone'   => '',
			'email'   => '',
			'address' => '',
			'licence' => '',
		)
	);
}

function cc_get_company_address(): string {
	$address = cc_get_company_info()['address'];

	return $address ? $address : '[Address line 1], [City, Province, Postal Code]';
}

function cc_get_company_phone(): string {
	$phone = cc_get_company_info()['phone'];

	return $phone ? $phone : '[phone]';
}

function cc_get_company_email(): string {
	$email = cc_get_company_info()['email'];

	return $email ? $email : '[email]';
}

/**
 * Google Maps embed URL (§6.4, §9.2, §9.10). Uses the official Maps Embed
 * API (`/maps/embed/v1/place`) when a key is configured via the
 * `cc_core_maps_api_key` option — set with `wp option update`, never
 * hardcoded in source, same pattern as `cc_core_turnstile_secret_key`.
 *
 * Without a key, this falls back to the classic key-free "output=embed"
 * iframe format — but as of testing this (2026-12-02), Google no longer
 * renders a real interactive map for that keyless format, even for a
 * known-real address; it degrades to a static "Open in Maps" link card.
 * It still gives visitors a working directions link, so it's kept as the
 * fallback rather than removed.
 */
function cc_get_maps_embed_url(): string {
	$api_key = get_option( 'cc_core_maps_api_key', '' );
	$address = str_replace( array( "\r\n", "\n" ), ', ', cc_get_company_address() );

	// Zoom 12 = city-wide view (NW Calgary out to Springbank and the airport),
	// so visitors see where the office sits in the city, not just its street.
	$zoom = 12;

	if ( $api_key ) {
		return 'https://www.google.com/maps/embed/v1/place?key=' . rawurlencode( $api_key ) . '&q=' . rawurlencode( $address ) . '&zoom=' . $zoom;
	}

	return 'https://maps.google.com/maps?q=' . rawurlencode( $address ) . '&z=' . $zoom . '&output=embed';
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
			'cc/service-detail',
			array( 'render_callback' => 'cc_render_service_detail' )
		);
		register_block_type(
			'cc/project-detail',
			array( 'render_callback' => 'cc_render_project_detail' )
		);
		register_block_type(
			'cc/service-archive-grid',
			array( 'render_callback' => 'cc_render_service_archive_grid' )
		);
		register_block_type(
			'cc/project-archive-grid',
			array( 'render_callback' => 'cc_render_project_archive_grid' )
		);
		register_block_type(
			'cc/related-posts',
			array( 'render_callback' => 'cc_render_related_posts' )
		);
		register_block_type(
			'cc/post-meta-header',
			array( 'render_callback' => 'cc_render_post_meta_header' )
		);
		register_block_type(
			'cc/job-archive-grid',
			array( 'render_callback' => 'cc_render_job_archive_grid' )
		);
		register_block_type(
			'cc/job-detail',
			array( 'render_callback' => 'cc_render_job_detail' )
		);
		register_block_type(
			'cc/team-grid',
			array( 'render_callback' => 'cc_render_team_grid' )
		);
		register_block_type(
			'cc/testimonial-grid',
			array( 'render_callback' => 'cc_render_testimonial_grid' )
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
	<div style="padding:0 clamp(1.25rem,4vw,3rem) clamp(3rem,6vw,5rem);max-width:1330px;margin:0 auto;">
		<?php if ( empty( $services ) ) : ?>
			<p><?php esc_html_e( 'Services will appear here once they are added in the dashboard.', '6ft8-theme' ); ?></p>
		<?php else : ?>
			<div class="cc-service-card-grid">
				<?php foreach ( $services as $service ) : ?>
					<div class="cc-service-card">
						<?php if ( has_post_thumbnail( $service ) ) : ?>
							<div class="cc-service-card__media">
								<?php echo get_the_post_thumbnail( $service, 'medium', array( 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core-escaped image markup. ?>
							</div>
						<?php endif; ?>
						<div class="cc-service-card__body">
							<h3><?php echo esc_html( get_the_title( $service ) ); ?></h3>
							<p><?php echo esc_html( wp_trim_words( $service->post_content, 14 ) ); ?></p>
							<a class="cc-learn-more" href="<?php echo esc_url( get_permalink( $service ) ); ?>">
								<?php esc_html_e( 'Learn More', '6ft8-theme' ); ?> &rarr;
							</a>
						</div>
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
	<div style="max-width:1330px;margin:0 auto;">
		<?php if ( empty( $projects ) ) : ?>
			<p style="color:#fff;"><?php esc_html_e( 'Projects will appear here once they are published.', '6ft8-theme' ); ?></p>
		<?php else : ?>
			<div class="cc-project-row">
				<?php foreach ( $projects as $project ) : ?>
					<?php $cities = get_the_terms( $project, 'project_city' ); ?>
					<a class="cc-project-card" href="<?php echo esc_url( get_permalink( $project ) ); ?>">
						<?php if ( has_post_thumbnail( $project ) ) : ?>
							<div class="cc-project-card__img">
								<?php echo get_the_post_thumbnail( $project, 'large', array( 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_the_post_thumbnail() escapes its own output. ?>
							</div>
						<?php endif; ?>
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

/**
 * The meta_query every testimonial listing shares: only ever show ones with
 * cc_permission_granted = true (§11.5 — names/photos published only with
 * written permission; this is the actual gate, not just a UI checkbox).
 */
function cc_permission_granted_meta_query(): array {
	return array(
		array(
			'key'   => 'cc_permission_granted',
			'value' => '1',
		),
	);
}

/**
 * Renders one testimonial as a card: photo (featured image, falling back to
 * an initial-letter avatar), star rating, quote, and "Name, role/project"
 * citation. Shared by the homepage slider, single-service related
 * testimonials, the single-project client testimonial, and cc/testimonial-grid
 * — previously each of those four spots duplicated this with only the post
 * title/content, ignoring cc_rating/cc_client_role_project entirely.
 */
function cc_render_testimonial_card( WP_Post $testimonial ): string {
	$name         = get_the_title( $testimonial );
	$role_project = get_post_meta( $testimonial->ID, 'cc_client_role_project', true );
	$rating       = (int) get_post_meta( $testimonial->ID, 'cc_rating', true );
	$quote        = wp_trim_words( $testimonial->post_content, 40 );
	$photo_id     = get_post_thumbnail_id( $testimonial );

	ob_start();
	?>
	<div class="cc-testimonial">
		<?php if ( $photo_id ) : ?>
			<div class="cc-testimonial__avatar cc-testimonial__avatar--photo"><?php echo wp_get_attachment_image( $photo_id, 'thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() escapes its own output. ?></div>
		<?php else : ?>
			<div class="cc-testimonial__avatar"><?php echo esc_html( strtoupper( substr( $name, 0, 1 ) ) ); ?></div>
		<?php endif; ?>
		<div>
			<?php if ( $rating > 0 ) : ?>
				<div class="cc-testimonial__rating" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: rating out of 5 */ _n( '%d out of 5 stars', '%d out of 5 stars', $rating, '6ft8-theme' ), $rating ) ); ?>">
					<?php echo esc_html( str_repeat( '★', min( 5, $rating ) ) . str_repeat( '☆', max( 0, 5 - $rating ) ) ); ?>
				</div>
			<?php endif; ?>
			<span class="cc-testimonial__quote-mark">&ldquo;</span>
			<blockquote><?php echo esc_html( $quote ); ?></blockquote>
			<cite>
				<?php echo esc_html( $name ); ?><?php echo $role_project ? ', ' . esc_html( $role_project ) : ''; ?>
			</cite>
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Renders one Google review as a testimonial card. Text is shown in full and
 * unmodified, with the author's name linked to their Google profile and a
 * "Google review" label — the attribution Google's Places API policies
 * require for displaying reviews.
 */
function cc_render_google_review_card( array $review ): string {
	$name   = $review['author'];
	$rating = (int) $review['rating'];

	ob_start();
	?>
	<div class="cc-testimonial">
		<div class="cc-testimonial__avatar" aria-hidden="true"><?php echo esc_html( mb_strtoupper( mb_substr( $name, 0, 1 ) ) ); ?></div>
		<div>
			<?php if ( $rating > 0 ) : ?>
				<div class="cc-testimonial__rating">
					<span aria-hidden="true"><?php echo esc_html( str_repeat( '★', min( 5, $rating ) ) . str_repeat( '☆', max( 0, 5 - $rating ) ) ); ?></span>
					<span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %d: rating out of 5 */ __( '%d out of 5 stars', '6ft8-theme' ), $rating ) ); ?></span>
				</div>
			<?php endif; ?>
			<span class="cc-testimonial__quote-mark" aria-hidden="true">&ldquo;</span>
			<blockquote><?php echo nl2br( esc_html( $review['text'] ) ); ?></blockquote>
			<cite>
				<?php if ( $review['author_url'] ) : ?>
					<a href="<?php echo esc_url( $review['author_url'] ); ?>" rel="nofollow noopener" target="_blank"><?php echo esc_html( $name ); ?></a>
				<?php else : ?>
					<?php echo esc_html( $name ); ?>
				<?php endif; ?>
				<span class="cc-testimonial__source">
					<?php
					echo esc_html(
						$review['relative']
							/* translators: %s: relative date, e.g. "3 years ago" */
							? sprintf( __( 'Google review · %s', '6ft8-theme' ), $review['relative'] )
							: __( 'Google review', '6ft8-theme' )
					);
					?>
				</span>
			</cite>
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * "5.0 ★ from 5 Google reviews — Read all on Google" summary line, shown under
 * the carousel and the Testimonials page grid.
 */
function cc_render_google_reviews_summary( array $data ): string {
	if ( ! $data['url'] ) {
		return '';
	}
	$summary = $data['count'] > 0
		/* translators: 1: average rating, 2: number of reviews */
		? sprintf( _n( 'Rated %1$s out of 5 from %2$d Google review', 'Rated %1$s out of 5 from %2$d Google reviews', $data['count'], '6ft8-theme' ), number_format_i18n( $data['rating'], 1 ), $data['count'] )
		: '';

	return '<p class="cc-google-reviews__summary">' . ( $summary ? esc_html( $summary ) . ' &middot; ' : '' )
		. '<a class="cc-learn-more" href="' . esc_url( $data['url'] ) . '" rel="noopener" target="_blank">' . esc_html__( 'Read all reviews on Google', '6ft8-theme' ) . ' &rarr;</a></p>';
}

/**
 * Homepage testimonial carousel (§9.2 section 8): the three newest Google
 * reviews (CC_Google_Reviews, 6ft8-core). The track is a native CSS
 * scroll-snap row, so it is fully usable without JS (swipe/scroll/keyboard);
 * assets/js/interactions.js adds prev/next buttons and dots on top. No
 * autoplay: auto-advancing content needs a pause control (WCAG 2.2.2).
 */
function cc_render_testimonial(): string {
	$data = class_exists( 'CC_Google_Reviews' ) ? CC_Google_Reviews::get() : null;
	if ( ! $data || ! $data['reviews'] ) {
		return '';
	}

	$reviews = array_slice( $data['reviews'], 0, 3 );
	$count   = count( $reviews );

	ob_start();
	?>
	<div style="padding:0 clamp(1.25rem,4vw,3rem) clamp(3rem,6vw,5rem);max-width:960px;margin:0 auto;">
		<div class="cc-carousel" role="region" aria-roledescription="carousel" aria-label="<?php esc_attr_e( 'Client reviews from Google', '6ft8-theme' ); ?>">
			<div class="cc-carousel__track" tabindex="0">
				<?php foreach ( $reviews as $i => $review ) : ?>
					<div class="cc-carousel__slide" role="group" aria-roledescription="slide" aria-label="<?php echo esc_attr( sprintf( /* translators: 1: slide number, 2: total slides */ __( '%1$d of %2$d', '6ft8-theme' ), $i + 1, $count ) ); ?>">
						<?php echo cc_render_google_review_card( $review ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapes its own output. ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php echo cc_render_google_reviews_summary( $data ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapes its own output. ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Single service page body (§9.3): hero, overview, included items, related
 * projects/testimonials (via cc_find_service_type_term()), and FAQ. The
 * process-steps section is added as a sibling pattern block in
 * templates/single-service.html, not here, since it's generic/reused. The
 * final CTA is part of the global footer (parts/footer.html), not a
 * separate pattern.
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
				'meta_query'     => cc_permission_granted_meta_query(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- small CPT, no pagination concerns at this scale.
			)
		);
	}

	ob_start();
	?>
	<div class="cc-cta-banner">
		<div style="max-width:1330px;margin:0 auto;">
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
		<div class="cc-dark-section" style="background:var(--wp--preset--color--charcoal-darker);padding:clamp(3rem,6vw,5rem) clamp(1.25rem,4vw,3rem);">
			<div style="max-width:1330px;margin:0 auto;">
				<span class="cc-eyebrow"><?php esc_html_e( 'Related Work', '6ft8-theme' ); ?></span>
				<h2 style="color:#fff;font-size:clamp(1.5rem,4vw,2rem);margin:0 0 2rem;"><?php esc_html_e( 'Projects Like This One', '6ft8-theme' ); ?></h2>
				<div class="cc-project-row">
					<?php foreach ( $related_projects as $project ) : ?>
						<a class="cc-project-card" href="<?php echo esc_url( get_permalink( $project ) ); ?>">
							<?php if ( has_post_thumbnail( $project ) ) : ?>
								<div class="cc-project-card__img">
									<?php echo get_the_post_thumbnail( $project, 'large', array( 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_the_post_thumbnail() escapes its own output. ?>
								</div>
							<?php endif; ?>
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
				<?php echo cc_render_testimonial_card( $testimonial ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- cc_render_testimonial_card() escapes its own output. ?>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ( ! empty( $faq ) && is_array( $faq ) ) : ?>
		<div style="padding:0 clamp(1.25rem,4vw,3rem) clamp(3rem,6vw,5rem);max-width:720px;margin:0 auto;">
			<h2 style="font-size:1.5rem;"><?php esc_html_e( 'Frequently Asked Questions', '6ft8-theme' ); ?></h2>
			<div class="cc-faq">
				<?php foreach ( $faq as $i => $pair ) : ?>
					<details name="service-faq" <?php echo 0 === $i ? 'open' : ''; ?>>
						<summary><?php echo esc_html( $pair['question'] ?? '' ); ?></summary>
						<div class="cc-faq__body">
							<p class="cc-faq__answer"><?php echo esc_html( $pair['answer'] ?? '' ); ?></p>
						</div>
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

	$year             = get_post_meta( $project->ID, 'cc_completion_year', true );
	$size             = get_post_meta( $project->ID, 'cc_project_size', true );
	$duration         = get_post_meta( $project->ID, 'cc_duration', true );
	$challenge        = get_post_meta( $project->ID, 'cc_challenge', true );
	$solution         = get_post_meta( $project->ID, 'cc_solution', true );
	$result           = get_post_meta( $project->ID, 'cc_result', true );
	$testimonial_id   = (int) get_post_meta( $project->ID, 'cc_client_testimonial_id', true );
	$gallery_ids      = get_post_meta( $project->ID, 'cc_gallery', true );
	$gallery_ids      = is_array( $gallery_ids ) ? array_filter( array_map( 'absint', $gallery_ids ) ) : array();
	$before_after_raw = get_post_meta( $project->ID, 'cc_before_after_pairs', true );
	$before_after_raw = is_array( $before_after_raw ) ? $before_after_raw : array();

	$cities   = get_the_terms( $project, 'project_city' );
	$services = get_the_terms( $project, 'service_type' );

	$prev = get_previous_post();
	$next = get_next_post();

	ob_start();
	?>
	<div class="cc-cta-banner">
		<div style="max-width:1330px;margin:0 auto;">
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

	<?php if ( ! empty( $before_after_raw ) ) : ?>
		<div style="padding:clamp(3rem,6vw,5rem) clamp(1.25rem,4vw,3rem) 0;max-width:1330px;margin:0 auto;">
			<h2 style="font-size:1.3rem;margin:0 0 1.5rem;"><?php esc_html_e( 'Before &amp; After', '6ft8-theme' ); ?></h2>
			<div class="cc-gallery-grid">
				<?php foreach ( $before_after_raw as $pair ) : ?>
					<?php
					$before_id = absint( $pair['before_id'] ?? 0 );
					$after_id  = absint( $pair['after_id'] ?? 0 );
					if ( ! $before_id || ! $after_id ) {
						continue;
					}
					?>
					<div>
						<div class="cc-ba-slider">
							<div class="cc-ba-slider__after"><?php echo wp_get_attachment_image( $after_id, 'large' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() escapes its own output. ?></div>
							<div class="cc-ba-slider__before"><?php echo wp_get_attachment_image( $before_id, 'large' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
							<span class="cc-ba-slider__label cc-ba-slider__label--before"><?php esc_html_e( 'Before', '6ft8-theme' ); ?></span>
							<span class="cc-ba-slider__label cc-ba-slider__label--after"><?php esc_html_e( 'After', '6ft8-theme' ); ?></span>
							<div class="cc-ba-slider__handle"></div>
							<input type="range" class="cc-ba-slider__input" min="0" max="100" value="50" aria-label="<?php esc_attr_e( 'Before/after comparison slider', '6ft8-theme' ); ?>" />
						</div>
						<?php if ( ! empty( $pair['caption'] ) ) : ?>
							<p class="cc-ba-slider__caption"><?php echo esc_html( $pair['caption'] ); ?></p>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>

	<div style="padding:clamp(3rem,6vw,5rem) clamp(1.25rem,4vw,3rem);max-width:1330px;margin:0 auto;">
		<?php if ( empty( $gallery_ids ) ) : ?>
			<p style="color:var(--wp--preset--color--body-gray);font-size:0.85rem;">
				<?php esc_html_e( 'Project photos pending (§23.7).', '6ft8-theme' ); ?>
			</p>
		<?php else : ?>
			<h2 style="font-size:1.3rem;margin:0 0 1.5rem;"><?php esc_html_e( 'Gallery', '6ft8-theme' ); ?></h2>
			<div class="cc-gallery-grid" data-lightbox-gallery>
				<?php foreach ( $gallery_ids as $attachment_id ) : ?>
					<?php $full = wp_get_attachment_image_url( $attachment_id, 'large' ); ?>
					<?php if ( ! $full ) : ?>
						<?php continue; ?>
					<?php endif; ?>
					<?php $caption = get_the_title( $attachment_id ); ?>
					<button
						type="button"
						class="cc-lightbox-trigger"
						data-full="<?php echo esc_url( $full ); ?>"
						data-caption="<?php echo esc_attr( $caption ); ?>"
						aria-label="<?php echo esc_attr( sprintf( /* translators: %s: photo caption/title */ __( 'View larger photo: %s', '6ft8-theme' ), $caption ) ); ?>"
					>
						<?php echo wp_get_attachment_image( $attachment_id, 'medium' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() escapes its own output. An explicit aria-label above means this button has a reliable accessible name even if a future photo's alt text is ever empty. ?>
					</button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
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

	<?php
	$testimonial_post = $testimonial_id ? get_post( $testimonial_id ) : null;
	// Permission is checked here even though an editor explicitly picked
	// this testimonial — cc_permission_granted is the real publish gate
	// (§11.5), not just a listing filter; an editor could pick one before
	// permission is confirmed.
	$testimonial_allowed = $testimonial_post && get_post_meta( $testimonial_id, 'cc_permission_granted', true );
	?>
	<?php if ( $testimonial_allowed ) : ?>
		<div style="padding:0 clamp(1.25rem,4vw,3rem) clamp(3rem,6vw,5rem);max-width:960px;margin:0 auto;">
			<?php echo cc_render_testimonial_card( $testimonial_post ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- cc_render_testimonial_card() escapes its own output. ?>
		</div>
	<?php endif; ?>

	<?php if ( $prev || $next ) : ?>
		<div style="padding:0 clamp(1.25rem,4vw,3rem) clamp(3rem,6vw,5rem);max-width:1330px;margin:0 auto;display:flex;justify-content:space-between;gap:1rem;border-top:1px solid var(--wp--preset--color--border);padding-top:2rem;">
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

/**
 * Service archive grid (archive-service.html). Loops the global main query
 * rather than running a fresh one, so WordPress's own pagination (in case
 * the service count ever exceeds one page) keeps working untouched.
 */
function cc_render_service_archive_grid(): string {
	global $wp_query;

	ob_start();
	?>
	<div style="padding:0 clamp(1.25rem,4vw,3rem) clamp(3rem,6vw,5rem);max-width:1330px;margin:0 auto;">
		<?php if ( ! $wp_query->have_posts() ) : ?>
			<p><?php esc_html_e( 'Services will appear here once they are added in the dashboard.', '6ft8-theme' ); ?></p>
		<?php else : ?>
			<h2 class="screen-reader-text"><?php esc_html_e( 'Services', '6ft8-theme' ); ?></h2>
			<div class="cc-card-grid">
				<?php
				while ( $wp_query->have_posts() ) :
					$wp_query->the_post();
					?>
					<div class="cc-card">
						<span class="cc-card__icon"><?php echo cc_theme_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static, trusted icon markup. ?></span>
						<h3><?php the_title(); ?></h3>
						<p><?php echo esc_html( wp_trim_words( get_the_content(), 14 ) ); ?></p>
						<a class="cc-learn-more" href="<?php the_permalink(); ?>">
							<?php esc_html_e( 'Learn More', '6ft8-theme' ); ?> &rarr;
						</a>
					</div>
				<?php endwhile; ?>
			</div>
			<?php
			the_posts_pagination(
				array(
					'mid_size'  => 1,
					'prev_text' => __( '&larr; Previous', '6ft8-theme' ),
					'next_text' => __( 'Next &rarr;', '6ft8-theme' ),
				)
			);
			wp_reset_postdata();
			?>
		<?php endif; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Project archive grid + filters (§9.4). Filtering happens on the global
 * main query via pre_get_posts (inc/archive-filters.php); this just loops
 * it and renders the filter <select> dropdowns.
 */
function cc_render_project_archive_grid(): string {
	global $wp_query;

	$service_types = get_terms(
		array(
			'taxonomy'   => 'service_type',
			'hide_empty' => true,
		)
	);
	$project_types = get_terms(
		array(
			'taxonomy'   => 'project_type',
			'hide_empty' => true,
		)
	);
	$cities        = get_terms(
		array(
			'taxonomy'   => 'project_city',
			'hide_empty' => true,
		)
	);
	$years         = cc_get_distinct_project_years();

	$current = array(
		'service_type' => sanitize_title( wp_unslash( $_GET['service_type'] ?? '' ) ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET archive filter.
		'project_type' => sanitize_title( wp_unslash( $_GET['project_type'] ?? '' ) ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		'city'         => sanitize_title( wp_unslash( $_GET['city'] ?? '' ) ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		'year'         => absint( $_GET['year'] ?? 0 ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	);

	ob_start();
	?>
	<div style="padding:0 clamp(1.25rem,4vw,3rem) clamp(3rem,6vw,5rem);max-width:1330px;margin:0 auto;">
		<form method="get" class="cc-archive-filters">
			<?php if ( ! is_wp_error( $service_types ) && ! empty( $service_types ) ) : ?>
				<div class="cc-filter">
					<label class="cc-filter__label" for="cc-filter-service-type"><?php esc_html_e( 'Service', '6ft8-theme' ); ?></label>
				<select name="service_type" id="cc-filter-service-type" onchange="this.form.submit()">
					<option value=""><?php esc_html_e( 'All Services', '6ft8-theme' ); ?></option>
					<?php foreach ( $service_types as $term ) : ?>
						<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $current['service_type'], $term->slug ); ?>><?php echo esc_html( $term->name ); ?></option>
					<?php endforeach; ?>
				</select>
				</div>
			<?php endif; ?>

			<?php if ( ! is_wp_error( $project_types ) && ! empty( $project_types ) ) : ?>
				<div class="cc-filter">
					<label class="cc-filter__label" for="cc-filter-project-type"><?php esc_html_e( 'Project type', '6ft8-theme' ); ?></label>
				<select name="project_type" id="cc-filter-project-type" onchange="this.form.submit()">
					<option value=""><?php esc_html_e( 'All Project Types', '6ft8-theme' ); ?></option>
					<?php foreach ( $project_types as $term ) : ?>
						<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $current['project_type'], $term->slug ); ?>><?php echo esc_html( $term->name ); ?></option>
					<?php endforeach; ?>
				</select>
				</div>
			<?php endif; ?>

			<?php if ( ! is_wp_error( $cities ) && ! empty( $cities ) ) : ?>
				<div class="cc-filter">
					<label class="cc-filter__label" for="cc-filter-city"><?php esc_html_e( 'City', '6ft8-theme' ); ?></label>
				<select name="city" id="cc-filter-city" onchange="this.form.submit()">
					<option value=""><?php esc_html_e( 'All Cities', '6ft8-theme' ); ?></option>
					<?php foreach ( $cities as $term ) : ?>
						<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $current['city'], $term->slug ); ?>><?php echo esc_html( $term->name ); ?></option>
					<?php endforeach; ?>
				</select>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $years ) ) : ?>
				<div class="cc-filter">
					<label class="cc-filter__label" for="cc-filter-year"><?php esc_html_e( 'Year', '6ft8-theme' ); ?></label>
				<select name="year" id="cc-filter-year" onchange="this.form.submit()">
					<option value=""><?php esc_html_e( 'All Years', '6ft8-theme' ); ?></option>
					<?php foreach ( $years as $year ) : ?>
						<option value="<?php echo esc_attr( $year ); ?>" <?php selected( $current['year'], $year ); ?>><?php echo esc_html( $year ); ?></option>
					<?php endforeach; ?>
				</select>
				</div>
			<?php endif; ?>

			<div class="cc-archive-filters__actions">
				<noscript><button type="submit" class="cc-header__cta cc-header__cta--accent" style="border:none;cursor:pointer;"><?php esc_html_e( 'Filter', '6ft8-theme' ); ?></button></noscript>
				<?php if ( array_filter( $current ) ) : ?>
					<a class="cc-archive-filters__clear" href="<?php echo esc_url( get_post_type_archive_link( 'project' ) ); ?>"><span aria-hidden="true">&times;</span> <?php esc_html_e( 'Clear filters', '6ft8-theme' ); ?></a>
				<?php endif; ?>
			</div>
		</form>
		<p class="cc-archive-filters__count" role="status">
			<?php
			echo esc_html(
				sprintf(
					/* translators: %d: number of projects */
					_n( 'Showing %d project', 'Showing %d projects', (int) $wp_query->found_posts, '6ft8-theme' ),
					(int) $wp_query->found_posts
				)
			);
			?>
		</p>

		<?php if ( ! $wp_query->have_posts() ) : ?>
			<p><?php esc_html_e( 'No projects match those filters yet.', '6ft8-theme' ); ?></p>
		<?php else : ?>
			<h2 class="screen-reader-text"><?php esc_html_e( 'Projects', '6ft8-theme' ); ?></h2>
			<div class="cc-project-row">
				<?php
				while ( $wp_query->have_posts() ) :
					$wp_query->the_post();
					$project_cities = get_the_terms( get_the_ID(), 'project_city' );
					?>
					<a class="cc-project-card" href="<?php the_permalink(); ?>">
						<?php if ( has_post_thumbnail() ) : ?>
							<div class="cc-project-card__img">
								<?php the_post_thumbnail( 'large', array( 'alt' => '' ) ); ?>
							</div>
						<?php endif; ?>
						<div class="cc-project-card__body">
							<?php if ( ! empty( $project_cities ) && ! is_wp_error( $project_cities ) ) : ?>
								<span class="cc-project-card__tag"><?php echo esc_html( $project_cities[0]->name ); ?></span>
							<?php endif; ?>
							<h3><?php the_title(); ?></h3>
						</div>
					</a>
				<?php endwhile; ?>
			</div>
			<?php
			the_posts_pagination(
				array(
					'mid_size'  => 1,
					'prev_text' => __( '&larr; Previous', '6ft8-theme' ),
					'next_text' => __( 'Next &rarr;', '6ft8-theme' ),
				)
			);
			wp_reset_postdata();
			?>
		<?php endif; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Related posts (§9.7) for single-post.html: latest 3 other posts sharing a
 * category with the current post, falling back to latest-overall if the
 * current post has no category.
 */
function cc_render_related_posts(): string {
	$post_id    = get_the_ID();
	$categories = wp_get_post_categories( $post_id );

	$related = get_posts(
		array(
			'post_type'      => 'post',
			'posts_per_page' => 3,
			'post__not_in'   => array( $post_id ),
			'category__in'   => $categories,
		)
	);

	if ( empty( $related ) ) {
		$related = get_posts(
			array(
				'post_type'      => 'post',
				'posts_per_page' => 3,
				'post__not_in'   => array( $post_id ),
			)
		);
	}

	if ( empty( $related ) ) {
		return '';
	}

	ob_start();
	?>
	<div style="background:var(--wp--preset--color--off-white);padding:clamp(3rem,6vw,5rem) clamp(1.25rem,4vw,3rem);">
		<div style="max-width:1330px;margin:0 auto;">
			<span class="cc-eyebrow"><?php esc_html_e( 'Keep Reading', '6ft8-theme' ); ?></span>
			<h2 style="font-size:clamp(1.5rem,4vw,2rem);margin:0 0 2rem;"><?php esc_html_e( 'Related Posts', '6ft8-theme' ); ?></h2>
			<div class="cc-card-grid" style="border:none;background:transparent;">
				<?php foreach ( $related as $related_post ) : ?>
					<div class="cc-card" style="border:1px solid var(--wp--preset--color--border);background:var(--wp--preset--color--white);">
						<span style="font-size:0.8rem;color:var(--wp--preset--color--body-gray);"><?php echo esc_html( get_the_date( '', $related_post ) ); ?></span>
						<h3><?php echo esc_html( get_the_title( $related_post ) ); ?></h3>
						<a class="cc-learn-more" href="<?php echo esc_url( get_permalink( $related_post ) ); ?>">
							<?php esc_html_e( 'Read More', '6ft8-theme' ); ?> &rarr;
						</a>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Blog post hero (§9.7): title, categories, author, date, reading time.
 * Reading time is word-count / 200wpm, rounded up, minimum 1 minute.
 */
function cc_render_post_meta_header(): string {
	$post_id    = get_the_ID();
	$word_count = str_word_count( wp_strip_all_tags( get_the_content( null, false, $post_id ) ) );
	$minutes    = max( 1, (int) ceil( $word_count / 200 ) );
	$categories = get_the_category( $post_id );

	ob_start();
	?>
	<div class="cc-cta-banner">
		<div style="max-width:960px;margin:0 auto;">
			<?php if ( ! empty( $categories ) ) : ?>
				<span class="cc-eyebrow"><?php echo esc_html( $categories[0]->name ); ?></span>
			<?php endif; ?>
			<h1 style="color:#fff;font-size:clamp(2rem,4vw,3rem);margin:0 0 1rem;"><?php the_title(); ?></h1>
			<p style="color:var(--wp--preset--color--body-gray-light);font-size:0.9rem;">
				<?php echo esc_html( get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $post_id ) ) ); ?>
				&middot; <?php echo esc_html( get_the_date( '', $post_id ) ); ?>
				&middot;
				<?php
				/* translators: %d: reading time in minutes */
				echo esc_html( sprintf( _n( '%d min read', '%d min read', $minutes, '6ft8-theme' ), $minutes ) );
				?>
			</p>
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Careers archive grid (§9.8). Loops the global $wp_query like the other
 * archive grids (cc_filter_job_posting_archive_query() in
 * inc/archive-filters.php already scopes it to open postings only), so
 * WordPress's own pagination keeps working. Falls back to the "No openings"
 * state with a general application form when nothing is open.
 */
function cc_render_job_archive_grid(): string {
	global $wp_query;

	// $wp_query->have_posts() is consumed by the loop below (it returns false
	// once exhausted regardless of the original result count), so the "no
	// openings" decision at the bottom needs this captured up front.
	$has_postings = $wp_query->have_posts();

	ob_start();
	?>
	<div style="padding:0 clamp(1.25rem,4vw,3rem) clamp(3rem,6vw,5rem);max-width:1330px;margin:0 auto;">
		<?php if ( ! $has_postings ) : ?>
			<p><?php esc_html_e( 'There are no open positions right now, but we\'re always glad to hear from people who want to join the team. Send us a general application below.', '6ft8-theme' ); ?></p>
		<?php else : ?>
			<div class="cc-card-grid">
				<?php
				while ( $wp_query->have_posts() ) :
					$wp_query->the_post();
					$job_id   = get_the_ID();
					$location = get_post_meta( $job_id, 'cc_location', true );
					$summary  = get_post_meta( $job_id, 'cc_summary', true );
					$types    = get_the_terms( $job_id, 'job_type' );
					?>
					<div class="cc-card">
						<?php if ( ! empty( $types ) && ! is_wp_error( $types ) ) : ?>
							<span class="cc-card__icon"><?php echo cc_theme_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static, trusted icon markup. ?></span>
						<?php endif; ?>
						<h3><?php the_title(); ?></h3>
						<p style="color:var(--wp--preset--color--body-gray);font-size:0.85rem;">
							<?php
							$meta_bits = array_filter(
								array(
									( ! empty( $types ) && ! is_wp_error( $types ) ) ? $types[0]->name : '',
									$location,
								)
							);
							echo esc_html( implode( ' · ', $meta_bits ) );
							?>
						</p>
						<p><?php echo esc_html( $summary ? wp_trim_words( $summary, 20 ) : wp_trim_words( get_the_content(), 20 ) ); ?></p>
						<a class="cc-learn-more" href="<?php the_permalink(); ?>">
							<?php esc_html_e( 'View &amp; Apply', '6ft8-theme' ); ?> &rarr;
						</a>
					</div>
				<?php endwhile; ?>
			</div>
			<?php
			the_posts_pagination(
				array(
					'mid_size'  => 1,
					'prev_text' => __( '&larr; Previous', '6ft8-theme' ),
					'next_text' => __( 'Next &rarr;', '6ft8-theme' ),
				)
			);
			wp_reset_postdata();
			?>
		<?php endif; ?>
	</div>
	<?php if ( ! $has_postings ) : ?>
		<?php echo cc_render_job_application_form( 0, __( 'General Application', '6ft8-theme' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- cc_render_job_application_form() escapes its own output. ?>
	<?php endif; ?>
	<?php
	return (string) ob_get_clean();
}

/**
 * Job posting detail (§9.8): title, type/location/closing-date meta,
 * description/requirements (post content — no separate "requirements"
 * field exists in §14.3, so editors write both into the body), and the
 * application form pre-targeted at this posting.
 */
function cc_render_job_detail(): string {
	$job = get_queried_object();

	if ( ! ( $job instanceof WP_Post ) ) {
		return '';
	}

	$location     = get_post_meta( $job->ID, 'cc_location', true );
	$closing_date = get_post_meta( $job->ID, 'cc_closing_date', true );
	$is_active    = metadata_exists( 'post', $job->ID, 'cc_is_active' ) ? get_post_meta( $job->ID, 'cc_is_active', true ) : true;
	$types        = get_the_terms( $job, 'job_type' );

	ob_start();
	?>
	<div class="cc-cta-banner">
		<div style="max-width:1330px;margin:0 auto;">
			<span class="cc-eyebrow"><?php esc_html_e( 'Careers', '6ft8-theme' ); ?></span>
			<h1 style="color:#fff;font-size:clamp(2rem,4vw,3rem);margin:0 0 1.5rem;"><?php echo esc_html( get_the_title( $job ) ); ?></h1>
			<div style="display:flex;flex-wrap:wrap;gap:2rem;">
				<?php if ( ! empty( $types ) && ! is_wp_error( $types ) ) : ?>
					<div><span class="cc-stats-bar__label"><?php esc_html_e( 'Type', '6ft8-theme' ); ?></span><br /><?php echo esc_html( $types[0]->name ); ?></div>
				<?php endif; ?>
				<?php if ( $location ) : ?>
					<div><span class="cc-stats-bar__label"><?php esc_html_e( 'Location', '6ft8-theme' ); ?></span><br /><?php echo esc_html( $location ); ?></div>
				<?php endif; ?>
				<?php if ( $closing_date ) : ?>
					<div><span class="cc-stats-bar__label"><?php esc_html_e( 'Apply By', '6ft8-theme' ); ?></span><br /><?php echo esc_html( mysql2date( 'F j, Y', $closing_date ) ); ?></div>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<div style="padding:clamp(3rem,6vw,5rem) clamp(1.25rem,4vw,3rem) 0;max-width:800px;margin:0 auto;">
		<?php the_content(); ?>
	</div>

	<?php if ( $is_active ) : ?>
		<?php echo cc_render_job_application_form( $job->ID, __( 'Apply for This Position', '6ft8-theme' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- cc_render_job_application_form() escapes its own output. ?>
	<?php else : ?>
		<div style="padding:clamp(3rem,6vw,5rem) clamp(1.25rem,4vw,3rem);max-width:800px;margin:0 auto;">
			<p style="color:var(--wp--preset--color--body-gray);"><?php esc_html_e( 'This position is no longer accepting applications.', '6ft8-theme' ); ?></p>
		</div>
	<?php endif; ?>
	<?php
	return (string) ob_get_clean();
}

/**
 * Shared application-form markup for both cc_render_job_detail() (a
 * specific posting, $job_posting_id > 0) and cc_render_job_archive_grid()'s
 * "no openings" state (a general application, $job_posting_id = 0). Submits
 * to POST /wp-json/cc/v1/applications via assets/js/forms.js — the same
 * generic handler the quote/contact forms use.
 */
function cc_render_job_application_form( int $job_posting_id, string $heading ): string {
	ob_start();
	?>
	<div class="cc-form-section">
		<h2 style="text-align:center;margin:0 0 1.5rem;"><?php echo esc_html( $heading ); ?></h2>
		<div class="cc-form-wrap" data-cc-form-type="application" data-cc-endpoint="<?php echo esc_url( rest_url( 'cc/v1/applications' ) ); ?>">
			<form class="cc-form" novalidate enctype="multipart/form-data">
				<input type="hidden" name="jobPostingId" value="<?php echo esc_attr( $job_posting_id ); ?>" />
				<input type="hidden" name="pageUrl" class="cc-form__page-url" value="" />
				<input type="hidden" name="utm_source" class="cc-form__utm-source" value="" />
				<input type="hidden" name="utm_medium" class="cc-form__utm-medium" value="" />
				<input type="hidden" name="utm_campaign" class="cc-form__utm-campaign" value="" />

				<div class="cc-field cc-honeypot" aria-hidden="true">
					<label for="cc_application_company_<?php echo esc_attr( $job_posting_id ); ?>">Company</label>
					<input type="text" id="cc_application_company_<?php echo esc_attr( $job_posting_id ); ?>" name="honeypot" tabindex="-1" autocomplete="off" />
				</div>

				<div class="cc-field">
					<label for="cc_application_name_<?php echo esc_attr( $job_posting_id ); ?>">Full name <span class="cc-required">*</span></label>
					<input type="text" id="cc_application_name_<?php echo esc_attr( $job_posting_id ); ?>" name="fullName" required maxlength="120" />
					<p class="cc-field__error" data-field="fullName"></p>
				</div>

				<div class="cc-field-row">
					<div class="cc-field">
						<label for="cc_application_email_<?php echo esc_attr( $job_posting_id ); ?>">Email <span class="cc-required">*</span></label>
						<input type="email" id="cc_application_email_<?php echo esc_attr( $job_posting_id ); ?>" name="email" required maxlength="255" />
						<p class="cc-field__error" data-field="email"></p>
					</div>
					<div class="cc-field">
						<label for="cc_application_phone_<?php echo esc_attr( $job_posting_id ); ?>">Phone <span class="cc-required">*</span></label>
						<input type="tel" id="cc_application_phone_<?php echo esc_attr( $job_posting_id ); ?>" name="phone" required maxlength="20" />
						<p class="cc-field__error" data-field="phone"></p>
					</div>
				</div>

				<div class="cc-field">
					<label for="cc_application_resume_<?php echo esc_attr( $job_posting_id ); ?>">Resume (optional &mdash; PDF, DOC or DOCX, up to 10&nbsp;MB)</label>
					<input type="file" id="cc_application_resume_<?php echo esc_attr( $job_posting_id ); ?>" name="files[]" accept=".pdf,.doc,.docx" />
				</div>

				<div class="cc-field">
					<label for="cc_application_message_<?php echo esc_attr( $job_posting_id ); ?>">Message</label>
					<textarea id="cc_application_message_<?php echo esc_attr( $job_posting_id ); ?>" name="message" maxlength="2000" rows="5" placeholder="<?php esc_attr_e( 'Tell us a bit about yourself and why you\'re a good fit.', '6ft8-theme' ); ?>"></textarea>
					<p class="cc-field__error" data-field="message"></p>
				</div>

				<div class="cc-field cc-field--checkbox">
					<label>
						<input type="checkbox" name="consent" value="1" required />
						I consent to be contacted about this application. See our <a href="/privacy-policy/">Privacy Policy</a>. <span class="cc-required">*</span>
					</label>
					<p class="cc-field__error" data-field="consent"></p>
				</div>

				<p class="cc-form__banner" role="alert" hidden></p>

				<button type="submit" class="cc-header__cta cc-header__cta--accent" style="border:none;cursor:pointer;">
					<?php esc_html_e( 'Submit Application', '6ft8-theme' ); ?>
				</button>
			</form>

			<div class="cc-form__success" hidden></div>
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Team grid (§9.5 — About page "Team" section): photo, name, role, short
 * bio, ordered by cc_display_order then title. team_member has no single
 * page (§14.1), so this is the only place team content is ever shown.
 */
function cc_render_team_grid(): string {
	$members = get_posts(
		array(
			'post_type'      => 'team_member',
			'posts_per_page' => -1,
			'meta_key'       => 'cc_display_order', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- small CPT, no pagination concerns at this scale.
			'orderby'        => array(
				'meta_value_num' => 'ASC',
				'title'          => 'ASC',
			),
		)
	);

	ob_start();
	?>
	<div style="padding:0 clamp(1.25rem,4vw,3rem) clamp(3rem,6vw,5rem);max-width:1330px;margin:0 auto;">
		<?php if ( empty( $members ) ) : ?>
			<p><?php esc_html_e( 'Team bios will appear here once they are added in the dashboard.', '6ft8-theme' ); ?></p>
		<?php else : ?>
			<div class="cc-card-grid">
				<?php foreach ( $members as $member ) : ?>
					<?php
					$role_title = get_post_meta( $member->ID, 'cc_role_title', true );
					$bio        = get_post_meta( $member->ID, 'cc_bio', true );
					$photo_id   = get_post_thumbnail_id( $member );
					?>
					<div class="cc-card">
						<?php if ( $photo_id ) : ?>
							<div class="cc-card__photo">
								<?php echo wp_get_attachment_image( $photo_id, 'medium', false, array( 'style' => 'width:100%;height:auto;aspect-ratio:1/1;object-fit:cover;' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() escapes its own output. ?>
							</div>
						<?php endif; ?>
						<h3><?php echo esc_html( get_the_title( $member ) ); ?></h3>
						<?php if ( $role_title ) : ?>
							<p style="color:var(--wp--preset--color--accent);font-weight:700;margin:0;"><?php echo esc_html( $role_title ); ?></p>
						<?php endif; ?>
						<?php if ( $bio ) : ?>
							<p><?php echo esc_html( $bio ); ?></p>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Full testimonial list (§9.6 Testimonials page): every Google review
 * (CC_Google_Reviews, 6ft8-core), newest first.
 */
function cc_render_testimonial_grid(): string {
	$data = class_exists( 'CC_Google_Reviews' ) ? CC_Google_Reviews::get() : null;

	ob_start();
	?>
	<div style="padding:0 clamp(1.25rem,4vw,3rem) clamp(3rem,6vw,5rem);max-width:960px;margin:0 auto;display:grid;gap:1.5rem;">
		<?php if ( ! $data || ! $data['reviews'] ) : ?>
			<p><?php esc_html_e( 'Our reviews are temporarily unavailable — please check back soon.', '6ft8-theme' ); ?></p>
		<?php else : ?>
			<?php foreach ( $data['reviews'] as $review ) : ?>
				<?php echo cc_render_google_review_card( $review ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapes its own output. ?>
			<?php endforeach; ?>
			<?php echo cc_render_google_reviews_summary( $data ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapes its own output. ?>
		<?php endif; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}
