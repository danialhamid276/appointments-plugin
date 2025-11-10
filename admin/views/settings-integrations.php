<?php
$payment_gateways = array(
    'stripe' => array(
        'name' => 'Stripe',
        'description' => 'Accept payments via Stripe',
        'icon' => 'dashicons-money',
        'currencies' => array('USD', 'EUR', 'GBP')
    ),
    'paypal' => array(
        'name' => 'PayPal',
        'description' => 'Accept payments via PayPal',
        'icon' => 'dashicons-admin-site-alt3',
        'currencies' => array('USD', 'EUR', 'GBP')
    ),
    'zarinpal' => array(
        'name' => 'ZarinPal',
        'description' => 'Accept payments via ZarinPal (Iran)',
        'icon' => 'dashicons-star-filled',
        'currencies' => array('IRR')
    )
);

$sms_gateways = array(
    'twilio' => array(
        'name' => 'Twilio',
        'description' => 'Send SMS via Twilio',
        'icon' => 'dashicons-email-alt'
    ),
    'kavenegar' => array(
        'name' => 'Kavenegar',
        'description' => 'Send SMS via Kavenegar (Iran)',
        'icon' => 'dashicons-testimonial'
    ),
    'generic' => array(
        'name' => 'Generic HTTP API',
        'description' => 'Custom SMS gateway via HTTP API',
        'icon' => 'dashicons-admin-generic'
    )
);

$active_tab = isset($_GET['gateway_tab']) ? sanitize_text_field($_GET['gateway_tab']) : 'payments';
?>

<div class="appointments-integrations">
    <h2><?php _e('Payment & SMS Gateways', 'appointments-booking'); ?></h2>
    
    <nav class="nav-tab-wrapper">
        <a href="<?php echo add_query_arg('gateway_tab', 'payments'); ?>" 
           class="nav-tab <?php echo $active_tab === 'payments' ? 'nav-tab-active' : ''; ?>">
            <?php _e('Payment Gateways', 'appointments-booking'); ?>
        </a>
        <a href="<?php echo add_query_arg('gateway_tab', 'sms'); ?>" 
           class="nav-tab <?php echo $active_tab === 'sms' ? 'nav-tab-active' : ''; ?>">
            <?php _e('SMS Gateways', 'appointments-booking'); ?>
        </a>
    </nav>

    <?php if ($active_tab === 'payments'): ?>
        
        <div class="gateways-grid">
            <?php foreach ($payment_gateways as $gateway_id => $gateway): ?>
                <?php
                $gateway_settings = $this->settings_model->get_gateway_settings('payment', $gateway_id);
                $is_enabled = !empty($gateway_settings['enabled']);
                $test_mode = !empty($gateway_settings['test_mode']);
                ?>
                
                <div class="gateway-card <?php echo $is_enabled ? 'gateway-enabled' : 'gateway-disabled'; ?>">
                    <div class="gateway-header">
                        <span class="gateway-icon dashicons <?php echo $gateway['icon']; ?>"></span>
                        <h3><?php echo $gateway['name']; ?></h3>
                        <span class="gateway-status">
                            <?php if ($is_enabled): ?>
                                <span class="appointments-badge appointments-badge-success"><?php _e('Enabled', 'appointments-booking'); ?></span>
                                <?php if ($test_mode): ?>
                                    <span class="appointments-badge appointments-badge-warning"><?php _e('Test Mode', 'appointments-booking'); ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="appointments-badge appointments-badge-error"><?php _e('Disabled', 'appointments-booking'); ?></span>
                            <?php endif; ?>
                        </span>
                    </div>
                    
                    <div class="gateway-body">
                        <p><?php echo $gateway['description']; ?></p>
                        
                        <div class="gateway-actions">
                            <button type="button" class="button configure-gateway" 
                                    data-gateway-type="payment" 
                                    data-gateway-name="<?php echo $gateway_id; ?>">
                                <?php _e('Configure', 'appointments-booking'); ?>
                            </button>
                            
                            <?php if ($is_enabled): ?>
                                <button type="button" class="button test-connection" 
                                        data-gateway-type="payment" 
                                        data-gateway-name="<?php echo $gateway_id; ?>">
                                    <?php _e('Test Connection', 'appointments-booking'); ?>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    <?php else: ?>
        
        <div class="gateways-grid">
            <?php foreach ($sms_gateways as $gateway_id => $gateway): ?>
                <?php
                $gateway_settings = $this->settings_model->get_gateway_settings('sms', $gateway_id);
                $is_enabled = !empty($gateway_settings['enabled']);
                $test_mode = !empty($gateway_settings['test_mode']);
                $balance = isset($gateway_settings['balance']) ? $gateway_settings['balance'] : 0;
                ?>
                
                <div class="gateway-card <?php echo $is_enabled ? 'gateway-enabled' : 'gateway-disabled'; ?>">
                    <div class="gateway-header">
                        <span class="gateway-icon dashicons <?php echo $gateway['icon']; ?>"></span>
                        <h3><?php echo $gateway['name']; ?></h3>
                        <span class="gateway-status">
                            <?php if ($is_enabled): ?>
                                <span class="appointments-badge appointments-badge-success"><?php _e('Enabled', 'appointments-booking'); ?></span>
                                <?php if ($test_mode): ?>
                                    <span class="appointments-badge appointments-badge-warning"><?php _e('Test Mode', 'appointments-booking'); ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="appointments-badge appointments-badge-error"><?php _e('Disabled', 'appointments-booking'); ?></span>
                            <?php endif; ?>
                        </span>
                    </div>
                    
                    <div class="gateway-body">
                        <p><?php echo $gateway['description']; ?></p>
                        
                        <?php if ($is_enabled && $balance): ?>
                            <div class="gateway-balance">
                                <strong><?php _e('Balance:', 'appointments-booking'); ?></strong> 
                                <?php echo number_format($balance, 2); ?> credits
                            </div>
                        <?php endif; ?>
                        
                        <div class="gateway-actions">
                            <button type="button" class="button configure-gateway" 
                                    data-gateway-type="sms" 
                                    data-gateway-name="<?php echo $gateway_id; ?>">
                                <?php _e('Configure', 'appointments-booking'); ?>
                            </button>
                            
                            <?php if ($is_enabled): ?>
                                <button type="button" class="button test-connection" 
                                        data-gateway-type="sms" 
                                        data-gateway-name="<?php echo $gateway_id; ?>">
                                    <?php _e('Test Connection', 'appointments-booking'); ?>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    <?php endif; ?>
</div>

<!-- Gateway Configuration Modal -->
<div id="gateway-config-modal" style="display: none;">
    <div class="appointments-modal-content" style="max-width: 700px;">
        <div class="appointments-modal-header">
            <h3 id="modal-title"><?php _e('Configure Gateway', 'appointments-booking'); ?></h3>
            <button type="button" class="modal-close">&times;</button>
        </div>
        <div class="appointments-modal-body">
            <form id="gateway-config-form" method="post">
                <?php wp_nonce_field('appointments_admin_action', 'appointments_nonce'); ?>
                <input type="hidden" name="action" value="update_integration_settings">
                <input type="hidden" name="gateway_type" id="gateway_type">
                <input type="hidden" name="gateway_name" id="gateway_name">
                
                <div id="gateway-config-content">
                    <!-- Content loaded via AJAX -->
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="button button-primary">
                        <?php _e('Save Settings', 'appointments-booking'); ?>
                    </button>
                    <button type="button" class="button test-connection-modal">
                        <?php _e('Test Connection', 'appointments-booking'); ?>
                    </button>
                    <button type="button" class="button modal-close">
                        <?php _e('Cancel', 'appointments-booking'); ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>