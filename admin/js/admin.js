/**
 * Admin JavaScript for Digikala Product Scraper
 */

jQuery(document).ready(function($) {
    
    // Initialize progress bar
    $('.dps-progress-bar').progressbar({
        value: 0
    });
    
    // Scrape products form submission
    $('#dps-scrape-form').on('submit', function(e) {
        e.preventDefault();
        
        var form = $(this);
        var submitBtn = form.find('button[type="submit"]');
        var progressContainer = $('.dps-progress');
        var progressBar = $('.dps-progress-fill');
        var progressText = $('.dps-progress-text');
        var statusContainer = $('.dps-status');
        
        // Get form data
        var formData = new FormData(this);
        formData.append('action', 'dps_scrape_digikala');
        formData.append('nonce', dps_ajax.nonce);
        
        // Disable submit button and show progress
        submitBtn.prop('disabled', true).text(dps_ajax.strings.scraping_started);
        progressContainer.removeClass('dps-hidden');
        statusContainer.removeClass('dps-status-success dps-status-error dps-status-warning dps-status-info').hide();
        
        // Start scraping
        $.ajax({
            url: dps_ajax.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    // Start progress monitoring
                    monitorProgress();
                } else {
                    showStatus('error', response.data || 'Scraping failed');
                    resetForm();
                }
            },
            error: function() {
                showStatus('error', 'Network error occurred');
                resetForm();
            }
        });
    });
    
    // Test connection button
    $('.dps-test-connection').on('click', function(e) {
        e.preventDefault();
        
        var btn = $(this);
        var originalText = btn.text();
        
        btn.prop('disabled', true).html('<span class="dps-loading"></span>' + dps_ajax.strings.testing_connection);
        
        $.ajax({
            url: dps_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'dps_test_connection',
                nonce: dps_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    showStatus('success', dps_ajax.strings.connection_success);
                } else {
                    showStatus('error', response.data || dps_ajax.strings.connection_failed);
                }
            },
            error: function() {
                showStatus('error', dps_ajax.strings.connection_failed);
            },
            complete: function() {
                btn.prop('disabled', false).text(originalText);
            }
        });
    });
    
    // Reset statistics button
    $('.dps-reset-stats').on('click', function(e) {
        e.preventDefault();
        
        if (confirm(dps_ajax.strings.confirm_reset)) {
            var btn = $(this);
            var originalText = btn.text();
            
            btn.prop('disabled', true).text('Resetting...');
            
            $.ajax({
                url: dps_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'dps_reset_statistics',
                    nonce: dps_ajax.nonce
                },
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        showStatus('error', response.data || 'Failed to reset statistics');
                        btn.prop('disabled', false).text(originalText);
                    }
                },
                error: function() {
                    showStatus('error', 'Network error occurred');
                    btn.prop('disabled', false).text(originalText);
                }
            });
        }
    });
    
    // Cleanup logs button
    $('.dps-cleanup-logs').on('click', function(e) {
        e.preventDefault();
        
        if (confirm(dps_ajax.strings.confirm_cleanup)) {
            var btn = $(this);
            var originalText = btn.text();
            
            btn.prop('disabled', true).text('Cleaning up...');
            
            $.ajax({
                url: dps_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'dps_cleanup_logs',
                    nonce: dps_ajax.nonce
                },
                success: function(response) {
                    if (response.success) {
                        showStatus('success', 'Old logs cleaned up successfully');
                        location.reload();
                    } else {
                        showStatus('error', response.data || 'Failed to cleanup logs');
                        btn.prop('disabled', false).text(originalText);
                    }
                },
                error: function() {
                    showStatus('error', 'Network error occurred');
                    btn.prop('disabled', false).text(originalText);
                }
            });
        }
    });
    
    // Monitor scraping progress
    function monitorProgress() {
        var progressBar = $('.dps-progress-fill');
        var progressText = $('.dps-progress-text');
        
        var progressInterval = setInterval(function() {
            $.ajax({
                url: dps_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'dps_get_scraping_progress',
                    nonce: dps_ajax.nonce
                },
                success: function(response) {
                    if (response.success) {
                        var data = response.data;
                        
                        if (data.completed) {
                            clearInterval(progressInterval);
                            showStatus('success', dps_ajax.strings.scraping_completed);
                            resetForm();
                            
                            // Show results
                            if (data.stats) {
                                showResults(data.stats);
                            }
                        } else {
                            // Update progress
                            var progress = data.progress || 0;
                            progressBar.css('width', progress + '%');
                            progressText.text('Progress: ' + progress + '% - ' + (data.message || 'Processing...'));
                        }
                    } else {
                        clearInterval(progressInterval);
                        showStatus('error', response.data || 'Failed to get progress');
                        resetForm();
                    }
                },
                error: function() {
                    clearInterval(progressInterval);
                    showStatus('error', 'Failed to get progress');
                    resetForm();
                }
            });
        }, 2000); // Check every 2 seconds
    }
    
    // Show status message
    function showStatus(type, message) {
        var statusContainer = $('.dps-status');
        statusContainer.removeClass().addClass('dps-status dps-status-' + type).text(message).show();
    }
    
    // Reset form to initial state
    function resetForm() {
        var submitBtn = $('#dps-scrape-form button[type="submit"]');
        var progressContainer = $('.dps-progress');
        
        submitBtn.prop('disabled', false).text('Start Scraping');
        progressContainer.addClass('dps-hidden');
        $('.dps-progress-fill').css('width', '0%');
        $('.dps-progress-text').text('Progress: 0%');
    }
    
    // Show scraping results
    function showResults(stats) {
        var resultsHtml = '<div class="dps-card">';
        resultsHtml += '<h2>Scraping Results</h2>';
        resultsHtml += '<div class="dps-stats-grid">';
        resultsHtml += '<div class="dps-stat-card">';
        resultsHtml += '<div class="dps-stat-number">' + (stats.total_processed || 0) + '</div>';
        resultsHtml += '<div class="dps-stat-label">Total Processed</div>';
        resultsHtml += '</div>';
        resultsHtml += '<div class="dps-stat-card">';
        resultsHtml += '<div class="dps-stat-number">' + (stats.products_created || 0) + '</div>';
        resultsHtml += '<div class="dps-stat-label">Products Created</div>';
        resultsHtml += '</div>';
        resultsHtml += '<div class="dps-stat-card">';
        resultsHtml += '<div class="dps-stat-number">' + (stats.products_updated || 0) + '</div>';
        resultsHtml += '<div class="dps-stat-label">Products Updated</div>';
        resultsHtml += '</div>';
        resultsHtml += '<div class="dps-stat-card">';
        resultsHtml += '<div class="dps-stat-number">' + (stats.errors || 0) + '</div>';
        resultsHtml += '<div class="dps-stat-label">Errors</div>';
        resultsHtml += '</div>';
        resultsHtml += '</div>';
        resultsHtml += '</div>';
        
        $('.dps-progress').after(resultsHtml);
    }
    
    // Settings form submission
    $('#dps-settings-form').on('submit', function(e) {
        e.preventDefault();
        
        var form = $(this);
        var submitBtn = form.find('button[type="submit"]');
        var originalText = submitBtn.text();
        
        submitBtn.prop('disabled', true).text('Saving...');
        
        $.ajax({
            url: dps_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'dps_save_settings',
                nonce: dps_ajax.nonce,
                formData: form.serialize()
            },
            success: function(response) {
                if (response.success) {
                    showStatus('success', 'Settings saved successfully');
                } else {
                    showStatus('error', response.data || 'Failed to save settings');
                }
            },
            error: function() {
                showStatus('error', 'Network error occurred');
            },
            complete: function() {
                submitBtn.prop('disabled', false).text(originalText);
            }
        });
    });
    
    // Pagination links
    $(document).on('click', '.dps-pagination .page-numbers', function(e) {
        e.preventDefault();
        
        var page = $(this).data('page');
        if (page) {
            var currentUrl = new URL(window.location);
            currentUrl.searchParams.set('paged', page);
            window.location.href = currentUrl.toString();
        }
    });
    
    // Bulk actions
    $('.dps-bulk-action').on('click', function(e) {
        e.preventDefault();
        
        var action = $(this).data('action');
        var selectedItems = $('.dps-checkbox:checked');
        
        if (selectedItems.length === 0) {
            showStatus('warning', 'Please select items to perform bulk action');
            return;
        }
        
        if (confirm('Are you sure you want to perform this action on ' + selectedItems.length + ' selected items?')) {
            var itemIds = [];
            selectedItems.each(function() {
                itemIds.push($(this).val());
            });
            
            var btn = $(this);
            var originalText = btn.text();
            
            btn.prop('disabled', true).text('Processing...');
            
            $.ajax({
                url: dps_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'dps_bulk_action',
                    nonce: dps_ajax.nonce,
                    bulk_action: action,
                    item_ids: itemIds
                },
                success: function(response) {
                    if (response.success) {
                        showStatus('success', 'Bulk action completed successfully');
                        location.reload();
                    } else {
                        showStatus('error', response.data || 'Bulk action failed');
                        btn.prop('disabled', false).text(originalText);
                    }
                },
                error: function() {
                    showStatus('error', 'Network error occurred');
                    btn.prop('disabled', false).text(originalText);
                }
            });
        }
    });
    
    // Select all checkboxes
    $('.dps-select-all').on('change', function() {
        var isChecked = $(this).is(':checked');
        $('.dps-checkbox').prop('checked', isChecked);
    });
    
    // Individual checkbox change
    $(document).on('change', '.dps-checkbox', function() {
        var totalCheckboxes = $('.dps-checkbox').length;
        var checkedCheckboxes = $('.dps-checkbox:checked').length;
        
        if (checkedCheckboxes === totalCheckboxes) {
            $('.dps-select-all').prop('checked', true);
        } else {
            $('.dps-select-all').prop('checked', false);
        }
    });
    
    // Tooltips
    $('[data-tooltip]').on('mouseenter', function() {
        var tooltip = $(this).attr('data-tooltip');
        var $tooltip = $('<div class="dps-tooltip">' + tooltip + '</div>');
        
        $('body').append($tooltip);
        
        var offset = $(this).offset();
        $tooltip.css({
            position: 'absolute',
            top: offset.top - $tooltip.outerHeight() - 10,
            left: offset.left + ($(this).outerWidth() / 2) - ($tooltip.outerWidth() / 2),
            zIndex: 9999
        });
    }).on('mouseleave', function() {
        $('.dps-tooltip').remove();
    });
    
    // Auto-save form data
    var autoSaveTimer;
    $('form input, form textarea, form select').on('input change', function() {
        clearTimeout(autoSaveTimer);
        autoSaveTimer = setTimeout(function() {
            // Auto-save logic can be implemented here
        }, 2000);
    });
    
    // Keyboard shortcuts
    $(document).on('keydown', function(e) {
        // Ctrl/Cmd + S to save
        if ((e.ctrlKey || e.metaKey) && e.keyCode === 83) {
            e.preventDefault();
            $('form:visible button[type="submit"]').first().click();
        }
        
        // Ctrl/Cmd + Enter to submit
        if ((e.ctrlKey || e.metaKey) && e.keyCode === 13) {
            e.preventDefault();
            $('form:visible button[type="submit"]').first().click();
        }
    });
    
    // Initialize any additional components
    initializeComponents();
    
    function initializeComponents() {
        // Initialize any jQuery UI components
        $('.dps-accordion').accordion({
            collapsible: true,
            heightStyle: 'content'
        });
        
        // Initialize datepickers if needed
        if ($.fn.datepicker) {
            $('.dps-datepicker').datepicker({
                dateFormat: 'yy-mm-dd'
            });
        }
        
        // Initialize tooltips if using a tooltip library
        if ($.fn.tooltip) {
            $('[data-tooltip]').tooltip();
        }
    }
});
