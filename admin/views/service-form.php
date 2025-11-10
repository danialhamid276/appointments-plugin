<?php
$is_edit = isset($service);
$action = $is_edit ? 'edit' : 'add';
$title = $is_edit ? __('Edit Service', 'appointments-booking') : __('Add New Service', 'appointments-booking');
?>

<div class="wrap appointments-wrap">
    <h1><?php echo $title; ?></h1>
    
    <?php $this->display_admin_notices(); ?>
    
    <div class="appointments-card">
        <form method="post">
            <?php wp_nonce_field('appointments_admin_action', 'appointments_nonce'); ?>
            <input type="hidden" name="action" value="<?php echo $action; ?>_service">
            <?php if ($is_edit): ?>
                <input type="hidden" name="service_id" value="<?php echo $service->id; ?>">
            <?php endif; ?>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="name"><?php _e('Service Name', 'appointments-booking'); ?> *</label>
                    </th>
                    <td>
                        <input type="text" name="name" id="name" class="regular-text" 
                               value="<?php echo $is_edit ? esc_attr($service->name) : ''; ?>" required>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="description"><?php _e('Description', 'appointments-booking'); ?></label>
                    </th>
                    <td>
                        <textarea name="description" id="description" class="regular-text" rows="4"><?php echo $is_edit ? esc_textarea($service->description) : ''; ?></textarea>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="duration"><?php _e('Duration (minutes)', 'appointments-booking'); ?> *</label>
                    </th>
                    <td>
                        <input type="number" name="duration" id="duration" class="small-text" 
                               value="<?php echo $is_edit ? esc_attr($service->duration) : '30'; ?>" min="5" step="5" required>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="price"><?php _e('Price', 'appointments-booking'); ?></label>
                    </th>
                    <td>
                        <input type="number" name="price" id="price" class="small-text" 
                               value="<?php echo $is_edit ? esc_attr($service->price) : '0'; ?>" min="0" step="0.01">
                        <select name="currency" style="margin-left: 10px;">
                            <option value="IRR" <?php echo ($is_edit && $service->currency === 'IRR') ? 'selected' : ''; ?>>تومان</option>
                            <option value="USD" <?php echo ($is_edit && $service->currency === 'USD') ? 'selected' : ''; ?>>USD</option>
                            <option value="EUR" <?php echo ($is_edit && $service->currency === 'EUR') ? 'selected' : ''; ?>>EUR</option>
                        </select>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="is_active"><?php _e('Status', 'appointments-booking'); ?></label>
                    </th>
                    <td>
                        <label for="is_active">
                            <input type="checkbox" name="is_active" id="is_active" value="1" 
                                   <?php echo ($is_edit && $service->is_active) || !$is_edit ? 'checked' : ''; ?>>
                            <?php _e('Active', 'appointments-booking'); ?>
                        </label>
                    </td>
                </tr>
            </table>
            
            <p class="submit">
                <button type="submit" class="button button-primary">
                    <?php echo $is_edit ? __('Update Service', 'appointments-booking') : __('Add Service', 'appointments-booking'); ?>
                </button>
                <a href="<?php echo admin_url('admin.php?page=appointments-services'); ?>" class="button">
                    <?php _e('Cancel', 'appointments-booking'); ?>
                </a>
            </p>
        </form>
    </div>
</div>