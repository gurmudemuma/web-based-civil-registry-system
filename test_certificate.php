<?php
/**
 * Test Certificate Generator
 * 
 * This file tests the certificate generator functionality.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Test Certificate Generator';

// Check if user is logged in as admin
if (!isset($session) || !$session->isLoggedIn() || !$session->isAdmin()) {
    redirect('login_page.php?msg=admin_required');
}

// Initialize variables
$errors = [];
$success = '';
$certificate_html = '';
$certificate_data = null;

// Create certificate generator instance
$certificate_generator = new CertificateGenerator($db, $session, $security);

// Process request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        $type = $_POST['type'] ?? '';
        $record_id = isset($_POST['record_id']) ? (int)$_POST['record_id'] : 0;
        
        // Validate certificate type
        $valid_types = ['birth', 'death', 'marriage', 'divorce'];
        if (!in_array(strtolower($type), $valid_types)) {
            $errors[] = 'Invalid certificate type';
        }
        
        // Validate record ID
        if ($record_id <= 0) {
            $errors[] = 'Invalid record ID';
        }
        
        if (empty($errors)) {
            // Generate certificate
            $certificate_data = $certificate_generator->generateCertificate($type, $record_id);
            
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
}

// Get sample record IDs for testing
$sample_records = [];

// Get sample birth records
$sql = "SELECT birth_id, CONCAT(p.first_name, ' ', p.middle_name, ' ', p.last_name) as name 
        FROM birth_records b 
        JOIN persons p ON b.child_id = p.person_id 
        WHERE b.status = 'Approved' 
        LIMIT 5";
$birth_records = $db->getRecords($sql);
if ($birth_records) {
    $sample_records['birth'] = $birth_records;
}

// Get sample death records
$sql = "SELECT death_id, CONCAT(p.first_name, ' ', p.middle_name, ' ', p.last_name) as name 
        FROM death_records d 
        JOIN persons p ON d.person_id = p.person_id 
        WHERE d.status = 'Approved' 
        LIMIT 5";
$death_records = $db->getRecords($sql);
if ($death_records) {
    $sample_records['death'] = $death_records;
}

// Get sample marriage records
$sql = "SELECT m.marriage_id, 
        CONCAT(p1.first_name, ' ', p1.middle_name, ' ', p1.last_name, ' & ', 
               p2.first_name, ' ', p2.middle_name, ' ', p2.last_name) as name 
        FROM marriage_records m 
        JOIN persons p1 ON m.husband_id = p1.person_id 
        JOIN persons p2 ON m.wife_id = p2.person_id 
        WHERE m.status = 'Approved' 
        LIMIT 5";
$marriage_records = $db->getRecords($sql);
if ($marriage_records) {
    $sample_records['marriage'] = $marriage_records;
}

// Get sample divorce records
$sql = "SELECT d.divorce_id, 
        CONCAT(p1.first_name, ' ', p1.middle_name, ' ', p1.last_name, ' & ', 
               p2.first_name, ' ', p2.middle_name, ' ', p2.last_name) as name 
        FROM divorce_records d 
        JOIN persons p1 ON d.husband_id = p1.person_id 
        JOIN persons p2 ON d.wife_id = p2.person_id 
        WHERE d.status = 'Approved' 
        LIMIT 5";
$divorce_records = $db->getRecords($sql);
if ($divorce_records) {
    $sample_records['divorce'] = $divorce_records;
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
                        <a href="certificate_management.php" class="btn btn-sm btn-outline-secondary">
                            <i class="fa fa-arrow-left"></i> Back to Certificate Management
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
            
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">Test Certificate Generator</h5>
                </div>
                <div class="card-body">
                    <p>This page allows you to test the certificate generator by generating certificates for existing records.</p>
                    
                    <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                        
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
                            <label for="record_id">Record ID</label>
                            <input type="number" class="form-control" id="record_id" name="record_id" min="1" required>
                            <small class="form-text text-muted">Enter the ID of the record for which you want to generate a certificate.</small>
                        </div>
                        
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-certificate"></i> Generate Test Certificate
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <?php if (!empty($sample_records)): ?>
                <div class="card mt-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="card-title mb-0">Sample Records for Testing</h5>
                    </div>
                    <div class="card-body">
                        <p>Here are some sample records you can use for testing:</p>
                        
                        <div class="accordion" id="recordsAccordion">
                            <?php if (!empty($sample_records['birth'])): ?>
                                <div class="card">
                                    <div class="card-header" id="birthRecordsHeading">
                                        <h2 class="mb-0">
                                            <button class="btn btn-link btn-block text-left" type="button" data-toggle="collapse" data-target="#birthRecordsCollapse" aria-expanded="true" aria-controls="birthRecordsCollapse">
                                                Birth Records
                                            </button>
                                        </h2>
                                    </div>
                                    <div id="birthRecordsCollapse" class="collapse show" aria-labelledby="birthRecordsHeading" data-parent="#recordsAccordion">
                                        <div class="card-body">
                                            <ul class="list-group">
                                                <?php foreach ($sample_records['birth'] as $record): ?>
                                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                                        <?php echo htmlspecialchars($record['name']); ?>
                                                        <div>
                                                            <span class="badge badge-primary badge-pill">ID: <?php echo $record['birth_id']; ?></span>
                                                            <button class="btn btn-sm btn-outline-primary ml-2" onclick="document.getElementById('type').value='birth'; document.getElementById('record_id').value='<?php echo $record['birth_id']; ?>';">
                                                                Use
                                                            </button>
                                                        </div>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($sample_records['death'])): ?>
                                <div class="card">
                                    <div class="card-header" id="deathRecordsHeading">
                                        <h2 class="mb-0">
                                            <button class="btn btn-link btn-block text-left collapsed" type="button" data-toggle="collapse" data-target="#deathRecordsCollapse" aria-expanded="false" aria-controls="deathRecordsCollapse">
                                                Death Records
                                            </button>
                                        </h2>
                                    </div>
                                    <div id="deathRecordsCollapse" class="collapse" aria-labelledby="deathRecordsHeading" data-parent="#recordsAccordion">
                                        <div class="card-body">
                                            <ul class="list-group">
                                                <?php foreach ($sample_records['death'] as $record): ?>
                                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                                        <?php echo htmlspecialchars($record['name']); ?>
                                                        <div>
                                                            <span class="badge badge-danger badge-pill">ID: <?php echo $record['death_id']; ?></span>
                                                            <button class="btn btn-sm btn-outline-danger ml-2" onclick="document.getElementById('type').value='death'; document.getElementById('record_id').value='<?php echo $record['death_id']; ?>';">
                                                                Use
                                                            </button>
                                                        </div>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($sample_records['marriage'])): ?>
                                <div class="card">
                                    <div class="card-header" id="marriageRecordsHeading">
                                        <h2 class="mb-0">
                                            <button class="btn btn-link btn-block text-left collapsed" type="button" data-toggle="collapse" data-target="#marriageRecordsCollapse" aria-expanded="false" aria-controls="marriageRecordsCollapse">
                                                Marriage Records
                                            </button>
                                        </h2>
                                    </div>
                                    <div id="marriageRecordsCollapse" class="collapse" aria-labelledby="marriageRecordsHeading" data-parent="#recordsAccordion">
                                        <div class="card-body">
                                            <ul class="list-group">
                                                <?php foreach ($sample_records['marriage'] as $record): ?>
                                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                                        <?php echo htmlspecialchars($record['name']); ?>
                                                        <div>
                                                            <span class="badge badge-success badge-pill">ID: <?php echo $record['marriage_id']; ?></span>
                                                            <button class="btn btn-sm btn-outline-success ml-2" onclick="document.getElementById('type').value='marriage'; document.getElementById('record_id').value='<?php echo $record['marriage_id']; ?>';">
                                                                Use
                                                            </button>
                                                        </div>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($sample_records['divorce'])): ?>
                                <div class="card">
                                    <div class="card-header" id="divorceRecordsHeading">
                                        <h2 class="mb-0">
                                            <button class="btn btn-link btn-block text-left collapsed" type="button" data-toggle="collapse" data-target="#divorceRecordsCollapse" aria-expanded="false" aria-controls="divorceRecordsCollapse">
                                                Divorce Records
                                            </button>
                                        </h2>
                                    </div>
                                    <div id="divorceRecordsCollapse" class="collapse" aria-labelledby="divorceRecordsHeading" data-parent="#recordsAccordion">
                                        <div class="card-body">
                                            <ul class="list-group">
                                                <?php foreach ($sample_records['divorce'] as $record): ?>
                                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                                        <?php echo htmlspecialchars($record['name']); ?>
                                                        <div>
                                                            <span class="badge badge-warning badge-pill">ID: <?php echo $record['divorce_id']; ?></span>
                                                            <button class="btn btn-sm btn-outline-warning ml-2" onclick="document.getElementById('type').value='divorce'; document.getElementById('record_id').value='<?php echo $record['divorce_id']; ?>';">
                                                                Use
                                                            </button>
                                                        </div>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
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
