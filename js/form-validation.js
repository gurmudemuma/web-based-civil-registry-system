/**
 * Form Validation JavaScript
 * 
 * This file provides client-side validation for various forms in the system.
 */

$(document).ready(function() {
    /**
     * General form validation functions
     */
    
    // Validate email format
    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
    
    // Validate date format (YYYY-MM-DD)
    function isValidDate(dateString) {
        const dateRegex = /^\d{4}-\d{2}-\d{2}$/;
        if (!dateRegex.test(dateString)) return false;
        
        const date = new Date(dateString);
        return !isNaN(date.getTime());
    }
    
    // Validate that date is not in the future
    function isNotFutureDate(dateString) {
        const date = new Date(dateString);
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        return date <= today;
    }
    
    // Validate numeric input
    function isNumeric(value) {
        return !isNaN(parseFloat(value)) && isFinite(value);
    }
    
    // Validate ID number format
    function isValidIdNumber(idNumber) {
        // This is a placeholder - adjust based on your ID number format
        const idRegex = /^[A-Za-z0-9-]{5,20}$/;
        return idRegex.test(idNumber);
    }
    
    // Display validation error
    function showValidationError(element, message) {
        const formGroup = $(element).closest('.form-group, .mb-3');
        formGroup.addClass('has-error');
        
        // Remove any existing error message
        formGroup.find('.validation-error').remove();
        
        // Add new error message
        $('<div class="validation-error text-danger small mt-1"><i class="fa fa-exclamation-circle"></i> ' + message + '</div>')
            .insertAfter(element);
        
        // Highlight the input
        $(element).addClass('is-invalid');
    }
    
    // Clear validation error
    function clearValidationError(element) {
        const formGroup = $(element).closest('.form-group, .mb-3');
        formGroup.removeClass('has-error');
        formGroup.find('.validation-error').remove();
        $(element).removeClass('is-invalid');
    }
    
    /**
     * Birth Registration Form Validation
     */
    if ($('#birthRegistrationForm').length) {
        // Validate child information
        $('#child_first_name, #child_last_name').on('blur', function() {
            if ($(this).val().trim() === '') {
                showValidationError(this, 'This field is required');
            } else {
                clearValidationError(this);
            }
        });
        
        // Validate gender
        $('#gender').on('change', function() {
            if ($(this).val() === '') {
                showValidationError(this, 'Please select a gender');
            } else {
                clearValidationError(this);
            }
        });
        
        // Validate date of birth
        $('#date_of_birth').on('blur', function() {
            const dateValue = $(this).val();
            if (dateValue === '') {
                showValidationError(this, 'Date of birth is required');
            } else if (!isValidDate(dateValue)) {
                showValidationError(this, 'Please enter a valid date (YYYY-MM-DD)');
            } else if (!isNotFutureDate(dateValue)) {
                showValidationError(this, 'Date of birth cannot be in the future');
            } else {
                clearValidationError(this);
            }
        });
        
        // Validate place of birth
        $('#place_of_birth').on('blur', function() {
            if ($(this).val().trim() === '') {
                showValidationError(this, 'Place of birth is required');
            } else {
                clearValidationError(this);
            }
        });
        
        // Validate weight
        $('#weight_at_birth').on('blur', function() {
            const weight = $(this).val().trim();
            if (weight !== '' && !isNumeric(weight)) {
                showValidationError(this, 'Weight must be a number');
            } else {
                clearValidationError(this);
            }
        });
        
        // Validate parent information
        $('#father_last_name').on('blur', function() {
            if ($('#father_first_name').val().trim() !== '' && $(this).val().trim() === '') {
                showValidationError(this, 'Father last name is required if first name is provided');
            } else {
                clearValidationError(this);
            }
        });
        
        $('#mother_last_name').on('blur', function() {
            if ($('#mother_first_name').val().trim() !== '' && $(this).val().trim() === '') {
                showValidationError(this, 'Mother last name is required if first name is provided');
            } else {
                clearValidationError(this);
            }
        });
        
        // Form submission validation
        $('#birthRegistrationForm').on('submit', function(e) {
            let isValid = true;
            
            // Validate required fields
            $('#child_first_name, #child_last_name, #gender, #date_of_birth, #place_of_birth').each(function() {
                if ($(this).val().trim() === '') {
                    showValidationError(this, 'This field is required');
                    isValid = false;
                }
            });
            
            // Validate date of birth
            const dateOfBirth = $('#date_of_birth').val();
            if (dateOfBirth !== '' && (!isValidDate(dateOfBirth) || !isNotFutureDate(dateOfBirth))) {
                showValidationError('#date_of_birth', 'Please enter a valid date that is not in the future');
                isValid = false;
            }
            
            // Check if at least one parent is provided
            if ($('#father_first_name').val().trim() === '' && $('#mother_first_name').val().trim() === '') {
                showValidationError('#father_first_name', 'At least one parent information is required');
                showValidationError('#mother_first_name', 'At least one parent information is required');
                isValid = false;
            }
            
            // Validate parent information
            if ($('#father_first_name').val().trim() !== '' && $('#father_last_name').val().trim() === '') {
                showValidationError('#father_last_name', 'Father last name is required if first name is provided');
                isValid = false;
            }
            
            if ($('#mother_first_name').val().trim() !== '' && $('#mother_last_name').val().trim() === '') {
                showValidationError('#mother_last_name', 'Mother last name is required if first name is provided');
                isValid = false;
            }
            
            if (!isValid) {
                e.preventDefault();
                $('html, body').animate({
                    scrollTop: $('.has-error').first().offset().top - 100
                }, 500);
            }
        });
    }
    
    /**
     * Login Form Validation
     */
    if ($('#loginForm').length) {
        $('#loginForm').on('submit', function(e) {
            let isValid = true;
            
            // Validate username
            if ($('#username').val().trim() === '') {
                showValidationError('#username', 'Username is required');
                isValid = false;
            } else {
                clearValidationError('#username');
            }
            
            // Validate password
            if ($('#password').val() === '') {
                showValidationError('#password', 'Password is required');
                isValid = false;
            } else {
                clearValidationError('#password');
            }
            
            if (!isValid) {
                e.preventDefault();
            }
        });
    }
    
    /**
     * Contact Form Validation
     */
    if ($('#contactForm').length) {
        $('#contactForm').on('submit', function(e) {
            let isValid = true;
            
            // Validate name
            if ($('#name').val().trim() === '') {
                showValidationError('#name', 'Name is required');
                isValid = false;
            } else {
                clearValidationError('#name');
            }
            
            // Validate email
            const email = $('#email').val().trim();
            if (email === '') {
                showValidationError('#email', 'Email is required');
                isValid = false;
            } else if (!isValidEmail(email)) {
                showValidationError('#email', 'Please enter a valid email address');
                isValid = false;
            } else {
                clearValidationError('#email');
            }
            
            // Validate subject
            if ($('#subject').val().trim() === '') {
                showValidationError('#subject', 'Subject is required');
                isValid = false;
            } else {
                clearValidationError('#subject');
            }
            
            // Validate message
            if ($('#message').val().trim() === '') {
                showValidationError('#message', 'Message is required');
                isValid = false;
            } else {
                clearValidationError('#message');
            }
            
            if (!isValid) {
                e.preventDefault();
            }
        });
    }
});
