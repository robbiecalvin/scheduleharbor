<?php
/**
 * Activator.
 *
 * @package Schedule_Harbor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RCLSH_Activator {
	public static function activate() {
		global $wpdb;

		$table_name = $wpdb->prefix . 'quick_schedule_appointments';
		$charset_collate = $wpdb->get_charset_collate();

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE {$table_name} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			quote_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			client_name VARCHAR(255) NOT NULL,
			client_email VARCHAR(255) NOT NULL,
			client_phone VARCHAR(255) NULL,
			appointment_at DATETIME NULL,
			base_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
			stripe_fee_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00,
			stripe_fee_fixed DECIMAL(10,2) NOT NULL DEFAULT 0.00,
			stripe_fee_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
			total_due DECIMAL(10,2) NOT NULL DEFAULT 0.00,
			stripe_payment_url TEXT NULL,
			status VARCHAR(32) NOT NULL DEFAULT 'pending',
			notes TEXT NULL,
			created_at DATETIME NOT NULL,
			payment_order_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			quote_due DECIMAL(10,2) NOT NULL DEFAULT 0.00,
			request_key VARCHAR(64) NULL DEFAULT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY request_key (request_key)
		) {$charset_collate};";

		dbDelta( $sql );

        update_option( 'rclsh_schema_version', '1.0.0', false );
    }
}
