<?php

class Appointments_Models {
    
    protected $db;
    protected $tables;
    
    public function __construct() {
        global $wpdb;
        $this->db = $wpdb;
        $this->tables = Appointments_Database::get_tables();
    }
}

// Include all model files
require_once APPOINTMENTS_PLUGIN_PATH . 'includes/models/class-service-model.php';
require_once APPOINTMENTS_PLUGIN_PATH . 'includes/models/class-provider-model.php';
require_once APPOINTMENTS_PLUGIN_PATH . 'includes/models/class-booking-model.php';
require_once APPOINTMENTS_PLUGIN_PATH . 'includes/models/class-settings-model.php';