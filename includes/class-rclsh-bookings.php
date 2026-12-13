<?php
/**
 * Appointment requests and optional WooCommerce payments.
 *
 * @package Schedule_Harbor
 */

// Appointment requests are stored in the plugin's own database table.
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class RCLSH_Bookings {
    public function __construct() {
        add_action( 'wp_ajax_rclsh_book', array( $this, 'handle_request' ) );
        add_action( 'wp_ajax_nopriv_rclsh_book', array( $this, 'handle_request' ) );
        add_filter( 'woocommerce_valid_order_statuses_for_payment', array( $this, 'payment_statuses' ), 10, 2 );
        add_action( 'woocommerce_payment_complete', array( $this, 'sync_paid_order' ) );
        add_action( 'woocommerce_order_status_processing', array( $this, 'sync_paid_order' ) );
        add_action( 'woocommerce_order_status_completed', array( $this, 'sync_paid_order' ) );
    }

    public function handle_request() {
        check_ajax_referer( 'rclsh_book', 'nonce' );

        if ( ! empty( $_POST['rclsh_company_website'] ) ) {
            wp_send_json_success( array( 'message' => __( 'Appointment request received.', 'schedule-harbor' ) ) );
        }

        $name  = sanitize_text_field( wp_unslash( $_POST['client_name'] ?? '' ) );
        $email = sanitize_email( wp_unslash( $_POST['client_email'] ?? '' ) );
        $time  = sanitize_text_field( wp_unslash( $_POST['appointment_at'] ?? '' ) );
        $phone = sanitize_text_field( wp_unslash( $_POST['client_phone'] ?? '' ) );
        $notes = sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) );
        $quote_id = absint( wp_unslash( $_POST['quote_id'] ?? 0 ) );
        $token = sanitize_text_field( wp_unslash( $_POST['booking_token'] ?? '' ) );

        if ( '' === $name || ! is_email( $email ) || strlen( $name ) > 255 || strlen( $email ) > 255 || strlen( $phone ) > 255 || strlen( $notes ) > 10000 ) {
            wp_send_json_error( array( 'message' => __( 'Enter valid contact details to request an appointment.', 'schedule-harbor' ) ), 400 );
        }

        $appointment = DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', $time, wp_timezone() );
        if ( ! $appointment || $time !== $appointment->format( 'Y-m-d\TH:i' ) || $appointment <= current_datetime() ) {
            wp_send_json_error( array( 'message' => __( 'Choose a valid future appointment time.', 'schedule-harbor' ) ), 400 );
        }

        $settings = rclsh_get_settings();
        $context = rclsh_quote_context( $quote_id, $token, $settings );
        if ( $quote_id && ( ! $context || 0 !== strcasecmp( $email, $context['email'] ) ) ) {
            wp_send_json_error( array( 'message' => __( 'This consultation link is invalid or does not match the quote email address.', 'schedule-harbor' ) ), 403 );
        }

        $optional = array( 'client_phone' => $phone, 'notes' => $notes );
        foreach ( $optional as $key => &$value ) {
            $field = $settings['booking_fields'][ $key ];
            if ( empty( $field['enabled'] ) ) {
                $value = '';
            } elseif ( ! empty( $field['required'] ) && '' === $value ) {
                wp_send_json_error( array( 'message' => __( 'Complete all required booking fields.', 'schedule-harbor' ) ), 400 );
            }
        }
        unset( $value );

        $date = $appointment->format( 'Y-m-d H:i:s' );
        $identity = $quote_id ? 'quote:' . $quote_id : strtolower( $email ) . '|' . $date;
        $request_key = hash_hmac( 'sha256', $identity, wp_salt( 'nonce' ) );
        $existing = $this->get_by_key( $request_key );
        if ( $existing ) {
            $this->send_receipt( $existing, (bool) $quote_id );
        }

        $ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
        $rate_key = 'rclsh_rate_' . hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) );
        $attempts = (int) get_transient( $rate_key );
        if ( $attempts >= 5 ) {
            wp_send_json_error( array( 'message' => __( 'Please wait before sending another request.', 'schedule-harbor' ) ), 429 );
        }
        set_transient( $rate_key, $attempts + 1, MINUTE_IN_SECONDS );

        $base = max( 0, (float) $settings['consultation_fee'] );
        $quote_due = (float) ( $context['due_today'] ?? 0 );
        $total = round( $base + $quote_due, 2 );
        if ( ! is_finite( $total ) || $total > 99999999.99 ) {
            wp_send_json_error( array( 'message' => __( 'This appointment amount could not be calculated.', 'schedule-harbor' ) ), 400 );
        }

        global $wpdb;
        $table = $wpdb->prefix . 'quick_schedule_appointments';
        $inserted = $wpdb->query(
            $wpdb->prepare(
                "INSERT IGNORE INTO %i (request_key, quote_id, client_name, client_email, client_phone, appointment_at, base_amount, quote_due, total_due, status, notes, created_at)
                 VALUES (%s, %d, %s, %s, %s, %s, %f, %f, %f, 'pending', %s, %s)",
                $table, $request_key, $quote_id, $name, $email, $optional['client_phone'], $date, $base, $quote_due, $total, $optional['notes'], current_time( 'mysql' )
            )
        );
        if ( 1 !== $inserted ) {
            $existing = $this->get_by_key( $request_key );
            if ( $existing ) {
                $this->send_receipt( $existing, (bool) $quote_id );
            }
            wp_send_json_error( array( 'message' => __( 'Could not save the appointment request.', 'schedule-harbor' ) ), 500 );
        }

        $id = (int) $wpdb->insert_id;
        if ( $total > 0 && ! empty( $settings['enable_woocommerce_payments'] ) && function_exists( 'wc_create_order' ) ) {
            $this->link_payment( $id, $name, $email, $total );
        }

        if ( ! empty( $settings['enable_notifications'] ) && is_email( $settings['admin_email'] ) ) {
            $message = implode(
                "\n",
                array(
                    __( 'Client:', 'schedule-harbor' ) . ' ' . $name,
                    __( 'Email:', 'schedule-harbor' ) . ' ' . $email,
                    __( 'Preferred time:', 'schedule-harbor' ) . ' ' . $date . ' ' . wp_timezone_string(),
                )
            );
            wp_mail( $settings['admin_email'], __( 'New Schedule Harbor appointment request', 'schedule-harbor' ), $message );
        }

        $this->send_receipt( $this->get_by_key( $request_key ) );
    }

    private function get_by_key( $key ) {
        global $wpdb;
        return $wpdb->get_row(
            $wpdb->prepare( 'SELECT * FROM %i WHERE request_key = %s LIMIT 1', $wpdb->prefix . 'quick_schedule_appointments', $key )
        );
    }

    private function link_payment( $id, $name, $email, $total ) {
        $order = wc_create_order( array( 'created_via' => 'schedule-harbor', 'status' => 'pending' ) );
        if ( is_wp_error( $order ) ) {
            return;
        }

        try {
            $order->set_billing_first_name( $name );
            $order->set_billing_email( $email );
            $order->update_meta_data( '_rclsh_appointment_id', $id );
            $fee = new WC_Order_Item_Fee();
            $fee->set_name( __( 'Consultation payment', 'schedule-harbor' ) );
            $fee->set_tax_status( 'none' );
            $fee->set_total( $total );
            $order->add_item( $fee );
            $order->calculate_totals( false );
            $order->save();

            global $wpdb;
            $linked = $wpdb->update(
                $wpdb->prefix . 'quick_schedule_appointments',
                array( 'payment_order_id' => $order->get_id() ),
                array( 'id' => $id, 'payment_order_id' => 0 ),
                array( '%d' ),
                array( '%d', '%d' )
            );
            if ( ! $linked ) {
                $order->delete( true );
            }
        } catch ( Exception $exception ) {
            $order->delete( true );
        }
    }

    private function send_receipt( $row, bool $include_payment = true ) {
        $url = '';
        if ( $include_payment && $row && $row->payment_order_id && function_exists( 'wc_get_order' ) ) {
            $order = wc_get_order( $row->payment_order_id );
            if ( $order && $order->needs_payment() ) {
                $url = $order->get_checkout_payment_url();
            }
        }

        wp_send_json_success( array(
            'message'     => __( 'Appointment request received. The preferred time is subject to confirmation.', 'schedule-harbor' ),
            'payment_url' => $url,
        ) );
    }

    private function get_matching_appointment( $order ) {
        $id = absint( $order->get_meta( '_rclsh_appointment_id' ) );
        if ( ! $id ) {
            return null;
        }

        global $wpdb;
        return $wpdb->get_row(
            $wpdb->prepare(
                'SELECT id, status, quote_id, quote_due FROM %i WHERE id = %d AND payment_order_id = %d AND total_due = %s',
                $wpdb->prefix . 'quick_schedule_appointments', $id, $order->get_id(), wc_format_decimal( $order->get_total(), 2 )
            )
        );
    }

    public function payment_statuses( $statuses, $order ) {
        if ( ! $order->get_meta( '_rclsh_appointment_id' ) ) {
            return $statuses;
        }

        $appointment = $this->get_matching_appointment( $order );
        if ( ! $appointment || 'pending' !== $appointment->status ) {
            return array();
        }
        if ( $appointment->quote_id && ( ! function_exists( 'rclqh_consultation_is_payable' ) || ! rclqh_consultation_is_payable( $appointment->quote_id, $appointment->quote_due ) ) ) {
            return array();
        }

        return $statuses;
    }

    public function sync_paid_order( $order_id ) {
        $order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : false;
        if ( ! $order || ! $order->is_paid() ) {
            return;
        }

        $appointment = $this->get_matching_appointment( $order );
        if ( ! $appointment || ! in_array( $appointment->status, array( 'pending', 'paid' ), true ) ) {
            return;
        }

        global $wpdb;
        $wpdb->update(
            $wpdb->prefix . 'quick_schedule_appointments',
            array( 'status' => 'paid' ),
            array( 'id' => $appointment->id, 'status' => 'pending' ),
            array( '%s' ),
            array( '%d', '%s' )
        );

        if ( $appointment->quote_id && (float) $appointment->quote_due > 0 ) {
            do_action( 'rclsh_consultation_paid', (int) $appointment->quote_id, $appointment->quote_due, $order );
        }
    }
}
