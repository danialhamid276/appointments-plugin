<?php

class Appointments_Logger {
    
    private $log_table;
    private $security;
    private $max_file_size = 10485760; // 10MB
    private $retention_days = 90;
    
    public function __construct() {
        global $wpdb;
        $this->log_table = $wpdb->prefix . 'appointments_logs';
        $this->security = new Appointments_Security();
    }
    
    /**
     * Log system event
     */
    public function log_system_event($event_type, $message, $data = [], $level = 'info') {
        return $this->add_log([
            'type' => 'system',
            'event_type' => $event_type,
            'level' => $level,
            'message' => $message,
            'data' => $this->security->mask_sensitive_data($data),
            'ip' => $this->security->get_client_ip(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'user_id' => get_current_user_id() ?: 0
        ]);
    }
    
    /**
     * Log security event
     */
    public function log_security_event($event_type, $data = [], $level = 'warning') {
        return $this->add_log([
            'type' => 'security',
            'event_type' => $event_type,
            'level' => $level,
            'message' => $this->get_security_message($event_type, $data),
            'data' => $this->security->mask_sensitive_data($data),
            'ip' => $this->security->get_client_ip(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'user_id' => get_current_user_id() ?: 0
        ]);
    }
    
    /**
     * Log payment event
     */
    public function log_payment_event($booking_id, $gateway, $event_type, $data = [], $level = 'info') {
        return $this->add_log([
            'type' => 'payment',
            'event_type' => $event_type,
            'level' => $level,
            'message' => "Payment {$event_type} for booking #{$booking_id} via {$gateway}",
            'data' => $this->security->mask_sensitive_data($data),
            'booking_id' => $booking_id,
            'gateway' => $gateway,
            'ip' => $this->security->get_client_ip(),
            'user_id' => get_current_user_id() ?: 0
        ]);
    }
    
    /**
     * Log booking event
     */
    public function log_booking_event($booking_id, $event_type, $data = [], $level = 'info') {
        return $this->add_log([
            'type' => 'booking',
            'event_type' => $event_type,
            'level' => $level,
            'message' => "Booking {$event_type} for booking #{$booking_id}",
            'data' => $this->security->mask_sensitive_data($data),
            'booking_id' => $booking_id,
            'ip' => $this->security->get_client_ip(),
            'user_id' => get_current_user_id() ?: 0
        ]);
    }
    
    /**
     * Log notification event
     */
    public function log_notification_event($type, $recipient, $message, $result, $level = 'info') {
        return $this->add_log([
            'type' => 'notification',
            'event_type' => $type,
            'level' => $level,
            'message' => "Notification {$type} sent to {$recipient}",
            'data' => $this->security->mask_sensitive_data([
                'recipient' => $recipient,
                'message_preview' => substr($message, 0, 100) . '...',
                'result' => $result
            ]),
            'ip' => $this->security->get_client_ip(),
            'user_id' => get_current_user_id() ?: 0
        ]);
    }
    
    /**
     * Add log entry to database
     */
    private function add_log($log_data) {
        global $wpdb;
        
        $defaults = [
            'type' => 'system',
            'event_type' => 'unknown',
            'level' => 'info',
            'message' => '',
            'data' => [],
            'booking_id' => 0,
            'gateway' => '',
            'ip' => '',
            'user_agent' => '',
            'user_id' => 0,
            'created_at' => current_time('mysql')
        ];
        
        $log_data = wp_parse_args($log_data, $defaults);
        
        // Serialize data
        if (is_array($log_data['data']) || is_object($log_data['data'])) {
            $log_data['data'] = json_encode($log_data['data']);
        }
        
        // Insert into database
        $result = $wpdb->insert(
            $this->log_table,
            $log_data,
            ['%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%d', '%s']
        );
        
        if (!$result) {
            // Fallback to file logging if database fails
            $this->log_to_file($log_data);
            return false;
        }
        
        // Clean up old logs periodically (1% chance)
        if (rand(1, 100) === 1) {
            $this->cleanup_old_logs();
        }
        
        return $wpdb->insert_id;
    }
    
    /**
     * Fallback file logging
     */
    private function log_to_file($log_data) {
        $upload_dir = wp_upload_dir();
        $log_dir = $upload_dir['basedir'] . '/appointments-logs';
        
        // Create log directory if it doesn't exist
        if (!file_exists($log_dir)) {
            wp_mkdir_p($log_dir);
        }
        
        $log_file = $log_dir . '/appointments-' . date('Y-m-d') . '.log';
        
        // Rotate log file if it's too large
        if (file_exists($log_file) && filesize($log_file) > $this->max_file_size) {
            $this->rotate_log_file($log_file);
        }
        
        $log_entry = sprintf(
            "[%s] %s.%s: %s %s\n",
            $log_data['created_at'],
            strtoupper($log_data['level']),
            $log_data['type'],
            $log_data['message'],
            !empty($log_data['data']) ? json_encode($log_data['data']) : ''
        );
        
        file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Rotate log file
     */
    private function rotate_log_file($log_file) {
        $backup_file = $log_file . '.' . date('Y-m-d-His') . '.bak';
        rename($log_file, $backup_file);
        
        // Clean up old backup files
        $this->cleanup_old_log_files(dirname($log_file));
    }
    
    /**
     * Clean up old log files
     */
    private function cleanup_old_log_files($log_dir) {
        $files = glob($log_dir . '/*.bak');
        $cutoff_time = time() - ($this->retention_days * 24 * 60 * 60);
        
        foreach ($files as $file) {
            if (filemtime($file) < $cutoff_time) {
                unlink($file);
            }
        }
    }
    
    /**
     * Clean up old database logs
     */
    public function cleanup_old_logs() {
        global $wpdb;
        
        $cutoff_date = date('Y-m-d H:i:s', time() - ($this->retention_days * 24 * 60 * 60));
        
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$this->log_table} WHERE created_at < %s",
            $cutoff_date
        ));
    }
    
    /**
     * Get logs with filtering
     */
    public function get_logs($args = []) {
        global $wpdb;
        
        $defaults = [
            'type' => '',
            'event_type' => '',
            'level' => '',
            'booking_id' => 0,
            'gateway' => '',
            'user_id' => 0,
            'date_from' => '',
            'date_to' => '',
            'search' => '',
            'limit' => 50,
            'offset' => 0,
            'orderby' => 'created_at',
            'order' => 'DESC'
        ];
        
        $args = wp_parse_args($args, $defaults);
        
        $where = ['1=1'];
        $params = [];
        
        if (!empty($args['type'])) {
            $where[] = 'type = %s';
            $params[] = $args['type'];
        }
        
        if (!empty($args['event_type'])) {
            $where[] = 'event_type = %s';
            $params[] = $args['event_type'];
        }
        
        if (!empty($args['level'])) {
            $where[] = 'level = %s';
            $params[] = $args['level'];
        }
        
        if (!empty($args['booking_id'])) {
            $where[] = 'booking_id = %d';
            $params[] = $args['booking_id'];
        }
        
        if (!empty($args['gateway'])) {
            $where[] = 'gateway = %s';
            $params[] = $args['gateway'];
        }
        
        if (!empty($args['user_id'])) {
            $where[] = 'user_id = %d';
            $params[] = $args['user_id'];
        }
        
        if (!empty($args['date_from'])) {
            $where[] = 'created_at >= %s';
            $params[] = $args['date_from'];
        }
        
        if (!empty($args['date_to'])) {
            $where[] = 'created_at <= %s';
            $params[] = $args['date_to'];
        }
        
        if (!empty($args['search'])) {
            $where[] = '(message LIKE %s OR data LIKE %s)';
            $search_term = '%' . $wpdb->esc_like($args['search']) . '%';
            $params[] = $search_term;
            $params[] = $search_term;
        }
        
        $where_clause = implode(' AND ', $where);
        
        $query = "SELECT * FROM {$this->log_table} WHERE {$where_clause}";
        $query .= " ORDER BY {$args['orderby']} {$args['order']}";
        $query .= " LIMIT %d OFFSET %d";
        
        $params[] = $args['limit'];
        $params[] = $args['offset'];
        
        if (!empty($params)) {
            $query = $wpdb->prepare($query, $params);
        }
        
        $logs = $wpdb->get_results($query);
        
        // Parse JSON data
        foreach ($logs as &$log) {
            if (!empty($log->data)) {
                $log->data = json_decode($log->data, true);
            }
        }
        
        return $logs;
    }
    
    /**
     * Get log statistics
     */
    public function get_log_statistics($days = 30) {
        global $wpdb;
        
        $date_from = date('Y-m-d H:i:s', time() - ($days * 24 * 60 * 60));
        
        $stats = [
            'total' => 0,
            'by_type' => [],
            'by_level' => [],
            'by_event_type' => [],
            'daily' => []
        ];
        
        // Total count
        $stats['total'] = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->log_table} WHERE created_at >= %s",
            $date_from
        ));
        
        // By type
        $stats['by_type'] = $wpdb->get_results($wpdb->prepare(
            "SELECT type, COUNT(*) as count 
             FROM {$this->log_table} 
             WHERE created_at >= %s 
             GROUP BY type 
             ORDER BY count DESC",
            $date_from
        ), ARRAY_A);
        
        // By level
        $stats['by_level'] = $wpdb->get_results($wpdb->prepare(
            "SELECT level, COUNT(*) as count 
             FROM {$this->log_table} 
             WHERE created_at >= %s 
             GROUP BY level 
             ORDER BY count DESC",
            $date_from
        ), ARRAY_A);
        
        // Daily counts
        $stats['daily'] = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(created_at) as date, COUNT(*) as count 
             FROM {$this->log_table} 
             WHERE created_at >= %s 
             GROUP BY DATE(created_at) 
             ORDER BY date DESC 
             LIMIT 30",
            $date_from
        ), ARRAY_A);
        
        return $stats;
    }
    
    /**
     * Export logs to CSV
     */
    public function export_logs_to_csv($args = []) {
        $logs = $this->get_logs($args);
        
        $filename = 'appointments-logs-' . date('Y-m-d-His') . '.csv';
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        // CSV header
        fputcsv($output, [
            'ID', 'Type', 'Event Type', 'Level', 'Message', 'Booking ID', 
            'Gateway', 'User ID', 'IP', 'User Agent', 'Date'
        ]);
        
        // CSV data
        foreach ($logs as $log) {
            fputcsv($output, [
                $log->id,
                $log->type,
                $log->event_type,
                $log->level,
                $log->message,
                $log->booking_id,
                $log->gateway,
                $log->user_id,
                $log->ip,
                $log->user_agent,
                $log->created_at
            ]);
        }
        
        fclose($output);
        exit;
    }
    
    /**
     * Get security message for event type
     */
    private function get_security_message($event_type, $data) {
        $messages = [
            'rate_limit_exceeded' => 'Rate limit exceeded',
            'invalid_nonce' => 'Invalid security token',
            'sql_injection_attempt' => 'SQL injection attempt detected',
            'xss_attempt' => 'XSS attempt detected',
            'file_upload_attempt' => 'Suspicious file upload attempt',
            'brute_force_attempt' => 'Brute force attempt detected',
            'unauthorized_access' => 'Unauthorized access attempt',
            'csrf_attempt' => 'CSRF attempt detected'
        ];
        
        return $messages[$event_type] ?? 'Security event: ' . $event_type;
    }
    
    /**
     * Create log table
     */
    public function create_log_table() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE {$this->log_table} (
            id BIGINT(20) NOT NULL AUTO_INCREMENT,
            type VARCHAR(50) NOT NULL DEFAULT 'system',
            event_type VARCHAR(100) NOT NULL,
            level VARCHAR(20) NOT NULL DEFAULT 'info',
            message TEXT NOT NULL,
            data LONGTEXT,
            booking_id BIGINT(20) DEFAULT 0,
            gateway VARCHAR(50) DEFAULT '',
            ip VARCHAR(45) DEFAULT '',
            user_agent TEXT,
            user_id BIGINT(20) DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            INDEX idx_type (type),
            INDEX idx_event_type (event_type),
            INDEX idx_level (level),
            INDEX idx_booking_id (booking_id),
            INDEX idx_gateway (gateway),
            INDEX idx_user_id (user_id),
            INDEX idx_created_at (created_at)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
}