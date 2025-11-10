jQuery(document).ready(function($) {
    // Delete service
    $('.delete-service').on('click', function(e) {
        e.preventDefault();
        
        if (!confirm(appointments_ajax.confirm_delete)) {
            return;
        }
        
        var serviceId = $(this).data('service-id');
        var $row = $(this).closest('tr');
        
        $.ajax({
            url: appointments_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'appointments_admin_actions',
                ajax_action: 'delete_service',
                id: serviceId,
                nonce: appointments_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    $row.fadeOut(300, function() {
                        $(this).remove();
                    });
                } else {
                    alert(response.data.message);
                }
            }
        });
    });
    
    // Toggle service status
    $('.toggle-service-status').on('click', function(e) {
        e.preventDefault();
        
        var serviceId = $(this).data('service-id');
        var $badge = $(this).closest('tr').find('.appointments-badge');
        var $link = $(this);
        
        $.ajax({
            url: appointments_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'appointments_admin_actions',
                ajax_action: 'toggle_service_status',
                id: serviceId,
                nonce: appointments_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    // Reload page to reflect changes
                    location.reload();
                } else {
                    alert(response.data.message);
                }
            }
        });
    });
    
    // Delete provider
    $('.delete-provider').on('click', function(e) {
        e.preventDefault();
        
        if (!confirm(appointments_ajax.confirm_delete)) {
            return;
        }
        
        var providerId = $(this).data('provider-id');
        var $row = $(this).closest('tr');
        
        $.ajax({
            url: appointments_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'appointments_admin_actions',
                ajax_action: 'delete_provider',
                id: providerId,
                nonce: appointments_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    $row.fadeOut(300, function() {
                        $(this).remove();
                    });
                } else {
                    alert(response.data.message);
                }
            }
        });
    });
    
    // Toggle provider status
    $('.toggle-provider-status').on('click', function(e) {
        e.preventDefault();
        
        var providerId = $(this).data('provider-id');
        
        $.ajax({
            url: appointments_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'appointments_admin_actions',
                ajax_action: 'toggle_provider_status',
                id: providerId,
                nonce: appointments_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert(response.data.message);
                }
            }
        });
    });
    
    // Delete booking
    $('.delete-booking').on('click', function(e) {
        e.preventDefault();
        
        if (!confirm(appointments_ajax.confirm_delete)) {
            return;
        }
        
        var bookingId = $(this).data('booking-id');
        var $row = $(this).closest('tr');
        
        $.ajax({
            url: appointments_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'appointments_admin_actions',
                ajax_action: 'delete_booking',
                id: bookingId,
                nonce: appointments_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    $row.fadeOut(300, function() {
                        $(this).remove();
                    });
                } else {
                    alert(response.data.message);
                }
            }
        });
    });
    
    // View booking details
    $('.view-booking').on('click', function(e) {
        e.preventDefault();
        
        var bookingId = $(this).data('booking-id');
        
        $.ajax({
            url: appointments_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'appointments_admin_actions',
                ajax_action: 'get_booking_details',
                id: bookingId,
                nonce: appointments_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    var booking = response.data.booking;
                    var content = `
                        <div class="booking-details">
                            <h4>${booking.customer_name}</h4>
                            <p><strong>Phone:</strong> ${booking.customer_phone}</p>
                            ${booking.customer_email ? `<p><strong>Email:</strong> ${booking.customer_email}</p>` : ''}
                            <p><strong>Service:</strong> ${booking.service_name}</p>
                            <p><strong>Provider:</strong> ${booking.provider_name}</p>
                            <p><strong>Date:</strong> ${booking.appointment_date}</p>
                            <p><strong>Time:</strong> ${booking.appointment_time}</p>
                            <p><strong>Duration:</strong> ${booking.duration} minutes</p>
                            <p><strong>Status:</strong> ${booking.status}</p>
                            <p><strong>Payment Status:</strong> ${booking.payment_status}</p>
                            ${booking.notes ? `<p><strong>Notes:</strong> ${booking.notes}</p>` : ''}
                            <p><strong>Created:</strong> ${booking.created_at}</p>
                        </div>
                    `;
                    
                    $('#booking-details-content').html(content);
                    $('#booking-details-modal').show();
                } else {
                    alert(response.data.message);
                }
            }
        });
    });
    
    // Close modal
    $('.modal-close').on('click', function() {
        $('#booking-details-modal').hide();
    });
    
    // Close modal when clicking outside
    $('#booking-details-modal').on('click', function(e) {
        if (e.target === this) {
            $(this).hide();
        }
    });
});

// Add these to the existing admin.js file

// Gateway Configuration
$('.configure-gateway').on('click', function(e) {
    e.preventDefault();
    
    var gatewayType = $(this).data('gateway-type');
    var gatewayName = $(this).data('gateway-name');
    
    $.ajax({
        url: appointments_ajax.ajax_url,
        type: 'POST',
        data: {
            action: 'appointments_get_gateway_config',
            gateway_type: gatewayType,
            gateway_name: gatewayName,
            nonce: appointments_ajax.nonce
        },
        success: function(response) {
            if (response.success) {
                $('#gateway_type').val(gatewayType);
                $('#gateway_name').val(gatewayName);
                $('#gateway-config-content').html(response.data.html);
                $('#modal-title').text('Configure ' + response.data.gateway_name);
                $('#gateway-config-modal').show();
                
                // Set webhook URL for payment gateways
                if (gatewayType === 'payment') {
                    var webhookUrl = window.location.origin + '/wp-json/wp-appointments/v1/webhook/' + gatewayName;
                    $('#webhook_url').val(webhookUrl);
                }
            } else {
                alert(response.data.message);
            }
        }
    });
});

// Test Connection
$('.test-connection, .test-connection-modal').on('click', function(e) {
    e.preventDefault();
    
    var gatewayType, gatewayName;
    
    if ($(this).hasClass('test-connection-modal')) {
        gatewayType = $('#gateway_type').val();
        gatewayName = $('#gateway_name').val();
    } else {
        gatewayType = $(this).data('gateway-type');
        gatewayName = $(this).data('gateway-name');
    }
    
    var $button = $(this);
    var originalText = $button.text();
    
    $button.text('Testing...').prop('disabled', true);
    
    $.ajax({
        url: appointments_ajax.ajax_url,
        type: 'POST',
        data: {
            action: 'appointments_admin_actions',
            ajax_action: 'test_gateway_connection',
            gateway_type: gatewayType,
            gateway_name: gatewayName,
            nonce: appointments_ajax.nonce
        },
        success: function(response) {
            if (response.success) {
                alert('Connection test successful! ' + (response.data.data ? JSON.stringify(response.data.data) : ''));
            } else {
                alert('Connection test failed: ' + response.data.message);
            }
        },
        error: function() {
            alert('Connection test failed: Network error');
        },
        complete: function() {
            $button.text(originalText).prop('disabled', false);
        }
    });
});

// Close gateway modal
$('#gateway-config-modal .modal-close').on('click', function() {
    $('#gateway-config-modal').hide();
});

// Close modal when clicking outside
$('#gateway-config-modal').on('click', function(e) {
    if (e.target === this) {
        $(this).hide();
    }
});

// Mask sensitive fields
$('input[type="password"]').on('focus', function() {
    var $this = $(this);
    if ($this.val().includes('****')) {
        $this.val('');
    }
});

$('input[type="password"]').on('blur', function() {
    var $this = $(this);
    if ($this.val() === '' && $this.attr('placeholder').includes('keep current')) {
        $this.val($this.attr('data-original-value') || '');
    }
});

// Notification Settings JavaScript
$('.reset-template').on('click', function(e) {
    e.preventDefault();
    
    var templateType = $(this).data('template-type');
    var $section = $(this).closest('.template-section');
    
    if (!confirm('Are you sure you want to reset this template to default?')) {
        return;
    }
    
    $.ajax({
        url: appointments_ajax.ajax_url,
        type: 'POST',
        data: {
            action: 'appointments_admin_actions',
            ajax_action: 'reset_notification_template',
            template_type: templateType,
            nonce: appointments_ajax.nonce
        },
        success: function(response) {
            if (response.success) {
                alert('Template reset successfully!');
                location.reload();
            } else {
                alert('Failed to reset template: ' + response.data.message);
            }
        }
    });
});

$('.test-template').on('click', function(e) {
    e.preventDefault();
    
    var templateType = $(this).data('template-type');
    
    $('#test_template_type').val(templateType);
    $('#test-notification-modal').show();
});

$('.clear-logs').on('click', function(e) {
    e.preventDefault();
    
    if (!confirm('Are you sure you want to clear all notification logs?')) {
        return;
    }
    
    $.ajax({
        url: appointments_ajax.ajax_url,
        type: 'POST',
        data: {
            action: 'appointments_admin_actions',
            ajax_action: 'clear_notification_logs',
            nonce: appointments_ajax.nonce
        },
        success: function(response) {
            if (response.success) {
                alert('Logs cleared successfully!');
                location.reload();
            } else {
                alert('Failed to clear logs: ' + response.data.message);
            }
        }
    });
});

$('#test-notification-form').on('submit', function(e) {
    e.preventDefault();
    
    var $form = $(this);
    var $submit = $form.find('button[type="submit"]');
    var originalText = $submit.text();
    
    $submit.text('Sending...').prop('disabled', true);
    
    $.ajax({
        url: appointments_ajax.ajax_url,
        type: 'POST',
        data: {
            action: 'appointments_admin_actions',
            ajax_action: 'test_notification',
            template_type: $('#test_template_type').val(),
            test_phone: $('#test_phone').val(),
            test_email: $('#test_email').val(),
            nonce: appointments_ajax.nonce
        },
        success: function(response) {
            if (response.success) {
                alert('Test notifications sent successfully! Check your phone/email.');
                $('#test-notification-modal').hide();
                $form[0].reset();
            } else {
                alert('Failed to send test: ' + response.data.message);
            }
        },
        error: function() {
            alert('Network error while sending test.');
        },
        complete: function() {
            $submit.text(originalText).prop('disabled', false);
        }
    });
});

// Close test notification modal
$('#test-notification-modal .modal-close').on('click', function() {
    $('#test-notification-modal').hide();
});

$('#test-notification-modal').on('click', function(e) {
    if (e.target === this) {
        $(this).hide();
    }
});