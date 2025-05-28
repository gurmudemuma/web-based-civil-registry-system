/**
 * Form Helper Functions for CVRS
 * 
 * This file contains common JavaScript functions for enhancing form functionality
 * throughout the system.
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize all password toggle buttons
    initPasswordToggles();
    
    // Initialize form validation
    initFormValidation();
});

/**
 * Initialize password toggle functionality for all password fields
 */
function initPasswordToggles() {
    const passwordToggles = document.querySelectorAll('.password-toggle');
    
    passwordToggles.forEach(toggle => {
        toggle.addEventListener('click', function() {
            const passwordField = document.getElementById(this.dataset.target);
            const icon = this.querySelector('i');
            
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                icon.className = 'fa fa-eye-slash';
            } else {
                passwordField.type = 'password';
                icon.className = 'fa fa-eye';
            }
        });
    });
}

/**
 * Initialize form validation for all forms with the 'needs-validation' class
 */
function initFormValidation() {
    const forms = document.querySelectorAll('.needs-validation');
    
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            form.classList.add('was-validated');
        }, false);
    });
}

/**
 * Format a date input field to display in a localized format
 * @param {string} inputId - The ID of the date input field
 */
function formatDateInput(inputId) {
    const dateInput = document.getElementById(inputId);
    if (!dateInput) return;
    
    dateInput.addEventListener('change', function() {
        if (this.value) {
            const date = new Date(this.value);
            const formattedDate = date.toLocaleDateString();
            const displayElement = document.getElementById(`${inputId}-display`);
            if (displayElement) {
                displayElement.textContent = formattedDate;
            }
        }
    });
}

/**
 * Add dynamic form field functionality
 * @param {string} containerId - The ID of the container for dynamic fields
 * @param {string} addButtonId - The ID of the button to add new fields
 * @param {string} templateId - The ID of the template for new fields
 */
function initDynamicFields(containerId, addButtonId, templateId) {
    const container = document.getElementById(containerId);
    const addButton = document.getElementById(addButtonId);
    const template = document.getElementById(templateId);
    
    if (!container || !addButton || !template) return;
    
    let fieldCount = container.querySelectorAll('.dynamic-field').length;
    
    addButton.addEventListener('click', function() {
        fieldCount++;
        const newField = template.content.cloneNode(true);
        
        // Update IDs and names with the new index
        const inputs = newField.querySelectorAll('input, select, textarea');
        inputs.forEach(input => {
            const newId = input.id.replace('__INDEX__', fieldCount);
            const newName = input.name.replace('__INDEX__', fieldCount);
            input.id = newId;
            input.name = newName;
        });
        
        // Update labels
        const labels = newField.querySelectorAll('label');
        labels.forEach(label => {
            const forAttr = label.getAttribute('for');
            if (forAttr) {
                label.setAttribute('for', forAttr.replace('__INDEX__', fieldCount));
            }
        });
        
        // Add remove button functionality
        const removeButton = newField.querySelector('.remove-field');
        if (removeButton) {
            removeButton.addEventListener('click', function() {
                this.closest('.dynamic-field').remove();
            });
        }
        
        container.appendChild(newField);
    });
    
    // Initialize existing remove buttons
    const removeButtons = container.querySelectorAll('.remove-field');
    removeButtons.forEach(button => {
        button.addEventListener('click', function() {
            this.closest('.dynamic-field').remove();
        });
    });
}
