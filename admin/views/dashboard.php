<div class="wrap appointments-wrap">
    <h1><?php _e('Appointments Dashboard', 'appointments-booking'); ?></h1>
    
    <?php $this->display_admin_notices(); ?>
    
    <div class="appointments-stats">
        <div class="stat-card">
            <div class="stat-number"><?php echo count($today_appointments); ?></div>
            <div class="stat-label"><?php _e("Today's Appointments", 'appointments-booking'); ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo count($pending_bookings); ?></div>
            <div class="stat-label"><?php _e('Pending Bookings', 'appointments-booking'); ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $total_services; ?></div>
            <div class="stat-label"><?php _e('Total Services', 'appointments-booking'); ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $total_providers; ?></div>
            <div class="stat-label"><?php _e('Total Providers', 'appointments-booking'); ?></div>
        </div>
    </div>
    
    <div class="appointments-dashboard-content">
        <div class="appointments-card">
            <h2><?php _e("Today's Appointments", 'appointments-booking'); ?></h2>
            <?php if ($today_appointments): ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th><?php _e('Customer', 'appointments-booking'); ?></th>
                            <th><?php _e('Service', 'appointments-booking'); ?></th>
                            <th><?php _e('Provider', 'appointments-booking'); ?></th>
                            <th><?php _e('Time', 'appointments-booking'); ?></th>
                            <th><?php _e('Status', 'appointments-booking'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($today_appointments as $appointment): ?>
                        <tr>
                            <td><?php echo esc_html($appointment->customer_name); ?></td>
                            <td><?php echo esc_html($appointment->service_name); ?></td>
                            <td><?php echo esc_html($appointment->provider_name); ?></td>
                            <td><?php echo esc_html($appointment->appointment_time); ?></td>
                            <td><?php echo Appointments_Utilities::get_status_badge($appointment->status); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p><?php _e('No appointments for today.', 'appointments-booking'); ?></p>
            <?php endif; ?>
        </div>
        
        <div class="appointments-card">
            <h2><?php _e('Pending Bookings', 'appointments-booking'); ?></h2>
            <?php if ($pending_bookings): ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th><?php _e('Customer', 'appointments-booking'); ?></th>
                            <th><?php _e('Service', 'appointments-booking'); ?></th>
                            <th><?php _e('Date', 'appointments-booking'); ?></th>
                            <th><?php _e('Time', 'appointments-booking'); ?></th>
                            <th><?php _e('Actions', 'appointments-booking'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_bookings as $booking): ?>
                        <tr>
                            <td><?php echo esc_html($booking->customer_name); ?></td>
                            <td><?php echo esc_html($booking->service_name); ?></td>
                            <td><?php echo esc_html($booking->appointment_date); ?></td>
                            <td><?php echo esc_html($booking->appointment_time); ?></td>
                            <td>
                                <a href="<?php echo admin_url('admin.php?page=appointments-bookings&action=edit&id=' . $booking->id); ?>" class="button button-small">
                                    <?php _e('Manage', 'appointments-booking'); ?>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p><?php _e('No pending bookings.', 'appointments-booking'); ?></p>
            <?php endif; ?>
        </div>
        
        <div class="appointments-card">
            <h2><?php _e('Quick Actions', 'appointments-booking'); ?></h2>
            <p>
                <a href="<?php echo admin_url('admin.php?page=appointments-services&action=add'); ?>" class="button button-primary">
                    <?php _e('Add New Service', 'appointments-booking'); ?>
                </a>
                <a href="<?php echo admin_url('admin.php?page=appointments-providers&action=add'); ?>" class="button button-primary">
                    <?php _e('Add New Provider', 'appointments-booking'); ?>
                </a>
                <a href="<?php echo admin_url('admin.php?page=appointments-bookings'); ?>" class="button">
                    <?php _e('View All Bookings', 'appointments-booking'); ?>
                </a>
            </p>
        </div>
    </div>
</div>