<?php

class Service_Model extends Appointments_Models {
    
    public function get_all($active_only = true) {
        $where = $active_only ? " WHERE is_active = 1" : "";
        return $this->db->get_results("SELECT * FROM {$this->tables['services']}{$where} ORDER BY name");
    }
    
    public function get_by_id($id) {
        return $this->db->get_row($this->db->prepare(
            "SELECT * FROM {$this->tables['services']} WHERE id = %d",
            $id
        ));
    }
    
    public function create($data) {
        $defaults = array(
            'name' => '',
            'description' => '',
            'duration' => 30,
            'price' => 0,
            'currency' => 'IRR',
            'is_active' => 1,
            'created_at' => current_time('mysql')
        );
        
        $data = wp_parse_args($data, $defaults);
        
        $result = $this->db->insert(
            $this->tables['services'],
            $data,
            array('%s', '%s', '%d', '%f', '%s', '%d', '%s')
        );
        
        return $result ? $this->db->insert_id : false;
    }
    
    public function update($id, $data) {
        $data['updated_at'] = current_time('mysql');
        
        $result = $this->db->update(
            $this->tables['services'],
            $data,
            array('id' => $id),
            array('%s', '%s', '%d', '%f', '%s', '%d', '%s'),
            array('%d')
        );
        
        return $result !== false;
    }
    
    public function delete($id) {
        return $this->db->delete(
            $this->tables['services'],
            array('id' => $id),
            array('%d')
        );
    }
    
    public function toggle_status($id) {
        $service = $this->get_by_id($id);
        if (!$service) {
            return false;
        }
        
        $new_status = $service->is_active ? 0 : 1;
        
        return $this->update($id, array('is_active' => $new_status));
    }
}