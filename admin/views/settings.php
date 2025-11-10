<?php
$tabs = array(
    'general' => __('General Settings', 'appointments-booking'),
    'integrations' => __('Integrations', 'appointments-booking'),
    'notifications' => __('Notifications', 'appointments-booking'),
    'advanced' => __('Advanced', 'appointments-booking')
);
$current_tab = $tab;
?>

<div class="wrap appointments-wrap">
    <h1><?php _e('Appointments Settings', 'appointments-booking'); ?></h1>
    
    <?php $this->display_admin_notices(); ?>
    
    <nav class="nav-tab-wrapper">
        <?php foreach ($tabs as $tab_key => $tab_label): ?>
            <a href="<?php echo admin_url('admin.php?page=appointments-settings&tab=' . $tab_key); ?>" 
               class="nav-tab <?php echo $current_tab === $tab_key ? 'nav-tab-active' : ''; ?>">
                <?php echo $tab_label; ?>
            </a>
        <?php endforeach; ?>
    </nav>
    
    <div class="appointments-card">
        <?php
        switch ($current_tab) {
            case 'integrations':
                include APPOINTMENTS_PLUGIN_PATH . 'admin/views/settings-integrations.php';
                break;
            case 'notifications':
                include APPOINTMENTS_PLUGIN_PATH . 'admin/views/settings-notifications.php';
                break;
            case 'advanced':
                include APPOINTMENTS_PLUGIN_PATH . 'admin/views/settings-advanced.php';
                break;
            default:
                include APPOINTMENTS_PLUGIN_PATH . 'admin/views/settings-general.php';
        }
        ?>
    </div>
</div>