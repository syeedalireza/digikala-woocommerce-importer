<?php
/**
 * Admin Dashboard Page
 */

if (!defined('ABSPATH')) {
    exit;
}

// Get import statistics
$importer = new DPS_WooCommerce_Importer();
$stats = $importer->get_import_stats();

// Get recent import logs
global $wpdb;
$table_name = $wpdb->prefix . 'dps_scraping_logs';
$recent_logs = $wpdb->get_results("
    SELECT * FROM $table_name 
    ORDER BY created_at DESC 
    LIMIT 10
");
?>

<div class="wrap">
    <h1>Digikala Product Scraper Dashboard</h1>
    
    <div class="dps-dashboard">
        <!-- Statistics Cards -->
        <div class="dps-stats-grid">
            <div class="dps-stat-card">
                <h3>Total Imports</h3>
                <div class="dps-stat-number"><?php echo esc_html($stats->total_imports ?? 0); ?></div>
            </div>
            
            <div class="dps-stat-card">
                <h3>Successful Imports</h3>
                <div class="dps-stat-number dps-success"><?php echo esc_html($stats->successful_imports ?? 0); ?></div>
            </div>
            
            <div class="dps-stat-card">
                <h3>Failed Imports</h3>
                <div class="dps-stat-number dps-error"><?php echo esc_html($stats->failed_imports ?? 0); ?></div>
            </div>
            
            <div class="dps-stat-card">
                <h3>Products Imported</h3>
                <div class="dps-stat-number"><?php echo esc_html($stats->total_products_imported ?? 0); ?></div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="dps-quick-actions">
            <h2>Quick Actions</h2>
            <div class="dps-action-buttons">
                <a href="<?php echo admin_url('admin.php?page=dps-scrape'); ?>" class="button button-primary button-hero">
                    <span class="dashicons dashicons-download"></span>
                    Start New Import
                </a>
                
                <a href="<?php echo admin_url('admin.php?page=dps-settings'); ?>" class="button button-secondary button-hero">
                    <span class="dashicons dashicons-admin-settings"></span>
                    Plugin Settings
                </a>
                
                <a href="<?php echo admin_url('admin.php?page=dps-history'); ?>" class="button button-secondary button-hero">
                    <span class="dashicons dashicons-list-view"></span>
                    Import History
                </a>
            </div>
        </div>
        
        <!-- Recent Activity -->
        <div class="dps-recent-activity">
            <h2>Recent Import Activity</h2>
            
            <?php if (!empty($recent_logs)) : ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>URL</th>
                            <th>Status</th>
                            <th>Products Found</th>
                            <th>Products Imported</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_logs as $log) : ?>
                            <tr>
                                <td><?php echo esc_html(date('Y-m-d H:i:s', strtotime($log->created_at))); ?></td>
                                <td>
                                    <a href="<?php echo esc_url($log->url); ?>" target="_blank" title="<?php echo esc_attr($log->url); ?>">
                                        <?php echo esc_html(wp_trim_words($log->url, 10)); ?>
                                    </a>
                                </td>
                                <td>
                                    <span class="dps-status dps-status-<?php echo esc_attr($log->status); ?>">
                                        <?php echo esc_html(ucfirst($log->status)); ?>
                                    </span>
                                </td>
                                <td><?php echo esc_html($log->products_found); ?></td>
                                <td><?php echo esc_html($log->products_imported); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else : ?>
                <p>No import activity yet. Start your first import to see activity here.</p>
            <?php endif; ?>
        </div>
        
        <!-- Plugin Information -->
        <div class="dps-plugin-info">
            <h2>Plugin Information</h2>
            <div class="dps-info-grid">
                <div class="dps-info-item">
                    <strong>Version:</strong> <?php echo esc_html(DPS_VERSION); ?>
                </div>
                <div class="dps-info-item">
                    <strong>WooCommerce:</strong> 
                    <?php if (class_exists('WooCommerce')) : ?>
                        <span class="dps-success">Active</span>
                    <?php else : ?>
                        <span class="dps-error">Not Active</span>
                    <?php endif; ?>
                </div>
                <div class="dps-info-item">
                    <strong>PHP Version:</strong> <?php echo esc_html(PHP_VERSION); ?>
                </div>
                <div class="dps-info-item">
                    <strong>WordPress Version:</strong> <?php echo esc_html(get_bloginfo('version')); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.dps-dashboard {
    margin-top: 20px;
}

.dps-stats-grid {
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

.dps-quick-actions {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    padding: 20px;
    margin-bottom: 30px;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
}

.dps-action-buttons {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
    margin-top: 15px;
}

.dps-action-buttons .button {
    display: flex;
    align-items: center;
    gap: 8px;
}

.dps-recent-activity {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    padding: 20px;
    margin-bottom: 30px;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
}

.dps-plugin-info {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    padding: 20px;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
}

.dps-info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-top: 15px;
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

.dps-success {
    color: #46b450;
}

.dps-error {
    color: #dc3232;
}

@media (max-width: 768px) {
    .dps-stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .dps-action-buttons {
        flex-direction: column;
    }
    
    .dps-action-buttons .button {
        justify-content: center;
    }
    
    .dps-info-grid {
        grid-template-columns: 1fr;
    }
}
</style>
