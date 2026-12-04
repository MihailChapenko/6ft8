<?php
/**
 * Staff notification email body (§12.2). Renders plain text — wrap with
 * nl2br() or swap to an HTML layout once Phase 3 wires this up via wp_mail().
 * The subject line ("New [residential/commercial] quote request - [Name]
 * ([City])") is built by the caller, not this template.
 *
 * Expected variables (extracted by the caller before including this file):
 *
 * @var string $name
 * @var string $phone
 * @var string $email
 * @var string $service
 * @var string $location
 * @var string $budget
 * @var string $timeframe
 * @var string $source
 * @var string $description
 * @var int    $attachment_count
 * @var string $admin_lead_url
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php
/* translators: %s: visitor's name */
printf( esc_html__( "Name: %s\n", '6ft8-core' ), esc_html( $name ) );
/* translators: %s: phone number */
printf( esc_html__( "Phone: %s\n", '6ft8-core' ), esc_html( $phone ) );
/* translators: %s: email address */
printf( esc_html__( "Email: %s\n", '6ft8-core' ), esc_html( $email ) );
if ( $service ) {
	/* translators: %s: service name */
	printf( esc_html__( "Service: %s\n", '6ft8-core' ), esc_html( $service ) );
}
/* translators: %s: project location */
printf( esc_html__( "Location: %s\n", '6ft8-core' ), esc_html( $location ) );
if ( $budget ) {
	/* translators: %s: budget range */
	printf( esc_html__( "Budget: %s\n", '6ft8-core' ), esc_html( $budget ) );
}
/* translators: %s: start timeframe */
printf( esc_html__( "Start: %s\n", '6ft8-core' ), esc_html( $timeframe ) );
/* translators: %s: referral source */
printf( esc_html__( "Source: %s\n", '6ft8-core' ), esc_html( $source ) );
?>

<?php
// A closing PHP tag swallows exactly one trailing newline, so a bare echo
// here followed by another PHP block on the next line would run
// "Description:" straight into $description with no separator — the \n
// must be explicit.
echo esc_html__( "Description:\n", '6ft8-core' );
echo esc_html( $description );
?>

<?php
/* translators: %d: number of attached files */
printf( esc_html__( "Attachments: %d files\n", '6ft8-core' ), (int) $attachment_count );
?>

<?php
/* translators: %s: admin dashboard URL */
printf( esc_html__( 'Open in dashboard: %s', '6ft8-core' ), esc_url( $admin_lead_url ) );
