<?php
/**
 * Security hardening (§23.11): disables XML-RPC, adds baseline security
 * response headers, and rate-limits login attempts by IP.
 *
 * No Content-Security-Policy header is added despite §23.11 listing CSP
 * "where feasible" — every pattern file in the theme relies on inline
 * `style="..."` attributes throughout, so a CSP without a broad
 * `style-src 'unsafe-inline'` exception would break the entire site's
 * visual design. Adding a real CSP would mean migrating those inline
 * styles to classes first, which is a separate, larger piece of work.
 *
 * Login-attempt tracking reuses the "never store raw IP addresses, only a
 * salted hash" rule (§19, §11.4) that lead rate-limiting already follows —
 * see CC_Lead_Handler::hash_ip() for the original version of this pattern.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CC_Security {

	private const MAX_LOGIN_ATTEMPTS = 5;
	private const LOCKOUT_MINUTES    = 15;

	private static ?CC_Security $instance = null;

	public static function instance(): CC_Security {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		// xmlrpc_enabled alone only disables specific risky actions (like
		// pingbacks) — introspection methods such as system.listMethods
		// keep working through xmlrpc.php regardless, confirmed live. The
		// endpoint itself can't be blocked outright without relying on
		// .htaccess (not reliably writable in this Docker setup — see
		// CLAUDE.md), so stripping every registered method is what
		// actually makes it non-functional.
		add_filter( 'xmlrpc_enabled', '__return_false' );
		add_filter( 'xmlrpc_methods', '__return_empty_array' );
		add_action( 'send_headers', array( $this, 'add_security_headers' ) );

		// Priority 30 — *after* wp_authenticate_username_password() (20).
		// That core callback only short-circuits for an existing WP_User,
		// not a WP_Error, so a lockout WP_Error returned at a lower
		// priority gets silently overwritten by its own "incorrect
		// password" error. Running later means this is the filter whose
		// return value actually reaches wp_signon() — confirmed live: at
		// priority 1 the lockout was recorded in the transient correctly
		// but never actually surfaced or blocked the login.
		add_filter( 'authenticate', array( $this, 'block_if_locked_out' ), 30 );
		add_action( 'wp_login_failed', array( $this, 'record_failed_login' ) );
		add_action( 'wp_login', array( $this, 'clear_failed_logins' ) );
		add_action( 'admin_notices', array( $this, 'maybe_show_2fa_notice' ) );
	}

	/**
	 * Nudges administrators/editors who haven't enabled any Two-Factor
	 * provider yet (§23.11 "enforce 2FA"). A nag rather than a hard block —
	 * forcing 2FA outright on a single shared local-dev admin account risks
	 * a real lockout with no way back in; this is the safe first step, with
	 * actual enforcement to follow once real staff accounts exist.
	 */
	public function maybe_show_2fa_notice(): void {
		if ( ! class_exists( 'Two_Factor_Core' ) ) {
			return;
		}

		$user = wp_get_current_user();

		if ( ! array_intersect( array( 'administrator', 'editor' ), (array) $user->roles ) ) {
			return;
		}

		if ( Two_Factor_Core::is_user_using_two_factor( $user->ID ) ) {
			return;
		}
		?>
		<div class="notice notice-warning">
			<p>
				<?php
				printf(
					/* translators: %s: link to the user's profile page */
					esc_html__( 'For account security, please set up two-factor authentication on your %s.', '6ft8-core' ),
					'<a href="' . esc_url( admin_url( 'profile.php' ) ) . '">' . esc_html__( 'profile page', '6ft8-core' ) . '</a>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the whole string is passed through esc_html__() above after printf() substitutes this already-escaped anchor tag in; nothing here is unescaped user input.
				);
				?>
			</p>
		</div>
		<?php
	}

	public function add_security_headers(): void {
		if ( headers_sent() ) {
			return;
		}

		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );

		// HSTS tells browsers to refuse plain HTTP for a year — only safe
		// to send once HTTPS is genuinely and permanently in place, so
		// never send it over this project's local HTTP dev environment.
		if ( is_ssl() ) {
			header( 'Strict-Transport-Security: max-age=31536000; includeSubDomains' );
		}
	}

	/**
	 * Hooked on `authenticate`, which every login attempt passes through
	 * before WP checks the username/password — returning a WP_Error here
	 * stops the login immediately, regardless of whether the credentials
	 * would otherwise have been correct.
	 *
	 * @param mixed $user Whatever the previous `authenticate` filter returned.
	 * @return mixed
	 */
	public function block_if_locked_out( $user ) {
		$attempts = (int) get_transient( $this->lockout_key() );

		if ( $attempts >= self::MAX_LOGIN_ATTEMPTS ) {
			return new WP_Error( 'cc_too_many_attempts', __( 'Too many failed login attempts. Please try again in 15 minutes.', '6ft8-core' ) );
		}

		return $user;
	}

	public function record_failed_login(): void {
		$key      = $this->lockout_key();
		$attempts = (int) get_transient( $key );

		set_transient( $key, $attempts + 1, self::LOCKOUT_MINUTES * MINUTE_IN_SECONDS );
	}

	public function clear_failed_logins(): void {
		delete_transient( $this->lockout_key() );
	}

	private function lockout_key(): string {
		return 'cc_login_attempts_' . $this->hash_ip( $this->get_client_ip() );
	}

	private function get_client_ip(): string {
		foreach ( array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' ) as $key ) {
			if ( empty( $_SERVER[ $key ] ) ) {
				continue;
			}

			$value = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- wp_unslash() is applied on this line.
			$ip    = trim( explode( ',', $value )[0] );

			if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
				return $ip;
			}
		}

		return '0.0.0.0';
	}

	private function hash_ip( string $ip ): string {
		return hash( 'sha256', $ip . wp_salt( 'auth' ) );
	}
}
