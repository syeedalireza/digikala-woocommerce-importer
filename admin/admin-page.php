<?php
/**
 * Admin Page Handler for Digikala Product Scraper
 *
 * @package DigikalaProductScraper
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Admin Page Handler Class
 */
class DPS_Admin_Page {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('admin_init', array($this, 'admin_init'));
    }
    
    /**
     * Admin initialization
     */
    public function admin_init() {
        // Ensure we're in the admin area
        if (!is_admin()) {
            return;
        }
        
        // Check if current user can manage options
        if (!current_user_can('manage_options')) {
            return;
        }
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            __('Digikala Scraper', 'digikala-product-scraper'),
            __('Digikala Scraper', 'digikala-product-scraper'),
            'manage_options',
            'digikala-product-scraper',
            array($this, 'admin_page'),
            'dashicons-download',
            30
        );
        
        add_submenu_page(
            'digikala-product-scraper',
            __('Dashboard', 'digikala-product-scraper'),
            __('Dashboard', 'digikala-product-scraper'),
            'manage_options',
            'digikala-product-scraper',
            array($this, 'admin_page')
        );
        
        add_submenu_page(
            'digikala-product-scraper',
            __('Scrape Products', 'digikala-product-scraper'),
            __('Scrape Products', 'digikala-product-scraper'),
            'manage_options',
            'dps-scrape',
            array($this, 'scrape_page')
        );
        
        add_submenu_page(
            'digikala-product-scraper',
            __('Settings', 'digikala-product-scraper'),
            __('Settings', 'digikala-product-scraper'),
            'manage_options',
            'dps-settings',
            array($this, 'settings_page')
        );
        
        add_submenu_page(
            'digikala-product-scraper',
            __('History', 'digikala-product-scraper'),
            __('History', 'digikala-product-scraper'),
            'manage_options',
            'dps-history',
            array($this, 'history_page')
        );
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'digikala-product-scraper') === false && 
            strpos($hook, 'dps-') === false) {
            return;
        }
        
        wp_enqueue_script('jquery');
        wp_enqueue_script('jquery-ui-progressbar');
        wp_enqueue_style('jquery-ui', 'https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css');
        
        wp_enqueue_script(
            'dps-admin-js',
            DPS_PLUGIN_URL . 'admin/js/admin.js',
            array('jquery', 'jquery-ui-progressbar'),
            DPS_VERSION,
            true
        );
        
        wp_enqueue_style(
            'dps-admin-css',
            DPS_PLUGIN_URL . 'admin/css/admin.css',
            array(),
            DPS_VERSION
        );
        
        wp_localize_script('dps-admin-js', 'dps_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('dps_nonce'),
            'strings' => array(
                'scraping_started' => __('Scraping started...', 'digikala-product-scraper'),
                'scraping_completed' => __('Scraping completed!', 'digikala-product-scraper'),
                'scraping_failed' => __('Scraping failed!', 'digikala-product-scraper'),
                'testing_connection' => __('Testing connection...', 'digikala-product-scraper'),
                'connection_success' => __('Connection successful!', 'digikala-product-scraper'),
                'connection_failed' => __('Connection failed!', 'digikala-product-scraper'),
                'confirm_reset' => __('Are you sure you want to reset all statistics?', 'digikala-product-scraper'),
                'confirm_cleanup' => __('Are you sure you want to clean up old logs?', 'digikala-product-scraper')
            )
        ));
    }
    
    /**
     * Main admin page
     */
    public function admin_page() {
        include_once DPS_PLUGIN_PATH . 'admin/dashboard.php';
    }
    
    /**
     * Scrape page
     */
    public function scrape_page() {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.'));
        }
        include_once DPS_PLUGIN_PATH . 'admin/scrape.php';
    }
    
    /**
     * Settings page
     */
    public function settings_page() {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.'));
        }
        include_once DPS_PLUGIN_PATH . 'admin/settings.php';
    }
    
    /**
     * History page
     */
    public function history_page() {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.'));
        }
        include_once DPS_PLUGIN_PATH . 'admin/history.php';
    }
}

// Initialize admin page
new DPS_Admin_Page();
