<?php
/**
 * Enhanced Error Handler
 *
 * This file provides improved error handling with better logging,
 * user-friendly error messages, and error reporting.
 */

// Include required files
require_once __DIR__ . '/config.php';

// Error handler class
class ErrorHandler {
    private static $instance = null;
    private $display_errors = false;
    private $log_errors = true;
    private $error_log_file = '';
    private $error_types = [
        E_ERROR => 'Error',
        E_WARNING => 'Warning',
        E_PARSE => 'Parse Error',
        E_NOTICE => 'Notice',
        E_CORE_ERROR => 'Core Error',
        E_CORE_WARNING => 'Core Warning',
        E_COMPILE_ERROR => 'Compile Error',
        E_COMPILE_WARNING => 'Compile Warning',
        E_USER_ERROR => 'User Error',
        E_USER_WARNING => 'User Warning',
        E_USER_NOTICE => 'User Notice',
        E_STRICT => 'Strict Standards',
        E_RECOVERABLE_ERROR => 'Recoverable Error',
        E_DEPRECATED => 'Deprecated',
        E_USER_DEPRECATED => 'User Deprecated'
    ];
    
    // Private constructor to prevent direct instantiation
    private function __construct() {
        $this->display_errors = DISPLAY_ERRORS;
        $this->log_errors = true;
        $this->error_log_file = PATH_LOGS . '/error.log';
        
        // Create logs directory if it doesn't exist
        if (!file_exists(PATH_LOGS)) {
            mkdir(PATH_LOGS, 0755, true);
        }
        
        // Set error handler
        set_error_handler([$this, 'handleError']);
        
        // Set exception handler
        set_exception_handler([$this, 'handleException']);
        
        // Register shutdown function
        register_shutdown_function([$this, 'handleShutdown']);
    }
    
    // Get singleton instance
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    // Handle errors
    public function handleError($errno, $errstr, $errfile, $errline) {
        // Check if error should be reported
        if (!(error_reporting() & $errno)) {
            return false;
        }
        
        // Get error type
        $error_type = $this->error_types[$errno] ?? 'Unknown Error';
        
        // Format error message
        $error_message = sprintf(
            "[%s] %s: %s in %s on line %d",
            date(DATETIME_FORMAT),
            $error_type,
            $errstr,
            $errfile,
            $errline
        );
        
        // Log error
        if ($this->log_errors) {
            error_log($error_message, 3, $this->error_log_file);
        }
        
        // Display error
        if ($this->display_errors) {
            echo $this->formatErrorForDisplay($error_type, $errstr, $errfile, $errline);
        }
        
        // Don't execute PHP internal error handler
        return true;
    }
    
    // Handle exceptions
    public function handleException($exception) {
        // Format exception message
        $error_message = sprintf(
            "[%s] Uncaught Exception: %s in %s on line %d\nStack trace: %s",
            date(DATETIME_FORMAT),
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine(),
            $exception->getTraceAsString()
        );
        
        // Log exception
        if ($this->log_errors) {
            error_log($error_message, 3, $this->error_log_file);
        }
        
        // Display exception
        if ($this->display_errors) {
            echo $this->formatExceptionForDisplay($exception);
        } else {
            // Show generic error message
            echo $this->formatGenericErrorForDisplay();
        }
        
        exit(1);
    }
    
    // Handle shutdown
    public function handleShutdown() {
        $error = error_get_last();
        
        if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
            // Format error message
            $error_message = sprintf(
                "[%s] Fatal Error: %s in %s on line %d",
                date(DATETIME_FORMAT),
                $error['message'],
                $error['file'],
                $error['line']
            );
            
            // Log error
            if ($this->log_errors) {
                error_log($error_message, 3, $this->error_log_file);
            }
            
            // Display error
            if ($this->display_errors) {
                echo $this->formatFatalErrorForDisplay($error);
            } else {
                // Show generic error message
                echo $this->formatGenericErrorForDisplay();
            }
        }
    }
    
    // Format error for display
    private function formatErrorForDisplay($error_type, $errstr, $errfile, $errline) {
        $html = '<div style="background-color: #f8d7da; color: #721c24; padding: 15px; margin: 10px 0; border-radius: 4px;">';
        $html .= '<h3 style="margin-top: 0;">PHP ' . htmlspecialchars($error_type) . '</h3>';
        $html .= '<p><strong>Message:</strong> ' . htmlspecialchars($errstr) . '</p>';
        $html .= '<p><strong>File:</strong> ' . htmlspecialchars($errfile) . '</p>';
        $html .= '<p><strong>Line:</strong> ' . htmlspecialchars($errline) . '</p>';
        $html .= '</div>';
        
        return $html;
    }
    
    // Format exception for display
    private function formatExceptionForDisplay($exception) {
        $html = '<div style="background-color: #f8d7da; color: #721c24; padding: 15px; margin: 10px 0; border-radius: 4px;">';
        $html .= '<h3 style="margin-top: 0;">Uncaught Exception: ' . htmlspecialchars(get_class($exception)) . '</h3>';
        $html .= '<p><strong>Message:</strong> ' . htmlspecialchars($exception->getMessage()) . '</p>';
        $html .= '<p><strong>File:</strong> ' . htmlspecialchars($exception->getFile()) . '</p>';
        $html .= '<p><strong>Line:</strong> ' . htmlspecialchars($exception->getLine()) . '</p>';
        $html .= '<h4>Stack Trace:</h4>';
        $html .= '<pre style="background-color: #f5f5f5; padding: 10px; border-radius: 4px; overflow: auto;">';
        $html .= htmlspecialchars($exception->getTraceAsString());
        $html .= '</pre>';
        $html .= '</div>';
        
        return $html;
    }
    
    // Format fatal error for display
    private function formatFatalErrorForDisplay($error) {
        $html = '<div style="background-color: #f8d7da; color: #721c24; padding: 15px; margin: 10px 0; border-radius: 4px;">';
        $html .= '<h3 style="margin-top: 0;">Fatal Error</h3>';
        $html .= '<p><strong>Message:</strong> ' . htmlspecialchars($error['message']) . '</p>';
        $html .= '<p><strong>File:</strong> ' . htmlspecialchars($error['file']) . '</p>';
        $html .= '<p><strong>Line:</strong> ' . htmlspecialchars($error['line']) . '</p>';
        $html .= '</div>';
        
        return $html;
    }
    
    // Format generic error for display
    private function formatGenericErrorForDisplay() {
        $html = '<div style="background-color: #f8d7da; color: #721c24; padding: 15px; margin: 10px 0; border-radius: 4px; text-align: center;">';
        $html .= '<h3 style="margin-top: 0;">An error occurred</h3>';
        $html .= '<p>We apologize for the inconvenience. Please try again later or contact the administrator.</p>';
        $html .= '</div>';
        
        return $html;
    }
    
    // Log custom error
    public function logError($message, $level = 'error') {
        $error_message = sprintf(
            "[%s] %s: %s",
            date(DATETIME_FORMAT),
            strtoupper($level),
            $message
        );
        
        error_log($error_message, 3, $this->error_log_file);
    }
}

// Initialize error handler
$error_handler = ErrorHandler::getInstance();

// Function to log custom error
function log_error($message, $level = 'error') {
    global $error_handler;
    $error_handler->logError($message, $level);
}
?>
