<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');

define('DB_NAME_MEMBER', 'member'); 
define('DB_NAME_VOTING', 'synctax_voting');

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// CORS Headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

// Database Connection for Voting System
$conn_voting = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME_VOTING);

if ($conn_voting->connect_error) {
    http_response_code(500);
    die(json_encode(['success' => false, 'message' => 'Voting database connection failed: ' . $conn_voting->connect_error]));
}

$conn_voting->set_charset('utf8mb4');

// Database Connection for Member System
$conn_member = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME_MEMBER);

if ($conn_member->connect_error) {
    http_response_code(500);
    die(json_encode(['success' => false, 'message' => 'Member database connection failed: ' . $conn_member->connect_error]));
}

$conn_member->set_charset('utf8mb4');

// Helper Functions
function response($success, $message = '', $data = null, $code = 200) {
    http_response_code($code);
    $response = ['success' => $success];
    if ($message) $response['message'] = $message;
    if ($data !== null) $response['data'] = $data;
    echo json_encode($response);
    exit();
}

function getRequest() {
    $method = $_SERVER['REQUEST_METHOD'];
    $input = json_decode(file_get_contents('php://input'), true);
    return ['method' => $method, 'data' => $input ?? $_REQUEST];
}
?>