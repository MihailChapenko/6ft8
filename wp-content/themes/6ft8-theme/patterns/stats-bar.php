<?php
/**
 * Trust bar (§9.2 section 3). Spec asks for several trust signals (years,
 * projects, licences/insurance, safety record) rather than the single big
 * stat in the reference screenshots, so this uses a 4-up row instead.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'title'      => __( 'Stats Bar', '6ft8-theme' ),
	'categories' => array( '6ft8' ),
	'content'    => '<!-- wp:html -->
<div class="cc-stats-bar">
	<div>
		<div class="cc-stats-bar__figure">[15]+</div>
		<div class="cc-stats-bar__label">Years in Business</div>
	</div>
	<div>
		<div class="cc-stats-bar__figure">[250]+</div>
		<div class="cc-stats-bar__label">Projects Completed</div>
	</div>
	<div>
		<div class="cc-stats-bar__figure">100%</div>
		<div class="cc-stats-bar__label">Licensed &amp; Insured</div>
	</div>
	<div>
		<div class="cc-stats-bar__figure">COR</div>
		<div class="cc-stats-bar__label">Certified Safety Program</div>
	</div>
</div>
<!-- /wp:html -->',
);
