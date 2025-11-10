<?php

class Booking_Model extends Appointments_Models {
    
    public function get_all($limit = 50, $offset = 0) {
        return $this->db->get_results(
            $this->db->prepare(
                "SELECT b.*, s.name as service_name, p.full_name as provider_name 
                 FROM {$this->tables['bookings']} b
                 LEFT JOIN {$this->tables['services']} s ON b.service_id = s.id
                 LEFT JOIN {$this->tables['providers']} p ON b.provider_id = p.id
                 ORDER BY b.appointment_date DESC, b.appointment_time DESC
                 LIMIT %d OFFSET %d",
                $limit, $offset
            )
        );
    }
    
    public function get_by_id($id) {
        return $this->db->get_row($this->db->prepare(
            "SELECT b.*, s.name as service_name, p.full_name as provider_name 
             FROM {$this->tables['bookings']} b
             LEFT JOIN {$this->tables['services']} s ON b.service_id = s.id
             LEFT JOIN {$this->tables['providers']} p ON b.provider_id = p.id
             WHERE b.id = %d",
            $id
        ));
    }
    
    public function get_by_status($status, $limit = 50) {
        return $this->db->get_results($this->db->prepare(
            "SELECT b.*, s.name as service_name, p.full_name as provider_name 
             FROM {$this->tables['bookings']} b
             LEFT JOIN {$this->tables['services']} s ON b.service_id = s.id
             LEFT JOIN {$this->tables['providers']} p ON b.provider_id = p.id
             WHERE b.status = %s
             ORDER BY b.appointment_date ASC, b.appointment_time ASC
             LIMIT %d",
            $status, $limit
        ));
    }
    
    public function create($data) {
        $defaults = array(
            'service_id' => 0,
            'provider_id' => 0,
            'customer_name' => '',
            'customer_email' => '',
            'customer_phone' => '',
            'appointment_date' => '',
            'appointment_time' => '',
            'duration' => 30,
            'status' => 'pending',
            'notes' => '',
            'price' => 0,
            'currency' => 'IRR',
            'payment_status' => 'pending',
            'created_at' => current_time('mysql')
        );
        
        $data = wp_parse_args($data, $defaults);
        
        // Check for duplicate booking
        if ($this->is_duplicate_booking($data)) {
            return new WP_Error('duplicate_booking', 'این زمان قبلاً رزرو شده است.');
        }
        
        $result = $this->db->insert(
            $this->tables['bookings'],
            $data,
            array('%d', '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%f', '%s', '%s', '%s')
        );
        
        return $result ? $this->db->insert_id : false;
    }
    
    public function update($id, $data) {
        $data['updated_at'] = current_time('mysql');
        
        $result = $this->db->update(
            $this->tables['bookings'],
            $data,
            array('id' => $id),
            array('%d', '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%f', '%s', '%s', '%s'),
            array('%d')
        );
        
        return $result !== false;
    }
    
    public function update_status($id, $status) {
        $allowed_statuses = array('pending', 'confirmed', 'cancelled', 'completed');
        if (!in_array($status, $allowed_statuses)) {
            return false;
        }
        
        return $this->update($id, array('status' => $status));
    }
    
    public function update_payment_status($id, $payment_status, $transaction_id = '') {
        $allowed_statuses = array('pending', 'paid', 'failed', 'refunded');
        if (!in_array($payment_status, $allowed_statuses)) {
            return false;
        }
        
        $data = array('payment_status' => $payment_status);
        if ($transaction_id) {
            $data['transaction_id'] = $transaction_id;
        }
        
        return $this->update($id, $data);
    }
    
    private function is_duplicate_booking($data) {
        return $this->db->get_var($this->db->prepare(
            "SELECT COUNT(*) FROM {$this->tables['bookings']} 
             WHERE provider_id = %d 
             AND appointment_date = %s 
             AND appointment_time = %s 
             AND status IN ('pending', 'confirmed')",
            $data['provider_id'], $data['appointment_date'], $data['appointment_time']
        )) > 0;
    }
    
    public function get_todays_appointments() {
        $today = current_time('Y-m-d');
        
        return $this->db->get_results($this->db->prepare(
            "SELECT b.*, s.name as service_name, p.full_name as provider_name 
             FROM {$this->tables['bookings']} b
             LEFT JOIN {$this->tables['services']} s ON b.service_id = s.id
             LEFT JOIN {$this->tables['providers']} p ON b.provider_id = p.id
             WHERE b.appointment_date = %s 
             AND b.status IN ('confirmed')
             ORDER BY b.appointment_time ASC",
            $today
        ));
    }
    
    public function get_upcoming_appointments($days = 7) {
        $start_date = current_time('Y-m-d');
        $end_date = date('Y-m-d', strtotime("+{$days} days"));
        
        return $this->db->get_results($this->db->prepare(
            "SELECT b.*, s.name as service_name, p.full_name as provider_name 
             FROM {$this->tables['bookings']} b
             LEFT JOIN {$this->tables['services']} s ON b.service_id = s.id
             LEFT JOIN {$this->tables['providers']} p ON b.provider_id = p.id
             WHERE b.appointment_date BETWEEN %s AND %s
             AND b.status IN ('confirmed')
             ORDER BY b.appointment_date ASC, b.appointment_time ASC",
            $start_date, $end_date
        ));
    }
}