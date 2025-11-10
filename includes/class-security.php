<?php

class Appointments_Security {
    
    private $encryption_key;
    private $encryption_method = 'AES-256-CBC';
    
    public function __construct() {
        $this->encryption_key = $this->get_encryption_key();
    }
    
    /**
     * Get encryption key from wp-config.php or generate one
     */
    private function get_encryption_key() {
        // First, try to get from wp-config.php
        if (defined('APPOINTMENTS_ENCRYPTION_KEY')) {
            return APPOINTMENTS_ENCRYPTION_KEY;
        }
        
        // Then try to get from database
        $stored_key = get_option('appointments_encryption_key');
        
        if ($stored_key) {
            return $stored_key;
        }
        
        // Generate new key
        $new_key = $this->generate_encryption_key();
        update_option('appointments_encryption_key', $new_key);
        
        return $new_key;
    }
    
    /**
     * Generate secure encryption key
     */
    private function generate_encryption_key() {
        return bin2hex(openssl_random_pseudo_bytes(32));
    }
    
    /**
     * Encrypt sensitive data
     */
    public function encrypt($data) {
        if (empty($data)) {
            return $data;
        }
        
        // Convert array to JSON if needed
        if (is_array($data) || is_object($data)) {
            $data = json_encode($data);
        }
        
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length($this->encryption_method));
        $encrypted = openssl_encrypt($data, $this->encryption_method, $this->encryption_key, 0, $iv);
        
        if ($encrypted === false) {
            throw new Exception('Encryption failed');
        }
        
        return base64_encode($iv . $encrypted);
    }
    
    /**
     * Decrypt data
     */
    public function decrypt($encrypted_data) {
        if (empty($encrypted_data)) {
            return $encrypted_data;
        }
        
        $data = base64_decode($encrypted_data);
        $iv_length = openssl_cipher_iv_length($this->encryption_method);
        $iv = substr($data, 0, $iv_length);
        $encrypted = substr($data, $iv_length);
        
        $decrypted = openssl_decrypt($encrypted, $this->encryption_method, $this->encryption_key, 0, $iv);
        
        if ($decrypted === false) {
            throw new Exception('Decryption failed');
        }
        
        // Try to decode JSON
        $json_data = json_decode($decrypted, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $json_data;
        }
        
        return $decrypted;
    }
    
    /**
     * Hash sensitive data (one-way)
     */
    public function hash_data($data, $algo = 'sha256') {
        if (is_array($data) || is_object($data)) {
            $data = json_encode($data);
        }
        
        return hash_hmac($algo, $data, $this->encryption_key);
    }
    
    /**
     * Validate and sanitize phone number
     */
    public function sanitize_phone($phone) {
        // Remove all non-digit characters except +
        $phone = preg_replace('/[^\d+]/', '', $phone);
        
        // Iranian phone number normalization
        if (preg_match('/^(\+98|0)?9\d{9}$/', $phone)) {
            if (substr($phone, 0, 1) === '0') {
                $phone = '+98' . substr($phone, 1);
            } elseif (substr($phone, 0, 3) !== '+98' && strlen($phone) === 10) {
                $phone = '+98' . $phone;
            }
        }
        
        return $phone;
    }
    
    /**
     * Validate email address
     */
    public function validate_email($email) {
        if (empty($email)) {
            return true; // Email is optional
        }
        
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    /**
     * Validate date format
     */
    public function validate_date($date, $format = 'Y-m-d') {
        $d = DateTime::createFromFormat($format, $date);
        return $d && $d->format($format) === $date;
    }
    
    /**
     * Validate time format
     */
    public function validate_time($time) {
        return preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $time);
    }
    
    /**
     * Sanitize SQL input
     */
    public function sanitize_sql($input) {
        if (is_array($input)) {
            return array_map([$this, 'sanitize_sql'], $input);
        }
        
        // Remove SQL injection patterns
        $patterns = [
            '/(\s*)(\bUNION\b\s*\bSELECT\b)/i',
            '/(\s*)(\bINSERT\b\s*\bINTO\b)/i',
            '/(\s*)(\bDROP\b\s*\bTABLE\b)/i',
            '/(\s*)(\bDELETE\b\s*\bFROM\b)/i',
            '/(\s*)(\bUPDATE\b\s*\bSET\b)/i',
            '/(\s*)(\bALTER\b\s*\bTABLE\b)/i',
            '/(\s*)(\bCREATE\b\s*\bTABLE\b)/i',
            '/(\s*)(\bEXEC\b\s*\()/i',
            '/(\s*)(\bWAITFOR\b\s*\bDELAY\b)/i',
            '/(\s*)(\bSHUTDOWN\b)/i',
            '/(\s*)(\b--\b)/',
            '/(\s*)(\b#\b)/',
            '/(\s*)(\/\*)/',
            '/(\s*)(\*\/)/'
        ];
        
        $sanitized = preg_replace($patterns, '', $input);
        
        // Escape special characters
        return esc_sql($sanitized);
    }
    
    /**
     * Validate CSRF token
     */
    public function verify_nonce($nonce, $action = 'appointments_security') {
        return wp_verify_nonce($nonce, $action);
    }
    
    /**
     * Generate CSRF token
     */
    public function create_nonce($action = 'appointments_security') {
        return wp_create_nonce($action);
    }
    
    /**
     * Rate limiting for API calls
     */
    public function check_rate_limit($identifier, $max_attempts = 10, $time_window = 3600) {
        $transient_key = 'appointments_rate_limit_' . md5($identifier);
        $attempts = get_transient($transient_key);
        
        if (!$attempts) {
            $attempts = 0;
            set_transient($transient_key, 1, $time_window);
            return true;
        }
        
        if ($attempts >= $max_attempts) {
            $this->log_security_event('rate_limit_exceeded', [
                'identifier' => $identifier,
                'ip' => $this->get_client_ip(),
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
            ]);
            return false;
        }
        
        set_transient($transient_key, $attempts + 1, $time_window);
        return true;
    }
    
    /**
     * Validate file upload
     */
    public function validate_file_upload($file, $allowed_types = [], $max_size = 1048576) {
        $errors = [];
        
        // Check file size
        if ($file['size'] > $max_size) {
            $errors[] = 'File size exceeds maximum allowed size';
        }
        
        // Check file type
        $file_type = wp_check_filetype($file['name']);
        if (!empty($allowed_types) && !in_array($file_type['type'], $allowed_types)) {
            $errors[] = 'File type not allowed';
        }
        
        // Check for PHP files
        if (preg_match('/\.php[0-9]*$/i', $file['name'])) {
            $errors[] = 'PHP files are not allowed';
        }
        
        return empty($errors) ? true : $errors;
    }
    
    /**
     * Get client IP address
     */
    public function get_client_ip() {
        $ip_keys = [
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_REAL_IP', 
            'HTTP_CLIENT_IP',
            'HTTP_X_CLUSTER_CLIENT_IP',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'REMOTE_ADDR'
        ];
        
        foreach ($ip_keys as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = $_SERVER[$key];
                
                // Handle multiple IPs (e.g., from proxies)
                if (strpos($ip, ',') !== false) {
                    $ips = explode(',', $ip);
                    $ip = trim($ips[0]);
                }
                
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
        
        return '0.0.0.0';
    }
    
    /**
     * Check if request is from a bot
     */
    public function is_bot_request() {
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        $bot_patterns = [
            'bot', 'crawl', 'spider', 'slurp', 'search', 'archiver',
            'facebookexternalhit', 'twitterbot', 'linkedinbot',
            'embedly', 'quora link preview', 'showyoubot',
            'outbrain', 'pinterest', 'slackbot', 'vkshare',
            'w3c_validator', 'whatsapp', 'tumblr'
        ];
        
        foreach ($bot_patterns as $pattern) {
            if (stripos($user_agent, $pattern) !== false) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Generate secure random string
     */
    public function generate_random_string($length = 32) {
        return bin2hex(openssl_random_pseudo_bytes($length));
    }
    
    /**
     * Mask sensitive data for logging
     */
    public function mask_sensitive_data($data) {
        if (is_array($data)) {
            return array_map([$this, 'mask_sensitive_data'], $data);
        }
        
        if (!is_string($data)) {
            return $data;
        }
        
        // Mask credit card numbers
        $data = preg_replace('/\b(?:\d{4}[-\s]?){3}(?=\d{4}\b)/', '****-****-****-', $data);
        
        // Mask API keys
        $data = preg_replace('/(sk_|pk_|api_)([a-zA-Z0-9]{8})[a-zA-Z0-9]+/', '$1$2****', $data);
        
        // Mask email addresses
        $data = preg_replace('/([a-zA-Z0-9._%+-]+)@([a-zA-Z0-9.-]+)\.([a-zA-Z]{2,})/', '***@$2.$3', $data);
        
        // Mask phone numbers
        $data = preg_replace('/\+?[0-9]{6,}/', '******', $data);
        
        return $data;
    }
}