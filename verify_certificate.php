<?php
/**
 * Certificate Verification Page
 * 
 * This page allows verification of certificates using their ID and signature.
 */

// Include system initialization
require_once 'includes/init.php';

// Include certificate enhancer
require_once 'includes/classes/CertificateEnhancer.php';

// Set page title
$page_title = 'Verify Certificate';

// Set sidebar flag
$show_sidebar = false;

// Initialize certificate enhancer
$certificateEnhancer = new CertificateEnhancer($db);

// Get certificate ID and signature from query parameters
$certificateId = isset($_GET['id']) ? $_GET['id'] : null;
$signature = isset($_GET['sig']) ? $_GET['sig'] : null;

// Initialize variables
$certificate = null;
$isValid = false;
$errorMessage = null;

// Verify certificate if ID and signature are provided
if ($certificateId && $signature) {
    $result = $certificateEnhancer->verifyCertificateById($certificateId, $signature);
    
    if ($result) {
        $certificate = $result['certificate'];
        $recordData = $result['record_data'];
        $isValid = $result['is_valid'];
    } else {
        $errorMessage = 'Invalid certificate. The certificate could not be verified.';
    }
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">Certificate Verification</h5>
                </div>
                <div class="card-body">
                    <?php if (!$certificateId || !$signature): ?>
                        <!-- Verification Form -->
                        <p class="text-center mb-4">Enter the certificate ID and signature to verify its authenticity.</p>
                        
                        <form method="get" action="verify_certificate.php" class="mb-4">
                            <div class="form-group">
                                <label for="id">Certificate ID</label>
                                <input type="text" class="form-control" id="id" name="id" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="sig">Certificate Signature</label>
                                <input type="text" class="form-control" id="sig" name="sig" required>
                            </div>
                            
                            <div class="text-center">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-check-circle"></i> Verify Certificate
                                </button>
                            </div>
                        </form>
                        
                        <div class="text-center">
                            <p>You can also scan the QR code on the certificate to verify it automatically.</p>
                            <img src="images/qr-code-scan.png" alt="Scan QR Code" class="img-fluid" style="max-width: 200px;">
                        </div>
                    <?php elseif ($isValid): ?>
                        <!-- Valid Certificate -->
                        <div class="text-center mb-4">
                            <div class="alert alert-success">
                                <i class="fa fa-check-circle fa-3x mb-3"></i>
                                <h4>Certificate Verified</h4>
                                <p>This certificate is valid and was issued by the Civil and Vital Event Registration System.</p>
                            </div>
                        </div>
                        
                        <div class="certificate-details">
                            <h5>Certificate Details</h5>
                            <table class="table table-bordered">
                                <tr>
                                    <th>Certificate ID</th>
                                    <td><?php echo htmlspecialchars($certificate['certificate_id']); ?></td>
                                </tr>
                                <tr>
                                    <th>Certificate Type</th>
                                    <td><?php echo htmlspecialchars(ucfirst($certificate['record_type'])); ?> Certificate</td>
                                </tr>
                                <tr>
                                    <th>Issue Date</th>
                                    <td><?php echo date('F j, Y', strtotime($certificate['issue_date'])); ?></td>
                                </tr>
                                <tr>
                                    <th>Status</th>
                                    <td>
                                        <?php if ($certificate['is_active']): ?>
                                            <span class="badge badge-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            </table>
                            
                            <?php if (isset($recordData)): ?>
                                <h5 class="mt-4">Record Details</h5>
                                <table class="table table-bordered">
                                    <?php foreach ($recordData as $key => $value): ?>
                                        <?php if (!in_array($key, ['record_id', 'created_at', 'updated_at', 'is_active', 'is_deleted'])): ?>
                                            <tr>
                                                <th><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $key))); ?></th>
                                                <td><?php echo htmlspecialchars($value); ?></td>
                                            </tr>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </table>
                            <?php endif; ?>
                        </div>
                        
                        <div class="text-center mt-4">
                            <a href="verify_certificate.php" class="btn btn-primary">
                                <i class="fa fa-search"></i> Verify Another Certificate
                            </a>
                        </div>
                    <?php else: ?>
                        <!-- Invalid Certificate -->
                        <div class="text-center mb-4">
                            <div class="alert alert-danger">
                                <i class="fa fa-times-circle fa-3x mb-3"></i>
                                <h4>Invalid Certificate</h4>
                                <p><?php echo htmlspecialchars($errorMessage); ?></p>
                            </div>
                        </div>
                        
                        <div class="text-center mt-4">
                            <a href="verify_certificate.php" class="btn btn-primary">
                                <i class="fa fa-search"></i> Try Again
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="card mt-4">
                <div class="card-header bg-info text-white">
                    <h5 class="card-title mb-0">About Certificate Verification</h5>
                </div>
                <div class="card-body">
                    <p>The Civil and Vital Event Registration System uses digital signatures to ensure the authenticity of certificates. Each certificate contains:</p>
                    
                    <ul>
                        <li><strong>Digital Signature:</strong> A cryptographic signature that verifies the certificate has not been tampered with.</li>
                        <li><strong>QR Code:</strong> A scannable code that links to this verification page with the certificate details.</li>
                        <li><strong>Certificate ID:</strong> A unique identifier for the certificate.</li>
                    </ul>
                    
                    <p>If you have any questions about certificate verification, please <a href="contact.php">contact us</a>.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>