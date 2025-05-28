# CVRS Form Styling Guide

This guide provides instructions for implementing the standardized form styling throughout the Civil and Vital Event Registration System (CVRS).

## Table of Contents

1. [Introduction](#introduction)
2. [Including Required Files](#including-required-files)
3. [Basic Form Structure](#basic-form-structure)
4. [Form Elements](#form-elements)
5. [Form Validation](#form-validation)
6. [Responsive Design](#responsive-design)
7. [Best Practices](#best-practices)

## Introduction

All forms in the CVRS should follow a consistent, clean, and visually appealing design. This guide explains how to implement the standardized form styling to ensure consistency across the system.

## Including Required Files

To use the standardized form styling, include the following files in your PHP page:

```php
<!-- In the <head> section -->
<link href="css/bootstrap.min.css" rel="stylesheet">
<link href="css/form-styles.css" rel="stylesheet">
<link href="font-awesome/css/font-awesome.min.css" rel="stylesheet" type="text/css">

<!-- Before closing </body> tag -->
<script src="js/form-helpers.js"></script>
```

## Basic Form Structure

All forms should follow this basic structure:

```html
<div class="form-container">
    <!-- Form Title Section -->
    <div class="form-header">
        <h2 class="form-title">Form Title</h2>
        <p class="form-description">Brief description of the form.</p>
    </div>
    
    <!-- Form Content -->
    <form method="post" action="process_form.php" class="needs-validation" novalidate>
        <!-- CSRF Protection -->
        <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
        
        <!-- Form fields go here -->
        
        <!-- Form Actions -->
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Submit</button>
            <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>
</div>
```

## Form Elements

### Text Inputs with Icons

Always place icons on the same line as their respective text fields:

```html
<div class="form-group">
    <label for="username">Username</label>
    <div class="input-group">
        <span class="input-group-text"><i class="fa fa-user"></i></span>
        <input type="text" name="username" id="username" class="form-control" 
               placeholder="Enter username" required>
    </div>
</div>
```

### Password Fields with Toggle

Password fields should include a toggle to show/hide the password:

```html
<div class="form-group">
    <label for="password">Password</label>
    <div class="input-group">
        <span class="input-group-text"><i class="fa fa-lock"></i></span>
        <input type="password" name="password" id="password" class="form-control" 
               placeholder="Enter password" required>
        <span class="input-group-text password-toggle" data-target="password" style="cursor: pointer;">
            <i class="fa fa-eye" id="toggleIcon"></i>
        </span>
    </div>
</div>
```

### Select Dropdowns

```html
<div class="form-group">
    <label for="select_field">Select Option</label>
    <select name="select_field" id="select_field" class="form-control" required>
        <option value="">Select an option</option>
        <option value="option1">Option 1</option>
        <option value="option2">Option 2</option>
    </select>
</div>
```

### Checkboxes and Radio Buttons

```html
<!-- Checkbox -->
<div class="form-group form-check">
    <input type="checkbox" class="form-check-input" id="checkbox" name="checkbox">
    <label class="form-check-label" for="checkbox">Checkbox Label</label>
</div>

<!-- Radio Buttons -->
<div class="form-group">
    <label>Radio Options</label>
    <div class="form-check">
        <input type="radio" class="form-check-input" id="radio1" name="radio_group" value="option1">
        <label class="form-check-label" for="radio1">Option 1</label>
    </div>
    <div class="form-check">
        <input type="radio" class="form-check-input" id="radio2" name="radio_group" value="option2">
        <label class="form-check-label" for="radio2">Option 2</label>
    </div>
</div>
```

### Date Inputs

```html
<div class="form-group">
    <label for="date_field">Date</label>
    <div class="input-group">
        <span class="input-group-text"><i class="fa fa-calendar"></i></span>
        <input type="date" name="date_field" id="date_field" class="form-control">
    </div>
</div>
```

## Form Validation

Add the `needs-validation` class to the form and `novalidate` attribute to enable custom validation:

```html
<form method="post" action="process.php" class="needs-validation" novalidate>
```

For each field that requires validation, add the `required` attribute and an `invalid-feedback` div:

```html
<div class="form-group">
    <label for="required_field">Required Field</label>
    <input type="text" name="required_field" id="required_field" class="form-control" required>
    <div class="invalid-feedback">Please enter a value.</div>
</div>
```

## Responsive Design

The form styling is already responsive, but consider these additional tips:

- For mobile devices, use a single column layout
- For complex forms, group related fields into sections
- Use the `form-section` class to create visual separation between sections

```html
<div class="form-section">
    <h3 class="form-section-title">Personal Information</h3>
    <!-- Form fields for personal information -->
</div>

<div class="form-section">
    <h3 class="form-section-title">Contact Information</h3>
    <!-- Form fields for contact information -->
</div>
```

## Best Practices

1. Always place icons on the same line as their respective text fields
2. Use consistent spacing between form elements
3. Group related fields together
4. Provide clear labels for all form fields
5. Include placeholder text for guidance
6. Implement proper validation with helpful error messages
7. Use appropriate input types (email, tel, date, etc.)
8. Ensure all forms are accessible (proper labels, ARIA attributes)
9. Test forms on different screen sizes

For a complete example, refer to the `templates/form_template.php` file.
