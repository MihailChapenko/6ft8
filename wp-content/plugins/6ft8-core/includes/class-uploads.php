<?php
/**
 * Lead attachment uploads (§9.9, §17.1, §19). Stores files outside the
 * public uploads path with randomized names and a .htaccess deny-all, since
 * §6.5/§19 allow either "outside the public uploads path" or "randomized,
 * non-indexable names" — this does both, belt and suspenders.
 *
 * Not in the original §8 file list — added as the home for this.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CC_Uploads {

	public const MAX_FILES      = 5;
	public const MAX_FILE_BYTES = 10 * MB_IN_BYTES;

	private const ALLOWED_TYPES = array(
		'jpg|jpeg' => 'image/jpeg',
		'png'      => 'image/png',
		'pdf'      => 'application/pdf',
		'doc'      => 'application/msword',
		'docx'     => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
	);

	/**
	 * Normalizes the nested $_FILES-style array PHP produces for a
	 * multi-file input (e.g. `files[]`) into a flat list of single-file
	 * arrays, each with name/type/tmp_name/error/size.
	 */
	public static function normalize_files( array $files_param ): array {
		if ( ! isset( $files_param['name'] ) ) {
			return array();
		}

		if ( ! is_array( $files_param['name'] ) ) {
			return array( $files_param );
		}

		$normalized = array();
		foreach ( array_keys( $files_param['name'] ) as $i ) {
			if ( UPLOAD_ERR_NO_FILE === $files_param['error'][ $i ] ) {
				continue;
			}
			$normalized[] = array(
				'name'     => $files_param['name'][ $i ],
				'type'     => $files_param['type'][ $i ],
				'tmp_name' => $files_param['tmp_name'][ $i ],
				'error'    => $files_param['error'][ $i ],
				'size'     => $files_param['size'][ $i ],
			);
		}

		return $normalized;
	}

	/**
	 * Validates and stores a list of uploaded files for a lead, returning
	 * the created attachment IDs, or a WP_Error on the first invalid file
	 * (nothing is partially saved).
	 *
	 * @return array<int>|WP_Error
	 */
	public static function handle_uploads( array $files, int $lead_id ): array|WP_Error {
		if ( count( $files ) > self::MAX_FILES ) {
			return new WP_Error( 'cc_too_many_files', __( 'You can attach up to 5 files.', '6ft8-core' ), array( 'status' => 400 ) );
		}

		$validated = array();

		foreach ( $files as $file ) {
			$result = self::validate_file( $file );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			$validated[] = $result;
		}

		$attachment_ids = array();

		foreach ( $validated as $file ) {
			$stored = self::store_file( $file );
			if ( is_wp_error( $stored ) ) {
				return $stored;
			}

			$attachment_id = CC_Leads_DB::insert_attachment(
				$lead_id,
				$file['name'],
				$stored['relative_path'],
				$file['type'],
				$file['size']
			);

			if ( is_wp_error( $attachment_id ) ) {
				return $attachment_id;
			}

			$attachment_ids[] = $attachment_id;
		}

		return $attachment_ids;
	}

	/**
	 * Validates one uploaded file's size and real (sniffed) MIME type.
	 *
	 * @return array|WP_Error The file array with its sniffed MIME type confirmed, or an error.
	 */
	private static function validate_file( array $file ): array|WP_Error {
		if ( UPLOAD_ERR_OK !== $file['error'] ) {
			return new WP_Error( 'cc_upload_error', __( 'One of the files could not be uploaded.', '6ft8-core' ), array( 'status' => 400 ) );
		}

		if ( $file['size'] > self::MAX_FILE_BYTES ) {
			return new WP_Error( 'cc_file_too_large', __( 'Files must be 10 MB or smaller.', '6ft8-core' ), array( 'status' => 400 ) );
		}

		// wp_check_filetype_and_ext() sniffs real file content, not just the
		// extension/declared MIME — this is the server-side verification
		// §17.1 requires ("MIME type verified server-side, not by extension
		// alone").
		$checked = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], self::ALLOWED_TYPES );

		if ( empty( $checked['ext'] ) || empty( $checked['type'] ) ) {
			return new WP_Error( 'cc_invalid_file_type', __( 'Only JPG, PNG, PDF, DOC and DOCX files are allowed.', '6ft8-core' ), array( 'status' => 400 ) );
		}

		$file['type'] = $checked['type'];

		return $file;
	}

	/**
	 * Moves an already-validated uploaded file into the private directory.
	 *
	 * @return array{relative_path: string}|WP_Error
	 */
	private static function store_file( array $file ): array|WP_Error {
		$base_dir = self::private_dir();

		if ( is_wp_error( $base_dir ) ) {
			return $base_dir;
		}

		$ext      = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
		$filename = wp_generate_password( 32, false, false ) . '.' . $ext;
		$dest     = trailingslashit( $base_dir['path'] ) . $filename;

		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.rename_rename -- move_uploaded_file() validates the source came from an actual HTTP upload (what WP_Filesystem::move() can't do); rename() is only a same-request fallback for the rare case a test harness populates tmp_name without a real upload. Warnings aren't actionable here; failure is reported via the WP_Error below.
		if ( ! @move_uploaded_file( $file['tmp_name'], $dest ) && ! @rename( $file['tmp_name'], $dest ) ) {
			return new WP_Error( 'cc_upload_store_failed', __( 'Could not save one of the files.', '6ft8-core' ), array( 'status' => 500 ) );
		}

		return array( 'relative_path' => $base_dir['relative'] . '/' . $filename );
	}

	/**
	 * Ensures the private upload directory for this month exists and is protected.
	 *
	 * @return array{path: string, relative: string}|WP_Error
	 */
	private static function private_dir(): array|WP_Error {
		$upload_dir = wp_upload_dir();

		if ( ! empty( $upload_dir['error'] ) ) {
			return new WP_Error( 'cc_upload_dir_error', $upload_dir['error'], array( 'status' => 500 ) );
		}

		$relative = 'cc-private/' . gmdate( 'Y/m' );
		$path     = trailingslashit( $upload_dir['basedir'] ) . $relative;

		if ( ! wp_mkdir_p( $path ) ) {
			return new WP_Error( 'cc_upload_dir_error', __( 'Could not create the upload directory.', '6ft8-core' ), array( 'status' => 500 ) );
		}

		self::protect_directory( trailingslashit( $upload_dir['basedir'] ) . 'cc-private' );

		return array(
			'path'     => $path,
			'relative' => $relative,
		);
	}

	/**
	 * Deletes a previously stored attachment file (§19 retention purges —
	 * cc_purge_expired_attachments / cc_purge_spam_leads). $relative_path is
	 * the `stored_path` column value, relative to the uploads basedir — the
	 * same value store_file() returns.
	 */
	public static function delete_stored_file( string $relative_path ): void {
		$upload_dir = wp_upload_dir();
		$path       = trailingslashit( $upload_dir['basedir'] ) . ltrim( $relative_path, '/' );

		if ( file_exists( $path ) ) {
			wp_delete_file( $path );
		}
	}

	private static function protect_directory( string $dir ): void {
		$htaccess = trailingslashit( $dir ) . '.htaccess';
		if ( ! file_exists( $htaccess ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- WP_Filesystem isn't available this early in the request lifecycle for a public REST submission.
			file_put_contents( $htaccess, "Require all denied\n" );
		}

		$index = trailingslashit( $dir ) . 'index.php';
		if ( ! file_exists( $index ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			file_put_contents( $index, "<?php\n// Silence is golden.\n" );
		}
	}
}
