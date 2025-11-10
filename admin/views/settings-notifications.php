<?php
$notification_manager = new Notifications_Manager();
$notification_templates = $this->settings_model->get('notification_templates', array());
$notification_logs = $notification_manager->get_notification_logs();

$template_types = array(
    'booking_confirmation' => array(
        'name' => 'تأیید رزرو',
        'description' => 'ارسال شده پس از تأیید رزرو به مشتری'
    ),
    'booking_confirmation_provider' => array(
        'name' => 'اطلاع‌رسانی رزرو جدید به ارائه‌دهنده',
        'description' => 'ارسال شده به ارائه‌دهنده هنگام دریافت رزرو جدید'
    ),
    'booking_reminder' => array(
        'name' => 'یادآوری رزرو',
        'description' => 'ارسال شده ۲۴ ساعت قبل از زمان رزرو'
    ),
    'booking_cancellation' => array(
        'name' => 'لغو رزرو',
        'description' => 'ارسال شده هنگام لغو رزرو'
    ),
    'payment_confirmation' => array(
        'name' => 'تأیید پرداخت',
        'description' => 'ارسال شده پس از تأیید پرداخت'
    )
);

$available_placeholders = array(
    '{booking_id}' => 'شماره رزرو',
    '{customer_name}' => 'نام مشتری',
    '{customer_phone}' => 'تلفن مشتری',
    '{customer_email}' => 'ایمیل مشتری',
    '{service_name}' => 'نام خدمت',
    '{provider_name}' => 'نام ارائه‌دهنده',
    '{appointment_date}' => 'تاریخ رزرو',
    '{appointment_time}' => 'زمان رزرو',
    '{duration}' => 'مدت زمان (دقیقه)',
    '{price}' => 'مبلغ',
    '{status}' => 'وضعیت رزرو',
    '{payment_status}' => 'وضعیت پرداخت',
    '{notes}' => 'توضیحات',
    '{current_date}' => 'تاریخ امروز',
    '{current_time}' => 'زمان حال',
    '{site_name}' => 'نام سایت',
    '{site_url}' => 'آدرس سایت'
);
?>

<div class="appointments-notifications-settings">
    <h2><?php _e('Notification Settings', 'appointments-booking'); ?></h2>
    
    <div class="notice notice-info">
        <p><?php _e('Configure automatic notifications for bookings and payments.', 'appointments-booking'); ?></p>
    </div>
    
    <!-- Available Placeholders -->
    <div class="appointments-card">
        <h3><?php _e('Available Placeholders', 'appointments-booking'); ?></h3>
        <div class="placeholders-grid">
            <?php foreach ($available_placeholders as $placeholder => $description): ?>
                <div class="placeholder-item">
                    <code><?php echo esc_html($placeholder); ?></code>
                    <span class="placeholder-desc"><?php echo esc_html($description); ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Notification Templates -->
    <form method="post" id="notification-settings-form">
        <?php wp_nonce_field('appointments_admin_action', 'appointments_nonce'); ?>
        <input type="hidden" name="action" value="update_notification_settings">
        
        <?php foreach ($template_types as $type => $type_info): ?>
            <?php
            $template = isset($notification_templates[$type]) ? 
                        $notification_templates[$type] : 
                        $notification_manager->get_default_template($type);
            ?>
            
            <div class="appointments-card template-section">
                <h3><?php echo esc_html($type_info['name']); ?></h3>
                <p class="description"><?php echo esc_html($type_info['description']); ?></p>
                
                <div class="template-channels">
                    <!-- SMS Template -->
                    <div class="channel-section">
                        <h4>
                            <label>
                                <input type="checkbox" name="templates[<?php echo $type; ?>][sms][enabled]" value="1" 
                                       <?php checked(!empty($template['sms']['enabled'])); ?>>
                                <?php _e('SMS Notification', 'appointments-booking'); ?>
                            </label>
                        </h4>
                        
                        <div class="template-fields">
                            <div class="form-field">
                                <label for="template_<?php echo $type; ?>_sms_message"><?php _e('SMS Message', 'appointments-booking'); ?></label>
                                <textarea name="templates[<?php echo $type; ?>][sms][message]" 
                                          id="template_<?php echo $type; ?>_sms_message" 
                                          class="large-text" rows="4" 
                                          placeholder="<?php _e('Enter SMS message template...', 'appointments-booking'); ?>"><?php 
                                    echo esc_textarea($template['sms']['message'] ?? ''); 
                                ?></textarea>
                                <p class="description">
                                    <?php _e('Maximum 160 characters for standard SMS.', 'appointments-booking'); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Email Template -->
                    <div class="channel-section">
                        <h4>
                            <label>
                                <input type="checkbox" name="templates[<?php echo $type; ?>][email][enabled]" value="1" 
                                       <?php checked(!empty($template['email']['enabled'])); ?>>
                                <?php _e('Email Notification', 'appointments-booking'); ?>
                            </label>
                        </h4>
                        
                        <div class="template-fields">
                            <div class="form-field">
                                <label for="template_<?php echo $type; ?>_email_subject"><?php _e('Email Subject', 'appointments-booking'); ?></label>
                                <input type="text" name="templates[<?php echo $type; ?>][email][subject]" 
                                       id="template_<?php echo $type; ?>_email_subject" 
                                       class="regular-text" 
                                       value="<?php echo esc_attr($template['email']['subject'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-field">
                                <label for="template_<?php echo $type; ?>_email_message"><?php _e('Email Message', 'appointments-booking'); ?></label>
                                <textarea name="templates[<?php echo $type; ?>][email][message]" 
                                          id="template_<?php echo $type; ?>_email_message" 
                                          class="large-text" rows="8" 
                                          placeholder="<?php _e('Enter email message template...', 'appointments-booking'); ?>"><?php 
                                    echo esc_textarea($template['email']['message'] ?? ''); 
                                ?></textarea>
                                <p class="description">
                                    <?php _e('HTML is supported in email messages.', 'appointments-booking'); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="template-actions">
                    <button type="button" class="button reset-template" data-template-type="<?php echo $type; ?>">
                        <?php _e('Reset to Default', 'appointments-booking'); ?>
                    </button>
                    <button type="button" class="button test-template" data-template-type="<?php echo $type; ?>">
                        <?php _e('Send Test', 'appointments-booking'); ?>
                    </button>
                </div>
            </div>
        <?php endforeach; ?>
        
        <p class="submit">
            <button type="submit" class="button button-primary">
                <?php _e('Save Notification Settings', 'appointments-booking'); ?>
            </button>
        </p>
    </form>
    
    <!-- Notification Logs -->
    <div class="appointments-card">
        <h3><?php _e('Notification Logs', 'appointments-booking'); ?></h3>
        
        <div class="logs-header">
            <p><?php _e('Recent notification attempts', 'appointments-booking'); ?></p>
            <button type="button" class="button clear-logs">
                <?php _e('Clear Logs', 'appointments-booking'); ?>
            </button>
        </div>
        
        <?php if (!empty($notification_logs)): ?>
            <div class="logs-table">
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th><?php _e('Type', 'appointments-booking'); ?></th>
                            <th><?php _e('Recipient', 'appointments-booking'); ?></th>
                            <th><?php _e('Content', 'appointments-booking'); ?></th>
                            <th><?php _e('Status', 'appointments-booking'); ?></th>
                            <th><?php _e('Date', 'appointments-booking'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($notification_logs as $log): ?>
                        <tr>
                            <td>
                                <span class="appointments-badge appointments-badge-<?php echo $log['type'] === 'sms' ? 'info' : 'warning'; ?>">
                                    <?php echo strtoupper($log['type']); ?>
                                </span>
                            </td>
                            <td><?php echo esc_html($log['recipient']); ?></td>
                            <td>
                                <div class="log-content-preview">
                                    <?php echo esc_html(wp_trim_words($log['content'], 10)); ?>
                                </div>
                            </td>
                            <td>
                                <span class="appointments-badge appointments-badge-<?php echo $log['success'] ? 'success' : 'error'; ?>">
                                    <?php echo $log['success'] ? __('Success', 'appointments-booking') : __('Failed', 'appointments-booking'); ?>
                                </span>
                            </td>
                            <td>
                                <?php echo date_i18n('Y-m-d H:i', strtotime($log['timestamp'])); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p><?php _e('No notification logs found.', 'appointments-booking'); ?></p>
        <?php endif; ?>
    </div>
</div>

<!-- Test Notification Modal -->
<div id="test-notification-modal" style="display: none;">
    <div class="appointments-modal-content">
        <div class="appointments-modal-header">
            <h3><?php _e('Send Test Notification', 'appointments-booking'); ?></h3>
            <button type="button" class="modal-close">&times;</button>
        </div>
        <div class="appointments-modal-body">
            <form id="test-notification-form">
                <input type="hidden" name="template_type" id="test_template_type">
                
                <div class="form-field">
                    <label for="test_phone"><?php _e('Phone Number (for SMS test)', 'appointments-booking'); ?></label>
                    <input type="tel" name="test_phone" id="test_phone" class="regular-text" 
                           placeholder="<?php _e('+989123456789', 'appointments-booking'); ?>">
                </div>
                
                <div class="form-field">
                    <label for="test_email"><?php _e('Email Address (for email test)', 'appointments-booking'); ?></label>
                    <input type="email" name="test_email" id="test_email" class="regular-text" 
                           placeholder="<?php _e('test@example.com', 'appointments-booking'); ?>">
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="button button-primary">
                        <?php _e('Send Test', 'appointments-booking'); ?>
                    </button>
                    <button type="button" class="button modal-close">
                        <?php _e('Cancel', 'appointments-booking'); ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>