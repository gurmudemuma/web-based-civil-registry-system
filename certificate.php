<?php
/**
 * Certificate Generator
 * 
 * This file handles the generation and display of certificates for birth, death, marriage, and divorce records.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Certificate';

// Initialize variables
$errors = [];
$success = '';
$certificate_html = '';
$certificate_data = null;

// Check if user is logged in
if (!isset($session) || !$session->isLoggedIn()) {
    redirect('login_page.php');
}

// Create certificate generator instance
$certificate_generator = new CertificateGenerator($db, $session, $security);

// Process request
if (isset($_GET['type']) && isset($_GET['id'])) {
    $type = $_GET['type'];
    $id = (int)$_GET['id'];
    
    // Validate certificate type
    $valid_types = ['birth', 'death', 'marriage', 'divorce'];
    if (!in_array(strtolower($type), $valid_types)) {
        $errors[] = 'Invalid certificate type';
    }
    
    // Validate record ID
    if ($id <= 0) {
        $errors[] = 'Invalid record ID';
    }
    
    if (empty($errors)) {
        // Check if certificate already exists
        $sql = "SELECT * FROM certificates WHERE certificate_type = ? AND record_id = ?";
        $existing_certificate = $db->getRecord($sql, [ucfirst($type), $id]);
        
        if ($existing_certificate) {
            // Get existing certificate
            $certificate_data = $certificate_generator->getCertificate($existing_certificate['certificate_id']);
            
            if (isset($certificate_data['error'])) {
                $errors[] = $certificate_data['error'];
            } else {
                $success = 'Certificate found';
                $certificate_html = $certificate_generator->renderCertificate($certificate_data);
            }
        } else {
            // Generate new certificate
            $certificate_data = $certificate_generator->generateCertificate($type, $id);
            
            if (isset($certificate_data['error'])) {
                $errors[] = $certificate_data['error'];
            } else {
                $success = 'Certificate generated successfully';
                
                // Get full certificate data
                $certificate_data = $certificate_generator->getCertificate($certificate_data['certificate_id']);
                $certificate_html = $certificate_generator->renderCertificate($certificate_data);
            }
        }
    }
} elseif (isset($_GET['certificate_id'])) {
    $certificate_id = (int)$_GET['certificate_id'];
    
    // Validate certificate ID
    if ($certificate_id <= 0) {
        $errors[] = 'Invalid certificate ID';
    }
    
    if (empty($errors)) {
        // Get certificate
        $certificate_data = $certificate_generator->getCertificate($certificate_id);
        
        if (isset($certificate_data['error'])) {
            $errors[] = $certificate_data['error'];
        } else {
            $success = 'Certificate found';
            $certificate_html = $certificate_generator->renderCertificate($certificate_data);
        }
    }
}

// If we have certificate HTML, display it directly
if (!empty($certificate_html)) {
    echo $certificate_html;
    exit;
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'additional_css' => [
        'css/certificate.css'
    ]
]);
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-12">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><?php echo $page_title; ?></h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group mr-2">
                        <a href="javascript:history.back()" class="btn btn-sm btn-outline-secondary">
                            <i class="fa fa-arrow-left"></i> Back
                        </a>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <h4 class="alert-heading">Error</h4>
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <h4 class="alert-heading">Success</h4>
                    <p><?php echo htmlspecialchars($success); ?></p>
                </div>
            <?php endif; ?>
            
            <?php if (empty($certificate_data)): ?>
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">Certificate Generator</h5>
                    </div>
                    <div class="card-body">
                        <p>Please select a record type and ID to generate a certificate:</p>
                        
                        <form method="get" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                            <div class="form-group mb-3">
                                <label for="type">Certificate Type</label>
                                <select class="form-control" id="type" name="type" required>
                                    <option value="">-- Select Type --</option>
                                    <option value="birth">Birth Certificate</option>
                                    <option value="death">Death Certificate</option>
                                    <option value="marriage">Marriage Certificate</option>
                                    <option value="divorce">Divorce Certificate</option>
                                </select>
                            </div>
                            
                            <div class="form-group mb-3">
                                <label for="id">Record ID</label>
                                <input type="number" class="form-control" id="id" name="id" min="1" required>
                                <small class="form-text text-muted">Enter the ID of the record for which you want to generate a certificate.</small>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-certificate"></i> Generate Certificate
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="card mt-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="card-title mb-0">View Existing Certificate</h5>
                    </div>
                    <div class="card-body">
                        <p>If you already have a certificate ID, you can view it directly:</p>
                        
                        <form method="get" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                            <div class="form-group mb-3">
                                <label for="certificate_id">Certificate ID</label>
                                <input type="number" class="form-control" id="certificate_id" name="certificate_id" min="1" required>
                                <small class="form-text text-muted">Enter the ID of the certificate you want to view.</small>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" class="btn btn-info">
                                    <i class="fa fa-search"></i> View Certificate
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>
