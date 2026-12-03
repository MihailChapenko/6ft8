<?php
/**
 * Unactioned-lead reminder email body (§11.3: leads with status = new after
 * 24 hours). Plain text, same convention as the other templates — see
 * CLAUDE.md for why label lines and their content must share one <?php ?>
 * block with an explicit "\n".
 *
 * Expected variables (extracted by the caller before including this file):
 *
 * @var string $name
 * @var string $lead_type
 * @var string $email
 * @var string $phone
 * @var string $created_at
 * @var string $admin_lead_url
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php
esc_html_e( 'The following lead has not been actioned within 24 hours:', '6ft8-core' );
echo "\n\n";
/* translators: %s: visitor's name */
printf( esc_html__( "Name: %s\n", '6ft8-core' ), esc_html( $name ) );
/* translators: %s: lead type (quote/contact/job application) */
printf( esc_html__( "Type: %s\n", '6ft8-core' ), esc_html( $lead_type ) );
/* translators: %s: email address */
printf( esc_html__( "Email: %s\n", '6ft8-core' ), esc_html( $email ) );
/* translators: %s: phone number */
printf( esc_html__( "Phone: %s\n", '6ft8-core' ), esc_html( $phone ) );
/* translators: %s: date/time received */
printf( esc_html__( "Received: %s\n", '6ft8-core' ), esc_html( $created_at ) );
?>

<?php
/* translators: %s: admin dashboard URL */
printf( esc_html__( 'Open in dashboard: %s', '6ft8-core' ), esc_url( $admin_lead_url ) );
