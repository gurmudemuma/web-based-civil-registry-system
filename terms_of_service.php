<?php
/**
 * Terms of Service — public page linked from the site footer.
 * Created 2026-12-07: templates/global_footer.php linked here but the
 * page did not exist (404). No login required.
 */
require_once 'includes/init.php';
$page_title = 'Terms of Service';
include_template('global_header', ['page_title' => $page_title, 'show_sidebar' => false]);
?>

<div class="row">
    <div class="col-md-10 offset-md-1">
        <h1 class="h2 pt-3">Terms of Service</h1>
        <p class="text-muted">Civil and Vital Event Registration System (CVRS) — last updated December 2026.</p>
        <div class="card"><div class="card-body">
            <h5>1. Purpose</h5>
            <p>CVRS is the civil registration system for recording births, deaths, marriages and divorces and issuing official certificates. It is operated by town and kebele administration offices.</p>
            <h5>2. Who may use it</h5>
            <p>Only authorised accounts may use the system: residents, kebele administrators, town administrators and system administrators. Each account may only act within its assigned role, kebele and town.</p>
            <h5>3. Accuracy of information</h5>
            <p>Anyone submitting a registration must provide true and complete information. A registration is checked by a kebele administrator, then approved by a town administrator, before a certificate can be issued. Knowingly false information may be reported to the responsible authorities.</p>
            <h5>4. Accounts and passwords</h5>
            <p>Keep your password secret and change it if you believe it has been exposed. You are responsible for actions taken with your account.</p>
            <h5>5. Certificates</h5>
            <p>A certificate is issued only for an approved registration. A revoked or expired certificate is not valid, and the system marks it as such.</p>
            <h5>6. Availability</h5>
            <p>The system is provided as-is for civil registration work. Planned maintenance may make it temporarily unavailable; maintenance is announced in advance where possible.</p>
            <h5>7. Changes</h5>
            <p>These terms may be updated by the system administrators. The current version is always the one published on this page.</p>
        </div></div>
    </div>
</div>

<?php include_template('global_footer'); ?>
