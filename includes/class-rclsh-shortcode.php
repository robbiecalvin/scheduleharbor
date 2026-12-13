<?php
/**
 * Booking form and page shortcodes.
 *
 * @package Schedule_Harbor
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class RCLSH_Shortcode {
    public function __construct() {
        foreach ( array( 'schedule_harbor', 'quick_schedule_booking' ) as $tag ) {
            add_shortcode( $tag, array( $this, 'render_booking' ) );
        }
        foreach ( array( 'schedule_harbor_page', 'quick_schedule_appointment_page' ) as $tag ) {
            add_shortcode( $tag, array( $this, 'render_page' ) );
        }
        add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
        add_action( 'template_redirect', array( $this, 'protect_quote_response' ) );
    }

    public function register_assets() {
        wp_register_style( 'rclsh-booking', RCLSH_PLUGIN_URL . 'assets/css/frontend.css', array(), RCLSH_VERSION );
        wp_register_script( 'rclsh-booking', RCLSH_PLUGIN_URL . 'assets/js/frontend.js', array( 'jquery', 'wp-i18n' ), RCLSH_VERSION, true );
        wp_set_script_translations( 'rclsh-booking', 'schedule-harbor' );
    }

    public function protect_quote_response() {
        // A signed link can show private quote information.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( isset( $_GET['rclqh_booking_token'] ) ) {
            nocache_headers();
            header( 'Referrer-Policy: no-referrer' );
            header( 'X-Robots-Tag: noindex, nofollow' );
        }
    }

    public function render_booking() {
        $settings = rclsh_get_settings();

        // Quote information is only available after validating the signed token.
        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        $quote_id = absint( wp_unslash( $_GET['rclqh_quote_id'] ?? 0 ) );
        $token = sanitize_text_field( wp_unslash( $_GET['rclqh_booking_token'] ?? '' ) );
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        $context = rclsh_quote_context( $quote_id, $token, $settings );
        if ( $quote_id && ! $context ) {
            return '<p>' . esc_html__( 'This consultation link has expired or is unavailable.', 'schedule-harbor' ) . '</p>';
        }

        wp_enqueue_style( 'rclsh-booking' );
        wp_enqueue_script( 'rclsh-booking' );
        if ( ! wp_styles()->get_data( 'rclsh-booking', 'after' ) && ! empty( $settings['custom_booking_css'] ) ) {
            $custom = str_replace( array( '.qsch-', '.qs-', '#qs-' ), array( '.rclsh-', '.rclsh-', '#rclsh-' ), $settings['custom_booking_css'] );
            wp_add_inline_style( 'rclsh-booking', wp_strip_all_tags( $custom ) );
        }

        $fields = $settings['booking_fields'];
        $fee = max( 0, (float) $settings['consultation_fee'] );
        $quote_due = (float) ( $context['due_today'] ?? 0 );
        $form_id = wp_unique_id( 'rclsh-booking-' );
        $types   = array( 'client_name' => 'text', 'client_email' => 'email', 'client_phone' => 'tel', 'appointment_at' => 'datetime-local' );

        ob_start();
        ?>
        <form id="<?php echo esc_attr( $form_id ); ?>" class="rclsh-booking-form" method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
            <input type="hidden" name="action" value="rclsh_book" />
            <?php wp_nonce_field( 'rclsh_book', 'nonce', false ); ?>
            <?php if ( $context ) : ?>
                <input type="hidden" name="quote_id" value="<?php echo absint( $quote_id ); ?>" />
                <input type="hidden" name="booking_token" value="<?php echo esc_attr( $token ); ?>" />
            <?php endif; ?>
            <div class="rclsh-honeypot" aria-hidden="true">
                <label><?php esc_html_e( 'Website', 'schedule-harbor' ); ?><input type="text" name="rclsh_company_website" tabindex="-1" autocomplete="off" /></label>
            </div>
            <?php foreach ( $types as $key => $type ) : ?>
                <?php if ( ! empty( $fields[ $key ]['enabled'] ) ) : ?>
                    <label>
                        <?php echo esc_html( $fields[ $key ]['label'] ); ?>
                        <input type="<?php echo esc_attr( $type ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $context[ $key ] ?? '' ); ?>" <?php echo ! empty( $fields[ $key ]['required'] ) ? 'required' : ''; ?> />
                    </label>
                <?php endif; ?>
            <?php endforeach; ?>
            <p class="rclsh-timezone">
                <?php
                printf(
                    /* translators: %s: WordPress site timezone. */
                    esc_html__( 'Enter the preferred time in %s. The time is subject to confirmation.', 'schedule-harbor' ),
                    esc_html( wp_timezone_string() )
                );
                ?>
            </p>
            <?php if ( ! empty( $fields['notes']['enabled'] ) ) : ?>
                <label><?php echo esc_html( $fields['notes']['label'] ); ?>
                    <textarea name="notes" rows="4" <?php echo ! empty( $fields['notes']['required'] ) ? 'required' : ''; ?>></textarea>
                </label>
            <?php endif; ?>
            <dl class="rclsh-summary">
                <?php if ( $context ) : ?>
                    <dt><?php esc_html_e( 'Quote amount due', 'schedule-harbor' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $quote_due, 2 ) ); ?></dd>
                <?php endif; ?>
                <dt><?php esc_html_e( 'Consultation fee', 'schedule-harbor' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $fee, 2 ) ); ?></dd>
                <dt><?php esc_html_e( 'Total due', 'schedule-harbor' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $fee + $quote_due, 2 ) ); ?></dd>
            </dl>
            <button type="submit"><?php esc_html_e( 'Request Appointment', 'schedule-harbor' ); ?></button>
            <div class="rclsh-message" aria-live="polite"></div>
        </form>
        <?php
        return (string) ob_get_clean();
    }

    public function render_page( $atts = array() ) {
        $atts = shortcode_atts(
            array(
                'title'    => __( 'Book Your Consultation', 'schedule-harbor' ),
                'subtitle' => __( 'Choose your preferred time and send an appointment request.', 'schedule-harbor' ),
            ),
            $atts,
            'schedule_harbor_page'
        );

        return '<section class="rclsh-appointment-page"><h2>' . esc_html( $atts['title'] ) . '</h2><p>' . esc_html( $atts['subtitle'] ) . '</p>'
            . $this->render_booking() . '</section>';
    }
}
