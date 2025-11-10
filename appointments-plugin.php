<?php
/*
Plugin Name: Appointments Booking
Plugin URI:  https://example.com/
Description: Appointment booking plugin with integrations and Jalali calendar support (skeleton).
Version:     1.0.0
Author:      Your Name
Text Domain: appointments-booking
Domain Path: /languages
*/

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

/**
 * Plugin constants
 */
if (! defined('APPT_PLUGIN_FILE')) {
    define('APPT_PLUGIN_FILE', __FILE__);
}
if (! defined('APPT_PLUGIN_DIR')) {
    define('APPT_PLUGIN_DIR', plugin_dir_path(APPT_PLUGIN_FILE));
}
if (! defined('APPT_PLUGIN_URL')) {
    define('APPT_PLUGIN_URL', plugin_dir_url(APPT_PLUGIN_FILE));
}
if (! defined('APPT_PLUGIN_VERSION')) {
    define('APPT_PLUGIN_VERSION', '1.0.0');
}

/**
 * Load text domain for translations
 */
add_action('init', function () {
    load_plugin_textdomain('appointments-booking', false, basename(dirname(APPT_PLUGIN_FILE)) . '/languages');
});

/**
 * Activation hook - create custom tables using dbDelta
 */
register_activation_hook(APPT_PLUGIN_FILE, function () {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $charset_collate = $wpdb->get_charset_collate();

    // bookings table
    $table_bookings = $wpdb->prefix . 'appointments_bookings';
    $sql1 = "CREATE TABLE {$table_bookings} (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        service_id BIGINT(20) UNSIGNED NOT NULL,
        provider_id BIGINT(20) UNSIGNED NOT NULL,
        user_id BIGINT(20) UNSIGNED NULL,
        start_datetime DATETIME NOT NULL,
        end_datetime DATETIME NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'confirmed',
        metadata LONGTEXT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY provider_start (provider_id, start_datetime)
    ) {$charset_collate};";

    // services table (optional)
    $table_services = $wpdb->prefix . 'appointments_services';
    $sql2 = "CREATE TABLE {$table_services} (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        post_id BIGINT(20) UNSIGNED NULL,
        title TEXT,
        duration_minutes INT DEFAULT 30,
        price_cents BIGINT DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) {$charset_collate};";

    // providers table (optional)
    $table_providers = $wpdb->prefix . 'appointments_providers';
    $sql3 = "CREATE TABLE {$table_providers} (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        post_id BIGINT(20) UNSIGNED NULL,
        user_id BIGINT(20) UNSIGNED NULL,
        display_name TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) {$charset_collate};";

    dbDelta($sql1);
    dbDelta($sql2);
    dbDelta($sql3);

    // default options
    if (false === get_option('appointments_settings')) {
        $defaults = array(
            'integrations' => array(),
            'calendar_mode' => 'jalali', // jalali or gregorian
            'sms_reminder_enabled' => true,
            'reminder_before_hours' => 24,
        );
        add_option('appointments_settings', $defaults);
    }
});

/**
 * Deactivation cleanup (not destructive)
 */
register_deactivation_hook(APPT_PLUGIN_FILE, function () {
    // unschedule cron events if any
    wp_clear_scheduled_hook('appointments_send_reminders');
});

/**
 * Simple autoload/require for includes
 */
$includes = array(
    'includes/loader.php',             // should include models and helpers
    'includes/integrations-manager.php', // optional manager
    'admin/admin-pages.php',           // admin UI
    'rest/rest-routes.php',            // rest endpoints
    'public/shortcodes.php',           // shortcodes and frontend
);

foreach ($includes as $file) {
    $path = APPT_PLUGIN_DIR . $file;
    if (file_exists($path)) {
        require_once $path;
    }
}

/**
 * If loader not exists, provide minimal stubs so activation won't fatal.
 * (Better to place real files under includes/)
 */
if (! file_exists(APPT_PLUGIN_DIR . 'includes/loader.php')) {
    // model stubs
    if (! class_exists('Appointments_Service_Model')) {
        class Appointments_Service_Model {
            public function get_all() { return array(); }
        }
    }
    if (! class_exists('Appointments_Provider_Model')) {
        class Appointments_Provider_Model {
            public function get_all() { return array(); }
        }
    }
    if (! class_exists('Appointments_Booking_Model')) {
        class Appointments_Booking_Model {
            public function create($data = array()) {
                global $wpdb;
                $table = $wpdb->prefix . 'appointments_bookings';
                $wpdb->insert($table, array(
                    'service_id' => $data['service_id'],
                    'provider_id' => $data['provider_id'],
                    'user_id' => isset($data['user_id']) ? $data['user_id'] : null,
                    'start_datetime' => $data['start_datetime'],
                    'end_datetime' => $data['end_datetime'],
                    'status' => isset($data['status']) ? $data['status'] : 'confirmed',
                    'metadata' => maybe_serialize(isset($data['metadata']) ? $data['metadata'] : array()),
                ));
                return $wpdb->insert_id;
            }
        }
    }
}

/**
 * Encryption helpers for storing API keys securely
 * Requires APPT_PLUGIN_SECRET defined in wp-config.php
 */
if (! function_exists('appts_encrypt')) {
    function appts_encrypt($plaintext) {
        $secret = defined('APPT_PLUGIN_SECRET') ? APPT_PLUGIN_SECRET : '';
        if (empty($secret) || empty($plaintext)) return $plaintext;
        $method = 'AES-256-CBC';
        $key = hash('sha256', $secret, true);
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length($method));
        $cipher = openssl_encrypt($plaintext, $method, $key, OPENSSL_RAW_DATA, $iv);
        if ($cipher === false) return $plaintext;
        // store iv + cipher in base64
        return base64_encode($iv . $cipher);
    }
}
if (! function_exists('appts_decrypt')) {
    function appts_decrypt($b64) {
        $secret = defined('APPT_PLUGIN_SECRET') ? APPT_PLUGIN_SECRET : '';
        if (empty($secret) || empty($b64)) return $b64;
        $method = 'AES-256-CBC';
        $key = hash('sha256', $secret, true);
        $data = base64_decode($b64);
        $ivlen = openssl_cipher_iv_length($method);
        $iv = substr($data, 0, $ivlen);
        $cipher = substr($data, $ivlen);
        $plain = openssl_decrypt($cipher, $method, $key, OPENSSL_RAW_DATA, $iv);
        return $plain === false ? $b64 : $plain;
    }
}

/**
 * Admin: add menu pages (if admin file not exists, add minimal menu)
 */
add_action('admin_menu', function () {
    if (current_user_can('manage_options')) {
        add_menu_page(
            __('Appointments', 'appointments-booking'),
            __('Appointments', 'appointments-booking'),
            'manage_options',
            'appointments_main',
            'appts_admin_dashboard',
            'dashicons-calendar-alt',
            26
        );
        add_submenu_page('appointments_main', __('Bookings','appointments-booking'), __('Bookings','appointments-booking'), 'manage_options', 'appointments_bookings', 'appts_admin_bookings');
        add_submenu_page('appointments_main', __('Settings','appointments-booking'), __('Settings','appointments-booking'), 'manage_options', 'appointments_settings', 'appts_admin_settings');
    }
});

/* Minimal admin callbacks if admin files missing */
if (! function_exists('appts_admin_dashboard')) {
    function appts_admin_dashboard() {
        echo '<div class="wrap"><h1>'.esc_html__('Appointments Dashboard','appointments-booking').'</h1><p>'.esc_html__('Place your admin dashboard here.','appointments-booking').'</p></div>';
    }
}
if (! function_exists('appts_admin_bookings')) {
    function appts_admin_bookings() {
        echo '<div class="wrap"><h1>'.esc_html__('Bookings','appointments-booking').'</h1><p>'.esc_html__('Booking list will appear here.','appointments-booking').'</p></div>';
    }
}
if (! function_exists('appts_admin_settings')) {
    function appts_admin_settings() {
        // simple settings UI to edit basic plugin options
        if (! current_user_can('manage_options')) {
            wp_die(__('Not allowed', 'appointments-booking'));
        }
        if (isset($_POST['appts_settings_nonce']) && wp_verify_nonce($_POST['appts_settings_nonce'], 'appts_save_settings')) {
            $opts = get_option('appointments_settings', array());
            $opts['calendar_mode'] = sanitize_text_field($_POST['calendar_mode'] ?? 'jalali');
            $opts['sms_reminder_enabled'] = isset($_POST['sms_reminder_enabled']) ? true : false;
            update_option('appointments_settings', $opts);
            echo '<div class="updated"><p>'.esc_html__('Settings saved','appointments-booking').'</p></div>';
        }
        $opts = get_option('appointments_settings', array('calendar_mode' => 'jalali', 'sms_reminder_enabled' => true));
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Appointments Settings', 'appointments-booking'); ?></h1>
            <form method="post">
                <?php wp_nonce_field('appts_save_settings', 'appts_settings_nonce'); ?>
                <table class="form-table">
                    <tr>
                        <th><?php esc_html_e('Calendar mode', 'appointments-booking'); ?></th>
                        <td>
                            <select name="calendar_mode">
                                <option value="jalali" <?php selected($opts['calendar_mode'] ?? 'jalali', 'jalali'); ?>><?php esc_html_e('Jalali (Persian)', 'appointments-booking'); ?></option>
                                <option value="gregorian" <?php selected($opts['calendar_mode'] ?? 'jalali', 'gregorian'); ?>><?php esc_html_e('Gregorian', 'appointments-booking'); ?></option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e('Enable SMS reminders', 'appointments-booking'); ?></th>
                        <td>
                            <input type="checkbox" name="sms_reminder_enabled" value="1" <?php checked(! empty($opts['sms_reminder_enabled']), true); ?> />
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}

/**
 * Enqueue admin and frontend assets (if files exist)
 */
add_action('admin_enqueue_scripts', function ($hook) {
    // enqueue admin scripts/styles if present
    $script = APPT_PLUGIN_DIR . 'assets/js/admin.js';
    $style = APPT_PLUGIN_DIR . 'assets/css/admin.css';
    if (file_exists($script)) {
        wp_enqueue_script('appts-admin-js', APPT_PLUGIN_URL . 'assets/js/admin.js', array('jquery'), APPT_PLUGIN_VERSION, true);
    }
    if (file_exists($style)) {
        wp_enqueue_style('appts-admin-css', APPT_PLUGIN_URL . 'assets/css/admin.css', array(), APPT_PLUGIN_VERSION);
    }
});
add_action('wp_enqueue_scripts', function () {
    $script = APPT_PLUGIN_DIR . 'assets/js/front.js';
    $style = APPT_PLUGIN_DIR . 'assets/css/front.css';
    if (file_exists($script)) {
        wp_enqueue_script('appts-front-js', APPT_PLUGIN_URL . 'assets/js/front.js', array('jquery'), APPT_PLUGIN_VERSION, true);
        // localize settings for front-end (including nonce)
        wp_localize_script('appts-front-js', 'appts_front', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'rest_base' => esc_url_raw(rest_url('wp-appointments/v1/')),
            'nonce' => wp_create_nonce('wp_rest'),
            'calendar_mode' => get_option('appointments_settings')['calendar_mode'] ?? 'jalali',
        ));
    }
    if (file_exists($style)) {
        wp_enqueue_style('appts-front-css', APPT_PLUGIN_URL . 'assets/css/front.css', array(), APPT_PLUGIN_VERSION);
    }
});

/**
 * Register a shortcode for booking form
 */
add_shortcode('appointments_booking_form', function ($atts = array()) {
    $atts = shortcode_atts(array(
        'service' => '',
        'provider' => '',
    ), $atts, 'appointments_booking_form');

    ob_start();
    // Load template override if theme provides it
    $template = locate_template('appointments/booking-form.php');
    if ($template) {
        include $template;
    } else {
        // fallback simple form
        ?>
        <form id="appts-booking-form" method="post">
            <?php wp_nonce_field('appts_book_now', 'appts_nonce'); ?>
            <input type="hidden" name="service_id" value="<?php echo esc_attr($atts['service']); ?>" />
            <input type="hidden" name="provider_id" value="<?php echo esc_attr($atts['provider']); ?>" />
            <p><label><?php esc_html_e('Date & Time', 'appointments-booking'); ?></label><br/>
            <input type="text" name="start_datetime" placeholder="<?php esc_attr_e('YYYY-MM-DD HH:MM', 'appointments-booking'); ?>" required /></p>
            <p><label><?php esc_html_e('Your name', 'appointments-booking'); ?></label><br/>
            <input type="text" name="customer_name" required /></p>
            <p><label><?php esc_html_e('Your email', 'appointments-booking'); ?></label><br/>
            <input type="email" name="customer_email" required /></p>
            <p><button type="submit"><?php esc_html_e('Book now', 'appointments-booking'); ?></button></p>
        </form>
        <?php
    }
    return ob_get_clean();
});

/**
 * Handle form submit via admin-post (non-REST fallback)
 */
add_action('admin_post_nopriv_appts_book_now', 'appts_handle_booking_submit');
add_action('admin_post_appts_book_now', 'appts_handle_booking_submit');

if (! function_exists('appts_handle_booking_submit')) {
    function appts_handle_booking_submit() {
        if (! isset($_POST['appts_nonce']) || ! wp_verify_nonce($_POST['appts_nonce'], 'appts_book_now')) {
            wp_die(__('Invalid request', 'appointments-booking'));
        }
        $service_id = intval($_POST['service_id'] ?? 0);
        $provider_id = intval($_POST['provider_id'] ?? 0);
        $start = sanitize_text_field($_POST['start_datetime'] ?? '');
        $user_id = get_current_user_id() ?: null;

        // simple create (production: use booking model and concurrency checks)
        global $wpdb;
        $table = $wpdb->prefix . 'appointments_bookings';
        $end = date('Y-m-d H:i:s', strtotime($start . ' +30 minutes'));
        $wpdb->insert($table, array(
            'service_id' => $service_id,
            'provider_id' => $provider_id,
            'user_id' => $user_id,
            'start_datetime' => $start,
            'end_datetime' => $end,
            'status' => 'confirmed',
        ));
        // redirect back
        wp_safe_redirect(add_query_arg('appts_success', '1', wp_get_referer() ?: home_url('/')));
        exit;
    }
}

/**
 * Register simple REST routes if rest-routes.php not present
 */
add_action('rest_api_init', function () {
    if (file_exists(APPT_PLUGIN_DIR . 'rest/rest-routes.php')) {
        return; // rest routes handled in file
    }
    register_rest_route('wp-appointments/v1', '/availability', array(
        'methods' => 'GET',
        'callback' => function ($request) {
            // sample response - production: compute availability
            $args = $request->get_params();
            $calendar = $args['calendar'] ?? 'jalali';
            $slots = array(
                array('start' => '2025-11-11T09:00:00+00:00', 'end' => '2025-11-11T09:30:00+00:00'),
                array('start' => '2025-11-11T10:00:00+00:00', 'end' => '2025-11-11T10:30:00+00:00'),
            );
            // optionally add display_jalali if requested (frontend may convert)
            if ($calendar === 'jalali') {
                foreach ($slots as &$s) {
                    // placeholder: frontend or server conversion required
                    $s['display_jalali'] = $s['start']; // replace with actual jalali formatted
                }
            }
            return rest_ensure_response(array('slots' => $slots));
        },
        'permission_callback' => '__return_true',
    ));
});

/**
 * Cron job to send reminders (register hook)
 */
add_action('appointments_send_reminders', function () {
    // discovery of upcoming bookings and send reminders (wp_mail or SMS via drivers)
    // (Left as TODO; connect to integrations manager)
});

/**
 * Provide some filter/action hooks for extensibility
 */
do_action('appointments_loaded');

/**
 * Basic error handler: if fatal error occurs during plugin load, WP will show generic message.
 * For debugging enable WP_DEBUG and check wp-content/debug.log
 */

