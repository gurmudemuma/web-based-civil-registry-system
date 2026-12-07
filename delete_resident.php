<?php
/**
 * Delete Resident — delete a persons row, with a confirm step.
 * Created 2026-12-07: view_residents.php linked here (?id=<person id>) but
 * the page did not exist (404). Safety rule: a person referenced by any
 * birth/death/marriage/divorce record, or as a certificate recipient,
 * CANNOT be deleted — deleting them would cascade-delete the record
 * (birth child / death person / marriage spouse FKs are ON DELETE CASCADE).
 * The page says so and lists the blocking references instead of deleting.
 * Scope: kebele admins only their kebele, town admins only their town.
 */
require_once 'includes/init.php';
$page_title = 'Delete Resident';
if (!$session->isLoggedIn() || (!$session->isAdmin() && !$session->isTownAdmin() && !$session->isKebeleAdmin())) {
    redirect('login_page.php?msg=unauthorized');
}
$page_error = '';
$page_success = '';
$person_id = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_POST['person_id']) ? (int)$_POST['person_id'] : 0);
if ($person_id <= 0) {
    redirect('residents.php');
}

$person = $db->getRecord(
    "SELECT p.*, k.kebele_name, t.town_name FROM persons p
     LEFT JOIN kebeles k ON p.kebele_id = k.kebele_id
     LEFT JOIN towns t ON p.town_id = t.town_id WHERE p.person_id = ?",
    [$person_id]);
if (!$person) {
    $page_error = 'Resident not found.';
} elseif ($session->isKebeleAdmin() && (int)($person['kebele_id'] ?? 0) !== (int)$session->getKebeleId()) {
    $page_error = 'Resident not found or you do not have permission to delete this resident.';
    $person = null;
} elseif ($session->isTownAdmin() && (int)($person['town_id'] ?? 0) !== (int)$session->getTownId()) {
    $page_error = 'Resident not found or you do not have permission to delete this resident.';
    $person = null;
}

// References that block deletion.
$blocking = [];
if ($person) {
    $checks = [
        'birth records (as child)' => "SELECT COUNT(*) AS c FROM birth_records WHERE child_id = ?",
        'birth records (as father)' => "SELECT COUNT(*) AS c FROM birth_records WHERE father_id = ?",
        'birth records (as mother)' => "SELECT COUNT(*) AS c FROM birth_records WHERE mother_id = ?",
        'death records' => "SELECT COUNT(*) AS c FROM death_records WHERE person_id = ?",
        'marriage records (as husband)' => "SELECT COUNT(*) AS c FROM marriage_records WHERE husband_id = ?",
        'marriage records (as wife)' => "SELECT COUNT(*) AS c FROM marriage_records WHERE wife_id = ?",
        'divorce records (as husband)' => "SELECT COUNT(*) AS c FROM divorce_records WHERE husband_id = ?",
        'divorce records (as wife)' => "SELECT COUNT(*) AS c FROM divorce_records WHERE wife_id = ?",
        'certificates (as recipient)' => "SELECT COUNT(*) AS c FROM certificates WHERE issued_to = ?",
    ];
    foreach ($checks as $label => $sql) {
        $r = $db->getRecord($sql, [$person_id]);
        if ($r && (int)$r['c'] > 0) $blocking[$label] = (int)$r['c'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete']) && $person) {
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $page_error = 'Invalid form submission. Please try again.';
    } elseif (!empty($blocking)) {
        $page_error = 'This resident cannot be deleted: they are referenced by existing records (see below).';
    } else {
        $n = $db->execute("DELETE FROM persons WHERE person_id = ?", [$person_id]);
        if ($n === 1) {
            redirect('residents.php?msg=' . urlencode('Resident deleted successfully.'));
        } elseif ($n === false) {
            $page_error = 'Failed to delete resident: database error.';
        } else {
            $page_error = 'Resident could not be deleted: it does not exist.';
        }
    }
}

include_template('global_header', ['page_title' => $page_title, 'show_sidebar' => true]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Delete Resident</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="residents.php" class="btn btn-sm btn-outline-secondary"><i class="fa fa-arrow-left"></i> Back to Residents</a>
    </div>
</div>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>
<?php if (!empty($page_success)): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($page_success); ?></div>
<?php endif; ?>

<?php if ($person): ?>
<div class="card">
    <div class="card-body">
        <p>Are you sure you want to delete this resident?</p>
        <p><strong>Name:</strong> <?php echo htmlspecialchars(trim($person['first_name'] . ' ' . $person['middle_name'] . ' ' . $person['last_name'])); ?></p>
        <p><strong>Gender:</strong> <?php echo htmlspecialchars($person['gender']); ?> &nbsp; <strong>Date of Birth:</strong> <?php echo htmlspecialchars($person['date_of_birth'] ?? ''); ?></p>
        <p><strong>ID Number:</strong> <?php echo htmlspecialchars($person['id_number'] ?? ''); ?> &nbsp; <strong>Kebele:</strong> <?php echo htmlspecialchars($person['kebele_name'] ?? ''); ?>, <?php echo htmlspecialchars($person['town_name'] ?? ''); ?></p>
        <?php if (!empty($blocking)): ?>
            <div class="alert alert-warning">
                <strong>This resident cannot be deleted.</strong> They are referenced by:
                <ul class="mb-0">
                    <?php foreach ($blocking as $label => $count): ?>
                        <li><?php echo htmlspecialchars($label); ?>: <?php echo $count; ?></li>
                    <?php endforeach; ?>
                </ul>
                Delete or reassign those records first.
            </div>
            <a href="residents.php" class="btn btn-secondary">Back to Residents</a>
        <?php else: ?>
            <p class="text-muted">This person has no registrations or certificates. Deleting them cannot be undone.</p>
            <form method="post" action="delete_resident.php">
                <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                <input type="hidden" name="person_id" value="<?php echo (int)$person_id; ?>">
                <input type="hidden" name="confirm_delete" value="1">
                <button type="submit" class="btn btn-danger">Yes, Delete This Resident</button>
                <a href="residents.php" class="btn btn-secondary">Cancel</a>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php include_template('global_footer'); ?>
