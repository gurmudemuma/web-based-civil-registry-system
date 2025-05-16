<?php
/**
 * Certificate Management
 * 
 * This file provides an interface for managing certificates.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Certificate Management';

// Initialize variables
$errors = [];
$success = '';
$certificates = [];
$filter_type = isset($_GET['type']) ? $_GET['type'] : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;

// Check if user is logged in and has permission
if (!isset($session) || !$session->isLoggedIn()) {
    redirect('login_page.php');
}

// Only admins, town admins, and kebele admins can access this page
if (!$session->isAdmin() && !$session->isTownAdmin() && !$session->isKebeleAdmin()) {
    redirect('index.php');
}

// Process actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        // Revoke certificate
        if (isset($_POST['action']) && $_POST['action'] === 'revoke' && isset($_POST['certificate_id'])) {
            $certificate_id = (int)$_POST['certificate_id'];
            
            try {
                // Update certificate status
                $db->update('certificates', [
                    'status' => 'Revoked',
                    'updated_at' => date('Y-m-d H:i:s')
                ], 'certificate_id = ?', [$certificate_id]);
                
                // Log the activity
                $security->logUserActivity(
                    $session->getUserId(),
                    'certificate_revoked',
                    "Revoked certificate #$certificate_id"
                );
                
                $success = 'Certificate revoked successfully';
            } catch (Exception $e) {
                $errors[] = 'Error: ' . $e->getMessage();
            }
        }
    }
}

// Build query
$sql = "SELECT c.*, p.first_name, p.middle_name, p.last_name, a.username as issued_by_username
        FROM certificates c
        LEFT JOIN persons p ON c.issued_to = p.person_id
        LEFT JOIN account a ON c.issued_by = a.account_id
        WHERE 1=1";
$params = [];

// Apply filters
if (!empty($filter_type)) {
    $sql .= " AND c.certificate_type = ?";
    $params[] = $filter_type;
}

if (!empty($filter_status)) {
    $sql .= " AND c.status = ?";
    $params[] = $filter_status;
}

if (!empty($search)) {
    $sql .= " AND (c.certificate_number LIKE ? OR CONCAT(p.first_name, ' ', p.middle_name, ' ', p.last_name) LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Add user-specific restrictions
if ($session->isTownAdmin()) {
    // Town admins can only see certificates for their town
    $town_id = $session->getUserTownId();
    $sql .= " AND (
        EXISTS (SELECT 1 FROM birth_records WHERE birth_id = c.record_id AND c.certificate_type = 'Birth' AND town_id = ?) OR
        EXISTS (SELECT 1 FROM death_records WHERE death_id = c.record_id AND c.certificate_type = 'Death' AND town_id = ?) OR
        EXISTS (SELECT 1 FROM marriage_records WHERE marriage_id = c.record_id AND c.certificate_type = 'Marriage' AND town_id = ?) OR
        EXISTS (SELECT 1 FROM divorce_records WHERE divorce_id = c.record_id AND c.certificate_type = 'Divorce' AND town_id = ?)
    )";
    $params[] = $town_id;
    $params[] = $town_id;
    $params[] = $town_id;
    $params[] = $town_id;
} elseif ($session->isKebeleAdmin()) {
    // Kebele admins can only see certificates for their kebele
    $kebele_id = $session->getUserKebeleId();
    $sql .= " AND (
        EXISTS (SELECT 1 FROM birth_records WHERE birth_id = c.record_id AND c.certificate_type = 'Birth' AND kebele_id = ?) OR
        EXISTS (SELECT 1 FROM death_records WHERE death_id = c.record_id AND c.certificate_type = 'Death' AND kebele_id = ?) OR
        EXISTS (SELECT 1 FROM marriage_records WHERE marriage_id = c.record_id AND c.certificate_type = 'Marriage' AND kebele_id = ?) OR
        EXISTS (SELECT 1 FROM divorce_records WHERE divorce_id = c.record_id AND c.certificate_type = 'Divorce' AND kebele_id = ?)
    )";
    $params[] = $kebele_id;
    $params[] = $kebele_id;
    $params[] = $kebele_id;
    $params[] = $kebele_id;
}

// Count total records
$count_sql = "SELECT COUNT(*) as total FROM ($sql) as subquery";
$count_result = $db->getRecord($count_sql, $params);
$total_records = $count_result ? $count_result['total'] : 0;
$total_pages = ceil($total_records / $per_page);

// Ensure page is within valid range
if ($page < 1) $page = 1;
if ($page > $total_pages && $total_pages > 0) $page = $total_pages;

// Add pagination
$sql .= " ORDER BY c.created_at DESC LIMIT " . (($page - 1) * $per_page) . ", $per_page";

// Get certificates
try {
    $certificates = $db->getRecords($sql, $params);
} catch (Exception $e) {
    $errors[] = 'Error: ' . $e->getMessage();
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
                        <a href="certificate.php" class="btn btn-sm btn-outline-primary">
                            <i class="fa fa-plus"></i> New Certificate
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
            
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">Certificate Filters</h5>
                </div>
                <div class="card-body">
                    <form method="get" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="row g-3">
                        <div class="col-md-3">
                            <label for="type" class="form-label">Certificate Type</label>
                            <select class="form-control" id="type" name="type">
                                <option value="">All Types</option>
                                <option value="Birth" <?php echo $filter_type === 'Birth' ? 'selected' : ''; ?>>Birth</option>
                                <option value="Death" <?php echo $filter_type === 'Death' ? 'selected' : ''; ?>>Death</option>
                                <option value="Marriage" <?php echo $filter_type === 'Marriage' ? 'selected' : ''; ?>>Marriage</option>
                                <option value="Divorce" <?php echo $filter_type === 'Divorce' ? 'selected' : ''; ?>>Divorce</option>
                            </select>
                        </div>
                        
                        <div class="col-md-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-control" id="status" name="status">
                                <option value="">All Statuses</option>
                                <option value="Issued" <?php echo $filter_status === 'Issued' ? 'selected' : ''; ?>>Issued</option>
                                <option value="Revoked" <?php echo $filter_status === 'Revoked' ? 'selected' : ''; ?>>Revoked</option>
                                <option value="Expired" <?php echo $filter_status === 'Expired' ? 'selected' : ''; ?>>Expired</option>
                            </select>
                        </div>
                        
                        <div class="col-md-4">
                            <label for="search" class="form-label">Search</label>
                            <input type="text" class="form-control" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Certificate number or person name">
                        </div>
                        
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fa fa-search"></i> Filter
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">Certificates</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($certificates)): ?>
                        <div class="alert alert-info">
                            <p class="mb-0">No certificates found matching your criteria.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Certificate Number</th>
                                        <th>Type</th>
                                        <th>Issued To</th>
                                        <th>Issue Date</th>
                                        <th>Expiry Date</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($certificates as $cert): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($cert['certificate_id']); ?></td>
                                            <td><?php echo htmlspecialchars($cert['certificate_number']); ?></td>
                                            <td>
                                                <?php 
                                                $type_class = '';
                                                switch ($cert['certificate_type']) {
                                                    case 'Birth': $type_class = 'primary'; break;
                                                    case 'Death': $type_class = 'secondary'; break;
                                                    case 'Marriage': $type_class = 'success'; break;
                                                    case 'Divorce': $type_class = 'danger'; break;
                                                }
                                                ?>
                                                <span class="badge bg-<?php echo $type_class; ?>"><?php echo htmlspecialchars($cert['certificate_type']); ?></span>
                                            </td>
                                            <td><?php echo htmlspecialchars($cert['first_name'] . ' ' . $cert['middle_name'] . ' ' . $cert['last_name']); ?></td>
                                            <td><?php echo htmlspecialchars(date('Y-m-d', strtotime($cert['issue_date']))); ?></td>
                                            <td><?php echo htmlspecialchars(date('Y-m-d', strtotime($cert['expiry_date']))); ?></td>
                                            <td>
                                                <?php 
                                                $status_class = '';
                                                switch ($cert['status']) {
                                                    case 'Issued': $status_class = 'success'; break;
                                                    case 'Revoked': $status_class = 'danger'; break;
                                                    case 'Expired': $status_class = 'warning'; break;
                                                }
                                                ?>
                                                <span class="badge bg-<?php echo $status_class; ?>"><?php echo htmlspecialchars($cert['status']); ?></span>
                                            </td>
                                            <td>
                                                <div class="btn-group">
                                                    <a href="certificate.php?certificate_id=<?php echo $cert['certificate_id']; ?>" class="btn btn-sm btn-info" target="_blank">
                                                        <i class="fa fa-eye"></i> View
                                                    </a>
                                                    
                                                    <?php if ($cert['status'] === 'Issued'): ?>
                                                        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="d-inline" onsubmit="return confirm('Are you sure you want to revoke this certificate?');">
                                                            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                                            <input type="hidden" name="certificate_id" value="<?php echo $cert['certificate_id']; ?>">
                                                            <input type="hidden" name="action" value="revoke">
                                                            <button type="submit" class="btn btn-sm btn-danger">
                                                                <i class="fa fa-ban"></i> Revoke
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <?php if ($total_pages > 1): ?>
                            <nav aria-label="Page navigation">
                                <ul class="pagination justify-content-center">
                                    <?php if ($page > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=1&type=<?php echo urlencode($filter_type); ?>&status=<?php echo urlencode($filter_status); ?>&search=<?php echo urlencode($search); ?>">First</a>
                                        </li>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?php echo $page - 1; ?>&type=<?php echo urlencode($filter_type); ?>&status=<?php echo urlencode($filter_status); ?>&search=<?php echo urlencode($search); ?>">Previous</a>
                                        </li>
                                    <?php endif; ?>
                                    
                                    <?php
                                    $start_page = max(1, $page - 2);
                                    $end_page = min($total_pages, $page + 2);
                                    
                                    for ($i = $start_page; $i <= $end_page; $i++):
                                    ?>
                                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?page=<?php echo $i; ?>&type=<?php echo urlencode($filter_type); ?>&status=<?php echo urlencode($filter_status); ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                                        </li>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $total_pages): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?php echo $page + 1; ?>&type=<?php echo urlencode($filter_type); ?>&status=<?php echo urlencode($filter_status); ?>&search=<?php echo urlencode($search); ?>">Next</a>
                                        </li>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?php echo $total_pages; ?>&type=<?php echo urlencode($filter_type); ?>&status=<?php echo urlencode($filter_status); ?>&search=<?php echo urlencode($search); ?>">Last</a>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>
