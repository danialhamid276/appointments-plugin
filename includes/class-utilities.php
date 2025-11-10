<?php

class Appointments_Utilities {
    
    public static function format_price($price, $currency = 'IRR') {
        $formatted = number_format($price);
        
        switch ($currency) {
            case 'IRR':
                return $formatted . ' تومان';
            case 'USD':
                return '$' . $formatted;
            case 'EUR':
                return '€' . $formatted;
            default:
                return $formatted . ' ' . $currency;
        }
    }
    
    public static function get_status_badge($status) {
        $statuses = array(
            'pending' => array('label' => 'در انتظار', 'class' => 'warning'),
            'confirmed' => array('label' => 'تأیید شده', 'class' => 'success'),
            'cancelled' => array('label' => 'لغو شده', 'class' => 'error'),
            'completed' => array('label' => 'تکمیل شده', 'class' => 'info')
        );
        
        if (isset($statuses[$status])) {
            $badge = $statuses[$status];
            return '<span class="appointments-badge appointments-badge-' . $badge['class'] . '">' . $badge['label'] . '</span>';
        }
        
        return '<span class="appointments-badge">' . $status . '</span>';
    }
    
    public static function validate_phone($phone) {
        // Persian phone number validation
        $pattern = '/^(\+98|0)?9\d{9}$/';
        return preg_match($pattern, $phone);
    }
    
    public static function sanitize_phone($phone) {
        // Remove any non-digit characters except +
        $phone = preg_replace('/[^\d+]/', '', $phone);
        
        // Convert to international format if starts with 0
        if (substr($phone, 0, 1) === '0') {
            $phone = '+98' . substr($phone, 1);
        }
        
        return $phone;
    }
}