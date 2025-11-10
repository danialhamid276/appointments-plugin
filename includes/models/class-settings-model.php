<?php

class Settings_Model extends Appointments_Models {
    
    public function get($key, $default = null) {
        $result = $this->db->get_row($this->db->prepare(
            "SELECT setting_value, setting_type, is_encrypted 
             FROM {$this->tables['settings']} 
             WHERE setting_key = %s",
            $key
        ));
        
        if (!$result) {
            return $default;
        }
        
        $value = $result->setting_value;
        
        // Decrypt if encrypted
        if ($result->is_encrypted) {
            $value = $this->decrypt_value($value);
        }
        
        // Handle different types
        switch ($result->setting_type) {
            case 'array':
            case 'object':
                return json_decode($value, true);
            case 'boolean':
                return (bool) $value;
            case 'integer':
                return (int) $value;
            case 'float':
                return (float) $value;
            default:
                return $value;
        }
    }
    
    public function set($key, $value, $encrypt = false) {
        $type = gettype($value);
        
        // Convert value to string for storage
        if ($type === 'array' || $type === 'object') {
            $stored_value = json_encode($value);
            $stored_type = 'array';
        } else {
            $stored_value = (string) $value;
            $stored_type = 'string';
        }
        
        // Encrypt if requested
        if ($encrypt) {
            $stored_value = $this->encrypt_value($stored_value);
        }
        
        // Check if setting exists
        $existing = $this->get($key);
        
        if ($existing === null) {
            // Insert new setting
            return $this->db->insert(
                $this->tables['settings'],
                array(
                    'setting_key' => $key,
                    'setting_value' => $stored_value,
                    'setting_type' => $stored_type,
                    'is_encrypted' => $encrypt ? 1 : 0,
                    'created_at' => current_time('mysql')
                ),
                array('%s', '%s', '%s', '%d', '%s')
            );
        } else {
            // Update existing setting
            return $this->db->update(
                $this->tables['settings'],
                array(
                    'setting_value' => $stored_value,
                    'setting_type' => $stored_type,
                    'is_encrypted' => $encrypt ? 1 : 0,
                    'updated_at' => current_time('mysql')
                ),
                array('setting_key' => $key),
                array('%s', '%s', '%d', '%s'),
                array('%s')
            );
        }
    }
    
    public function delete($key) {
        return $this->db->delete(
            $this->tables['settings'],
            array('setting_key' => $key),
            array('%s')
        );
    }
    
    private function encrypt_value($value) {
        // Simple encryption - will be enhanced in security step
        $key = $this->get_encryption_key();
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));
        $encrypted = openssl_encrypt($value, 'aes-256-cbc', $key, 0, $iv);
        return base64_encode($iv . $encrypted);
    }
    
    private function decrypt_value($value) {
        $key = $this->get_encryption_key();
        $data = base64_decode($value);
        $iv_length = openssl_cipher_iv_length('aes-256-cbc');
        $iv = substr($data, 0, $iv_length);
        $encrypted = substr($data, $iv_length);
        return openssl_decrypt($encrypted, 'aes-256-cbc', $key, 0, $iv);
    }
    
    private function get_encryption_key() {
        $key = defined('APPT_PLUGIN_SECRET') ? APPT_PLUGIN_SECRET : 'default_secret_key';
        return substr(hash('sha256', $key), 0, 32);
    }
    
    public function get_gateway_settings($gateway_type, $gateway_name) {
        $key = "gateway_{$gateway_type}_{$gateway_name}";
        return $this->get($key, array());
    }
    
    public function update_gateway_settings($gateway_type, $gateway_name, $settings) {
        $key = "gateway_{$gateway_type}_{$gateway_name}";
        return $this->set($key, $settings, false);
    }
}