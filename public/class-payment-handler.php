<?php

class Payment_Handler {
    
    private $payment_manager;
    private $booking_model;
    
    public function __construct() {
        $this->payment_manager = new Payment_Manager();
        $this->booking_model = new Booking_Model();
        
        add_action('wp_ajax_process_booking_payment', array($this, 'process_booking_payment'));
        add_action('wp_ajax_nopriv_process_booking_payment', array($this, 'process_booking_payment'));
        
        add_action('wp_ajax_verify_payment', array($this, 'verify_payment'));
        add_action('wp_ajax_nopriv_verify_payment', array($this, 'verify_payment'));
        
        add_action('wp_ajax_get_payment_status', array($this, 'get_payment_status'));
        add_action('wp_ajax_nopriv_get_payment_status', array($this, 'get_payment_status'));
        
        // Payment success and cancel pages
        add_action('template_redirect', array($this, 'handle_payment_return'));
    }
    
    /**
     * Process booking payment via AJAX
     */
    public function process_booking_payment() {
        check_ajax_referer('appointments_frontend_nonce', 'nonce');
        
        $booking_id = intval($_POST['booking_id']);
        $gateway_name = sanitize_text_field($_POST['gateway_name'] ?? '');
        
        $result = $this->payment_manager->process_booking_payment($booking_id, $gateway_name);
        
        if ($result['success']) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result);
        }
    }
    
    /**
     * Verify payment via AJAX
     */
    public function verify_payment() {
        check_ajax_referer('appointments_frontend_nonce', 'nonce');
        
        $gateway_name = sanitize_text_field($_POST['gateway_name']);
        $transaction_id = sanitize_text_field($_POST['transaction_id']);
        
        $result = $this->payment_manager->verify_payment($gateway_name, $transaction_id);
        
        if ($result['success']) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result);
        }
    }
    
    /**
     * Get payment status via AJAX
     */
    public function get_payment_status() {
        check_ajax_referer('appointments_frontend_nonce', 'nonce');
        
        $booking_id = intval($_POST['booking_id']);
        
        $result = $this->payment_manager->get_payment_status($booking_id);
        
        wp_send_json_success($result);
    }
    
    /**
     * Handle payment return pages
     */
    public function handle_payment_return() {
        if (is_page('booking-success') || is_page('booking-cancel')) {
            $this->display_payment_result_page();
        }
        
        // Handle payment callback URLs
        if (isset($_GET['appointments_payment_callback'])) {
            $this->handle_payment_callback();
        }
    }
    
    /**
     * Display payment result pages
     */
    private function display_payment_result_page() {
        $booking_id = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;
        $session_id = isset($_GET['session_id']) ? sanitize_text_field($_GET['session_id']) : '';
        
        if (!$booking_id && !$session_id) {
            return;
        }
        
        // Find booking by ID or session ID
        if ($booking_id) {
            $booking = $this->booking_model->get_by_id($booking_id);
        } else {
            $booking = $this->find_booking_by_session($session_id);
        }
        
        if (!$booking) {
            $this->display_error_page('Booking not found.');
            return;
        }
        
        $is_success_page = is_page('booking-success');
        
        if ($is_success_page) {
            $this->display_success_page($booking);
        } else {
            $this->display_cancel_page($booking);
        }
        
        exit;
    }
    
    /**
     * Display payment success page
     */
    private function display_success_page($booking) {
        $payment_status = $this->payment_manager->get_payment_status($booking->id);
        
        // If payment is not verified yet, try to verify it
        if ($booking->payment_status === 'pending' && !empty($booking->transaction_id)) {
            $verification_result = $this->payment_manager->verify_payment(
                $booking->payment_gateway,
                $booking->transaction_id
            );
            
            if ($verification_result['success']) {
                $payment_status['payment_status'] = 'paid';
                $payment_status['message'] = 'Payment verified successfully!';
            }
        }
        
        $this->render_payment_template('success', array(
            'booking' => $booking,
            'payment_status' => $payment_status
        ));
    }
    
    /**
     * Display payment cancellation page
     */
    private function display_cancel_page($booking) {
        $this->render_payment_template('cancel', array(
            'booking' => $booking,
            'message' => 'Your payment was cancelled. You can try again if you wish.'
        ));
    }
    
    /**
     * Display error page
     */
    private function display_error_page($message) {
        $this->render_payment_template('error', array(
            'message' => $message
        ));
    }
    
    /**
     * Render payment template
     */
    private function render_payment_template($type, $data) {
        $template_file = APPOINTMENTS_PLUGIN_PATH . "public/templates/payment-{$type}.php";
        
        if (file_exists($template_file)) {
            extract($data);
            include $template_file;
        } else {
            // Fallback template
            $this->render_fallback_template($type, $data);
        }
    }
    
    /**
     * Fallback template renderer
     */
    private function render_fallback_template($type, $data) {
        ?>
        <!DOCTYPE html>
        <html dir="rtl">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Payment <?php echo ucfirst($type); ?> - <?php bloginfo('name'); ?></title>
            <style>
                body { font-family: Tahoma, Arial, sans-serif; background: #f4f4f4; margin: 0; padding: 0; direction: rtl; }
                .container { max-width: 600px; margin: 50px auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
                .success { border-left: 4px solid #28a745; }
                .cancel { border-left: 4px solid #ffc107; }
                .error { border-left: 4px solid #dc3545; }
                h1 { color: #333; margin-bottom: 20px; }
                .booking-info { background: #f8f9fa; padding: 15px; border-radius: 4px; margin: 20px 0; }
                .actions { margin-top: 30px; }
                .button { display: inline-block; padding: 10px 20px; background: #0073aa; color: white; text-decoration: none; border-radius: 4px; margin-right: 10px; }
            </style>
        </head>
        <body>
            <div class="container <?php echo $type; ?>">
                <?php if ($type === 'success'): ?>
                    <h1>✅ پرداخت موفق</h1>
                    <?php if (isset($data['booking'])): ?>
                        <div class="booking-info">
                            <p><strong>شماره رزرو:</strong> #<?php echo $data['booking']->id; ?></p>
                            <p><strong>خدمت:</strong> <?php echo $data['booking']->service_name; ?></p>
                            <p><strong>ارائه دهنده:</strong> <?php echo $data['booking']->provider_name; ?></p>
                            <p><strong>تاریخ:</strong> <?php echo $data['booking']->appointment_date; ?></p>
                            <p><strong>زمان:</strong> <?php echo $data['booking']->appointment_time; ?></p>
                        </div>
                    <?php endif; ?>
                    <p>پرداخت شما با موفقیت انجام شد. یک ایمیل تأیید برای شما ارسال شده است.</p>
                    
                <?php elseif ($type === 'cancel'): ?>
                    <h1>❌ پرداخت لغو شد</h1>
                    <?php if (isset($data['booking'])): ?>
                        <div class="booking-info">
                            <p><strong>شماره رزرو:</strong> #<?php echo $data['booking']->id; ?></p>
                        </div>
                    <?php endif; ?>
                    <p>پرداخت شما لغو شد. در صورت تمایل می‌توانید مجدداً اقدام به پرداخت کنید.</p>
                    
                <?php else: ?>
                    <h1>⚠️ خطا</h1>
                    <p><?php echo $data['message']; ?></p>
                <?php endif; ?>
                
                <div class="actions">
                    <a href="<?php echo home_url(); ?>" class="button">بازگشت به صفحه اصلی</a>
                    <?php if (isset($data['booking'])): ?>
                        <a href="<?php echo home_url('/my-bookings'); ?>" class="button">مشاهده رزروها</a>
                    <?php endif; ?>
                </div>
            </div>
        </body>
        </html>
        <?php
    }
    
    /**
     * Handle payment callback from gateways
     */
    private function handle_payment_callback() {
        $gateway_name = sanitize_text_field($_GET['gateway'] ?? '');
        $action = sanitize_text_field($_GET['action'] ?? '');
        
        if (empty($gateway_name)) {
            wp_die('Invalid gateway');
        }
        
        switch ($action) {
            case 'webhook':
                $this->handle_webhook_callback($gateway_name);
                break;
                
            case 'return':
                $this->handle_return_callback($gateway_name);
                break;
                
            default:
                wp_die('Invalid action');
        }
    }
    
    /**
     * Handle webhook callback
     */
    private function handle_webhook_callback($gateway_name) {
        $result = $this->payment_manager->handle_webhook($gateway_name);
        
        if ($result['success']) {
            status_header(200);
            echo 'Webhook processed successfully';
        } else {
            status_header(400);
            echo 'Webhook processing failed: ' . $result['error'];
        }
        
        exit;
    }
    
    /**
     * Handle return callback
     */
    private function handle_return_callback($gateway_name) {
        $transaction_id = sanitize_text_field($_GET['transaction_id'] ?? '');
        $booking_id = intval($_GET['booking_id'] ?? 0);
        
        if (empty($transaction_id) && empty($booking_id)) {
            wp_redirect(home_url('/booking-error'));
            exit;
        }
        
        // Verify payment
        if (!empty($transaction_id)) {
            $verification_result = $this->payment_manager->verify_payment($gateway_name, $transaction_id);
        } else {
            $verification_result = $this->payment_manager->get_payment_status($booking_id);
        }
        
        if ($verification_result['success'] && $verification_result['payment_status'] === 'paid') {
            wp_redirect(home_url('/booking-success?booking_id=' . $verification_result['booking_id']));
        } else {
            wp_redirect(home_url('/booking-cancel?booking_id=' . $booking_id));
        }
        
        exit;
    }
    
    /**
     * Find booking by session ID
     */
    private function find_booking_by_session($session_id) {
        global $wpdb;
        $tables = Appointments_Database::get_tables();
        
        // This would need to be implemented based on how session IDs are stored
        // For Stripe, session ID might be stored in transaction_id or a separate field
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$tables['bookings']} WHERE transaction_id = %s",
            $session_id
        ));
    }
}