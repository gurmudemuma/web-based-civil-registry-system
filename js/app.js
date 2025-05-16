/**
 * Main Application JavaScript
 * 
 * This file contains common JavaScript functions used throughout the Civil and Vital Event Registration System.
 * It provides a centralized location for shared functionality to ensure consistency across the application.
 */

// Wait for the DOM to be fully loaded
document.addEventListener('DOMContentLoaded', function() {
    // Initialize all tooltips
    initTooltips();
    
    // Initialize all popovers
    initPopovers();
    
    // Initialize all datepickers
    initDatepickers();
    
    // Initialize all datatables
    initDatatables();
    
    // Initialize form validation
    initFormValidation();
    
    // Initialize notification system
    initNotifications();
    
    // Initialize sidebar toggle
    initSidebarToggle();
    
    // Initialize image preview
    initImagePreview();
    
    // Initialize session timeout warning
    initSessionTimeout();
});

/**
 * Initialize Bootstrap tooltips
 */
function initTooltips() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

/**
 * Initialize Bootstrap popovers
 */
function initPopovers() {
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-toggle="popover"]'));
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
}

/**
 * Initialize datepickers on date input fields
 */
function initDatepickers() {
    // Check if flatpickr is available
    if (typeof flatpickr !== 'undefined') {
        flatpickr('.datepicker', {
            dateFormat: 'Y-m-d',
            allowInput: true,
            maxDate: 'today'
        });
        
        flatpickr('.future-datepicker', {
            dateFormat: 'Y-m-d',
            allowInput: true,
            minDate: 'today'
        });
    }
}

/**
 * Initialize DataTables for tables with the datatable class
 */
function initDatatables() {
    // Check if DataTable is available
    if (typeof $.fn.DataTable !== 'undefined') {
        $('.datatable').DataTable({
            responsive: true,
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search records...",
                lengthMenu: "Show _MENU_ entries",
                info: "Showing _START_ to _END_ of _TOTAL_ entries",
                infoEmpty: "Showing 0 to 0 of 0 entries",
                infoFiltered: "(filtered from _MAX_ total entries)",
                paginate: {
                    first: "First",
                    last: "Last",
                    next: "Next",
                    previous: "Previous"
                }
            }
        });
    }
}

/**
 * Initialize form validation
 */
function initFormValidation() {
    // Add validation classes to forms with the needs-validation class
    var forms = document.querySelectorAll('.needs-validation');
    
    // Loop over them and prevent submission
    Array.prototype.slice.call(forms).forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            form.classList.add('was-validated');
        }, false);
    });
}

/**
 * Initialize notification system
 */
function initNotifications() {
    // Check for new notifications every 60 seconds
    if (document.querySelector('#notification-badge')) {
        checkNotifications();
        setInterval(checkNotifications, 60000);
    }
}

/**
 * Check for new notifications
 */
function checkNotifications() {
    // Make an AJAX request to get the number of unread notifications
    fetch('get_notifications_count.php')
        .then(response => response.json())
        .then(data => {
            var badge = document.querySelector('#notification-badge');
            if (badge) {
                badge.textContent = data.count;
                badge.style.display = data.count > 0 ? 'inline-block' : 'none';
            }
        })
        .catch(error => console.error('Error fetching notifications:', error));
}

/**
 * Initialize sidebar toggle functionality
 */
function initSidebarToggle() {
    var sidebarToggle = document.querySelector('#sidebarToggle');
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            document.body.classList.toggle('sidebar-toggled');
            document.querySelector('.sidebar').classList.toggle('toggled');
        });
    }
}

/**
 * Initialize image preview for file inputs
 */
function initImagePreview() {
    var fileInputs = document.querySelectorAll('.custom-file-input');
    
    fileInputs.forEach(function(input) {
        input.addEventListener('change', function(e) {
            var fileName = e.target.files[0].name;
            var label = e.target.nextElementSibling;
            label.textContent = fileName;
            
            // If there's a preview element, show the image
            var previewId = e.target.getAttribute('data-preview');
            if (previewId) {
                var preview = document.getElementById(previewId);
                if (preview) {
                    preview.src = URL.createObjectURL(e.target.files[0]);
                    preview.style.display = 'block';
                }
            }
        });
    });
}

/**
 * Initialize session timeout warning
 */
function initSessionTimeout() {
    // Check if session timeout is defined
    if (typeof sessionTimeout !== 'undefined') {
        var warningTime = sessionTimeout - 60; // Show warning 1 minute before timeout
        
        // Set timeout to show warning
        setTimeout(function() {
            showSessionWarning();
        }, warningTime * 1000);
        
        // Set timeout to redirect to login page
        setTimeout(function() {
            window.location.href = 'logout.php?timeout=1';
        }, sessionTimeout * 1000);
    }
}

/**
 * Show session timeout warning
 */
function showSessionWarning() {
    // Create warning modal if it doesn't exist
    if (!document.getElementById('sessionWarningModal')) {
        var modal = document.createElement('div');
        modal.className = 'modal fade';
        modal.id = 'sessionWarningModal';
        modal.tabIndex = '-1';
        modal.role = 'dialog';
        modal.setAttribute('aria-labelledby', 'sessionWarningModalLabel');
        modal.setAttribute('aria-hidden', 'true');
        
        modal.innerHTML = `
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header bg-warning text-white">
                        <h5 class="modal-title" id="sessionWarningModalLabel">Session Timeout Warning</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p>Your session is about to expire due to inactivity. You will be logged out in 1 minute.</p>
                        <p>Do you want to continue your session?</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Logout Now</button>
                        <button type="button" class="btn btn-primary" id="extendSession">Continue Session</button>
                    </div>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
        
        // Add event listener to extend session button
        document.getElementById('extendSession').addEventListener('click', function() {
            // Make an AJAX request to extend the session
            fetch('extend_session.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Hide the modal
                        $('#sessionWarningModal').modal('hide');
                        
                        // Reset the session timeout
                        initSessionTimeout();
                    }
                })
                .catch(error => console.error('Error extending session:', error));
        });
    }
    
    // Show the modal
    $('#sessionWarningModal').modal('show');
}

/**
 * Format a date string to a more readable format
 * 
 * @param {string} dateString - The date string to format (YYYY-MM-DD)
 * @return {string} The formatted date string
 */
function formatDate(dateString) {
    if (!dateString) return '';
    
    var date = new Date(dateString);
    var options = { year: 'numeric', month: 'long', day: 'numeric' };
    return date.toLocaleDateString(undefined, options);
}

/**
 * Format a number as currency
 * 
 * @param {number} amount - The amount to format
 * @param {string} currency - The currency code (default: ETB)
 * @return {string} The formatted currency string
 */
function formatCurrency(amount, currency = 'ETB') {
    return new Intl.NumberFormat('en-ET', {
        style: 'currency',
        currency: currency
    }).format(amount);
}

/**
 * Show a confirmation dialog before performing an action
 * 
 * @param {string} message - The confirmation message
 * @param {function} callback - The function to call if confirmed
 */
function confirmAction(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

/**
 * Show a toast notification
 * 
 * @param {string} message - The notification message
 * @param {string} type - The notification type (success, error, warning, info)
 */
function showToast(message, type = 'info') {
    // Check if toastr is available
    if (typeof toastr !== 'undefined') {
        toastr[type](message);
    } else {
        alert(message);
    }
}

/**
 * Validate an Ethiopian phone number
 * 
 * @param {string} phone - The phone number to validate
 * @return {boolean} Whether the phone number is valid
 */
function validateEthiopianPhone(phone) {
    // Remove spaces and dashes
    phone = phone.replace(/[\s-]/g, '');
    
    // Check if it starts with +251 or 0
    if (phone.startsWith('+251')) {
        return /^\+251\d{9}$/.test(phone);
    } else if (phone.startsWith('0')) {
        return /^0\d{9}$/.test(phone);
    }
    
    return false;
}

/**
 * Print the current page or a specific element
 * 
 * @param {string} elementId - The ID of the element to print (optional)
 */
function printPage(elementId = null) {
    if (elementId) {
        var printContent = document.getElementById(elementId).innerHTML;
        var originalContent = document.body.innerHTML;
        
        document.body.innerHTML = printContent;
        window.print();
        document.body.innerHTML = originalContent;
    } else {
        window.print();
    }
}

/**
 * Export a table to CSV
 * 
 * @param {string} tableId - The ID of the table to export
 * @param {string} filename - The filename for the CSV file
 */
function exportTableToCSV(tableId, filename = 'export.csv') {
    var csv = [];
    var rows = document.querySelectorAll('#' + tableId + ' tr');
    
    for (var i = 0; i < rows.length; i++) {
        var row = [], cols = rows[i].querySelectorAll('td, th');
        
        for (var j = 0; j < cols.length; j++) {
            // Replace any commas in the cell with a space
            var text = cols[j].innerText.replace(/,/g, ' ');
            // Wrap the text in quotes to handle any special characters
            row.push('"' + text + '"');
        }
        
        csv.push(row.join(','));
    }
    
    // Download CSV file
    downloadCSV(csv.join('\n'), filename);
}

/**
 * Download a CSV file
 * 
 * @param {string} csv - The CSV content
 * @param {string} filename - The filename for the CSV file
 */
function downloadCSV(csv, filename) {
    var csvFile = new Blob([csv], {type: 'text/csv'});
    var downloadLink = document.createElement('a');
    
    downloadLink.download = filename;
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = 'none';
    
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
}
