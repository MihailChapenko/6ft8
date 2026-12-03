<?php
/**
 * Applicant confirmation email body (§9.8, §12.1). Plain text, same
 * convention as client-confirmation.php.
 *
 * Expected variables (extracted by the caller before including this file):
 *
 * @var string $name
 * @var string $company_name
 * @var string $position
 * @var string $phone
 * @var string $website
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php
/* translators: %s: applicant's name */
printf( esc_html__( 'Hi %s,', '6ft8-core' ), esc_html( $name ) );
?>

<?php
/* translators: %1$s: company name, %2$s: position applied for */
printf( esc_html__( 'Thank you for applying to %1$s for %2$s.', '6ft8-core' ), esc_html( $company_name ), esc_html( $position ) );
?>

<?php esc_html_e( 'We received your application and our hiring team will review it. If your experience is a good fit, we will reach out to schedule a conversation.', '6ft8-core' ); ?>

<?php
/* translators: %s: phone number */
printf( esc_html__( 'If you have any questions in the meantime, call us at %s.', '6ft8-core' ), esc_html( $phone ) );
?>

<?php
// A closing PHP tag swallows exactly one trailing newline — see
// staff-new-lead.php's "Description:" line for why these stay in one block.
echo esc_html( $company_name ) . "\n";
echo esc_html( $website );

