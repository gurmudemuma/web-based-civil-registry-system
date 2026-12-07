<?php
/**
 * View Birth Record Details
 *
 * Shows one birth record in full. Created 2026-12-07: the View buttons in
 * birth_records.php, pending_verifications.php, certificate_requests.php and
 * the dashboards linked here, but this page did not exist (404).
 *
 * Lookup accepts BOTH link styles used in the system:
 *   ?id=<birth_id>            (record lists, pending page, certificate requests)
 *   ?reg_number=<number>      (town/kebele/resident dashboards)
 * and, as a fallback, ?id=<registration_number> (view_resident.php links).
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Birth Record Details';

// Set sidebar flag
$show_sidebar = true;

// Check if user is logged in and has an appropriate role
if (!$session->isLoggedIn() || (!$session->isAdmin() && !$session->isTownAdmin() && !$session->isKebeleAdmin() && !$session->isResident())) {
    redirect('login_page.php?msg=unauthorized');
}

// Initialize variables
$page_error = '';
$record = null;

// Resolve the record: by registration number first, then by numeric PK,
// then by registration number passed as `id` (legacy view_resident links).
$reg_number = isset($_GET['reg_number']) ? trim($_GET['reg_number']) : '';
$id_param = isset($_GET['id']) ? trim($_GET['id']) : '';

try {
    $sql = "SELECT br.*, c.first_name AS child_fname, c.middle_name AS child_mname, c.last_name AS child_lname,
            c.gender AS child_gender, c.date_of_birth AS child_dob, c.place_of_birth AS child_pob,
            c.nationality AS child_nationality, c.id_number AS child_id_number,
            CONCAT_WS(' ', f.first_name, f.middle_name, f.last_name) AS father_name, f.id_number AS father_id_number,
            CONCAT_WS(' ', m.first_name, m.middle_name, m.last_name) AS mother_name, m.id_number AS mother_id_number,
            k.kebele_name, t.town_name,
            CONCAT_WS(' ', a.fname, a.lname) AS registered_by_name,
            CONCAT_WS(' ', av.fname, av.lname) AS verified_by_name,
            CONCAT_WS(' ', aa.fname, aa.lname) AS approved_by_name,
            CONCAT_WS(' ', ar.fname, ar.lname) AS rejected_by_name
            FROM birth_records br
            LEFT JOIN persons c ON br.child_id = c.person_id
            LEFT JOIN persons f ON br.father_id = f.person_id
            LEFT JOIN persons m ON br.mother_id = m.person_id
            LEFT JOIN kebeles k ON br.kebele_id = k.kebele_id
            LEFT JOIN towns t ON br.town_id = t.town_id
            LEFT JOIN account a ON br.registered_by = a.account_id
            LEFT JOIN account av ON br.verified_by = av.account_id
            LEFT JOIN account aa ON br.approved_by = aa.account_id
            LEFT JOIN account ar ON br.rejected_by = ar.account_id
            WHERE ";
    $params = [];

    if ($reg_number !== '') {
        $sql .= "br.registration_number = ?";
        $params[] = $reg_number;
    } elseif ($id_param !== '' && ctype_digit($id_param)) {
        $sql .= "br.birth_id = ?";
        $params[] = (int)$id_param;
    } elseif ($id_param !== '') {
        $sql .= "br.registration_number = ?";
        $params[] = $id_param;
    } else {
        $page_error = 'No birth record specified.';
    }

    if ($page_error === '') {
        // Role-based scope: kebele admins and residents see only their kebele,
        // town admins only their town, system admins see everything.
        if ($session->isKebeleAdmin() || $session->isResident()) {
            $sql .= " AND br.kebele_id = ?";
            $params[] = $session->getKebeleId();
        } elseif ($session->isTownAdmin()) {
            $sql .= " AND br.town_id = ?";
            $params[] = $session->getTownId();
        }

        $record = $db->getRecord($sql, $params);

        if (!$record) {
            $page_error = 'Birth record not found or you do not have permission to view this record.';
        }
    }
} catch (Exception $e) {
    $page_error = 'Error loading birth record: ' . $e->getMessage();
}

// Issued certificate for this record, if any
$certificate = null;
if ($record) {
    try {
        $certificate = $db->getRecord(
            "SELECT certificate_number, issue_date, status FROM certificates WHERE certificate_type = 'Birth' AND record_id = ? ORDER BY certificate_id DESC LIMIT 1",
            [$record['birth_id']]
        );
    } catch (Exception $e) {
        $certificate = null;
    }
}

if ($record) {
    $page_title = 'Birth Record ' . $record['registration_number'];
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Birth Record Details</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group mr-2">
            <a href="birth_records.php" class="btn btn-sm btn-outline-secondary">
                <i class="fa fa-list"></i> Back to Birth Records
            </a>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">
                <i class="fa fa-print"></i> Print
            </button>
        </div>
    </div>
</div>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>

<?php if ($record): ?>
    <?php
    $status_class = '';
    switch ($record['status']) {
        case 'Pending': $status_class = 'badge-warning'; break;
        case 'Verified': $status_class = 'badge-info'; break;
        case 'Approved': $status_class = 'badge-success'; break;
        case 'Rejected': $status_class = 'badge-danger'; break;
    }
    ?>
    <div class="row">
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">Child Information</h5>
                </div>
                <div class="card-body">
                    <p><strong>Full Name:</strong> <?php echo htmlspecialchars(trim($record['child_fname'] . ' ' . $record['child_mname'] . ' ' . $record['child_lname'])); ?></p>
                    <p><strong>Gender:</strong> <?php echo htmlspecialchars($record['child_gender']); ?></p>
                    <p><strong>Date of Birth:</strong> <?php echo !empty($record['date_of_birth']) ? date('Y-m-d', strtotime($record['date_of_birth'])) : ''; ?></p>
                    <p><strong>Place of Birth:</strong> <?php echo htmlspecialchars($record['place_of_birth']); ?></p>
                    <p><strong>Birth Type:</strong> <?php echo htmlspecialchars($record['birth_type']); ?></p>
                    <p><strong>Weight at Birth:</strong> <?php echo htmlspecialchars($record['weight_at_birth'] ?? ''); ?> kg</p>
                    <p><strong>ID Number:</strong> <?php echo htmlspecialchars($record['child_id_number'] ?? ''); ?></p>
                    <p><strong>Nationality:</strong> <?php echo htmlspecialchars($record['child_nationality'] ?? ''); ?></p>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">Parents</h5>
                </div>
                <div class="card-body">
                    <p><strong>Father:</strong> <?php echo htmlspecialchars($record['father_name'] ?? ''); ?><?php echo !empty($record['father_id_number']) ? ' (ID: ' . htmlspecialchars($record['father_id_number']) . ')' : ''; ?></p>
                    <p><strong>Mother:</strong> <?php echo htmlspecialchars($record['mother_name'] ?? ''); ?><?php echo !empty($record['mother_id_number']) ? ' (ID: ' . htmlspecialchars($record['mother_id_number']) . ')' : ''; ?></p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">Registration</h5>
                </div>
                <div class="card-body">
                    <p><strong>Registration Number:</strong> <?php echo htmlspecialchars($record['registration_number']); ?></p>
                    <p><strong>Status:</strong> <span class="badge <?php echo $status_class; ?>"><?php echo htmlspecialchars($record['status']); ?></span></p>
                    <p><strong>Registration Date:</strong> <?php echo !empty($record['registration_date']) ? date('Y-m-d', strtotime($record['registration_date'])) : ''; ?></p>
                    <p><strong>Kebele:</strong> <?php echo htmlspecialchars($record['kebele_name'] ?? ''); ?></p>
                    <p><strong>Town:</strong> <?php echo htmlspecialchars($record['town_name'] ?? ''); ?></p>
                    <p><strong>Registered By:</strong> <?php echo htmlspecialchars($record['registered_by_name'] ?? ''); ?></p>
                    <?php if (!empty($record['verified_by_name'])): ?>
                        <p><strong>Verified By:</strong> <?php echo htmlspecialchars($record['verified_by_name']); ?><?php echo !empty($record['verified_at']) ? ' on ' . date('Y-m-d H:i', strtotime($record['verified_at'])) : ''; ?></p>
                    <?php endif; ?>
                    <?php if (!empty($record['approved_by_name'])): ?>
                        <p><strong>Approved By:</strong> <?php echo htmlspecialchars($record['approved_by_name']); ?><?php echo !empty($record['approved_at']) ? ' on ' . date('Y-m-d H:i', strtotime($record['approved_at'])) : ''; ?></p>
                    <?php endif; ?>
                    <?php if (!empty($record['rejected_by_name'])): ?>
                        <p><strong>Rejected By:</strong> <?php echo htmlspecialchars($record['rejected_by_name']); ?><?php echo !empty($record['rejected_at']) ? ' on ' . date('Y-m-d H:i', strtotime($record['rejected_at'])) : ''; ?></p>
                    <?php endif; ?>
                    <?php if (!empty($record['rejection_reason'])): ?>
                        <p><strong>Rejection Reason:</strong> <?php echo htmlspecialchars($record['rejection_reason']); ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($certificate): ?>
            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="card-title mb-0">Certificate</h5>
                </div>
                <div class="card-body">
                    <p><strong>Certificate No:</strong> <?php echo htmlspecialchars($certificate['certificate_number']); ?></p>
                    <p><strong>Issue Date:</strong> <?php echo !empty($certificate['issue_date']) ? date('Y-m-d', strtotime($certificate['issue_date'])) : ''; ?></p>
                    <p><strong>Status:</strong> <?php echo htmlspecialchars($certificate['status']); ?></p>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php
// Include footer template
include_template('global_footer');
?>
