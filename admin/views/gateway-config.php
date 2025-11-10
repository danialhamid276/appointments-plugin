<?php
$gateway_type = $data['gateway_type'];
$gateway_name = $data['gateway_name'];
$settings = $data['settings'];
$gateway_info = $data['gateway_info'];

function mask_sensitive_value($value) {
    if (empty($value)) return '';
    return substr($value, 0, 4) . '****' . substr($value, -4);
}
?>

<div class="gateway-config-form">
    
    <!-- Basic Settings -->
    <div class="config-section">
        <h4><?php _e('Basic Settings', 'appointments-booking'); ?></h4>
        
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="enabled"><?php _e('Enable/Disable', 'appointments-booking'); ?></label>
                </th>
                <td>
                    <label>
                        <input type="checkbox" name="enabled" id="enabled" value="1" 
                               <?php checked(!empty($settings['enabled'])); ?>>
                        <?php _e('Enable this gateway', 'appointments-booking'); ?>
                    </label>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="title"><?php _e('Gateway Title', 'appointments-booking'); ?></label>
                </th>
                <td>
                    <input type="text" name="title" id="title" class="regular-text" 
                           value="<?php echo esc_attr(!empty($settings['title']) ? $settings['title'] : $gateway_info['name']); ?>">
                    <p class="description">
                        <?php _e('This will be displayed to customers during checkout.', 'appointments-booking'); ?>
                    </p>
                </td>
            </tr>
            
            <?php if ($gateway_type === 'payment'): ?>
            <tr>
                <th scope="row">
                    <label for="description"><?php _e('Description', 'appointments-booking'); ?></label>
                </th>
                <td>
                    <textarea name="description" id="description" class="regular-text" rows="3"><?php 
                        echo esc_textarea(!empty($settings['description']) ? $settings['description'] : ''); 
                    ?></textarea>
                    <p class="description">
                        <?php _e('Optional description for this payment method.', 'appointments-booking'); ?>
                    </p>
                </td>
            </tr>
            <?php endif; ?>
        </table>
    </div>
    
    <!-- API Settings -->
    <div class="config-section">
        <h4><?php _e('API Settings', 'appointments-booking'); ?></h4>
        
        <table class="form-table">
            <?php if ($gateway_type === 'sms'): ?>
            <tr>
                <th scope="row">
                    <label for="from_number"><?php _e('From Number/Name', 'appointments-booking'); ?></label>
                </th>
                <td>
                    <input type="text" name="from_number" id="from_number" class="regular-text" 
                           value="<?php echo esc_attr(!empty($settings['from_number']) ? $settings['from_number'] : ''); ?>">
                    <p class="description">
                        <?php _e('Sender ID or phone number for SMS messages.', 'appointments-booking'); ?>
                    </p>
                </td>
            </tr>
            <?php endif; ?>
            
            <tr>
                <th scope="row">
                    <label for="api_key"><?php _e('API Key', 'appointments-booking'); ?></label>
                </th>
                <td>
                    <input type="password" name="api_key" id="api_key" class="regular-text" 
                           value="<?php echo !empty($settings['api_key']) ? mask_sensitive_value($settings['api_key']) : ''; ?>" 
                           placeholder="<?php _e('Enter your API key', 'appointments-booking'); ?>">
                    <?php if (!empty($settings['api_key'])): ?>
                        <p class="description">
                            <span class="dashicons dashicons-info"></span>
                            <?php _e('API key is saved. Leave blank to keep current value.', 'appointments-booking'); ?>
                        </p>
                    <?php endif; ?>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="api_secret"><?php _e('API Secret', 'appointments-booking'); ?></label>
                </th>
                <td>
                    <input type="password" name="api_secret" id="api_secret" class="regular-text" 
                           value="<?php echo !empty($settings['api_secret']) ? mask_sensitive_value($settings['api_secret']) : ''; ?>" 
                           placeholder="<?php _e('Enter your API secret', 'appointments-booking'); ?>">
                    <?php if (!empty($settings['api_secret'])): ?>
                        <p class="description">
                            <span class="dashicons dashicons-info"></span>
                            <?php _e('API secret is saved. Leave blank to keep current value.', 'appointments-booking'); ?>
                        </p>
                    <?php endif; ?>
                </td>
            </tr>
            
            <?php if ($gateway_type === 'payment'): ?>
            <tr>
                <th scope="row">
                    <label for="webhook_url"><?php _e('Webhook URL', 'appointments-booking'); ?></label>
                </th>
                <td>
                    <input type="text" name="webhook_url" id="webhook_url" class="regular-text" 
                           value="<?php echo esc_attr(!empty($settings['webhook_url']) ? $settings['webhook_url'] : ''); ?>" 
                           readonly
                           onclick="this.select()">
                    <p class="description">
                        <?php _e('Copy this URL to your payment gateway webhook settings.', 'appointments-booking'); ?>
                    </p>
                </td>
            </tr>
            <?php endif; ?>
        </table>
    </div>
    
    <!-- Additional Settings -->
    <div class="config-section">
        <h4><?php _e('Additional Settings', 'appointments-booking'); ?></h4>
        
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="test_mode"><?php _e('Test Mode', 'appointments-booking'); ?></label>
                </th>
                <td>
                    <label>
                        <input type="checkbox" name="test_mode" id="test_mode" value="1" 
                               <?php checked(!empty($settings['test_mode'])); ?>>
                        <?php _e('Enable test mode', 'appointments-booking'); ?>
                    </label>
                    <p class="description">
                        <?php _e('Use test credentials for development and testing.', 'appointments-booking'); ?>
                    </p>
                </td>
            </tr>
            
            <?php if ($gateway_type === 'payment'): ?>
            <tr>
                <th scope="row">
                    <label for="currency"><?php _e('Currency', 'appointments-booking'); ?></label>
                </th>
                <td>
                    <select name="currency" id="currency" class="regular-text">
                        <?php foreach ($gateway_info['currencies'] as $currency): ?>
                            <option value="<?php echo esc_attr($currency); ?>" 
                                    <?php selected(!empty($settings['currency']) ? $settings['currency'] : 'USD', $currency); ?>>
                                <?php echo $currency; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <?php endif; ?>
            
            <?php if ($gateway_type === 'sms'): ?>
            <tr>
                <th scope="row">
                    <label for="balance"><?php _e('Account Balance', 'appointments-booking'); ?></label>
                </th>
                <td>
                    <input type="number" name="balance" id="balance" class="small-text" step="0.01" 
                           value="<?php echo esc_attr(!empty($settings['balance']) ? $settings['balance'] : '0'); ?>">
                    <p class="description">
                        <?php _e('Current account balance (for reference only).', 'appointments-booking'); ?>
                    </p>
                </td>
            </tr>
            <?php endif; ?>
        </table>
    </div>
    
    <!-- Gateway Specific Settings -->
    <div class="config-section">
        <h4><?php _e('Gateway Specific Settings', 'appointments-booking'); ?></h4>
        
        <table class="form-table">
            <?php if ($gateway_name === 'stripe'): ?>
            <tr>
                <th scope="row">
                    <label for="additional_settings[statement_descriptor]"><?php _e('Statement Descriptor', 'appointments-booking'); ?></label>
                </th>
                <td>
                    <input type="text" name="additional_settings[statement_descriptor]" 
                           id="additional_settings[statement_descriptor]" class="regular-text" 
                           value="<?php echo esc_attr(!empty($settings['additional_settings']['statement_descriptor']) ? $settings['additional_settings']['statement_descriptor'] : ''); ?>" 
                           maxlength="22">
                    <p class="description">
                        <?php _e('Appears on customer\'s credit card statement (max 22 characters).', 'appointments-booking'); ?>
                    </p>
                </td>
            </tr>
            <?php endif; ?>
            
            <?php if ($gateway_name === 'kavenegar'): ?>
            <tr>
                <th scope="row">
                    <label for="additional_settings[template]"><?php _e('SMS Template', 'appointments-booking'); ?></label>
                </th>
                <td>
                    <input type="text" name="additional_settings[template]" 
                           id="additional_settings[template]" class="regular-text" 
                           value="<?php echo esc_attr(!empty($settings['additional_settings']['template']) ? $settings['additional_settings']['template'] : ''); ?>">
                    <p class="description">
                        <?php _e('Kavenegar template name for appointment notifications.', 'appointments-booking'); ?>
                    </p>
                </td>
            </tr>
            <?php endif; ?>
            
            <?php if ($gateway_name === 'generic'): ?>
            <tr>
                <th scope="row">
                    <label for="additional_settings[api_url]"><?php _e('API Endpoint URL', 'appointments-booking'); ?></label>
                </th>
                <td>
                    <input type="url" name="additional_settings[api_url]" 
                           id="additional_settings[api_url]" class="regular-text" 
                           value="<?php echo esc_attr(!empty($settings['additional_settings']['api_url']) ? $settings['additional_settings']['api_url'] : ''); ?>">
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="additional_settings[http_method]"><?php _e('HTTP Method', 'appointments-booking'); ?></label>
                </th>
                <td>
                    <select name="additional_settings[http_method]" id="additional_settings[http_method]" class="regular-text">
                        <option value="POST" <?php selected(!empty($settings['additional_settings']['http_method']) ? $settings['additional_settings']['http_method'] : 'POST', 'POST'); ?>>POST</option>
                        <option value="GET" <?php selected(!empty($settings['additional_settings']['http_method']) ? $settings['additional_settings']['http_method'] : 'POST', 'GET'); ?>>GET</option>
                    </select>
                </td>
            </tr>
            <?php endif; ?>
        </table>
    </div>
</div>