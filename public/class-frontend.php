<?php

class Appointments_Frontend {
    
    private $booking_model;
    private $service_model;
    private $provider_model;
    private $gateway_manager;
    private $payment_manager;
    
    public function __construct() {
        $this->booking_model = new Booking_Model();
        $this->service_model = new Service_Model();
        $this->provider_model = new Provider_Model();
        $this->gateway_manager = new Gateway_Manager();
        $this->payment_manager = new Payment_Manager();
        
        add_shortcode('appointments_booking_form', array($this, 'booking_form_shortcode'));
        add_shortcode('appointments_services', array($this, 'services_shortcode'));
        add_shortcode('appointments_providers', array($this, 'providers_shortcode'));
        
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_scripts'));
        add_action('wp_ajax_get_available_times', array($this, 'get_available_times'));
        add_action('wp_ajax_nopriv_get_available_times', array($this, 'get_available_times'));
        add_action('wp_ajax_get_service_providers', array($this, 'get_service_providers'));
        add_action('wp_ajax_nopriv_get_service_providers', array($this, 'get_service_providers'));
        add_action('wp_ajax_submit_booking', array($this, 'submit_booking'));
        add_action('wp_ajax_nopriv_submit_booking', array($this, 'submit_booking'));
    }
    
    public function enqueue_frontend_scripts() {
        wp_enqueue_style(
            'appointments-frontend',
            APPOINTMENTS_PLUGIN_URL . 'public/assets/css/frontend.css',
            array(),
            APPOINTMENTS_PLUGIN_VERSION
        );
        
        wp_enqueue_style(
            'jalali-calendar',
            APPOINTMENTS_PLUGIN_URL . 'public/assets/css/jalali-calendar.css',
            array(),
            APPOINTMENTS_PLUGIN_VERSION
        );
        
        wp_enqueue_script(
            'appointments-frontend',
            APPOINTMENTS_PLUGIN_URL . 'public/assets/js/frontend.js',
            array('jquery'),
            APPOINTMENTS_PLUGIN_VERSION,
            true
        );
        
        wp_enqueue_script(
            'jalali-calendar',
            APPOINTMENTS_PLUGIN_URL . 'public/assets/js/jalali-calendar.js',
            array('jquery'),
            APPOINTMENTS_PLUGIN_VERSION,
            true
        );
        
        // Localize script
        wp_localize_script('appointments-frontend', 'appointments_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('appointments_frontend_nonce'),
            'date_format' => get_option('appointments_date_format', 'jalali'),
            'timezone' => get_option('appointments_timezone', 'Asia/Tehran'),
            'currency' => get_option('appointments_currency', 'IRR'),
            'payment_gateways' => $this->get_available_payment_gateways(),
            'labels' => array(
                'select_service' => __('Please select a service', 'appointments-booking'),
                'select_provider' => __('Please select a provider', 'appointments-booking'),
                'select_date' => __('Please select a date', 'appointments-booking'),
                'select_time' => __('Please select a time', 'appointments-booking'),
                'loading' => __('Loading...', 'appointments-booking'),
                'available' => __('Available', 'appointments-booking'),
                'unavailable' => __('Unavailable', 'appointments-booking'),
                'confirm_booking' => __('Confirm Booking', 'appointments-booking'),
                'processing_payment' => __('Processing Payment...', 'appointments-booking'),
                'booking_success' => __('Booking Successful!', 'appointments-booking'),
                'booking_error' => __('Booking Failed', 'appointments-booking')
            )
        ));
    }
    
    public function booking_form_shortcode($atts) {
        $atts = shortcode_atts(array(
            'service_id' => 0,
            'provider_id' => 0,
            'layout' => 'multi-step', // multi-step, single-page
            'show_prices' => 'yes',
            'redirect_url' => ''
        ), $atts);
        
        $services = $this->service_model->get_all();
        $providers = $this->provider_model->get_all();
        $payment_gateways = $this->gateway_manager->get_available_payment_gateways();
        
        ob_start();
        
        if ($atts['layout'] === 'single-page') {
            $this->render_single_page_form($services, $providers, $payment_gateways, $atts);
        } else {
            $this->render_multi_step_form($services, $providers, $payment_gateways, $atts);
        }
        
        return ob_get_clean();
    }
    
    private function render_multi_step_form($services, $providers, $payment_gateways, $atts) {
        ?>
        <div class="appointments-booking-form multi-step-form">
            <div class="booking-header">
                <h2><?php _e('Book an Appointment', 'appointments-booking'); ?></h2>
                <p><?php _e('Select your service, provider, and preferred time', 'appointments-booking'); ?></p>
            </div>
            
            <div class="booking-steps">
                <div class="step-indicator">
                    <div class="step active" data-step="1">
                        <span class="step-number">1</span>
                        <span class="step-label"><?php _e('Service', 'appointments-booking'); ?></span>
                    </div>
                    <div class="step" data-step="2">
                        <span class="step-number">2</span>
                        <span class="step-label"><?php _e('Provider', 'appointments-booking'); ?></span>
                    </div>
                    <div class="step" data-step="3">
                        <span class="step-number">3</span>
                        <span class="step-label"><?php _e('Date & Time', 'appointments-booking'); ?></span>
                    </div>
                    <div class="step" data-step="4">
                        <span class="step-number">4</span>
                        <span class="step-label"><?php _e('Information', 'appointments-booking'); ?></span>
                    </div>
                    <div class="step" data-step="5">
                        <span class="step-number">5</span>
                        <span class="step-label"><?php _e('Confirmation', 'appointments-booking'); ?></span>
                    </div>
                </div>
                
                <form id="appointments-booking-form" method="post" class="booking-form">
                    <?php wp_nonce_field('appointments_booking', 'booking_nonce'); ?>
                    <input type="hidden" name="redirect_url" value="<?php echo esc_url($atts['redirect_url']); ?>">
                    
                    <!-- Step 1: Service Selection -->
                    <div class="booking-step active" data-step="1">
                        <div class="step-header">
                            <h3><?php _e('Select Service', 'appointments-booking'); ?></h3>
                            <p><?php _e('Choose the service you need', 'appointments-booking'); ?></p>
                        </div>
                        
                        <div class="services-grid">
                            <?php foreach ($services as $service): ?>
                                <div class="service-card" data-service-id="<?php echo $service->id; ?>">
                                    <div class="service-icon">
                                        <span class="dashicons dashicons-calendar-alt"></span>
                                    </div>
                                    <div class="service-content">
                                        <h4><?php echo esc_html($service->name); ?></h4>
                                        <?php if ($service->description): ?>
                                            <p class="service-description"><?php echo esc_html($service->description); ?></p>
                                        <?php endif; ?>
                                        <div class="service-details">
                                            <span class="duration">
                                                <span class="dashicons dashicons-clock"></span>
                                                <?php echo $service->duration; ?> <?php _e('min', 'appointments-booking'); ?>
                                            </span>
                                            <?php if ($service->price > 0 && $atts['show_prices'] === 'yes'): ?>
                                                <span class="price">
                                                    <?php echo Appointments_Utilities::format_price($service->price, $service->currency); ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="service-check">
                                        <span class="dashicons dashicons-yes"></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <input type="hidden" name="service_id" id="service_id" value="">
                    </div>
                    
                    <!-- Step 2: Provider Selection -->
                    <div class="booking-step" data-step="2">
                        <div class="step-header">
                            <h3><?php _e('Select Provider', 'appointments-booking'); ?></h3>
                            <p><?php _e('Choose your preferred service provider', 'appointments-booking'); ?></p>
                        </div>
                        
                        <div class="providers-list" id="providers-list">
                            <div class="loading-providers">
                                <div class="loading-spinner"></div>
                                <p><?php _e('Loading providers...', 'appointments-booking'); ?></p>
                            </div>
                        </div>
                        <input type="hidden" name="provider_id" id="provider_id" value="">
                    </div>
                    
                    <!-- Step 3: Date & Time Selection -->
                    <div class="booking-step" data-step="3">
                        <div class="step-header">
                            <h3><?php _e('Select Date & Time', 'appointments-booking'); ?></h3>
                            <p><?php _e('Choose your preferred date and time slot', 'appointments-booking'); ?></p>
                        </div>
                        
                        <div class="date-time-selection">
                            <div class="calendar-section">
                                <h4><?php _e('Select Date', 'appointments-booking'); ?></h4>
                                <div class="calendar-container">
                                    <div id="jalali-calendar"></div>
                                </div>
                                <div class="selected-date-info" id="selected-date-info" style="display: none;">
                                    <strong><?php _e('Selected Date:', 'appointments-booking'); ?></strong>
                                    <span id="selected-date-display"></span>
                                </div>
                            </div>
                            
                            <div class="time-section">
                                <h4><?php _e('Available Times', 'appointments-booking'); ?></h4>
                                <div class="time-slots-container">
                                    <div class="time-slots" id="time-slots">
                                        <div class="no-date-selected">
                                            <p><?php _e('Please select a date first', 'appointments-booking'); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="selected-time-info" id="selected-time-info" style="display: none;">
                                    <strong><?php _e('Selected Time:', 'appointments-booking'); ?></strong>
                                    <span id="selected-time-display"></span>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" name="appointment_date" id="appointment_date" value="">
                        <input type="hidden" name="appointment_time" id="appointment_time" value="">
                    </div>
                    
                    <!-- Step 4: Customer Information -->
                    <div class="booking-step" data-step="4">
                        <div class="step-header">
                            <h3><?php _e('Your Information', 'appointments-booking'); ?></h3>
                            <p><?php _e('Please provide your contact details', 'appointments-booking'); ?></p>
                        </div>
                        
                        <div class="customer-info-form">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="customer_name"><?php _e('Full Name', 'appointments-booking'); ?> *</label>
                                    <input type="text" name="customer_name" id="customer_name" required 
                                           placeholder="<?php _e('Enter your full name', 'appointments-booking'); ?>">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="customer_phone"><?php _e('Phone Number', 'appointments-booking'); ?> *</label>
                                    <input type="tel" name="customer_phone" id="customer_phone" required 
                                           placeholder="<?php _e('+98 912 345 6789', 'appointments-booking'); ?>">
                                    <small class="field-hint"><?php _e('We will send SMS confirmation to this number', 'appointments-booking'); ?></small>
                                </div>
                                
                                <div class="form-group">
                                    <label for="customer_email"><?php _e('Email Address', 'appointments-booking'); ?></label>
                                    <input type="email" name="customer_email" id="customer_email" 
                                           placeholder="<?php _e('your@email.com', 'appointments-booking'); ?>">
                                    <small class="field-hint"><?php _e('Optional - for email confirmation', 'appointments-booking'); ?></small>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group full-width">
                                    <label for="notes"><?php _e('Additional Notes', 'appointments-booking'); ?></label>
                                    <textarea name="notes" id="notes" rows="4" 
                                              placeholder="<?php _e('Any special requirements or notes...', 'appointments-booking'); ?>"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Step 5: Confirmation & Payment -->
                    <div class="booking-step" data-step="5">
                        <div class="step-header">
                            <h3><?php _e('Confirm Booking', 'appointments-booking'); ?></h3>
                            <p><?php _e('Review your booking details and proceed to payment', 'appointments-booking'); ?></p>
                        </div>
                        
                        <div class="confirmation-section">
                            <div class="booking-summary" id="booking-summary">
                                <!-- Summary will be filled via JavaScript -->
                            </div>
                            
                            <?php if (!empty($payment_gateways)): ?>
                                <div class="payment-section">
                                    <h4><?php _e('Payment Method', 'appointments-booking'); ?></h4>
                                    <div class="payment-gateways">
                                        <?php foreach ($payment_gateways as $name => $gateway): ?>
                                            <div class="payment-gateway">
                                                <input type="radio" name="payment_gateway" id="gateway_<?php echo $name; ?>" 
                                                       value="<?php echo $name; ?>" <?php echo $name === 'zarinpal' ? 'checked' : ''; ?>>
                                                <label for="gateway_<?php echo $name; ?>">
                                                    <span class="gateway-name"><?php echo ucfirst($name); ?></span>
                                                    <span class="gateway-description"><?php echo $this->get_gateway_description($name); ?></span>
                                                </label>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <div class="terms-section">
                                <label class="terms-agreement">
                                    <input type="checkbox" name="terms_agreed" id="terms_agreed" required>
                                    <span>
                                        <?php 
                                        printf(
                                            __('I agree to the %sTerms and Conditions%s and %sPrivacy Policy%s', 'appointments-booking'),
                                            '<a href="' . home_url('/terms') . '" target="_blank">', '</a>',
                                            '<a href="' . home_url('/privacy') . '" target="_blank">', '</a>'
                                        ); 
                                        ?>
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Navigation Buttons -->
                    <div class="booking-navigation">
                        <button type="button" class="button button-secondary prev-step" style="display: none;">
                            <span class="dashicons dashicons-arrow-right-alt2"></span>
                            <?php _e('Previous', 'appointments-booking'); ?>
                        </button>
                        
                        <button type="button" class="button button-primary next-step">
                            <?php _e('Next', 'appointments-booking'); ?>
                            <span class="dashicons dashicons-arrow-left-alt2"></span>
                        </button>
                        
                        <button type="submit" class="button button-success confirm-booking" style="display: none;">
                            <span class="dashicons dashicons-yes"></span>
                            <?php _e('Confirm Booking', 'appointments-booking'); ?>
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Loading Overlay -->
            <div class="booking-loading" style="display: none;">
                <div class="loading-content">
                    <div class="loading-spinner large"></div>
                    <h3><?php _e('Processing Your Booking', 'appointments-booking'); ?></h3>
                    <p><?php _e('Please wait while we confirm your appointment...', 'appointments-booking'); ?></p>
                </div>
            </div>
            
            <!-- Success Modal -->
            <div id="booking-success-modal" class="booking-modal" style="display: none;">
                <div class="modal-content">
                    <div class="modal-header">
                        <div class="success-icon">✅</div>
                        <h3><?php _e('Booking Successful!', 'appointments-booking'); ?></h3>
                    </div>
                    <div class="modal-body">
                        <div id="success-booking-details">
                            <!-- Success details will be filled via JavaScript -->
                        </div>
                        <div class="success-actions">
                            <button type="button" class="button button-primary close-success-modal">
                                <?php _e('Close', 'appointments-booking'); ?>
                            </button>
                            <a href="#" class="button button-secondary" id="print-booking">
                                <?php _e('Print Details', 'appointments-booking'); ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
    
    private function render_single_page_form($services, $providers, $payment_gateways, $atts) {
        // Single page form implementation
        // Similar structure but all steps in one page
        ?>
        <div class="appointments-booking-form single-page-form">
            <!-- Single page form layout -->
            <p>Single page form implementation would go here...</p>
        </div>
        <?php
    }
    
    public function services_shortcode($atts) {
        $atts = shortcode_atts(array(
            'columns' => 3,
            'show_prices' => 'yes',
            'show_duration' => 'yes'
        ), $atts);
        
        $services = $this->service_model->get_all();
        
        ob_start();
        ?>
        <div class="appointments-services-grid columns-<?php echo $atts['columns']; ?>">
            <?php foreach ($services as $service): ?>
                <div class="service-card">
                    <div class="service-header">
                        <h3><?php echo esc_html($service->name); ?></h3>
                        <?php if ($service->price > 0 && $atts['show_prices'] === 'yes'): ?>
                            <span class="service-price">
                                <?php echo Appointments_Utilities::format_price($service->price, $service->currency); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($service->description): ?>
                        <div class="service-description">
                            <?php echo esc_html($service->description); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($atts['show_duration'] === 'yes'): ?>
                        <div class="service-meta">
                            <span class="service-duration">
                                <span class="dashicons dashicons-clock"></span>
                                <?php echo $service->duration; ?> <?php _e('minutes', 'appointments-booking'); ?>
                            </span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="service-actions">
                        <a href="<?php echo $this->get_booking_url($service->id); ?>" class="button button-primary">
                            <?php _e('Book Now', 'appointments-booking'); ?>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    public function providers_shortcode($atts) {
        $atts = shortcode_atts(array(
            'columns' => 2,
            'show_contact' => 'yes'
        ), $atts);
        
        $providers = $this->provider_model->get_all();
        
        ob_start();
        ?>
        <div class="appointments-providers-grid columns-<?php echo $atts['columns']; ?>">
            <?php foreach ($providers as $provider): ?>
                <div class="provider-card">
                    <div class="provider-avatar">
                        <span class="dashicons dashicons-businessperson"></span>
                    </div>
                    
                    <div class="provider-info">
                        <h3><?php echo esc_html($provider->full_name); ?></h3>
                        
                        <?php if ($provider->specialization): ?>
                            <p class="provider-specialization"><?php echo esc_html($provider->specialization); ?></p>
                        <?php endif; ?>
                        
                        <?php if ($atts['show_contact'] === 'yes'): ?>
                            <div class="provider-contact">
                                <?php if ($provider->email): ?>
                                    <div class="contact-item">
                                        <span class="dashicons dashicons-email"></span>
                                        <?php echo esc_html($provider->email); ?>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($provider->phone): ?>
                                    <div class="contact-item">
                                        <span class="dashicons dashicons-phone"></span>
                                        <?php echo esc_html($provider->phone); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="provider-actions">
                        <a href="<?php echo $this->get_booking_url(0, $provider->id); ?>" class="button button-primary">
                            <?php _e('Book Appointment', 'appointments-booking'); ?>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    public function get_available_times() {
        check_ajax_referer('appointments_frontend_nonce', 'nonce');
        
        $service_id = intval($_POST['service_id']);
        $provider_id = intval($_POST['provider_id']);
        $date = sanitize_text_field($_POST['date']);
        
        if (empty($service_id) || empty($provider_id) || empty($date)) {
            wp_send_json_error(array('message' => 'Missing required parameters.'));
        }
        
        $service = $this->service_model->get_by_id($service_id);
        if (!$service) {
            wp_send_json_error(array('message' => 'Service not found.'));
        }
        
        $provider = $this->provider_model->get_by_id($provider_id);
        if (!$provider) {
            wp_send_json_error(array('message' => 'Provider not found.'));
        }
        
        $working_hours = $this->provider_model->get_working_hours($provider_id);
        $day_name = strtolower(date('l', strtotime($date)));
        
        if (!isset($working_hours[$day_name]) || $working_hours[$day_name]['start'] === '00:00') {
            wp_send_json_success(array('times' => array(), 'message' => 'No working hours for this day.'));
        }
        
        $start_time = $working_hours[$day_name]['start'];
        $end_time = $working_hours[$day_name]['end'];
        $duration = $service->duration;
        
        $time_slots = $this->generate_time_slots($start_time, $end_time, $duration, $date, $provider_id);
        
        wp_send_json_success(array(
            'times' => $time_slots,
            'working_hours' => $working_hours[$day_name],
            'day_name' => $day_name
        ));
    }
    
    public function get_service_providers() {
        check_ajax_referer('appointments_frontend_nonce', 'nonce');
        
        $service_id = intval($_POST['service_id']);
        
        if (empty($service_id)) {
            wp_send_json_error(array('message' => 'Service ID is required.'));
        }
        
        $providers = $this->provider_model->get_all();
        
        ob_start();
        ?>
        <div class="providers-grid">
            <?php foreach ($providers as $provider): ?>
                <div class="provider-card" data-provider-id="<?php echo $provider->id; ?>">
                    <div class="provider-avatar">
                        <span class="dashicons dashicons-businessperson"></span>
                    </div>
                    <div class="provider-info">
                        <h4 class="provider-name"><?php echo esc_html($provider->full_name); ?></h4>
                        <?php if ($provider->specialization): ?>
                            <p class="provider-specialization"><?php echo esc_html($provider->specialization); ?></p>
                        <?php endif; ?>
                        <div class="provider-meta">
                            <?php if ($provider->email): ?>
                                <span class="provider-email">
                                    <span class="dashicons dashicons-email"></span>
                                    <?php echo esc_html($provider->email); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="provider-select">
                        <span class="dashicons dashicons-yes"></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
        $html = ob_get_clean();
        
        wp_send_json_success(array('html' => $html));
    }
    
    public function submit_booking() {
        check_ajax_referer('appointments_frontend_nonce', 'nonce');
        
        $booking_data = array(
            'service_id' => intval($_POST['service_id']),
            'provider_id' => intval($_POST['provider_id']),
            'customer_name' => sanitize_text_field($_POST['customer_name']),
            'customer_phone' => Appointments_Utilities::sanitize_phone($_POST['customer_phone']),
            'customer_email' => sanitize_email($_POST['customer_email']),
            'appointment_date' => sanitize_text_field($_POST['appointment_date']),
            'appointment_time' => sanitize_text_field($_POST['appointment_time']),
            'notes' => sanitize_textarea_field($_POST['notes']),
            'status' => 'pending'
        );
        
        $payment_gateway = sanitize_text_field($_POST['payment_gateway'] ?? '');
        $redirect_url = esc_url_raw($_POST['redirect_url'] ?? '');
        
        // Validate required fields
        if (empty($booking_data['customer_name']) || empty($booking_data['customer_phone'])) {
            wp_send_json_error(array('message' => 'Please fill in all required fields.'));
        }
        
        // Validate phone number
        if (!Appointments_Utilities::validate_phone($booking_data['customer_phone'])) {
            wp_send_json_error(array('message' => 'Please enter a valid phone number.'));
        }
        
        // Get service details for price
        $service = $this->service_model->get_by_id($booking_data['service_id']);
        if ($service) {
            $booking_data['price'] = $service->price;
            $booking_data['currency'] = $service->currency;
            $booking_data['duration'] = $service->duration;
        }
        
        // Process booking with payment
        $result = $this->payment_manager->process_booking_with_payment($booking_data, $payment_gateway);
        
        if ($result['success']) {
            $response = array(
                'success' => true,
                'booking_id' => $result['booking_id'],
                'message' => $result['message'],
                'booking_details' => $this->get_booking_details($result['booking_id'])
            );
            
            // Add payment info if applicable
            if (isset($result['payment']) && $result['payment']['redirect_required']) {
                $response['payment_redirect'] = $result['payment']['payment_url'];
                $response['redirect_message'] = __('Redirecting to payment gateway...', 'appointments-booking');
            }
            
            // Add redirect URL if provided
            if (!empty($redirect_url)) {
                $response['redirect_url'] = add_query_arg('booking_id', $result['booking_id'], $redirect_url);
            }
            
            wp_send_json_success($response);
        } else {
            wp_send_json_error(array(
                'message' => $result['error'],
                'booking_id' => $result['booking_id'] ?? null
            ));
        }
    }
    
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
                'display' => date('H:i', $current_time),
                'timestamp' => $current_time
            );
            
            $current_time = strtotime('+' . $duration . ' minutes', $current_time);
        }
        
        return $time_slots;
    }
    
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
    
    private function get_available_payment_gateways() {
        $gateways = $this->gateway_manager->get_available_payment_gateways();
        $gateway_list = array();
        
        foreach ($gateways as $name => $gateway) {
            $gateway_list[$name] = array(
                'name' => $name,
                'title' => ucfirst($name),
                'description' => $this->get_gateway_description($name),
                'supported_currencies' => $gateway->get_supported_currencies()
            );
        }
        
        return $gateway_list;
    }
    
    private function get_gateway_description($gateway_name) {
        $descriptions = array(
            'stripe' => __('Secure online payments with credit card', 'appointments-booking'),
            'zarinpal' => __('Pay with ZarinPal gateway', 'appointments-booking'),
            'paypal' => __('Pay with PayPal account', 'appointments-booking')
        );
        
        return $descriptions[$gateway_name] ?? __('Online payment', 'appointments-booking');
    }
    
    private function get_booking_url($service_id = 0, $provider_id = 0) {
        $url = home_url('/book-appointment');
        
        if ($service_id) {
            $url = add_query_arg('service_id', $service_id, $url);
        }
        
        if ($provider_id) {
            $url = add_query_arg('provider_id', $provider_id, $url);
        }
        
        return $url;
    }
    
    private function get_booking_details($booking_id) {
        $booking = $this->booking_model->get_by_id($booking_id);
        
        if (!$booking) {
            return null;
        }
        
        return array(
            'id' => $booking->id,
            'service_name' => $booking->service_name,
            'provider_name' => $booking->provider_name,
            'customer_name' => $booking->customer_name,
            'appointment_date' => $booking->appointment_date,
            'appointment_time' => $booking->appointment_time,
            'price' => Appointments_Utilities::format_price($booking->price, $booking->currency),
            'status' => $booking->status,
            'payment_status' => $booking->payment_status
        );
    }
}