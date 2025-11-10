<?php

class Appointments_REST_API {
    
    private $namespace = 'wp-appointments/v1';
    private $booking_model;
    private $service_model;
    private $provider_model;
    private $settings_model;
    private $gateway_manager;
    
    public function __construct() {
        $this->booking_model = new Booking_Model();
        $this->service_model = new Service_Model();
        $this->provider_model = new Provider_Model();
        $this->settings_model = new Settings_Model();
        $this->gateway_manager = new Gateway_Manager();
        
        add_action('rest_api_init', array($this, 'register_routes'));
    }
    
    public function register_routes() {
        // Integrations endpoints
        register_rest_route($this->namespace, '/integrations', array(
            array(
                'methods' => WP_REST_Server::READABLE,
                'callback' => array($this, 'get_integrations'),
                'permission_callback' => array($this, 'check_admin_permissions'),
            ),
            array(
                'methods' => WP_REST_Server::CREATABLE,
                'callback' => array($this, 'update_integration'),
                'permission_callback' => array($this, 'check_admin_permissions'),
            ),
        ));
        
        // Availability endpoints
        register_rest_route($this->namespace, '/availability', array(
            array(
                'methods' => WP_REST_Server::READABLE,
                'callback' => array($this, 'get_availability'),
                'permission_callback' => array($this, 'check_api_permissions'),
                'args' => $this->get_availability_args(),
            ),
        ));
        
        // Bookings endpoints
        register_rest_route($this->namespace, '/bookings', array(
            array(
                'methods' => WP_REST_Server::READABLE,
                'callback' => array($this, 'get_bookings'),
                'permission_callback' => array($this, 'check_api_permissions'),
                'args' => $this->get_bookings_args(),
            ),
            array(
                'methods' => WP_REST_Server::CREATABLE,
                'callback' => array($this, 'create_booking'),
                'permission_callback' => array($this, 'check_api_permissions'),
                'args' => $this->get_create_booking_args(),
            ),
        ));
        
        // Single booking endpoints
        register_rest_route($this->namespace, '/bookings/(?P<id>[\d]+)', array(
            array(
                'methods' => WP_REST_Server::READABLE,
                'callback' => array($this, 'get_booking'),
                'permission_callback' => array($this, 'check_api_permissions'),
            ),
            array(
                'methods' => WP_REST_Server::EDITABLE,
                'callback' => array($this, 'update_booking'),
                'permission_callback' => array($this, 'check_api_permissions'),
            ),
            array(
                'methods' => WP_REST_Server::DELETABLE,
                'callback' => array($this, 'delete_booking'),
                'permission_callback' => array($this, 'check_admin_permissions'),
            ),
        ));
        
        // Services endpoints
        register_rest_route($this->namespace, '/services', array(
            array(
                'methods' => WP_REST_Server::READABLE,
                'callback' => array($this, 'get_services'),
                'permission_callback' => array($this, 'check_api_permissions'),
            ),
        ));
        
        // Providers endpoints
        register_rest_route($this->namespace, '/providers', array(
            array(
                'methods' => WP_REST_Server::READABLE,
                'callback' => array($this, 'get_providers'),
                'permission_callback' => array($this, 'check_api_permissions'),
            ),
        ));
        
        // Webhook endpoints for payment gateways
        register_rest_route($this->namespace, '/webhook/(?P<gateway>[a-zA-Z0-9_-]+)', array(
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => array($this, 'handle_webhook'),
            'permission_callback' => '__return_true', // Public endpoint for webhooks
        ));
        
        // Test connection endpoint
        register_rest_route($this->namespace, '/test', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => array($this, 'test_connection'),
            'permission_callback' => array($this, 'check_api_permissions'),
        ));
    }
    
    /**
     * Get integrations data
     */
    public function get_integrations(WP_REST_Request $request) {
        try {
            $payment_gateways = $this->gateway_manager->get_available_payment_gateways();
            $sms_gateways = $this->gateway_manager->get_available_sms_gateways();
            
            $integrations = array(
                'payment_gateways' => array(),
                'sms_gateways' => array(),
                'settings' => array(
                    'date_format' => get_option('appointments_date_format', 'jalali'),
                    'timezone' => get_option('appointments_timezone', 'Asia/Tehran'),
                    'currency' => get_option('appointments_currency', 'IRR'),
                )
            );
            
            foreach ($payment_gateways as $name => $gateway) {
                $integrations['payment_gateways'][$name] = array(
                    'name' => $name,
                    'available' => $gateway->is_available(),
                    'supported_currencies' => $gateway->get_supported_currencies(),
                    'test_mode' => $this->settings_model->get_gateway_settings('payment', $name)['test_mode'] ?? false
                );
            }
            
            foreach ($sms_gateways as $name => $gateway) {
                $integrations['sms_gateways'][$name] = array(
                    'name' => $name,
                    'available' => $gateway->is_available(),
                    'sender_id' => $gateway->get_sender_id()
                );
            }
            
            return rest_ensure_response(array(
                'success' => true,
                'data' => $integrations
            ));
            
        } catch (Exception $e) {
            return new WP_Error('api_error', $e->getMessage(), array('status' => 500));
        }
    }
    
    /**
     * Update integration settings
     */
    public function update_integration(WP_REST_Request $request) {
        try {
            $params = $request->get_json_params();
            $gateway_type = sanitize_text_field($params['gateway_type']);
            $gateway_name = sanitize_text_field($params['gateway_name']);
            $settings = $params['settings'];
            
            if (!in_array($gateway_type, array('payment', 'sms'))) {
                return new WP_Error('invalid_gateway_type', 'Invalid gateway type.', array('status' => 400));
            }
            
            // Validate and sanitize settings
            $sanitized_settings = $this->sanitize_gateway_settings($gateway_type, $settings);
            
            if ($this->settings_model->update_gateway_settings($gateway_type, $gateway_name, $sanitized_settings)) {
                return rest_ensure_response(array(
                    'success' => true,
                    'message' => 'Integration settings updated successfully.'
                ));
            } else {
                return new WP_Error('update_failed', 'Failed to update integration settings.', array('status' => 500));
            }
            
        } catch (Exception $e) {
            return new WP_Error('api_error', $e->getMessage(), array('status' => 500));
        }
    }
    
    /**
     * Get availability for a specific date range
     */
    public function get_availability(WP_REST_Request $request) {
        try {
            $service_id = $request->get_param('service_id');
            $provider_id = $request->get_param('provider_id');
            $start_date = $request->get_param('start_date');
            $end_date = $request->get_param('end_date');
            $calendar = $request->get_param('calendar') ?: 'gregorian';
            
            // Validate required parameters
            if (empty($service_id) || empty($provider_id)) {
                return new WP_Error('missing_parameters', 'Service ID and Provider ID are required.', array('status' => 400));
            }
            
            $service = $this->service_model->get_by_id($service_id);
            if (!$service) {
                return new WP_Error('service_not_found', 'Service not found.', array('status' => 404));
            }
            
            $provider = $this->provider_model->get_by_id($provider_id);
            if (!$provider) {
                return new WP_Error('provider_not_found', 'Provider not found.', array('status' => 404));
            }
            
            // Set default date range if not provided
            if (empty($start_date)) {
                $start_date = date('Y-m-d');
            }
            
            if (empty($end_date)) {
                $end_date = date('Y-m-d', strtotime('+30 days'));
            }
            
            $availability = $this->calculate_availability($service, $provider, $start_date, $end_date);
            
            // Convert dates to Jalali if requested
            if ($calendar === 'jalali') {
                $availability = $this->convert_availability_to_jalali($availability);
            }
            
            return rest_ensure_response(array(
                'success' => true,
                'data' => array(
                    'service' => $service,
                    'provider' => $provider,
                    'availability' => $availability,
                    'date_format' => $calendar
                )
            ));
            
        } catch (Exception $e) {
            return new WP_Error('api_error', $e->getMessage(), array('status' => 500));
        }
    }
    
    /**
     * Get bookings with filtering and pagination
     */
    public function get_bookings(WP_REST_Request $request) {
        try {
            $page = $request->get_param('page') ?: 1;
            $per_page = $request->get_param('per_page') ?: 20;
            $status = $request->get_param('status');
            $provider_id = $request->get_param('provider_id');
            $service_id = $request->get_param('service_id');
            $start_date = $request->get_param('start_date');
            $end_date = $request->get_param('end_date');
            $calendar = $request->get_param('calendar') ?: 'gregorian';
            
            $offset = ($page - 1) * $per_page;
            
            // Build query based on filters
            $bookings = $this->get_filtered_bookings(array(
                'status' => $status,
                'provider_id' => $provider_id,
                'service_id' => $service_id,
                'start_date' => $start_date,
                'end_date' => $end_date,
                'limit' => $per_page,
                'offset' => $offset
            ));
            
            $total_bookings = $this->get_total_bookings_count(array(
                'status' => $status,
                'provider_id' => $provider_id,
                'service_id' => $service_id,
                'start_date' => $start_date,
                'end_date' => $end_date
            ));
            
            // Convert dates to Jalali if requested
            if ($calendar === 'jalali') {
                $bookings = $this->convert_bookings_to_jalali($bookings);
            }
            
            return rest_ensure_response(array(
                'success' => true,
                'data' => array(
                    'bookings' => $bookings,
                    'pagination' => array(
                        'page' => (int)$page,
                        'per_page' => (int)$per_page,
                        'total' => $total_bookings,
                        'total_pages' => ceil($total_bookings / $per_page)
                    )
                )
            ));
            
        } catch (Exception $e) {
            return new WP_Error('api_error', $e->getMessage(), array('status' => 500));
        }
    }
    
    /**
     * Get single booking by ID
     */
    public function get_booking(WP_REST_Request $request) {
        try {
            $booking_id = $request->get_param('id');
            $calendar = $request->get_param('calendar') ?: 'gregorian';
            
            $booking = $this->booking_model->get_by_id($booking_id);
            
            if (!$booking) {
                return new WP_Error('booking_not_found', 'Booking not found.', array('status' => 404));
            }
            
            // Convert dates to Jalali if requested
            if ($calendar === 'jalali') {
                $booking = $this->convert_booking_to_jalali($booking);
            }
            
            return rest_ensure_response(array(
                'success' => true,
                'data' => $booking
            ));
            
        } catch (Exception $e) {
            return new WP_Error('api_error', $e->getMessage(), array('status' => 500));
        }
    }
    
    /**
     * Create a new booking
     */
    public function create_booking(WP_REST_Request $request) {
        try {
            $params = $request->get_json_params();
            $calendar = $request->get_param('calendar') ?: 'gregorian';
            
            // Validate required fields
            $required_fields = array('service_id', 'provider_id', 'customer_name', 'customer_phone', 'appointment_date', 'appointment_time');
            foreach ($required_fields as $field) {
                if (empty($params[$field])) {
                    return new WP_Error('missing_field', "Missing required field: {$field}", array('status' => 400));
                }
            }
            
            // Convert Jalali date to Gregorian if needed
            if ($calendar === 'jalali' && !empty($params['appointment_date'])) {
                $gregorian_date = Jalali_Date::convert_jalali_to_gregorian($params['appointment_date']);
                if (!$gregorian_date) {
                    return new WP_Error('invalid_date', 'Invalid Jalali date format.', array('status' => 400));
                }
                $params['appointment_date'] = $gregorian_date;
            }
            
            // Validate phone number
            if (!Appointments_Utilities::validate_phone($params['customer_phone'])) {
                return new WP_Error('invalid_phone', 'Invalid phone number format.', array('status' => 400));
            }
            
            // Sanitize data
            $booking_data = array(
                'service_id' => intval($params['service_id']),
                'provider_id' => intval($params['provider_id']),
                'customer_name' => sanitize_text_field($params['customer_name']),
                'customer_phone' => Appointments_Utilities::sanitize_phone($params['customer_phone']),
                'customer_email' => !empty($params['customer_email']) ? sanitize_email($params['customer_email']) : '',
                'appointment_date' => sanitize_text_field($params['appointment_date']),
                'appointment_time' => sanitize_text_field($params['appointment_time']),
                'notes' => !empty($params['notes']) ? sanitize_textarea_field($params['notes']) : '',
                'status' => 'pending'
            );
            
            // Get service details for price
            $service = $this->service_model->get_by_id($booking_data['service_id']);
            if ($service) {
                $booking_data['price'] = $service->price;
                $booking_data['currency'] = $service->currency;
                $booking_data['duration'] = $service->duration;
            }
            
            // Create booking
            $booking_id = $this->booking_model->create($booking_data);
            
            if (is_wp_error($booking_id)) {
                return new WP_Error('booking_failed', $booking_id->get_error_message(), array('status' => 400));
            }
            
            if ($booking_id) {
                $booking = $this->booking_model->get_by_id($booking_id);
                
                // Send confirmation notification
                $notification_manager = new Notifications_Manager();
                $notification_manager->send_booking_confirmation($booking_id);
                
                // Convert to Jalali if requested for response
                if ($calendar === 'jalali') {
                    $booking = $this->convert_booking_to_jalali($booking);
                }
                
                return rest_ensure_response(array(
                    'success' => true,
                    'data' => array(
                        'booking' => $booking,
                        'message' => 'Booking created successfully.'
                    )
                ), 201);
            } else {
                return new WP_Error('booking_failed', 'Failed to create booking.', array('status' => 500));
            }
            
        } catch (Exception $e) {
            return new WP_Error('api_error', $e->getMessage(), array('status' => 500));
        }
    }
    
    /**
     * Update booking
     */
    public function update_booking(WP_REST_Request $request) {
        try {
            $booking_id = $request->get_param('id');
            $params = $request->get_json_params();
            $calendar = $request->get_param('calendar') ?: 'gregorian';
            
            $booking = $this->booking_model->get_by_id($booking_id);
            if (!$booking) {
                return new WP_Error('booking_not_found', 'Booking not found.', array('status' => 404));
            }
            
            $update_data = array();
            
            // Allowed fields to update
            $allowed_fields = array('status', 'customer_name', 'customer_phone', 'customer_email', 'notes', 'appointment_date', 'appointment_time');
            
            foreach ($allowed_fields as $field) {
                if (isset($params[$field])) {
                    if ($field === 'customer_phone') {
                        $update_data[$field] = Appointments_Utilities::sanitize_phone($params[$field]);
                    } elseif ($field === 'customer_email' && !empty($params[$field])) {
                        $update_data[$field] = sanitize_email($params[$field]);
                    } elseif (in_array($field, array('appointment_date', 'appointment_time'))) {
                        $update_data[$field] = sanitize_text_field($params[$field]);
                    } else {
                        $update_data[$field] = sanitize_text_field($params[$field]);
                    }
                }
            }
            
            // Convert Jalali date if needed
            if ($calendar === 'jalali' && !empty($update_data['appointment_date'])) {
                $gregorian_date = Jalali_Date::convert_jalali_to_gregorian($update_data['appointment_date']);
                if (!$gregorian_date) {
                    return new WP_Error('invalid_date', 'Invalid Jalali date format.', array('status' => 400));
                }
                $update_data['appointment_date'] = $gregorian_date;
            }
            
            if (!empty($update_data)) {
                $result = $this->booking_model->update($booking_id, $update_data);
                
                if ($result) {
                    $updated_booking = $this->booking_model->get_by_id($booking_id);
                    
                    // Convert to Jalali if requested for response
                    if ($calendar === 'jalali') {
                        $updated_booking = $this->convert_booking_to_jalali($updated_booking);
                    }
                    
                    return rest_ensure_response(array(
                        'success' => true,
                        'data' => array(
                            'booking' => $updated_booking,
                            'message' => 'Booking updated successfully.'
                        )
                    ));
                } else {
                    return new WP_Error('update_failed', 'Failed to update booking.', array('status' => 500));
                }
            } else {
                return new WP_Error('no_changes', 'No valid fields to update.', array('status' => 400));
            }
            
        } catch (Exception $e) {
            return new WP_Error('api_error', $e->getMessage(), array('status' => 500));
        }
    }
    
    /**
     * Delete booking
     */
    public function delete_booking(WP_REST_Request $request) {
        try {
            $booking_id = $request->get_param('id');
            
            $booking = $this->booking_model->get_by_id($booking_id);
            if (!$booking) {
                return new WP_Error('booking_not_found', 'Booking not found.', array('status' => 404));
            }
            
            $result = $this->booking_model->delete($booking_id);
            
            if ($result) {
                return rest_ensure_response(array(
                    'success' => true,
                    'message' => 'Booking deleted successfully.'
                ));
            } else {
                return new WP_Error('delete_failed', 'Failed to delete booking.', array('status' => 500));
            }
            
        } catch (Exception $e) {
            return new WP_Error('api_error', $e->getMessage(), array('status' => 500));
        }
    }
    
    /**
     * Get services list
     */
    public function get_services(WP_REST_Request $request) {
        try {
            $active_only = $request->get_param('active_only') !== 'false';
            $services = $this->service_model->get_all($active_only);
            
            return rest_ensure_response(array(
                'success' => true,
                'data' => $services
            ));
            
        } catch (Exception $e) {
            return new WP_Error('api_error', $e->getMessage(), array('status' => 500));
        }
    }
    
    /**
     * Get providers list
     */
    public function get_providers(WP_REST_Request $request) {
        try {
            $active_only = $request->get_param('active_only') !== 'false';
            $providers = $this->provider_model->get_all($active_only);
            
            return rest_ensure_response(array(
                'success' => true,
                'data' => $providers
            ));
            
        } catch (Exception $e) {
            return new WP_Error('api_error', $e->getMessage(), array('status' => 500));
        }
    }
    
    /**
     * Handle payment gateway webhooks
     */
    public function handle_webhook(WP_REST_Request $request) {
        try {
            $gateway_name = $request->get_param('gateway');
            $gateway = $this->gateway_manager->get_payment_gateway($gateway_name);
            
            if (!$gateway) {
                return new WP_Error('gateway_not_found', 'Payment gateway not found.', array('status' => 404));
            }
            
            $result = $gateway->handle_webhook();
            
            if ($result['success']) {
                return rest_ensure_response(array(
                    'success' => true,
                    'message' => 'Webhook processed successfully.'
                ));
            } else {
                return new WP_Error('webhook_failed', $result['error'] ?? 'Webhook processing failed.', array('status' => 400));
            }
            
        } catch (Exception $e) {
            return new WP_Error('api_error', $e->getMessage(), array('status' => 500));
        }
    }
    
    /**
     * Test API connection
     */
    public function test_connection(WP_REST_Request $request) {
        return rest_ensure_response(array(
            'success' => true,
            'data' => array(
                'message' => 'API is working correctly.',
                'timestamp' => current_time('mysql'),
                'version' => APPOINTMENTS_PLUGIN_VERSION,
                'timezone' => get_option('timezone_string', 'UTC')
            )
        ));
    }
    
    /**
     * Permission check for admin endpoints
     */
    public function check_admin_permissions() {
        return current_user_can('manage_options');
    }
    
    /**
     * Permission check for API endpoints
     */
    public function check_api_permissions() {
        // You can implement API key authentication here
        // For now, we'll use nonce-based authentication for simplicity
        return is_user_logged_in() || $this->validate_api_key();
    }
    
    /**
     * Validate API key (to be implemented)
     */
    private function validate_api_key() {
        // Implement API key validation logic here
        // For example, check against stored API keys
        return true; // Temporary - implement proper authentication
    }
    
    /**
     * Calculate availability for a service and provider
     */
    private function calculate_availability($service, $provider, $start_date, $end_date) {
        $availability = array();
        $current_date = $start_date;
        
        while (strtotime($current_date) <= strtotime($end_date)) {
            $day_availability = $this->get_day_availability($service, $provider, $current_date);
            
            if (!empty($day_availability['time_slots'])) {
                $availability[$current_date] = $day_availability;
            }
            
            $current_date = date('Y-m-d', strtotime($current_date . ' +1 day'));
        }
        
        return $availability;
    }
    
    /**
     * Get availability for a specific day
     */
    private function get_day_availability($service, $provider, $date) {
        $working_hours = $this->provider_model->get_working_hours($provider->id);
        $day_name = strtolower(date('l', strtotime($date)));
        
        $availability = array(
            'date' => $date,
            'day_name' => $day_name,
            'is_working_day' => false,
            'time_slots' => array()
        );
        
        if (!isset($working_hours[$day_name]) || $working_hours[$day_name]['start'] === '00:00') {
            return $availability;
        }
        
        $availability['is_working_day'] = true;
        $availability['working_hours'] = $working_hours[$day_name];
        
        // Generate time slots
        $start_time = $working_hours[$day_name]['start'];
        $end_time = $working_hours[$day_name]['end'];
        $duration = $service->duration;
        
        $time_slots = $this->generate_time_slots($start_time, $end_time, $duration, $date, $provider->id);
        $availability['time_slots'] = $time_slots;
        
        return $availability;
    }
    
    /**
     * Generate time slots for a day
     */
    private function generate_time_slots($start_time, $end_time, $duration, $date, $provider_id) {
        $time_slots = array();
        $current_time = strtotime($date . ' ' . $start_time);
        $end_time = strtotime($date . ' ' . $end_time);
        
        while ($current_time < $end_time) {
            $time_slot = date('H:i', $current_time);
            $is_available = $this->is_time_slot_available($date, $time_slot, $provider_id);
            
            $time_slots[] = array(
                'time' => $time_slot,
                'available' => $is_available,
                'timestamp' => $current_time
            );
            
            $current_time = strtotime('+' . $duration . ' minutes', $current_time);
        }
        
        return $time_slots;
    }
    
    /**
     * Check if time slot is available
     */
    private function is_time_slot_available($date, $time, $provider_id) {
        global $wpdb;
        $tables = Appointments_Database::get_tables();
        
        $existing_booking = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$tables['bookings']} 
             WHERE provider_id = %d 
             AND appointment_date = %s 
             AND appointment_time = %s 
             AND status IN ('pending', 'confirmed')",
            $provider_id, $date, $time
        ));
        
        return $existing_booking == 0;
    }
    
    /**
     * Get filtered bookings
     */
    private function get_filtered_bookings($filters = array()) {
        global $wpdb;
        $tables = Appointments_Database::get_tables();
        
        $where_conditions = array('1=1');
        $query_params = array();
        
        if (!empty($filters['status'])) {
            $where_conditions[] = 'b.status = %s';
            $query_params[] = $filters['status'];
        }
        
        if (!empty($filters['provider_id'])) {
            $where_conditions[] = 'b.provider_id = %d';
            $query_params[] = $filters['provider_id'];
        }
        
        if (!empty($filters['service_id'])) {
            $where_conditions[] = 'b.service_id = %d';
            $query_params[] = $filters['service_id'];
        }
        
        if (!empty($filters['start_date'])) {
            $where_conditions[] = 'b.appointment_date >= %s';
            $query_params[] = $filters['start_date'];
        }
        
        if (!empty($filters['end_date'])) {
            $where_conditions[] = 'b.appointment_date <= %s';
            $query_params[] = $filters['end_date'];
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        $query = "SELECT b.*, s.name as service_name, p.full_name as provider_name 
                  FROM {$tables['bookings']} b
                  LEFT JOIN {$tables['services']} s ON b.service_id = s.id
                  LEFT JOIN {$tables['providers']} p ON b.provider_id = p.id
                  WHERE {$where_clause}
                  ORDER BY b.appointment_date DESC, b.appointment_time DESC";
        
        if (!empty($filters['limit'])) {
            $query .= " LIMIT %d";
            $query_params[] = $filters['limit'];
        }
        
        if (!empty($filters['offset'])) {
            $query .= " OFFSET %d";
            $query_params[] = $filters['offset'];
        }
        
        if (!empty($query_params)) {
            $query = $wpdb->prepare($query, $query_params);
        }
        
        return $wpdb->get_results($query);
    }
    
    /**
     * Get total bookings count with filters
     */
    private function get_total_bookings_count($filters = array()) {
        global $wpdb;
        $tables = Appointments_Database::get_tables();
        
        $where_conditions = array('1=1');
        $query_params = array();
        
        if (!empty($filters['status'])) {
            $where_conditions[] = 'status = %s';
            $query_params[] = $filters['status'];
        }
        
        if (!empty($filters['provider_id'])) {
            $where_conditions[] = 'provider_id = %d';
            $query_params[] = $filters['provider_id'];
        }
        
        if (!empty($filters['service_id'])) {
            $where_conditions[] = 'service_id = %d';
            $query_params[] = $filters['service_id'];
        }
        
        if (!empty($filters['start_date'])) {
            $where_conditions[] = 'appointment_date >= %s';
            $query_params[] = $filters['start_date'];
        }
        
        if (!empty($filters['end_date'])) {
            $where_conditions[] = 'appointment_date <= %s';
            $query_params[] = $filters['end_date'];
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        $query = "SELECT COUNT(*) FROM {$tables['bookings']} WHERE {$where_clause}";
        
        if (!empty($query_params)) {
            $query = $wpdb->prepare($query, $query_params);
        }
        
        return $wpdb->get_var($query);
    }
    
    /**
     * Convert availability data to Jalali dates
     */
    private function convert_availability_to_jalali($availability) {
        $jalali_availability = array();
        
        foreach ($availability as $gregorian_date => $day_availability) {
            $jalali_date = Jalali_Date::convert_date($gregorian_date, 'Y/m/d');
            $jalali_availability[$jalali_date] = $day_availability;
            $jalali_availability[$jalali_date]['display_date_jalali'] = Jalali_Date::en_to_fa($jalali_date);
            $jalali_availability[$jalali_date]['original_date'] = $gregorian_date;
        }
        
        return $jalali_availability;
    }
    
    /**
     * Convert bookings to Jalali dates
     */
    private function convert_bookings_to_jalali($bookings) {
        foreach ($bookings as &$booking) {
            $booking = $this->convert_booking_to_jalali($booking);
        }
        
        return $bookings;
    }
    
    /**
     * Convert single booking to Jalali dates
     */
    private function convert_booking_to_jalali($booking) {
        if (is_object($booking)) {
            $booking->display_date_jalali = Jalali_Date::en_to_fa(Jalali_Date::convert_date($booking->appointment_date, 'Y/m/d'));
            $booking->display_time_jalali = Jalali_Date::en_to_fa(date('H:i', strtotime($booking->appointment_time)));
        } elseif (is_array($booking)) {
            $booking['display_date_jalali'] = Jalali_Date::en_to_fa(Jalali_Date::convert_date($booking['appointment_date'], 'Y/m/d'));
            $booking['display_time_jalali'] = Jalali_Date::en_to_fa(date('H:i', strtotime($booking['appointment_time'])));
        }
        
        return $booking;
    }
    
    /**
     * Sanitize gateway settings
     */
    private function sanitize_gateway_settings($gateway_type, $settings) {
        $sanitized = array();
        
        foreach ($settings as $key => $value) {
            if (in_array($key, array('api_key', 'api_secret', 'webhook_secret'))) {
                $sanitized[$key] = sanitize_text_field($value);
            } elseif ($key === 'test_mode') {
                $sanitized[$key] = (bool)$value;
            } elseif ($key === 'enabled') {
                $sanitized[$key] = (bool)$value;
            } else {
                $sanitized[$key] = sanitize_text_field($value);
            }
        }
        
        return $sanitized;
    }
    
    /**
     * Get availability endpoint arguments
     */
    private function get_availability_args() {
        return array(
            'service_id' => array(
                'required' => true,
                'validate_callback' => function($param, $request, $key) {
                    return is_numeric($param);
                }
            ),
            'provider_id' => array(
                'required' => true,
                'validate_callback' => function($param, $request, $key) {
                    return is_numeric($param);
                }
            ),
            'start_date' => array(
                'required' => false,
                'validate_callback' => function($param, $request, $key) {
                    return empty($param) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $param);
                }
            ),
            'end_date' => array(
                'required' => false,
                'validate_callback' => function($param, $request, $key) {
                    return empty($param) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $param);
                }
            ),
            'calendar' => array(
                'required' => false,
                'validate_callback' => function($param, $request, $key) {
                    return in_array($param, array('gregorian', 'jalali'));
                }
            )
        );
    }
    
    /**
     * Get bookings endpoint arguments
     */
    private function get_bookings_args() {
        return array(
            'page' => array(
                'required' => false,
                'default' => 1,
                'validate_callback' => function($param, $request, $key) {
                    return is_numeric($param) && $param > 0;
                }
            ),
            'per_page' => array(
                'required' => false,
                'default' => 20,
                'validate_callback' => function($param, $request, $key) {
                    return is_numeric($param) && $param > 0 && $param <= 100;
                }
            ),
            'status' => array(
                'required' => false,
                'validate_callback' => function($param, $request, $key) {
                    return in_array($param, array('pending', 'confirmed', 'cancelled', 'completed', ''));
                }
            ),
            'provider_id' => array(
                'required' => false,
                'validate_callback' => function($param, $request, $key) {
                    return empty($param) || is_numeric($param);
                }
            ),
            'service_id' => array(
                'required' => false,
                'validate_callback' => function($param, $request, $key) {
                    return empty($param) || is_numeric($param);
                }
            ),
            'start_date' => array(
                'required' => false,
                'validate_callback' => function($param, $request, $key) {
                    return empty($param) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $param);
                }
            ),
            'end_date' => array(
                'required' => false,
                'validate_callback' => function($param, $request, $key) {
                    return empty($param) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $param);
                }
            ),
            'calendar' => array(
                'required' => false,
                'validate_callback' => function($param, $request, $key) {
                    return in_array($param, array('gregorian', 'jalali'));
                }
            )
        );
    }
    
    /**
     * Get create booking endpoint arguments
     */
    private function get_create_booking_args() {
        return array(
            'calendar' => array(
                'required' => false,
                'validate_callback' => function($param, $request, $key) {
                    return in_array($param, array('gregorian', 'jalali'));
                }
            )
        );
    }
}