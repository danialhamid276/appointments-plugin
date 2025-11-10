jQuery(document).ready(function($) {
    'use strict';
    
    class AppointmentsBooking {
        constructor() {
            this.currentStep = 1;
            this.selectedService = null;
            this.selectedProvider = null;
            this.selectedDate = null;
            this.selectedTime = null;
            this.init();
        }
        
        init() {
            this.bindEvents();
            this.initCalendar();
        }
        
        bindEvents() {
            const self = this;
            
            // Service selection
            $('.service-card').on('click', function() {
                $('.service-card').removeClass('selected');
                $(this).addClass('selected');
                
                self.selectedService = $(this).data('service-id');
                $('#service_id').val(self.selectedService);
                
                self.loadProviders();
                self.enableNextStep();
            });
            
            // Provider selection
            $(document).on('click', '.provider-card', function() {
                $('.provider-card').removeClass('selected');
                $(this).addClass('selected');
                
                self.selectedProvider = $(this).data('provider-id');
                $('#provider_id').val(self.selectedProvider);
                
                self.enableNextStep();
            });
            
            // Next step button
            $('.next-step').on('click', function() {
                if (self.validateCurrentStep()) {
                    self.goToStep(self.currentStep + 1);
                }
            });
            
            // Previous step button
            $('.prev-step').on('click', function() {
                self.goToStep(self.currentStep - 1);
            });
            
            // Form submission
            $('#appointments-booking-form').on('submit', function(e) {
                e.preventDefault();
                self.submitBooking();
            });
        }
        
        initCalendar() {
            const self = this;
            
            $('#jalali-calendar').jalaliCalendar({
                onDateSelect: function(date) {
                    self.selectedDate = date.gregorian.date;
                    $('#appointment_date').val(self.selectedDate);
                    
                    if (self.selectedService && self.selectedProvider) {
                        self.loadAvailableTimes();
                    }
                    
                    self.enableNextStep();
                }
            });
        }
        
        loadProviders() {
            const self = this;
            
            if (!this.selectedService) return;
            
            this.showLoading();
            
            $.ajax({
                url: appointments_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'get_service_providers',
                    service_id: this.selectedService,
                    nonce: appointments_ajax.nonce
                },
                success: function(response) {
                    if (response.success) {
                        $('#providers-list').html(response.data.html);
                    } else {
                        alert(response.data.message);
                    }
                },
                error: function() {
                    alert('Error loading providers.');
                },
                complete: function() {
                    self.hideLoading();
                }
            });
        }
        
        loadAvailableTimes() {
            const self = this;
            
            if (!this.selectedService || !this.selectedProvider || !this.selectedDate) return;
            
            this.showLoading();
            
            $.ajax({
                url: appointments_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'get_available_times',
                    service_id: this.selectedService,
                    provider_id: this.selectedProvider,
                    date: this.selectedDate,
                    nonce: appointments_ajax.nonce
                },
                success: function(response) {
                    if (response.success) {
                        self.displayTimeSlots(response.data.times);
                    } else {
                        alert(response.data.message);
                    }
                },
                error: function() {
                    alert('Error loading available times.');
                },
                complete: function() {
                    self.hideLoading();
                }
            });
        }
        
        displayTimeSlots(times) {
            const timeSlotsContainer = $('#time-slots');
            timeSlotsContainer.empty();
            
            if (times.length === 0) {
                timeSlotsContainer.html('<p>No available times for selected date.</p>');
                return;
            }
            
            times.forEach(function(timeSlot) {
                const timeElement = $('<div class="time-slot"></div>')
                    .text(timeSlot.display)
                    .addClass(timeSlot.available ? 'available' : 'unavailable')
                    .data('time', timeSlot.time);
                
                if (timeSlot.available) {
                    timeElement.on('click', function() {
                        $('.time-slot').removeClass('selected');
                        $(this).addClass('selected');
                        
                        this.selectedTime = $(this).data('time');
                        $('#appointment_time').val(this.selectedTime);
                        
                        this.enableNextStep();
                    }.bind(this));
                }
                
                timeSlotsContainer.append(timeElement);
            }.bind(this));
        }
        
        validateCurrentStep() {
            switch (this.currentStep) {
                case 1:
                    if (!this.selectedService) {
                        alert(appointments_ajax.labels.select_service);
                        return false;
                    }
                    return true;
                    
                case 2:
                    if (!this.selectedProvider) {
                        alert(appointments_ajax.labels.select_provider);
                        return false;
                    }
                    return true;
                    
                case 3:
                    if (!this.selectedDate) {
                        alert(appointments_ajax.labels.select_date);
                        return false;
                    }
                    if (!this.selectedTime) {
                        alert(appointments_ajax.labels.select_time);
                        return false;
                    }
                    return true;
                    
                case 4:
                    // Basic form validation
                    const name = $('#customer_name').val();
                    const phone = $('#customer_phone').val();
                    
                    if (!name || !phone) {
                        alert('Please fill in all required fields.');
                        return false;
                    }
                    
                    this.updateBookingSummary();
                    return true;
                    
                default:
                    return true;
            }
        }
        
        updateBookingSummary() {
            const summary = `
                <div class="summary-item">
                    <strong>Service:</strong> <span id="summary-service">${$('.service-card.selected h4').text()}</span>
                </div>
                <div class="summary-item">
                    <strong>Provider:</strong> <span id="summary-provider">${$('.provider-card.selected .provider-name').text()}</span>
                </div>
                <div class="summary-item">
                    <strong>Date:</strong> <span id="summary-date">${this.formatDateForDisplay(this.selectedDate)}</span>
                </div>
                <div class="summary-item">
                    <strong>Time:</strong> <span id="summary-time">${this.selectedTime}</span>
                </div>
                <div class="summary-item">
                    <strong>Customer:</strong> <span id="summary-customer">${$('#customer_name').val()}</span>
                </div>
                <div class="summary-item">
                    <strong>Phone:</strong> <span id="summary-phone">${$('#customer_phone').val()}</span>
                </div>
            `;
            
            $('#booking-summary').html(summary);
        }
        
        formatDateForDisplay(dateString) {
            if (appointments_ajax.date_format === 'jalali') {
                // Convert Gregorian to Jalali for display
                // This would need additional JavaScript library for full conversion
                return dateString;
            }
            return new Date(dateString).toLocaleDateString();
        }
        
        goToStep(step) {
            // Hide current step
            $(`.booking-step[data-step="${this.currentStep}"]`).removeClass('active');
            $(`.step-indicator .step[data-step="${this.currentStep}"]`).removeClass('active');
            
            // Show new step
            this.currentStep = step;
            $(`.booking-step[data-step="${step}"]`).addClass('active');
            $(`.step-indicator .step[data-step="${step}"]`).addClass('active');
            
            // Update navigation buttons
            this.updateNavigation();
        }
        
        updateNavigation() {
            const $prevBtn = $('.prev-step');
            const $nextBtn = $('.next-step');
            
            if (this.currentStep === 1) {
                $prevBtn.hide();
            } else {
                $prevBtn.show();
            }
            
            if (this.currentStep === 5) {
                $nextBtn.hide();
            } else {
                $nextBtn.show();
                $nextBtn.text(this.currentStep === 4 ? 'Review Booking' : 'Next');
            }
        }
        
        enableNextStep() {
            // Implementation depends on current step validation
        }
        
        submitBooking() {
            const self = this;
            const formData = $('#appointments-booking-form').serialize();
            
            this.showLoading();
            
            $.ajax({
                url: appointments_ajax.ajax_url,
                type: 'POST',
                data: formData + '&action=submit_booking',
                success: function(response) {
                    if (response.success) {
                        window.location.href = response.data.redirect_url;
                    } else {
                        alert(response.data.message);
                    }
                },
                error: function() {
                    alert('Error submitting booking.');
                },
                complete: function() {
                    self.hideLoading();
                }
            });
        }
        
        showLoading() {
            $('.booking-loading').show();
        }
        
        hideLoading() {
            $('.booking-loading').hide();
        }
    }
    
    // Initialize booking system
    new AppointmentsBooking();
});