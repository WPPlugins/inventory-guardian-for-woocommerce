<?php
/**
 * The "Bring suppliers in" screen: one job — bring a supplier list
 * from a CSV file (for example from Stocky or a spreadsheet) into
 * this shop, then show a plain before-and-after report of what
 * happened.
 *
 * The upload is handled on this screen's own POST (admin-post action),
 * with a nonce and a capability check, and the file is checked with
 * WordPress's own upload checks before the importer reads it.
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IGFWC_Import_Screen {

// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce is verified for every handler in this file before any input is read (guard() / check_admin_referer, or WooCommerce's own product save nonce for the product fields).

	const CAPABILITY = 'manage_woocommerce';

	/**
	 * Hook the upload handler. Called by the plugin loader.
	 */
	public function register() {
		add_action( 'admin_post_igfwc_import_suppliers', array( $this, 'handle_upload' ) );
	}

	/**
	 * Take the uploaded CSV and import it, then show the report.
	 */
	public function handle_upload() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'inventory-guardian-for-woocommerce' ) );
		}
		check_admin_referer( 'igfwc_import_suppliers' );

		if ( ! isset( $_FILES['igfwc_csv'] ) || ! isset( $_FILES['igfwc_csv']['tmp_name'] )
			|| '' === $_FILES['igfwc_csv']['tmp_name'] // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- path checked by wp_handle_upload below.
		) {
			$this->back( 'file_wrong' );
		}

		// Let WordPress check the file type and move it safely.
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$moved = wp_handle_upload(
			$_FILES['igfwc_csv'], // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- handled by wp_handle_upload.
			array(
				'test_form' => false,
				'mimes'     => array( 'csv' => 'text/csv' ),
			)
		);
		if ( ! isset( $moved['file'] ) ) {
			$this->back( 'file_wrong' );
		}

		$importer = new IGFWC_Supplier_Importer();
		$result   = $importer->import_file( $moved['file'] );
		wp_delete_file( $moved['file'] );

		// The report travels in a short-lived per-user transient,
		// never in the URL, so names from the file stay private.
		set_transient(
			'igfwc_import_report_' . get_current_user_id(),
			$result,
			5 * MINUTE_IN_SECONDS
		);
		$this->back( 'import_done' );
	}

	/**
	 * Go back to the import screen with a result word.
	 *
	 * @param string $msg Result word.
	 */
	private function back( $msg ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => 'igfwc-import',
					'igfwc_msg' => $msg,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Render the screen: the how-it-works words, the upload form, and
	 * (right after an import) the report.
	 */
	public function render() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to see this.', 'inventory-guardian-for-woocommerce' ) );
		}

		IGFWC_View::screen_open(
			__( 'Bring suppliers in', 'inventory-guardian-for-woocommerce' ),
			__( 'Have your suppliers in a file? Bring the list in, in one go.', 'inventory-guardian-for-woocommerce' )
		);

		$this->report_if_any();

		echo '<section class="igfwc-card">';
		echo '<h2>' . esc_html__( 'The file we need', 'inventory-guardian-for-woocommerce' ) . '</h2>';
		echo '<p>' . esc_html__( 'A .csv file with four columns, in this order: name, email, phone, notes. The first row can be those column names — we skip it. Suppliers already here are skipped, never added twice.', 'inventory-guardian-for-woocommerce' ) . '</p>';
		echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="igfwc-form">';
		echo '<input type="hidden" name="action" value="igfwc_import_suppliers" />';
		wp_nonce_field( 'igfwc_import_suppliers' );
		echo '<label class="igfwc-field"><span>' . esc_html__( 'Pick the .csv file', 'inventory-guardian-for-woocommerce' ) . '</span>';
		echo '<input type="file" name="igfwc_csv" accept=".csv,text/csv" required /></label>';
		echo '<button type="submit" class="igfwc-btn igfwc-btn-main igfwc-btn-big">' . esc_html__( 'Bring them in ✓', 'inventory-guardian-for-woocommerce' ) . '</button>';
		echo '</form>';
		echo '</section>';

		IGFWC_View::screen_close();
	}

	/**
	 * Show the plain before/after report stored by handle_upload().
	 */
	private function report_if_any() {
		$key    = 'igfwc_import_report_' . get_current_user_id();
		$result = get_transient( $key );
		if ( ! is_array( $result ) ) {
			return;
		}
		delete_transient( $key );

		echo '<section class="igfwc-card">';
		echo '<h2>' . esc_html__( 'What happened', 'inventory-guardian-for-woocommerce' ) . '</h2>';
		echo '<p class="igfwc-big">' . esc_html(
			sprintf(
				/* translators: %s: number added, formatted. */
				__( '%s suppliers added ✓', 'inventory-guardian-for-woocommerce' ),
				IGFWC_Format::number( (int) $result['added'] )
			)
		) . '</p>';
		if ( (int) $result['skipped'] > 0 ) {
			echo '<p>' . esc_html(
				sprintf(
					/* translators: %s: number skipped, formatted. */
					_n( '%s row skipped:', '%s rows skipped:', (int) $result['skipped'], 'inventory-guardian-for-woocommerce' ),
					IGFWC_Format::number( (int) $result['skipped'] )
				)
			) . '</p>';
			echo '<ul class="igfwc-plain-list">';
			foreach ( $result['problems'] as $problem ) {
				echo '<li>' . esc_html( $problem ) . '</li>';
			}
			echo '</ul>';
		}
		echo '<p><a class="igfwc-btn igfwc-btn-main" href="' . esc_url( IGFWC_View::screen_url( 'igfwc-suppliers' ) ) . '">'
			. esc_html__( 'See your suppliers', 'inventory-guardian-for-woocommerce' ) . '</a></p>';
		echo '</section>';
	}
}
