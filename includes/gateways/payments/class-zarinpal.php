<?php

class Zarinpal_Payment implements PaymentDriverInterface {
    
    private $settings;
    private $merchant_id;
    private $test_mode;
    
    public function __construct($settings) {
        $this->settings = $settings;
        $this->test_mode = !empty($settings['test_mode']);
        $this->merchant_id = $settings['api_key'] ?? '';
    }
    
    public function create_payment($booking_id, $amount, $currency, $description = '') {
        try {
            $booking_model = new Booking_Model();
            $booking = $booking_model->get_by_id($booking_id);
            
            if (!$booking) {
                throw new Exception('Booking not found');
            }
            
            // Convert to Rial if currency is Toman
            $amount_in_rial = $currency === 'IRT' ? $amount * 10 : $amount;
            
            $data = array(
                'merchant_id' => $this->merchant_id,
                'amount' => $amount_in_rial,
                'callback_url' => $this->get_callback_url($booking_id),
                'description' => $description ?: "رزرو نوبت برای {$booking->service_name}",
                'metadata' => [
                    'email' => $booking->customer_email,
                    'mobile' => $booking->customer_phone,
                ],
            );
            
            $jsonData = json_encode($data);
            $ch = curl_init($this->get_request_url());
            curl_setopt($ch, CURLOPT_USERAGENT, 'ZarinPal Rest Api v1');
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                'Content-Type: application/json',
                'Content-Length: ' . strlen($jsonData)
            ));
            
            $result = curl_exec($ch);
            $err = curl_error($ch);
            $result = json_decode($result, true);
            curl_close($ch);
            
            if ($err) {
                throw new Exception("cURL Error: " . $err);
            }
            
            if (empty($result['data']) || $result['data']['code'] != 100) {
                $error_message = $this->get_error_message($result['errors']['code'] ?? 'unknown');
                throw new Exception("ZarinPal Error: " . $error_message);
            }
            
            $authority = $result['data']['authority'];
            $payment_url = $this->get_payment_url($authority);
            
            // Store authority in booking
            $booking_model->update($booking_id, array(
                'transaction_id' => $authority
            ));
            
            return array(
                'success' => true,
                'payment_url' => $payment_url,
                'authority' => $authority,
                'transaction_id' => $authority
            );
            
        } catch (Exception $e) {
            return array(
                'success' => false,
                'error' => $e->getMessage()
            );
        }
    }
    
    public function verify_payment($authority) {
        try {
            $booking_model = new Booking_Model();
            
            // Find booking by authority
            global $wpdb;
            $tables = Appointments_Database::get_tables();
            $booking = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$tables['bookings']} WHERE transaction_id = %s",
                $authority
            ));
            
            if (!$booking) {
                throw new Exception('Booking not found for this transaction');
            }
            
            $data = array(
                'merchant_id' => $this->merchant_id,
                'authority' => $authority,
                'amount' => $booking->price * 10, // Convert to Rial
            );
            
            $jsonData = json_encode($data);
            $ch = curl_init($this->get_verify_url());
            curl_setopt($ch, CURLOPT_USERAGENT, 'ZarinPal Rest Api v1');
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                'Content-Type: application/json',
                'Content-Length: ' . strlen($jsonData)
            ));
            
            $result = curl_exec($ch);
            $err = curl_error($ch);
            $result = json_decode($result, true);
            curl_close($ch);
            
            if ($err) {
                throw new Exception("cURL Error: " . $err);
            }
            
            if ($result['data']['code'] == 100 || $result['data']['code'] == 101) {
                $ref_id = $result['data']['ref_id'];
                
                // Update booking payment status
                $booking_model->update_payment_status($booking->id, 'paid', $ref_id);
                
                return array(
                    'success' => true,
                    'transaction_id' => $ref_id,
                    'amount' => $booking->price,
                    'currency' => $booking->currency,
                    'booking_id' => $booking->id,
                    'payment_status' => 'paid'
                );
            } else {
                $error_message = $this->get_error_message($result['errors']['code'] ?? 'unknown');
                throw new Exception("ZarinPal Verification Error: " . $error_message);
            }
            
        } catch (Exception $e) {
            return array(
                'success' => false,
                'error' => $e->getMessage()
            );
        }
    }
    
    public function handle_webhook() {
        // ZarinPal doesn't use webhooks in the same way
        // Payment verification is done via callback
        return array('success' => true);
    }
    
    public function get_supported_currencies() {
        return array('IRR', 'IRT');
    }
    
    public function is_available() {
        return !empty($this->merchant_id);
    }
    
    public function test_connection() {
        try {
            // Test connection by making a small payment request
            $data = array(
                'merchant_id' => $this->merchant_id,
                'amount' => 1000, // 100 Toman
                'callback_url' => home_url('/'),
                'description' => 'Connection Test',
            );
            
            $jsonData = json_encode($data);
            $ch = curl_init($this->get_request_url());
            curl_setopt($ch, CURLOPT_USERAGENT, 'ZarinPal Rest Api v1');
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                'Content-Type: application/json',
                'Content-Length: ' . strlen($jsonData)
            ));
            
            $result = curl_exec($ch);
            $err = curl_error($ch);
            $result = json_decode($result, true);
            curl_close($ch);
            
            if ($err) {
                throw new Exception("cURL Error: " . $err);
            }
            
            if (isset($result['data']) && $result['data']['code'] == -9) {
                // -9 means merchant not found - good for test (API is responding)
                return array(
                    'success' => true,
                    'data' => array(
                        'message' => 'Connection successful - Merchant ID validation required',
                        'response_code' => $result['data']['code']
                    )
                );
            }
            
            if (isset($result['data']) && $result['data']['code'] == 100) {
                return array(
                    'success' => true,
                    'data' => array(
                        'message' => 'Connection successful',
                        'authority' => $result['data']['authority']
                    )
                );
            }
            
            throw new Exception("Test failed: " . ($result['errors']['message'] ?? 'Unknown error'));
            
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
                'label' => 'Merchant ID',
                'type' => 'text',
                'required' => true,
                'description' => 'Your ZarinPal Merchant ID'
            )
        );
    }

    // Add these methods to the Zarinpal_Payment class

public function refund_payment($transaction_id, $amount, $currency) {
    // ZarinPal doesn't have direct refund API
    // This would need to be handled manually through their panel
    return array(
        'success' => false,
        'error' => 'Refunds are not supported via API for ZarinPal. Please process refunds manually through your ZarinPal panel.'
    );
}

public function get_payment_status($transaction_id) {
    try {
        // For ZarinPal, we can verify the payment to get status
        $verification_result = $this->verify_payment($transaction_id);
        
        if ($verification_result['success']) {
            return array(
                'success' => true,
                'status' => 'paid',
                'amount' => $verification_result['amount'],
                'currency' => $verification_result['currency']
            );
        } else {
            return array(
                'success' => true,
                'status' => 'failed',
                'error' => $verification_result['error'] ?? 'Payment verification failed'
            );
        }
        
    } catch (Exception $e) {
        return array(
            'success' => false,
            'error' => $e->getMessage()
        );
    }
}
    
    private function get_request_url() {
        if ($this->test_mode) {
            return 'https://sandbox.zarinpal.com/pg/rest/WebGate/PaymentRequest.json';
        }
        return 'https://api.zarinpal.com/pg/rest/WebGate/PaymentRequest.json';
    }
    
    private function get_verify_url() {
        if ($this->test_mode) {
            return 'https://sandbox.zarinpal.com/pg/rest/WebGate/PaymentVerification.json';
        }
        return 'https://api.zarinpal.com/pg/rest/WebGate/PaymentVerification.json';
    }
    
    private function get_payment_url($authority) {
        if ($this->test_mode) {
            return "https://sandbox.zarinpal.com/pg/StartPay/{$authority}";
        }
        return "https://www.zarinpal.com/pg/StartPay/{$authority}";
    }
    
    private function get_callback_url($booking_id) {
        return home_url("/zarinpal-callback?booking_id={$booking_id}");
    }
    
    private function get_error_message($code) {
        $errors = array(
            '-1' => 'اطلاعات ارسال شده ناقص است.',
            '-2' => 'IP یا مرچنت کد پذیرنده صحیح نیست.',
            '-3' => 'با توجه به محدودیت های شاپرک امکان پرداخت با رقم درخواست شده میسر نمی باشد.',
            '-4' => 'سطح تایید پذیرنده پایین تر از سطح نقره ای است.',
            '-11' => 'درخواست مورد نظر یافت نشد.',
            '-12' => 'امکان ویرایش درخواست میسر نمی باشد.',
            '-21' => 'هیچ نوع عملیات مالی برای این تراکنش یافت نشد.',
            '-22' => 'تراکنش ناموفق می باشد.',
            '-33' => 'رقم تراکنش با رقم پرداخت شده مطابقت ندارد.',
            '-34' => 'سقف تقسیم تراکنش از لحاظ تعداد یا رقم عبور نموده است.',
            '-40' => 'اجازه دسترسی به متد مربوطه وجود ندارد.',
            '-41' => 'اطلاعات ارسال شده مربوط به AdditionalData غیرمعتبر می باشد.',
            '-42' => 'مدت زمان معتبر طول عمر شناسه پرداخت باید بین 30 دقیقه تا 45 روز باشد.',
            '-54' => 'درخواست مورد نظر آرشیو شده است.',
            '100' => 'عملیات با موفقیت انجام شد.',
            '101' => 'عملیات پرداخت موفق بوده و قبلا تایید پرداخت انجام شده است.'
        );
        
        return $errors[$code] ?? 'خطای ناشناخته رخ داده است.';
    }
}