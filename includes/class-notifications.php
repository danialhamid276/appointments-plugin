<?php

class Notifications_Manager {
    
    private $settings_model;
    private $gateway_manager;
    private $booking_model;
    private $service_model;
    private $provider_model;
    
    public function __construct() {
        $this->settings_model = new Settings_Model();
        $this->gateway_manager = new Gateway_Manager();
        $this->booking_model = new Booking_Model();
        $this->service_model = new Service_Model();
        $this->provider_model = new Provider_Model();
    }
    
    public function send_booking_confirmation($booking_id) {
        $booking = $this->booking_model->get_by_id($booking_id);
        
        if (!$booking) {
            return false;
        }
        
        $notification_type = 'booking_confirmation';
        $templates = $this->get_notification_templates($notification_type);
        
        $placeholders = $this->get_placeholders($booking);
        
        $results = array();
        
        // Send SMS
        if (!empty($templates['sms']['enabled']) && !empty($booking->customer_phone)) {
            $message = $this->replace_placeholders($templates['sms']['message'], $placeholders);
            $results['sms'] = $this->send_sms_notification($booking->customer_phone, $message);
        }
        
        // Send Email
        if (!empty($templates['email']['enabled']) && !empty($booking->customer_email)) {
            $subject = $this->replace_placeholders($templates['email']['subject'], $placeholders);
            $message = $this->replace_placeholders($templates['email']['message'], $placeholders);
            $results['email'] = $this->send_email_notification($booking->customer_email, $subject, $message);
        }
        
        // Send provider notification
        $this->send_provider_notification($booking, $notification_type);
        
        // Update booking flags
        $this->update_booking_notification_flags($booking_id, $results);
        
        return $results;
    }
    
    public function send_booking_reminder($booking_id) {
        $booking = $this->booking_model->get_by_id($booking_id);
        
        if (!$booking) {
            return false;
        }
        
        // Check if reminder should be sent (24 hours before appointment)
        $appointment_time = strtotime($booking->appointment_date . ' ' . $booking->appointment_time);
        $current_time = current_time('timestamp');
        $time_diff = $appointment_time - $current_time;
        
        if ($time_diff > 24 * 60 * 60 || $time_diff < 0) {
            return false; // Too early or too late to send reminder
        }
        
        $notification_type = 'booking_reminder';
        $templates = $this->get_notification_templates($notification_type);
        
        $placeholders = $this->get_placeholders($booking);
        
        $results = array();
        
        // Send SMS
        if (!empty($templates['sms']['enabled']) && !empty($booking->customer_phone)) {
            $message = $this->replace_placeholders($templates['sms']['message'], $placeholders);
            $results['sms'] = $this->send_sms_notification($booking->customer_phone, $message);
        }
        
        // Send Email
        if (!empty($templates['email']['enabled']) && !empty($booking->customer_email)) {
            $subject = $this->replace_placeholders($templates['email']['subject'], $placeholders);
            $message = $this->replace_placeholders($templates['email']['message'], $placeholders);
            $results['email'] = $this->send_email_notification($booking->customer_email, $subject, $message);
        }
        
        return $results;
    }
    
    public function send_booking_cancellation($booking_id) {
        $booking = $this->booking_model->get_by_id($booking_id);
        
        if (!$booking) {
            return false;
        }
        
        $notification_type = 'booking_cancellation';
        $templates = $this->get_notification_templates($notification_type);
        
        $placeholders = $this->get_placeholders($booking);
        
        $results = array();
        
        // Send SMS
        if (!empty($templates['sms']['enabled']) && !empty($booking->customer_phone)) {
            $message = $this->replace_placeholders($templates['sms']['message'], $placeholders);
            $results['sms'] = $this->send_sms_notification($booking->customer_phone, $message);
        }
        
        // Send Email
        if (!empty($templates['email']['enabled']) && !empty($booking->customer_email)) {
            $subject = $this->replace_placeholders($templates['email']['subject'], $placeholders);
            $message = $this->replace_placeholders($templates['email']['message'], $placeholders);
            $results['email'] = $this->send_email_notification($booking->customer_email, $subject, $message);
        }
        
        return $results;
    }
    
    public function send_payment_confirmation($booking_id) {
        $booking = $this->booking_model->get_by_id($booking_id);
        
        if (!$booking || $booking->payment_status !== 'paid') {
            return false;
        }
        
        $notification_type = 'payment_confirmation';
        $templates = $this->get_notification_templates($notification_type);
        
        $placeholders = $this->get_placeholders($booking);
        $placeholders['{payment_amount}'] = Appointments_Utilities::format_price($booking->price, $booking->currency);
        $placeholders['{payment_status}'] = $booking->payment_status;
        
        $results = array();
        
        // Send SMS
        if (!empty($templates['sms']['enabled']) && !empty($booking->customer_phone)) {
            $message = $this->replace_placeholders($templates['sms']['message'], $placeholders);
            $results['sms'] = $this->send_sms_notification($booking->customer_phone, $message);
        }
        
        // Send Email
        if (!empty($templates['email']['enabled']) && !empty($booking->customer_email)) {
            $subject = $this->replace_placeholders($templates['email']['subject'], $placeholders);
            $message = $this->replace_placeholders($templates['email']['message'], $placeholders);
            $results['email'] = $this->send_email_notification($booking->customer_email, $subject, $message);
        }
        
        return $results;
    }
    
    private function send_provider_notification($booking, $notification_type) {
        $provider = $this->provider_model->get_by_id($booking->provider_id);
        
        if (!$provider) {
            return false;
        }
        
        $templates = $this->get_notification_templates($notification_type . '_provider');
        
        if (empty($templates)) {
            return false;
        }
        
        $placeholders = $this->get_placeholders($booking);
        
        // Send SMS to provider
        if (!empty($templates['sms']['enabled']) && !empty($provider->phone)) {
            $message = $this->replace_placeholders($templates['sms']['message'], $placeholders);
            $this->send_sms_notification($provider->phone, $message);
        }
        
        // Send Email to provider
        if (!empty($templates['email']['enabled']) && !empty($provider->email)) {
            $subject = $this->replace_placeholders($templates['email']['subject'], $placeholders);
            $message = $this->replace_placeholders($templates['email']['message'], $placeholders);
            $this->send_email_notification($provider->email, $subject, $message);
        }
        
        return true;
    }
    
    private function send_sms_notification($phone, $message) {
        $sms_gateways = $this->gateway_manager->get_available_sms_gateways();
        
        if (empty($sms_gateways)) {
            return array(
                'success' => false,
                'error' => 'No SMS gateways available'
            );
        }
        
        // Use the first available gateway
        $gateway_name = array_key_first($sms_gateways);
        $gateway = $sms_gateways[$gateway_name];
        
        $result = $gateway->send_sms($phone, $message);
        
        // Log the SMS attempt
        $this->log_notification('sms', $phone, $message, $result);
        
        return $result;
    }
    
    private function send_email_notification($email, $subject, $message) {
        $headers = array('Content-Type: text/html; charset=UTF-8');
        
        // Apply email template
        $formatted_message = $this->apply_email_template($message, $subject);
        
        $result = wp_mail($email, $subject, $formatted_message, $headers);
        
        // Log the email attempt
        $this->log_notification('email', $email, $subject . ' - ' . $message, array('success' => $result));
        
        return array('success' => $result);
    }
    
    private function get_notification_templates($type) {
        $templates = $this->settings_model->get('notification_templates', array());
        
        if (!isset($templates[$type])) {
            return $this->get_default_template($type);
        }
        
        return $templates[$type];
    }
    
    private function get_default_template($type) {
        $default_templates = array(
            'booking_confirmation' => array(
                'sms' => array(
                    'enabled' => true,
                    'message' => 'رزرو شما تأیید شد. شماره رزرو: {booking_id} - خدمت: {service_name} - تاریخ: {appointment_date} ساعت {appointment_time} - ارائه دهنده: {provider_name}'
                ),
                'email' => array(
                    'enabled' => true,
                    'subject' => 'تأیید رزرو - {service_name}',
                    'message' => '<h3>رزرو شما تأیید شد</h3>
                                <p>شماره رزرو: <strong>{booking_id}</strong></p>
                                <p>خدمت: <strong>{service_name}</strong></p>
                                <p>ارائه دهنده: <strong>{provider_name}</strong></p>
                                <p>تاریخ و زمان: <strong>{appointment_date} ساعت {appointment_time}</strong></p>
                                <p>مدت زمان: <strong>{duration} دقیقه</strong></p>
                                <p>مبلغ: <strong>{price}</strong></p>
                                <p>با تشکر</p>'
                )
            ),
            'booking_confirmation_provider' => array(
                'sms' => array(
                    'enabled' => true,
                    'message' => 'رزرو جدید: {service_name} برای {customer_name} در {appointment_date} ساعت {appointment_time}'
                ),
                'email' => array(
                    'enabled' => true,
                    'subject' => 'رزرو جدید - {service_name}',
                    'message' => '<h3>رزرو جدید دریافت شد</h3>
                                <p>خدمت: <strong>{service_name}</strong></p>
                                <p>مشتری: <strong>{customer_name}</strong></p>
                                <p>تلفن: <strong>{customer_phone}</strong></p>
                                <p>تاریخ و زمان: <strong>{appointment_date} ساعت {appointment_time}</strong></p>
                                <p>مدت زمان: <strong>{duration} دقیقه</strong></p>'
                )
            ),
            'booking_reminder' => array(
                'sms' => array(
                    'enabled' => true,
                    'message' => 'یادآوری: فردا ساعت {appointment_time} نوبت {service_name} با {provider_name} دارید. شماره رزرو: {booking_id}'
                ),
                'email' => array(
                    'enabled' => true,
                    'subject' => 'یادآوری نوبت - {service_name}',
                    'message' => '<h3>یادآوری نوبت</h3>
                                <p>یادآوری می‌کنیم که فردا نوبت شما به شرح زیر است:</p>
                                <p>خدمت: <strong>{service_name}</strong></p>
                                <p>ارائه دهنده: <strong>{provider_name}</strong></p>
                                <p>زمان: <strong>{appointment_date} ساعت {appointment_time}</strong></p>
                                <p>مدت زمان: <strong>{duration} دقیقه</strong></p>
                                <p>لطفاً به موقع حضور داشته باشید.</p>'
                )
            ),
            'booking_cancellation' => array(
                'sms' => array(
                    'enabled' => true,
                    'message' => 'رزرو شما لغو شد. شماره رزرو: {booking_id} - خدمت: {service_name}'
                ),
                'email' => array(
                    'enabled' => true,
                    'subject' => 'لغو رزرو - {service_name}',
                    'message' => '<h3>رزرو شما لغو شد</h3>
                                <p>رزرو شما با مشخصات زیر لغو شد:</p>
                                <p>شماره رزرو: <strong>{booking_id}</strong></p>
                                <p>خدمت: <strong>{service_name}</strong></p>
                                <p>ارائه دهنده: <strong>{provider_name}</strong></p>
                                <p>تاریخ و زمان: <strong>{appointment_date} ساعت {appointment_time}</strong></p>'
                )
            ),
            'payment_confirmation' => array(
                'sms' => array(
                    'enabled' => true,
                    'message' => 'پرداخت شما تأیید شد. مبلغ: {payment_amount} - شماره رزرو: {booking_id}'
                ),
                'email' => array(
                    'enabled' => true,
                    'subject' => 'تأیید پرداخت - {service_name}',
                    'message' => '<h3>پرداخت شما با موفقیت انجام شد</h3>
                                <p>مبلغ: <strong>{payment_amount}</strong></p>
                                <p>وضعیت پرداخت: <strong>{payment_status}</strong></p>
                                <p>شماره رزرو: <strong>{booking_id}</strong></p>
                                <p>خدمت: <strong>{service_name}</strong></p>
                                <p>با تشکر از پرداخت شما</p>'
                )
            )
        );
        
        return $default_templates[$type] ?? array();
    }
    
    private function get_placeholders($booking) {
        $service = $this->service_model->get_by_id($booking->service_id);
        $provider = $this->provider_model->get_by_id($booking->provider_id);
        
        // Format date based on settings
        $date_format = get_option('appointments_date_format', 'jalali');
        $formatted_date = $this->format_appointment_date($booking->appointment_date, $date_format);
        
        return array(
            '{booking_id}' => $booking->id,
            '{customer_name}' => $booking->customer_name,
            '{customer_phone}' => $booking->customer_phone,
            '{customer_email}' => $booking->customer_email,
            '{service_name}' => $service ? $service->name : 'N/A',
            '{provider_name}' => $provider ? $provider->full_name : 'N/A',
            '{appointment_date}' => $formatted_date,
            '{appointment_time}' => $booking->appointment_time,
            '{duration}' => $booking->duration,
            '{price}' => Appointments_Utilities::format_price($booking->price, $booking->currency),
            '{status}' => $booking->status,
            '{payment_status}' => $booking->payment_status,
            '{notes}' => $booking->notes ?: 'بدون توضیح',
            '{current_date}' => date('Y-m-d'),
            '{current_time}' => date('H:i'),
            '{site_name}' => get_bloginfo('name'),
            '{site_url}' => get_site_url()
        );
    }
    
    private function replace_placeholders($text, $placeholders) {
        return str_replace(
            array_keys($placeholders),
            array_values($placeholders),
            $text
        );
    }
    
    private function apply_email_template($content, $subject = '') {
        $template = '
        <!DOCTYPE html>
        <html dir="rtl">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>' . esc_html($subject) . '</title>
            <style>
                body { font-family: Tahoma, Arial, sans-serif; line-height: 1.6; color: #333; background: #f4f4f4; margin: 0; padding: 0; }
                .container { max-width: 600px; margin: 0 auto; background: #ffffff; }
                .header { background: #0073aa; color: #ffffff; padding: 20px; text-align: center; }
                .content { padding: 30px; }
                .footer { background: #f1f1f1; padding: 20px; text-align: center; font-size: 12px; color: #666; }
                .booking-info { background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 5px; padding: 15px; margin: 15px 0; }
                .button { display: inline-block; padding: 10px 20px; background: #0073aa; color: #ffffff; text-decoration: none; border-radius: 3px; }
                @media only screen and (max-width: 600px) {
                    .container { width: 100% !important; }
                }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>' . get_bloginfo('name') . '</h1>
                </div>
                <div class="content">
                    ' . wpautop($content) . '
                </div>
                <div class="footer">
                    <p>این ایمیل به صورت خودکار ارسال شده است. لطفاً به آن پاسخ ندهید.</p>
                    <p>' . get_site_url() . '</p>
                </div>
            </div>
        </body>
        </html>';
        
        return $template;
    }
    
    // Replace the format_appointment_date method with this:

private function format_appointment_date($date, $format = 'gregorian') {
    if ($format === 'jalali') {
        return Jalali_Date::convert_date($date, 'Y/m/d');
    }
    
    return date_i18n(get_option('date_format'), strtotime($date));
}

// Also update the get_placeholders method to include Jalali date:

private function get_placeholders($booking) {
    $service = $this->service_model->get_by_id($booking->service_id);
    $provider = $this->provider_model->get_by_id($booking->provider_id);
    
    // Format date based on settings
    $date_format = get_option('appointments_date_format', 'jalali');
    $formatted_date = $this->format_appointment_date($booking->appointment_date, $date_format);
    
    // Also provide Jalali date specifically
    $jalali_date = Jalali_Date::convert_date($booking->appointment_date, 'Y/m/d');
    
    return array(
        '{booking_id}' => $booking->id,
        '{customer_name}' => $booking->customer_name,
        '{customer_phone}' => $booking->customer_phone,
        '{customer_email}' => $booking->customer_email,
        '{service_name}' => $service ? $service->name : 'N/A',
        '{provider_name}' => $provider ? $provider->full_name : 'N/A',
        '{appointment_date}' => $formatted_date,
        '{appointment_date_jalali}' => Jalali_Date::en_to_fa($jalali_date),
        '{appointment_time}' => $booking->appointment_time,
        '{duration}' => $booking->duration,
        '{price}' => Appointments_Utilities::format_price($booking->price, $booking->currency),
        '{status}' => $booking->status,
        '{payment_status}' => $booking->payment_status,
        '{notes}' => $booking->notes ?: 'بدون توضیح',
        '{current_date}' => $date_format === 'jalali' ? Jalali_Date::current_jalali('Y/m/d') : date('Y-m-d'),
        '{current_date_jalali}' => Jalali_Date::en_to_fa(Jalali_Date::current_jalali('Y/m/d')),
        '{current_time}' => date('H:i'),
        '{site_name}' => get_bloginfo('name'),
        '{site_url}' => get_site_url()
    );
}
    
    private function update_booking_notification_flags($booking_id, $results) {
        $update_data = array();
        
        if (isset($results['sms']) && $results['sms']['success']) {
            $update_data['sms_sent'] = 1;
        }
        
        if (isset($results['email']) && $results['email']['success']) {
            $update_data['email_sent'] = 1;
        }
        
        if (!empty($update_data)) {
            $this->booking_model->update($booking_id, $update_data);
        }
    }
    
    private function log_notification($type, $recipient, $content, $result) {
        $logs = $this->settings_model->get('notification_logs', array());
        
        $log_entry = array(
            'type' => $type,
            'recipient' => $recipient,
            'content' => $content,
            'result' => $result,
            'timestamp' => current_time('mysql'),
            'success' => $result['success'] ?? false
        );
        
        // Keep only last 100 logs
        array_unshift($logs, $log_entry);
        $logs = array_slice($logs, 0, 100);
        
        $this->settings_model->set('notification_logs', $logs);
    }
    
    public function get_notification_logs($limit = 50) {
        $logs = $this->settings_model->get('notification_logs', array());
        return array_slice($logs, 0, $limit);
    }
    
    public function clear_notification_logs() {
        return $this->settings_model->set('notification_logs', array());
    }
    
    // Cron job for sending reminders
    public function send_scheduled_reminders() {
        $bookings = $this->booking_model->get_upcoming_appointments(2); // Next 2 days
        
        $sent_count = 0;
        
        foreach ($bookings as $booking) {
            $appointment_time = strtotime($booking->appointment_date . ' ' . $booking->appointment_time);
            $current_time = current_time('timestamp');
            $time_diff = $appointment_time - $current_time;
            
            // Send reminder 24 hours before appointment
            if ($time_diff > 23 * 60 * 60 && $time_diff < 25 * 60 * 60) {
                $result = $this->send_booking_reminder($booking->id);
                if (!empty($result)) {
                    $sent_count++;
                }
            }
        }
        
        return $sent_count;
    }
}