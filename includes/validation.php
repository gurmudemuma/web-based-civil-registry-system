<?php
/**
 * Form Validation Class
 *
 * This class provides comprehensive validation for form inputs
 * with specific validation rules for Ethiopian context.
 */

class Validator {
    /**
     * @var array Validation errors
     */
    private $errors = [];
    
    /**
     * @var array Data to validate
     */
    private $data = [];
    
    /**
     * Constructor
     *
     * @param array $data Data to validate
     */
    public function __construct($data) {
        $this->data = $data;
    }
    
    /**
     * Check if a field is required
     *
     * @param string $field Field name
     * @param string $message Custom error message
     * @return $this
     */
    public function required($field, $message = null) {
        if (!isset($this->data[$field]) || trim($this->data[$field]) === '') {
            $this->errors[$field] = $message ?? "The $field field is required.";
        }
        return $this;
    }
    
    /**
     * Check if a field has a minimum length
     *
     * @param string $field Field name
     * @param int $length Minimum length
     * @param string $message Custom error message
     * @return $this
     */
    public function minLength($field, $length, $message = null) {
        if (isset($this->data[$field]) && strlen(trim($this->data[$field])) < $length) {
            $this->errors[$field] = $message ?? "The $field field must be at least $length characters.";
        }
        return $this;
    }
    
    /**
     * Check if a field has a maximum length
     *
     * @param string $field Field name
     * @param int $length Maximum length
     * @param string $message Custom error message
     * @return $this
     */
    public function maxLength($field, $length, $message = null) {
        if (isset($this->data[$field]) && strlen(trim($this->data[$field])) > $length) {
            $this->errors[$field] = $message ?? "The $field field must not exceed $length characters.";
        }
        return $this;
    }
    
    /**
     * Check if a field is a valid email
     *
     * @param string $field Field name
     * @param string $message Custom error message
     * @return $this
     */
    public function email($field, $message = null) {
        if (isset($this->data[$field]) && !empty($this->data[$field])) {
            if (!filter_var($this->data[$field], FILTER_VALIDATE_EMAIL)) {
                $this->errors[$field] = $message ?? "The $field field must be a valid email address.";
            }
        }
        return $this;
    }
    
    /**
     * Check if a field is a valid date
     *
     * @param string $field Field name
     * @param string $format Date format
     * @param string $message Custom error message
     * @return $this
     */
    public function date($field, $format = 'Y-m-d', $message = null) {
        if (isset($this->data[$field]) && !empty($this->data[$field])) {
            $date = DateTime::createFromFormat($format, $this->data[$field]);
            if (!$date || $date->format($format) !== $this->data[$field]) {
                $this->errors[$field] = $message ?? "The $field field must be a valid date in format $format.";
            }
        }
        return $this;
    }
    
    /**
     * Check if a date is not in the future
     *
     * @param string $field Field name
     * @param string $format Date format
     * @param string $message Custom error message
     * @return $this
     */
    public function notFutureDate($field, $format = 'Y-m-d', $message = null) {
        if (isset($this->data[$field]) && !empty($this->data[$field])) {
            $date = DateTime::createFromFormat($format, $this->data[$field]);
            $today = new DateTime();
            
            if ($date && $date > $today) {
                $this->errors[$field] = $message ?? "The $field field cannot be a future date.";
            }
        }
        return $this;
    }
    
    /**
     * Check if a field is a valid Ethiopian phone number
     *
     * @param string $field Field name
     * @param string $message Custom error message
     * @return $this
     */
    public function ethiopianPhone($field, $message = null) {
        if (isset($this->data[$field]) && !empty($this->data[$field])) {
            // Ethiopian phone numbers are 10 digits starting with 09
            if (!preg_match('/^09\d{8}$/', $this->data[$field])) {
                $this->errors[$field] = $message ?? "The $field field must be a valid Ethiopian phone number (e.g., 0912345678).";
            }
        }
        return $this;
    }
    
    /**
     * Check if a field is a valid Ethiopian ID number
     *
     * @param string $field Field name
     * @param string $message Custom error message
     * @return $this
     */
    public function ethiopianID($field, $message = null) {
        if (isset($this->data[$field]) && !empty($this->data[$field])) {
            // Ethiopian ID validation logic (simplified for example)
            if (!preg_match('/^[A-Z0-9]{10,14}$/', $this->data[$field])) {
                $this->errors[$field] = $message ?? "The $field field must be a valid Ethiopian ID number.";
            }
        }
        return $this;
    }
    
    /**
     * Check if a field matches another field
     *
     * @param string $field Field name
     * @param string $match_field Field to match against
     * @param string $message Custom error message
     * @return $this
     */
    public function matches($field, $match_field, $message = null) {
        if (isset($this->data[$field]) && isset($this->data[$match_field])) {
            if ($this->data[$field] !== $this->data[$match_field]) {
                $this->errors[$field] = $message ?? "The $field field must match the $match_field field.";
            }
        }
        return $this;
    }
    
    /**
     * Check if a field is in a list of allowed values
     *
     * @param string $field Field name
     * @param array $allowed_values Allowed values
     * @param string $message Custom error message
     * @return $this
     */
    public function inList($field, $allowed_values, $message = null) {
        if (isset($this->data[$field]) && !empty($this->data[$field])) {
            if (!in_array($this->data[$field], $allowed_values)) {
                $this->errors[$field] = $message ?? "The $field field must be one of: " . implode(', ', $allowed_values) . ".";
            }
        }
        return $this;
    }
    
    /**
     * Check if a field is numeric
     *
     * @param string $field Field name
     * @param string $message Custom error message
     * @return $this
     */
    public function numeric($field, $message = null) {
        if (isset($this->data[$field]) && !empty($this->data[$field])) {
            if (!is_numeric($this->data[$field])) {
                $this->errors[$field] = $message ?? "The $field field must be a number.";
            }
        }
        return $this;
    }
    
    /**
     * Check if a field is an integer
     *
     * @param string $field Field name
     * @param string $message Custom error message
     * @return $this
     */
    public function integer($field, $message = null) {
        if (isset($this->data[$field]) && !empty($this->data[$field])) {
            if (!filter_var($this->data[$field], FILTER_VALIDATE_INT)) {
                $this->errors[$field] = $message ?? "The $field field must be an integer.";
            }
        }
        return $this;
    }
    
    /**
     * Check if a field is greater than a minimum value
     *
     * @param string $field Field name
     * @param int|float $min Minimum value
     * @param string $message Custom error message
     * @return $this
     */
    public function min($field, $min, $message = null) {
        if (isset($this->data[$field]) && !empty($this->data[$field])) {
            if (is_numeric($this->data[$field]) && $this->data[$field] < $min) {
                $this->errors[$field] = $message ?? "The $field field must be at least $min.";
            }
        }
        return $this;
    }
    
    /**
     * Check if a field is less than a maximum value
     *
     * @param string $field Field name
     * @param int|float $max Maximum value
     * @param string $message Custom error message
     * @return $this
     */
    public function max($field, $max, $message = null) {
        if (isset($this->data[$field]) && !empty($this->data[$field])) {
            if (is_numeric($this->data[$field]) && $this->data[$field] > $max) {
                $this->errors[$field] = $message ?? "The $field field must not exceed $max.";
            }
        }
        return $this;
    }
    
    /**
     * Get all validation errors
     *
     * @return array Validation errors
     */
    public function getErrors() {
        return $this->errors;
    }
    
    /**
     * Get error for a specific field
     *
     * @param string $field Field name
     * @return string|null Error message or null if no error
     */
    public function getError($field) {
        return $this->errors[$field] ?? null;
    }
    
    /**
     * Check if validation passes
     *
     * @return bool True if validation passes
     */
    public function passes() {
        return empty($this->errors);
    }
    
    /**
     * Check if validation fails
     *
     * @return bool True if validation fails
     */
    public function fails() {
        return !$this->passes();
    }
}
?>
