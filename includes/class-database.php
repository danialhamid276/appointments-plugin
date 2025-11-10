<?php

class Appointments_Database {
    
    private static $tables = array();
    
    public static function get_tables() {
        if (empty(self::$tables)) {
            global $wpdb;
            
            self::$tables = array(
                'bookings' => $wpdb->prefix . 'appointments_bookings',
                'services' => $wpdb->prefix . 'appointments_services',
                'providers' => $wpdb->prefix . 'appointments_providers',
                'settings' => $wpdb->prefix . 'appointments_settings',
            );
        }
        
        return self::$tables;
    }
    
    public static function check_tables_exist() {
        $tables = self::get_tables();
        global $wpdb;
        
        foreach ($tables as $table) {
            $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table'") === $table;
            if (!$table_exists) {
                return false;
            }
        }
        
        return true;
    }
}