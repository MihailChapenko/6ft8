<?php
/**
 * Rebuilds the Contact page (ID 21) for templates/page-contact.html: hero
 * banner, then the contact-form and contact-info patterns side by side in a
 * 1330px grid, then the full-width contact-map pattern.
 */
$content = <<<'HTML'
<!-- wp:html -->
<div class="cc-cta-banner">
	<div class="cc-container">
		<span class="cc-eyebrow">Contact</span>
		<h1 style="color:#fff;font-size:clamp(2rem,4vw,3rem);margin:0 0 1rem;">Get In Touch</h1>
		<p class="cc-lead">Planning a renovation, a carpentry job or work on a heritage home? Send us a message, call or email &mdash; we are happy to hear from you.</p>
	</div>
</div>
<!-- /wp:html -->

<!-- wp:group {"tagName":"section","className":"cc-section","layout":{"type":"default"}} -->
<section class="wp-block-group cc-section"><!-- wp:group {"className":"cc-container cc-contact-grid","layout":{"type":"default"}} -->
<div class="wp-block-group cc-container cc-contact-grid"><!-- wp:pattern {"slug":"6ft8-theme/contact-form"} /-->

<!-- wp:pattern {"slug":"6ft8-theme/contact-info"} /--></div>
<!-- /wp:group --></section>
<!-- /wp:group -->

<!-- wp:pattern {"slug":"6ft8-theme/contact-map"} /-->
HTML;

wp_update_post( array( 'ID' => 21, 'post_content' => $content ) );
WP_CLI::success( 'Contact page rebuilt (previous version kept as a revision).' );
