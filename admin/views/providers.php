<div class="wrap appointments-wrap">
    <h1 class="wp-heading-inline"><?php _e('Providers Management', 'appointments-booking'); ?></h1>
    <a href="<?php echo admin_url('admin.php?page=appointments-providers&action=add'); ?>" class="page-title-action">
        <?php _e('Add New Provider', 'appointments-booking'); ?>
    </a>
    
    <?php $this->display_admin_notices(); ?>
    
    <div class="appointments-card">
        <?php if ($providers): ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('Name', 'appointments-booking'); ?></th>
                        <th><?php _e('Specialization', 'appointments-booking'); ?></th>
                        <th><?php _e('Contact', 'appointments-booking'); ?></th>
                        <th><?php _e('Status', 'appointments-booking'); ?></th>
                        <th><?php _e('Actions', 'appointments-booking'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($providers as $provider): ?>
                    <tr>
                        <td>
                            <strong><?php echo esc_html($provider->full_name); ?></strong>
                        </td>
                        <td><?php echo esc_html($provider->specialization); ?></td>
                        <td>
                            <?php if ($provider->email): ?>
                                <?php echo esc_html($provider->email); ?><br>
                            <?php endif; ?>
                            <?php if ($provider->phone): ?>
                                <small><?php echo esc_html($provider->phone); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="appointments-badge appointments-badge-<?php echo $provider->is_active ? 'success' : 'error'; ?>">
                                <?php echo $provider->is_active ? __('Active', 'appointments-booking') : __('Inactive', 'appointments-booking'); ?>
                            </span>
                        </td>
                        <td>
                            <div class="row-actions">
                                <a href="<?php echo admin_url('admin.php?page=appointments-providers&action=edit&id=' . $provider->id); ?>">
                                    <?php _e('Edit', 'appointments-booking'); ?>
                                </a> |
                                <a href="#" class="toggle-provider-status" data-provider-id="<?php echo $provider->id; ?>">
                                    <?php echo $provider->is_active ? __('Deactivate', 'appointments-booking') : __('Activate', 'appointments-booking'); ?>
                                </a> |
                                <a href="#" class="delete-provider" data-provider-id="<?php echo $provider->id; ?>" style="color: #a00;">
                                    <?php _e('Delete', 'appointments-booking'); ?>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p><?php _e('No providers found.', 'appointments-booking'); ?></p>
        <?php endif; ?>
    </div>
</div>