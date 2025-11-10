<?php

class Appointments_Admin {
    
    private $service_model;
    private $provider_model;
    private $booking_model;
    private $settings_model;
    
    public function __construct() {
        $this->load_models();
        
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('admin_init', array($this, 'handle_forms'));
        add_action('wp_ajax_appointments_admin_actions', array($this, 'handle_ajax_actions'));
    }
    
    private function load_models() {
        $this->service_model = new Service_Model();
        $this->provider_model = new Provider_Model();
        $this->booking_model = new Booking_Model();
        $this->settings_model = new Settings_Model();
    }
    
    public function add_admin_menu() {
        add_menu_page(
            __('Appointments', 'appointments-booking'),
            __('Appointments', 'appointments-booking'),
            'manage_options',
            'appointments',
            array($this, 'dashboard_page'),
            'dashicons-calendar-alt',
            30
        );
        
        add_submenu_page(
            'appointments',
            __('Dashboard', 'appointments-booking'),
            __('Dashboard', 'appointments-booking'),
            'manage_options',
            'appointments',
            array($this, 'dashboard_page')
        );
        
        add_submenu_page(
            'appointments',
            __('All Bookings', 'appointments-booking'),
            __('All Bookings', 'appointments-booking'),
            'manage_options',
            'appointments-bookings',
            array($this, 'bookings_page')
        );
        
        add_submenu_page(
            'appointments',
            __('Services', 'appointments-booking'),
            __('Services', 'appointments-booking'),
            'manage_options',
            'appointments-services',
            array($this, 'services_page')
        );
        
        add_submenu_page(
            'appointments',
            __('Providers', 'appointments-booking'),
            __('Providers', 'appointments-booking'),
            'manage_options',
            'appointments-providers',
            array($this, 'providers_page')
        );
        
        add_submenu_page(
            'appointments',
            __('Settings', 'appointments-booking'),
            __('Settings', 'appointments-booking'),
            'manage_options',
            'appointments-settings',
            array($this, 'settings_page')
        );
    }
    
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'appointments') === false) {
            return;
        }
        
        wp_enqueue_style(
            'appointments-admin',
            APPOINTMENTS_PLUGIN_URL . 'admin/assets/css/admin.css',
            array(),
            APPOINTMENTS_PLUGIN_VERSION
        );
        
        wp_enqueue_script(
            'appointments-admin',
            APPOINTMENTS_PLUGIN_URL . 'admin/assets/js/admin.js',
            array('jquery'),
            APPOINTMENTS_PLUGIN_VERSION,
            true
        );
        
        // Localize script for AJAX
        wp_localize_script('appointments-admin', 'appointments_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('appointments_admin_nonce'),
            'confirm_delete' => __('Are you sure you want to delete this item?', 'appointments-booking')
        ));
    }
    
    public function handle_forms() {
        if (!isset($_POST['appointments_nonce']) || !wp_verify_nonce($_POST['appointments_nonce'], 'appointments_admin_action')) {
            return;
        }
        
        $action = isset($_POST['action']) ? sanitize_text_field($_POST['action']) : '';
        
        switch ($action) {
            case 'add_service':
                $this->handle_add_service();
                break;
            case 'edit_service':
                $this->handle_edit_service();
                break;
            case 'add_provider':
                $this->handle_add_provider();
                break;
            case 'edit_provider':
                $this->handle_edit_provider();
                break;
            case 'update_booking_status':
                $this->handle_update_booking_status();
                break;
        }
    }
    
    public function handle_ajax_actions() {
        check_ajax_referer('appointments_admin_nonce', 'nonce');
        
        $action = isset($_POST['ajax_action']) ? sanitize_text_field($_POST['ajax_action']) : '';
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        switch ($action) {
            case 'delete_service':
                $this->ajax_delete_service($id);
                break;
            case 'toggle_service_status':
                $this->ajax_toggle_service_status($id);
                break;
            case 'delete_provider':
                $this->ajax_delete_provider($id);
                break;
            case 'toggle_provider_status':
                $this->ajax_toggle_provider_status($id);
                break;
            case 'delete_booking':
                $this->ajax_delete_booking($id);
                break;
            case 'get_booking_details':
                $this->ajax_get_booking_details($id);
                break;
        }
        
        wp_die();
    }
    
    // Dashboard Page
    public function dashboard_page() {
        $today_appointments = $this->booking_model->get_todays_appointments();
        $upcoming_appointments = $this->booking_model->get_upcoming_appointments(7);
        $pending_bookings = $this->booking_model->get_by_status('pending', 10);
        $total_services = count($this->service_model->get_all(false));
        $total_providers = count($this->provider_model->get_all(false));
        
        include APPOINTMENTS_PLUGIN_PATH . 'admin/views/dashboard.php';
    }
    
    // Bookings Page
    public function bookings_page() {
        $page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $limit = 20;
        $offset = ($page - 1) * $limit;
        
        $bookings = $this->booking_model->get_all($limit, $offset);
        $total_bookings = $this->get_total_bookings_count();
        $total_pages = ceil($total_bookings / $limit);
        
        include APPOINTMENTS_PLUGIN_PATH . 'admin/views/bookings.php';
    }
    
    // Services Page
    public function services_page() {
        $action = isset($_GET['action']) ? sanitize_text_field($_GET['action']) : 'list';
        $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        
        switch ($action) {
            case 'add':
            case 'edit':
                $service = $id ? $this->service_model->get_by_id($id) : null;
                include APPOINTMENTS_PLUGIN_PATH . 'admin/views/service-form.php';
                break;
            default:
                $services = $this->service_model->get_all(false);
                include APPOINTMENTS_PLUGIN_PATH . 'admin/views/services.php';
        }
    }
    
    // Providers Page
    public function providers_page() {
        $action = isset($_GET['action']) ? sanitize_text_field($_GET['action']) : 'list';
        $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        
        switch ($action) {
            case 'add':
            case 'edit':
                $provider = $id ? $this->provider_model->get_by_id($id) : null;
                include APPOINTMENTS_PLUGIN_PATH . 'admin/views/provider-form.php';
                break;
            default:
                $providers = $this->provider_model->get_all(false);
                include APPOINTMENTS_PLUGIN_PATH . 'admin/views/providers.php';
        }
    }
    
    // Settings Page
    public function settings_page() {
        $tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'general';
        
        include APPOINTMENTS_PLUGIN_PATH . 'admin/views/settings.php';
    }
    
    // Form Handlers
    private function handle_add_service() {
        $data = array(
            'name' => sanitize_text_field($_POST['name']),
            'description' => sanitize_textarea_field($_POST['description']),
            'duration' => intval($_POST['duration']),
            'price' => floatval($_POST['price']),
            'currency' => sanitize_text_field($_POST['currency']),
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        );
        
        if ($this->service_model->create($data)) {
            $this->add_admin_notice('Service added successfully!', 'success');
        } else {
            $this->add_admin_notice('Failed to add service.', 'error');
        }
        
        wp_redirect(admin_url('admin.php?page=appointments-services'));
        exit;
    }
    
    private function handle_edit_service() {
        $id = intval($_POST['service_id']);
        $data = array(
            'name' => sanitize_text_field($_POST['name']),
            'description' => sanitize_textarea_field($_POST['description']),
            'duration' => intval($_POST['duration']),
            'price' => floatval($_POST['price']),
            'currency' => sanitize_text_field($_POST['currency']),
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        );
        
        if ($this->service_model->update($id, $data)) {
            $this->add_admin_notice('Service updated successfully!', 'success');
        } else {
            $this->add_admin_notice('Failed to update service.', 'error');
        }
        
        wp_redirect(admin_url('admin.php?page=appointments-services'));
        exit;
    }
    
    private function handle_add_provider() {
        $data = array(
            'full_name' => sanitize_text_field($_POST['full_name']),
            'email' => sanitize_email($_POST['email']),
            'phone' => Appointments_Utilities::sanitize_phone($_POST['phone']),
            'specialization' => sanitize_text_field($_POST['specialization']),
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        );
        
        if ($this->provider_model->create($data)) {
            $this->add_admin_notice('Provider added successfully!', 'success');
        } else {
            $this->add_admin_notice('Failed to add provider.', 'error');
        }
        
        wp_redirect(admin_url('admin.php?page=appointments-providers'));
        exit;
    }
    
    private function handle_edit_provider() {
        $id = intval($_POST['provider_id']);
        $data = array(
            'full_name' => sanitize_text_field($_POST['full_name']),
            'email' => sanitize_email($_POST['email']),
            'phone' => Appointments_Utilities::sanitize_phone($_POST['phone']),
            'specialization' => sanitize_text_field($_POST['specialization']),
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        );
        
        if ($this->provider_model->update($id, $data)) {
            $this->add_admin_notice('Provider updated successfully!', 'success');
        } else {
            $this->add_admin_notice('Failed to update provider.', 'error');
        }
        
        wp_redirect(admin_url('admin.php?page=appointments-providers'));
        exit;
    }
    
    private function handle_update_booking_status() {
        $booking_id = intval($_POST['booking_id']);
        $status = sanitize_text_field($_POST['status']);
        
        if ($this->booking_model->update_status($booking_id, $status)) {
            $this->add_admin_notice('Booking status updated successfully!', 'success');
        } else {
            $this->add_admin_notice('Failed to update booking status.', 'error');
        }
        
        wp_redirect(wp_get_referer());
        exit;
    }
    
    // AJAX Handlers
    private function ajax_delete_service($id) {
        if ($this->service_model->delete($id)) {
            wp_send_json_success(array('message' => 'Service deleted successfully.'));
        } else {
            wp_send_json_error(array('message' => 'Failed to delete service.'));
        }
    }
    
    private function ajax_toggle_service_status($id) {
        if ($this->service_model->toggle_status($id)) {
            wp_send_json_success(array('message' => 'Service status updated.'));
        } else {
            wp_send_json_error(array('message' => 'Failed to update service status.'));
        }
    }
    
    private function ajax_delete_provider($id) {
        if ($this->provider_model->delete($id)) {
            wp_send_json_success(array('message' => 'Provider deleted successfully.'));
        } else {
            wp_send_json_error(array('message' => 'Failed to delete provider.'));
        }
    }
    
    private function ajax_toggle_provider_status($id) {
        if ($this->provider_model->toggle_status($id)) {
            wp_send_json_success(array('message' => 'Provider status updated.'));
        } else {
            wp_send_json_error(array('message' => 'Failed to update provider status.'));
        }
    }
    
    private function ajax_delete_booking($id) {
        if ($this->booking_model->delete($id)) {
            wp_send_json_success(array('message' => 'Booking deleted successfully.'));
        } else {
            wp_send_json_error(array('message' => 'Failed to delete booking.'));
        }
    }
    
    private function ajax_get_booking_details($id) {
        $booking = $this->booking_model->get_by_id($id);
        if ($booking) {
            wp_send_json_success(array('booking' => $booking));
        } else {
            wp_send_json_error(array('message' => 'Booking not found.'));
        }
    }
    
    // Helper Methods
    private function add_admin_notice($message, $type = 'info') {
        $notices = get_transient('appointments_admin_notices') ?: array();
        $notices[] = array('message' => $message, 'type' => $type);
        set_transient('appointments_admin_notices', $notices, 30);
    }
    
    private function get_total_bookings_count() {
        global $wpdb;
        $tables = Appointments_Database::get_tables();
        return $wpdb->get_var("SELECT COUNT(*) FROM {$tables['bookings']}");
    }
    
    public function display_admin_notices() {
        $notices = get_transient('appointments_admin_notices');
        if (!$notices) return;
        
        foreach ($notices as $notice) {
            echo '<div class="notice notice-' . esc_attr($notice['type']) . ' is-dismissible">';
            echo '<p>' . esc_html($notice['message']) . '</p>';
            echo '</div>';
        }
        
        delete_transient('appointments_admin_notices');
    }
}

// New
// Add these methods to the Appointments_Admin class

private function handle_integration_settings() {
    if (!isset($_POST['appointments_nonce']) || !wp_verify_nonce($_POST['appointments_nonce'], 'appointments_admin_action')) {
        return;
    }

    $action = isset($_POST['action']) ? sanitize_text_field($_POST['action']) : '';
    
    if ($action === 'update_integration_settings') {
        $gateway_type = sanitize_text_field($_POST['gateway_type']);
        $gateway_name = sanitize_text_field($_POST['gateway_name']);
        
        $settings = array();
        
        // Handle different gateway types
        if ($gateway_type === 'payment') {
            $settings = array(
                'enabled' => isset($_POST['enabled']) ? 1 : 0,
                'title' => sanitize_text_field($_POST['title']),
                'description' => sanitize_textarea_field($_POST['description']),
                'api_key' => sanitize_text_field($_POST['api_key']),
                'api_secret' => sanitize_text_field($_POST['api_secret']),
                'webhook_url' => sanitize_text_field($_POST['webhook_url']),
                'test_mode' => isset($_POST['test_mode']) ? 1 : 0,
                'currency' => sanitize_text_field($_POST['currency']),
                'additional_settings' => isset($_POST['additional_settings']) ? array_map('sanitize_text_field', $_POST['additional_settings']) : array()
            );
        } elseif ($gateway_type === 'sms') {
            $settings = array(
                'enabled' => isset($_POST['enabled']) ? 1 : 0,
                'title' => sanitize_text_field($_POST['title']),
                'from_number' => sanitize_text_field($_POST['from_number']),
                'api_key' => sanitize_text_field($_POST['api_key']),
                'api_secret' => sanitize_text_field($_POST['api_secret']),
                'test_mode' => isset($_POST['test_mode']) ? 1 : 0,
                'balance' => floatval($_POST['balance']),
                'additional_settings' => isset($_POST['additional_settings']) ? array_map('sanitize_text_field', $_POST['additional_settings']) : array()
            );
        }
        
        // Encrypt sensitive fields
        $settings = $this->encrypt_sensitive_fields($settings);
        
        if ($this->settings_model->update_gateway_settings($gateway_type, $gateway_name, $settings)) {
            $this->add_admin_notice('Integration settings updated successfully!', 'success');
        } else {
            $this->add_admin_notice('Failed to update integration settings.', 'error');
        }
        
        wp_redirect(wp_get_referer());
        exit;
    }
}

private function encrypt_sensitive_fields($settings) {
    $sensitive_fields = array('api_key', 'api_secret', 'webhook_secret');
    
    foreach ($sensitive_fields as $field) {
        if (isset($settings[$field]) && !empty($settings[$field])) {
            // Check if the value is already masked (contains ****)
            if (strpos($settings[$field], '****') === false) {
                $settings[$field] = $this->settings_model->encrypt_value($settings[$field]);
            } else {
                // Keep the masked value, don't update
                unset($settings[$field]);
            }
        }
    }
    
    return $settings;
}

private function decrypt_sensitive_fields($settings) {
    $sensitive_fields = array('api_key', 'api_secret', 'webhook_secret');
    
    foreach ($sensitive_fields as $field) {
        if (isset($settings[$field]) && !empty($settings[$field])) {
            $settings[$field] = $this->settings_model->decrypt_value($settings[$field]);
        }
    }
    
    return $settings;
}

// Add test connection AJAX handler
public function handle_ajax_actions() {
    check_ajax_referer('appointments_admin_nonce', 'nonce');
    
    $action = isset($_POST['ajax_action']) ? sanitize_text_field($_POST['ajax_action']) : '';
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    
    switch ($action) {
        case 'delete_service':
            $this->ajax_delete_service($id);
            break;
        case 'toggle_service_status':
            $this->ajax_toggle_service_status($id);
            break;
        case 'delete_provider':
            $this->ajax_delete_provider($id);
            break;
        case 'toggle_provider_status':
            $this->ajax_toggle_provider_status($id);
            break;
        case 'delete_booking':
            $this->ajax_delete_booking($id);
            break;
        case 'get_booking_details':
            $this->ajax_get_booking_details($id);
            break;
        case 'test_gateway_connection':
            $this->ajax_test_gateway_connection();
            break;
    }
    
    wp_die();
}

private function ajax_test_gateway_connection() {
    $gateway_type = sanitize_text_field($_POST['gateway_type']);
    $gateway_name = sanitize_text_field($_POST['gateway_name']);
    
    // Load gateway class
    $gateway_class = $this->load_gateway_class($gateway_type, $gateway_name);
    
    if (!$gateway_class) {
        wp_send_json_error(array('message' => 'Gateway not found.'));
    }
    
    try {
        if ($gateway_type === 'payment') {
            $result = $gateway_class->test_connection();
        } elseif ($gateway_type === 'sms') {
            $result = $gateway_class->get_balance();
        }
        
        if ($result) {
            wp_send_json_success(array(
                'message' => 'Connection test successful!',
                'data' => $result
            ));
        } else {
            wp_send_json_error(array('message' => 'Connection test failed.'));
        }
    } catch (Exception $e) {
        wp_send_json_error(array('message' => $e->getMessage()));
    }
}

private function load_gateway_class($gateway_type, $gateway_name) {
    $gateway_file = APPOINTMENTS_PLUGIN_PATH . "includes/gateways/{$gateway_type}/class-{$gateway_name}.php";
    
    if (!file_exists($gateway_file)) {
        return false;
    }
    
    require_once $gateway_file;
    
    $class_name = ucfirst($gateway_name) . '_' . ucfirst($gateway_type);
    
    if (!class_exists($class_name)) {
        return false;
    }
    
    $settings = $this->settings_model->get_gateway_settings($gateway_type, $gateway_name);
    $settings = $this->decrypt_sensitive_fields($settings);
    
    return new $class_name($settings);
}

// Add this to the handle_ajax_actions method
case 'get_gateway_config':
    $this->ajax_get_gateway_config();
    break;

private function ajax_get_gateway_config() {
    $gateway_type = sanitize_text_field($_POST['gateway_type']);
    $gateway_name = sanitize_text_field($_POST['gateway_name']);
    
    $gateway_info = $this->get_gateway_info($gateway_type, $gateway_name);
    $settings = $this->settings_model->get_gateway_settings($gateway_type, $gateway_name);
    $settings = $this->decrypt_sensitive_fields($settings);
    
    ob_start();
    include APPOINTMENTS_PLUGIN_PATH . 'admin/views/gateway-config.php';
    $html = ob_get_clean();
    
    wp_send_json_success(array(
        'html' => $html,
        'gateway_name' => $gateway_info['name']
    ));
}

private function get_gateway_info($gateway_type, $gateway_name) {
    $gateways = array(
        'payment' => array(
            'stripe' => array(
                'name' => 'Stripe',
                'currencies' => array('USD', 'EUR', 'GBP')
            ),
            'paypal' => array(
                'name' => 'PayPal',
                'currencies' => array('USD', 'EUR', 'GBP')
            ),
            'zarinpal' => array(
                'name' => 'ZarinPal',
                'currencies' => array('IRR')
            )
        ),
        'sms' => array(
            'twilio' => array('name' => 'Twilio'),
            'kavenegar' => array('name' => 'Kavenegar'),
            'generic' => array('name' => 'Generic HTTP API')
        )
    );
    
    return isset($gateways[$gateway_type][$gateway_name]) ? 
           $gateways[$gateway_type][$gateway_name] : 
           array('name' => $gateway_name, 'currencies' => array('USD'));
}
   

// Add to handle_forms method
case 'update_notification_settings':
    $this->handle_update_notification_settings();
    break;

// Add to handle_ajax_actions method
case 'test_notification':
    $this->ajax_test_notification();
    break;
case 'clear_notification_logs':
    $this->ajax_clear_notification_logs();
    break;
case 'reset_notification_template':
    $this->ajax_reset_notification_template();
    break;

private function handle_update_notification_settings() {
    $templates = isset($_POST['templates']) ? $_POST['templates'] : array();
    
    // Sanitize template data
    $sanitized_templates = array();
    
    foreach ($templates as $type => $channels) {
        foreach ($channels as $channel => $settings) {
            $sanitized_templates[$type][$channel]['enabled'] = !empty($settings['enabled']) ? 1 : 0;
            
            if ($channel === 'sms') {
                $sanitized_templates[$type][$channel]['message'] = sanitize_textarea_field($settings['message']);
            } elseif ($channel === 'email') {
                $sanitized_templates[$type][$channel]['subject'] = sanitize_text_field($settings['subject']);
                $sanitized_templates[$type][$channel]['message'] = wp_kses_post($settings['message']);
            }
        }
    }
    
    if ($this->settings_model->set('notification_templates', $sanitized_templates)) {
        $this->add_admin_notice('Notification settings updated successfully!', 'success');
    } else {
        $this->add_admin_notice('Failed to update notification settings.', 'error');
    }
    
    wp_redirect(wp_get_referer());
    exit;
}

private function ajax_test_notification() {
    $template_type = sanitize_text_field($_POST['template_type']);
    $test_phone = sanitize_text_field($_POST['test_phone']);
    $test_email = sanitize_email($_POST['test_email']);
    
    $notification_manager = new Notifications_Manager();
    
    $results = array();
    
    // Create test booking data
    $test_booking = (object) array(
        'id' => 999,
        'customer_name' => 'Test Customer',
        'customer_phone' => $test_phone,
        'customer_email' => $test_email,
        'service_id' => 1,
        'provider_id' => 1,
        'appointment_date' => date('Y-m-d', strtotime('+1 day')),
        'appointment_time' => '10:00:00',
        'duration' => 30,
        'price' => 50000,
        'currency' => 'IRR',
        'status' => 'confirmed',
        'payment_status' => 'paid',
        'notes' => 'Test booking for notification testing'
    );
    
    // Get template
    $templates = $notification_manager->get_notification_templates($template_type);
    $placeholders = array(
        '{booking_id}' => $test_booking->id,
        '{customer_name}' => $test_booking->customer_name,
        '{customer_phone}' => $test_booking->customer_phone,
        '{customer_email}' => $test_booking->customer_email,
        '{service_name}' => 'Test Service',
        '{provider_name}' => 'Test Provider',
        '{appointment_date}' => $test_booking->appointment_date,
        '{appointment_time}' => $test_booking->appointment_time,
        '{duration}' => $test_booking->duration,
        '{price}' => Appointments_Utilities::format_price($test_booking->price, $test_booking->currency),
        '{status}' => $test_booking->status,
        '{payment_status}' => $test_booking->payment_status,
        '{notes}' => $test_booking->notes,
        '{current_date}' => date('Y-m-d'),
        '{current_time}' => date('H:i'),
        '{site_name}' => get_bloginfo('name'),
        '{site_url}' => get_site_url()
    );
    
    // Test SMS
    if (!empty($templates['sms']['enabled']) && !empty($test_phone)) {
        $message = $notification_manager->replace_placeholders($templates['sms']['message'], $placeholders);
        $results['sms'] = $notification_manager->send_sms_notification($test_phone, $message);
    }
    
    // Test Email
    if (!empty($templates['email']['enabled']) && !empty($test_email)) {
        $subject = $notification_manager->replace_placeholders($templates['email']['subject'], $placeholders);
        $message = $notification_manager->replace_placeholders($templates['email']['message'], $placeholders);
        $results['email'] = $notification_manager->send_email_notification($test_email, $subject, $message);
    }
    
    if (!empty($results)) {
        wp_send_json_success(array(
            'message' => 'Test notifications sent successfully!',
            'results' => $results
        ));
    } else {
        wp_send_json_error(array(
            'message' => 'No notifications were sent. Please check your settings and test data.'
        ));
    }
}

private function ajax_clear_notification_logs() {
    $notification_manager = new Notifications_Manager();
    
    if ($notification_manager->clear_notification_logs()) {
        wp_send_json_success(array('message' => 'Notification logs cleared successfully.'));
    } else {
        wp_send_json_error(array('message' => 'Failed to clear notification logs.'));
    }
}

private function ajax_reset_notification_template() {
    $template_type = sanitize_text_field($_POST['template_type']);
    
    $notification_manager = new Notifications_Manager();
    $default_template = $notification_manager->get_default_template($template_type);
    
    $current_templates = $this->settings_model->get('notification_templates', array());
    $current_templates[$template_type] = $default_template;
    
    if ($this->settings_model->set('notification_templates', $current_templates)) {
        wp_send_json_success(array(
            'message' => 'Template reset to default successfully!',
            'template' => $default_template
        ));
    } else {
        wp_send_json_error(array('message' => 'Failed to reset template.'));
    }
}