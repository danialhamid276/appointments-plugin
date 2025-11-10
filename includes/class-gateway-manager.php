<?php

class Gateway_Manager {
    
    private static $instance = null;
    private $payment_gateways = array();
    private $sms_gateways = array();
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->load_gateways();
    }
    
    private function load_gateways() {
        $settings_model = new Settings_Model();
        
        // Load payment gateways
        $payment_gateways = array('stripe', 'zarinpal', 'paypal');
        foreach ($payment_gateways as $gateway) {
            $settings = $settings_model->get_gateway_settings('payment', $gateway);
            if (!empty($settings['enabled'])) {
                $this->payment_gateways[$gateway] = $this->load_gateway('payment', $gateway, $settings);
            }
        }
        
        // Load SMS gateways
        $sms_gateways = array('kavenegar', 'twilio', 'generic');
        foreach ($sms_gateways as $gateway) {
            $settings = $settings_model->get_gateway_settings('sms', $gateway);
            if (!empty($settings['enabled'])) {
                $this->sms_gateways[$gateway] = $this->load_gateway('sms', $gateway, $settings);
            }
        }
    }
    
    private function load_gateway($type, $name, $settings) {
        $file_path = APPOINTMENTS_PLUGIN_PATH . "includes/gateways/{$type}/class-{$name}.php";
        
        if (!file_exists($file_path)) {
            return null;
        }
        
        require_once $file_path;
        
        $class_name = ucfirst($name) . '_' . ucfirst($type);
        
        if (!class_exists($class_name)) {
            return null;
        }
        
        try {
            return new $class_name($settings);
        } catch (Exception $e) {
            error_log("Failed to load gateway {$class_name}: " . $e->getMessage());
            return null;
        }
    }
    
    public function get_payment_gateways() {
        return array_filter($this->payment_gateways);
    }
    
    public function get_sms_gateways() {
        return array_filter($this->sms_gateways);
    }
    
    public function get_payment_gateway($name) {
        return $this->payment_gateways[$name] ?? null;
    }
    
    public function get_sms_gateway($name) {
        return $this->sms_gateways[$name] ?? null;
    }
    
    public function get_available_payment_gateways() {
        $available = array();
        foreach ($this->payment_gateways as $name => $gateway) {
            if ($gateway && $gateway->is_available()) {
                $available[$name] = $gateway;
            }
        }
        return $available;
    }
    
    public function get_available_sms_gateways() {
        $available = array();
        foreach ($this->sms_gateways as $name => $gateway) {
            if ($gateway && $gateway->is_available()) {
                $available[$name] = $gateway;
            }
        }
        return $available;
    }
    
    public function process_payment($gateway_name, $booking_id, $amount, $currency, $description = '') {
        $gateway = $this->get_payment_gateway($gateway_name);
        
        if (!$gateway) {
            return array(
                'success' => false,
                'error' => 'Payment gateway not found or not enabled'
            );
        }
        
        if (!$gateway->is_available()) {
            return array(
                'success' => false,
                'error' => 'Payment gateway is not available'
            );
        }
        
        return $gateway->create_payment($booking_id, $amount, $currency, $description);
    }
    
    public function verify_payment($gateway_name, $transaction_id) {
        $gateway = $this->get_payment_gateway($gateway_name);
        
        if (!$gateway) {
            return array(
                'success' => false,
                'error' => 'Payment gateway not found'
            );
        }
        
        return $gateway->verify_payment($transaction_id);
    }
    
    public function send_sms($gateway_name, $to, $message, $from = '') {
        $gateway = $this->get_sms_gateway($gateway_name);
        
        if (!$gateway) {
            return array(
                'success' => false,
                'error' => 'SMS gateway not found or not enabled'
            );
        }
        
        if (!$gateway->is_available()) {
            return array(
                'success' => false,
                'error' => 'SMS gateway is not available'
            );
        }
        
        return $gateway->send_sms($to, $message, $from);
    }
    
    public function get_gateway_balance($gateway_name, $type = 'sms') {
        if ($type === 'sms') {
            $gateway = $this->get_sms_gateway($gateway_name);
        } else {
            $gateway = $this->get_payment_gateway($gateway_name);
        }
        
        if (!$gateway) {
            return array(
                'success' => false,
                'error' => 'Gateway not found'
            );
        }
        
        if (method_exists($gateway, 'get_balance')) {
            return $gateway->get_balance();
        }
        
        return array(
            'success' => false,
            'error' => 'Balance check not supported for this gateway'
        );
    }
}