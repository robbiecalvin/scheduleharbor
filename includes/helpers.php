<?php
/**
 * Settings and optional quote context.
 *
 * @package Schedule_Harbor
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function rclsh_default_booking_fields() {
    return array(
        'client_name'    => array( 'enabled' => 1, 'required' => 1, 'label' => __( 'Name', 'schedule-harbor' ) ),
        'client_email'   => array( 'enabled' => 1, 'required' => 1, 'label' => __( 'Email', 'schedule-harbor' ) ),
        'client_phone'   => array( 'enabled' => 1, 'required' => 0, 'label' => __( 'Phone', 'schedule-harbor' ) ),
        'appointment_at' => array( 'enabled' => 1, 'required' => 1, 'label' => __( 'Preferred Appointment Time', 'schedule-harbor' ) ),
        'notes'          => array( 'enabled' => 1, 'required' => 0, 'label' => __( 'Notes', 'schedule-harbor' ) ),
    );
}

function rclsh_get_settings() {
    $defaults = array(
        'consultation_fee'                  => '99.00',
        'admin_email'                       => get_option( 'admin_email', '' ),
        'enable_notifications'              => 0,
        'enable_woocommerce_payments'       => 0,
        'quick_quotes_integration_enabled'  => '0',
        'custom_booking_css'                => '',
        'booking_fields'                    => array(),
    );

    $stored = get_option( RCLSH_OPTION_SETTINGS, array() );
    $stored = is_array( $stored ) ? array_intersect_key( $stored, $defaults ) : array();
    $settings = wp_parse_args( $stored, $defaults );
    $fields = is_array( $settings['booking_fields'] ) ? $settings['booking_fields'] : array();

    foreach ( rclsh_default_booking_fields() as $key => $field ) {
        $settings['booking_fields'][ $key ] = wp_parse_args( is_array( $fields[ $key ] ?? null ) ? $fields[ $key ] : array(), $field );
    }
    foreach ( array( 'client_name', 'client_email', 'appointment_at' ) as $key ) {
        $settings['booking_fields'][ $key ]['enabled'] = 1;
        $settings['booking_fields'][ $key ]['required'] = 1;
    }

    return $settings;
}

function rclsh_quote_context( $quote_id, $token, $settings ) {
    if ( ! $quote_id || ! $token || empty( $settings['quick_quotes_integration_enabled'] ) || ! function_exists( 'rclqh_get_consultation_context' ) ) {
        return array();
    }

    return rclqh_get_consultation_context( $quote_id, $token );
}
