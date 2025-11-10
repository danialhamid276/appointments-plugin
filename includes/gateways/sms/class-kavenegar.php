<?php

class Kavenegar_Sms implements SmsDriverInterface {
    
    private $settings;
    private $api_key;
    private $test_mode;
    
    public function __construct($settings) {
        $this->settings = $settings;
        $this->test_mode = !empty($settings['test_mode']);
        $this->api_key = $settings['api_key'] ?? '';
    }
    
    public function send_sms($to, $message, $from = '') {
        try {
            // Clean phone number
            $to = $this->clean_phone_number($to);
            
            if ($this->test_mode) {
                // In test mode, log instead of sending actual SMS
                error_log("Kavenegar Test SMS - To: {$to}, Message: {$message}");
                return array(
                    'success' => true,
                    'message_id' => 'test_' . uniqid(),
                    'status' => 'test_mode'
                );
            }
            
            $url = "https://api.kavenegar.com/v1/{$this->api_key}/sms/send.json";
            
            $params = array(
                'receptor' => $to,
                'message' => $message
            );
            
            if (!empty($from)) {
                $params['sender'] = $from;
            }
            
            // If template is set, use lookup method
            if (!empty($this->settings['additional_settings']['template'])) {
                return $this->send_with_template($to, $message);
            }
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            
            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);
            
            if ($error) {
                throw new Exception("cURL Error: " . $error);
            }
            
            $result = json_decode($response, true);
            
            if ($result['return']['status'] != 200) {
                throw new Exception("Kavenegar Error: " . $result['return']['message']);
            }
            
            $entries = $result['entries'];
            $entry = $entries[0];
            
            return array(
                'success' => true,
                'message_id' => $entry['messageid'],
                'status' => $entry['status'],
                'cost' => $entry['cost'],
                'date' => $entry['date']
            );
            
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
                    'balance' => 1000.00,
                    'currency' => 'IRR',
                    'test_mode' => true
                );
            }
            
            $url = "https://api.kavenegar.com/v1/{$this->api_key}/account/info.json";
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            
            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);
            
            if ($error) {
                throw new Exception("cURL Error: " . $error);
            }
            
            $result = json_decode($response, true);
            
            if ($result['return']['status'] != 200) {
                throw new Exception("Kavenegar Error: " . $result['return']['message']);
            }
            
            $entries = $result['entries'];
            $entry = $entries[0];
            
            return array(
                'success' => true,
                'balance' => $entry['remaincredit'],
                'currency' => 'IRR',
                'expire_date' => $entry['expiredate'],
                'type' => $entry['type']
            );
            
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
        return !empty($this->api_key);
    }
    
    public function test_connection() {
        try {
            $balance_result = $this->get_balance();
            
            if ($balance_result['success']) {
                return array(
                    'success' => true,
                    'data' => array(
                        'balance' => $balance_result['balance'],
                        'currency' => $balance_result['currency'],
                        'test_mode' => $this->test_mode
                    )
                );
            } else {
                throw new Exception($balance_result['error']);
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
            'api_key' => array(
                'label' => 'API Key',
                'type' => 'text',
                'required' => true,
                'description' => 'Your Kavenegar API Key'
            ),
            'from_number' => array(
                'label' => 'Sender Number',
                'type' => 'text',
                'required' => true,
                'description' => 'Your approved sender number'
            )
        );
    }
    
    private function send_with_template($to, $message) {
        // For template-based messages, you might need to parse the message
        // and extract tokens based on your template structure
        $tokens = $this->parse_message_tokens($message);
        
        $url = "https://api.kavenegar.com/v1/{$this->api_key}/verify/lookup.json";
        
        $params = array(
            'receptor' => $to,
            'template' => $this->settings['additional_settings']['template']
        );
        
        // Add tokens (Kavenegar supports up to 3 tokens)
        for ($i = 0; $i < count($tokens); $i++) {
            if ($i >= 3) break; // Kavenegar supports max 3 tokens
            $params["token" . ($i + 1)] = $tokens[$i];
        }
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        
        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            throw new Exception("cURL Error: " . $error);
        }
        
        $result = json_decode($response, true);
        
        if ($result['return']['status'] != 200) {
            throw new Exception("Kavenegar Error: " . $result['return']['message']);
        }
        
        $entries = $result['entries'];
        $entry = $entries[0];
        
        return array(
            'success' => true,
            'message_id' => $entry['messageid'],
            'status' => $entry['status'],
            'cost' => $entry['cost'],
            'date' => $entry['date']
        );
    }
    
    private function parse_message_tokens($message) {
        // Simple token parsing - you might need more complex logic
        // based on your template structure
        $tokens = array();
        
        // Extract tokens between { and }
        preg_match_all('/\{([^}]+)\}/', $message, $matches);
        
        if (!empty($matches[1])) {
            $tokens = $matches[1];
        }
        
        return $tokens;
    }
    
    private function clean_phone_number($phone) {
        // Remove any non-digit characters
        $phone = preg_replace('/[^\d]/', '', $phone);
        
        // Convert to international format if it starts with 0
        if (substr($phone, 0, 1) === '0') {
            $phone = '98' . substr($phone, 1);
        }
        
        return $phone;
    }
}