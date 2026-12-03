<?php
/**
 * Weekly leads summary email body (§18.2/§18.3 — Monday 8:00 local). Plain
 * text, same convention as the other templates.
 *
 * Expected variables (extracted by the caller before including this file):
 *
 * @var int    $total
 * @var string $by_type_lines   Pre-formatted "Label: N" lines, one per line.
 * @var string $by_status_lines Pre-formatted "Label: N" lines, one per line.
 * @var string $admin_url
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php
/* translators: %d: total number of leads received in the last 7 days */
printf( esc_html__( "%d new leads in the last 7 days.\n", '6ft8-core' ), (int) $total );
?>

<?php
esc_html_e( 'By type:', '6ft8-core' );
echo "\n" . esc_html( $by_type_lines );
?>

<?php
esc_html_e( 'By status:', '6ft8-core' );
echo "\n" . esc_html( $by_status_lines );
?>

<?php
/* translators: %s: admin leads dashboard URL */
printf( esc_html__( 'View all leads: %s', '6ft8-core' ), esc_url( $admin_url ) );
