<?php

interface PaymentDriverInterface {
    
    public function __construct($settings);
    
    public function create_payment($booking_id, $amount, $currency, $description = '');
    
    public function verify_payment($transaction_id);
    
    public function handle_webhook();
    
    public function get_supported_currencies();
    
    public function is_available();
    
    public function test_connection();
    
    public function get_gateway_settings();
}