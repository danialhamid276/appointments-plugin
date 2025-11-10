<?php

class Provider_Model extends Appointments_Models {
    
    public function get_all($active_only = true) {
        $where = $active_only ? " WHERE is_active = 1" : "";
        return $this->db->get_results("SELECT * FROM {$this->tables['providers']}{$where} ORDER BY full_name");
    }
    
    public function get_by_id($id) {
        return $this->db->get_row($this->db->prepare(
            "SELECT * FROM {$this->tables['providers']} WHERE id = %d",
            $id
        ));
    }
    
    public function get_available_providers($date, $time, $duration = 30) {
        // This will be implemented later with availability checking
        return $this->get_all();
    }
    
    public function create($data) {
        $defaults = array(
            'user_id' => null,
            'full_name' => '',
            'email' => '',
            'phone' => '',
            'specialization' => '',
            'working_hours' => '{"monday":{"start":"09:00","end":"17:00"},"tuesday":{"start":"09:00","end":"17:00"},"wednesday":{"start":"09:00","end":"17:00"},"thursday":{"start":"09:00","end":"17:00"},"friday":{"start":"09:00","end":"17:00"},"saturday":{"start":"09:00","end":"17:00"},"sunday":{"start":"09:00","end":"17:00"}}',
            'is_active' => 1,
            'created_at' => current_time('mysql')
        );
        
        $data = wp_parse_args($data, $defaults);
        
        $result = $this->db->insert(
            $this->tables['providers'],
            $data,
            array('%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s')
        );
        
        return $result ? $this->db->insert_id : false;
    }
    
    public function update($id, $data) {
        $data['updated_at'] = current_time('mysql');
        
        $result = $this->db->update(
            $this->tables['providers'],
            $data,
            array('id' => $id),
            array('%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s'),
            array('%d')
        );
        
        return $result !== false;
    }
    
    public function delete($id) {
        return $this->db->delete(
            $this->tables['providers'],
            array('id' => $id),
            array('%d')
        );
    }
    
    public function toggle_status($id) {
        $provider = $this->get_by_id($id);
        if (!$provider) {
            return false;
        }
        
        $new_status = $provider->is_active ? 0 : 1;
        
        return $this->update($id, array('is_active' => $new_status));
    }
    
    public function get_working_hours($provider_id) {
        $provider = $this->get_by_id($provider_id);
        if (!$provider || empty($provider->working_hours)) {
            return $this->get_default_working_hours();
        }
        
        return json_decode($provider->working_hours, true);
    }
    
    private function get_default_working_hours() {
        return array(
            'monday' => array('start' => '09:00', 'end' => '17:00'),
            'tuesday' => array('start' => '09:00', 'end' => '17:00'),
            'wednesday' => array('start' => '09:00', 'end' => '17:00'),
            'thursday' => array('start' => '09:00', 'end' => '17:00'),
            'friday' => array('start' => '09:00', 'end' => '17:00'),
            'saturday' => array('start' => '09:00', 'end' => '17:00'),
            'sunday' => array('start' => '09:00', 'end' => '17:00')
        );
    }
}