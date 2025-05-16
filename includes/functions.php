<?php
/**
 * Application functions
 *
 * This file contains application-specific functions.
 */

// Include required files
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/utilities.php';
require_once __DIR__ . '/../db/connection.php';

/**
 * Check system status
 *
 * @return array System status information
 */
function check_system_status() {
    global $db;

    $status = [
        'database' => false,
        'session' => false,
        'logs_writable' => false,
        'uploads_writable' => false
    ];

    // Check database connection
    if (isset($db) && $db->isConnected()) {
        $status['database'] = true;
    }

    // Check session status
    if (session_status() === PHP_SESSION_ACTIVE) {
        $status['session'] = true;
    }

    // Check if logs directory is writable
    $logs_dir = __DIR__ . '/../logs';
    if (file_exists($logs_dir) && is_writable($logs_dir)) {
        $status['logs_writable'] = true;
    }

    // Check if uploads directory is writable
    $uploads_dir = __DIR__ . '/../uploads';
    if (file_exists($uploads_dir) && is_writable($uploads_dir)) {
        $status['uploads_writable'] = true;
    }

    return $status;
}

/**
 * Get user details by ID
 *
 * @param int $user_id User ID
 * @return array|false User details or false if not found
 */
function get_user_by_id($user_id) {
    global $conn;
    try {
        $sql = "SELECT * FROM account WHERE account_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$user_id]);
        return $stmt->fetch();
    } catch(PDOException $e) {
        error_log("Error getting user by ID: " . $e->getMessage());
        return false;
    }
}

/**
 * Get user details by username
 *
 * @param string $username Username
 * @return array|false User details or false if not found
 */
function get_user_by_username($username) {
    global $conn;
    try {
        $sql = "SELECT * FROM account WHERE username = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$username]);
        return $stmt->fetch();
    } catch(PDOException $e) {
        error_log("Error getting user by username: " . $e->getMessage());
        return false;
    }
}

/**
 * Get birth record by ID
 *
 * @param int $birth_id Birth record ID
 * @return array|false Birth record or false if not found
 */
function get_birth_record($birth_id) {
    global $conn;
    try {
        $sql = "SELECT * FROM birth WHERE birth_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$birth_id]);
        return $stmt->fetch();
    } catch(PDOException $e) {
        error_log("Error getting birth record: " . $e->getMessage());
        return false;
    }
}

/**
 * Get death record by ID
 *
 * @param int $death_id Death record ID
 * @return array|false Death record or false if not found
 */
function get_death_record($death_id) {
    global $conn;
    try {
        $sql = "SELECT * FROM death WHERE death_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$death_id]);
        return $stmt->fetch();
    } catch(PDOException $e) {
        error_log("Error getting death record: " . $e->getMessage());
        return false;
    }
}

/**
 * Get marriage record by ID
 *
 * @param int $marriage_id Marriage record ID
 * @return array|false Marriage record or false if not found
 */
function get_marriage_record($marriage_id) {
    global $conn;
    try {
        $sql = "SELECT * FROM marriage WHERE marriage_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$marriage_id]);
        return $stmt->fetch();
    } catch(PDOException $e) {
        error_log("Error getting marriage record: " . $e->getMessage());
        return false;
    }
}

/**
 * Get divorce record by ID
 *
 * @param int $divorce_id Divorce record ID
 * @return array|false Divorce record or false if not found
 */
function get_divorce_record($divorce_id) {
    global $conn;
    try {
        $sql = "SELECT * FROM divorce WHERE divorce_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$divorce_id]);
        return $stmt->fetch();
    } catch(PDOException $e) {
        error_log("Error getting divorce record: " . $e->getMessage());
        return false;
    }
}

/**
 * Get resident by ID
 *
 * @param int $resident_id Resident ID
 * @return array|false Resident details or false if not found
 */
function get_resident($resident_id) {
    global $conn;
    try {
        $sql = "SELECT * FROM resident WHERE resident_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$resident_id]);
        return $stmt->fetch();
    } catch(PDOException $e) {
        error_log("Error getting resident: " . $e->getMessage());
        return false;
    }
}

/**
 * Search residents by name
 *
 * @param string $name Name to search for
 * @param int $limit Maximum number of results
 * @return array Residents matching the search
 */
function search_residents_by_name($name, $limit = 10) {
    global $conn;
    try {
        $search = "%$name%";
        $sql = "SELECT * FROM resident WHERE fname LIKE ? OR lname LIKE ? LIMIT ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$search, $search, $limit]);
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        error_log("Error searching residents: " . $e->getMessage());
        return [];
    }
}

/**
 * Get statistics for dashboard
 *
 * @return array Statistics
 */
function get_dashboard_statistics() {
    global $conn;
    try {
        $stats = [];

        // Get total residents
        $sql = "SELECT COUNT(*) FROM resident";
        $stmt = $conn->query($sql);
        $stats['total_residents'] = $stmt->fetchColumn();

        // Get total births this year
        $sql = "SELECT COUNT(*) FROM birth WHERE YEAR(dob) = YEAR(CURRENT_DATE())";
        $stmt = $conn->query($sql);
        $stats['births_this_year'] = $stmt->fetchColumn();

        // Get total deaths this year
        $sql = "SELECT COUNT(*) FROM death WHERE YEAR(dod) = YEAR(CURRENT_DATE())";
        $stmt = $conn->query($sql);
        $stats['deaths_this_year'] = $stmt->fetchColumn();

        // Get total marriages this year
        $sql = "SELECT COUNT(*) FROM marriage WHERE YEAR(dom) = YEAR(CURRENT_DATE())";
        $stmt = $conn->query($sql);
        $stats['marriages_this_year'] = $stmt->fetchColumn();

        // Get total divorces this year
        $sql = "SELECT COUNT(*) FROM divorce WHERE YEAR(dod) = YEAR(CURRENT_DATE())";
        $stmt = $conn->query($sql);
        $stats['divorces_this_year'] = $stmt->fetchColumn();

        return $stats;
    } catch(PDOException $e) {
        error_log("Error getting dashboard statistics: " . $e->getMessage());
        return [
            'total_residents' => 0,
            'births_this_year' => 0,
            'deaths_this_year' => 0,
            'marriages_this_year' => 0,
            'divorces_this_year' => 0
        ];
    }
}

/**
 * Generate pagination links
 *
 * @param int $current_page Current page number
 * @param int $total_pages Total number of pages
 * @param string $url_pattern URL pattern with %d placeholder for page number
 * @return string HTML for pagination links
 */
function generate_pagination($current_page, $total_pages, $url_pattern) {
    if ($total_pages <= 1) {
        return '';
    }

    $html = '<ul class="pagination">';

    // Previous page link
    if ($current_page > 1) {
        $html .= sprintf('<li><a href="' . $url_pattern . '">&laquo;</a></li>', $current_page - 1);
    } else {
        $html .= '<li class="disabled"><span>&laquo;</span></li>';
    }

    // Page links
    $start = max(1, $current_page - 2);
    $end = min($total_pages, $current_page + 2);

    if ($start > 1) {
        $html .= sprintf('<li><a href="' . $url_pattern . '">1</a></li>', 1);
        if ($start > 2) {
            $html .= '<li class="disabled"><span>...</span></li>';
        }
    }

    for ($i = $start; $i <= $end; $i++) {
        if ($i == $current_page) {
            $html .= '<li class="active"><span>' . $i . '</span></li>';
        } else {
            $html .= sprintf('<li><a href="' . $url_pattern . '">' . $i . '</a></li>', $i);
        }
    }

    if ($end < $total_pages) {
        if ($end < $total_pages - 1) {
            $html .= '<li class="disabled"><span>...</span></li>';
        }
        $html .= sprintf('<li><a href="' . $url_pattern . '">' . $total_pages . '</a></li>', $total_pages);
    }

    // Next page link
    if ($current_page < $total_pages) {
        $html .= sprintf('<li><a href="' . $url_pattern . '">&raquo;</a></li>', $current_page + 1);
    } else {
        $html .= '<li class="disabled"><span>&raquo;</span></li>';
    }

    $html .= '</ul>';

    return $html;
}
?>
