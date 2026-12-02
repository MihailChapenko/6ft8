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
	}
);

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
