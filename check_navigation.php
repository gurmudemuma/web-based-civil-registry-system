<?php
/**
 * Navigation Check Script
 *
 * This script checks the navigation links to ensure they're properly set up.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Navigation Check';

// Initialize variables
$links = [];
$overall_status = 'success';

// Function to check if a file exists
function check_file($file) {
    return file_exists($file);
}

// Function to check if a URL is accessible
function check_url($url) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_NOBODY, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_exec($ch);
    $response_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return $response_code >= 200 && $response_code < 400;
}

// Check navigation links in global_header.php
$header_content = file_get_contents(PATH_TEMPLATES . '/global_header.php');
preg_match_all('/<a\s+href=["\']([^"\']+)["\'][^>]*>/', $header_content, $matches);

if (isset($matches[1])) {
    foreach ($matches[1] as $link) {
        // Skip external links and anchors
        if (strpos($link, 'http') === 0 || strpos($link, '#') === 0) {
            continue;
        }
        
        $links[$link] = [
            'file' => $link,
            'exists' => check_file($link),
            'source' => 'header'
        ];
        
        if (!check_file($link)) {
            $overall_status = 'danger';
        }
    }
}

// Check navigation links in global_footer.php
$footer_content = file_get_contents(PATH_TEMPLATES . '/global_footer.php');
preg_match_all('/<a\s+href=["\']([^"\']+)["\'][^>]*>/', $footer_content, $matches);

if (isset($matches[1])) {
    foreach ($matches[1] as $link) {
        // Skip external links and anchors
        if (strpos($link, 'http') === 0 || strpos($link, '#') === 0) {
            continue;
        }
        
        $links[$link] = [
            'file' => $link,
            'exists' => check_file($link),
            'source' => 'footer'
        ];
        
        if (!check_file($link)) {
            $overall_status = 'danger';
        }
    }
}

// Check certificate pages
$certificate_pages = [
    'birth_certificate.php' => 'Birth Certificate',
    'death_certificate.php' => 'Death Certificate',
    'marriage_certificate.php' => 'Marriage Certificate',
    'divorce_certificate.php' => 'Divorce Certificate',
    'certificate_request.php' => 'Certificate Request',
    'my_certificates.php' => 'My Certificates'
];

foreach ($certificate_pages as $page => $name) {
    $links[$page] = [
        'file' => $page,
        'exists' => check_file($page),
        'source' => 'certificate'
    ];
    
    if (!check_file($page)) {
        $overall_status = 'danger';
    }
}

// Check dashboard pages
$dashboard_pages = [
    'admin_dashboard.php' => 'Admin Dashboard',
    'town_dashboard.php' => 'Town Admin Dashboard',
    'kebele_dashboard.php' => 'Kebele Admin Dashboard',
    'resident_dashboard.php' => 'Resident Dashboard'
];

foreach ($dashboard_pages as $page => $name) {
    $links[$page] = [
        'file' => $page,
        'exists' => check_file($page),
        'source' => 'dashboard'
    ];
    
    if (!check_file($page)) {
        $overall_status = 'danger';
    }
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => true
]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><?php echo htmlspecialchars($page_title); ?></h1>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-<?php echo $overall_status; ?> text-white">
                <h5 class="card-title mb-0">Navigation Check Results</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>File</th>
                                <th>Status</th>
                                <th>Source</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($links as $link => $info): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($link); ?></td>
                                    <td>
                                        <?php if ($info['exists']): ?>
                                            <span class="badge badge-success">Exists</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Missing</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($info['source']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if ($overall_status === 'danger'): ?>
                    <div class="alert alert-danger mt-3">
                        <h5>Navigation Issues Detected</h5>
                        <p>Some navigation links point to files that don't exist. Please create these files or update the navigation links.</p>
                    </div>
                <?php else: ?>
                    <div class="alert alert-success mt-3">
                        <h5>Navigation is Properly Set Up</h5>
                        <p>All navigation links point to existing files.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>
