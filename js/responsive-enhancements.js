/**
 * Responsive Enhancements
 * 
 * This script provides JavaScript enhancements for better mobile responsiveness.
 */

document.addEventListener('DOMContentLoaded', function() {
    // Mobile sidebar toggle
    initMobileSidebar();
    
    // Responsive tables
    enhanceResponsiveTables();
    
    // Touch-friendly dropdowns
    enhanceTouchDropdowns();
    
    // Dark mode toggle
    initDarkModeToggle();
    
    // Responsive form validation
    enhanceFormValidation();
    
    // Responsive charts
    initResponsiveCharts();
});

/**
 * Initialize mobile sidebar
 */
function initMobileSidebar() {
    // Create sidebar toggle button if it doesn't exist
    const sidebar = document.querySelector('.sidebar');
    if (!sidebar) return;
    
    const mainContent = document.querySelector('.main-content');
    if (!mainContent) return;
    
    // Create toggle button if it doesn't exist
    if (!document.querySelector('.sidebar-mobile-toggle')) {
        const toggleButton = document.createElement('button');
        toggleButton.className = 'btn btn-primary sidebar-mobile-toggle d-md-none mb-3';
        toggleButton.innerHTML = '<i class="fa fa-bars"></i> Menu';
        toggleButton.setAttribute('type', 'button');
        toggleButton.setAttribute('aria-expanded', 'false');
        toggleButton.setAttribute('aria-label', 'Toggle navigation');
        
        // Insert toggle button at the beginning of main content
        mainContent.insertBefore(toggleButton, mainContent.firstChild);
        
        // Add click event listener
        toggleButton.addEventListener('click', function() {
            sidebar.classList.toggle('show');
            this.setAttribute('aria-expanded', sidebar.classList.contains('show'));
        });
    }
    
    // Create close button if it doesn't exist
    if (!document.querySelector('.sidebar-close')) {
        const closeButton = document.createElement('button');
        closeButton.className = 'btn btn-link sidebar-close d-md-none';
        closeButton.innerHTML = '<i class="fa fa-times"></i>';
        closeButton.setAttribute('type', 'button');
        closeButton.setAttribute('aria-label', 'Close navigation');
        
        // Insert close button at the beginning of sidebar
        sidebar.insertBefore(closeButton, sidebar.firstChild);
        
        // Add click event listener
        closeButton.addEventListener('click', function() {
            sidebar.classList.remove('show');
            document.querySelector('.sidebar-mobile-toggle').setAttribute('aria-expanded', 'false');
        });
    }
    
    // Close sidebar when clicking outside
    document.addEventListener('click', function(event) {
        if (sidebar.classList.contains('show') && 
            !sidebar.contains(event.target) && 
            !document.querySelector('.sidebar-mobile-toggle').contains(event.target)) {
            sidebar.classList.remove('show');
            document.querySelector('.sidebar-mobile-toggle').setAttribute('aria-expanded', 'false');
        }
    });
}

/**
 * Enhance responsive tables
 */
function enhanceResponsiveTables() {
    // Add responsive class to tables
    const tables = document.querySelectorAll('table:not(.table-responsive)');
    tables.forEach(function(table) {
        // Skip tables that are already in a responsive wrapper
        if (table.parentElement.classList.contains('table-responsive')) {
            return;
        }
        
        // Create responsive wrapper
        const wrapper = document.createElement('div');
        wrapper.className = 'table-responsive';
        
        // Replace table with wrapper containing table
        table.parentNode.insertBefore(wrapper, table);
        wrapper.appendChild(table);
    });
    
    // Add data-label attributes to table cells for mobile view
    const responsiveTables = document.querySelectorAll('.table-responsive table');
    responsiveTables.forEach(function(table) {
        const headerCells = table.querySelectorAll('thead th');
        const headerTexts = Array.from(headerCells).map(cell => cell.textContent.trim());
        
        const bodyRows = table.querySelectorAll('tbody tr');
        bodyRows.forEach(function(row) {
            const cells = row.querySelectorAll('td');
            cells.forEach(function(cell, index) {
                if (index < headerTexts.length && !cell.hasAttribute('data-label')) {
                    cell.setAttribute('data-label', headerTexts[index]);
                }
            });
        });
    });
}

/**
 * Enhance touch-friendly dropdowns
 */
function enhanceTouchDropdowns() {
    // Make dropdowns more touch-friendly on mobile
    const dropdownToggles = document.querySelectorAll('.dropdown-toggle');
    
    dropdownToggles.forEach(function(toggle) {
        toggle.addEventListener('click', function(event) {
            if (window.innerWidth < 992) {
                event.preventDefault();
                event.stopPropagation();
                
                const dropdown = this.parentElement;
                const dropdownMenu = dropdown.querySelector('.dropdown-menu');
                
                // Close all other dropdowns
                document.querySelectorAll('.dropdown-menu.show').forEach(function(menu) {
                    if (menu !== dropdownMenu) {
                        menu.classList.remove('show');
                        menu.parentElement.querySelector('.dropdown-toggle').setAttribute('aria-expanded', 'false');
                    }
                });
                
                // Toggle current dropdown
                dropdownMenu.classList.toggle('show');
                this.setAttribute('aria-expanded', dropdownMenu.classList.contains('show'));
            }
        });
    });
    
    // Close dropdowns when clicking outside
    document.addEventListener('click', function(event) {
        if (!event.target.closest('.dropdown')) {
            document.querySelectorAll('.dropdown-menu.show').forEach(function(menu) {
                menu.classList.remove('show');
                menu.parentElement.querySelector('.dropdown-toggle').setAttribute('aria-expanded', 'false');
            });
        }
    });
}

/**
 * Initialize dark mode toggle
 */
function initDarkModeToggle() {
    // Check if dark mode is enabled in local storage
    const darkModeEnabled = localStorage.getItem('darkModeEnabled') === 'true';
    
    // Check if system prefers dark mode
    const systemPrefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    
    // Enable dark mode if previously enabled or system prefers dark
    if (darkModeEnabled || (systemPrefersDark && localStorage.getItem('darkModeEnabled') === null)) {
        document.body.classList.add('dark-mode-enabled');
    }
    
    // Create dark mode toggle if it doesn't exist
    if (!document.querySelector('#dark-mode-toggle')) {
        // Create toggle button
        const toggleButton = document.createElement('button');
        toggleButton.id = 'dark-mode-toggle';
        toggleButton.className = 'btn btn-sm btn-outline-secondary';
        toggleButton.innerHTML = document.body.classList.contains('dark-mode-enabled') ? 
            '<i class="fa fa-sun-o"></i> Light Mode' : 
            '<i class="fa fa-moon-o"></i> Dark Mode';
        toggleButton.setAttribute('type', 'button');
        toggleButton.setAttribute('aria-label', 'Toggle dark mode');
        
        // Add click event listener
        toggleButton.addEventListener('click', function() {
            document.body.classList.toggle('dark-mode-enabled');
            const isDarkMode = document.body.classList.contains('dark-mode-enabled');
            
            // Update button text
            this.innerHTML = isDarkMode ? 
                '<i class="fa fa-sun-o"></i> Light Mode' : 
                '<i class="fa fa-moon-o"></i> Dark Mode';
            
            // Save preference to local storage
            localStorage.setItem('darkModeEnabled', isDarkMode);
        });
        
        // Add to footer
        const footer = document.querySelector('.footer .row:last-child .col-md-6:last-child');
        if (footer) {
            const toggleContainer = document.createElement('div');
            toggleContainer.className = 'mt-2';
            toggleContainer.appendChild(toggleButton);
            footer.appendChild(toggleContainer);
        }
    }
    
    // Listen for system preference changes
    if (window.matchMedia) {
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function(e) {
            // Only change if user hasn't set a preference
            if (localStorage.getItem('darkModeEnabled') === null) {
                document.body.classList.toggle('dark-mode-enabled', e.matches);
                
                // Update button text
                const toggleButton = document.querySelector('#dark-mode-toggle');
                if (toggleButton) {
                    toggleButton.innerHTML = e.matches ? 
                        '<i class="fa fa-sun-o"></i> Light Mode' : 
                        '<i class="fa fa-moon-o"></i> Dark Mode';
                }
            }
        });
    }
}

/**
 * Enhance form validation for mobile
 */
function enhanceFormValidation() {
    // Add custom validation styles for mobile
    const forms = document.querySelectorAll('form');
    
    forms.forEach(function(form) {
        // Add novalidate attribute to use custom validation
        form.setAttribute('novalidate', '');
        
        // Add submit event listener
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
                
                // Add validation class to form
                form.classList.add('was-validated');
                
                // Focus first invalid field
                const firstInvalid = form.querySelector(':invalid');
                if (firstInvalid) {
                    firstInvalid.focus();
                    
                    // Scroll to first invalid field on mobile
                    if (window.innerWidth < 768) {
                        firstInvalid.scrollIntoView({
                            behavior: 'smooth',
                            block: 'center'
                        });
                    }
                }
            }
        });
        
        // Add input event listeners for real-time validation
        const inputs = form.querySelectorAll('input, select, textarea');
        inputs.forEach(function(input) {
            input.addEventListener('input', function() {
                // Remove validation class when user starts typing
                input.classList.remove('is-invalid');
                input.classList.remove('is-valid');
                
                // Add appropriate class based on validity
                if (input.checkValidity()) {
                    input.classList.add('is-valid');
                } else {
                    input.classList.add('is-invalid');
                }
            });
        });
    });
}

/**
 * Initialize responsive charts
 */
function initResponsiveCharts() {
    // Check if Chart.js is available
    if (typeof Chart === 'undefined') return;
    
    // Set default options for all charts
    Chart.defaults.global.responsive = true;
    Chart.defaults.global.maintainAspectRatio = false;
    
    // Adjust font sizes for mobile
    if (window.innerWidth < 768) {
        Chart.defaults.global.defaultFontSize = 10;
        Chart.defaults.global.title.fontSize = 14;
        Chart.defaults.global.legend.labels.fontSize = 10;
    }
    
    // Resize charts when window is resized
    window.addEventListener('resize', function() {
        // Update font sizes
        const isMobile = window.innerWidth < 768;
        Chart.defaults.global.defaultFontSize = isMobile ? 10 : 12;
        Chart.defaults.global.title.fontSize = isMobile ? 14 : 16;
        Chart.defaults.global.legend.labels.fontSize = isMobile ? 10 : 12;
        
        // Update all charts
        Object.values(Chart.instances).forEach(function(chart) {
            chart.resize();
        });
    });
}