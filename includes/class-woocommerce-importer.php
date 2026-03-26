<?php
/**
 * WooCommerce Importer Class
 * 
 * Handles importing scraped products into WooCommerce
 */

if (!defined('ABSPATH')) {
    exit;
}

class DPS_WooCommerce_Importer {
    
    public function __construct() {
        // Ensure WooCommerce is loaded
        if (!class_exists('WooCommerce')) {
            throw new Exception('WooCommerce is not active');
        }
    }
    
    /**
     * Import products into WooCommerce
     */
    public function import_products($products, $category_id = 0) {
        $imported_count = 0;
        
        foreach ($products as $product_data) {
            try {
                $product_id = $this->import_single_product($product_data, $category_id);
                if ($product_id) {
                    $imported_count++;
                }
            } catch (Exception $e) {
                error_log('Failed to import product: ' . $e->getMessage());
                continue;
            }
        }
        
        return $imported_count;
    }
    
    /**
     * Import a single product
     */
    private function import_single_product($product_data, $category_id = 0) {
        // Check if product already exists by SKU
        if (!empty($product_data['sku'])) {
            $existing_product_id = wc_get_product_id_by_sku($product_data['sku']);
            if ($existing_product_id) {
                // Update existing product
                return $this->update_existing_product($existing_product_id, $product_data, $category_id);
            }
        }
        
        // Create new product
        $product = new WC_Product_Simple();
        
        // Set basic product data
        $product->set_name($product_data['title']);
        $product->set_status('publish');
        $product->set_catalog_visibility('visible');
        $product->set_description($this->generate_description($product_data));
        $product->set_short_description($this->generate_short_description($product_data));
        
        // Set pricing
        if (!empty($product_data['price'])) {
            $product->set_regular_price($product_data['price']);
            $product->set_price($product_data['price']);
        }
        
        if (!empty($product_data['regular_price']) && $product_data['regular_price'] > $product_data['price']) {
            $product->set_regular_price($product_data['regular_price']);
            $product->set_sale_price($product_data['price']);
        }
        
        // Set SKU
        if (!empty($product_data['sku'])) {
            $product->set_sku($product_data['sku']);
        }
        
        // Set category
        if ($category_id > 0) {
            $product->set_category_ids(array($category_id));
        }
        
        // Set brand as attribute if available
        if (!empty($product_data['brand'])) {
            $this->set_product_attribute($product, 'brand', $product_data['brand']);
        }
        
        // Set rating and review count
        if (!empty($product_data['rating'])) {
            $product->set_average_rating($product_data['rating']);
        }
        
        if (!empty($product_data['review_count'])) {
            $product->set_review_count($product_data['review_count']);
        }
        
        // Save product
        $product_id = $product->save();
        
        if ($product_id) {
            // Import image if available
            if (!empty($product_data['image']) && get_option('dps_import_images', true)) {
                $this->import_product_image($product_id, $product_data['image']);
            }
            
            // Set product URL as meta
            if (!empty($product_data['url'])) {
                update_post_meta($product_id, '_digikala_url', $product_data['url']);
            }
            
            // Set import timestamp
            update_post_meta($product_id, '_digikala_imported', current_time('mysql'));
            
            return $product_id;
        }
        
        return false;
    }
    
    /**
     * Update existing product
     */
    private function update_existing_product($product_id, $product_data, $category_id = 0) {
        $product = wc_get_product($product_id);
        
        if (!$product) {
            return false;
        }
        
        // Update basic information
        $product->set_name($product_data['title']);
        $product->set_description($this->generate_description($product_data));
        $product->set_short_description($this->generate_short_description($product_data));
        
        // Update pricing
        if (!empty($product_data['price'])) {
            $product->set_price($product_data['price']);
        }
        
        if (!empty($product_data['regular_price']) && $product_data['regular_price'] > $product_data['price']) {
            $product->set_regular_price($product_data['regular_price']);
            $product->set_sale_price($product_data['price']);
        }
        
        // Update category if provided
        if ($category_id > 0) {
            $current_categories = $product->get_category_ids();
            if (!in_array($category_id, $current_categories)) {
                $current_categories[] = $category_id;
                $product->set_category_ids($current_categories);
            }
        }
        
        // Update brand attribute
        if (!empty($product_data['brand'])) {
            $this->set_product_attribute($product, 'brand', $product_data['brand']);
        }
        
        // Update rating and review count
        if (!empty($product_data['rating'])) {
            $product->set_average_rating($product_data['rating']);
        }
        
        if (!empty($product_data['review_count'])) {
            $product->set_review_count($product_data['review_count']);
        }
        
        // Save product
        $product->save();
        
        // Update import timestamp
        update_post_meta($product_id, '_digikala_updated', current_time('mysql'));
        
        return $product_id;
    }
    
    /**
     * Set product attribute
     */
    private function set_product_attribute($product, $attribute_name, $attribute_value) {
        $attribute = new WC_Product_Attribute();
        $attribute->set_name($attribute_name);
        $attribute->set_options(array($attribute_value));
        $attribute->set_position(0);
        $attribute->set_visible(true);
        $attribute->set_variation(false);
        
        $attributes = $product->get_attributes();
        $attributes[] = $attribute;
        $product->set_attributes($attributes);
    }
    
    /**
     * Import product image
     */
    private function import_product_image($product_id, $image_url) {
        // Check if image already exists
        $existing_attachment = $this->get_attachment_by_url($image_url);
        if ($existing_attachment) {
            set_post_thumbnail($product_id, $existing_attachment);
            return;
        }
        
        // Download and import image
        $upload = media_sideload_image($image_url, $product_id, '', 'id');
        
        if (!is_wp_error($upload)) {
            set_post_thumbnail($product_id, $upload);
        }
    }
    
    /**
     * Get attachment by URL
     */
    private function get_attachment_by_url($url) {
        global $wpdb;
        
        $attachment = $wpdb->get_col($wpdb->prepare("SELECT ID FROM $wpdb->posts WHERE guid='%s';", $url));
        
        if (!empty($attachment)) {
            return $attachment[0];
        }
        
        return false;
    }
    
    /**
     * Generate product description
     */
    private function generate_description($product_data) {
        $description = '';
        
        if (!empty($product_data['title'])) {
            $description .= '<h2>' . esc_html($product_data['title']) . '</h2>';
        }
        
        if (!empty($product_data['brand'])) {
            $description .= '<p><strong>Brand:</strong> ' . esc_html($product_data['brand']) . '</p>';
        }
        
        if (!empty($product_data['rating'])) {
            $description .= '<p><strong>Rating:</strong> ' . esc_html($product_data['rating']) . '/5';
            if (!empty($product_data['review_count'])) {
                $description .= ' (' . esc_html($product_data['review_count']) . ' reviews)';
            }
            $description .= '</p>';
        }
        
        if (!empty($product_data['url'])) {
            $description .= '<p><strong>Source:</strong> <a href="' . esc_url($product_data['url']) . '" target="_blank">View on Digikala</a></p>';
        }
        
        return $description;
    }
    
    /**
     * Generate short description
     */
    private function generate_short_description($product_data) {
        $short_desc = '';
        
        if (!empty($product_data['brand'])) {
            $short_desc .= 'Brand: ' . esc_html($product_data['brand']);
        }
        
        if (!empty($product_data['rating'])) {
            if (!empty($short_desc)) {
                $short_desc .= ' | ';
            }
            $short_desc .= 'Rating: ' . esc_html($product_data['rating']) . '/5';
        }
        
        return $short_desc;
    }
    
    /**
     * Get WooCommerce categories for selection
     */
    public function get_categories() {
        $categories = get_terms(array(
            'taxonomy' => 'product_cat',
            'hide_empty' => false,
        ));
        
        $category_options = array(
            0 => '-- Select Category --'
        );
        
        foreach ($categories as $category) {
            $category_options[$category->term_id] = $category->name;
        }
        
        return $category_options;
    }
    
    /**
     * Create category if it doesn't exist
     */
    public function create_category($category_name, $category_slug = '') {
        if (empty($category_slug)) {
            $category_slug = sanitize_title($category_name);
        }
        
        // Check if category already exists
        $existing_term = get_term_by('slug', $category_slug, 'product_cat');
        if ($existing_term) {
            return $existing_term->term_id;
        }
        
        // Create new category
        $term = wp_insert_term($category_name, 'product_cat', array(
            'slug' => $category_slug
        ));
        
        if (!is_wp_error($term)) {
            return $term['term_id'];
        }
        
        return false;
    }
    
    /**
     * Get import statistics
     */
    public function get_import_stats() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'dps_scraping_logs';
        
        $stats = $wpdb->get_row("
            SELECT 
                COUNT(*) as total_imports,
                SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as successful_imports,
                SUM(CASE WHEN status = 'error' THEN 1 ELSE 0 END) as failed_imports,
                SUM(products_found) as total_products_found,
                SUM(products_imported) as total_products_imported
            FROM $table_name
        ");
        
        return $stats;
    }
    
    /**
     * Clean up old import logs
     */
    public function cleanup_old_logs($days = 30) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'dps_scraping_logs';
        
        $deleted = $wpdb->query($wpdb->prepare("
            DELETE FROM $table_name 
            WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)
        ", $days));
        
        return $deleted;
    }
}
