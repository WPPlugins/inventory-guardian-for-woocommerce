<?php
/**
 * Brings suppliers in from a CSV file (for example, the supplier list a
 * shop exports from Stocky or a spreadsheet).
 *
 * Expected columns, in this order: name, email, phone, notes.
 * A first row that starts with the word "name" is treated as the
 * heading row and skipped. Suppliers whose name is already here are
 * skipped, never duplicated.
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IGFWC_Supplier_Importer {

	/**
	 * Import suppliers from an uploaded CSV file.
	 *
	 * @param string $file_path Path to the uploaded file on this server.
	 * @return array {
	 *     @type int      $added   Suppliers added.
	 *     @type int      $skipped Rows skipped (already here, or no name).
	 *     @type string[] $problems Plain-words notes, one per problem row.
	 * }
	 */
	public function import_file( $file_path ) {
		$result = array(
			'added'    => 0,
			'skipped'  => 0,
			'problems' => array(),
		);

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- reading an uploaded CSV; WP_Filesystem has no CSV reader.
		$handle = fopen( $file_path, 'r' );
		if ( false === $handle ) {
			$result['problems'][] = __( 'We could not open that file.', 'inventory-guardian-for-woocommerce' );
			return $result;
		}

		$repo = new IGFWC_Supplier_Repository();
		$row  = 0;
		// phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition.FoundInWhileCondition -- standard CSV reading loop.
		while ( false !== ( $line = fgetcsv( $handle ) ) ) {
			$row++;
			if ( 1 === $row && isset( $line[0] ) && 'name' === strtolower( trim( (string) $line[0] ) ) ) {
				continue; // Heading row.
			}
			if ( 1 === count( $line ) && '' === trim( (string) $line[0] ) ) {
				continue; // Blank line.
			}

			$name  = isset( $line[0] ) ? sanitize_text_field( (string) $line[0] ) : '';
			$email = isset( $line[1] ) ? sanitize_email( (string) $line[1] ) : '';
			$phone = isset( $line[2] ) ? sanitize_text_field( (string) $line[2] ) : '';
			$notes = isset( $line[3] ) ? sanitize_textarea_field( (string) $line[3] ) : '';

			if ( '' === $name ) {
				$result['skipped']++;
				$result['problems'][] = sprintf(
					/* translators: %d: row number in the file. */
					__( 'Row %d has no supplier name, so we skipped it.', 'inventory-guardian-for-woocommerce' ),
					$row
				);
				continue;
			}
			if ( $repo->find_by_name( $name ) ) {
				$result['skipped']++;
				$result['problems'][] = sprintf(
					/* translators: %s: supplier name. */
					__( '%s is already in your suppliers, so we skipped it.', 'inventory-guardian-for-woocommerce' ),
					$name
				);
				continue;
			}

			$new_id = $repo->create(
				array(
					'name'  => $name,
					'email' => $email,
					'phone' => $phone,
					'notes' => $notes,
				)
			);
			if ( $new_id ) {
				$result['added']++;
			} else {
				$result['skipped']++;
				$result['problems'][] = sprintf(
					/* translators: %s: supplier name. */
					__( 'We could not add %s. Please try adding it by hand.', 'inventory-guardian-for-woocommerce' ),
					$name
				);
			}
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- pairs with the fopen above.
		fclose( $handle );

		return $result;
	}
}
