<?php
/**
 * About System Page
 *
 * This file provides information about the Civil and Vital Event Registration System.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'About the System';

// Set sidebar flag
$show_sidebar = false;

// Additional CSS files
$additional_css = [
    'css/global-styles.css'
];

// Additional JavaScript files
$additional_js = [
    'js/main.js'
];

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'additional_css' => $additional_css,
    'additional_js' => $additional_js,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="container">
    <div class="row">
        <div class="col-12">
            <h1 class="my-4">About the Civil and Vital Event Registration System</h1>
        </div>
    </div>
    
    <div class="row mb-5">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    <h2 class="card-title">Our Mission</h2>
                    <p class="card-text">The Civil and Vital Event Registration System (CVRS) is dedicated to providing efficient, accurate, and accessible registration services for births, deaths, marriages, and divorces throughout Ethiopia. Our mission is to ensure that every citizen has proper documentation of vital events, enabling them to access their legal rights and government services.</p>
                    
                    <p>We strive to:</p>
                    <ul>
                        <li>Provide a streamlined registration process for all vital events</li>
                        <li>Ensure the accuracy and security of vital records</li>
                        <li>Make registration services accessible to all citizens</li>
                        <li>Support evidence-based policy making through reliable vital statistics</li>
                        <li>Protect the legal rights of individuals and families</li>
                    </ul>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <img src="images/about-image.jpg" class="card-img-top" alt="CVRS Office">
                <div class="card-body">
                    <h3 class="card-title">Why Registration Matters</h3>
                    <p class="card-text">Civil registration provides legal documentation of vital events in a person's life, establishing their legal identity and family relationships. These records are essential for accessing education, healthcare, social benefits, and other government services.</p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row mb-5">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h2 class="card-title">Our System</h2>
                    <p class="card-text">The Civil and Vital Event Registration System is a comprehensive digital platform designed to streamline the registration process for vital events. Our system connects residents, kebele administrators, and town administrators in a seamless workflow that ensures proper verification and approval of all registrations.</p>
                    
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <h4><i class="fa fa-check-circle text-success"></i> Birth Registration</h4>
                            <p>Our birth registration service allows parents to register their newborns, providing them with legal identity from birth. This registration is crucial for accessing healthcare, education, and other services throughout life.</p>
                        </div>
                        
                        <div class="col-md-6">
                            <h4><i class="fa fa-check-circle text-success"></i> Death Registration</h4>
                            <p>Death registration provides legal documentation of a person's passing, which is necessary for settling estates, claiming benefits, and updating government records. It also contributes to vital statistics for public health planning.</p>
                        </div>
                        
                        <div class="col-md-6">
                            <h4><i class="fa fa-check-circle text-success"></i> Marriage Registration</h4>
                            <p>Marriage registration provides legal recognition of marital relationships, establishing rights and responsibilities between spouses. It's essential for property rights, inheritance, and family benefits.</p>
                        </div>
                        
                        <div class="col-md-6">
                            <h4><i class="fa fa-check-circle text-success"></i> Divorce Registration</h4>
                            <p>Divorce registration legally documents the dissolution of a marriage, clarifying property rights, custody arrangements, and the legal status of both parties. It allows individuals to move forward with legal clarity.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row mb-5">
        <div class="col-12">
            <h2 class="mb-4">Our Registration Process</h2>
        </div>
        
        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 80px; height: 80px;">
                        <h2>1</h2>
                    </div>
                    <h3 class="card-title">Application</h3>
                    <p class="card-text">Residents submit registration applications with required information and documentation.</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 80px; height: 80px;">
                        <h2>2</h2>
                    </div>
                    <h3 class="card-title">Verification</h3>
                    <p class="card-text">Kebele Administrators verify the accuracy of the information provided.</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 80px; height: 80px;">
                        <h2>3</h2>
                    </div>
                    <h3 class="card-title">Approval</h3>
                    <p class="card-text">Town Administrators review and approve verified registrations.</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 80px; height: 80px;">
                        <h2>4</h2>
                    </div>
                    <h3 class="card-title">Certification</h3>
                    <p class="card-text">Official certificates are issued for approved registrations.</p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row mb-5">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h2 class="card-title">User Roles</h2>
                    <p class="card-text">Our system supports three main user roles, each with specific responsibilities in the registration workflow:</p>
                    
                    <div class="row mt-4">
                        <div class="col-md-4">
                            <div class="card h-100">
                                <div class="card-header bg-primary text-white">
                                    <h3 class="card-title mb-0">Town Admin</h3>
                                </div>
                                <div class="card-body">
                                    <p class="card-text">Town Administrators are responsible for:</p>
                                    <ul>
                                        <li>Approving or rejecting verified registrations</li>
                                        <li>Issuing official certificates</li>
                                        <li>Managing Kebele Administrators</li>
                                        <li>Generating town-level reports</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="card h-100">
                                <div class="card-header bg-success text-white">
                                    <h3 class="card-title mb-0">Kebele Admin</h3>
                                </div>
                                <div class="card-body">
                                    <p class="card-text">Kebele Administrators are responsible for:</p>
                                    <ul>
                                        <li>Verifying registration applications</li>
                                        <li>Assisting residents with the registration process</li>
                                        <li>Processing certificate requests</li>
                                        <li>Generating kebele-level reports</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="card h-100">
                                <div class="card-header bg-info text-white">
                                    <h3 class="card-title mb-0">Resident</h3>
                                </div>
                                <div class="card-body">
                                    <p class="card-text">Residents are responsible for:</p>
                                    <ul>
                                        <li>Submitting registration applications</li>
                                        <li>Providing accurate information</li>
                                        <li>Requesting certificates</li>
                                        <li>Updating personal information</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row mb-5">
        <div class="col-12">
            <h2 class="mb-4">Frequently Asked Questions</h2>
        </div>
        
        <div class="col-md-6">
            <div class="accordion" id="faqAccordion1">
                <div class="card">
                    <div class="card-header" id="faqHeading1">
                        <h5 class="mb-0">
                            <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#faqCollapse1" aria-expanded="true" aria-controls="faqCollapse1">
                                Why is civil registration important?
                            </button>
                        </h5>
                    </div>
                    <div id="faqCollapse1" class="collapse show" aria-labelledby="faqHeading1" data-parent="#faqAccordion1">
                        <div class="card-body">
                            Civil registration provides legal documentation of vital events, establishing legal identity and family relationships. These records are essential for accessing education, healthcare, social benefits, and other government services. They also contribute to national statistics for policy planning.
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header" id="faqHeading2">
                        <h5 class="mb-0">
                            <button class="btn btn-link collapsed" type="button" data-toggle="collapse" data-target="#faqCollapse2" aria-expanded="false" aria-controls="faqCollapse2">
                                What happens if I don't register vital events?
                            </button>
                        </h5>
                    </div>
                    <div id="faqCollapse2" class="collapse" aria-labelledby="faqHeading2" data-parent="#faqAccordion1">
                        <div class="card-body">
                            Without proper registration, individuals may face difficulties accessing education, healthcare, social benefits, and other government services. They may also encounter legal issues related to identity, inheritance, property rights, and family relationships. Late registration is often more complicated and may involve additional fees.
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header" id="faqHeading3">
                        <h5 class="mb-0">
                            <button class="btn btn-link collapsed" type="button" data-toggle="collapse" data-target="#faqCollapse3" aria-expanded="false" aria-controls="faqCollapse3">
                                How secure is my information in the system?
                            </button>
                        </h5>
                    </div>
                    <div id="faqCollapse3" class="collapse" aria-labelledby="faqHeading3" data-parent="#faqAccordion1">
                        <div class="card-body">
                            Our system employs robust security measures to protect your personal information. This includes encryption, secure authentication, role-based access control, and comprehensive audit logging. Only authorized personnel can access your information, and all access is logged for security purposes.
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="accordion" id="faqAccordion2">
                <div class="card">
                    <div class="card-header" id="faqHeading4">
                        <h5 class="mb-0">
                            <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#faqCollapse4" aria-expanded="true" aria-controls="faqCollapse4">
                                Can I register events that occurred in the past?
                            </button>
                        </h5>
                    </div>
                    <div id="faqCollapse4" class="collapse show" aria-labelledby="faqHeading4" data-parent="#faqAccordion2">
                        <div class="card-body">
                            Yes, you can register vital events that occurred in the past. However, late registration may require additional documentation and verification. There might also be late registration fees depending on how much time has passed since the event.
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header" id="faqHeading5">
                        <h5 class="mb-0">
                            <button class="btn btn-link collapsed" type="button" data-toggle="collapse" data-target="#faqCollapse5" aria-expanded="false" aria-controls="faqCollapse5">
                                How long does the registration process take?
                            </button>
                        </h5>
                    </div>
                    <div id="faqCollapse5" class="collapse" aria-labelledby="faqHeading5" data-parent="#faqAccordion2">
                        <div class="card-body">
                            The registration process typically takes 7-14 days, depending on the verification and approval process at your local Kebele and Town offices. Complex cases or late registrations may take longer. You can check the status of your application through your account on our system.
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header" id="faqHeading6">
                        <h5 class="mb-0">
                            <button class="btn btn-link collapsed" type="button" data-toggle="collapse" data-target="#faqCollapse6" aria-expanded="false" aria-controls="faqCollapse6">
                                What if I find errors in my certificate?
                            </button>
                        </h5>
                    </div>
                    <div id="faqCollapse6" class="collapse" aria-labelledby="faqHeading6" data-parent="#faqAccordion2">
                        <div class="card-body">
                            If you find errors in your certificate, you should contact your local Kebele office as soon as possible. They will guide you through the correction process, which may require supporting documentation. Minor corrections may be processed quickly, while major changes may require more extensive verification.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer', [
    'additional_js' => $additional_js
]);
?>
