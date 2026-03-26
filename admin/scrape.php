<?php
/**
 * Scraping Page
 */

if (!defined('ABSPATH')) {
    exit;
}

// Get WooCommerce categories
$importer = new DPS_WooCommerce_Importer();
$categories = $importer->get_categories();

// Get current settings
$default_delay = get_option('dps_scraping_delay', 3);
$default_max_pages = get_option('dps_max_pages_per_listing', 5);
?>

<div class="wrap">
    <h1>Scrape Digikala Products</h1>
    
    <div class="dps-scrape-container">
        <!-- Scraping Form -->
        <div class="dps-scrape-form">
            <h2>Import Products from Digikala</h2>
            
            <form id="dps-scrape-form">
                <?php wp_nonce_field('dps_nonce', 'nonce'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="dps_url">Digikala URL</label>
                        </th>
                        <td>
                            <input type="url" id="dps_url" name="url" class="regular-text" 
                                   placeholder="https://www.digikala.com/category/..." required>
                            <p class="description">
                                Enter the URL of a Digikala product listing page (e.g., category page, search results, etc.)
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="dps_category">WooCommerce Category</label>
                        </th>
                        <td>
                            <select id="dps_category" name="category_id">
                                <option value="">Select Category (Auto-detect)</option>
                                <?php foreach ($categories as $cat_id => $cat_name) : ?>
                                    <option value="<?php echo esc_attr($cat_id); ?>">
                                        <?php echo esc_html($cat_name); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description">
                                Select the WooCommerce category where products should be imported. 
                                Leave as "Select Category" to auto-detect from URL.
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="dps_max_pages">Maximum Pages to Scrape</label>
                        </th>
                        <td>
                            <input type="number" id="dps_max_pages" name="max_pages" 
                                   value="<?php echo esc_attr($default_max_pages); ?>" min="1" max="20">
                            <p class="description">
                                Maximum number of pages to scrape from the listing (1-20). 
                                Higher numbers will import more products but take longer.
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="dps_delay">Delay Between Requests (seconds)</label>
                        </th>
                        <td>
                            <input type="number" id="dps_delay" name="delay" 
                                   value="<?php echo esc_attr($default_delay); ?>" min="1" max="10">
                            <p class="description">
                                Delay between scraping requests to avoid overwhelming the server (1-10 seconds).
                            </p>
                        </td>
                    </tr>
                </table>
                
                                 <div class="dps-form-actions">
                     <button type="button" id="dps-test-basic-connection" class="button button-secondary">
                         <span class="dashicons dashicons-admin-network"></span>
                         Test Basic Connection
                     </button>
                     
                     <button type="button" id="dps-test-connection" class="button button-secondary">
                         <span class="dashicons dashicons-admin-network"></span>
                         Test Digikala URL
                     </button>
                     
                     <button type="submit" id="dps-start-scraping" class="button button-primary button-hero">
                         <span class="dashicons dashicons-download"></span>
                         Start Import
                     </button>
                 </div>
            </form>
        </div>
        
        <!-- Progress Section -->
        <div class="dps-progress-section" style="display: none;">
            <h2>Import Progress</h2>
            
            <div class="dps-progress-bar">
                <div class="dps-progress-fill"></div>
            </div>
            
            <div class="dps-progress-status">
                <span class="dps-status-text">Preparing...</span>
                <span class="dps-progress-percentage">0%</span>
            </div>
            
            <div class="dps-progress-details">
                <div class="dps-detail-item">
                    <strong>Current Page:</strong> <span id="dps-current-page">-</span>
                </div>
                <div class="dps-detail-item">
                    <strong>Products Found:</strong> <span id="dps-products-found">-</span>
                </div>
                <div class="dps-detail-item">
                    <strong>Products Imported:</strong> <span id="dps-products-imported">-</span>
                </div>
            </div>
            
            <div class="dps-progress-actions">
                <button type="button" id="dps-stop-scraping" class="button button-secondary">
                    <span class="dashicons dashicons-controls-stop"></span>
                    Stop Import
                </button>
            </div>
        </div>
        
        <!-- Results Section -->
        <div class="dps-results-section" style="display: none;">
            <h2>Import Results</h2>
            
            <div id="dps-results-content">
                <!-- Results will be populated here -->
            </div>
            
            <div class="dps-results-actions">
                <button type="button" id="dps-new-import" class="button button-primary">
                    <span class="dashicons dashicons-plus"></span>
                    Start New Import
                </button>
                
                <a href="<?php echo admin_url('admin.php?page=dps-history'); ?>" class="button button-secondary">
                    <span class="dashicons dashicons-list-view"></span>
                    View Import History
                </a>
            </div>
        </div>
        
        <!-- Help Section -->
        <div class="dps-help-section">
            <h2>How to Use</h2>
            
            <div class="dps-help-content">
                <ol>
                    <li>
                        <strong>Find a Digikala listing page:</strong> Go to Digikala and navigate to a category page, 
                        search results page, or any page that shows multiple products.
                    </li>
                    <li>
                        <strong>Copy the URL:</strong> Copy the complete URL from your browser's address bar.
                    </li>
                    <li>
                        <strong>Paste the URL:</strong> Paste the URL into the "Digikala URL" field above.
                    </li>
                    <li>
                        <strong>Select category (optional):</strong> Choose a WooCommerce category for the products, 
                        or leave it as default to auto-detect.
                    </li>
                    <li>
                        <strong>Configure settings:</strong> Adjust the number of pages and delay as needed.
                    </li>
                    <li>
                        <strong>Start import:</strong> Click "Start Import" to begin the scraping process.
                    </li>
                </ol>
                
                                 <div class="dps-note">
                     <strong>Note:</strong> The plugin will automatically extract product information including titles, 
                     prices, images, brands, ratings, and reviews. Products will be imported as simple products in WooCommerce.
                 </div>
                 
                 <div class="dps-troubleshooting">
                     <h3>Troubleshooting</h3>
                     <ul>
                         <li><strong>Connection Issues:</strong> If you get connection errors, try the "Test Basic Connection" button first to see if the plugin can reach Digikala at all.</li>
                         <li><strong>Blocked Access:</strong> Some hosting providers or networks may block requests to external websites. Contact your hosting provider if basic connection tests fail.</li>
                         <li><strong>URL Format:</strong> Make sure you're using a valid Digikala category or search results page URL.</li>
                         <li><strong>Rate Limiting:</strong> If you get blocked, try increasing the delay between requests in the settings.</li>
                     </ul>
                 </div>
            </div>
        </div>
    </div>
</div>

<style>
.dps-scrape-container {
    margin-top: 20px;
}

.dps-scrape-form {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    padding: 20px;
    margin-bottom: 30px;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
}

 .dps-form-actions {
     margin-top: 20px;
     display: flex;
     gap: 15px;
     align-items: center;
     flex-wrap: wrap;
 }

.dps-progress-section {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    padding: 20px;
    margin-bottom: 30px;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
}

.dps-progress-bar {
    width: 100%;
    height: 20px;
    background: #f1f1f1;
    border-radius: 10px;
    overflow: hidden;
    margin: 15px 0;
}

.dps-progress-fill {
    height: 100%;
    background: #0073aa;
    width: 0%;
    transition: width 0.3s ease;
}

.dps-progress-status {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.dps-progress-details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}

.dps-detail-item {
    background: #f9f9f9;
    padding: 10px;
    border-radius: 4px;
}

.dps-progress-actions {
    text-align: center;
}

.dps-results-section {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    padding: 20px;
    margin-bottom: 30px;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
}

.dps-results-actions {
    margin-top: 20px;
    display: flex;
    gap: 15px;
    justify-content: center;
}

.dps-help-section {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    padding: 20px;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
}

.dps-help-content ol {
    margin-left: 20px;
}

.dps-help-content li {
    margin-bottom: 10px;
}

.dps-note {
    background: #fff3cd;
    border: 1px solid #ffeaa7;
    border-radius: 4px;
    padding: 15px;
    margin-top: 20px;
}

 .dps-note strong {
     color: #856404;
 }
 
 .dps-troubleshooting {
     background: #e7f3ff;
     border: 1px solid #b3d9ff;
     border-radius: 4px;
     padding: 15px;
     margin-top: 20px;
 }
 
 .dps-troubleshooting h3 {
     color: #0066cc;
     margin-top: 0;
 }
 
 .dps-troubleshooting ul {
     margin-left: 20px;
 }
 
 .dps-troubleshooting li {
     margin-bottom: 8px;
 }

@media (max-width: 768px) {
    .dps-form-actions {
        flex-direction: column;
        align-items: stretch;
    }
    
    .dps-progress-details {
        grid-template-columns: 1fr;
    }
    
    .dps-results-actions {
        flex-direction: column;
        align-items: stretch;
    }
}
</style>

<script>
jQuery(document).ready(function($) {
    let scrapingInProgress = false;
    let progressInterval;
    
         // Test basic connection
     $('#dps-test-basic-connection').on('click', function() {
         const button = $(this);
         const originalText = button.html();
         
         button.prop('disabled', true).html('<span class="dashicons dashicons-update"></span> Testing...');
         
         // Test with a simple Digikala page
         $.ajax({
             url: dps_ajax.ajax_url,
             type: 'POST',
             data: {
                 action: 'dps_test_connection',
                 nonce: dps_ajax.nonce,
                 url: 'https://www.digikala.com/'
             },
             success: function(response) {
                 if (response.success) {
                     alert('Basic connection test successful! Plugin can reach Digikala.');
                 } else {
                     let errorMsg = 'Basic connection test failed: ' + response.message;
                     if (response.debug) {
                         errorMsg += '\n\nDebug Info:\n';
                         errorMsg += 'Found indicators: ' + response.debug.found_indicators + '\n';
                         errorMsg += 'Valid HTML: ' + (response.debug.is_valid_html ? 'Yes' : 'No') + '\n';
                         errorMsg += 'HTML Length: ' + response.debug.html_length + '\n';
                         errorMsg += 'Blocked: ' + (response.debug.blocked ? 'Yes' : 'No') + '\n';
                         errorMsg += 'HTML Preview: ' + response.debug.html_preview.substring(0, 200) + '...';
                     }
                     alert(errorMsg);
                 }
             },
             error: function() {
                 alert('Basic connection test failed. Please check your server configuration.');
             },
             complete: function() {
                 button.prop('disabled', false).html(originalText);
             }
         });
     });
     
     // Test connection
     $('#dps-test-connection').on('click', function() {
        const url = $('#dps_url').val();
        
        if (!url) {
            alert('Please enter a URL first.');
            return;
        }
        
        const button = $(this);
        const originalText = button.html();
        
        button.prop('disabled', true).html('<span class="dashicons dashicons-update"></span> Testing...');
        
                 $.ajax({
             url: dps_ajax.ajax_url,
             type: 'POST',
             data: {
                 action: 'dps_test_connection',
                 nonce: dps_ajax.nonce,
                 url: url
             },
                         success: function(response) {
                 if (response.success) {
                     alert('Connection successful! This appears to be a valid Digikala page.');
                 } else {
                     let errorMsg = 'Connection failed: ' + response.message;
                     if (response.debug) {
                         errorMsg += '\n\nDebug Info:\n';
                         errorMsg += 'Found indicators: ' + response.debug.found_indicators + '\n';
                         errorMsg += 'Valid HTML: ' + (response.debug.is_valid_html ? 'Yes' : 'No') + '\n';
                         errorMsg += 'HTML Length: ' + response.debug.html_length + '\n';
                         errorMsg += 'Blocked: ' + (response.debug.blocked ? 'Yes' : 'No') + '\n';
                         errorMsg += 'HTML Preview: ' + response.debug.html_preview.substring(0, 200) + '...';
                     }
                     alert(errorMsg);
                 }
             },
            error: function() {
                alert('Connection test failed. Please check the URL and try again.');
            },
            complete: function() {
                button.prop('disabled', false).html(originalText);
            }
        });
    });
    
    // Start scraping
    $('#dps-scrape-form').on('submit', function(e) {
        e.preventDefault();
        
        if (scrapingInProgress) {
            return;
        }
        
                 const formData = {
             action: 'dps_scrape_digikala',
             nonce: dps_ajax.nonce,
             url: $('#dps_url').val(),
             category_id: $('#dps_category').val(),
             max_pages: $('#dps_max_pages').val(),
             delay: $('#dps_delay').val()
         };
        
        // Validate form
        if (!formData.url) {
            alert('Please enter a Digikala URL.');
            return;
        }
        
        // Start scraping
        startScraping(formData);
    });
    
    // Stop scraping
    $('#dps-stop-scraping').on('click', function() {
        if (scrapingInProgress) {
            scrapingInProgress = false;
            clearInterval(progressInterval);
            
            $('.dps-progress-section').hide();
            $('.dps-scrape-form').show();
            
            alert('Import stopped by user.');
        }
    });
    
    // New import
    $('#dps-new-import').on('click', function() {
        $('.dps-results-section').hide();
        $('.dps-scrape-form').show();
        $('#dps-scrape-form')[0].reset();
    });
    
    function startScraping(formData) {
        scrapingInProgress = true;
        
        // Show progress section
        $('.dps-scrape-form').hide();
        $('.dps-progress-section').show();
        $('.dps-results-section').hide();
        
        // Reset progress
        $('.dps-progress-fill').css('width', '0%');
        $('.dps-progress-percentage').text('0%');
        $('.dps-status-text').text('Starting import...');
        $('#dps-current-page').text('-');
        $('#dps-products-found').text('-');
        $('#dps-products-imported').text('-');
        
        // Start progress monitoring
        startProgressMonitoring();
        
                 // Send scraping request
         $.ajax({
             url: dps_ajax.ajax_url,
             type: 'POST',
             data: formData,
            success: function(response) {
                if (response.success) {
                    showResults(response);
                } else {
                    showError(response.message || 'Import failed.');
                }
            },
            error: function() {
                showError('Import failed due to a server error.');
            },
            complete: function() {
                scrapingInProgress = false;
                clearInterval(progressInterval);
            }
        });
    }
    
    function startProgressMonitoring() {
                 progressInterval = setInterval(function() {
             $.ajax({
                 url: dps_ajax.ajax_url,
                 type: 'POST',
                 data: {
                     action: 'dps_get_scraping_progress',
                     nonce: dps_ajax.nonce
                 },
                success: function(response) {
                    updateProgress(response);
                }
            });
        }, 1000);
    }
    
    function updateProgress(progress) {
        if (progress.status === 'scraping') {
            $('.dps-progress-fill').css('width', progress.progress + '%');
            $('.dps-progress-percentage').text(Math.round(progress.progress) + '%');
            $('.dps-status-text').text('Scraping page ' + progress.current_page + ' of ' + progress.total_pages);
            $('#dps-current-page').text(progress.current_page + ' / ' + progress.total_pages);
        } else if (progress.status === 'completed') {
            $('.dps-progress-fill').css('width', '100%');
            $('.dps-progress-percentage').text('100%');
            $('.dps-status-text').text('Import completed!');
            $('#dps-products-found').text(progress.total_products);
            $('#dps-products_imported').text(progress.imported_products);
        }
    }
    
    function showResults(response) {
        $('.dps-progress-section').hide();
        $('.dps-results-section').show();
        
        let resultsHtml = '<div class="dps-results-summary">';
        resultsHtml += '<h3>Import Summary</h3>';
        resultsHtml += '<p><strong>Total Products Found:</strong> ' + response.total_products + '</p>';
        resultsHtml += '<p><strong>Products Imported:</strong> ' + response.imported_products + '</p>';
        resultsHtml += '</div>';
        
        if (response.results && response.results.length > 0) {
            resultsHtml += '<div class="dps-results-details">';
            resultsHtml += '<h3>Page Results</h3>';
            resultsHtml += '<table class="wp-list-table widefat fixed striped">';
            resultsHtml += '<thead><tr><th>Page</th><th>Status</th><th>Products Found</th><th>Products Imported</th></tr></thead>';
            resultsHtml += '<tbody>';
            
            response.results.forEach(function(result) {
                const statusClass = result.status === 'success' ? 'dps-success' : 'dps-error';
                resultsHtml += '<tr>';
                resultsHtml += '<td>' + result.page + '</td>';
                resultsHtml += '<td><span class="' + statusClass + '">' + result.status + '</span></td>';
                resultsHtml += '<td>' + result.products_found + '</td>';
                resultsHtml += '<td>' + result.products_imported + '</td>';
                resultsHtml += '</tr>';
            });
            
            resultsHtml += '</tbody></table>';
            resultsHtml += '</div>';
        }
        
        $('#dps-results-content').html(resultsHtml);
    }
    
    function showError(message) {
        $('.dps-progress-section').hide();
        $('.dps-results-section').show();
        
        $('#dps-results-content').html(
            '<div class="dps-error-message">' +
            '<h3>Import Failed</h3>' +
            '<p>' + message + '</p>' +
            '</div>'
        );
    }
});
</script>
