/**
 * Main JavaScript File
 * 
 * This file provides common JavaScript functions used throughout the system.
 */

$(document).ready(function() {
    /**
     * Global Variables
     */
    const SYSTEM_NAME = 'CVRS';
    
    /**
     * Initialize Bootstrap components
     */
    
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Initialize popovers
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
    
    /**
     * Common Functions
     */
    
    // Format date
    window.formatDate = function(dateString, format = 'YYYY-MM-DD') {
        if (!dateString) return '';
        
        const date = new Date(dateString);
        
        if (isNaN(date.getTime())) return dateString;
        
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        const hours = String(date.getHours()).padStart(2, '0');
        const minutes = String(date.getMinutes()).padStart(2, '0');
        const seconds = String(date.getSeconds()).padStart(2, '0');
        
        switch (format) {
            case 'YYYY-MM-DD':
                return `${year}-${month}-${day}`;
            case 'MM/DD/YYYY':
                return `${month}/${day}/${year}`;
            case 'DD/MM/YYYY':
                return `${day}/${month}/${year}`;
            case 'YYYY-MM-DD HH:MM':
                return `${year}-${month}-${day} ${hours}:${minutes}`;
            case 'YYYY-MM-DD HH:MM:SS':
                return `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`;
            default:
                return `${year}-${month}-${day}`;
        }
    };
    
    // Format currency
    window.formatCurrency = function(amount, currency = 'ETB') {
        if (isNaN(amount)) return '0.00 ' + currency;
        
        return parseFloat(amount).toFixed(2) + ' ' + currency;
    };
    
    // Format file size
    window.formatFileSize = function(bytes) {
        if (bytes === 0) return '0 Bytes';
        
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    };
    
    // Confirm action
    window.confirmAction = function(message, callback) {
        if (confirm(message)) {
            callback();
        }
    };
    
    // Show notification
    window.showNotification = function(message, type = 'info') {
        const alertClass = type === 'error' ? 'danger' : type;
        const icon = type === 'success' ? 'check-circle' : 
                    type === 'error' ? 'exclamation-circle' :
                    type === 'warning' ? 'exclamation-triangle' : 'info-circle';
        
        const notification = `
            <div class="alert alert-${alertClass} alert-dismissible fade show" role="alert">
                <i class="fa fa-${icon}"></i> ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        `;
        
        $('.alert-container').append(notification);
        
        // Auto-dismiss after 5 seconds
        setTimeout(function() {
            $('.alert-container .alert').first().alert('close');
        }, 5000);
    };
    
    // Copy to clipboard
    window.copyToClipboard = function(text) {
        navigator.clipboard.writeText(text).then(function() {
            showNotification('Copied to clipboard!', 'success');
        }, function() {
            showNotification('Failed to copy to clipboard', 'error');
        });
    };
    
    // Get URL parameter
    window.getUrlParameter = function(name) {
        name = name.replace(/[\[]/, '\\[').replace(/[\]]/, '\\]');
        var regex = new RegExp('[\\?&]' + name + '=([^&#]*)');
        var results = regex.exec(location.search);
        return results === null ? '' : decodeURIComponent(results[1].replace(/\+/g, ' '));
    };
    
    /**
     * Event Handlers
     */
    
    // Handle copy to clipboard buttons
    $('.copy-to-clipboard').click(function() {
        const text = $(this).data('clipboard-text');
        copyToClipboard(text);
    });
    
    // Handle confirm action buttons
    $('.confirm-action').click(function(e) {
        e.preventDefault();
        
        const message = $(this).data('confirm-message') || 'Are you sure you want to perform this action?';
        const href = $(this).attr('href');
        
        confirmAction(message, function() {
            window.location.href = href;
        });
    });
    
    // Handle form reset confirmation
    $('form button[type="reset"]').click(function(e) {
        if (!confirm('Are you sure you want to reset the form? All entered data will be lost.')) {
            e.preventDefault();
        }
    });
    
    // Handle print buttons
    $('.print-content').click(function() {
        const printArea = $(this).data('print-area');
        const title = $(this).data('print-title') || document.title;
        
        const printContent = $(printArea).html();
        const originalContent = $('body').html();
        
        $('body').html(`
            <div class="print-container">
                <h1>${title}</h1>
                ${printContent}
            </div>
        `);
        
        window.print();
        $('body').html(originalContent);
        
        // Reinitialize scripts
        $(document).ready();
    });
    
    /**
     * Utility Functions
     */
    
    // Check if element exists
    window.elementExists = function(selector) {
        return $(selector).length > 0;
    };
    
    // Validate email
    window.isValidEmail = function(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    };
    
    // Validate date
    window.isValidDate = function(dateString) {
        const date = new Date(dateString);
        return !isNaN(date.getTime());
    };
    
    // Get age from date of birth
    window.getAge = function(dateOfBirth) {
        const dob = new Date(dateOfBirth);
        const today = new Date();
        
        let age = today.getFullYear() - dob.getFullYear();
        const monthDiff = today.getMonth() - dob.getMonth();
        
        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dob.getDate())) {
            age--;
        }
        
        return age;
    };
    
    // Initialize any date pickers
    if ($.fn.datepicker) {
        $('.datepicker').datepicker({
            format: 'yyyy-mm-dd',
            autoclose: true,
            todayHighlight: true
        });
    }
    
    // Initialize any select2 dropdowns
    if ($.fn.select2) {
        $('.select2').select2({
            theme: 'bootstrap4'
        });
    }
    
    // Initialize any data tables
    if ($.fn.DataTable) {
        $('.data-table').DataTable({
            responsive: true,
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search..."
            }
        });
    }
});
