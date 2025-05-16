<?php
/**
 * Contact Page
 *
 * This file provides a contact form for users to send messages to the system administrators.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Contact Us';

// Set sidebar flag
$show_sidebar = false;

// Additional CSS files
$additional_css = [
    'css/global-styles.css'
];

// Additional JavaScript files
$additional_js = [
    'js/main.js'
];

// Initialize variables
$success_message = '';
$error_message = '';

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $error_message = "Invalid form submission. Please try again.";
        $logger->logSecurityEvent("Invalid CSRF token in contact form", 'warning');
    } else {
        $name = $security->sanitizeInput($_POST['name']);
        $email = $security->sanitizeInput($_POST['email']);
        $subject = $security->sanitizeInput($_POST['subject']);
        $message = $security->sanitizeInput($_POST['message']);
        
        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Please enter a valid email address.";
        } else {
            try {
                // Insert contact message into database
                $sql = "INSERT INTO contact_messages (name, email, subject, message, status, created_at) 
                        VALUES (?, ?, ?, ?, 'new', NOW())";
                $stmt = $db->prepare($sql);
                $stmt->execute([$name, $email, $subject, $message]);
                
                $success_message = "Your message has been sent successfully. We will get back to you soon.";
                
                // Log the contact form submission
                $logger->logSecurityEvent("Contact form submitted by: $email", 'info');
                
                // Set flash message
                $session->setFlashMessage("Your message has been sent successfully. We will get back to you soon.", "success");
                
                // Redirect to avoid form resubmission
                redirect("contact_new.php");
                
            } catch (Exception $e) {
                $error_message = "An error occurred while sending your message. Please try again later.";
                error_log("Contact form error: " . $e->getMessage());
            }
        }
    }
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'additional_css' => $additional_css,
    'additional_js' => $additional_js,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="container">
    <div class="row">
        <div class="col-12">
            <h1 class="my-4">Contact Us</h1>
            <p class="lead">We're here to help! Please fill out the form below to get in touch with us.</p>
        </div>
    </div>
    
    <div class="row">
        <!-- Contact Information -->
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h3 class="card-title mb-0">Contact Information</h3>
                </div>
                <div class="card-body">
                    <div class="contact-info">
                        <p><i class="fa fa-map-marker text-primary"></i> <strong>Address:</strong><br>
                        Civil Registry Office<br>
                        Main Street, Addis Ababa, Ethiopia</p>
                        
                        <p><i class="fa fa-phone text-primary"></i> <strong>Phone:</strong><br>
                        +251 123 456 789</p>
                        
                        <p><i class="fa fa-envelope text-primary"></i> <strong>Email:</strong><br>
                        info@cvrs.gov.et</p>
                        
                        <p><i class="fa fa-clock-o text-primary"></i> <strong>Working Hours:</strong><br>
                        Monday - Friday: 8:00 AM - 5:00 PM<br>
                        Saturday: 9:00 AM - 1:00 PM</p>
                    </div>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h3 class="card-title mb-0">Quick Links</h3>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled">
                        <li class="mb-2"><i class="fa fa-angle-right text-primary"></i> <a href="about_system.php">About Us</a></li>
                        <li class="mb-2"><i class="fa fa-angle-right text-primary"></i> <a href="#">Registration Guidelines</a></li>
                        <li class="mb-2"><i class="fa fa-angle-right text-primary"></i> <a href="#">FAQ</a></li>
                        <li class="mb-2"><i class="fa fa-angle-right text-primary"></i> <a href="#">Privacy Policy</a></li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Contact Form -->
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h3 class="card-title mb-0">Send us a Message</h3>
                </div>
                <div class="card-body">
                    <?php if ($success_message): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
                    <?php endif; ?>
                    <?php if ($error_message): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
                    <?php endif; ?>
                    <form method="post" action="contact_new.php">
                        <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                        <div class="form-group row">
                            <label class="col-sm-2 col-form-label">Name</label>
                            <div class="col-sm-10">
                                <input type="text" class="form-control" name="name" required 
                                       pattern="[A-Za-z\s]{2,50}" 
                                       title="Name should contain only letters and spaces (2-50 characters)">
                            </div>
                        </div>
                        <div class="form-group row">
                            <label class="col-sm-2 col-form-label">Email</label>
                            <div class="col-sm-10">
                                <input type="email" class="form-control" name="email" required>
                            </div>
                        </div>
                        <div class="form-group row">
                            <label class="col-sm-2 col-form-label">Subject</label>
                            <div class="col-sm-10">
                                <input type="text" class="form-control" name="subject" required 
                                       maxlength="100">
                            </div>
                        </div>
                        <div class="form-group row">
                            <label class="col-sm-2 col-form-label">Message</label>
                            <div class="col-sm-10">
                                <textarea class="form-control" name="message" rows="5" required 
                                          maxlength="1000"></textarea>
                            </div>
                        </div>
                        <div class="form-group row">
                            <div class="col-sm-10 offset-sm-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-paper-plane"></i> Send Message
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Map -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h3 class="card-title mb-0">Location Map</h3>
                </div>
                <div class="card-body">
                    <div class="embed-responsive embed-responsive-16by9">
                        <iframe class="embed-responsive-item" src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3940.798950441877!2d38.7578!3d9.0222!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zOMKwMTUnMDAuMCJOIDM0wrAzMyc0Ny41IkU!5e0!3m2!1sen!2set!4v1234567890" allowfullscreen></iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Custom Styles -->
<style>
.contact-info p {
    margin-bottom: 15px;
}
.contact-info i {
    margin-right: 10px;
    width: 20px;
}
.list-unstyled i {
    margin-right: 5px;
}
</style>

<?php
// Include footer template
include_template('global_footer', [
    'additional_js' => $additional_js
]);
?>
