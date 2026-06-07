<?php
error_reporting(0);
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

include_once 'db_connect.php';

// Handle JSON payload if $_POST is empty or missing fields
$inputJSON = file_get_contents('php://input');
$input = json_decode($inputJSON, TRUE);
if (is_array($input)) {
    $_POST = array_merge($_POST, $input);
}

// Check if data is sent via POST
$id = $_POST['id'] ?? '';
$name = $_POST['name'] ?? '';
$address = $_POST['address'] ?? '';
$email = $_POST['email'] ?? '';
$phone1_code = $_POST['phone1_code'] ?? '';
$phone1_no = $_POST['phone1_no'] ?? '';
$phone2_code = $_POST['phone2_code'] ?? '';
$phone2_no = $_POST['phone2_no'] ?? '';
$description = $_POST['description'] ?? '';

if(!empty($id) && !empty($name) && !empty($address) && !empty($phone1_no)) {
    // Logo processing is optional for updates
    $logo_path = null;
    $update_logo_query = "";
    
    if(isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $file_name = $_FILES['logo']['name'];
        $file_size = $_FILES['logo']['size'];
        $file_tmp  = $_FILES['logo']['tmp_name'];
        
        // 1. Check Extension
        $allowed_extensions = array("jpeg", "jpg", "png", "webp");
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        // 2. Check if it's a real image structure using getimagesize
        $image_info = @getimagesize($file_tmp);
        
        if(!in_array($file_ext, $allowed_extensions) || $image_info === false) {
            http_response_code(400);
            echo json_encode(array("status" => "error", "message" => "نوع الملف غير مسموح به! يسمح فقط بملفات الصور الجائزة (jpg, png, webp)."));
            exit();
        }
        
        // 3. Check MIME type strictly
        $allowed_mimes = array("image/jpeg", "image/png", "image/webp", "image/pjpeg", "image/x-png");
        if (!in_array($image_info['mime'], $allowed_mimes)) {
            http_response_code(400);
            echo json_encode(array("status" => "error", "message" => "نوع ملف الصورة غير مسموح به."));
            exit();
        }

        // 4. Check File Size (Max 2MB)
        if($file_size > 2 * 1024 * 1024) {
            http_response_code(400);
            echo json_encode(array("status" => "error", "message" => "حجم الصورة كبير جداً، الحد الأقصى هو 2 ميجابايت."));
            exit();
        }

        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $file_name = time() . '_' . basename($file_name);
        $target_file = $upload_dir . $file_name;
        
        if(move_uploaded_file($file_tmp, $target_file)) {
            $logo_path = $target_file;
            $update_logo_query = ", logo_path = :logo_path";
        }
    }

    try {
        $query = "UPDATE companies SET 
                    name = :name, 
                    address = :address, 
                    email = :email, 
                    phone1_code = :phone1_code, 
                    phone1_no = :phone1_no, 
                    phone2_code = :phone2_code, 
                    phone2_no = :phone2_no, 
                    description = :description
                  " . $update_logo_query . " WHERE id = :id";
        
        $stmt = $conn->prepare($query);
        
        $stmt->bindParam(":id", $id);
        $stmt->bindParam(":name", htmlspecialchars(strip_tags($name)));
        $stmt->bindParam(":address", htmlspecialchars(strip_tags($address)));
        $stmt->bindParam(":email", htmlspecialchars(strip_tags($email)));
        $stmt->bindParam(":phone1_code", $phone1_code);
        $stmt->bindParam(":phone1_no", $phone1_no);
        $stmt->bindParam(":phone2_code", $phone2_code);
        $stmt->bindParam(":phone2_no", $phone2_no);
        $stmt->bindParam(":description", htmlspecialchars(strip_tags($description)));
        
        if($logo_path !== null) {
            $stmt->bindParam(":logo_path", $logo_path);
        }
        
        if($stmt->execute()) {
            http_response_code(200);
            echo json_encode(array("status" => "success", "message" => "تم تحديث بيانات الشركة بنجاح", "logo" => $logo_path));
        } else {
            http_response_code(500);
            echo json_encode(array("status" => "error", "message" => "تعذر تحديث الشركة"));
        }
    } catch (Exception $e) {
        error_log("Update Company Exception: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(array(
            "status" => "error", 
            "message" => "حدث خطأ في قاعدة البيانات أثناء تحديث الشركة."
        ));
    }
} else {
    http_response_code(400);
    echo json_encode(array("status" => "error", "message" => "بيانات غير مكتملة. تأكد من إدخال الاسم والعنوان ورقم الهاتف."));
}
?>
