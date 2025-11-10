<form method="post">
    <?php wp_nonce_field('appointments_admin_action', 'appointments_nonce'); ?>
    <input type="hidden" name="action" value="update_general_settings">
    
    <table class="form-table">
        <tr>
            <th scope="row">
                <label for="timezone"><?php _e('Timezone', 'appointments-booking'); ?></label>
            </th>
            <td>
                <select name="timezone" id="timezone" class="regular-text">
                    <?php
                    $timezones = timezone_identifiers_list();
                    $current_timezone = get_option('appointments_timezone', 'Asia/Tehran');
                    foreach ($timezones as $tz) {
                        echo '<option value="' . esc_attr($tz) . '" ' . selected($current_timezone, $tz, false) . '>' . esc_html($tz) . '</option>';
                    }
                    ?>
                </select>
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="date_format"><?php _e('Date Format', 'appointments-booking'); ?></label>
            </th>
            <td>
                <select name="date_format" id="date_format" class="regular-text">
                    <option value="jalali" <?php selected(get_option('appointments_date_format', 'jalali'), 'jalali'); ?>>
                        <?php _e('Jalali (Persian)', 'appointments-booking'); ?>
                    </option>
                    <option value="gregorian" <?php selected(get_option('appointments_date_format', 'jalali'), 'gregorian'); ?>>
                        <?php _e('Gregorian', 'appointments-booking'); ?>
                    </option>
                </select>
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="currency"><?php _e('Default Currency', 'appointments-booking'); ?></label>
            </th>
            <td>
                <select name="currency" id="currency" class="regular-text">
                    <option value="IRR" <?php selected(get_option('appointments_currency', 'IRR'), 'IRR'); ?>>تومان (IRR)</option>
                    <option value="USD" <?php selected(get_option('appointments_currency', 'IRR'), 'USD'); ?>>دلار (USD)</option>
                    <option value="EUR" <?php selected(get_option('appointments_currency', 'IRR'), 'EUR'); ?>>یورو (EUR)</option>
                </select>
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="booking_buffer"><?php _e('Booking Buffer (minutes)', 'appointments-booking'); ?></label>
            </th>
            <td>
                <input type="number" name="booking_buffer" id="booking_buffer" class="small-text" 
                       value="<?php echo esc_attr(get_option('appointments_booking_buffer', '15')); ?>" min="0" step="5">
                <p class="description">
                    <?php _e('Minimum time required between appointments.', 'appointments-booking'); ?>
                </p>
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="max_daily_bookings"><?php _e('Max Daily Bookings per Provider', 'appointments-booking'); ?></label>
            </th>
            <td>
                <input type="number" name="max_daily_bookings" id="max_daily_bookings" class="small-text" 
                       value="<?php echo esc_attr(get_option('appointments_max_daily_bookings', '10')); ?>" min="1">
            </td>
        </tr>
    </table>
    
    <p class="submit">
        <button type="submit" class="button button-primary">
            <?php _e('Save Settings', 'appointments-booking'); ?>
        </button>
    </p>
</form>