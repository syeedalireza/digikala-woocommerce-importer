<?php
/**
 * Settings Page
 */

if (!defined('ABSPATH')) {
    exit;
}

// Handle form submission
if (isset($_POST['dps_save_settings']) && check_admin_referer('dps_settings_nonce', 'dps_settings_nonce')) {
    
    // Update settings
    update_option('dps_scraping_delay', intval($_POST['dps_scraping_delay']));
    update_option('dps_user_agent', sanitize_text_field($_POST['dps_user_agent']));
    update_option('dps_max_pages_per_listing', intval($_POST['dps_max_pages_per_listing']));
    update_option('dps_auto_create_categories', isset($_POST['dps_auto_create_categories']));
    update_option('dps_import_images', isset($_POST['dps_import_images']));
    update_option('dps_import_descriptions', isset($_POST['dps_import_descriptions']));
    update_option('dps_import_attributes', isset($_POST['dps_import_attributes']));
    
    // Show success message
    echo '<div class="notice notice-success"><p>Settings saved successfully!</p></div>';
}

// Get current settings
$scraping_delay = get_option('dps_scraping_delay', 3);
$user_agent = get_option('dps_user_agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36');
$max_pages = get_option('dps_max_pages_per_listing', 5);
$auto_create_categories = get_option('dps_auto_create_categories', true);
$import_images = get_option('dps_import_images', true);
$import_descriptions = get_option('dps_import_descriptions', true);
$import_attributes = get_option('dps_import_attributes', true);

// Get import statistics
$importer = new DPS_WooCommerce_Importer();
$stats = $importer->get_import_stats();
?>

<div class="wrap">
    <h1>Digikala Product Scraper Settings</h1>
    
    <div class="dps-settings-container">
        <!-- Settings Form -->
        <div class="dps-settings-form">
            <h2>Plugin Configuration</h2>
            
            <form method="post" action="">
                <?php wp_nonce_field('dps_settings_nonce', 'dps_settings_nonce'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="dps_scraping_delay">Default Scraping Delay</label>
                        </th>
                        <td>
                            <input type="number" id="dps_scraping_delay" name="dps_scraping_delay" 
                                   value="<?php echo esc_attr($scraping_delay); ?>" min="1" max="10">
                            <p class="description">
                                Default delay between scraping requests in seconds (1-10). 
                                Higher values are more respectful to servers but slower.
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="dps_user_agent">User Agent String</label>
                        </th>
                        <td>
                            <input type="text" id="dps_user_agent" name="dps_user_agent" 
                                   value="<?php echo esc_attr($user_agent); ?>" class="regular-text">
                            <p class="description">
                                User agent string to use when making HTTP requests. 
                                This helps identify your scraper to web servers.
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="dps_max_pages_per_listing">Default Max Pages</label>
                        </th>
                        <td>
                            <input type="number" id="dps_max_pages_per_listing" name="dps_max_pages_per_listing" 
                                   value="<?php echo esc_attr($max_pages); ?>" min="1" max="20">
                            <p class="description">
                                Default maximum number of pages to scrape per listing (1-20).
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">Import Options</th>
                        <td>
                            <fieldset>
                                <label>
                                    <input type="checkbox" name="dps_auto_create_categories" 
                                           value="1" <?php checked($auto_create_categories); ?>>
                                    Automatically create WooCommerce categories from Digikala URLs
                                </label>
                                <br>
                                <label>
                                    <input type="checkbox" name="dps_import_images" 
                                           value="1" <?php checked($import_images); ?>>
                                    Import product images from Digikala
                                </label>
                                <br>
                                <label>
                                    <input type="checkbox" name="dps_import_descriptions" 
                                           value="1" <?php checked($import_descriptions); ?>>
                                    Generate product descriptions from scraped data
                                </label>
                                <br>
                                <label>
                                    <input type="checkbox" name="dps_import_attributes" 
                                           value="1" <?php checked($import_attributes); ?>>
                                    Import product attributes (brand, rating, etc.)
                                </label>
                            </fieldset>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <input type="submit" name="dps_save_settings" class="button button-primary" value="Save Settings">
                </p>
            </form>
        </div>
        
        <!-- Statistics Section -->
        <div class="dps-stats-section">
            <h2>Import Statistics</h2>
            
            <div class="dps-stats-grid">
                <div class="dps-stat-item">
                    <span class="dps-stat-label">Total Imports</span>
                    <span class="dps-stat-value"><?php echo esc_html($stats->total_imports ?? 0); ?></span>
                </div>
                
                <div class="dps-stat-item">
                    <span class="dps-stat-label">Successful</span>
                    <span class="dps-stat-value dps-success"><?php echo esc_html($stats->successful_imports ?? 0); ?></span>
                </div>
                
                <div class="dps-stat-item">
                    <span class="dps-stat-label">Failed</span>
                    <span class="dps-stat-value dps-error"><?php echo esc_html($stats->failed_imports ?? 0); ?></span>
                </div>
                
                <div class="dps-stat-item">
                    <span class="dps-stat-label">Products Found</span>
                    <span class="dps-stat-value"><?php echo esc_html($stats->total_products_found ?? 0); ?></span>
                </div>
                
                <div class="dps-stat-item">
                    <span class="dps-stat-label">Products Imported</span>
                    <span class="dps-stat-value"><?php echo esc_html($stats->total_products_imported ?? 0); ?></span>
                </div>
            </div>
            
            <div class="dps-stats-actions">
                <button type="button" id="dps-cleanup-logs" class="button button-secondary">
                    <span class="dashicons dashicons-trash"></span>
                    Clean Up Old Logs
                </button>
                
                <button type="button" id="dps-reset-stats" class="button button-secondary">
                    <span class="dashicons dashicons-update"></span>
                    Reset Statistics
                </button>
            </div>
        </div>
        
        <!-- System Information -->
        <div class="dps-system-info">
            <h2>System Information</h2>
            
            <table class="form-table">
                <tr>
                    <th scope="row">Plugin Version</th>
                    <td><?php echo esc_html(DPS_VERSION); ?></td>
                </tr>
                
                <tr>
                    <th scope="row">WordPress Version</th>
                    <td><?php echo esc_html(get_bloginfo('version')); ?></td>
                </tr>
                
                <tr>
                    <th scope="row">PHP Version</th>
                    <td><?php echo esc_html(PHP_VERSION); ?></td>
                </tr>
                
                <tr>
                    <th scope="row">WooCommerce</th>
                    <td>
                        <?php if (class_exists('WooCommerce')) : ?>
                            <span class="dps-success">Active (<?php echo esc_html(WC()->version); ?>)</span>
                        <?php else : ?>
                            <span class="dps-error">Not Active</span>
                        <?php endif; ?>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">Memory Limit</th>
                    <td><?php echo esc_html(WP_MEMORY_LIMIT); ?></td>
                </tr>
                
                <tr>
                    <th scope="row">Max Execution Time</th>
                    <td><?php echo esc_html(ini_get('max_execution_time')); ?> seconds</td>
                </tr>
                
                <tr>
                    <th scope="row">cURL Support</th>
                    <td>
                        <?php if (function_exists('curl_init')) : ?>
                            <span class="dps-success">Available</span>
                        <?php else : ?>
                            <span class="dps-error">Not Available</span>
                        <?php endif; ?>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">DOMDocument Support</th>
                    <td>
                        <?php if (class_exists('DOMDocument')) : ?>
                            <span class="dps-success">Available</span>
                        <?php else : ?>
                            <span class="dps-error">Not Available</span>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
        </div>
        
        <!-- Help Section -->
        <div class="dps-help-section">
            <h2>Settings Help</h2>
            
            <div class="dps-help-content">
                <h3>Scraping Delay</h3>
                <p>
                    This setting controls how long to wait between requests to Digikala. 
                    Higher values are more respectful to their servers but will make imports slower. 
                    We recommend starting with 3-5 seconds.
                </p>
                
                <h3>User Agent</h3>
                <p>
                    The user agent string identifies your scraper to web servers. 
                    Using a realistic browser user agent can help avoid being blocked.
                </p>
                
                <h3>Max Pages</h3>
                <p>
                    This limits how many pages will be scraped from a single listing. 
                    Digikala typically shows 20-40 products per page, so 5 pages could import 100-200 products.
                </p>
                
                <h3>Import Options</h3>
                <ul>
                    <li><strong>Auto-create categories:</strong> Automatically creates WooCommerce categories based on Digikala URLs</li>
                    <li><strong>Import images:</strong> Downloads and imports product images from Digikala</li>
                    <li><strong>Import descriptions:</strong> Generates product descriptions from scraped data</li>
                    <li><strong>Import attributes:</strong> Creates product attributes for brand, rating, etc.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<style>
.dps-settings-container {
    margin-top: 20px;
}

.dps-settings-form,
.dps-stats-section,
.dps-system-info,
.dps-help-section {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    padding: 20px;
    margin-bottom: 30px;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
}

.dps-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
    margin: 20px 0;
}

.dps-stat-item {
    background: #f9f9f9;
    padding: 15px;
    border-radius: 4px;
    text-align: center;
}

.dps-stat-label {
    display: block;
    font-size: 12px;
    color: #666;
    margin-bottom: 5px;
    text-transform: uppercase;
}

.dps-stat-value {
    display: block;
    font-size: 24px;
    font-weight: bold;
    color: #0073aa;
}

.dps-stat-value.dps-success {
    color: #46b450;
}

.dps-stat-value.dps-error {
    color: #dc3232;
}

.dps-stats-actions {
    display: flex;
    gap: 15px;
    justify-content: center;
    margin-top: 20px;
}

.dps-help-content h3 {
    margin-top: 20px;
    margin-bottom: 10px;
    color: #23282d;
}

.dps-help-content ul {
    margin-left: 20px;
}

.dps-help-content li {
    margin-bottom: 8px;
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
    
    .dps-stats-actions {
        flex-direction: column;
        align-items: stretch;
    }
}
</style>

<script>
jQuery(document).ready(function($) {
    // Clean up old logs
    $('#dps-cleanup-logs').on('click', function() {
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
    
    // Reset statistics
    $('#dps-reset-stats').on('click', function() {
        if (confirm('This will reset all import statistics. This action cannot be undone. Continue?')) {
            const button = $(this);
            const originalText = button.html();
            
            button.prop('disabled', true).html('<span class="dashicons dashicons-update"></span> Resetting...');
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'dps_reset_stats',
                    nonce: '<?php echo wp_create_nonce('dps_reset_nonce'); ?>'
                },
                success: function(response) {
                    if (response.success) {
                        alert('Statistics reset successfully!');
                        location.reload();
                    } else {
                        alert('Reset failed: ' + response.message);
                    }
                },
                error: function() {
                    alert('Reset failed due to a server error.');
                },
                complete: function() {
                    button.prop('disabled', false).html(originalText);
                }
            });
        }
    });
});
</script>
