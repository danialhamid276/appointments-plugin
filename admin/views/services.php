<div class="wrap appointments-wrap">
    <h1 class="wp-heading-inline"><?php _e('Services Management', 'appointments-booking'); ?></h1>
    <a href="<?php echo admin_url('admin.php?page=appointments-services&action=add'); ?>" class="page-title-action">
        <?php _e('Add New Service', 'appointments-booking'); ?>
    </a>
    
    <?php $this->display_admin_notices(); ?>
    
    <div class="appointments-card">
        <?php if ($services): ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('Name', 'appointments-booking'); ?></th>
                        <th><?php _e('Duration', 'appointments-booking'); ?></th>
                        <th><?php _e('Price', 'appointments-booking'); ?></th>
                        <th><?php _e('Status', 'appointments-booking'); ?></th>
                        <th><?php _e('Actions', 'appointments-booking'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($services as $service): ?>
                    <tr>
                        <td>
                            <strong><?php echo esc_html($service->name); ?></strong>
                            <?php if ($service->description): ?>
                                <br><small><?php echo esc_html($service->description); ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?php echo esc_html($service->duration); ?> minutes</td>
                        <td><?php echo Appointments_Utilities::format_price($service->price, $service->currency); ?></td>
                        <td>
                            <span class="appointments-badge appointments-badge-<?php echo $service->is_active ? 'success' : 'error'; ?>">
                                <?php echo $service->is_active ? __('Active', 'appointments-booking') : __('Inactive', 'appointments-booking'); ?>
                            </span>
                        </td>
                        <td>
                            <div class="row-actions">
                                <a href="<?php echo admin_url('admin.php?page=appointments-services&action=edit&id=' . $service->id); ?>">
                                    <?php _e('Edit', 'appointments-booking'); ?>
                                </a> |
                                <a href="#" class="toggle-service-status" data-service-id="<?php echo $service->id; ?>">
                                    <?php echo $service->is_active ? __('Deactivate', 'appointments-booking') : __('Activate', 'appointments-booking'); ?>
                                </a> |
                                <a href="#" class="delete-service" data-service-id="<?php echo $service->id; ?>" style="color: #a00;">
                                    <?php _e('Delete', 'appointments-booking'); ?>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p><?php _e('No services found.', 'appointments-booking'); ?></p>
        <?php endif; ?>
    </div>
</div>