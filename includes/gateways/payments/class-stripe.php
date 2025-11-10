<?php

class Stripe_Payment implements PaymentDriverInterface {
    
    private $settings;
    private $secret_key;
    private $publishable_key;
    private $test_mode;
    
    public function __construct($settings) {
        $this->settings = $settings;
        $this->test_mode = !empty($settings['test_mode']);
        $this->secret_key = $this->test_mode ? 
            (!empty($settings['test_secret_key']) ? $settings['test_secret_key'] : $settings['api_secret']) : 
            $settings['api_secret'];
        $this->publishable_key = $this->test_mode ? 
            (!empty($settings['test_publishable_key']) ? $settings['test_publishable_key'] : $settings['api_key']) : 
            $settings['api_key'];
    }
    
    public function create_payment($booking_id, $amount, $currency, $description = '') {
        try {
            // Load Stripe library
            if (!class_exists('Stripe\Stripe')) {
                require_once APPOINTMENTS_PLUGIN_PATH . 'includes/libraries/stripe/init.php';
            }
            
            \Stripe\Stripe::setApiKey($this->secret_key);
            
            $booking_model = new Booking_Model();
            $booking = $booking_model->get_by_id($booking_id);
            
            if (!$booking) {
                throw new Exception('Booking not found');
            }
            
            $session_data = array(
                'payment_method_types' => ['card'],
                'line_items' => [[
                    'price_data' => [
                        'currency' => strtolower($currency),
                        'product_data' => [
                            'name' => $description ?: 'Appointment Booking',
                            'description' => "Appointment with {$booking->provider_name} for {$booking->service_name}",
                        ],
                        'unit_amount' => $this->convert_to_cents($amount, $currency),
                    ],
                    'quantity' => 1,
                ]],
                'mode' => 'payment',
                'success_url' => $this->get_success_url($booking_id),
                'cancel_url' => $this->get_cancel_url($booking_id),
                'metadata' => [
                    'booking_id' => $booking_id,
                    'customer_name' => $booking->customer_name,
                    'customer_email' => $booking->customer_email,
                ],
                'customer_email' => $booking->customer_email,
            );
            
            // Add statement descriptor if set
            if (!empty($this->settings['additional_settings']['statement_descriptor'])) {
                $session_data['payment_intent_data'] = [
                    'statement_descriptor' => substr($this->settings['additional_settings']['statement_descriptor'], 0, 22)
                ];
            }
            
            $session = \Stripe\Checkout\Session::create($session_data);
            
            return array(
                'success' => true,
                'payment_url' => $session->url,
                'session_id' => $session->id,
                'transaction_id' => $session->payment_intent
            );
            
        } catch (Exception $e) {
            return array(
                'success' => false,
                'error' => $e->getMessage()
            );
        }
    }
    
    public function verify_payment($session_id) {
        try {
            if (!class_exists('Stripe\Stripe')) {
                require_once APPOINTMENTS_PLUGIN_PATH . 'includes/libraries/stripe/init.php';
            }
            
            \Stripe\Stripe::setApiKey($this->secret_key);
            
            $session = \Stripe\Checkout\Session::retrieve($session_id);
            $payment_intent = \Stripe\PaymentIntent::retrieve($session->payment_intent);
            
            return array(
                'success' => $payment_intent->status === 'succeeded',
                'transaction_id' => $payment_intent->id,
                'amount' => $this->convert_from_cents($payment_intent->amount, $payment_intent->currency),
                'currency' => strtoupper($payment_intent->currency),
                'metadata' => $session->metadata,
                'payment_status' => $payment_intent->status
            );
            
        } catch (Exception $e) {
            return array(
                'success' => false,
                'error' => $e->getMessage()
            );
        }
    }
    
    public function handle_webhook() {
        $payload = @file_get_contents('php://input');
        $sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'];
        $endpoint_secret = $this->settings['webhook_secret'] ?? '';
        
        try {
            if (!class_exists('Stripe\Stripe')) {
                require_once APPOINTMENTS_PLUGIN_PATH . 'includes/libraries/stripe/init.php';
            }
            
            $event = \Stripe\Webhook::constructEvent(
                $payload, $sig_header, $endpoint_secret
            );
            
            switch ($event->type) {
                case 'checkout.session.completed':
                    $session = $event->data->object;
                    $this->handle_completed_session($session);
                    break;
                    
                case 'payment_intent.succeeded':
                    $payment_intent = $event->data->object;
                    $this->handle_succeeded_payment($payment_intent);
                    break;
                    
                case 'payment_intent.payment_failed':
                    $payment_intent = $event->data->object;
                    $this->handle_failed_payment($payment_intent);
                    break;
            }
            
            return array('success' => true);
            
        } catch (Exception $e) {
            return array(
                'success' => false,
                'error' => $e->getMessage()
            );
        }
    }
    
    private function handle_completed_session($session) {
        $booking_id = $session->metadata->booking_id ?? null;
        
        if ($booking_id) {
            $booking_model = new Booking_Model();
            $booking_model->update_payment_status($booking_id, 'paid', $session->payment_intent);
            
            // Send confirmation notifications
            $this->send_confirmation_notifications($booking_id);
        }
    }
    
    private function handle_succeeded_payment($payment_intent) {
        // Additional handling for successful payments
        error_log("Stripe payment succeeded: " . $payment_intent->id);
    }
    
    private function handle_failed_payment($payment_intent) {
        $booking_model = new Booking_Model();
        
        // Find booking by transaction ID
        global $wpdb;
        $tables = Appointments_Database::get_tables();
        $booking = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$tables['bookings']} WHERE transaction_id = %s",
            $payment_intent->id
        ));
        
        if ($booking) {
            $booking_model->update_payment_status($booking->id, 'failed');
        }
    }
    
    public function get_supported_currencies() {
        return array('USD', 'EUR', 'GBP', 'CAD', 'AUD', 'JPY');
    }
    
    public function is_available() {
        return !empty($this->secret_key) && !empty($this->publishable_key);
    }
    
    public function test_connection() {
        try {
            if (!class_exists('Stripe\Stripe')) {
                require_once APPOINTMENTS_PLUGIN_PATH . 'includes/libraries/stripe/init.php';
            }
            
            \Stripe\Stripe::setApiKey($this->secret_key);
            
            // Make a simple API call to test connection
            $balance = \Stripe\Balance::retrieve();
            
            return array(
                'success' => true,
                'data' => array(
                    'balance_available' => $this->format_stripe_balance($balance->available[0]->amount, $balance->available[0]->currency),
                    'balance_pending' => $this->format_stripe_balance($balance->pending[0]->amount, $balance->pending[0]->currency),
                    'livemode' => $balance->livemode
                )
            );
            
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
                'label' => 'Publishable Key',
                'type' => 'text',
                'required' => true
            ),
            'api_secret' => array(
                'label' => 'Secret Key',
                'type' => 'password',
                'required' => true
            ),
            'webhook_secret' => array(
                'label' => 'Webhook Secret',
                'type' => 'password',
                'required' => false
            )
        );
    }
    
    private function convert_to_cents($amount, $currency) {
        // Currencies that don't use cents
        $zero_decimal_currencies = array('JPY', 'KRW', 'VND');
        
        if (in_array($currency, $zero_decimal_currencies)) {
            return (int) round($amount);
        }
        
        return (int) round($amount * 100);
    }
    
    private function convert_from_cents($amount, $currency) {
        $zero_decimal_currencies = array('JPY', 'KRW', 'VND');
        
        if (in_array($currency, $zero_decimal_currencies)) {
            return (float) $amount;
        }
        
        return (float) ($amount / 100);
    }
    
    private function get_success_url($booking_id) {
        return home_url("/booking-success?booking_id={$booking_id}&session_id={CHECKOUT_SESSION_ID}");
    }
    
    private function get_cancel_url($booking_id) {
        return home_url("/booking-cancel?booking_id={$booking_id}");
    }
    
    private function format_stripe_balance($amount, $currency) {
        return $this->convert_from_cents($amount, $currency) . ' ' . strtoupper($currency);
    }
    
    private function send_confirmation_notifications($booking_id) {
        // This will be implemented in notifications step
        error_log("Sending confirmation for booking: " . $booking_id);
    }
}

// Add these methods to the Stripe_Payment class

public function refund_payment($transaction_id, $amount, $currency) {
    try {
        if (!class_exists('Stripe\Stripe')) {
            require_once APPOINTMENTS_PLUGIN_PATH . 'includes/libraries/stripe/init.php';
        }
        
        \Stripe\Stripe::setApiKey($this->secret_key);
        
        $refund = \Stripe\Refund::create([
            'payment_intent' => $transaction_id,
            'amount' => $this->convert_to_cents($amount, $currency),
        ]);
        
        return array(
            'success' => true,
            'refund_id' => $refund->id,
            'status' => $refund->status,
            'amount' => $this->convert_from_cents($refund->amount, $currency)
        );
        
    } catch (Exception $e) {
        return array(
            'success' => false,
            'error' => $e->getMessage()
        );
    }
}

public function get_payment_status($transaction_id) {
    try {
        if (!class_exists('Stripe\Stripe')) {
            require_once APPOINTMENTS_PLUGIN_PATH . 'includes/libraries/stripe/init.php';
        }
        
        \Stripe\Stripe::setApiKey($this->secret_key);
        
        $payment_intent = \Stripe\PaymentIntent::retrieve($transaction_id);
        
        return array(
            'success' => true,
            'status' => $payment_intent->status,
            'amount' => $this->convert_from_cents($payment_intent->amount, $payment_intent->currency),
            'currency' => strtoupper($payment_intent->currency),
            'created' => $payment_intent->created
        );
        
    } catch (Exception $e) {
        return array(
            'success' => false,
            'error' => $e->getMessage()
        );
    }
}