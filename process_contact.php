<?php
/**
 * Process contact form submission
 *
 * This file handles the contact form submission, validates the input,
 * sends an email, and stores the message in the database.
 */

session_start();

// Include required files
require_once 'includes/config.php';
require_once 'includes/utilities.php';
require_once 'db/connection.php';
require_once 'includes/security.php';

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get and sanitize form data
    $name = sanitize_input($_POST["name"]);
    $email = validate_input($_POST["email"], 'email');
    $subject = sanitize_input($_POST["subject"]);
    $message = sanitize_input($_POST["message"]);

    // Validate email
    if (!$email) {
        redirect_with_message('contact.php', 'Invalid email format', 'error');
    }

    // Prepare email content
    $to = "info@gtcvers.gov.et";
    $email_subject = "Contact Form: " . $subject;

    $email_content = "Name: $name\n";
    $email_content .= "Email: $email\n\n";
    $email_content .= "Message:\n$message\n";

    // Email headers
    $headers = "From: $email\r\n";
    $headers .= "Reply-To: $email\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    try {
        // Send email
        if (mail($to, $email_subject, $email_content, $headers)) {
            // Store message in database using PDO
            $data = [
                'name' => $name,
                'email' => $email,
                'subject' => $subject,
                'message' => $message,
                'status' => 'new',
                'submission_date' => date('Y-m-d H:i:s')
            ];

            $message_id = insert_record('contact_messages', $data);

            if ($message_id) {
                // Log the successful submission
                log_security_event("Contact form submitted by: $email", 'info');
                redirect_with_message('contact.php', 'Thank you for your message. We will get back to you soon.', 'success');
            } else {
                redirect_with_message('contact.php', 'Error storing message. Please try again later.', 'error');
            }
        } else {
            redirect_with_message('contact.php', 'Error sending message. Please try again later.', 'error');
        }
    } catch (Exception $e) {
        error_log("Contact form error: " . $e->getMessage());
        redirect_with_message('contact.php', 'An error occurred. Please try again later.', 'error');
    }
} else {
    // If someone tries to access this file directly
    redirect('contact.php');
}
?>