<?php
/**
 * Company settings and lead routing configuration (§13.4, §11.1).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CC_Settings {

	public const OPTION_COMPANY   = 'cc_core_company_info';
	public const OPTION_ROUTING   = 'cc_core_routing_table';
	public const OPTION_RETENTION = 'cc_core_retention_policy';
	public const OPTION_MAPS_KEY  = 'cc_core_maps_api_key';
	public const OPTION_GA4_ID    = 'cc_core_ga4_measurement_id';

	private static ?CC_Settings $instance = null;

	public static function instance(): CC_Settings {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
	}

	public function register_settings(): void {
		register_setting(
			'cc_core',
			self::OPTION_COMPANY,
			array(
				'type'              => 'object',
				'default'           => array(),
				'sanitize_callback' => array( __CLASS__, 'sanitize_company' ),
				'show_in_rest'      => false,
			)
		);
		register_setting(
			'cc_core',
			self::OPTION_ROUTING,
			array(
				'type'              => 'object',
				'default'           => array(),
				'sanitize_callback' => array( __CLASS__, 'sanitize_routing' ),
				'show_in_rest'      => false,
			)
		);
		register_setting(
			'cc_core',
			self::OPTION_RETENTION,
			array(
				'type'              => 'object',
				'default'           => array(),
				'sanitize_callback' => array( __CLASS__, 'sanitize_retention' ),
				'show_in_rest'      => false,
			)
		);
		register_setting(
			'cc_core',
			self::OPTION_MAPS_KEY,
			array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
				'show_in_rest'      => false,
			)
		);
		register_setting(
			'cc_core',
			self::OPTION_GA4_ID,
			array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
				'show_in_rest'      => false,
			)
		);
	}

	public static function sanitize_company( $value ): array {
		$value = (array) $value;

		return array(
			'phone'   => sanitize_text_field( $value['phone'] ?? '' ),
			'email'   => sanitize_email( $value['email'] ?? '' ),
			'address' => sanitize_textarea_field( $value['address'] ?? '' ),
			'licence' => sanitize_text_field( $value['licence'] ?? '' ),
		);
	}

	public static function sanitize_routing( $value ): array {
		$value   = (array) $value;
		$routing = array();

		foreach ( array( 'residential', 'commercial', 'contact', 'job_application' ) as $key ) {
			$email = sanitize_email( $value[ $key ] ?? '' );
			if ( is_email( $email ) ) {
				$routing[ $key ] = $email;
			}
		}

		return $routing;
	}

	public static function sanitize_retention( $value ): array {
		$value = (array) $value;

		return array(
			'spam_days'             => max( 1, absint( $value['spam_days'] ?? 30 ) ),
			'lead_anonymize_months' => max( 1, absint( $value['lead_anonymize_months'] ?? 24 ) ),
			'attachment_months'     => max( 1, absint( $value['attachment_months'] ?? 12 ) ),
		);
	}

	public function register_menu(): void {
		add_submenu_page(
			'cc-leads',
			__( 'Settings', '6ft8-core' ),
			__( 'Settings', '6ft8-core' ),
			'manage_options',
			'cc-core-settings',
			array( $this, 'render_settings_page' )
		);
	}

	public function render_settings_page(): void {
		$company   = wp_parse_args(
			get_option( self::OPTION_COMPANY, array() ),
			array(
				'phone'   => '',
				'email'   => '',
				'address' => '',
				'licence' => '',
			)
		);
		$routing   = wp_parse_args(
			get_option( self::OPTION_ROUTING, array() ),
			array(
				'residential'     => '',
				'commercial'      => '',
				'contact'         => '',
				'job_application' => '',
			)
		);
		$retention = wp_parse_args(
			get_option( self::OPTION_RETENTION, array() ),
			array(
				'spam_days'             => 30,
				'lead_anonymize_months' => 24,
				'attachment_months'     => 12,
			)
		);
		?>
		<div class="wrap">
			<h1><?php esc_html_e( '6ft8 Core Settings', '6ft8-core' ); ?></h1>
			<?php settings_errors(); ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'cc_core' ); ?>

				<h2><?php esc_html_e( 'Integrations', '6ft8-core' ); ?></h2>
				<table class="form-table">
					<tr>
						<th><label for="cc_maps_api_key"><?php esc_html_e( 'Google Maps API Key', '6ft8-core' ); ?></label></th>
						<td>
							<input type="text" id="cc_maps_api_key" name="<?php echo esc_attr( self::OPTION_MAPS_KEY ); ?>" value="<?php echo esc_attr( get_option( self::OPTION_MAPS_KEY, '' ) ); ?>" class="regular-text" />
							<p class="description"><?php esc_html_e( 'Used for the Maps Embed API on the Contact page and homepage service-area map. Leave blank to fall back to a plain "Open in Maps" link card.', '6ft8-core' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><label for="cc_ga4_measurement_id"><?php esc_html_e( 'GA4 Measurement ID', '6ft8-core' ); ?></label></th>
						<td>
							<input type="text" id="cc_ga4_measurement_id" name="<?php echo esc_attr( self::OPTION_GA4_ID ); ?>" value="<?php echo esc_attr( get_option( self::OPTION_GA4_ID, '' ) ); ?>" class="regular-text" placeholder="G-XXXXXXXXXX" />
							<p class="description"><?php esc_html_e( 'Leave blank to load no analytics at all. Even when set, the tag only loads after a visitor has given cookie consent (§19) — there is no consent banner yet, so analytics stays inactive until Phase 6 adds one.', '6ft8-core' ); ?></p>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Company Info', '6ft8-core' ); ?></h2>
				<table class="form-table">
					<tr>
						<th><label for="cc_company_phone"><?php esc_html_e( 'Phone', '6ft8-core' ); ?></label></th>
						<td><input type="text" id="cc_company_phone" name="<?php echo esc_attr( self::OPTION_COMPANY ); ?>[phone]" value="<?php echo esc_attr( $company['phone'] ); ?>" class="regular-text" /></td>
					</tr>
					<tr>
						<th><label for="cc_company_email"><?php esc_html_e( 'Email', '6ft8-core' ); ?></label></th>
						<td><input type="email" id="cc_company_email" name="<?php echo esc_attr( self::OPTION_COMPANY ); ?>[email]" value="<?php echo esc_attr( $company['email'] ); ?>" class="regular-text" /></td>
					</tr>
					<tr>
						<th><label for="cc_company_address"><?php esc_html_e( 'Address', '6ft8-core' ); ?></label></th>
						<td><textarea id="cc_company_address" name="<?php echo esc_attr( self::OPTION_COMPANY ); ?>[address]" class="regular-text" rows="2"><?php echo esc_textarea( $company['address'] ); ?></textarea></td>
					</tr>
					<tr>
						<th><label for="cc_company_licence"><?php esc_html_e( 'Licence Number', '6ft8-core' ); ?></label></th>
						<td><input type="text" id="cc_company_licence" name="<?php echo esc_attr( self::OPTION_COMPANY ); ?>[licence]" value="<?php echo esc_attr( $company['licence'] ); ?>" class="regular-text" /></td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Lead Routing (§11.1)', '6ft8-core' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Leave blank to fall back to the site admin email.', '6ft8-core' ); ?></p>
				<table class="form-table">
					<?php
					foreach ( array(
						'residential'     => __( 'Residential quotes', '6ft8-core' ),
						'commercial'      => __( 'Commercial quotes', '6ft8-core' ),
						'contact'         => __( 'Contact messages', '6ft8-core' ),
						'job_application' => __( 'Job applications', '6ft8-core' ),
					) as $key => $label ) :
						?>
						<tr>
							<th><label for="cc_routing_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
							<td><input type="email" id="cc_routing_<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( self::OPTION_ROUTING ); ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $routing[ $key ] ); ?>" class="regular-text" /></td>
						</tr>
					<?php endforeach; ?>
				</table>

				<h2><?php esc_html_e( 'Data Retention (§19)', '6ft8-core' ); ?></h2>
				<table class="form-table">
					<tr>
						<th><label for="cc_retention_spam"><?php esc_html_e( 'Spam kept for (days)', '6ft8-core' ); ?></label></th>
						<td><input type="number" id="cc_retention_spam" name="<?php echo esc_attr( self::OPTION_RETENTION ); ?>[spam_days]" value="<?php echo esc_attr( $retention['spam_days'] ); ?>" min="1" class="small-text" /></td>
					</tr>
					<tr>
						<th><label for="cc_retention_anonymize"><?php esc_html_e( 'Anonymize lost/archived leads after (months)', '6ft8-core' ); ?></label></th>
						<td><input type="number" id="cc_retention_anonymize" name="<?php echo esc_attr( self::OPTION_RETENTION ); ?>[lead_anonymize_months]" value="<?php echo esc_attr( $retention['lead_anonymize_months'] ); ?>" min="1" class="small-text" /></td>
					</tr>
					<tr>
						<th><label for="cc_retention_attachments"><?php esc_html_e( 'Delete attachments after (months, unless won)', '6ft8-core' ); ?></label></th>
						<td><input type="number" id="cc_retention_attachments" name="<?php echo esc_attr( self::OPTION_RETENTION ); ?>[attachment_months]" value="<?php echo esc_attr( $retention['attachment_months'] ); ?>" min="1" class="small-text" /></td>
					</tr>
				</table>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
