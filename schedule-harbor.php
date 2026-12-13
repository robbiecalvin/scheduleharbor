<?php
/**
 * Plugin Name: Schedule Harbor
 * Description: Collect consultation requests and optionally add WooCommerce payment links and Quote Harbor handoffs.
 * Version: 1.0.0
 * Author: Robbie Calvin
 * Author URI: https://robbiecalvin.com
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Text Domain: schedule-harbor
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'RCLSH_VERSION', '1.0.0' );
define( 'RCLSH_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'RCLSH_PLUGIN_VERSION', RCLSH_VERSION );
define( 'RCLSH_OPTION_SETTINGS', 'quick_woo_schedule_settings' );

require_once __DIR__ . '/includes/class-rclsh-activator.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/class-rclsh-bookings.php';
require_once __DIR__ . '/includes/class-rclsh-admin.php';
require_once __DIR__ . '/includes/class-rclsh-shortcode.php';

register_activation_hook( __FILE__, array( 'RCLSH_Activator', 'activate' ) );

function rclsh_bootstrap() {
    if ( class_exists( 'QSCH_Admin' ) ) {
        add_action( 'admin_notices', 'rclsh_legacy_notice' );
        return;
    }

    if ( is_admin() ) {
        if ( RCLSH_VERSION !== get_option( 'rclsh_schema_version' ) ) {
            RCLSH_Activator::activate();
        }
        new RCLSH_Admin();
    }

    new RCLSH_Bookings();
    new RCLSH_Shortcode();
}
add_action( 'plugins_loaded', 'rclsh_bootstrap' );

function rclsh_legacy_notice() {
    if ( current_user_can( 'manage_options' ) ) {
        echo '<div class="notice notice-warning"><p>';
        esc_html_e( 'Deactivate Quick Schedule before using Schedule Harbor with your existing appointment records.', 'schedule-harbor' );
        echo '</p></div>';
    }
}

function rclsh_declare_order_storage() {
    if ( class_exists( 'Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
        Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
    }
}
add_action( 'before_woocommerce_init', 'rclsh_declare_order_storage' );
