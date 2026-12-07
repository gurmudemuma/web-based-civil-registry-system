<?php
/**
 * Verified Registrations Page
 *
 * Lists the kebele's registrations that have been verified and are waiting
 * for town/admin approval. Created 2026-12-07: the kebele navigation
 * (templates/global_header.php, kebelenavbar.php) linked here, but this
 * page did not exist (404). Read-only: verification happens on
 * pending_verifications.php, approval on the *_records.php pages.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Verified Registrations';

// Set sidebar flag
$show_sidebar = true;

// Check if user is logged in and is a kebele admin
if (!$session->isLoggedIn() || !$session->isKebeleAdmin()) {
    redirect('login_page.php?msg=unauthorized');
}

// Initialize variables
$page_error = '';

// Get verified birth records
$sql = "SELECT b.birth_id, b.registration_number, p.first_name AS fname, p.middle_name AS mname, p.last_name AS lname, b.date_of_birth, b.place_of_birth, b.registration_date, b.verified_at,
        CONCAT_WS(' ', av.fname, av.lname) AS verified_by_name
        FROM birth_records b
        JOIN persons p ON b.child_id = p.person_id
        LEFT JOIN account av ON b.verified_by = av.account_id
        WHERE b.kebele_id = ? AND b.status = 'Verified'
        ORDER BY b.verified_at DESC";
$verified_birth_records = $db->getRecords($sql, [$session->getKebeleId()]);

// Get verified death records
$sql = "SELECT d.death_id, d.registration_number, p.first_name AS fname, p.middle_name AS mname, p.last_name AS lname, d.date_of_death, d.place_of_death, d.registration_date, d.verified_at,
        CONCAT_WS(' ', av.fname, av.lname) AS verified_by_name
        FROM death_records d
        JOIN persons p ON d.person_id = p.person_id
        LEFT JOIN account av ON d.verified_by = av.account_id
        WHERE d.kebele_id = ? AND d.status = 'Verified'
        ORDER BY d.verified_at DESC";
$verified_death_records = $db->getRecords($sql, [$session->getKebeleId()]);

// Get verified marriage records
$sql = "SELECT m.marriage_id, m.registration_number,
        CONCAT_WS(' ', h.first_name, h.middle_name, h.last_name) AS husband_name,
        CONCAT_WS(' ', w.first_name, w.middle_name, w.last_name) AS wife_name,
        m.date_of_marriage, m.place_of_marriage, m.registration_date, m.verified_at,
        CONCAT_WS(' ', av.fname, av.lname) AS verified_by_name
        FROM marriage_records m
        JOIN persons h ON m.husband_id = h.person_id
        JOIN persons w ON m.wife_id = w.person_id
        LEFT JOIN account av ON m.verified_by = av.account_id
        WHERE m.kebele_id = ? AND m.status = 'Verified'
        ORDER BY m.verified_at DESC";
$verified_marriage_records = $db->getRecords($sql, [$session->getKebeleId()]);

// Get verified divorce records
$sql = "SELECT d.divorce_id, d.registration_number, d.court_name,
        CONCAT_WS(' ', h.first_name, h.middle_name, h.last_name) AS husband_name,
        CONCAT_WS(' ', w.first_name, w.middle_name, w.last_name) AS wife_name,
        d.date_of_divorce, d.place_of_divorce, d.registration_date, d.verified_at,
        CONCAT_WS(' ', av.fname, av.lname) AS verified_by_name
        FROM divorce_records d
        JOIN marriage_records m ON d.marriage_id = m.marriage_id
        JOIN persons h ON m.husband_id = h.person_id
        JOIN persons w ON m.wife_id = w.person_id
        LEFT JOIN account av ON d.verified_by = av.account_id
        WHERE d.kebele_id = ? AND d.status = 'Verified'
        ORDER BY d.verified_at DESC";
$verified_divorce_records = $db->getRecords($sql, [$session->getKebeleId()]);

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><?php echo htmlspecialchars($page_title); ?></h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group mr-2">
            <a href="pending_verifications.php" class="btn btn-sm btn-outline-secondary">
                <i class="fa fa-clock-o"></i> Pending Verifications
            </a>
        </div>
    </div>
</div>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>

<p class="text-muted">Records verified by this kebele, waiting for town/admin approval. Approval happens on the record list pages.</p>

<!-- Verified Birth Records -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="card-title mb-0">Verified Birth Records</h5>
    </div>
    <div class="card-body">
        <?php if (empty($verified_birth_records)): ?>
            <div class="alert alert-info">No verified birth records found.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Registration Number</th>
                            <th>Name</th>
                            <th>Date of Birth</th>
                            <th>Verified By</th>
                            <th>Verified At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($verified_birth_records as $record): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($record['registration_number']); ?></td>
                                <td><?php echo htmlspecialchars($record['fname'] . ' ' . $record['mname'] . ' ' . $record['lname']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($record['date_of_birth'])); ?></td>
                                <td><?php echo htmlspecialchars($record['verified_by_name'] ?? ''); ?></td>
                                <td><?php echo !empty($record['verified_at']) ? date('Y-m-d H:i', strtotime($record['verified_at'])) : ''; ?></td>
                                <td>
                                    <a href="view_birth_record.php?id=<?php echo $record['birth_id']; ?>" class="btn btn-sm btn-info">
                                        <i class="fa fa-eye"></i> View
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

<!-- Verified Death Records -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="card-title mb-0">Verified Death Records</h5>
    </div>
    <div class="card-body">
        <?php if (empty($verified_death_records)): ?>
            <div class="alert alert-info">No verified death records found.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Registration Number</th>
                            <th>Deceased Name</th>
                            <th>Date of Death</th>
                            <th>Verified By</th>
                            <th>Verified At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($verified_death_records as $record): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($record['registration_number']); ?></td>
                                <td><?php echo htmlspecialchars($record['fname'] . ' ' . $record['mname'] . ' ' . $record['lname']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($record['date_of_death'])); ?></td>
                                <td><?php echo htmlspecialchars($record['verified_by_name'] ?? ''); ?></td>
                                <td><?php echo !empty($record['verified_at']) ? date('Y-m-d H:i', strtotime($record['verified_at'])) : ''; ?></td>
                                <td>
                                    <a href="view_death_record.php?id=<?php echo $record['death_id']; ?>" class="btn btn-sm btn-info">
                                        <i class="fa fa-eye"></i> View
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

<!-- Verified Marriage Records -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="card-title mb-0">Verified Marriage Records</h5>
    </div>
    <div class="card-body">
        <?php if (empty($verified_marriage_records)): ?>
            <div class="alert alert-info">No verified marriage records found.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Registration Number</th>
                            <th>Husband</th>
                            <th>Wife</th>
                            <th>Date of Marriage</th>
                            <th>Verified By</th>
                            <th>Verified At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($verified_marriage_records as $record): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($record['registration_number']); ?></td>
                                <td><?php echo htmlspecialchars($record['husband_name']); ?></td>
                                <td><?php echo htmlspecialchars($record['wife_name']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($record['date_of_marriage'])); ?></td>
                                <td><?php echo htmlspecialchars($record['verified_by_name'] ?? ''); ?></td>
                                <td><?php echo !empty($record['verified_at']) ? date('Y-m-d H:i', strtotime($record['verified_at'])) : ''; ?></td>
                                <td>
                                    <a href="view_marriage_record.php?id=<?php echo $record['marriage_id']; ?>" class="btn btn-sm btn-info">
                                        <i class="fa fa-eye"></i> View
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

<!-- Verified Divorce Records -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="card-title mb-0">Verified Divorce Records</h5>
    </div>
    <div class="card-body">
        <?php if (empty($verified_divorce_records)): ?>
            <div class="alert alert-info">No verified divorce records found.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Registration Number</th>
                            <th>Husband</th>
                            <th>Wife</th>
                            <th>Date of Divorce</th>
                            <th>Verified By</th>
                            <th>Verified At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($verified_divorce_records as $record): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($record['registration_number']); ?></td>
                                <td><?php echo htmlspecialchars($record['husband_name']); ?></td>
                                <td><?php echo htmlspecialchars($record['wife_name']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($record['date_of_divorce'])); ?></td>
                                <td><?php echo htmlspecialchars($record['verified_by_name'] ?? ''); ?></td>
                                <td><?php echo !empty($record['verified_at']) ? date('Y-m-d H:i', strtotime($record['verified_at'])) : ''; ?></td>
                                <td>
                                    <a href="view_divorce_record.php?id=<?php echo $record['divorce_id']; ?>" class="btn btn-sm btn-info">
                                        <i class="fa fa-eye"></i> View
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

<?php
// Include footer template
include_template('global_footer');
?>
