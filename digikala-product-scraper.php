<?php
/**
 * Plugin Name: Digikala Product Scraper
 * Plugin URI: https://ariacoder.ir
 * Description: Extract product information from Digikala product listing pages and import them into WooCommerce
 * Version: 1.6.0
 * Author: Alireza Aminzadeh
 * Author URI: https://ariacoder.ir
 * License: GPL v2 or later
 * Text Domain: digikala-product-scraper
 * Requires PHP: 7.4
 * Requires at least: 5.0
 * Domain Path: /languages
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('DPS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('DPS_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('DPS_VERSION', '1.6.0');

// Check if WooCommerce is active
if (!in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
    add_action('admin_notices', function() {
        echo '<div class="notice notice-error"><p>Digikala Product Scraper requires WooCommerce to be installed and activated.</p></div>';
    });
    return;
}

// Main plugin class
class DigikalaProductScraper {
    
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('wp_ajax_dps_scrape_digikala', array($this, 'ajax_scrape_digikala'));
        add_action('wp_ajax_dps_get_scraping_progress', array($this, 'ajax_get_progress'));
        add_action('wp_ajax_dps_test_connection', array($this, 'ajax_test_connection'));
        add_action('wp_ajax_dps_reset_statistics', array($this, 'ajax_reset_statistics'));
        add_action('wp_ajax_dps_cleanup_logs', array($this, 'ajax_cleanup_logs'));
        add_action('wp_ajax_dps_save_settings', array($this, 'ajax_save_settings'));
        add_action('wp_ajax_dps_bulk_action', array($this, 'ajax_bulk_action'));
        
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    public function init() {
        load_plugin_textdomain('digikala-product-scraper', false, dirname(plugin_basename(__FILE__)) . '/languages/');
        
        // Include required files
        $this->include_files();
    }
    
    private function include_files() {
        require_once DPS_PLUGIN_PATH . 'includes/class-digikala-scraper.php';
        require_once DPS_PLUGIN_PATH . 'includes/class-woocommerce-importer.php';
        require_once DPS_PLUGIN_PATH . 'admin/admin-page.php';
    }
    
    public function ajax_scrape_digikala() {
        check_ajax_referer('dps_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        
        $url = sanitize_url($_POST['url']);
        $category_id = intval($_POST['category_id']);
        $max_pages = intval($_POST['max_pages']);
        $delay = intval($_POST['delay']);
        
        if (empty($url)) {
            wp_send_json_error('URL is required');
        }
        
        $scraper = new DPS_Digikala_Scraper();
        $result = $scraper->scrape_digikala_listing($url, $category_id, $max_pages, $delay);
        
        wp_send_json($result);
    }
    
    public function ajax_get_progress() {
        check_ajax_referer('dps_nonce', 'nonce');
        
        $progress = get_transient('dps_scraping_progress');
        wp_send_json($progress ?: array('status' => 'idle', 'progress' => 0));
    }
    
    public function ajax_test_connection() {
        check_ajax_referer('dps_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        
        $url = sanitize_url($_POST['url']);
        
        if (empty($url)) {
            wp_send_json_error('URL is required');
        }
        
        $scraper = new DPS_Digikala_Scraper();
        $result = $scraper->test_connection($url);
        
        wp_send_json($result);
    }
    
    public function ajax_reset_statistics() {
        check_ajax_referer('dps_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        
        // Reset all statistics
        delete_option('dps_total_products_imported');
        delete_option('dps_total_products_updated');
        delete_option('dps_total_errors');
        
        // Clear logs table
        global $wpdb;
        $table_name = $wpdb->prefix . 'dps_scraping_logs';
        $wpdb->query("TRUNCATE TABLE $table_name");
        
        wp_send_json_success('Statistics reset successfully');
    }
    
    public function ajax_cleanup_logs() {
        check_ajax_referer('dps_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        
        // Clean up old logs (older than 30 days)
        global $wpdb;
        $table_name = $wpdb->prefix . 'dps_scraping_logs';
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM $table_name WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
                30
            )
        );
        
        wp_send_json_success('Old logs cleaned up successfully');
    }
    
    public function ajax_save_settings() {
        check_ajax_referer('dps_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        
        parse_str($_POST['formData'], $form_data);
        
        // Save settings
        if (isset($form_data['dps_scraping_delay'])) {
            update_option('dps_scraping_delay', intval($form_data['dps_scraping_delay']));
        }
        if (isset($form_data['dps_user_agent'])) {
            update_option('dps_user_agent', sanitize_text_field($form_data['dps_user_agent']));
        }
        if (isset($form_data['dps_max_pages_per_listing'])) {
            update_option('dps_max_pages_per_listing', intval($form_data['dps_max_pages_per_listing']));
        }
        if (isset($form_data['dps_auto_create_categories'])) {
            update_option('dps_auto_create_categories', isset($form_data['dps_auto_create_categories']));
        }
        if (isset($form_data['dps_import_images'])) {
            update_option('dps_import_images', isset($form_data['dps_import_images']));
        }
        if (isset($form_data['dps_import_descriptions'])) {
            update_option('dps_import_descriptions', isset($form_data['dps_import_descriptions']));
        }
        if (isset($form_data['dps_import_attributes'])) {
            update_option('dps_import_attributes', isset($form_data['dps_import_attributes']));
        }
        
        wp_send_json_success('Settings saved successfully');
    }
    
    public function ajax_bulk_action() {
        check_ajax_referer('dps_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        
        $action = sanitize_text_field($_POST['bulk_action']);
        $item_ids = array_map('intval', $_POST['item_ids']);
        
        if (empty($item_ids)) {
            wp_send_json_error('No items selected');
        }
        
        switch ($action) {
            case 'delete':
                global $wpdb;
                $table_name = $wpdb->prefix . 'dps_scraping_logs';
                $wpdb->query(
                    "DELETE FROM $table_name WHERE id IN (" . implode(',', $item_ids) . ")"
                );
                wp_send_json_success('Selected items deleted successfully');
                break;
                
            default:
                wp_send_json_error('Invalid action');
        }
    }
    
    public function activate() {
        // Create database table for scraping logs
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'dps_scraping_logs';
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            url varchar(500) NOT NULL,
            status varchar(50) NOT NULL,
            products_found int NOT NULL DEFAULT 0,
            products_imported int NOT NULL DEFAULT 0,
            error_message text,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
        
        // Set default options
        add_option('dps_scraping_delay', 3);
        add_option('dps_user_agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36');
        add_option('dps_max_pages_per_listing', 5);
        add_option('dps_auto_create_categories', true);
        add_option('dps_import_images', true);
        add_option('dps_import_descriptions', true);
        add_option('dps_import_attributes', true);
    }
    
    public function deactivate() {
        // Clean up transients
        delete_transient('dps_scraping_progress');
    }
}

// Initialize the plugin
new DigikalaProductScraper();
