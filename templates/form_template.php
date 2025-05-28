<?php
/**
 * Form Template for CVRS
 * 
 * This is a standardized template for creating forms throughout the system.
 * Copy this template and modify it for specific form needs while maintaining
 * the clean visual style and structure.
 */
?>

<!-- Standard Form Container -->
<div class="form-container">
    <!-- Form Title Section -->
    <div class="form-header">
        <h2 class="form-title">Form Title</h2>
        <p class="form-description">Brief description of the form and its purpose.</p>
    </div>
    
    <!-- Form Content -->
    <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" class="needs-validation" novalidate>
        <!-- CSRF Protection -->
        <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
        
        <!-- Form Section (optional for grouping related fields) -->
        <div class="form-section">
            <h3 class="form-section-title">Section Title</h3>
            
            <!-- Text Input Example -->
            <div class="form-group">
                <label for="text_field">Text Field Label</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa fa-user"></i></span>
                    <input type="text" name="text_field" id="text_field" class="form-control" 
                           placeholder="Enter text" required>
                </div>
                <div class="invalid-feedback">Please enter a valid value.</div>
            </div>
            
            <!-- Password Input Example -->
            <div class="form-group">
                <label for="password_field">Password Field Label</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa fa-lock"></i></span>
                    <input type="password" name="password_field" id="password_field" class="form-control" 
                           placeholder="Enter password" required>
                    <span class="input-group-text password-toggle" data-target="password_field" style="cursor: pointer;">
                        <i class="fa fa-eye" id="toggleIcon"></i>
                    </span>
                </div>
                <div class="invalid-feedback">Please enter a password.</div>
            </div>
            
            <!-- Select Dropdown Example -->
            <div class="form-group">
                <label for="select_field">Select Field Label</label>
                <select name="select_field" id="select_field" class="form-control" required>
                    <option value="">Select an option</option>
                    <option value="option1">Option 1</option>
                    <option value="option2">Option 2</option>
                    <option value="option3">Option 3</option>
                </select>
                <div class="invalid-feedback">Please select an option.</div>
            </div>
            
            <!-- Textarea Example -->
            <div class="form-group">
                <label for="textarea_field">Textarea Field Label</label>
                <textarea name="textarea_field" id="textarea_field" class="form-control" 
                          placeholder="Enter text here" rows="4"></textarea>
            </div>
            
            <!-- Checkbox Example -->
            <div class="form-group form-check">
                <input type="checkbox" class="form-check-input" id="checkbox_field" name="checkbox_field">
                <label class="form-check-label" for="checkbox_field">Checkbox Label</label>
            </div>
            
            <!-- Radio Button Example -->
            <div class="form-group">
                <label>Radio Button Group Label</label>
                <div class="form-check">
                    <input type="radio" class="form-check-input" id="radio1" name="radio_group" value="option1">
                    <label class="form-check-label" for="radio1">Option 1</label>
                </div>
                <div class="form-check">
                    <input type="radio" class="form-check-input" id="radio2" name="radio_group" value="option2">
                    <label class="form-check-label" for="radio2">Option 2</label>
                </div>
            </div>
            
            <!-- Date Input Example -->
            <div class="form-group">
                <label for="date_field">Date Field Label</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa fa-calendar"></i></span>
                    <input type="date" name="date_field" id="date_field" class="form-control">
                </div>
            </div>
        </div>
        
        <!-- Another Form Section -->
        <div class="form-section">
            <h3 class="form-section-title">Another Section</h3>
            
            <!-- File Upload Example -->
            <div class="form-group">
                <label for="file_field">File Upload Label</label>
                <div class="custom-file">
                    <input type="file" class="custom-file-input" id="file_field" name="file_field">
                    <label class="custom-file-label" for="file_field">Choose file</label>
                </div>
            </div>
            
            <!-- Dynamic Fields Example -->
            <div class="form-group">
                <label>Dynamic Fields</label>
                <div id="dynamic-fields-container">
                    <!-- Template for dynamic fields will be cloned by JavaScript -->
                </div>
                <button type="button" id="add-field-button" class="btn btn-outline-secondary">
                    <i class="fa fa-plus"></i> Add Another Field
                </button>
            </div>
        </div>
        
        <!-- Form Actions -->
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fa fa-save"></i> Submit
            </button>
            <button type="reset" class="btn btn-secondary">
                <i class="fa fa-refresh"></i> Reset
            </button>
            <a href="index.php" class="btn btn-outline-secondary">
                <i class="fa fa-arrow-left"></i> Cancel
            </a>
        </div>
    </form>
</div>

<!-- Template for dynamic fields (hidden) -->
<template id="dynamic-field-template">
    <div class="dynamic-field form-group">
        <div class="input-group">
            <input type="text" name="dynamic_field[__INDEX__]" id="dynamic_field___INDEX__" class="form-control" placeholder="Enter value">
            <span class="input-group-text remove-field" style="cursor: pointer;">
                <i class="fa fa-times"></i>
            </span>
        </div>
    </div>
</template>

<!-- Include form helper JavaScript -->
<script src="js/form-helpers.js"></script>
<script>
    // Initialize dynamic fields functionality
    document.addEventListener('DOMContentLoaded', function() {
        initDynamicFields('dynamic-fields-container', 'add-field-button', 'dynamic-field-template');
    });
</script>
