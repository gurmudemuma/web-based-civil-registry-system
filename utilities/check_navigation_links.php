<?php
/**
 * Check Navigation Links
 * 
 * This script checks all navigation links in the system to ensure they point to valid destinations.
 */

// Initialize arrays
$all_links = [];
$invalid_links = [];
$redirections = [];

// Check if running in command line
$is_cli = (php_sapi_name() === 'cli');

// Function to output message based on environment
function output_message($message) {
    global $is_cli;
    if ($is_cli) {
        echo $message . PHP_EOL;
    } else {
        echo htmlspecialchars($message) . '<br>';
    }
}

// Function to recursively get all PHP files
function get_php_files($dir) {
    $php_files = [];
    
    // Skip these directories
    $skip_dirs = ['.git', 'vendor', 'node_modules'];
    
    if (is_dir($dir)) {
        $files = scandir($dir);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..' || in_array($file, $skip_dirs)) {
                continue;
            }
            
            $path = $dir . '/' . $file;
            
            if (is_dir($path)) {
                $php_files = array_merge($php_files, get_php_files($path));
            } elseif (pathinfo($path, PATHINFO_EXTENSION) === 'php') {
                $php_files[] = $path;
            }
        }
    }
    
    return $php_files;
}

// Function to extract links from a file
function extract_links($file_path, $content) {
    global $all_links;
    
    // Extract href attributes
    preg_match_all('/href\s*=\s*["\']([^"\']*\.php[^"\']*)["\']/', $content, $href_matches);
    
    // Extract redirect calls
    preg_match_all('/redirect\s*\(\s*["\']([^"\']*\.php[^"\']*)["\']/', $content, $redirect_matches);
    
    // Extract header location calls
    preg_match_all('/header\s*\(\s*["\']Location:\s*([^"\']*\.php[^"\']*)["\']/', $content, $header_matches);
    
    // Combine all matches
    $links = array_merge($href_matches[1], $redirect_matches[1], $header_matches[1]);
    
    // Add to all_links array
    foreach ($links as $link) {
        // Remove query string
        $base_link = strtok($link, '?');
        
        $all_links[] = [
            'source_file' => $file_path,
            'link' => $link,
            'base_link' => $base_link
        ];
    }
}

// Function to check if a file exists
function file_exists_case_sensitive($file_path) {
    if (file_exists($file_path)) {
        $directory = dirname($file_path);
        $file_name = basename($file_path);
        $directory_contents = scandir($directory);
        
        return in_array($file_name, $directory_contents);
    }
    
    return false;
}

// Get all PHP files
$all_php_files = get_php_files('..');

output_message("Found " . count($all_php_files) . " PHP files to analyze.");

// Extract links from each file
foreach ($all_php_files as $file) {
    $content = file_get_contents($file);
    extract_links($file, $content);
}

output_message("Found " . count($all_links) . " links in the codebase.");

// Check each link
foreach ($all_links as $link_info) {
    $base_link = $link_info['base_link'];
    
    // Skip links with variables
    if (strpos($base_link, '<?php') !== false || strpos($base_link, '${') !== false) {
        continue;
    }
    
    // Check if the file exists
    if (!file_exists_case_sensitive('../' . $base_link)) {
        $invalid_links[] = $link_info;
    }
}

// Check for redirections
foreach ($all_php_files as $file) {
    $content = file_get_contents($file);
    
    // Check for redirect function calls
    if (preg_match_all('/redirect\s*\(\s*["\']([^"\']*)["\']/', $content, $matches)) {
        foreach ($matches[1] as $redirect) {
            $redirections[] = [
                'source_file' => $file,
                'destination' => $redirect
            ];
        }
    }
    
    // Check for header location calls
    if (preg_match_all('/header\s*\(\s*["\']Location:\s*([^"\']*)["\']/', $content, $matches)) {
        foreach ($matches[1] as $redirect) {
            $redirections[] = [
                'source_file' => $file,
                'destination' => $redirect
            ];
        }
    }
}

// Output results
output_message("\n=== Navigation Check Results ===");
output_message("Total PHP files analyzed: " . count($all_php_files));
output_message("Total links found: " . count($all_links));
output_message("Invalid links found: " . count($invalid_links));
output_message("Redirections found: " . count($redirections));

if (!empty($invalid_links)) {
    output_message("\n=== Invalid Links ===");
    foreach ($invalid_links as $index => $link_info) {
        output_message(($index + 1) . ". In " . $link_info['source_file'] . ": " . $link_info['link'] . " (File does not exist)");
    }
}

if (!empty($redirections)) {
    output_message("\n=== Redirections ===");
    foreach ($redirections as $index => $redirection) {
        output_message(($index + 1) . ". From " . $redirection['source_file'] . " to " . $redirection['destination']);
    }
}

// If running in browser, provide a more user-friendly output
if (!$is_cli) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Check Navigation Links</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                margin: 20px;
                line-height: 1.6;
            }
            .container {
                max-width: 800px;
                margin: 0 auto;
            }
            h1, h2 {
                color: #333;
            }
            .summary {
                margin-top: 20px;
                padding: 10px;
                background-color: #f5f5f5;
                border-radius: 5px;
            }
            .link-list {
                margin-top: 20px;
            }
            .link-item {
                padding: 10px;
                margin-bottom: 5px;
                border-radius: 5px;
                background-color: #f8d7da;
                border: 1px solid #f5c6cb;
            }
            .redirection-item {
                padding: 10px;
                margin-bottom: 5px;
                border-radius: 5px;
                background-color: #fff3cd;
                border: 1px solid #ffeeba;
            }
            .actions {
                margin-top: 20px;
            }
            .btn {
                display: inline-block;
                padding: 8px 16px;
                background-color: #007bff;
                color: white;
                text-decoration: none;
                border-radius: 4px;
                margin-right: 10px;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <h1>Check Navigation Links</h1>
            
            <div class="summary">
                <h2>Results</h2>
                <p>Total PHP files analyzed: <?php echo count($all_php_files); ?></p>
                <p>Total links found: <?php echo count($all_links); ?></p>
                <p>Invalid links found: <?php echo count($invalid_links); ?></p>
                <p>Redirections found: <?php echo count($redirections); ?></p>
            </div>
            
            <?php if (!empty($invalid_links)): ?>
                <div class="link-list">
                    <h2>Invalid Links</h2>
                    <?php foreach ($invalid_links as $link_info): ?>
                        <div class="link-item">
                            <strong>In <?php echo htmlspecialchars($link_info['source_file']); ?>:</strong>
                            <?php echo htmlspecialchars($link_info['link']); ?> (File does not exist)
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($redirections)): ?>
                <div class="link-list">
                    <h2>Redirections</h2>
                    <?php foreach ($redirections as $redirection): ?>
                        <div class="redirection-item">
                            <strong>From <?php echo htmlspecialchars($redirection['source_file']); ?></strong>
                            to <?php echo htmlspecialchars($redirection['destination']); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <div class="actions">
                <a href="../index.php" class="btn">Return to Home</a>
                <a href="fix_navigation_links.php" class="btn">Fix Navigation Links</a>
            </div>
        </div>
    </body>
    </html>
    <?php
}
?>
