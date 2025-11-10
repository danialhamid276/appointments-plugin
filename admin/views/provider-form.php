<?php
$is_edit = isset($provider);
$action = $is_edit ? 'edit' : 'add';
$title = $is_edit ? __('Edit Provider', 'appointments-booking') : __('Add New Provider', 'appointments-booking');
?>

<div class="wrap appointments-wrap">
    <h1><?php echo $title; ?></h1>
    
    <?php $this->display_admin_notices(); ?>
    
    <div class="appointments-card">
        <form method="post">
            <?php wp_nonce_field('appointments_admin_action', 'appointments_nonce'); ?>
            <input type="hidden" name="action" value="<?php echo $action; ?>_provider">
            <?php if ($is_edit): ?>
                <input type="hidden" name="provider_id" value="<?php echo $provider->id; ?>">
            <?php endif; ?>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="full_name"><?php _e('Full Name', 'appointments-booking'); ?> *</label>
                    </th>
                    <td>
                        <input type="text" name="full_name" id="full_name" class="regular-text" 
                               value="<?php echo $is_edit ? esc_attr($provider->full_name) : ''; ?>" required>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="email"><?php _e('Email', 'appointments-booking'); ?></label>
                    </th>
                    <td>
                        <input type="email" name="email" id="email" class="regular-text" 
                               value="<?php echo $is_edit ? esc_attr($provider->email) : ''; ?>">
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="phone"><?php _e('Phone', 'appointments-booking'); ?> *</label>
                    </th>
                    <td>
                        <input type="tel" name="phone" id="phone" class="regular-text" 
                               value="<?php echo $is_edit ? esc_attr($provider->phone) : ''; ?>" required>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="specialization"><?php _e('Specialization', 'appointments-booking'); ?></label>
                    </th>
                    <td>
                        <input type="text" name="specialization" id="specialization" class="regular-text" 
                               value="<?php echo $is_edit ? esc_attr($provider->specialization) : ''; ?>">
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="is_active"><?php _e('Status', 'appointments-booking'); ?></label>
                    </th>
                    <td>
                        <label for="is_active">
                            <input type="checkbox" name="is_active" id="is_active" value="1" 
                                   <?php echo ($is_edit && $provider->is_active) || !$is_edit ? 'checked' : ''; ?>>
                            <?php _e('Active', 'appointments-booking'); ?>
                        </label>
                    </td>
                </tr>
            </table>
            
            <p class="submit">
                <button type="submit" class="button button-primary">
                    <?php echo $is_edit ? __('Update Provider', 'appointments-booking') : __('Add Provider', 'appointments-booking'); ?>
                </button>
                <a href="<?php echo admin_url('admin.php?page=appointments-providers'); ?>" class="button">
                    <?php _e('Cancel', 'appointments-booking'); ?>
                </a>
            </p>
        </form>
    </div>
</div>