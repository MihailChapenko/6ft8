<?php
/**
 * Client confirmation email body (§12.1). Renders plain text — wrap with
 * nl2br() or swap to an HTML layout once Phase 3 wires this up via wp_mail().
 *
 * Expected variables (extracted by the caller before including this file):
 *
 * @var string $name
 * @var string $company_name
 * @var string $service
 * @var string $service_name Empty when the lead named no service.
 * @var string $city
 * @var string $timeframe
 * @var string $phone
 * @var string $licence_number
 * @var string $address
 * @var string $website
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php
/* translators: %s: visitor's name */
printf( esc_html__( 'Hi %s,', '6ft8-core' ), esc_html( $name ) );
?>

<?php
/* translators: %1$s: company name, %2$s: service, %3$s: city */
printf( esc_html__( 'Thank you for contacting %1$s. We received your request for %2$s in %3$s.', '6ft8-core' ), esc_html( $company_name ), esc_html( $service ), esc_html( $city ) );
?>

<?php esc_html_e( 'A member of our team will contact you within 1 business day to discuss your project.', '6ft8-core' ); ?>

<?php
// A closing PHP tag swallows exactly one trailing newline, so this line and
// the printf() calls below are kept in one block with an explicit \n — see
// staff-new-lead.php's "Description:" line for the same fix.
echo esc_html__( "Summary of your request:\n", '6ft8-core' );
if ( $service_name ) {
	/* translators: %s: service name */
	printf( esc_html__( "Service: %s\n", '6ft8-core' ), esc_html( $service_name ) );
}
/* translators: %s: city */
printf( esc_html__( "Location: %s\n", '6ft8-core' ), esc_html( $city ) );
/* translators: %s: desired start timeframe */
printf( esc_html__( "Timeframe: %s\n", '6ft8-core' ), esc_html( $timeframe ) );
?>

<?php
/* translators: %s: phone number */
printf( esc_html__( 'If your request is urgent, call us at %s.', '6ft8-core' ), esc_html( $phone ) );
?>

<?php
echo esc_html( $company_name ) . "\n";
echo esc_html( $licence_number ) . ' | ' . esc_html( $address ) . ' | ' . esc_html( $website );

