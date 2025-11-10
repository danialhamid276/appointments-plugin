<?php

class Generic_Sms implements SmsDriverInterface {
    
    private $settings;
    private $api_url;
    private $http_method;
    private $test_mode;
    
    public function __construct($settings) {
        $this->settings = $settings;
        $this->test_mode = !empty($settings['test_mode']);
        $this->api_url = $settings['additional_settings']['api_url'] ?? '';
        $this->http_method = strtoupper($settings['additional_settings']['http_method'] ?? 'POST');
    }
    
    public function send_sms($to, $message, $from = '') {
        try {
            if ($this->test_mode) {
                // In test mode, log instead of sending actual SMS
                error_log("Generic SMS Test - To: {$to}, Message: {$message}, From: {$from}");
                return array(
                    'success' => true,
                    'message_id' => 'test_' . uniqid(),
                    'status' => 'test_mode'
                );
            }
            
            if (empty($this->api_url)) {
                throw new Exception('API URL is not configured');
            }
            
            $payload = $this->build_payload($to, $message, $from);
            
            $ch = curl_init();
            
            if ($this->http_method === 'GET') {
                $url = $this->api_url . '?' . http_build_query($payload);
                curl_setopt($ch, CURLOPT_URL, $url);
            } else {
                curl_setopt($ch, CURLOPT_URL, $this->api_url);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($payload));
            }
            
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                'Content-Type: application/x-www-form-urlencoded'
            ));
            
            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);
            
            if ($error) {
                throw new Exception("cURL Error: " . $error);
            }
            
            if ($http_code != 200) {
                throw new Exception("HTTP Error: " . $http_code);
            }
            
            return $this->parse_response($response);
            
        } catch (Exception $e) {
            return array(
                'success' => false,
                'error' => $e->getMessage()
            );
        }
    }
    
    public function get_balance() {
        try {
            if ($this->test_mode) {
                return array(
                    'success' => true,
                    'balance' => 100.00,
                    'currency' => 'USD',
                    'test_mode' => true
                );
            }
            
            // Generic balance check - you might need to customize this
            // based on your SMS provider's API
            $balance_url = $this->settings['additional_settings']['balance_url'] ?? '';
            
            if (empty($balance_url)) {
                return array(
                    'success' => true,
                    'balance' => 'N/A',
                    'message' => 'Balance check not configured for this gateway'
                );
            }
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $balance_url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            
            $response = curl_exec($ch);
            $error = curl_error($ch);
            curl_close($ch);
            
            if ($error) {
                throw new Exception("cURL Error: " . $error);
            }
            
            return $this->parse_balance_response($response);
            
        } catch (Exception $e) {
            return array(
                'success' => false,
                'error' => $e->getMessage()
            );
        }
    }
    
    public function get_sender_id() {
        return $this->settings['from_number'] ?? '';
    }
    
    public function is_available() {
        return !empty($this->api_url);
    }
    
    public function test_connection() {
        try {
            // Send a test SMS to a dummy number
            $test_result = $this->send_sms('1000000000', 'Connection Test - ' . date('Y-m-d H:i:s'));
            
            if ($test_result['success']) {
                return array(
                    'success' => true,
                    'data' => array(
                        'message' => 'Connection test successful',
                        'test_mode' => $this->test_mode,
                        'response' => $test_result
                    )
                );
            } else {
                throw new Exception($test_result['error']);
            }
            
        } catch (Exception $e) {
            return array(
                'success' => false,
                'error' => $e->getMessage()
            );
        }
    }
    
    public function get_gateway_settings() {
        return array(
            'api_url' => array(
                'label' => 'API Endpoint URL',
                'type' => 'url',
                'required' => true,
                'description' => 'The URL of your SMS gateway API'
            ),
            'http_method' => array(
                'label' => 'HTTP Method',
                'type' => 'select',
                'options' => array('POST', 'GET'),
                'required' => true,
                'default' => 'POST'
            ),
            'from_number' => array(
                'label' => 'Sender ID/Number',
                'type' => 'text',
                'required' => false,
                'description' => 'The sender ID or phone number'
            ),
            'api_key' => array(
                'label' => 'API Key/Username',
                'type' => 'text',
                'required' => false,
                'description' => 'Your API key or username'
            ),
            'api_secret' => array(
                'label' => 'API Secret/Password',
                'type' => 'password',
                'required' => false,
                'description' => 'Your API secret or password'
            )
        );
    }
    
    private function build_payload($to, $message, $from) {
        // Default payload structure - customize based on your SMS provider
        $payload = array(
            'to' => $to,
            'message' => $message,
            'from' => $from ?: $this->get_sender_id()
        );
        
        // Add authentication if provided
        if (!empty($this->settings['api_key'])) {
            $payload['api_key'] = $this->settings['api_key'];
        }
        
        if (!empty($this->settings['api_secret'])) {
            $payload['api_secret'] = $this->settings['api_secret'];
        }
        
        // Add any additional parameters from settings
        $additional_params = $this->settings['additional_settings'] ?? array();
        foreach ($additional_params as $key => $value) {
            if (!in_array($key, array('api_url', 'http_method', 'balance_url'))) {
                $payload[$key] = $value;
            }
        }
        
        return $payload;
    }
    
    private function parse_response($response) {
        // Default response parsing - customize based on your SMS provider
        $data = json_decode($response, true);
        
        if (json_last_error() === JSON_ERROR_NONE) {
            // JSON response
            if (isset($data['success']) && $data['success']) {
                return array(
                    'success' => true,
                    'message_id' => $data['message_id'] ?? uniqid(),
                    'status' => $data['status'] ?? 'sent',
                    'raw_response' => $data
                );
            } else {
                throw new Exception($data['error'] ?? 'Unknown error from SMS gateway');
            }
        } else {
            // Plain text response
            if (strpos(strtolower($response), 'success') !== false || 
                strpos(strtolower($response), 'ok') !== false) {
                return array(
                    'success' => true,
                    'message_id' => uniqid(),
                    'status' => 'sent',
                    'raw_response' => $response
                );
            } else {
                throw new Exception('SMS gateway returned error: ' . $response);
            }
        }
    }
    
    private function parse_balance_response($response) {
        // Default balance parsing - customize based on your SMS provider
        $data = json_decode($response, true);
        
        if (json_last_error() === JSON_ERROR_NONE) {
            return array(
                'success' => true,
                'balance' => $data['balance'] ?? $data['credit'] ?? 'N/A',
                'currency' => $data['currency'] ?? 'USD'
            );
        } else {
            // Try to extract balance from plain text
            preg_match('/(\d+\.?\d*)/', $response, $matches);
            $balance = $matches[1] ?? 'N/A';
            
            return array(
                'success' => true,
                'balance' => $balance,
                'currency' => 'USD',
                'raw_response' => $response
            );
        }
    }
}