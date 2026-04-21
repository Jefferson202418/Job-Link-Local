<?php
/**
 * Admin Authentication Handler
 * Handles admin login validation and session management
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Enable error reporting for development (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Session security settings
session_start();
session_regenerate_id(true);

// Admin credentials (in production, store these in a database with hashed passwords)
$ADMIN_USERS = array(
    array(
        'username' => 'admin',
        'password' => 'admin123', // In production, use password_hash()
        'email' => 'admin@joblinklocal.com',
        'role' => 'super_admin'
    )
);

$response = array(
    'success' => false,
    'message' => '',
    'data' => null
);

// Get request method
$requestMethod = $_SERVER['REQUEST_METHOD'];

if ($requestMethod === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Parse POST data
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'login':
        handleAdminLogin($input, $response);
        break;
    
    case 'logout':
        handleAdminLogout($response);
        break;
    
    case 'check_session':
        handleCheckSession($response);
        break;
    
    case 'get_dashboard_stats':
        handleGetDashboardStats($response);
        break;
    
    case 'get_users':
        handleGetUsers($response);
        break;
    
    case 'get_jobs':
        handleGetJobs($response);
        break;
    
    case 'delete_user':
        handleDeleteUser($input, $response);
        break;
    
    case 'delete_job':
        handleDeleteJob($input, $response);
        break;
    
    default:
        $response['message'] = 'Invalid action';
        http_response_code(400);
}

echo json_encode($response);
exit();

/**
 * Handle admin login
 */
function handleAdminLogin($input, &$response) {
    global $ADMIN_USERS;
    
    $username = $input['username'] ?? '';
    $password = $input['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $response['message'] = 'Username and password are required';
        http_response_code(400);
        return;
    }
    
    // Find matching admin user
    $adminUser = null;
    foreach ($ADMIN_USERS as $user) {
        if ($user['username'] === $username) {
            // In production, use password_verify($password, $user['password_hash'])
            if ($user['password'] === $password) {
                $adminUser = $user;
            }
            break;
        }
    }
    
    if ($adminUser === null) {
        // Log failed attempt (in production, use database logging)
        error_log("Failed admin login attempt for user: " . $username . " at " . date('Y-m-d H:i:s'));
        http_response_code(401);
        $response['message'] = 'Invalid username or password';
        return;
    }
    
    // Create session
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_username'] = $adminUser['username'];
    $_SESSION['admin_email'] = $adminUser['email'];
    $_SESSION['admin_role'] = $adminUser['role'];
    $_SESSION['admin_login_time'] = time();
    $_SESSION['admin_ip'] = $_SERVER['REMOTE_ADDR'];
    
    $response['success'] = true;
    $response['message'] = 'Admin login successful';
    $response['data'] = array(
        'username' => $adminUser['username'],
        'email' => $adminUser['email'],
        'role' => $adminUser['role']
    );
}

/**
 * Handle admin logout
 */
function handleAdminLogout(&$response) {
    $_SESSION['admin_logged_in'] = false;
    session_destroy();
    
    $response['success'] = true;
    $response['message'] = 'Logged out successfully';
}

/**
 * Check if admin session is valid
 */
function handleCheckSession(&$response) {
    if (isAdminLoggedIn()) {
        $response['success'] = true;
        $response['message'] = 'Session is valid';
        $response['data'] = array(
            'username' => $_SESSION['admin_username'],
            'email' => $_SESSION['admin_email'],
            'role' => $_SESSION['admin_role']
        );
    } else {
        http_response_code(401);
        $response['message'] = 'Not authenticated';
    }
}

/**
 * Get dashboard statistics
 */
function handleGetDashboardStats(&$response) {
    if (!isAdminLoggedIn()) {
        http_response_code(401);
        $response['message'] = 'Unauthorized';
        return;
    }
    
    $response['success'] = true;
    $response['data'] = array(
        'total_users' => getTotalUsers(),
        'total_jobs' => getTotalJobs(),
        'total_companies' => getTotalCompanies(),
        'total_applications' => getTotalApplications()
    );
}

/**
 * Get all users
 */
function handleGetUsers(&$response) {
    if (!isAdminLoggedIn()) {
        http_response_code(401);
        $response['message'] = 'Unauthorized';
        return;
    }
    
    $response['success'] = true;
    $response['data'] = getAllUsers();
}

/**
 * Get all jobs
 */
function handleGetJobs(&$response) {
    if (!isAdminLoggedIn()) {
        http_response_code(401);
        $response['message'] = 'Unauthorized';
        return;
    }
    
    $response['success'] = true;
    $response['data'] = getAllJobs();
}

/**
 * Delete user
 */
function handleDeleteUser($input, &$response) {
    if (!isAdminLoggedIn()) {
        http_response_code(401);
        $response['message'] = 'Unauthorized';
        return;
    }
    
    $userId = $input['user_id'] ?? null;
    
    if ($userId === null) {
        $response['message'] = 'User ID is required';
        http_response_code(400);
        return;
    }
    
    // TODO: Implement database deletion
    $response['success'] = true;
    $response['message'] = 'User deleted successfully';
}

/**
 * Delete job
 */
function handleDeleteJob($input, &$response) {
    if (!isAdminLoggedIn()) {
        http_response_code(401);
        $response['message'] = 'Unauthorized';
        return;
    }
    
    $jobId = $input['job_id'] ?? null;
    
    if ($jobId === null) {
        $response['message'] = 'Job ID is required';
        http_response_code(400);
        return;
    }
    
    // TODO: Implement database deletion
    $response['success'] = true;
    $response['message'] = 'Job deleted successfully';
}

/**
 * Check if admin is logged in
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

/**
 * Get total users from database
 */
function getTotalUsers() {
    // TODO: Replace with database query
    return 0;
}

/**
 * Get total jobs from database
 */
function getTotalJobs() {
    // TODO: Replace with database query
    return 0;
}

/**
 * Get total companies from database
 */
function getTotalCompanies() {
    // TODO: Replace with database query
    return 0;
}

/**
 * Get total applications from database
 */
function getTotalApplications() {
    // TODO: Replace with database query
    return 0;
}

/**
 * Get all users from database
 */
function getAllUsers() {
    // TODO: Replace with database query
    return array();
}

/**
 * Get all jobs from database
 */
function getAllJobs() {
    // TODO: Replace with database query
    return array();
}
?>
