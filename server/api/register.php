<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') { http_response_code(200); exit(); }

include_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

$data = json_decode(file_get_contents("php://input"));

if(!empty($data->username) && !empty($data->email) && !empty($data->password)) {
    $query = "INSERT INTO users (username, email, password, role) VALUES (:name, :email, :pass, 'customer')";
    $stmt = $db->prepare($query);
    
    // Secure Hash
    $password_hash = password_hash($data->password, PASSWORD_BCRYPT);
    
    $stmt->bindParam(":name", $data->username);
    $stmt->bindParam(":email", $data->email);
    $stmt->bindParam(":pass", $password_hash);
    
    if($stmt->execute()) {
        echo json_encode(["message" => "User registered successfully."]);
    } else {
        http_response_code(503);
        echo json_encode(["message" => "Email likely already exists."]);
    }
}
?>