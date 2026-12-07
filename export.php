<?php
/**
 * Export — CSV download of a record list for the caller's scope.
 * Created 2026-12-07: all four *_records.php lists link here (?type=birth
 * etc.) but the page did not exist (404). ?type=all exports all four types.
 * Same scope as the lists: kebele admins only their kebele, town admins
 * only their town. No HTML is emitted — this endpoint streams a CSV file.
 */
require_once 'includes/init.php';
require_once 'includes/record_helpers.php';

if (!$session->isLoggedIn() || (!$session->isAdmin() && !$session->isTownAdmin() && !$session->isKebeleAdmin())) {
    redirect('login_page.php?msg=unauthorized');
}

$type = isset($_GET['type']) ? strtolower(trim($_GET['type'])) : 'birth';
$status = isset($_GET['status']) ? trim($_GET['status']) : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$types = cvrs_record_types();
if ($type !== 'all' && !isset($types[$type])) {
    http_response_code(400);
    echo 'Invalid export type. Use birth, death, marriage, divorce or all.';
    exit;
}
$export_types = $type === 'all' ? array_keys($types) : [$type];

$filename = 'cvrs-' . $type . '-' . date('Ymd') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
$out = fopen('php://output', 'w');
fputcsv($out, ['Event Type', 'Registration Number', 'Name', 'Event Date', 'Place', 'Registration Date', 'Status', 'Kebele', 'Town']);
foreach ($export_types as $t) {
    foreach (cvrs_list_records($db, $session, $t, $status !== '' ? $status : null, $search) as $row) {
        fputcsv($out, [
            $types[$t]['label'], $row['registration_number'], $row['name_display'],
            $row['event_date'], $row['place'], $row['registration_date'],
            $row['status'], $row['kebele_name'] ?? '', $row['town_name'] ?? '',
        ]);
    }
}
fclose($out);
exit;
