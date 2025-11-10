<?php

class Payment_Manager {
    
    private $gateway_manager;
    private $booking_model;
    private $settings_model;
    
    public function __construct() {
        $this->gateway_manager = new Gateway_Manager();
        $this->booking_model = new Booking_Model();
        $this->settings_model = new Settings_Model();
    }
    
    /**
     * Process payment for a booking
     */
    public function process_booking_payment($booking_id, $gateway_name = '') {
        try {
            $booking = $this->booking_model->get_by_id($booking_id);
            
            if (!$booking) {
                return array(
                    'success' => false,
                    'error' => 'Booking not found.'
                );
            }
            
            if ($booking->payment_status === 'paid') {
                return array(
                    'success' => false,
                    'error' => 'Booking is already paid.'
                );
            }
            
            // Get available payment gateways
            $available_gateways = $this->gateway_manager->get_available_payment_gateways();
            
            if (empty($available_gateways)) {
                return array(
                    'success' => false,
                    'error' => 'No payment gateways available.'
                );
            }
            
            // Use specified gateway or first available one
            if (!empty($gateway_name) && isset($available_gateways[$gateway_name])) {
                $gateway = $available_gateways[$gateway_name];
            } else {
                $gateway = reset($available_gateways);
                $gateway_name = key($available_gateways);
            }
            
            // Check if gateway supports booking currency
            $supported_currencies = $gateway->get_supported_currencies();
            if (!in_array($booking->currency, $supported_currencies)) {
                return array(
                    'success' => false,
                    'error' => "Gateway does not support {$booking->currency} currency."
                );
            }
            
            // Create payment
            $description = "Appointment: {$booking->service_name} with {$booking->provider_name}";
            
            $payment_result = $gateway->create_payment(
                $booking_id,
                $booking->price,
                $booking->currency,
                $description
            );
            
            if ($payment_result['success']) {
                // Update booking with transaction info
                $update_data = array(
                    'payment_gateway' => $gateway_name,
                    'transaction_id' => $payment_result['transaction_id'] ?? ''
                );
                
                $this->booking_model->update($booking_id, $update_data);
                
                // Log payment attempt
                $this->log_payment_attempt($booking_id, $gateway_name, 'initiated', $payment_result);
                
                return array(
                    'success' => true,
                    'payment_url' => $payment_result['payment_url'] ?? '',
                    'gateway' => $gateway_name,
                    'transaction_id' => $payment_result['transaction_id'] ?? '',
                    'session_id' => $payment_result['session_id'] ?? '',
                    'redirect_required' => !empty($payment_result['payment_url'])
                );
            } else {
                // Log failed payment attempt
                $this->log_payment_attempt($booking_id, $gateway_name, 'failed', $payment_result);
                
                return array(
                    'success' => false,
                    'error' => $payment_result['error'] ?? 'Payment initiation failed.'
                );
            }
            
        } catch (Exception $e) {
            $this->log_payment_attempt($booking_id, $gateway_name ?? 'unknown', 'error', array('error' => $e->getMessage()));
            
            return array(
                'success' => false,
                'error' => 'Payment processing error: ' . $e->getMessage()
            );
        }
    }
    
    /**
     * Verify payment status
     */
    public function verify_payment($gateway_name, $transaction_id) {
        try {
            $gateway = $this->gateway_manager->get_payment_gateway($gateway_name);
            
            if (!$gateway) {
                return array(
                    'success' => false,
                    'error' => 'Payment gateway not found.'
                );
            }
            
            $verification_result = $gateway->verify_payment($transaction_id);
            
            if ($verification_result['success']) {
                // Find booking by transaction ID
                $booking = $this->find_booking_by_transaction($transaction_id);
                
                if ($booking) {
                    // Update booking payment status
                    $this->booking_model->update_payment_status(
                        $booking->id, 
                        'paid', 
                        $transaction_id
                    );
                    
                    // Send payment confirmation
                    $notification_manager = new Notifications_Manager();
                    $notification_manager->send_payment_confirmation($booking->id);
                    
                    // Log successful payment
                    $this->log_payment_attempt($booking->id, $gateway_name, 'verified', $verification_result);
                    
                    return array(
                        'success' => true,
                        'booking_id' => $booking->id,
                        'amount' => $verification_result['amount'] ?? $booking->price,
                        'currency' => $verification_result['currency'] ?? $booking->currency,
                        'message' => 'Payment verified successfully.'
                    );
                } else {
                    return array(
                        'success' => false,
                        'error' => 'Booking not found for this transaction.'
                    );
                }
            } else {
                return array(
                    'success' => false,
                    'error' => $verification_result['error'] ?? 'Payment verification failed.'
                );
            }
            
        } catch (Exception $e) {
            return array(
                'success' => false,
                'error' => 'Verification error: ' . $e->getMessage()
            );
        }
    }
    
    /**
     * Handle payment webhook
     */
    public function handle_webhook($gateway_name) {
        try {
            $gateway = $this->gateway_manager->get_payment_gateway($gateway_name);
            
            if (!$gateway) {
                return array(
                    'success' => false,
                    'error' => 'Payment gateway not found.'
                );
            }
            
            $webhook_result = $gateway->handle_webhook();
            
            if ($webhook_result['success']) {
                $this->log_webhook($gateway_name, 'processed', $webhook_result);
            } else {
                $this->log_webhook($gateway_name, 'failed', $webhook_result);
            }
            
            return $webhook_result;
            
        } catch (Exception $e) {
            $this->log_webhook($gateway_name, 'error', array('error' => $e->getMessage()));
            
            return array(
                'success' => false,
                'error' => 'Webhook processing error: ' . $e->getMessage()
            );
        }
    }
    
    /**
     * Refund payment
     */
    public function refund_payment($booking_id, $amount = null) {
        try {
            $booking = $this->booking_model->get_by_id($booking_id);
            
            if (!$booking) {
                return array(
                    'success' => false,
                    'error' => 'Booking not found.'
                );
            }
            
            if ($booking->payment_status !== 'paid') {
                return array(
                    'success' => false,
                    'error' => 'Booking is not paid.'
                );
            }
            
            if (empty($booking->payment_gateway)) {
                return array(
                    'success' => false,
                    'error' => 'No payment gateway specified for this booking.'
                );
            }
            
            $gateway = $this->gateway_manager->get_payment_gateway($booking->payment_gateway);
            
            if (!$gateway) {
                return array(
                    'success' => false,
                    'error' => 'Payment gateway not available.'
                );
            }
            
            $refund_amount = $amount ?? $booking->price;
            
            // Check if gateway supports refunds
            if (!method_exists($gateway, 'refund_payment')) {
                return array(
                    'success' => false,
                    'error' => 'Refunds are not supported by this payment gateway.'
                );
            }
            
            $refund_result = $gateway->refund_payment($booking->transaction_id, $refund_amount, $booking->currency);
            
            if ($refund_result['success']) {
                // Update booking payment status
                $this->booking_model->update_payment_status($booking_id, 'refunded');
                
                // Log refund
                $this->log_payment_attempt($booking_id, $booking->payment_gateway, 'refunded', $refund_result);
                
                return array(
                    'success' => true,
                    'refund_id' => $refund_result['refund_id'] ?? '',
                    'amount' => $refund_amount,
                    'message' => 'Payment refunded successfully.'
                );
            } else {
                $this->log_payment_attempt($booking_id, $booking->payment_gateway, 'refund_failed', $refund_result);
                
                return array(
                    'success' => false,
                    'error' => $refund_result['error'] ?? 'Refund failed.'
                );
            }
            
        } catch (Exception $e) {
            $this->log_payment_attempt($booking_id, $booking->payment_gateway ?? 'unknown', 'refund_error', array('error' => $e->getMessage()));
            
            return array(
                'success' => false,
                'error' => 'Refund error: ' . $e->getMessage()
            );
        }
    }
    
    /**
     * Get payment status
     */
    public function get_payment_status($booking_id) {
        try {
            $booking = $this->booking_model->get_by_id($booking_id);
            
            if (!$booking) {
                return array(
                    'success' => false,
                    'error' => 'Booking not found.'
                );
            }
            
            if (empty($booking->payment_gateway) || empty($booking->transaction_id)) {
                return array(
                    'success' => true,
                    'payment_status' => $booking->payment_status,
                    'gateway' => null,
                    'transaction_id' => null
                );
            }
            
            $gateway = $this->gateway_manager->get_payment_gateway($booking->payment_gateway);
            
            if (!$gateway) {
                return array(
                    'success' => true,
                    'payment_status' => $booking->payment_status,
                    'gateway' => $booking->payment_gateway,
                    'transaction_id' => $booking->transaction_id,
                    'message' => 'Gateway not available for status check.'
                );
            }
            
            // Check if gateway supports status checking
            if (!method_exists($gateway, 'get_payment_status')) {
                return array(
                    'success' => true,
                    'payment_status' => $booking->payment_status,
                    'gateway' => $booking->payment_gateway,
                    'transaction_id' => $booking->transaction_id,
                    'message' => 'Real-time status checking not supported.'
                );
            }
            
            $status_result = $gateway->get_payment_status($booking->transaction_id);
            
            if ($status_result['success']) {
                // Update local status if different
                $remote_status = $this->map_remote_payment_status($status_result['status']);
                
                if ($remote_status !== $booking->payment_status) {
                    $this->booking_model->update_payment_status($booking_id, $remote_status);
                }
                
                return array(
                    'success' => true,
                    'payment_status' => $remote_status,
                    'gateway' => $booking->payment_gateway,
                    'transaction_id' => $booking->transaction_id,
                    'remote_status' => $status_result['status'],
                    'amount' => $status_result['amount'] ?? $booking->price,
                    'currency' => $status_result['currency'] ?? $booking->currency
                );
            } else {
                return array(
                    'success' => false,
                    'error' => $status_result['error'] ?? 'Failed to get payment status.',
                    'payment_status' => $booking->payment_status,
                    'gateway' => $booking->payment_gateway,
                    'transaction_id' => $booking->transaction_id
                );
            }
            
        } catch (Exception $e) {
            return array(
                'success' => false,
                'error' => 'Status check error: ' . $e->getMessage()
            );
        }
    }
    
    /**
     * Prevent double booking with payment locks
     */
    public function acquire_booking_lock($booking_id, $timeout = 30) {
        $lock_key = "appointments_booking_lock_{$booking_id}";
        $lock_value = uniqid();
        
        // Try to acquire lock
        if (wp_cache_add($lock_key, $lock_value, 'appointments', $timeout)) {
            return $lock_value;
        }
        
        return false;
    }
    
    public function release_booking_lock($booking_id, $lock_value) {
        $lock_key = "appointments_booking_lock_{$booking_id}";
        $current_lock = wp_cache_get($lock_key, 'appointments');
        
        if ($current_lock === $lock_value) {
            wp_cache_delete($lock_key, 'appointments');
            return true;
        }
        
        return false;
    }
    
    /**
     * Process booking with payment
     */
    public function process_booking_with_payment($booking_data, $gateway_name = '') {
        // Acquire lock to prevent double booking
        $lock_key = 'booking_creation_' . md5(serialize($booking_data));
        $lock_acquired = $this->acquire_booking_lock($lock_key, 60);
        
        if (!$lock_acquired) {
            return array(
                'success' => false,
                'error' => 'Another booking process is in progress. Please try again.'
            );
        }
        
        try {
            // Create booking first
            $booking_id = $this->booking_model->create($booking_data);
            
            if (is_wp_error($booking_id)) {
                $this->release_booking_lock($lock_key, $lock_acquired);
                return array(
                    'success' => false,
                    'error' => $booking_id->get_error_message()
                );
            }
            
            if (!$booking_id) {
                $this->release_booking_lock($lock_key, $lock_acquired);
                return array(
                    'success' => false,
                    'error' => 'Failed to create booking.'
                );
            }
            
            // Process payment if price > 0
            $booking = $this->booking_model->get_by_id($booking_id);
            $payment_result = array('success' => true);
            
            if ($booking->price > 0) {
                $payment_result = $this->process_booking_payment($booking_id, $gateway_name);
            }
            
            if ($payment_result['success']) {
                if ($booking->price > 0) {
                    // Send payment initiated notification
                    $notification_manager = new Notifications_Manager();
                    $notification_manager->send_booking_confirmation($booking_id);
                }
                
                $this->release_booking_lock($lock_key, $lock_acquired);
                
                return array(
                    'success' => true,
                    'booking_id' => $booking_id,
                    'payment' => $payment_result,
                    'message' => $booking->price > 0 ? 'Booking created and payment initiated.' : 'Booking created successfully.'
                );
            } else {
                // Payment failed - update booking status
                $this->booking_model->update_payment_status($booking_id, 'failed');
                
                $this->release_booking_lock($lock_key, $lock_acquired);
                
                return array(
                    'success' => false,
                    'booking_id' => $booking_id,
                    'error' => $payment_result['error'],
                    'message' => 'Booking created but payment failed.'
                );
            }
            
        } catch (Exception $e) {
            $this->release_booking_lock($lock_key, $lock_acquired);
            
            return array(
                'success' => false,
                'error' => 'Booking processing error: ' . $e->getMessage()
            );
        }
    }
    
    /**
     * Find booking by transaction ID
     */
    private function find_booking_by_transaction($transaction_id) {
        global $wpdb;
        $tables = Appointments_Database::get_tables();
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$tables['bookings']} WHERE transaction_id = %s",
            $transaction_id
        ));
    }
    
    /**
     * Map remote payment status to local status
     */
    private function map_remote_payment_status($remote_status) {
        $status_map = array(
            'succeeded' => 'paid',
            'completed' => 'paid',
            'paid' => 'paid',
            'failed' => 'failed',
            'canceled' => 'failed',
            'refunded' => 'refunded',
            'pending' => 'pending',
            'processing' => 'pending'
        );
        
        return $status_map[strtolower($remote_status)] ?? 'pending';
    }
    
    /**
     * Log payment attempt
     */
    private function log_payment_attempt($booking_id, $gateway, $status, $data) {
        $logs = $this->settings_model->get('payment_logs', array());
        
        $log_entry = array(
            'booking_id' => $booking_id,
            'gateway' => $gateway,
            'status' => $status,
            'data' => $data,
            'timestamp' => current_time('mysql'),
            'ip' => $this->get_client_ip()
        );
        
        // Keep only last 200 payment logs
        array_unshift($logs, $log_entry);
        $logs = array_slice($logs, 0, 200);
        
        $this->settings_model->set('payment_logs', $logs);
    }
    
    /**
     * Log webhook
     */
    private function log_webhook($gateway, $status, $data) {
        $logs = $this->settings_model->get('webhook_logs', array());
        
        $log_entry = array(
            'gateway' => $gateway,
            'status' => $status,
            'data' => $data,
            'timestamp' => current_time('mysql'),
            'ip' => $this->get_client_ip()
        );
        
        // Keep only last 100 webhook logs
        array_unshift($logs, $log_entry);
        $logs = array_slice($logs, 0, 100);
        
        $this->settings_model->set('webhook_logs', $logs);
    }
    
    /**
     * Get client IP address
     */
    private function get_client_ip() {
        $ip_keys = array('HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR');
        
        foreach ($ip_keys as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = $_SERVER[$key];
                if (strpos($ip, ',') !== false) {
                    $ips = explode(',', $ip);
                    $ip = trim($ips[0]);
                }
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
        
        return 'unknown';
    }
    
    /**
     * Get payment logs
     */
    public function get_payment_logs($limit = 50) {
        $logs = $this->settings_model->get('payment_logs', array());
        return array_slice($logs, 0, $limit);
    }
    
    /**
     * Get webhook logs
     */
    public function get_webhook_logs($limit = 50) {
        $logs = $this->settings_model->get('webhook_logs', array());
        return array_slice($logs, 0, $limit);
    }
    
    /**
     * Clear payment logs
     */
    public function clear_payment_logs() {
        return $this->settings_model->set('payment_logs', array());
    }
    
    /**
     * Clear webhook logs
     */
    public function clear_webhook_logs() {
        return $this->settings_model->set('webhook_logs', array());
    }
}