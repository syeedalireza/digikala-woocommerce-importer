<?php
/**
 * Digikala Scraper Class
 * 
 * Handles scraping product data specifically from Digikala website
 */

if (!defined('ABSPATH')) {
    exit;
}

class DPS_Digikala_Scraper {
    
    private $user_agent;
    private $delay;
    private $importer;
    private $base_url = 'https://www.digikala.com';
    
    public function __construct() {
        $this->user_agent = get_option('dps_user_agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36');
        $this->delay = get_option('dps_scraping_delay', 3);
        $this->importer = new DPS_WooCommerce_Importer();
    }
    
    /**
     * Scrape Digikala listing page for products
     */
    public function scrape_digikala_listing($url, $category_id = 0, $max_pages = 5, $delay = 3) {
        $results = array();
        $total_products = 0;
        $imported_products = 0;
        
        // Extract category from URL if not provided
        if (empty($category_id)) {
            $category_id = $this->extract_category_from_url($url);
        }
        
        // Scrape multiple pages
        for ($page = 1; $page <= $max_pages; $page++) {
            $page_url = $this->build_page_url($url, $page);
            
            // Update progress
            $progress = array(
                'status' => 'scraping',
                'current_page' => $page,
                'total_pages' => $max_pages,
                'progress' => ($page / $max_pages) * 100,
                'current_url' => $page_url
            );
            set_transient('dps_scraping_progress', $progress, 300);
            
            try {
                $products = $this->scrape_digikala_page($page_url);
                
                if (empty($products)) {
                    // No more products found, stop scraping
                    break;
                }
                
                $imported = $this->importer->import_products($products, $category_id);
                
                $total_products += count($products);
                $imported_products += $imported;
                
                $results[] = array(
                    'page' => $page,
                    'url' => $page_url,
                    'status' => 'success',
                    'products_found' => count($products),
                    'products_imported' => $imported
                );
                
                // Log to database
                $this->log_scraping_result($page_url, 'success', count($products), $imported);
                
            } catch (Exception $e) {
                $results[] = array(
                    'page' => $page,
                    'url' => $page_url,
                    'status' => 'error',
                    'message' => $e->getMessage()
                );
                
                // Log error to database
                $this->log_scraping_result($page_url, 'error', 0, 0, $e->getMessage());
            }
            
            // Delay between requests
            if ($page < $max_pages) {
                sleep($delay);
            }
        }
        
        // Final progress update
        set_transient('dps_scraping_progress', array(
            'status' => 'completed',
            'progress' => 100,
            'total_products' => $total_products,
            'imported_products' => $imported_products
        ), 300);
        
        return array(
            'success' => true,
            'results' => $results,
            'total_products' => $total_products,
            'imported_products' => $imported_products
        );
    }
    
    /**
     * Scrape a single Digikala page
     */
    private function scrape_digikala_page($url) {
        $html = $this->fetch_html($url);
        $products = array();
        
        // Parse HTML using DOMDocument
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        
        $xpath = new DOMXPath($dom);
        
        // Digikala specific selectors for product listings
        $product_selectors = array(
            '//div[contains(@class, "c-product-box")]',
            '//div[contains(@class, "product-list")]//div[contains(@class, "c-product-box")]',
            '//div[contains(@class, "c-product-list")]//div[contains(@class, "c-product-box")]',
            '//div[contains(@class, "product-item")]',
            '//div[contains(@class, "c-product")]'
        );
        
        foreach ($product_selectors as $selector) {
            $product_nodes = $xpath->query($selector);
            
            if ($product_nodes->length > 0) {
                foreach ($product_nodes as $node) {
                    $product_data = $this->extract_digikala_product_data($node, $xpath, $url);
                    if ($product_data) {
                        $products[] = $product_data;
                    }
                }
                break; // Found products with this selector
            }
        }
        
        return $products;
    }
    
    /**
     * Extract product data from Digikala product node
     */
    private function extract_digikala_product_data($node, $xpath, $base_url) {
        $product = array();
        
        // Extract title
        $title_selectors = array(
            './/h3[contains(@class, "c-product-box__title")]',
            './/h3[contains(@class, "product-title")]',
            './/a[contains(@class, "c-product-box__title")]',
            './/div[contains(@class, "c-product-box__title")]'
        );
        $product['title'] = $this->extract_text_by_selectors($node, $xpath, $title_selectors);
        
        // Extract price
        $price_selectors = array(
            './/div[contains(@class, "c-price")]//span[contains(@class, "c-price__value")]',
            './/div[contains(@class, "c-price")]//span[contains(@class, "price")]',
            './/span[contains(@class, "c-price__value")]',
            './/span[contains(@class, "price")]'
        );
        $product['price'] = $this->extract_price($node, $xpath, $price_selectors);
        
        // Extract original price (if on sale)
        $original_price_selectors = array(
            './/div[contains(@class, "c-price")]//span[contains(@class, "c-price__del")]',
            './/span[contains(@class, "c-price__del")]',
            './/span[contains(@class, "original-price")]'
        );
        $product['regular_price'] = $this->extract_price($node, $xpath, $original_price_selectors);
        
        // Extract image
        $image_selectors = array(
            './/img[contains(@class, "c-product-box__img")]',
            './/img[contains(@class, "product-image")]',
            './/img'
        );
        $product['image'] = $this->extract_image($node, $xpath, $image_selectors, $base_url);
        
        // Extract product URL
        $link_selectors = array(
            './/a[contains(@class, "c-product-box__img")]',
            './/a[contains(@class, "c-product-box__title")]',
            './/a'
        );
        $product['url'] = $this->extract_link($node, $xpath, $link_selectors, $base_url);
        
        // Extract SKU/ID
        $sku_selectors = array(
            './/div[contains(@class, "c-product-box")]/@data-product-id',
            './/div[contains(@class, "c-product-box")]/@data-id',
            './/div/@data-product-id'
        );
        $product['sku'] = $this->extract_sku($node, $xpath, $sku_selectors);
        
        // Extract brand
        $brand_selectors = array(
            './/div[contains(@class, "c-product-box__brand")]',
            './/span[contains(@class, "brand")]',
            './/div[contains(@class, "brand")]'
        );
        $product['brand'] = $this->extract_text_by_selectors($node, $xpath, $brand_selectors);
        
        // Extract rating
        $rating_selectors = array(
            './/div[contains(@class, "c-product-box__rating")]//span[contains(@class, "rating")]',
            './/span[contains(@class, "rating")]',
            './/div[contains(@class, "rating")]'
        );
        $product['rating'] = $this->extract_rating($node, $xpath, $rating_selectors);
        
        // Extract review count
        $review_selectors = array(
            './/div[contains(@class, "c-product-box__rating")]//span[contains(@class, "review-count")]',
            './/span[contains(@class, "review-count")]',
            './/span[contains(@class, "comments")]'
        );
        $product['review_count'] = $this->extract_review_count($node, $xpath, $review_selectors);
        
        // Only return if we have at least title
        if (!empty($product['title'])) {
            return $product;
        }
        
        return null;
    }
    
    /**
     * Extract text content by multiple selectors
     */
    private function extract_text_by_selectors($node, $xpath, $selectors) {
        foreach ($selectors as $selector) {
            $result = $xpath->query($selector, $node);
            if ($result->length > 0) {
                $text = trim($result->item(0)->textContent);
                if (!empty($text)) {
                    return $text;
                }
            }
        }
        return '';
    }
    
    /**
     * Extract price from node
     */
    private function extract_price($node, $xpath, $selectors) {
        foreach ($selectors as $selector) {
            $result = $xpath->query($selector, $node);
            if ($result->length > 0) {
                $text = trim($result->item(0)->textContent);
                if (!empty($text)) {
                    // Clean price text (remove currency symbols, commas, etc.)
                    $price = preg_replace('/[^\d,]/', '', $text);
                    $price = str_replace(',', '', $price);
                    if (is_numeric($price)) {
                        return floatval($price);
                    }
                }
            }
        }
        return 0;
    }
    
    /**
     * Extract image URL from node
     */
    private function extract_image($node, $xpath, $selectors, $base_url) {
        foreach ($selectors as $selector) {
            $result = $xpath->query($selector, $node);
            if ($result->length > 0) {
                $img = $result->item(0);
                $src = $img->getAttribute('src');
                if (!empty($src)) {
                    return $this->resolve_url($src, $base_url);
                }
                
                // Check for data-src (lazy loading)
                $data_src = $img->getAttribute('data-src');
                if (!empty($data_src)) {
                    return $this->resolve_url($data_src, $base_url);
                }
            }
        }
        return '';
    }
    
    /**
     * Extract link URL from node
     */
    private function extract_link($node, $xpath, $selectors, $base_url) {
        foreach ($selectors as $selector) {
            $result = $xpath->query($selector, $node);
            if ($result->length > 0) {
                $link = $result->item(0);
                $href = $link->getAttribute('href');
                if (!empty($href)) {
                    return $this->resolve_url($href, $base_url);
                }
            }
        }
        return '';
    }
    
    /**
     * Extract SKU from node
     */
    private function extract_sku($node, $xpath, $selectors) {
        foreach ($selectors as $selector) {
            $result = $xpath->query($selector, $node);
            if ($result->length > 0) {
                $value = $result->item(0)->nodeValue;
                if (!empty($value)) {
                    return trim($value);
                }
            }
        }
        return '';
    }
    
    /**
     * Extract rating from node
     */
    private function extract_rating($node, $xpath, $selectors) {
        foreach ($selectors as $selector) {
            $result = $xpath->query($selector, $node);
            if ($result->length > 0) {
                $text = trim($result->item(0)->textContent);
                if (!empty($text)) {
                    // Extract numeric rating
                    if (preg_match('/(\d+(?:\.\d+)?)/', $text, $matches)) {
                        return floatval($matches[1]);
                    }
                }
            }
        }
        return 0;
    }
    
    /**
     * Extract review count from node
     */
    private function extract_review_count($node, $xpath, $selectors) {
        foreach ($selectors as $selector) {
            $result = $xpath->query($selector, $node);
            if ($result->length > 0) {
                $text = trim($result->item(0)->textContent);
                if (!empty($text)) {
                    // Extract numeric count
                    if (preg_match('/(\d+)/', $text, $matches)) {
                        return intval($matches[1]);
                    }
                }
            }
        }
        return 0;
    }
    
    /**
     * Fetch HTML content from URL
     */
    private function fetch_html($url) {
        $args = array(
            'timeout' => 30,
            'user-agent' => $this->user_agent,
            'headers' => array(
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
                'Accept-Language' => 'en-US,en;q=0.5',
                'Accept-Encoding' => 'gzip, deflate',
                'Connection' => 'keep-alive',
                'Upgrade-Insecure-Requests' => '1',
                'Referer' => 'https://www.digikala.com/',
                'Cache-Control' => 'no-cache',
                'Pragma' => 'no-cache'
            ),
            'sslverify' => false,
            'cookies' => array()
        );
        
        $response = wp_remote_get($url, $args);
        
        if (is_wp_error($response)) {
            throw new Exception('Failed to fetch URL: ' . $response->get_error_message());
        }
        
        $body = wp_remote_retrieve_body($response);
        
        if (empty($body)) {
            throw new Exception('Empty response from URL');
        }
        
        return $body;
    }
    
    /**
     * Resolve relative URL to absolute URL
     */
    private function resolve_url($url, $base_url) {
        if (empty($url)) {
            return '';
        }
        
        // If already absolute URL
        if (filter_var($url, FILTER_VALIDATE_URL)) {
            return $url;
        }
        
        // Resolve relative URL
        return rtrim($base_url, '/') . '/' . ltrim($url, '/');
    }
    
    /**
     * Build page URL for pagination
     */
    private function build_page_url($base_url, $page) {
        if ($page <= 1) {
            return $base_url;
        }
        
        $separator = strpos($base_url, '?') !== false ? '&' : '?';
        return $base_url . $separator . 'page=' . $page;
    }
    
    /**
     * Extract category from URL
     */
    private function extract_category_from_url($url) {
        // Try to extract category from Digikala URL structure
        if (preg_match('/digikala\.com\/([^\/]+)/', $url, $matches)) {
            $category_slug = $matches[1];
            
            // Try to find existing WooCommerce category
            $term = get_term_by('slug', $category_slug, 'product_cat');
            if ($term) {
                return $term->term_id;
            }
            
            // Create new category if auto-create is enabled
            if (get_option('dps_auto_create_categories', true)) {
                $term = wp_insert_term($category_slug, 'product_cat', array(
                    'slug' => $category_slug
                ));
                
                if (!is_wp_error($term)) {
                    return $term['term_id'];
                }
            }
        }
        
        return 0;
    }
    
    /**
     * Test connection to Digikala
     */
    public function test_connection($url) {
        // First, validate URL structure
        if (!$this->is_valid_digikala_url($url)) {
            return array(
                'success' => false,
                'message' => 'Invalid Digikala URL format'
            );
        }
        
        try {
            $html = $this->fetch_html($url);
            
            // More flexible validation - check for multiple indicators
            $digikala_indicators = array(
                'digikala',
                'c-product-box',
                'product-box',
                'product-list',
                'category-page',
                'search-results',
                'product',
                'category',
                'list'
            );
            
            $found_indicators = 0;
            foreach ($digikala_indicators as $indicator) {
                if (stripos($html, $indicator) !== false) {
                    $found_indicators++;
                }
            }
            
            // Also check if it's a valid HTML page
            $is_valid_html = (strpos($html, '<html') !== false || strpos($html, '<!DOCTYPE') !== false);
            
            // Check for common blocking indicators
            $blocked_indicators = array(
                'access denied',
                'blocked',
                'forbidden',
                '403',
                'captcha',
                'robot'
            );
            
            $is_blocked = false;
            foreach ($blocked_indicators as $indicator) {
                if (stripos($html, $indicator) !== false) {
                    $is_blocked = true;
                    break;
                }
            }
            
            if ($is_blocked) {
                return array(
                    'success' => false,
                    'message' => 'Access appears to be blocked (possible bot detection)',
                    'debug' => array(
                        'found_indicators' => $found_indicators,
                        'is_valid_html' => $is_valid_html,
                        'html_preview' => substr($html, 0, 500),
                        'html_length' => strlen($html),
                        'blocked' => true
                    )
                );
            }
            
            if ($found_indicators > 0 && $is_valid_html) {
                return array(
                    'success' => true,
                    'message' => 'Successfully connected to Digikala (found ' . $found_indicators . ' indicators)'
                );
            } else {
                // Add debugging information
                $html_preview = substr($html, 0, 500);
                $debug_info = array(
                    'found_indicators' => $found_indicators,
                    'is_valid_html' => $is_valid_html,
                    'html_preview' => $html_preview,
                    'html_length' => strlen($html),
                    'blocked' => false
                );
                
                return array(
                    'success' => false,
                    'message' => 'URL does not appear to be a Digikala page',
                    'debug' => $debug_info
                );
            }
        } catch (Exception $e) {
            return array(
                'success' => false,
                'message' => 'Connection failed: ' . $e->getMessage()
            );
        }
    }
    
    /**
     * Validate if URL is a valid Digikala URL
     */
    private function is_valid_digikala_url($url) {
        // Check if it's a valid URL
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        
        // Check if it's from digikala.com domain
        $parsed_url = parse_url($url);
        if (!isset($parsed_url['host']) || 
            (strpos($parsed_url['host'], 'digikala.com') === false && 
             strpos($parsed_url['host'], 'digikala.ir') === false)) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Log scraping result to database
     */
    private function log_scraping_result($url, $status, $products_found, $products_imported, $error_message = '') {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'dps_scraping_logs';
        
        $wpdb->insert(
            $table_name,
            array(
                'url' => $url,
                'status' => $status,
                'products_found' => $products_found,
                'products_imported' => $products_imported,
                'error_message' => $error_message,
                'created_at' => current_time('mysql')
            ),
            array('%s', '%s', '%d', '%d', '%s', '%s')
        );
    }
}
