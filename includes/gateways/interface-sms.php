<?php

interface SmsDriverInterface {
    
    public function __construct($settings);
    
    public function send_sms($to, $message, $from = '');
    
    public function get_balance();
    
    public function get_sender_id();
    
    public function is_available();
    
    public function test_connection();
    
    public function get_gateway_settings();
}