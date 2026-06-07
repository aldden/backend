<?php
ob_start();

// Disable direct error reporting to prevent data leaks in production
error_reporting(0);
ini_set('display_errors', 0);

// Include API Key verification middleware
require_once 'api_auth.php';

$host = "fdb1034.awardspace.net";
$port = "3306";
$db_name = "4754290_mytickets";
$username = "4754290_mytickets";
$password = "Google@0115001661#";
try {
    $conn = new PDO("mysql:host=" . $host . ";port=" . $port . ";dbname=" . $db_name, $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $exception) {
    if (ob_get_length()) ob_clean();
    http_response_code(500);
    // Secure generic message to prevent leaking credentials/DB details
    echo json_encode(array(
        "status" => "error",
        "message" => "عذراً، حدث خطأ أثناء الاتصال بقاعدة البيانات."
    ));
    error_log("Database connection failed: " . $exception->getMessage());
    exit();
}
?>
