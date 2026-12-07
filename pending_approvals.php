<?php
/**
 * Pending Approvals — Verified records of all four types awaiting approval.
 * Created 2026-12-07: town_dashboard.php and townnavbar.php linked here, and
 * the notification system links here, but the page did not exist (404).
 * Approve/reject here use the real PKs and report success only when exactly
 * one row changes (the same guard as *_records.php).
 */
require_once 'includes/init.php';
require_once 'includes/record_helpers.php';
$page_title = 'Pending Approvals';
if (!$session->isLoggedIn() || (!$session->isAdmin() && !$session->isTownAdmin())) {
    redirect('login_page.php?msg=unauthorized');
}
$page_error = '';
$page_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['record_type'], $_POST['record_id'])) {
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $page_error = 'Invalid form submission. Please try again.';
    } else {
        $action = $_POST['action'];
        $rtype = $_POST['record_type'];
        $rid = (int)$_POST['record_id'];
        $types = cvrs_record_types();
        if (!isset($types[$rtype]) || !in_array($action, ['approve', 'reject'], true)) {
            $page_error = 'Invalid action.';
        } else {
            $table = $types[$rtype]['table'];
            $pk = $types[$rtype]['pk'];
            // Town admins may only approve records in their own town.
            $scope_sql = '';
            $scope_params = [];
            if ($session->isTownAdmin()) {
                $scope_sql = ' AND town_id = ?';
                $scope_params[] = $session->getTownId();
            }
            try {
                if ($action === 'approve') {
                    $n = $db->execute(
                        "UPDATE $table SET status = 'Approved', approved_by = ?, approved_at = NOW() WHERE $pk = ? AND status = 'Verified'$scope_sql",
                        array_merge([$session->getUserId(), $rid], $scope_params));
                } else {
                    $reason = isset($_POST['rejection_reason']) ? trim($_POST['rejection_reason']) : '';
                    $n = $db->execute(
                        "UPDATE $table SET status = 'Rejected', rejected_by = ?, rejected_at = NOW(), rejection_reason = ? WHERE $pk = ? AND status = 'Verified'$scope_sql",
                        array_merge([$session->getUserId(), $reason, $rid], $scope_params));
                }
                if ($n === 1) {
                    $page_success = $action === 'approve' ? 'Record approved successfully.' : 'Record rejected successfully.';
                } elseif ($n === false) {
                    $page_error = 'Failed to process record: database error.';
                } else {
                    $page_error = 'Record could not be ' . ($action === 'approve' ? 'approved' : 'rejected') . ': it is not in Verified status, or it is outside your town.';
                }
            } catch (Exception $e) {
                $page_error = 'Error processing action: ' . $e->getMessage();
            }
        }
    }
}

$LIST_MODE = 'verified';
$LIST_TITLE = 'Pending Approvals';
$BACK_LINK = $session->isTownAdmin() ? 'town_dashboard.php' : 'admin_dashboard.php';
$SHOW_ACTIONS = true;
$RESIDENT_ONLY = false;
require_once 'includes/registration_list.php';
