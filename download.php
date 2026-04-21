<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$file = isset($_GET['file']) ? $_GET['file'] : '';

// Security check - only allow files from the uploads directory
if (empty($file) || strpos($file, '..') !== false || !file_exists($file)) {
    http_response_code(404);
    die("File not found.");
}

// Verify it's a file we're allowed to download
if (strpos(realpath($file), realpath('uploads/')) !== 0) {
    http_response_code(403);
    die("Access denied.");
}

// Get file info
$file_name = basename($file);
$file_size = filesize($file);
$file_type = mime_content_type($file);

// Force download
header('Content-Type: ' . $file_type);
header('Content-Disposition: attachment; filename="' . $file_name . '"');
header('Content-Length: ' . $file_size);
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: no-cache');

// Read and output the file
readfile($file);
exit();
?>
