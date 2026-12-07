<?php
/**
 * Certificate Request Page
 *
 * This file allows users to request certificates for approved registrations.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Request Certificate';

// Set sidebar flag
$show_sidebar = true;

// Check if user is logged in
if (!$session->isLoggedIn()) {
    redirect('login_page.php?msg=login_required');
}

// Initialize variables
$page_error = '';
$page_success = '';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $page_error = 'Invalid form submission. Please try again.';
    } else {
        // Check action
        $action = isset($_POST['action']) ? $_POST['action'] : '';

        if ($action === 'request_certificate') {
            // Get form data
            $certificate_type = isset($_POST['certificate_type']) ? $_POST['certificate_type'] : '';
            $record_id = isset($_POST['record_id']) ? (int)$_POST['record_id'] : 0;

            if (empty($certificate_type) || $record_id <= 0) {
                $page_error = 'Invalid certificate request. Please try again.';
            } else {
                // Redirect to the unified certificate page
                $certificate_type = strtolower($certificate_type);
                if (in_array($certificate_type, ['birth', 'death', 'marriage', 'divorce'])) {
                    redirect("certificate.php?type=$certificate_type&id=$record_id");
                } else {
                    $page_error = 'Invalid certificate type.';
                }
            }
        }
    }
}

// Get approved records for the current user
if ($session->isResident()) {
    // Get birth records
    $sql = "SELECT b.birth_id, p.first_name AS fname, p.middle_name AS mname, p.last_name AS lname, 'Birth' as record_type, b.registration_date, b.registration_number
            FROM birth_records b
            JOIN persons p ON b.child_id = p.person_id
            WHERE b.registered_by = ? AND b.status = 'Approved'
            ORDER BY b.registration_date DESC";
    $birth_records = $db->getRecords($sql, [$session->getUserId()]);

    // Get death records
    $sql = "SELECT d.death_id, p.first_name AS fname, p.middle_name AS mname, p.last_name AS lname, 'Death' as record_type, d.registration_date, d.registration_number
            FROM death_records d
            JOIN persons p ON d.person_id = p.person_id
            WHERE d.registered_by = ? AND d.status = 'Approved'
            ORDER BY d.registration_date DESC";
    $death_records = $db->getRecords($sql, [$session->getUserId()]);

    // Get marriage records
    $sql = "SELECT m.marriage_id,
            CONCAT(h.first_name, ' ', h.middle_name, ' ', h.last_name, ' & ', w.first_name, ' ', w.middle_name, ' ', w.last_name) as names,
            'Marriage' as record_type, m.registration_date, m.registration_number
            FROM marriage_records m
            JOIN persons h ON m.husband_id = h.person_id
            JOIN persons w ON m.wife_id = w.person_id
            WHERE m.registered_by = ? AND m.status = 'Approved'
            ORDER BY m.registration_date DESC";
    $marriage_records = $db->getRecords($sql, [$session->getUserId()]);

    // Get divorce records
    $sql = "SELECT d.divorce_id,
            CONCAT(h.first_name, ' ', h.middle_name, ' ', h.last_name, ' & ', w.first_name, ' ', w.middle_name, ' ', w.last_name) as names,
            'Divorce' as record_type, d.registration_date, d.registration_number
            FROM divorce_records d
            JOIN marriage_records m ON d.marriage_id = m.marriage_id
            JOIN persons h ON m.husband_id = h.person_id
            JOIN persons w ON m.wife_id = w.person_id
            WHERE d.registered_by = ? AND d.status = 'Approved'
            ORDER BY d.registration_date DESC";
    $divorce_records = $db->getRecords($sql, [$session->getUserId()]);
} elseif ($session->isKebeleAdmin()) {
    // Get birth records for the kebele
    $sql = "SELECT b.birth_id, p.first_name AS fname, p.middle_name AS mname, p.last_name AS lname, 'Birth' as record_type, b.registration_date, b.registration_number
            FROM birth_records b
            JOIN persons p ON b.child_id = p.person_id
            WHERE b.kebele_id = ? AND b.status = 'Approved'
            ORDER BY b.registration_date DESC";
    $birth_records = $db->getRecords($sql, [$session->getKebeleId()]);

    // Get death records for the kebele
    $sql = "SELECT d.death_id, p.first_name AS fname, p.middle_name AS mname, p.last_name AS lname, 'Death' as record_type, d.registration_date, d.registration_number
            FROM death_records d
            JOIN persons p ON d.person_id = p.person_id
            WHERE d.kebele_id = ? AND d.status = 'Approved'
            ORDER BY d.registration_date DESC";
    $death_records = $db->getRecords($sql, [$session->getKebeleId()]);

    // Get marriage records for the kebele
    $sql = "SELECT m.marriage_id,
            CONCAT(h.first_name, ' ', h.middle_name, ' ', h.last_name, ' & ', w.first_name, ' ', w.middle_name, ' ', w.last_name) as names,
            'Marriage' as record_type, m.registration_date, m.registration_number
            FROM marriage_records m
            JOIN persons h ON m.husband_id = h.person_id
            JOIN persons w ON m.wife_id = w.person_id
            WHERE m.kebele_id = ? AND m.status = 'Approved'
            ORDER BY m.registration_date DESC";
    $marriage_records = $db->getRecords($sql, [$session->getKebeleId()]);

    // Get divorce records for the kebele
    $sql = "SELECT d.divorce_id,
            CONCAT(h.first_name, ' ', h.middle_name, ' ', h.last_name, ' & ', w.first_name, ' ', w.middle_name, ' ', w.last_name) as names,
            'Divorce' as record_type, d.registration_date, d.registration_number
            FROM divorce_records d
            JOIN marriage_records m ON d.marriage_id = m.marriage_id
            JOIN persons h ON m.husband_id = h.person_id
            JOIN persons w ON m.wife_id = w.person_id
            WHERE d.kebele_id = ? AND d.status = 'Approved'
            ORDER BY d.registration_date DESC";
    $divorce_records = $db->getRecords($sql, [$session->getKebeleId()]);
} elseif ($session->isAdmin()) {
        // Admin sees all approved records (admin has no town_id) — 2026-12-07 fix
    // Get birth records for the town
    $sql = "SELECT b.birth_id, p.first_name AS fname, p.middle_name AS mname, p.last_name AS lname, 'Birth' as record_type, b.registration_date, b.registration_number
            FROM birth_records b
            JOIN persons p ON b.child_id = p.person_id
            WHERE b.status = 'Approved'
            ORDER BY b.registration_date DESC";
    $birth_records = $db->getRecords($sql, []);

    // Get death records for the town
    $sql = "SELECT d.death_id, p.first_name AS fname, p.middle_name AS mname, p.last_name AS lname, 'Death' as record_type, d.registration_date, d.registration_number
            FROM death_records d
            JOIN persons p ON d.person_id = p.person_id
            WHERE d.status = 'Approved'
            ORDER BY d.registration_date DESC";
    $death_records = $db->getRecords($sql, []);

    // Get marriage records for the town
    $sql = "SELECT m.marriage_id,
            CONCAT(h.first_name, ' ', h.middle_name, ' ', h.last_name, ' & ', w.first_name, ' ', w.middle_name, ' ', w.last_name) as names,
            'Marriage' as record_type, m.registration_date, m.registration_number
            FROM marriage_records m
            JOIN persons h ON m.husband_id = h.person_id
            JOIN persons w ON m.wife_id = w.person_id
            WHERE m.status = 'Approved'
            ORDER BY m.registration_date DESC";
    $marriage_records = $db->getRecords($sql, []);

    // Get divorce records for the town
    $sql = "SELECT d.divorce_id,
            CONCAT(h.first_name, ' ', h.middle_name, ' ', h.last_name, ' & ', w.first_name, ' ', w.middle_name, ' ', w.last_name) as names,
            'Divorce' as record_type, d.registration_date, d.registration_number
            FROM divorce_records d
            JOIN marriage_records m ON d.marriage_id = m.marriage_id
            JOIN persons h ON m.husband_id = h.person_id
            JOIN persons w ON m.wife_id = w.person_id
            WHERE d.status = 'Approved'
            ORDER BY d.registration_date DESC";
    $divorce_records = $db->getRecords($sql, []);} elseif ($session->isTownAdmin()) {
    // Get birth records for the town
    $sql = "SELECT b.birth_id, p.first_name AS fname, p.middle_name AS mname, p.last_name AS lname, 'Birth' as record_type, b.registration_date, b.registration_number
            FROM birth_records b
            JOIN persons p ON b.child_id = p.person_id
            WHERE b.town_id = ? AND b.status = 'Approved'
            ORDER BY b.registration_date DESC";
    $birth_records = $db->getRecords($sql, [$session->getTownId()]);

    // Get death records for the town
    $sql = "SELECT d.death_id, p.first_name AS fname, p.middle_name AS mname, p.last_name AS lname, 'Death' as record_type, d.registration_date, d.registration_number
            FROM death_records d
            JOIN persons p ON d.person_id = p.person_id
            WHERE d.town_id = ? AND d.status = 'Approved'
            ORDER BY d.registration_date DESC";
    $death_records = $db->getRecords($sql, [$session->getTownId()]);

    // Get marriage records for the town
    $sql = "SELECT m.marriage_id,
            CONCAT(h.first_name, ' ', h.middle_name, ' ', h.last_name, ' & ', w.first_name, ' ', w.middle_name, ' ', w.last_name) as names,
            'Marriage' as record_type, m.registration_date, m.registration_number
            FROM marriage_records m
            JOIN persons h ON m.husband_id = h.person_id
            JOIN persons w ON m.wife_id = w.person_id
            WHERE m.town_id = ? AND m.status = 'Approved'
            ORDER BY m.registration_date DESC";
    $marriage_records = $db->getRecords($sql, [$session->getTownId()]);

    // Get divorce records for the town
    $sql = "SELECT d.divorce_id,
            CONCAT(h.first_name, ' ', h.middle_name, ' ', h.last_name, ' & ', w.first_name, ' ', w.middle_name, ' ', w.last_name) as names,
            'Divorce' as record_type, d.registration_date, d.registration_number
            FROM divorce_records d
            JOIN marriage_records m ON d.marriage_id = m.marriage_id
            JOIN persons h ON m.husband_id = h.person_id
            JOIN persons w ON m.wife_id = w.person_id
            WHERE d.town_id = ? AND d.status = 'Approved'
            ORDER BY d.registration_date DESC";
    $divorce_records = $db->getRecords($sql, [$session->getTownId()]);
} else {
    $birth_records = [];
    $death_records = [];
    $marriage_records = [];
    $divorce_records = [];
}

// Combine all records
$all_records = array_merge(
    $birth_records ?? [],
    $death_records ?? [],
    $marriage_records ?? [],
    $divorce_records ?? []
);

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="container">
    <?php if (!empty($page_error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
    <?php endif; ?>

    <?php if (!empty($page_success)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($page_success); ?></div>
    <?php endif; ?>

    <div class="form-container">
        <div class="form-header">
            <h2 class="form-title">Certificate Request Form</h2>
            <p class="form-description">Request official certificates for your approved registrations.</p>
        </div>

        <div class="form-section">
            <h3 class="form-section-title">Certificate Types</h3>
            <div class="row">
                <div class="col-md-3">
                    <div class="card mb-3">
                        <div class="card-body text-center">
                            <i class="fa fa-child fa-4x text-primary mb-3"></i>
                            <h4>Birth Certificate</h4>
                            <p>Official proof of birth registration</p>
                            <a href="certificate.php?type=birth" class="btn btn-primary">Request</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card mb-3">
                        <div class="card-body text-center">
                            <i class="fa fa-plus-square fa-4x text-danger mb-3"></i>
                            <h4>Death Certificate</h4>
                            <p>Official proof of death registration</p>
                            <a href="certificate.php?type=death" class="btn btn-primary">Request</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card mb-3">
                        <div class="card-body text-center">
                            <i class="fa fa-heart fa-4x text-success mb-3"></i>
                            <h4>Marriage Certificate</h4>
                            <p>Official proof of marriage registration</p>
                            <a href="certificate.php?type=marriage" class="btn btn-primary">Request</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card mb-3">
                        <div class="card-body text-center">
                            <i class="fa fa-chain-broken fa-4x text-warning mb-3"></i>
                            <h4>Divorce Certificate</h4>
                            <p>Official proof of divorce registration</p>
                            <a href="certificate.php?type=divorce" class="btn btn-primary">Request</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3 class="form-section-title">Available Records for Certification</h3>
            <?php if (empty($all_records)): ?>
                <div class="alert alert-info">
                    <p>No approved records found. You need to have an approved registration before you can request a certificate.</p>
                    <p>Please register a birth, death, marriage, or divorce first, and wait for it to be approved by the authorities.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Record Type</th>
                                <th>Name</th>
                                <th>Registration Number</th>
                                <th>Registration Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($all_records as $record): ?>
                                <tr>
                                    <td>
                                        <?php if ($record['record_type'] === 'Birth'): ?>
                                            <span class="badge badge-primary">Birth</span>
                                        <?php elseif ($record['record_type'] === 'Death'): ?>
                                            <span class="badge badge-danger">Death</span>
                                        <?php elseif ($record['record_type'] === 'Marriage'): ?>
                                            <span class="badge badge-success">Marriage</span>
                                        <?php elseif ($record['record_type'] === 'Divorce'): ?>
                                            <span class="badge badge-warning">Divorce</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (isset($record['names'])): ?>
                                            <?php echo htmlspecialchars($record['names']); ?>
                                        <?php else: ?>
                                            <?php echo htmlspecialchars($record['fname'] . ' ' . $record['mname'] . ' ' . $record['lname']); ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($record['registration_number']); ?></td>
                                    <td><?php echo date('Y-m-d', strtotime($record['registration_date'])); ?></td>
                                    <td>
                                        <?php
                                        $record_id_field = '';

                                        if ($record['record_type'] === 'Birth') {
                                            $record_id_field = 'birth_id';
                                        } elseif ($record['record_type'] === 'Death') {
                                            $record_id_field = 'death_id';
                                        } elseif ($record['record_type'] === 'Marriage') {
                                            $record_id_field = 'marriage_id';
                                        } elseif ($record['record_type'] === 'Divorce') {
                                            $record_id_field = 'divorce_id';
                                        }
                                        ?>

                                        <a href="certificate.php?type=<?php echo strtolower($record['record_type']); ?>&id=<?php echo $record[$record_id_field]; ?>" class="btn btn-sm btn-primary">
                                            <i class="fa fa-certificate"></i> Generate Certificate
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>
