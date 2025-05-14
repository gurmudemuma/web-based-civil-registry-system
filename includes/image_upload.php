<?php
/**
 * Image Upload Handler
 *
 * This file provides functions for handling image uploads in the system.
 */

// Define allowed image types and maximum file size
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('MAX_IMAGE_SIZE', 5 * 1024 * 1024); // 5MB

/**
 * Upload an image file
 *
 * @param array $file The uploaded file ($_FILES array element)
 * @param string $destination The destination directory (relative to uploads directory)
 * @param string $filename Optional custom filename (without extension)
 * @param array $options Optional additional options (max_width, max_height, etc.)
 * @return array Result with status and message/filename
 */
function upload_image($file, $destination, $filename = null, $options = []) {
    global $logger;
    
    // Initialize result array
    $result = [
        'status' => false,
        'message' => '',
        'filename' => '',
        'path' => ''
    ];
    
    // Check if file was uploaded
    if (!isset($file) || !is_array($file) || $file['error'] !== UPLOAD_ERR_OK) {
        $error_message = get_upload_error_message($file['error'] ?? UPLOAD_ERR_NO_FILE);
        $result['message'] = "Upload failed: $error_message";
        $logger->logError("Image upload failed: $error_message");
        return $result;
    }
    
    // Check file size
    if ($file['size'] > MAX_IMAGE_SIZE) {
        $max_size_mb = MAX_IMAGE_SIZE / (1024 * 1024);
        $result['message'] = "File is too large. Maximum size is {$max_size_mb}MB.";
        $logger->logError("Image upload failed: File too large ({$file['size']} bytes)");
        return $result;
    }
    
    // Check file type
    $file_type = mime_content_type($file['tmp_name']);
    if (!in_array($file_type, ALLOWED_IMAGE_TYPES)) {
        $allowed_types = implode(', ', array_map(function($type) {
            return str_replace('image/', '', $type);
        }, ALLOWED_IMAGE_TYPES));
        
        $result['message'] = "Invalid file type. Allowed types: $allowed_types";
        $logger->logError("Image upload failed: Invalid file type ($file_type)");
        return $result;
    }
    
    // Create destination directory if it doesn't exist
    $upload_dir = PATH_UPLOADS . '/' . trim($destination, '/');
    if (!is_dir($upload_dir)) {
        if (!mkdir($upload_dir, 0755, true)) {
            $result['message'] = "Failed to create upload directory.";
            $logger->logError("Image upload failed: Could not create directory $upload_dir");
            return $result;
        }
    }
    
    // Generate filename if not provided
    if (empty($filename)) {
        $filename = uniqid('img_');
    } else {
        // Sanitize filename
        $filename = preg_replace('/[^a-z0-9_-]/i', '_', $filename);
    }
    
    // Get file extension
    $extension = get_file_extension($file_type);
    
    // Full filename with extension
    $full_filename = $filename . '.' . $extension;
    
    // Full path to save the file
    $upload_path = $upload_dir . '/' . $full_filename;
    
    // Check if file already exists and rename if necessary
    if (file_exists($upload_path)) {
        $filename = $filename . '_' . time();
        $full_filename = $filename . '.' . $extension;
        $upload_path = $upload_dir . '/' . $full_filename;
    }
    
    // Process image if needed (resize, etc.)
    if (!empty($options['max_width']) || !empty($options['max_height'])) {
        $processed = process_image($file['tmp_name'], $upload_path, $options);
        if (!$processed) {
            $result['message'] = "Failed to process image.";
            $logger->logError("Image upload failed: Could not process image");
            return $result;
        }
    } else {
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
            $result['message'] = "Failed to save uploaded file.";
            $logger->logError("Image upload failed: Could not move uploaded file to $upload_path");
            return $result;
        }
    }
    
    // Set permissions
    chmod($upload_path, 0644);
    
    // Return success
    $result['status'] = true;
    $result['filename'] = $full_filename;
    $result['path'] = $destination . '/' . $full_filename;
    $result['message'] = "File uploaded successfully.";
    
    $logger->logInfo("Image uploaded successfully: {$result['path']}");
    
    return $result;
}

/**
 * Process an image (resize, crop, etc.)
 *
 * @param string $source_path Source file path
 * @param string $destination_path Destination file path
 * @param array $options Processing options
 * @return bool Success or failure
 */
function process_image($source_path, $destination_path, $options = []) {
    // Check if GD extension is available
    if (!extension_loaded('gd')) {
        return false;
    }
    
    // Get image info
    $image_info = getimagesize($source_path);
    if ($image_info === false) {
        return false;
    }
    
    $width = $image_info[0];
    $height = $image_info[1];
    $type = $image_info[2];
    
    // Create image resource based on type
    switch ($type) {
        case IMAGETYPE_JPEG:
            $image = imagecreatefromjpeg($source_path);
            break;
        case IMAGETYPE_PNG:
            $image = imagecreatefrompng($source_path);
            break;
        case IMAGETYPE_GIF:
            $image = imagecreatefromgif($source_path);
            break;
        case IMAGETYPE_WEBP:
            $image = imagecreatefromwebp($source_path);
            break;
        default:
            return false;
    }
    
    if ($image === false) {
        return false;
    }
    
    // Calculate new dimensions
    $new_width = $width;
    $new_height = $height;
    
    if (!empty($options['max_width']) && $width > $options['max_width']) {
        $new_width = $options['max_width'];
        $new_height = ($height / $width) * $new_width;
    }
    
    if (!empty($options['max_height']) && $new_height > $options['max_height']) {
        $new_height = $options['max_height'];
        $new_width = ($width / $height) * $new_height;
    }
    
    // Create new image with new dimensions
    $new_image = imagecreatetruecolor($new_width, $new_height);
    
    // Preserve transparency for PNG and GIF
    if ($type === IMAGETYPE_PNG || $type === IMAGETYPE_GIF) {
        imagecolortransparent($new_image, imagecolorallocate($new_image, 0, 0, 0));
        imagealphablending($new_image, false);
        imagesavealpha($new_image, true);
    }
    
    // Resize image
    imagecopyresampled($new_image, $image, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
    
    // Save image based on type
    $result = false;
    switch ($type) {
        case IMAGETYPE_JPEG:
            $result = imagejpeg($new_image, $destination_path, 90);
            break;
        case IMAGETYPE_PNG:
            $result = imagepng($new_image, $destination_path, 9);
            break;
        case IMAGETYPE_GIF:
            $result = imagegif($new_image, $destination_path);
            break;
        case IMAGETYPE_WEBP:
            $result = imagewebp($new_image, $destination_path, 90);
            break;
    }
    
    // Free memory
    imagedestroy($image);
    imagedestroy($new_image);
    
    return $result;
}

/**
 * Get file extension from MIME type
 *
 * @param string $mime_type MIME type
 * @return string File extension
 */
function get_file_extension($mime_type) {
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp'
    ];
    
    return $extensions[$mime_type] ?? 'jpg';
}

/**
 * Get upload error message
 *
 * @param int $error_code PHP upload error code
 * @return string Error message
 */
function get_upload_error_message($error_code) {
    switch ($error_code) {
        case UPLOAD_ERR_INI_SIZE:
            return 'The uploaded file exceeds the upload_max_filesize directive in php.ini';
        case UPLOAD_ERR_FORM_SIZE:
            return 'The uploaded file exceeds the MAX_FILE_SIZE directive in the HTML form';
        case UPLOAD_ERR_PARTIAL:
            return 'The uploaded file was only partially uploaded';
        case UPLOAD_ERR_NO_FILE:
            return 'No file was uploaded';
        case UPLOAD_ERR_NO_TMP_DIR:
            return 'Missing a temporary folder';
        case UPLOAD_ERR_CANT_WRITE:
            return 'Failed to write file to disk';
        case UPLOAD_ERR_EXTENSION:
            return 'A PHP extension stopped the file upload';
        default:
            return 'Unknown upload error';
    }
}
?>
