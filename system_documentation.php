<?php
/**
 * System Documentation
 * 
 * This file provides comprehensive documentation for the Civil and Vital Event Registration System.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'System Documentation';

// Set sidebar flag
$show_sidebar = true;

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <h1 class="h2 mb-4">Civil and Vital Event Registration System Documentation</h1>
            
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">System Overview</h5>
                </div>
                <div class="card-body">
                    <p>The Civil and Vital Event Registration System is designed to manage the registration and certification of vital events including births, deaths, marriages, and divorces. The system supports multiple user roles with different responsibilities in the workflow.</p>
                    
                    <h6 class="mt-3">Key Features:</h6>
                    <ul>
                        <li>Registration of births, deaths, marriages, and divorces</li>
                        <li>Generation and verification of certificates</li>
                        <li>User management with role-based access control</li>
                        <li>Town and kebele administration</li>
                        <li>Reporting and analytics</li>
                        <li>System settings and configuration</li>
                    </ul>
                </div>
            </div>
            
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">User Roles and Responsibilities</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Role</th>
                                    <th>Responsibilities</th>
                                    <th>Key Pages</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>Admin</strong></td>
                                    <td>
                                        <ul>
                                            <li>System administration</li>
                                            <li>User management</li>
                                            <li>Town management</li>
                                            <li>System configuration</li>
                                            <li>System monitoring</li>
                                        </ul>
                                    </td>
                                    <td>
                                        <ul>
                                            <li>admin_dashboard.php</li>
                                            <li>user_management.php</li>
                                            <li>town_management.php</li>
                                            <li>kebele_management.php</li>
                                            <li>system_settings.php</li>
                                            <li>system_logs.php</li>
                                            <li>reports.php</li>
                                        </ul>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Town Admin</strong></td>
                                    <td>
                                        <ul>
                                            <li>Kebele management</li>
                                            <li>User management within town</li>
                                            <li>Certificate management</li>
                                            <li>Reporting for town</li>
                                        </ul>
                                    </td>
                                    <td>
                                        <ul>
                                            <li>town_dashboard.php</li>
                                            <li>kebele_management.php</li>
                                            <li>user_management.php</li>
                                            <li>certificate_management.php</li>
                                            <li>reports.php</li>
                                        </ul>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Kebele Admin</strong></td>
                                    <td>
                                        <ul>
                                            <li>Registration verification</li>
                                            <li>Certificate issuance</li>
                                            <li>Resident management</li>
                                            <li>Reporting for kebele</li>
                                        </ul>
                                    </td>
                                    <td>
                                        <ul>
                                            <li>kebele_dashboard.php</li>
                                            <li>birth_registration_form.php</li>
                                            <li>death_registration_form.php</li>
                                            <li>marriage_registration_form.php</li>
                                            <li>divorce_registration_form.php</li>
                                            <li>pending_verifications.php</li>
                                            <li>certificate_requests.php</li>
                                            <li>resident_management.php</li>
                                        </ul>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Resident</strong></td>
                                    <td>
                                        <ul>
                                            <li>Submit registration requests</li>
                                            <li>Request certificates</li>
                                            <li>View personal records</li>
                                            <li>Update personal information</li>
                                        </ul>
                                    </td>
                                    <td>
                                        <ul>
                                            <li>resident_dashboard.php</li>
                                            <li>birth_registration_form.php</li>
                                            <li>death_registration_form.php</li>
                                            <li>marriage_registration_form.php</li>
                                            <li>divorce_registration_form.php</li>
                                            <li>certificate_request.php</li>
                                            <li>my_certificates.php</li>
                                            <li>profile.php</li>
                                        </ul>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">System Workflow</h5>
                </div>
                <div class="card-body">
                    <h6>Registration Workflow:</h6>
                    <ol>
                        <li><strong>Submission:</strong> Resident submits registration request</li>
                        <li><strong>Verification:</strong> Kebele admin verifies the registration details</li>
                        <li><strong>Approval:</strong> Kebele admin approves the registration</li>
                        <li><strong>Certification:</strong> Certificate is generated and made available</li>
                    </ol>
                    
                    <h6 class="mt-4">Certificate Request Workflow:</h6>
                    <ol>
                        <li><strong>Request:</strong> Resident requests a certificate</li>
                        <li><strong>Processing:</strong> Kebele admin processes the request</li>
                        <li><strong>Issuance:</strong> Certificate is issued to the resident</li>
                        <li><strong>Verification:</strong> Certificate can be verified using the verification code</li>
                    </ol>
                </div>
            </div>
            
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Navigation Structure</h5>
                </div>
                <div class="card-body">
                    <p>The system uses a role-based navigation structure to provide users with access to the appropriate functionality based on their role.</p>
                    
                    <h6 class="mt-3">Main Navigation:</h6>
                    <ul>
                        <li><strong>Home:</strong> Landing page with system overview</li>
                        <li><strong>Registrations:</strong> Access to registration forms and management</li>
                        <li><strong>Certificates:</strong> Access to certificate generation and management</li>
                        <li><strong>Administration:</strong> Access to administrative functions (role-specific)</li>
                        <li><strong>User Menu:</strong> Access to user profile, notifications, and logout</li>
                    </ul>
                    
                    <h6 class="mt-3">Role-Specific Navigation:</h6>
                    <p>Each user role has access to specific navigation items relevant to their responsibilities. The navigation is dynamically generated based on the user's role.</p>
                </div>
            </div>
            
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Database Structure</h5>
                </div>
                <div class="card-body">
                    <p>The system uses a relational database with the following key tables:</p>
                    
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Table</th>
                                    <th>Description</th>
                                    <th>Key Fields</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>account</strong></td>
                                    <td>Stores user account information</td>
                                    <td>account_id, username, password, user_type, email</td>
                                </tr>
                                <tr>
                                    <td><strong>persons</strong></td>
                                    <td>Stores information about individuals</td>
                                    <td>person_id, fname, lname, gender, dob, address</td>
                                </tr>
                                <tr>
                                    <td><strong>birth_records</strong></td>
                                    <td>Stores birth registration information</td>
                                    <td>birth_id, person_id, father_id, mother_id, birth_date, birth_place</td>
                                </tr>
                                <tr>
                                    <td><strong>death_records</strong></td>
                                    <td>Stores death registration information</td>
                                    <td>death_id, person_id, death_date, death_place, cause_of_death</td>
                                </tr>
                                <tr>
                                    <td><strong>marriage_records</strong></td>
                                    <td>Stores marriage registration information</td>
                                    <td>marriage_id, husband_id, wife_id, marriage_date, marriage_place</td>
                                </tr>
                                <tr>
                                    <td><strong>divorce_records</strong></td>
                                    <td>Stores divorce registration information</td>
                                    <td>divorce_id, marriage_id, divorce_date, divorce_reason</td>
                                </tr>
                                <tr>
                                    <td><strong>certificates</strong></td>
                                    <td>Stores certificate information</td>
                                    <td>certificate_id, record_id, record_type, issue_date, verification_code</td>
                                </tr>
                                <tr>
                                    <td><strong>towns</strong></td>
                                    <td>Stores town information</td>
                                    <td>town_id, town_name, region, population</td>
                                </tr>
                                <tr>
                                    <td><strong>kebeles</strong></td>
                                    <td>Stores kebele information</td>
                                    <td>kebele_id, town_id, kebele_name, population</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Security Features</h5>
                </div>
                <div class="card-body">
                    <ul>
                        <li><strong>Authentication:</strong> Secure login with password hashing</li>
                        <li><strong>Authorization:</strong> Role-based access control</li>
                        <li><strong>CSRF Protection:</strong> Cross-Site Request Forgery protection for all forms</li>
                        <li><strong>Session Management:</strong> Secure session handling with timeout</li>
                        <li><strong>Input Validation:</strong> Validation of all user inputs</li>
                        <li><strong>Error Handling:</strong> Proper error handling and logging</li>
                        <li><strong>Certificate Verification:</strong> Unique verification codes for certificates</li>
                    </ul>
                </div>
            </div>
            
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Utility Scripts</h5>
                </div>
                <div class="card-body">
                    <p>The system includes several utility scripts in the <code>utilities</code> directory for system maintenance and troubleshooting:</p>
                    
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Script</th>
                                    <th>Description</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>validate_database.php</strong></td>
                                    <td>Validates the database structure and identifies any issues</td>
                                </tr>
                                <tr>
                                    <td><strong>remove_deprecated_tables.php</strong></td>
                                    <td>Removes deprecated tables from the database</td>
                                </tr>
                                <tr>
                                    <td><strong>check_workflow_consistency.php</strong></td>
                                    <td>Checks for consistency in the system workflow</td>
                                </tr>
                                <tr>
                                    <td><strong>add_csrf_tokens.php</strong></td>
                                    <td>Adds CSRF tokens to forms that are missing them</td>
                                </tr>
                                <tr>
                                    <td><strong>fix_error_handling.php</strong></td>
                                    <td>Fixes error handling in the codebase</td>
                                </tr>
                                <tr>
                                    <td><strong>check_navigation_links.php</strong></td>
                                    <td>Checks navigation links for validity</td>
                                </tr>
                                <tr>
                                    <td><strong>fix_navigation_links.php</strong></td>
                                    <td>Fixes invalid navigation links</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>
