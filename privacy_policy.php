<?php
/**
 * Privacy Policy — public page linked from the site footer.
 * Created 2026-12-07: templates/global_footer.php linked here but the
 * page did not exist (404). No login required; it describes how the
 * system handles personal data.
 */
require_once 'includes/init.php';
$page_title = 'Privacy Policy';
include_template('global_header', ['page_title' => $page_title, 'show_sidebar' => false]);
?>

<div class="row">
    <div class="col-md-10 offset-md-1">
        <h1 class="h2 pt-3">Privacy Policy</h1>
        <p class="text-muted">Civil and Vital Event Registration System (CVRS) — last updated December 2026.</p>
        <div class="card"><div class="card-body">
            <h5>What data we collect</h5>
            <p>CVRS collects only the personal details needed to register a vital event (birth, death, marriage or divorce): names, dates and places of the event, identity document numbers, and contact details of the people involved. User accounts store a username, name, email, phone number, role and assigned kebele/town.</p>
            <h5>How we use it</h5>
            <p>Personal data is used only to register and verify vital events, issue certificates, and produce aggregate statistics for the responsible town and kebele offices. It is never sold or shared with third parties.</p>
            <h5>Who can see it</h5>
            <p>Access is role-based: residents see only their own records, kebele administrators see only their kebele, town administrators only their town, and system administrators see all records in order to administer the system. Every login and data change is logged.</p>
            <h5>How we protect it</h5>
            <p>Passwords are stored as bcrypt hashes, never in plain text. Access requires a logged-in account, forms are protected against cross-site request forgery, and database queries use prepared statements.</p>
            <h5>How long we keep it</h5>
            <p>Vital-event records are permanent legal records and are kept indefinitely, as required for civil registration. Contact-form messages are kept only until they have been answered.</p>
            <h5>Your rights</h5>
            <p>You may ask the kebele or town office to correct inaccurate details in your record, change your own password at any time, and ask what personal data the system holds about you. Contact the town administration office or use the contact form on the home page.</p>
        </div></div>
    </div>
</div>

<?php include_template('global_footer'); ?>
