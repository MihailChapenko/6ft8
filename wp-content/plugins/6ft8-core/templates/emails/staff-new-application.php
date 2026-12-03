<?php
/**
 * Staff notification email body for job applications (§9.8, §12.2). Plain
 * text, same convention as staff-new-lead.php (each printf() format string
 * ends in \n explicitly — see CLAUDE.md for why that matters here).
 *
 * Expected variables (extracted by the caller before including this file):
 *
 * @var string $name
 * @var string $phone
 * @var string $email
 * @var string $position
 * @var string $message
 * @var int    $attachment_count
 * @var string $admin_lead_url
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php
/* translators: %s: applicant's name */
printf( esc_html__( "Name: %s\n", '6ft8-core' ), esc_html( $name ) );
/* translators: %s: phone number */
printf( esc_html__( "Phone: %s\n", '6ft8-core' ), esc_html( $phone ) );
/* translators: %s: email address */
printf( esc_html__( "Email: %s\n", '6ft8-core' ), esc_html( $email ) );
/* translators: %s: job posting title */
printf( esc_html__( "Position: %s\n", '6ft8-core' ), esc_html( $position ) );
?>

<?php
// A closing PHP tag swallows exactly one trailing newline, so a bare echo
// here followed by another PHP block on the next line would run "Message:"
// straight into $message with no separator — the \n must be explicit.
echo esc_html__( "Message:\n", '6ft8-core' );
echo esc_html( $message );
?>

<?php
/* translators: %d: number of attached files */
printf( esc_html__( "Attachments: %d files\n", '6ft8-core' ), (int) $attachment_count );
?>

<?php
/* translators: %s: admin dashboard URL */
printf( esc_html__( 'Open in dashboard: %s', '6ft8-core' ), esc_url( $admin_lead_url ) );
