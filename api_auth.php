<?php
// Secure API Key Verification Middleware
function verifySecureApiKey() {
    $api_key = '';
    
    // Check in Apache request headers
    if (function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        if (isset($headers['X-Api-Key'])) {
            $api_key = $headers['X-Api-Key'];
        } elseif (isset($headers['x-api-key'])) {
            $api_key = $headers['x-api-key'];
        }
    }
    
    // Fallback to $_SERVER variables
    if (empty($api_key)) {
        if (isset($_SERVER['HTTP_X_API_KEY'])) {
            $api_key = $_SERVER['HTTP_X_API_KEY'];
        } elseif (isset($_SERVER['HTTP_X_api_key'])) {
            $api_key = $_SERVER['HTTP_X_api_key'];
        }
    }
    
    // Compare with the secure key
    $expected_key = 'mytickets_secure_api_key_2026_sd';
    if ($api_key !== $expected_key) {
        if (ob_get_length()) ob_clean();
        http_response_code(403);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(array(
            "status" => "error",
            "message" => "غير مصرح لك بالوصول: مفتاح API غير صالح أو مفقود."
        ));
        exit();
    }
}

// Execute verification
verifySecureApiKey();
?>
