<?php
/**
 * User Guide
 * 
 * This file provides a comprehensive user guide for the Civil and Vital Event Registration System.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'User Guide';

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
            <h1 class="h2 mb-4">Civil and Vital Event Registration System User Guide</h1>
            
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Introduction</h5>
                </div>
                <div class="card-body">
                    <p>Welcome to the Civil and Vital Event Registration System. This user guide provides instructions for using the system based on your role.</p>
                    
                    <p>The system supports the following user roles:</p>
                    <ul>
                        <li><strong>Admin:</strong> System administrators with full access to all features</li>
                        <li><strong>Town Admin:</strong> Administrators responsible for managing kebeles within a town</li>
                        <li><strong>Kebele Admin:</strong> Administrators responsible for verifying registrations and issuing certificates</li>
                        <li><strong>Resident:</strong> End users who can submit registration requests and request certificates</li>
                    </ul>
                </div>
            </div>
            
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Getting Started</h5>
                </div>
                <div class="card-body">
                    <h6>Logging In</h6>
                    <ol>
                        <li>Navigate to the login page by clicking the "Login" button in the top-right corner of the home page.</li>
                        <li>Enter your username and password.</li>
                        <li>Click the "Login" button to access the system.</li>
                    </ol>
                    
                    <h6 class="mt-3">Navigating the System</h6>
                    <p>After logging in, you will be directed to your role-specific dashboard. The navigation menu at the top of the page provides access to the features available to your role.</p>
                    
                    <h6 class="mt-3">Updating Your Profile</h6>
                    <ol>
                        <li>Click on your username in the top-right corner of the page.</li>
                        <li>Select "My Profile" from the dropdown menu.</li>
                        <li>Update your information as needed.</li>
                        <li>Click "Save Changes" to update your profile.</li>
                    </ol>
                    
                    <h6 class="mt-3">Changing Your Password</h6>
                    <ol>
                        <li>Click on your username in the top-right corner of the page.</li>
                        <li>Select "Change Password" from the dropdown menu.</li>
                        <li>Enter your current password and your new password.</li>
                        <li>Click "Change Password" to update your password.</li>
                    </ol>
                    
                    <h6 class="mt-3">Logging Out</h6>
                    <ol>
                        <li>Click on your username in the top-right corner of the page.</li>
                        <li>Select "Logout" from the dropdown menu.</li>
                    </ol>
                </div>
            </div>
            
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">For Residents</h5>
                </div>
                <div class="card-body">
                    <h6>Submitting a Birth Registration</h6>
                    <ol>
                        <li>From your dashboard, click on "Registrations" in the navigation menu.</li>
                        <li>Select "Birth Registration" from the dropdown menu.</li>
                        <li>Fill out the birth registration form with the required information.</li>
                        <li>Upload any required documents.</li>
                        <li>Click "Submit" to submit the registration request.</li>
                    </ol>
                    
                    <h6 class="mt-3">Submitting a Death Registration</h6>
                    <ol>
                        <li>From your dashboard, click on "Registrations" in the navigation menu.</li>
                        <li>Select "Death Registration" from the dropdown menu.</li>
                        <li>Fill out the death registration form with the required information.</li>
                        <li>Upload any required documents.</li>
                        <li>Click "Submit" to submit the registration request.</li>
                    </ol>
                    
                    <h6 class="mt-3">Submitting a Marriage Registration</h6>
                    <ol>
                        <li>From your dashboard, click on "Registrations" in the navigation menu.</li>
                        <li>Select "Marriage Registration" from the dropdown menu.</li>
                        <li>Fill out the marriage registration form with the required information.</li>
                        <li>Upload any required documents.</li>
                        <li>Click "Submit" to submit the registration request.</li>
                    </ol>
                    
                    <h6 class="mt-3">Submitting a Divorce Registration</h6>
                    <ol>
                        <li>From your dashboard, click on "Registrations" in the navigation menu.</li>
                        <li>Select "Divorce Registration" from the dropdown menu.</li>
                        <li>Fill out the divorce registration form with the required information.</li>
                        <li>Upload any required documents.</li>
                        <li>Click "Submit" to submit the registration request.</li>
                    </ol>
                    
                    <h6 class="mt-3">Requesting a Certificate</h6>
                    <ol>
                        <li>From your dashboard, click on "Certificates" in the navigation menu.</li>
                        <li>Select the type of certificate you want to request.</li>
                        <li>Fill out the certificate request form.</li>
                        <li>Click "Submit Request" to submit the certificate request.</li>
                    </ol>
                    
                    <h6 class="mt-3">Viewing Your Certificates</h6>
                    <ol>
                        <li>From your dashboard, click on "Certificates" in the navigation menu.</li>
                        <li>Select "My Certificates" from the dropdown menu.</li>
                        <li>View the list of your certificates.</li>
                        <li>Click on a certificate to view or download it.</li>
                    </ol>
                </div>
            </div>
            
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">For Kebele Admins</h5>
                </div>
                <div class="card-body">
                    <h6>Verifying Registration Requests</h6>
                    <ol>
                        <li>From your dashboard, click on "Pending Verifications" in the navigation menu.</li>
                        <li>View the list of pending registration requests.</li>
                        <li>Click on a request to view the details.</li>
                        <li>Verify the information and documents.</li>
                        <li>Click "Approve" or "Reject" based on your verification.</li>
                    </ol>
                    
                    <h6 class="mt-3">Processing Certificate Requests</h6>
                    <ol>
                        <li>From your dashboard, click on "Certificate Requests" in the navigation menu.</li>
                        <li>View the list of pending certificate requests.</li>
                        <li>Click on a request to view the details.</li>
                        <li>Process the request and generate the certificate.</li>
                        <li>Click "Issue Certificate" to make the certificate available to the resident.</li>
                    </ol>
                    
                    <h6 class="mt-3">Managing Residents</h6>
                    <ol>
                        <li>From your dashboard, click on "Administration" in the navigation menu.</li>
                        <li>Select "Resident Management" from the dropdown menu.</li>
                        <li>View the list of residents in your kebele.</li>
                        <li>Click on a resident to view or edit their information.</li>
                        <li>Click "Add Resident" to add a new resident to your kebele.</li>
                    </ol>
                    
                    <h6 class="mt-3">Generating Reports</h6>
                    <ol>
                        <li>From your dashboard, click on "Administration" in the navigation menu.</li>
                        <li>Select "Reports" from the dropdown menu.</li>
                        <li>Select the type of report you want to generate.</li>
                        <li>Set the parameters for the report.</li>
                        <li>Click "Generate Report" to view the report.</li>
                    </ol>
                </div>
            </div>
            
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">For Town Admins</h5>
                </div>
                <div class="card-body">
                    <h6>Managing Kebeles</h6>
                    <ol>
                        <li>From your dashboard, click on "Administration" in the navigation menu.</li>
                        <li>Select "Kebele Management" from the dropdown menu.</li>
                        <li>View the list of kebeles in your town.</li>
                        <li>Click on a kebele to view or edit its information.</li>
                        <li>Click "Add Kebele" to add a new kebele to your town.</li>
                    </ol>
                    
                    <h6 class="mt-3">Managing Users</h6>
                    <ol>
                        <li>From your dashboard, click on "Administration" in the navigation menu.</li>
                        <li>Select "User Management" from the dropdown menu.</li>
                        <li>View the list of users in your town.</li>
                        <li>Click on a user to view or edit their information.</li>
                        <li>Click "Add User" to add a new user to your town.</li>
                    </ol>
                    
                    <h6 class="mt-3">Generating Reports</h6>
                    <ol>
                        <li>From your dashboard, click on "Administration" in the navigation menu.</li>
                        <li>Select "Reports" from the dropdown menu.</li>
                        <li>Select the type of report you want to generate.</li>
                        <li>Set the parameters for the report.</li>
                        <li>Click "Generate Report" to view the report.</li>
                    </ol>
                </div>
            </div>
            
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">For Admins</h5>
                </div>
                <div class="card-body">
                    <h6>Managing Towns</h6>
                    <ol>
                        <li>From your dashboard, click on "Administration" in the navigation menu.</li>
                        <li>Select "Town Management" from the dropdown menu.</li>
                        <li>View the list of towns in the system.</li>
                        <li>Click on a town to view or edit its information.</li>
                        <li>Click "Add Town" to add a new town to the system.</li>
                    </ol>
                    
                    <h6 class="mt-3">Managing Users</h6>
                    <ol>
                        <li>From your dashboard, click on "Administration" in the navigation menu.</li>
                        <li>Select "User Management" from the dropdown menu.</li>
                        <li>View the list of users in the system.</li>
                        <li>Click on a user to view or edit their information.</li>
                        <li>Click "Add User" to add a new user to the system.</li>
                    </ol>
                    
                    <h6 class="mt-3">System Settings</h6>
                    <ol>
                        <li>From your dashboard, click on "Administration" in the navigation menu.</li>
                        <li>Select "System Settings" from the dropdown menu.</li>
                        <li>Configure the system settings as needed.</li>
                        <li>Click "Save Settings" to apply the changes.</li>
                    </ol>
                    
                    <h6 class="mt-3">System Logs</h6>
                    <ol>
                        <li>From your dashboard, click on "Administration" in the navigation menu.</li>
                        <li>Select "System Logs" from the dropdown menu.</li>
                        <li>View the system logs to monitor activity and identify issues.</li>
                        <li>Use the filters to narrow down the logs by date, user, or action.</li>
                    </ol>
                    
                    <h6 class="mt-3">Database Validation</h6>
                    <ol>
                        <li>From your dashboard, click on "Administration" in the navigation menu.</li>
                        <li>Select "System Test" from the dropdown menu.</li>
                        <li>Click on "Validate Database" to check the database structure.</li>
                        <li>Review the validation results and address any issues.</li>
                    </ol>
                </div>
            </div>
            
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Troubleshooting</h5>
                </div>
                <div class="card-body">
                    <h6>Common Issues and Solutions</h6>
                    
                    <div class="mt-3">
                        <strong>Issue: Unable to log in</strong>
                        <ul>
                            <li>Ensure you are using the correct username and password.</li>
                            <li>Check if your account is active.</li>
                            <li>Contact the system administrator if the issue persists.</li>
                        </ul>
                    </div>
                    
                    <div class="mt-3">
                        <strong>Issue: Unable to submit a registration</strong>
                        <ul>
                            <li>Ensure all required fields are filled out correctly.</li>
                            <li>Check if the documents are in the correct format and size.</li>
                            <li>Try clearing your browser cache and cookies.</li>
                        </ul>
                    </div>
                    
                    <div class="mt-3">
                        <strong>Issue: Unable to view or download a certificate</strong>
                        <ul>
                            <li>Ensure the certificate has been issued.</li>
                            <li>Check if you have the necessary permissions.</li>
                            <li>Try using a different browser or device.</li>
                        </ul>
                    </div>
                    
                    <div class="mt-3">
                        <strong>Issue: System error message</strong>
                        <ul>
                            <li>Note the error message and the action you were trying to perform.</li>
                            <li>Try the action again after a few minutes.</li>
                            <li>Contact the system administrator with the error details.</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Contact Support</h5>
                </div>
                <div class="card-body">
                    <p>If you encounter any issues or have questions about the system, please contact the system administrator:</p>
                    
                    <ul>
                        <li><strong>Email:</strong> support@cvrs.gov.et</li>
                        <li><strong>Phone:</strong> +251 11 123 4567</li>
                        <li><strong>Hours:</strong> Monday to Friday, 8:00 AM to 5:00 PM</li>
                    </ul>
                    
                    <p>For urgent issues outside of regular hours, please call the emergency support line: +251 11 987 6543</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>
