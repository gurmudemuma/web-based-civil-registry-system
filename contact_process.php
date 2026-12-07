<?php
/**
 * Contact Process — handles the public contact form on index.php.
 * Created 2026-12-07: index.php posts here but the page did not exist
 * (404), so the contact form could never submit. Validates the CSRF token
 * the form carries, stores the message in contact_messages (canonical
 * columns), and redirects home with a success message. No login required.
 */
require_once 'includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
    redirect('index.php?msg=' . urlencode('Invalid form submission. Please try again.'));
}
$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$subject = isset($_POST['subject']) ? trim($_POST['subject']) : '';
$message = isset($_POST['message']) ? trim($_POST['message']) : '';
if ($name === '' || $email === '' || $subject === '' || $message === '') {
    redirect('index.php?msg=' . urlencode('All contact form fields are required.'));
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirect('index.php?msg=' . urlencode('Please enter a valid email address.'));
}
$id = $db->insert('contact_messages', [
    'name' => $name, 'email' => $email, 'subject' => $subject,
    'message' => $message, 'submission_date' => date('Y-m-d H:i:s'), 'status' => 'new',
]);
if ($id) {
    redirect('index.php?msg=' . urlencode('Thank you! Your message has been sent. We will get back to you soon.'));
}
redirect('index.php?msg=' . urlencode('Failed to send your message. Please try again.'));
