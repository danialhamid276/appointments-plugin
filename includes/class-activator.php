<?php

class Appointments_Activator {
    
    public static function activate() {
        self::create_tables();
        self::set_default_options();
        flush_rewrite_rules();
    }
    
    private static function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        $tables = Appointments_Database::get_tables();
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        
        // Table: appointments_services
        $sql_services = "CREATE TABLE {$tables['services']} (
            id BIGINT(20) NOT NULL AUTO_INCREMENT,
            name VARCHAR(255) NOT NULL,
            description TEXT,
            duration INT NOT NULL DEFAULT 30,
            price DECIMAL(10,2) DEFAULT 0,
            currency VARCHAR(10) DEFAULT 'IRR',
            is_active TINYINT(1) DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";
        
        // Table: appointments_providers
        $sql_providers = "CREATE TABLE {$tables['providers']} (
            id BIGINT(20) NOT NULL AUTO_INCREMENT,
            user_id BIGINT(20),
            full_name VARCHAR(255) NOT NULL,
            email VARCHAR(255),
            phone VARCHAR(20),
            specialization VARCHAR(255),
            working_hours TEXT,
            is_active TINYINT(1) DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            FOREIGN KEY (user_id) REFERENCES {$wpdb->users}(ID) ON DELETE SET NULL
        ) $charset_collate;";
        
        // Table: appointments_bookings
        $sql_bookings = "CREATE TABLE {$tables['bookings']} (
            id BIGINT(20) NOT NULL AUTO_INCREMENT,
            service_id BIGINT(20) NOT NULL,
            provider_id BIGINT(20) NOT NULL,
            customer_name VARCHAR(255) NOT NULL,
            customer_email VARCHAR(255),
            customer_phone VARCHAR(20) NOT NULL,
            appointment_date DATE NOT NULL,
            appointment_time TIME NOT NULL,
            duration INT NOT NULL DEFAULT 30,
            status ENUM('pending', 'confirmed', 'cancelled', 'completed') DEFAULT 'pending',
            notes TEXT,
            price DECIMAL(10,2),
            currency VARCHAR(10) DEFAULT 'IRR',
            payment_status ENUM('pending', 'paid', 'failed', 'refunded') DEFAULT 'pending',
            payment_gateway VARCHAR(50),
            transaction_id VARCHAR(255),
            sms_sent TINYINT(1) DEFAULT 0,
            email_sent TINYINT(1) DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            FOREIGN KEY (service_id) REFERENCES {$tables['services']}(id) ON DELETE CASCADE,
            FOREIGN KEY (provider_id) REFERENCES {$tables['providers']}(id) ON DELETE CASCADE,
            INDEX idx_date_time (appointment_date, appointment_time),
            INDEX idx_status (status),
            INDEX idx_customer_phone (customer_phone)
        ) $charset_collate;";
        
        // Table: appointments_settings
        $sql_settings = "CREATE TABLE {$tables['settings']} (
            id BIGINT(20) NOT NULL AUTO_INCREMENT,
            setting_key VARCHAR(255) NOT NULL,
            setting_value LONGTEXT,
            setting_type ENUM('string', 'array', 'object') DEFAULT 'string',
            is_encrypted TINYINT(1) DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY unique_key (setting_key)
        ) $charset_collate;";
        
        dbDelta($sql_services);
        dbDelta($sql_providers);
        dbDelta($sql_bookings);
        dbDelta($sql_settings);
        
        // Insert default services
        self::insert_default_data();
    }
    
    private static function insert_default_data() {
        $tables = Appointments_Database::get_tables();
        global $wpdb;
        
        // Check if services already exist
        $existing_services = $wpdb->get_var("SELECT COUNT(*) FROM {$tables['services']}");
        
        if ($existing_services == 0) {
            $default_services = array(
                array(
                    'name' => 'مشاوره عمومی',
                    'description' => 'مشاوره عمومی و راهنمایی',
                    'duration' => 30,
                    'price' => 0
                ),
                array(
                    'name' => 'ویزیت تخصصی',
                    'description' => 'ویزیت تخصصی با متخصص',
                    'duration' => 45,
                    'price' => 50000
                )
            );
            
            foreach ($default_services as $service) {
                $wpdb->insert(
                    $tables['services'],
                    $service
                );
            }
        }
        
        // Check if providers already exist
        $existing_providers = $wpdb->get_var("SELECT COUNT(*) FROM {$tables['providers']}");
        
        if ($existing_providers == 0) {
            $default_providers = array(
                array(
                    'full_name' => 'دکتر نمونه یک',
                    'email' => 'provider1@example.com',
                    'phone' => '09123456789',
                    'specialization' => 'متخصص عمومی'
                ),
                array(
                    'full_name' => 'دکتر نمونه دو',
                    'email' => 'provider2@example.com',
                    'phone' => '09129876543',
                    'specialization' => 'متخصص تخصصی'
                )
            );
            
            foreach ($default_providers as $provider) {
                $wpdb->insert(
                    $tables['providers'],
                    $provider
                );
            }
        }
    }
    
    private static function set_default_options() {
        $default_options = array(
            'appointments_version' => APPOINTMENTS_PLUGIN_VERSION,
            'timezone' => 'Asia/Tehran',
            'date_format' => 'jalali',
            'currency' => 'IRR',
            'sms_enabled' => '0',
            'payment_enabled' => '0',
            'booking_buffer' => '15'
        );
        
        foreach ($default_options as $key => $value) {
            if (get_option('appointments_' . $key) === false) {
                add_option('appointments_' . $key, $value);
            }
        }
    }
}

// Add to the create_tables method
private function create_tables() {
    global $wpdb;
    
    $charset_collate = $wpdb->get_charset_collate();
    $tables = Appointments_Database::get_tables();
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    
    // ... existing table creation code ...
    
    // Create logs table
    $logger = new Appointments_Logger();
    $logger->create_log_table();
    
    // ... rest of the method ...
}