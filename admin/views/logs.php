<?php
$logger = new Appointments_Logger();
$security = new Appointments_Security();

// Get filter parameters
$type = isset($_GET['type']) ? sanitize_text_field($_GET['type']) : '';
$level = isset($_GET['level']) ? sanitize_text_field($_GET['level']) : '';
$search = isset($_GET['search']) ? sanitize_text_field($_GET['search']) : '';
$date_from = isset($_GET['date_from']) ? sanitize_text_field($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? sanitize_text_field($_GET['date_to']) : '';
$page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;

// Build query args
$args = [
    'type' => $type,
    'level' => $level,
    'search' => $search,
    'date_from' => $date_from,
    'date_to' => $date_to,
    'limit' => 50,
    'offset' => ($page - 1) * 50
];

$logs = $logger->get_logs($args);
$stats = $logger->get_log_statistics(30);

// Log types and levels for filters
$log_types = ['system', 'security', 'payment', 'booking', 'notification'];
$log_levels = ['info', 'warning', 'error', 'critical'];
?>

<div class="wrap appointments-wrap">
    <h1><?php _e('Appointments Logs', 'appointments-booking'); ?></h1>
    
    <!-- Statistics Cards -->
    <div class="appointments-stats">
        <div class="stat-card">
            <div class="stat-number"><?php echo number_format($stats['total']); ?></div>
            <div class="stat-label"><?php _e('Total Logs (30 days)', 'appointments-booking'); ?></div>
        </div>
        
        <?php foreach ($stats['by_level'] as $level_stat): ?>
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($level_stat['count']); ?></div>
                <div class="stat-label">
                    <span class="log-level-badge log-level-<?php echo $level_stat['level']; ?>">
                        <?php echo ucfirst($level_stat['level']); ?>
                    </span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Filters -->
    <div class="appointments-card">
        <h3><?php _e('Filter Logs', 'appointments-booking'); ?></h3>
        
        <form method="get" class="logs-filter-form">
            <input type="hidden" name="page" value="appointments-logs">
            
            <div class="filter-row">
                <div class="filter-group">
                    <label for="type"><?php _e('Type', 'appointments-booking'); ?></label>
                    <select name="type" id="type">
                        <option value=""><?php _e('All Types', 'appointments-booking'); ?></option>
                        <?php foreach ($log_types as $log_type): ?>
                            <option value="<?php echo $log_type; ?>" <?php selected($type, $log_type); ?>>
                                <?php echo ucfirst($log_type); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="level"><?php _e('Level', 'appointments-booking'); ?></label>
                    <select name="level" id="level">
                        <option value=""><?php _e('All Levels', 'appointments-booking'); ?></option>
                        <?php foreach ($log_levels as $log_level): ?>
                            <option value="<?php echo $log_level; ?>" <?php selected($level, $log_level); ?>>
                                <?php echo ucfirst($log_level); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="date_from"><?php _e('Date From', 'appointments-booking'); ?></label>
                    <input type="date" name="date_from" id="date_from" value="<?php echo $date_from; ?>">
                </div>
                
                <div class="filter-group">
                    <label for="date_to"><?php _e('Date To', 'appointments-booking'); ?></label>
                    <input type="date" name="date_to" id="date_to" value="<?php echo $date_to; ?>">
                </div>
            </div>
            
            <div class="filter-row">
                <div class="filter-group full-width">
                    <label for="search"><?php _e('Search', 'appointments-booking'); ?></label>
                    <input type="text" name="search" id="search" value="<?php echo $search; ?>" 
                           placeholder="<?php _e('Search in messages and data...', 'appointments-booking'); ?>">
                </div>
            </div>
            
            <div class="filter-actions">
                <button type="submit" class="button button-primary">
                    <?php _e('Apply Filters', 'appointments-booking'); ?>
                </button>
                <a href="?page=appointments-logs" class="button button-secondary">
                    <?php _e('Clear Filters', 'appointments-booking'); ?>
                </a>
                <button type="submit" name="export" value="csv" class="button">
                    <?php _e('Export to CSV', 'appointments-booking'); ?>
                </button>
                <button type="button" id="clear-logs" class="button button-danger">
                    <?php _e('Clear All Logs', 'appointments-booking'); ?>
                </button>
            </div>
        </form>
    </div>
    
    <!-- Logs Table -->
    <div class="appointments-card">
        <h3><?php _e('Log Entries', 'appointments-booking'); ?></h3>
        
        <?php if ($logs): ?>
            <div class="logs-table-container">
                <table class="wp-list-table widefat fixed striped logs-table">
                    <thead>
                        <tr>
                            <th><?php _e('ID', 'appointments-booking'); ?></th>
                            <th><?php _e('Type', 'appointments-booking'); ?></th>
                            <th><?php _e('Level', 'appointments-booking'); ?></th>
                            <th><?php _e('Message', 'appointments-booking'); ?></th>
                            <th><?php _e('Booking', 'appointments-booking'); ?></th>
                            <th><?php _e('User', 'appointments-booking'); ?></th>
                            <th><?php _e('IP', 'appointments-booking'); ?></th>
                            <th><?php _e('Date', 'appointments-booking'); ?></th>
                            <th><?php _e('Actions', 'appointments-booking'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr class="log-row log-level-<?php echo $log->level; ?>">
                                <td><?php echo $log->id; ?></td>
                                <td>
                                    <span class="log-type-badge log-type-<?php echo $log->type; ?>">
                                        <?php echo ucfirst($log->type); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="log-level-badge log-level-<?php echo $log->level; ?>">
                                        <?php echo ucfirst($log->level); ?>
                                    </span>
                                </td>
                                <td class="log-message">
                                    <div class="message-preview">
                                        <?php echo esc_html($log->message); ?>
                                    </div>
                                    <?php if (!empty($log->data)): ?>
                                        <div class="log-data" style="display: none;">
                                            <pre><code><?php echo json_encode($log->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE); ?></code></pre>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($log->booking_id): ?>
                                        <a href="<?php echo admin_url('admin.php?page=appointments-bookings&action=edit&id=' . $log->booking_id); ?>">
                                            #<?php echo $log->booking_id; ?>
                                        </a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($log->user_id): ?>
                                        <?php echo get_userdata($log->user_id)->display_name; ?>
                                    <?php else: ?>
                                        <?php _e('Guest', 'appointments-booking'); ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <code><?php echo $log->ip; ?></code>
                                </td>
                                <td>
                                    <?php echo date_i18n('Y-m-d H:i:s', strtotime($log->created_at)); ?>
                                </td>
                                <td>
                                    <div class="row-actions">
                                        <?php if (!empty($log->data)): ?>
                                            <a href="#" class="view-log-data" data-log-id="<?php echo $log->id; ?>">
                                                <?php _e('View Data', 'appointments-booking'); ?>
                                            </a> |
                                        <?php endif; ?>
                                        <a href="#" class="delete-log" data-log-id="<?php echo $log->id; ?>" style="color: #a00;">
                                            <?php _e('Delete', 'appointments-booking'); ?>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <div class="tablenav">
                <div class="tablenav-pages">
                    <?php
                    // Simple pagination - in real implementation, calculate total pages
                    if ($page > 1) {
                        echo '<a class="prev-page button" href="' . add_query_arg('paged', $page - 1) . '">‹</a>';
                    }
                    
                    echo '<span class="paging-input">';
                    printf(__('Page %d', 'appointments-booking'), $page);
                    echo '</span>';
                    
                    if (count($logs) === 50) {
                        echo '<a class="next-page button" href="' . add_query_arg('paged', $page + 1) . '">›</a>';
                    }
                    ?>
                </div>
            </div>
            
        <?php else: ?>
            <p><?php _e('No logs found matching your criteria.', 'appointments-booking'); ?></p>
        <?php endif; ?>
    </div>
</div>

<!-- Log Data Modal -->
<div id="log-data-modal" class="appointments-modal" style="display: none;">
    <div class="appointments-modal-content" style="max-width: 800px;">
        <div class="appointments-modal-header">
            <h3><?php _e('Log Data', 'appointments-booking'); ?></h3>
            <button type="button" class="modal-close">&times;</button>
        </div>
        <div class="appointments-modal-body">
            <pre id="log-data-content"><code></code></pre>
        </div>
    </div>
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // View log data
    $('.view-log-data').on('click', function(e) {
        e.preventDefault();
        var logId = $(this).data('log-id');
        var logData = $(this).closest('tr').find('.log-data pre code').html();
        
        $('#log-data-content code').html(logData);
        $('#log-data-modal').show();
    });
    
    // Delete log
    $('.delete-log').on('click', function(e) {
        e.preventDefault();
        
        if (!confirm('<?php _e('Are you sure you want to delete this log entry?', 'appointments-booking'); ?>')) {
            return;
        }
        
        var logId = $(this).data('log-id');
        var $row = $(this).closest('tr');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'appointments_delete_log',
                log_id: logId,
                nonce: '<?php echo wp_create_nonce('appointments_admin_nonce'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    $row.fadeOut(300, function() {
                        $(this).remove();
                    });
                } else {
                    alert('Failed to delete log: ' + response.data.message);
                }
            }
        });
    });
    
    // Clear all logs
    $('#clear-logs').on('click', function() {
        if (!confirm('<?php _e('Are you sure you want to clear ALL logs? This action cannot be undone.', 'appointments-booking'); ?>')) {
            return;
        }
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'appointments_clear_logs',
                nonce: '<?php echo wp_create_nonce('appointments_admin_nonce'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert('Failed to clear logs: ' + response.data.message);
                }
            }
        });
    });
    
    // Close modal
    $('.modal-close').on('click', function() {
        $('#log-data-modal').hide();
    });
    
    $('#log-data-modal').on('click', function(e) {
        if (e.target === this) {
            $(this).hide();
        }
    });
});
</script>