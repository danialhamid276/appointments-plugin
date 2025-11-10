<div class="wrap appointments-wrap">
    <h1 class="wp-heading-inline"><?php _e('All Bookings', 'appointments-booking'); ?></h1>
    
    <?php $this->display_admin_notices(); ?>
    
    <div class="appointments-card">
        <?php if ($bookings): ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('ID', 'appointments-booking'); ?></th>
                        <th><?php _e('Customer', 'appointments-booking'); ?></th>
                        <th><?php _e('Phone', 'appointments-booking'); ?></th>
                        <th><?php _e('Service', 'appointments-booking'); ?></th>
                        <th><?php _e('Provider', 'appointments-booking'); ?></th>
                        <th><?php _e('Date & Time', 'appointments-booking'); ?></th>
                        <th><?php _e('Status', 'appointments-booking'); ?></th>
                        <th><?php _e('Payment', 'appointments-booking'); ?></th>
                        <th><?php _e('Actions', 'appointments-booking'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $booking): ?>
                    <tr>
                        <td><?php echo $booking->id; ?></td>
                        <td>
                            <strong><?php echo esc_html($booking->customer_name); ?></strong>
                            <?php if ($booking->customer_email): ?>
                                <br><small><?php echo esc_html($booking->customer_email); ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?php echo esc_html($booking->customer_phone); ?></td>
                        <td><?php echo esc_html($booking->service_name); ?></td>
                        <td><?php echo esc_html($booking->provider_name); ?></td>
                        <td>
                            <?php echo esc_html($booking->appointment_date); ?><br>
                            <small><?php echo esc_html($booking->appointment_time); ?></small>
                        </td>
                        <td><?php echo Appointments_Utilities::get_status_badge($booking->status); ?></td>
                        <td>
                            <span class="appointments-badge appointments-badge-<?php echo $booking->payment_status === 'paid' ? 'success' : 'warning'; ?>">
                                <?php echo $booking->payment_status; ?>
                            </span>
                        </td>
                        <td>
                            <div class="row-actions">
                                <a href="#" class="view-booking" data-booking-id="<?php echo $booking->id; ?>">
                                    <?php _e('View', 'appointments-booking'); ?>
                                </a> |
                                <form method="post" style="display: inline;">
                                    <?php wp_nonce_field('appointments_admin_action', 'appointments_nonce'); ?>
                                    <input type="hidden" name="action" value="update_booking_status">
                                    <input type="hidden" name="booking_id" value="<?php echo $booking->id; ?>">
                                    <select name="status" onchange="this.form.submit()" style="width: 120px;">
                                        <option value="pending" <?php selected($booking->status, 'pending'); ?>><?php _e('Pending', 'appointments-booking'); ?></option>
                                        <option value="confirmed" <?php selected($booking->status, 'confirmed'); ?>><?php _e('Confirmed', 'appointments-booking'); ?></option>
                                        <option value="cancelled" <?php selected($booking->status, 'cancelled'); ?>><?php _e('Cancelled', 'appointments-booking'); ?></option>
                                        <option value="completed" <?php selected($booking->status, 'completed'); ?>><?php _e('Completed', 'appointments-booking'); ?></option>
                                    </select>
                                </form> |
                                <a href="#" class="delete-booking" data-booking-id="<?php echo $booking->id; ?>" style="color: #a00;">
                                    <?php _e('Delete', 'appointments-booking'); ?>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <?php if ($total_pages > 1): ?>
                <div class="tablenav">
                    <div class="tablenav-pages">
                        <?php
                        echo paginate_links(array(
                            'base' => add_query_arg('paged', '%#%'),
                            'format' => '',
                            'prev_text' => __('&laquo;'),
                            'next_text' => __('&raquo;'),
                            'total' => $total_pages,
                            'current' => $page
                        ));
                        ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <p><?php _e('No bookings found.', 'appointments-booking'); ?></p>
        <?php endif; ?>
    </div>
</div>

<!-- Booking Details Modal -->
<div id="booking-details-modal" style="display: none;">
    <div class="appointments-modal-content">
        <div class="appointments-modal-header">
            <h3><?php _e('Booking Details', 'appointments-booking'); ?></h3>
            <button type="button" class="modal-close">&times;</button>
        </div>
        <div class="appointments-modal-body" id="booking-details-content">
            <!-- Content loaded via AJAX -->
        </div>
    </div>
</div>