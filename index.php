<?php
/**
 * Civil and Vital Event Registration System
 *
 * Main landing page for the system.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Home';

// Set sidebar flag (don't show sidebar on landing page)
$show_sidebar = false;

// Additional CSS files
$additional_css = [
    'css/global-styles.css'
];

// Additional JavaScript files
$additional_js = [
    'js/main.js'
];

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'additional_css' => $additional_css,
    'additional_js' => $additional_js,
    'show_sidebar' => $show_sidebar
]);
?>

<!-- Hero Section -->
<div class="jumbotron">
    <div class="container">
        <h1 class="display-4">Civil and Vital Event Registration System</h1>
        <p class="lead">A comprehensive system for managing birth, death, marriage, and divorce registrations in Ethiopia.</p>
        <?php if ($session->isLoggedIn()): ?>
            <div class="row">
                <div class="col-md-6">
                    <?php if ($session->isAdmin()): ?>
                        <a class="btn btn-primary btn-lg mb-2 mr-2" href="admin_dashboard.php" role="button">
                            <i class="fa fa-dashboard"></i> Admin Dashboard
                        </a>
                    <?php elseif ($session->isTownAdmin()): ?>
                        <a class="btn btn-primary btn-lg mb-2 mr-2" href="town_dashboard.php" role="button">
                            <i class="fa fa-dashboard"></i> Town Dashboard
                        </a>
                    <?php elseif ($session->isKebeleAdmin()): ?>
                        <a class="btn btn-primary btn-lg mb-2 mr-2" href="kebele_dashboard.php" role="button">
                            <i class="fa fa-dashboard"></i> Kebele Dashboard
                        </a>
                    <?php else: ?>
                        <a class="btn btn-primary btn-lg mb-2 mr-2" href="resident_dashboard.php" role="button">
                            <i class="fa fa-dashboard"></i> Resident Dashboard
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($session->isAdmin() || $session->isTownAdmin() || $session->isKebeleAdmin()): ?>
                <div class="row mt-3">
                    <div class="col-md-12">
                        <h5>Quick Registration Links:</h5>
                    </div>
                    <div class="col-md-3">
                        <a href="birth_registration_form.php" class="btn btn-outline-primary btn-block">
                            <i class="fa fa-child"></i> Birth Registration
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="death_registration_form.php" class="btn btn-outline-danger btn-block">
                            <i class="fa fa-plus-square"></i> Death Registration
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="marriage_registration_form.php" class="btn btn-outline-success btn-block">
                            <i class="fa fa-heart"></i> Marriage Registration
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="divorce_registration_form.php" class="btn btn-outline-warning btn-block">
                            <i class="fa fa-chain-broken"></i> Divorce Registration
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <p>
                <a class="btn btn-success btn-lg" href="#services" role="button">Get Started <i class="fa fa-arrow-down"></i></a>
                <a class="btn btn-primary btn-lg" href="login_page.php" role="button">Login <i class="fa fa-sign-in"></i></a>
            </p>
        <?php endif; ?>
    </div>
</div>

<!-- Main Content -->
<div class="container">
    <!-- Registration Types Section -->
    <div id="services" class="row mb-5">
        <div class="col-12">
            <h2 class="text-center mb-4">Our Registration Services</h2>
        </div>

        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <i class="fa fa-child fa-4x text-primary mb-3"></i>
                    <h3 class="card-title">Birth Registration</h3>
                    <p class="card-text">Register newborns and obtain official birth certificates.</p>
                </div>
                <div class="card-footer bg-white border-0 text-center">
                    <?php if ($session->isLoggedIn()): ?>
                        <?php if ($session->isAdmin() || $session->isTownAdmin() || $session->isKebeleAdmin()): ?>
                            <a href="birth_registration_form.php" class="btn btn-outline-primary">Register Birth</a>
                        <?php else: ?>
                            <a href="birth_registration_form.php" class="btn btn-outline-primary">Register Birth</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="login_page.php?redirect=birth_registration_form.php" class="btn btn-outline-primary">Register Birth</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <i class="fa fa-plus-square fa-4x text-danger mb-3"></i>
                    <h3 class="card-title">Death Registration</h3>
                    <p class="card-text">Register deaths and obtain official death certificates.</p>
                </div>
                <div class="card-footer bg-white border-0 text-center">
                    <?php if ($session->isLoggedIn()): ?>
                        <?php if ($session->isAdmin() || $session->isTownAdmin() || $session->isKebeleAdmin()): ?>
                            <a href="death_registration_form.php" class="btn btn-outline-danger">Register Death</a>
                        <?php else: ?>
                            <a href="death_registration_form.php" class="btn btn-outline-danger">Register Death</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="login_page.php?redirect=death_registration_form.php" class="btn btn-outline-danger">Register Death</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <i class="fa fa-heart fa-4x text-success mb-3"></i>
                    <h3 class="card-title">Marriage Registration</h3>
                    <p class="card-text">Register marriages and obtain official marriage certificates.</p>
                </div>
                <div class="card-footer bg-white border-0 text-center">
                    <?php if ($session->isLoggedIn()): ?>
                        <?php if ($session->isAdmin() || $session->isTownAdmin() || $session->isKebeleAdmin()): ?>
                            <a href="marriage_registration_form.php" class="btn btn-outline-success">Register Marriage</a>
                        <?php else: ?>
                            <a href="marriage_registration_form.php" class="btn btn-outline-success">Register Marriage</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="login_page.php?redirect=marriage_registration_form.php" class="btn btn-outline-success">Register Marriage</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <i class="fa fa-chain-broken fa-4x text-warning mb-3"></i>
                    <h3 class="card-title">Divorce Registration</h3>
                    <p class="card-text">Register divorces and obtain official divorce certificates.</p>
                </div>
                <div class="card-footer bg-white border-0 text-center">
                    <?php if ($session->isLoggedIn()): ?>
                        <?php if ($session->isAdmin() || $session->isTownAdmin() || $session->isKebeleAdmin()): ?>
                            <a href="divorce_registration_form.php" class="btn btn-outline-warning">Register Divorce</a>
                        <?php else: ?>
                            <a href="divorce_registration_form.php" class="btn btn-outline-warning">Register Divorce</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="login_page.php?redirect=divorce_registration_form.php" class="btn btn-outline-warning">Register Divorce</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- How It Works Section -->
    <div class="row mb-5">
        <div class="col-12">
            <h2 class="text-center mb-4">How It Works</h2>
        </div>

        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body text-center">
                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 80px; height: 80px;">
                        <h2>1</h2>
                    </div>
                    <h3 class="card-title">Submit Application</h3>
                    <p class="card-text">Fill out the registration form with accurate information and submit it to your local Kebele office.</p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body text-center">
                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 80px; height: 80px;">
                        <h2>2</h2>
                    </div>
                    <h3 class="card-title">Verification Process</h3>
                    <p class="card-text">Your application will be verified by the Kebele Admin and approved by the Town Admin.</p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body text-center">
                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 80px; height: 80px;">
                        <h2>3</h2>
                    </div>
                    <h3 class="card-title">Receive Certificate</h3>
                    <p class="card-text">Once approved, you can request and receive your official certificate.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Benefits Section -->
    <div class="row mb-5">
        <div class="col-12">
            <h2 class="text-center mb-4">Benefits of Registration</h2>
        </div>

        <div class="col-md-6">
            <div class="media mb-4">
                <i class="fa fa-check-circle fa-2x text-success mr-3 mt-1"></i>
                <div class="media-body">
                    <h4>Legal Identity</h4>
                    <p>Provides legal proof of identity, citizenship, and family relationships.</p>
                </div>
            </div>

            <div class="media mb-4">
                <i class="fa fa-check-circle fa-2x text-success mr-3 mt-1"></i>
                <div class="media-body">
                    <h4>Access to Services</h4>
                    <p>Enables access to education, healthcare, social services, and other government benefits.</p>
                </div>
            </div>

            <div class="media mb-4">
                <i class="fa fa-check-circle fa-2x text-success mr-3 mt-1"></i>
                <div class="media-body">
                    <h4>Property Rights</h4>
                    <p>Establishes legal rights to inheritance, property rights, and other assets.</p>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="media mb-4">
                <i class="fa fa-check-circle fa-2x text-success mr-3 mt-1"></i>
                <div class="media-body">
                    <h4>Statistical Data</h4>
                    <p>Contributes to national statistics for better planning and policy development.</p>
                </div>
            </div>

            <div class="media mb-4">
                <i class="fa fa-check-circle fa-2x text-success mr-3 mt-1"></i>
                <div class="media-body">
                    <h4>Legal Protection</h4>
                    <p>Provides legal protection for children, spouses, and other family members.</p>
                </div>
            </div>

            <div class="media mb-4">
                <i class="fa fa-check-circle fa-2x text-success mr-3 mt-1"></i>
                <div class="media-body">
                    <h4>International Recognition</h4>
                    <p>Facilitates international travel, immigration, and recognition of legal status abroad.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- FAQ Section -->
    <div class="row mb-5">
        <div class="col-12">
            <h2 class="text-center mb-4">Frequently Asked Questions</h2>
        </div>

        <div class="col-md-6">
            <div class="card mb-3">
                <div class="card-header bg-light">
                    <h5 class="mb-0">What documents do I need for birth registration?</h5>
                </div>
                <div class="card-body">
                    <p>For birth registration, you typically need the parents' IDs, any hospital records of the birth, and the child's information. The exact requirements may vary by location.</p>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header bg-light">
                    <h5 class="mb-0">How long does the registration process take?</h5>
                </div>
                <div class="card-body">
                    <p>The registration process typically takes 7-14 days, depending on the verification and approval process at your local Kebele and Town offices.</p>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header bg-light">
                    <h5 class="mb-0">Can I register a birth that occurred years ago?</h5>
                </div>
                <div class="card-body">
                    <p>Yes, you can register a birth that occurred in the past, but additional documentation and verification may be required. There might also be a late registration fee.</p>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card mb-3">
                <div class="card-header bg-light">
                    <h5 class="mb-0">How do I get a copy of a lost certificate?</h5>
                </div>
                <div class="card-body">
                    <p>You can request a replacement certificate through your local Kebele office. You'll need to provide identification and may need to pay a replacement fee.</p>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header bg-light">
                    <h5 class="mb-0">Is there a fee for registration?</h5>
                </div>
                <div class="card-body">
                    <p>Basic registration is typically free, but there may be fees for certificate issuance, late registration, or replacement certificates. Check with your local office for specific fee information.</p>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header bg-light">
                    <h5 class="mb-0">Can I register online?</h5>
                </div>
                <div class="card-body">
                    <p>Yes, this system allows you to submit registration applications online. However, verification may still require in-person visits to your local Kebele office.</p>
                </div>
            </div>
        </div>
    </div>

    <?php
    // Only show development accounts in development environment
    $is_development = (defined('ENVIRONMENT') && ENVIRONMENT === 'development') ||
                     (!defined('ENVIRONMENT') && $_SERVER['SERVER_NAME'] === 'localhost');

    if ($is_development):
    ?>
    <!-- Development Accounts Section -->
    <div class="row mb-5">
        <div class="col-12">
            <h2 class="text-center mb-4">Development Accounts</h2>
            <div class="alert alert-warning text-center">
                <i class="fa fa-exclamation-triangle"></i> These accounts are for development purposes only. Do not use in production.
            </div>
        </div>

        <div class="col-md-3">
            <div class="card mb-3">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Admin</h5>
                </div>
                <div class="card-body">
                    <p><strong>Username:</strong> admin</p>
                    <p><strong>Password:</strong> admin123</p>
                    <p class="text-muted small">System administrator with full access to all features.</p>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card mb-3">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">Town Admin</h5>
                </div>
                <div class="card-body">
                    <p><strong>Username:</strong> town_admin</p>
                    <p><strong>Password:</strong> town123</p>
                    <p class="text-muted small">Town administrator with access to town-level features.</p>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card mb-3">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">Kebele Admin</h5>
                </div>
                <div class="card-body">
                    <p><strong>Username:</strong> kebele_admin</p>
                    <p><strong>Password:</strong> kebele123</p>
                    <p class="text-muted small">Kebele administrator with access to kebele-level features.</p>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card mb-3">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0">Resident</h5>
                </div>
                <div class="card-body">
                    <p><strong>Username:</strong> resident</p>
                    <p><strong>Password:</strong> resident123</p>
                    <p class="text-muted small">Regular resident with access to resident-level features.</p>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Contact Section -->
    <div class="row mb-5">
        <div class="col-12">
            <h2 class="text-center mb-4">Contact Us</h2>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <h3 class="card-title">Get in Touch</h3>
                    <p class="card-text">If you have any questions or need assistance with the registration process, please contact us.</p>

                    <form action="contact_process.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">

                        <div class="form-group">
                            <label for="name">Name</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>

                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>

                        <div class="form-group">
                            <label for="subject">Subject</label>
                            <input type="text" class="form-control" id="subject" name="subject" required>
                        </div>

                        <div class="form-group">
                            <label for="message">Message</label>
                            <textarea class="form-control" id="message" name="message" rows="4" required></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">Send Message</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <h3 class="card-title">Contact Information</h3>
                    <p class="card-text">You can also reach us through the following channels:</p>

                    <ul class="list-unstyled">
                        <li class="mb-3">
                            <i class="fa fa-map-marker fa-fw text-primary"></i>
                            123 Main Street, Addis Ababa, Ethiopia
                        </li>
                        <li class="mb-3">
                            <i class="fa fa-phone fa-fw text-primary"></i>
                            +251 123 456 789
                        </li>
                        <li class="mb-3">
                            <i class="fa fa-envelope fa-fw text-primary"></i>
                            info@cvrs.gov.et
                        </li>
                        <li class="mb-3">
                            <i class="fa fa-clock-o fa-fw text-primary"></i>
                            Monday - Friday: 8:00 AM - 5:00 PM
                        </li>
                    </ul>

                    <h4 class="mt-4">Follow Us</h4>
                    <div class="social-icons">
                        <a href="#" class="btn btn-outline-primary mr-2"><i class="fa fa-facebook"></i></a>
                        <a href="#" class="btn btn-outline-info mr-2"><i class="fa fa-twitter"></i></a>
                        <a href="#" class="btn btn-outline-danger mr-2"><i class="fa fa-instagram"></i></a>
                        <a href="#" class="btn btn-outline-success"><i class="fa fa-whatsapp"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Add smooth scrolling script
$smooth_scroll_js = <<<EOT
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Smooth scrolling for Get Started button
        const getStartedBtn = document.querySelector('a[href="#services"]');
        if (getStartedBtn) {
            getStartedBtn.addEventListener('click', function(e) {
                e.preventDefault();
                const servicesSection = document.querySelector('#services');
                if (servicesSection) {
                    servicesSection.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        }
    });
</script>
EOT;

// Include footer template
include_template('global_footer', [
    'additional_js' => $additional_js,
    'additional_footer' => $smooth_scroll_js
]);
?>
