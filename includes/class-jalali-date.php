<?php

class Jalali_Date {
    
    /**
     * Convert Gregorian date to Jalali date
     */
    public static function gregorian_to_jalali($g_y, $g_m, $g_d, $mod = '') {
        $g_days_in_month = array(31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31);
        $j_days_in_month = array(31, 31, 31, 31, 31, 31, 30, 30, 30, 30, 30, 29);
        
        $gy = $g_y - 1600;
        $gm = $g_m - 1;
        $gd = $g_d - 1;
        
        $g_day_no = 365 * $gy + self::div($gy + 3, 4) - self::div($gy + 99, 100) + self::div($gy + 399, 400);
        
        for ($i = 0; $i < $gm; ++$i) {
            $g_day_no += $g_days_in_month[$i];
        }
        if ($gm > 1 && (($gy % 4 == 0 && $gy % 100 != 0) || ($gy % 400 == 0))) {
            $g_day_no++;
        }
        $g_day_no += $gd;
        
        $j_day_no = $g_day_no - 79;
        
        $j_np = self::div($j_day_no, 12053);
        $j_day_no = $j_day_no % 12053;
        
        $jy = 979 + 33 * $j_np + 4 * self::div($j_day_no, 1461);
        $j_day_no %= 1461;
        
        if ($j_day_no >= 366) {
            $jy += self::div($j_day_no - 1, 365);
            $j_day_no = ($j_day_no - 1) % 365;
        }
        
        for ($i = 0; $i < 11 && $j_day_no >= $j_days_in_month[$i]; ++$i) {
            $j_day_no -= $j_days_in_month[$i];
        }
        $jm = $i + 1;
        $jd = $j_day_no + 1;
        
        if ($mod == '') {
            return array($jy, $jm, $jd);
        }
        
        return self::format_jalali($jy, $jm, $jd, $mod);
    }
    
    /**
     * Convert Jalali date to Gregorian date
     */
    public static function jalali_to_gregorian($j_y, $j_m, $j_d) {
        $g_days_in_month = array(31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31);
        $j_days_in_month = array(31, 31, 31, 31, 31, 31, 30, 30, 30, 30, 30, 29);
        
        $jy = $j_y - 979;
        $jm = $j_m - 1;
        $jd = $j_d - 1;
        
        $j_day_no = 365 * $jy + self::div($jy, 33) * 8 + self::div($jy % 33 + 3, 4);
        for ($i = 0; $i < $jm; ++$i) {
            $j_day_no += $j_days_in_month[$i];
        }
        $j_day_no += $jd;
        
        $g_day_no = $j_day_no + 79;
        
        $gy = 1600 + 400 * self::div($g_day_no, 146097);
        $g_day_no = $g_day_no % 146097;
        
        $leap = true;
        if ($g_day_no >= 36525) {
            $g_day_no--;
            $gy += 100 * self::div($g_day_no, 36524);
            $g_day_no = $g_day_no % 36524;
            
            if ($g_day_no >= 365) {
                $g_day_no++;
            } else {
                $leap = false;
            }
        }
        
        $gy += 4 * self::div($g_day_no, 1461);
        $g_day_no %= 1461;
        
        if ($g_day_no >= 366) {
            $leap = false;
            $g_day_no--;
            $gy += self::div($g_day_no, 365);
            $g_day_no = $g_day_no % 365;
        }
        
        for ($i = 0; $g_day_no >= $g_days_in_month[$i] + ($i == 1 && $leap); $i++) {
            $g_day_no -= $g_days_in_month[$i] + ($i == 1 && $leap);
        }
        $gm = $i + 1;
        $gd = $g_day_no + 1;
        
        return array($gy, $gm, $gd);
    }
    
    /**
     * Format Jalali date
     */
    public static function format_jalali($jy, $jm, $jd, $format) {
        $persian_months = array(
            'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور',
            'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'
        );
        
        $persian_weekdays = array(
            'شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه'
        );
        
        $formatted = $format;
        
        // Replace year
        $formatted = str_replace('Y', $jy, $formatted);
        $formatted = str_replace('y', substr($jy, -2), $formatted);
        
        // Replace month
        $formatted = str_replace('m', sprintf('%02d', $jm), $formatted);
        $formatted = str_replace('n', $jm, $formatted);
        $formatted = str_replace('F', $persian_months[$jm - 1], $formatted);
        $formatted = str_replace('M', substr($persian_months[$jm - 1], 0, 3), $formatted);
        
        // Replace day
        $formatted = str_replace('d', sprintf('%02d', $jd), $formatted);
        $formatted = str_replace('j', $jd, $formatted);
        
        // Replace week day
        $timestamp = mktime(0, 0, 0, self::jalali_to_gregorian($jy, $jm, $jd)[1], self::jalali_to_gregorian($jy, $jm, $jd)[2], self::jalali_to_gregorian($jy, $jm, $jd)[0]);
        $weekday = date('w', $timestamp);
        $weekday = ($weekday + 1) % 7; // Adjust for Persian week (Starts with Saturday)
        $formatted = str_replace('l', $persian_weekdays[$weekday], $formatted);
        $formatted = str_replace('D', substr($persian_weekdays[$weekday], 0, 2), $formatted);
        
        return $formatted;
    }
    
    /**
     * Convert English numbers to Persian numbers
     */
    public static function en_to_fa($string) {
        $english = array('0', '1', '2', '3', '4', '5', '6', '7', '8', '9');
        $persian = array('۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹');
        
        return str_replace($english, $persian, $string);
    }
    
    /**
     * Convert Persian numbers to English numbers
     */
    public static function fa_to_en($string) {
        $persian = array('۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹');
        $english = array('0', '1', '2', '3', '4', '5', '6', '7', '8', '9');
        
        return str_replace($persian, $english, $string);
    }
    
    /**
     * Get current Jalali date
     */
    public static function current_jalali($format = 'Y/m/d') {
        $current_time = current_time('timestamp');
        $g_y = date('Y', $current_time);
        $g_m = date('m', $current_time);
        $g_d = date('d', $current_time);
        
        list($j_y, $j_m, $j_d) = self::gregorian_to_jalali($g_y, $g_m, $g_d);
        
        return self::format_jalali($j_y, $j_m, $j_d, $format);
    }
    
    /**
     * Convert Gregorian date string to Jalali
     */
    public static function convert_date($date_string, $format = 'Y/m/d') {
        if (empty($date_string)) {
            return '';
        }
        
        $timestamp = strtotime($date_string);
        $g_y = date('Y', $timestamp);
        $g_m = date('m', $timestamp);
        $g_d = date('d', $timestamp);
        
        list($j_y, $j_m, $j_d) = self::gregorian_to_jalali($g_y, $g_m, $g_d);
        
        return self::format_jalali($j_y, $j_m, $j_d, $format);
    }
    
    /**
     * Convert Jalali date string to Gregorian
     */
    public static function convert_jalali_to_gregorian($jalali_date, $delimiter = '/') {
        $date_parts = explode($delimiter, self::fa_to_en($jalali_date));
        
        if (count($date_parts) !== 3) {
            return false;
        }
        
        $j_y = intval($date_parts[0]);
        $j_m = intval($date_parts[1]);
        $j_d = intval($date_parts[2]);
        
        list($g_y, $g_m, $g_d) = self::jalali_to_gregorian($j_y, $j_m, $j_d);
        
        return sprintf('%04d-%02d-%02d', $g_y, $g_m, $g_d);
    }
    
    /**
     * Validate Jalali date
     */
    public static function validate_jalali_date($jalali_date, $delimiter = '/') {
        $date_parts = explode($delimiter, self::fa_to_en($jalali_date));
        
        if (count($date_parts) !== 3) {
            return false;
        }
        
        $j_y = intval($date_parts[0]);
        $j_m = intval($date_parts[1]);
        $j_d = intval($date_parts[2]);
        
        // Check basic ranges
        if ($j_y < 1300 || $j_y > 1500) {
            return false;
        }
        
        if ($j_m < 1 || $j_m > 12) {
            return false;
        }
        
        // Check day range based on month
        $j_days_in_month = array(31, 31, 31, 31, 31, 31, 30, 30, 30, 30, 30, 29);
        
        // Check for leap year in Esfand
        if ($j_m == 12 && self::is_jalali_leap_year($j_y)) {
            $max_days = 30;
        } else {
            $max_days = $j_days_in_month[$j_m - 1];
        }
        
        if ($j_d < 1 || $j_d > $max_days) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Check if Jalali year is leap year
     */
    public static function is_jalali_leap_year($j_y) {
        $leap_years = array(1, 5, 9, 13, 17, 22, 26, 30);
        $remainder = $j_y % 33;
        return in_array($remainder, $leap_years);
    }
    
    /**
     * Integer division
     */
    private static function div($a, $b) {
        return (int) ($a / $b);
    }
    
    /**
     * Get Jalali month name
     */
    public static function get_jalali_month_name($month_number) {
        $persian_months = array(
            'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور',
            'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'
        );
        
        return isset($persian_months[$month_number - 1]) ? $persian_months[$month_number - 1] : '';
    }
    
    /**
     * Get Jalali week days
     */
    public static function get_jalali_week_days() {
        return array(
            'شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه'
        );
    }
}