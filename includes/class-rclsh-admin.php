<?php
// Appointment records are kept in the plugin-owned appointment table.
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
/**
 * Admin.
 *
 * @package Schedule_Harbor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RCLSH_Admin {
    private $page_hooks = array();
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_post_rclsh_save_settings', array( $this, 'handle_save_settings' ) );
		add_action( 'admin_post_rclsh_create_schedule_page', array( $this, 'handle_create_schedule_page' ) );
		add_action( 'admin_post_rclsh_save_style', array( $this, 'handle_save_style' ) );
		add_action( 'admin_post_rclsh_save_template_fields', array( $this, 'handle_save_template_fields' ) );
	}

	public function enqueue_admin_assets( $hook_suffix ) {
		if ( ! in_array( $hook_suffix, $this->page_hooks, true ) ) {
			return;
		}

		wp_enqueue_style(
			'rclsh-admin-ui',
			RCLSH_PLUGIN_URL . 'assets/css/admin-ui.css',
			array(),
			RCLSH_PLUGIN_VERSION
		);
		wp_enqueue_script(
			'rclsh-admin-ui',
			RCLSH_PLUGIN_URL . 'assets/js/admin-ui.js',
			array(),
			RCLSH_PLUGIN_VERSION,
			true
		);
	}

	public function register_admin_menu() {
		$this->page_hooks[] = add_menu_page(
			esc_html__( 'Schedule Harbor', 'schedule-harbor' ),
			esc_html__( 'Schedule Harbor', 'schedule-harbor' ),
			'manage_options',
			'schedule-harbor',
			array( $this, 'render_appointments_page' ),
			'dashicons-calendar-alt',
			27
		);

		$this->page_hooks[] = add_submenu_page(
			'schedule-harbor',
			esc_html__( 'Appointments', 'schedule-harbor' ),
			esc_html__( 'Appointments', 'schedule-harbor' ),
			'manage_options',
			'schedule-harbor',
			array( $this, 'render_appointments_page' )
		);

		$this->page_hooks[] = add_submenu_page(
			'schedule-harbor',
			esc_html__( 'Settings', 'schedule-harbor' ),
			esc_html__( 'Settings', 'schedule-harbor' ),
			'manage_options',
			'schedule-harbor-settings',
			array( $this, 'render_settings_page' )
		);

		$this->page_hooks[] = add_submenu_page(
			'schedule-harbor',
			esc_html__( 'Page Template', 'schedule-harbor' ),
			esc_html__( 'Page Template', 'schedule-harbor' ),
			'manage_options',
			'schedule-harbor-page-template',
			array( $this, 'render_page_template_page' )
		);

		$this->page_hooks[] = add_submenu_page(
			'schedule-harbor',
			esc_html__( 'Style', 'schedule-harbor' ),
			esc_html__( 'Style', 'schedule-harbor' ),
			'manage_options',
			'schedule-harbor-style',
			array( $this, 'render_style_page' )
		);
	}

	public function render_page_template_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized request.', 'schedule-harbor' ) );
		}

		// Read-only notice after the administrator creates a page.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$created_page_id = isset( $_GET['rclsh_created_page'] ) ? absint( wp_unslash( $_GET['rclsh_created_page'] ) ) : 0;
		$settings = $this->get_settings();
		$fields = isset( $settings['booking_fields'] ) && is_array( $settings['booking_fields'] ) ? $settings['booking_fields'] : array();
		$defaults = $this->get_default_booking_fields();
		$fields = wp_parse_args( $fields, $defaults );
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Schedule Harbor Page Template', 'schedule-harbor' ); ?></h1>
			<p><?php echo esc_html__( 'Use this shortcode on any WordPress page to inject the appointment schedule template and booking form.', 'schedule-harbor' ); ?></p>
			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Template Shortcode', 'schedule-harbor' ); ?></th>
						<td><code>[schedule_harbor_page]</code></td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Booking Form Only', 'schedule-harbor' ); ?></th>
						<td><code>[schedule_harbor]</code></td>
					</tr>
				</tbody>
			</table>
			<?php if ( $created_page_id > 0 ) : ?>
				<div class="notice notice-success inline">
					<p>
						<?php echo esc_html__( 'Appointment page created.', 'schedule-harbor' ); ?>
						<a href="<?php echo esc_url( get_permalink( $created_page_id ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html__( 'View Page', 'schedule-harbor' ); ?></a>
						|
						<a href="<?php echo esc_url( get_edit_post_link( $created_page_id ) ); ?>"><?php echo esc_html__( 'Edit Page', 'schedule-harbor' ); ?></a>
					</p>
				</div>
			<?php endif; ?>
			<h2><?php echo esc_html__( 'Create Schedule Page', 'schedule-harbor' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="rclsh_create_schedule_page" />
				<?php wp_nonce_field( 'rclsh_create_schedule_page', 'rclsh_create_schedule_page_nonce' ); ?>
				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><label for="rclsh-page-title"><?php echo esc_html__( 'Page Title', 'schedule-harbor' ); ?></label></th>
							<td><input id="rclsh-page-title" name="page_title" type="text" class="regular-text" value="Book Consultation" required /></td>
						</tr>
						<tr>
							<th scope="row"><label for="rclsh-page-status"><?php echo esc_html__( 'Status', 'schedule-harbor' ); ?></label></th>
							<td>
								<select id="rclsh-page-status" name="page_status">
									<option value="publish"><?php echo esc_html__( 'Publish', 'schedule-harbor' ); ?></option>
									<option value="draft"><?php echo esc_html__( 'Draft', 'schedule-harbor' ); ?></option>
								</select>
							</td>
						</tr>
					</tbody>
				</table>
				<?php submit_button( __( 'Create Appointment Page', 'schedule-harbor' ) ); ?>
			</form>
			<hr />
			<h2><?php echo esc_html__( 'Booking Form Fields', 'schedule-harbor' ); ?></h2>
			<p><?php echo esc_html__( 'Customize field labels and choose whether to include phone and notes. Name, email, and preferred time are required.', 'schedule-harbor' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="rclsh_save_template_fields" />
				<?php wp_nonce_field( 'rclsh_save_template_fields', 'rclsh_save_template_fields_nonce' ); ?>
				<table class="form-table" role="presentation">
					<thead>
						<tr>
							<th><?php echo esc_html__( 'Field', 'schedule-harbor' ); ?></th>
							<th><?php echo esc_html__( 'Enabled', 'schedule-harbor' ); ?></th>
							<th><?php echo esc_html__( 'Required', 'schedule-harbor' ); ?></th>
							<th><?php echo esc_html__( 'Label', 'schedule-harbor' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $defaults as $field_key => $field_config ) : ?>
							<?php $current = isset( $fields[ $field_key ] ) && is_array( $fields[ $field_key ] ) ? $fields[ $field_key ] : $field_config; ?>
							<?php $locked = in_array( $field_key, array( 'client_name', 'client_email', 'appointment_at' ), true ); ?>
							<tr>
								<td><code><?php echo esc_html( $field_key ); ?></code></td>
								<td><input type="checkbox" name="booking_fields[<?php echo esc_attr( $field_key ); ?>][enabled]" value="1" <?php checked( $locked || ! empty( $current['enabled'] ) ); ?> <?php disabled( $locked ); ?> /></td>
								<td><input type="checkbox" name="booking_fields[<?php echo esc_attr( $field_key ); ?>][required]" value="1" <?php checked( $locked || ! empty( $current['required'] ) ); ?> <?php disabled( $locked ); ?> /></td>
								<td><input type="text" class="regular-text" name="booking_fields[<?php echo esc_attr( $field_key ); ?>][label]" value="<?php echo esc_attr( (string) $current['label'] ); ?>" /></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<?php submit_button( __( 'Save Form Fields', 'schedule-harbor' ) ); ?>
			</form>
		</div>
		<?php
	}

	public function render_appointments_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized request.', 'schedule-harbor' ) );
		}

		global $wpdb;
		$table = $wpdb->prefix . 'quick_schedule_appointments';
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i ORDER BY created_at DESC LIMIT 500", $table ) );
		$settings = $this->get_settings();
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Schedule Harbor Appointments', 'schedule-harbor' ); ?></h1>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php echo esc_html__( 'ID', 'schedule-harbor' ); ?></th>
						<th><?php echo esc_html__( 'Quote ID', 'schedule-harbor' ); ?></th>
						<th><?php echo esc_html__( 'Client', 'schedule-harbor' ); ?></th>
						<th><?php echo esc_html__( 'Appointment', 'schedule-harbor' ); ?></th>
						<th><?php echo esc_html__( 'Base', 'schedule-harbor' ); ?></th>
						<th><?php echo esc_html__( 'Fee', 'schedule-harbor' ); ?></th>
						<th><?php echo esc_html__( 'Total Due', 'schedule-harbor' ); ?></th>
						<th><?php echo esc_html__( 'Status', 'schedule-harbor' ); ?></th>
						<th><?php echo esc_html__( 'Created', 'schedule-harbor' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $rows ) ) : ?>
						<tr><td colspan="9"><?php echo esc_html__( 'No appointments yet.', 'schedule-harbor' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $rows as $row ) : ?>
							<tr>
								<td><?php echo esc_html( (string) $row->id ); ?></td>
								<td><?php echo esc_html( (string) $row->quote_id ); ?></td>
								<td><?php echo esc_html( (string) $row->client_name . ' (' . (string) $row->client_email . ')' ); ?></td>
								<td><?php echo esc_html( (string) $row->appointment_at ); ?></td>
								<td><?php echo esc_html( number_format_i18n( (float) $row->base_amount, 2 ) ); ?></td>
								<td><?php echo esc_html( number_format_i18n( (float) $row->stripe_fee_amount, 2 ) ); ?></td>
								<td><?php echo esc_html( number_format_i18n( (float) $row->total_due, 2 ) ); ?></td>
								<td><?php echo esc_html( (string) $row->status ); ?></td>
								<td><?php echo esc_html( (string) $row->created_at ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized request.', 'schedule-harbor' ) );
		}

		$settings = $this->get_settings();
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Schedule Harbor Settings', 'schedule-harbor' ); ?></h1>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="rclsh_save_settings" />
				<?php wp_nonce_field( 'rclsh_save_settings', 'rclsh_save_settings_nonce' ); ?>
				<table class="form-table">
					<tr>
						<th><label for="rclsh-consultation-fee"><?php echo esc_html__( 'Consultation Fee (Due Today)', 'schedule-harbor' ); ?></label></th>
						<td>
							<input id="rclsh-consultation-fee" type="number" min="0" step="0.01" class="small-text" name="consultation_fee" value="<?php echo esc_attr( $settings['consultation_fee'] ); ?>" />
							<p class="description"><?php echo esc_html__( 'This fee is server-enforced and not editable on the client booking form.', 'schedule-harbor' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><label for="rclsh-admin-email"><?php echo esc_html__( 'Admin Email', 'schedule-harbor' ); ?></label></th>
						<td><input id="rclsh-admin-email" type="email" class="regular-text" name="admin_email" value="<?php echo esc_attr( $settings['admin_email'] ); ?>" /></td>
					</tr>
                    <tr>
                        <th scope="row"><?php esc_html_e( 'Notifications', 'schedule-harbor' ); ?></th>
                        <td><label><input type="checkbox" name="enable_notifications" value="1" <?php checked( ! empty( $settings['enable_notifications'] ) ); ?> /> <?php esc_html_e( 'Email the administrator for new requests', 'schedule-harbor' ); ?></label></td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e( 'WooCommerce Payments', 'schedule-harbor' ); ?></th>
                        <td><label><input type="checkbox" name="enable_woocommerce_payments" value="1" <?php checked( ! empty( $settings['enable_woocommerce_payments'] ) ); ?> /> <?php esc_html_e( 'Offer payment links through WooCommerce when an amount is due', 'schedule-harbor' ); ?></label></td>
                    </tr>
					<tr>
						<th><?php echo esc_html__( 'Quote Harbor Integration', 'schedule-harbor' ); ?></th>
						<td><label><input type="checkbox" name="quick_quotes_integration_enabled" value="1" <?php checked( '1', $settings['quick_quotes_integration_enabled'] ); ?> /> <?php echo esc_html__( 'Accept signed consultation links from Quote Harbor.', 'schedule-harbor' ); ?></label></td>
					</tr>
					
				</table>
				<?php submit_button( __( 'Save Settings', 'schedule-harbor' ) ); ?>
			</form>
			<hr />
		</div>
		<?php
	}

	public function handle_save_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized request.', 'schedule-harbor' ) );
		}

		check_admin_referer( 'rclsh_save_settings', 'rclsh_save_settings_nonce' );
        $settings = $this->get_settings();
        $fee = sanitize_text_field( wp_unslash( $_POST['consultation_fee'] ?? '0' ) );
        $settings['consultation_fee'] = is_numeric( $fee ) ? number_format( min( 99999999.99, max( 0, (float) $fee ) ), 2, '.', '' ) : '0.00';
        $settings['admin_email'] = sanitize_email( wp_unslash( $_POST['admin_email'] ?? '' ) );
        $settings['enable_notifications'] = empty( $_POST['enable_notifications'] ) ? 0 : 1;
        $settings['enable_woocommerce_payments'] = empty( $_POST['enable_woocommerce_payments'] ) ? 0 : 1;
        $settings['quick_quotes_integration_enabled'] = empty( $_POST['quick_quotes_integration_enabled'] ) ? '0' : '1';
        update_option( RCLSH_OPTION_SETTINGS, $settings, false );

		wp_safe_redirect( admin_url( 'admin.php?page=schedule-harbor-settings' ) );
		exit;
	}

	public function handle_create_schedule_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized request.', 'schedule-harbor' ) );
		}

		check_admin_referer( 'rclsh_create_schedule_page', 'rclsh_create_schedule_page_nonce' );

		$title = isset( $_POST['page_title'] ) ? sanitize_text_field( wp_unslash( $_POST['page_title'] ) ) : '';
		$status = isset( $_POST['page_status'] ) ? sanitize_key( wp_unslash( $_POST['page_status'] ) ) : 'publish';
		if ( '' === $title ) {
			$title = __( 'Book Consultation', 'schedule-harbor' );
		}
		if ( ! in_array( $status, array( 'publish', 'draft' ), true ) ) {
			$status = 'publish';
		}

		$page_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_title'   => $title,
				'post_status'  => $status,
				'post_content' => '[schedule_harbor_page]',
			),
			true
		);

		$redirect_url = admin_url( 'admin.php?page=schedule-harbor-page-template' );
		if ( ! is_wp_error( $page_id ) && $page_id > 0 ) {
			$redirect_url = add_query_arg( 'rclsh_created_page', (int) $page_id, $redirect_url );
		}

		wp_safe_redirect( $redirect_url );
		exit;
	}

	public function render_style_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized request.', 'schedule-harbor' ) );
		}

		$settings = $this->get_settings();
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Schedule Harbor Style', 'schedule-harbor' ); ?></h1>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="rclsh_save_style" />
				<?php wp_nonce_field( 'rclsh_save_style', 'rclsh_save_style_nonce' ); ?>
				<textarea name="custom_booking_css" rows="18" class="large-text code"><?php echo esc_textarea( (string) $settings['custom_booking_css'] ); ?></textarea>
				<?php submit_button( __( 'Save Style', 'schedule-harbor' ) ); ?>
			</form>
		</div>
		<?php
	}

	public function handle_save_style() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized request.', 'schedule-harbor' ) );
		}

		check_admin_referer( 'rclsh_save_style', 'rclsh_save_style_nonce' );
		$settings = $this->get_settings();
		$settings['custom_booking_css'] = isset( $_POST['custom_booking_css'] ) ? wp_kses_post( (string) wp_unslash( $_POST['custom_booking_css'] ) ) : '';
		update_option( RCLSH_OPTION_SETTINGS, $settings );
		wp_safe_redirect( admin_url( 'admin.php?page=schedule-harbor-style' ) );
		exit;
	}

	public function handle_save_template_fields() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized request.', 'schedule-harbor' ) );
		}

		check_admin_referer( 'rclsh_save_template_fields', 'rclsh_save_template_fields_nonce' );
		$settings = $this->get_settings();
		$defaults = $this->get_default_booking_fields();
		// Each known field definition is sanitized below.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$input_fields = isset( $_POST['booking_fields'] ) && is_array( $_POST['booking_fields'] ) ? wp_unslash( $_POST['booking_fields'] ) : array();
		$saved_fields = array();

		foreach ( $defaults as $field_key => $default_config ) {
			$incoming = isset( $input_fields[ $field_key ] ) && is_array( $input_fields[ $field_key ] ) ? $input_fields[ $field_key ] : array();
			$saved_fields[ $field_key ] = array(
				'enabled'  => ! empty( $incoming['enabled'] ) ? 1 : 0,
				'required' => ! empty( $incoming['required'] ) ? 1 : 0,
				'label'    => isset( $incoming['label'] ) ? sanitize_text_field( (string) $incoming['label'] ) : (string) $default_config['label'],
			);
		}

        foreach ( array( 'client_name', 'client_email', 'appointment_at' ) as $key ) {
            $saved_fields[ $key ]['enabled'] = 1;
            $saved_fields[ $key ]['required'] = 1;
        }

		$settings['booking_fields'] = $saved_fields;
		update_option( RCLSH_OPTION_SETTINGS, $settings );
		wp_safe_redirect( admin_url( 'admin.php?page=schedule-harbor-page-template' ) );
		exit;
	}

    private function get_settings() {
        return rclsh_get_settings();
    }

    private function get_default_booking_fields() {
        return rclsh_default_booking_fields();
    }
}
