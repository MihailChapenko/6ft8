<?php
/**
 * Business hours (Mon–Fri 7:00am–7:00pm, Sat 9:00am–5:00pm, Sun closed) in Rank Math Local SEO (drives the
 * openingHoursSpecification in the homepage's LocalBusiness JSON-LD).
 */
$titles = get_option( 'rank-math-options-titles' );
$titles['opening_hours'] = array();
foreach ( array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday' ) as $day ) {
	$titles['opening_hours'][] = array( 'day' => $day, 'time' => '07:00-19:00' );
}
$titles['opening_hours'][] = array( 'day' => 'Saturday', 'time' => '09:00-17:00' );
update_option( 'rank-math-options-titles', $titles );
WP_CLI::success( 'Rank Math opening hours: Mon-Fri 07:00-19:00, Sat 09:00-17:00.' );
