jQuery(document).ready(function($) {
    'use strict';
    
    class APITester {
        constructor() {
            this.apiBase = '/wp-json/wp-appointments/v1';
            this.init();
        }
        
        init() {
            this.bindEvents();
        }
        
        bindEvents() {
            const self = this;
            
            // Test connection
            $('#test-api-connection').on('click', function() {
                self.testConnection();
            });
            
            // Get services
            $('#get-services').on('click', function() {
                self.getServices();
            });
            
            // Get availability
            $('#get-availability').on('click', function() {
                self.getAvailability();
            });
            
            // Create booking
            $('#create-booking').on('click', function() {
                self.createBooking();
            });
        }
        
        testConnection() {
            this.makeRequest('GET', '/test')
                .then(data => this.displayResult('Connection Test', data))
                .catch(error => this.displayError('Connection Test', error));
        }
        
        getServices() {
            this.makeRequest('GET', '/services')
                .then(data => this.displayResult('Get Services', data))
                .catch(error => this.displayError('Get Services', error));
        }
        
        getAvailability() {
            const serviceId = $('#availability-service').val();
            const providerId = $('#availability-provider').val();
            const startDate = $('#availability-start-date').val();
            const endDate = $('#availability-end-date').val();
            const calendar = $('#availability-calendar').val();
            
            if (!serviceId || !providerId) {
                alert('Please select both service and provider.');
                return;
            }
            
            const params = new URLSearchParams({
                service_id: serviceId,
                provider_id: providerId,
                calendar: calendar
            });
            
            if (startDate) params.append('start_date', startDate);
            if (endDate) params.append('end_date', endDate);
            
            this.makeRequest('GET', `/availability?${params}`)
                .then(data => this.displayResult('Get Availability', data))
                .catch(error => this.displayError('Get Availability', error));
        }
        
        createBooking() {
            const bookingData = {
                service_id: $('#booking-service').val(),
                provider_id: $('#booking-provider').val(),
                customer_name: $('#booking-customer-name').val(),
                customer_phone: $('#booking-customer-phone').val(),
                customer_email: $('#booking-customer-email').val(),
                appointment_date: $('#booking-date').val(),
                appointment_time: $('#booking-time').val(),
                notes: $('#booking-notes').val(),
                calendar: $('#booking-calendar').val()
            };
            
            // Validate required fields
            const required = ['service_id', 'provider_id', 'customer_name', 'customer_phone', 'appointment_date', 'appointment_time'];
            for (let field of required) {
                if (!bookingData[field]) {
                    alert(`Please fill in ${field.replace('_', ' ')}`);
                    return;
                }
            }
            
            this.makeRequest('POST', '/bookings', bookingData)
                .then(data => this.displayResult('Create Booking', data))
                .catch(error => this.displayError('Create Booking', error));
        }
        
        makeRequest(method, endpoint, data = null) {
            return new Promise((resolve, reject) => {
                const url = this.apiBase + endpoint;
                
                $.ajax({
                    url: url,
                    method: method,
                    data: method === 'GET' ? data : JSON.stringify(data),
                    contentType: 'application/json',
                    dataType: 'json',
                    beforeSend: function(xhr) {
                        // Add nonce for authentication
                        xhr.setRequestHeader('X-WP-Nonce', appointments_ajax.nonce);
                    },
                    success: function(response) {
                        if (response.success) {
                            resolve(response.data);
                        } else {
                            reject(response.message || 'Request failed');
                        }
                    },
                    error: function(xhr, status, error) {
                        let errorMessage = error;
                        
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        } else if (xhr.status === 0) {
                            errorMessage = 'Network error - check console for CORS issues';
                        }
                        
                        reject(errorMessage);
                    }
                });
            });
        }
        
        displayResult(title, data) {
            const resultDiv = $('#api-test-results');
            const resultHTML = `
                <div class="api-test-result success">
                    <h4>✅ ${title}</h4>
                    <pre><code>${JSON.stringify(data, null, 2)}</code></pre>
                    <small>Timestamp: ${new Date().toLocaleString()}</small>
                </div>
            `;
            
            resultDiv.prepend(resultHTML);
        }
        
        displayError(title, error) {
            const resultDiv = $('#api-test-results');
            const resultHTML = `
                <div class="api-test-result error">
                    <h4>❌ ${title}</h4>
                    <p class="error-message">${error}</p>
                    <small>Timestamp: ${new Date().toLocaleString()}</small>
                </div>
            `;
            
            resultDiv.prepend(resultHTML);
        }
    }
    
    // Initialize API tester
    new APITester();
});