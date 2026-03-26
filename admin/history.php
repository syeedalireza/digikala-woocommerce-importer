<?php
/**
 * Import History Page
 */

if (!defined('ABSPATH')) {
    exit;
}

// Handle bulk actions
if (isset($_POST['dps_bulk_action']) && check_admin_referer('dps_bulk_action_nonce', 'dps_bulk_action_nonce')) {
    $action = sanitize_text_field($_POST['dps_bulk_action']);
    $selected_logs = isset($_POST['dps_log_ids']) ? array_map('intval', $_POST['dps_log_ids']) : array();
    
    if (!empty($selected_logs)) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'dps_scraping_logs';
        
        switch ($action) {
            case 'delete':
                $deleted = $wpdb->query("DELETE FROM $table_name WHERE id IN (" . implode(',', $selected_logs) . ")");
                if ($deleted !== false) {
                    echo '<div class="notice notice-success"><p>' . $deleted . ' import logs deleted successfully.</p></div>';
                }
                break;
                
            case 'export':
                // Export selected logs to CSV
                $this->export_logs_to_csv($selected_logs);
                break;
        }
    }
}

// Pagination
$per_page = 20;
$current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
$offset = ($current_page - 1) * $per_page;

// Get total count
global $wpdb;
$table_name = $wpdb->prefix . 'dps_scraping_logs';
$total_logs = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
$total_pages = ceil($total_logs / $per_page);

// Get logs for current page
$logs = $wpdb->get_results($wpdb->prepare("
    SELECT * FROM $table_name 
    ORDER BY created_at DESC 
    LIMIT %d OFFSET %d
", $per_page, $offset));

// Get import statistics
$importer = new DPS_WooCommerce_Importer();
$stats = $importer->get_import_stats();
?>

<div class="wrap">
    <h1>Import History</h1>
    
    <div class="dps-history-container">
        <!-- Statistics Summary -->
        <div class="dps-stats-summary">
            <div class="dps-stat-card">
                <h3>Total Imports</h3>
                <div class="dps-stat-number"><?php echo esc_html($stats->total_imports ?? 0); ?></div>
            </div>
            
            <div class="dps-stat-card">
                <h3>Successful</h3>
                <div class="dps-stat-number dps-success"><?php echo esc_html($stats->successful_imports ?? 0); ?></div>
            </div>
            
            <div class="dps-stat-card">
                <h3>Failed</h3>
                <div class="dps-stat-number dps-error"><?php echo esc_html($stats->failed_imports ?? 0); ?></div>
            </div>
            
            <div class="dps-stat-card">
                <h3>Products Imported</h3>
                <div class="dps-stat-number"><?php echo esc_html($stats->total_products_imported ?? 0); ?></div>
            </div>
        </div>
        
        <!-- Import Logs Table -->
        <div class="dps-logs-table">
            <div class="dps-table-header">
                <h2>Import Logs</h2>
                
                <div class="dps-table-actions">
                    <button type="button" id="dps-export-all" class="button button-secondary">
                        <span class="dashicons dashicons-download"></span>
                        Export All
                    </button>
                    
                    <button type="button" id="dps-cleanup-old" class="button button-secondary">
                        <span class="dashicons dashicons-trash"></span>
                        Clean Up Old
                    </button>
                </div>
            </div>
            
            <?php if (!empty($logs)) : ?>
                <form method="post" action="">
                    <?php wp_nonce_field('dps_bulk_action_nonce', 'dps_bulk_action_nonce'); ?>
                    
                    <div class="dps-bulk-actions">
                        <select name="dps_bulk_action">
                            <option value="">Bulk Actions</option>
                            <option value="delete">Delete Selected</option>
                            <option value="export">Export Selected</option>
                        </select>
                        <input type="submit" class="button button-secondary" value="Apply">
                    </div>
                    
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <td class="manage-column column-cb check-column">
                                    <input type="checkbox" id="dps-select-all">
                                </td>
                                <th>Date & Time</th>
                                <th>URL</th>
                                <th>Status</th>
                                <th>Products Found</th>
                                <th>Products Imported</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log) : ?>
                                <tr>
                                    <th scope="row" class="check-column">
                                        <input type="checkbox" name="dps_log_ids[]" value="<?php echo esc_attr($log->id); ?>">
                                    </th>
                                    <td>
                                        <?php echo esc_html(date('Y-m-d H:i:s', strtotime($log->created_at))); ?>
                                    </td>
                                    <td>
                                        <a href="<?php echo esc_url($log->url); ?>" target="_blank" title="<?php echo esc_attr($log->url); ?>">
                                            <?php echo esc_html(wp_trim_words($log->url, 8)); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <span class="dps-status dps-status-<?php echo esc_attr($log->status); ?>">
                                            <?php echo esc_html(ucfirst($log->status)); ?>
                                        </span>
                                    </td>
                                    <td><?php echo esc_html($log->products_found); ?></td>
                                    <td><?php echo esc_html($log->products_imported); ?></td>
                                    <td>
                                        <button type="button" class="button button-small dps-view-details" 
                                                data-log-id="<?php echo esc_attr($log->id); ?>">
                                            View Details
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </form>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1) : ?>
                    <div class="dps-pagination">
                        <?php
                        echo paginate_links(array(
                            'base' => add_query_arg('paged', '%#%'),
                            'format' => '',
                            'prev_text' => __('&laquo; Previous'),
                            'next_text' => __('Next &raquo;'),
                            'total' => $total_pages,
                            'current' => $current_page
                        ));
                        ?>
                    </div>
                <?php endif; ?>
                
            <?php else : ?>
                <p>No import logs found. Start your first import to see activity here.</p>
            <?php endif; ?>
        </div>
        
        <!-- Log Details Modal -->
        <div id="dps-log-modal" class="dps-modal" style="display: none;">
            <div class="dps-modal-content">
                <div class="dps-modal-header">
                    <h3>Import Log Details</h3>
                    <span class="dps-modal-close">&times;</span>
                </div>
                <div class="dps-modal-body">
                    <div id="dps-log-details">
                        <!-- Log details will be loaded here -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.dps-history-container {
    margin-top: 20px;
}

.dps-stats-summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.dps-stat-card {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    padding: 20px;
    text-align: center;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
}

.dps-stat-card h3 {
    margin: 0 0 10px 0;
    color: #23282d;
    font-size: 14px;
    font-weight: 600;
}

.dps-stat-number {
    font-size: 32px;
    font-weight: bold;
    color: #0073aa;
}

.dps-stat-number.dps-success {
    color: #46b450;
}

.dps-stat-number.dps-error {
    color: #dc3232;
}

.dps-logs-table {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    padding: 20px;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
}

.dps-table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.dps-table-actions {
    display: flex;
    gap: 10px;
}

.dps-bulk-actions {
    margin-bottom: 15px;
    display: flex;
    gap: 10px;
    align-items: center;
}

.dps-status {
    padding: 4px 8px;
    border-radius: 3px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
}

.dps-status-success {
    background: #d4edda;
    color: #155724;
}

.dps-status-error {
    background: #f8d7da;
    color: #721c24;
}

.dps-pagination {
    margin-top: 20px;
    text-align: center;
}

.dps-pagination .page-numbers {
    display: inline-block;
    padding: 8px 12px;
    margin: 0 2px;
    border: 1px solid #ddd;
    text-decoration: none;
    color: #0073aa;
}

.dps-pagination .current {
    background: #0073aa;
    color: #fff;
    border-color: #0073aa;
}

/* Modal Styles */
.dps-modal {
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
}

.dps-modal-content {
    background-color: #fff;
    margin: 5% auto;
    padding: 0;
    border-radius: 4px;
    width: 80%;
    max-width: 800px;
    max-height: 80%;
    overflow-y: auto;
}

.dps-modal-header {
    padding: 20px;
    border-bottom: 1px solid #ddd;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.dps-modal-header h3 {
    margin: 0;
}

.dps-modal-close {
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
    color: #aaa;
}

.dps-modal-close:hover {
    color: #000;
}

.dps-modal-body {
    padding: 20px;
}

@media (max-width: 768px) {
    .dps-stats-summary {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .dps-table-header {
        flex-direction: column;
        gap: 15px;
        align-items: stretch;
    }
    
    .dps-table-actions {
        justify-content: center;
    }
    
    .dps-modal-content {
        width: 95%;
        margin: 10% auto;
    }
}
</style>

<script>
jQuery(document).ready(function($) {
    // Select all checkbox
    $('#dps-select-all').on('change', function() {
        $('input[name="dps_log_ids[]"]').prop('checked', this.checked);
    });
    
    // View log details
    $('.dps-view-details').on('click', function() {
        const logId = $(this).data('log-id');
        showLogDetails(logId);
    });
    
    // Close modal
    $('.dps-modal-close').on('click', function() {
        $('#dps-log-modal').hide();
    });
    
    // Close modal when clicking outside
    $(window).on('click', function(e) {
        if ($(e.target).is('#dps-log-modal')) {
            $('#dps-log-modal').hide();
        }
    });
    
    // Export all logs
    $('#dps-export-all').on('click', function() {
        if (confirm('Export all import logs to CSV?')) {
            window.location.href = ajaxurl + '?action=dps_export_all_logs&nonce=<?php echo wp_create_nonce('dps_export_nonce'); ?>';
        }
    });
    
    // Clean up old logs
    $('#dps-cleanup-old').on('click', function() {
        if (confirm('This will delete import logs older than 30 days. Continue?')) {
            const button = $(this);
            const originalText = button.html();
            
            button.prop('disabled', true).html('<span class="dashicons dashicons-update"></span> Cleaning...');
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'dps_cleanup_logs',
                    nonce: '<?php echo wp_create_nonce('dps_cleanup_nonce'); ?>'
                },
                success: function(response) {
                    if (response.success) {
                        alert('Cleanup completed! ' + response.data + ' old logs removed.');
                        location.reload();
                    } else {
                        alert('Cleanup failed: ' + response.message);
                    }
                },
                error: function() {
                    alert('Cleanup failed due to a server error.');
                },
                complete: function() {
                    button.prop('disabled', false).html(originalText);
                }
            });
        }
    });
    
    function showLogDetails(logId) {
        const modal = $('#dps-log-modal');
        const detailsContainer = $('#dps-log-details');
        
        // Show loading
        detailsContainer.html('<p>Loading...</p>');
        modal.show();
        
        // Load log details
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'dps_get_log_details',
                nonce: '<?php echo wp_create_nonce('dps_log_details_nonce'); ?>',
                log_id: logId
            },
            success: function(response) {
                if (response.success) {
                    detailsContainer.html(response.data);
                } else {
                    detailsContainer.html('<p>Failed to load log details: ' + response.message + '</p>');
                }
            },
            error: function() {
                detailsContainer.html('<p>Failed to load log details due to a server error.</p>');
            }
        });
    }
});
</script>
