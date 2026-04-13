<?php
// server/api/users.php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') { http_response_code(200); exit(); }

include_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $query = "SELECT user_id, username, email FROM users";
    $stmt = $db->prepare($query);
    $stmt->execute();
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
}

elseif ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $data = json_decode(file_get_contents("php://input"));
    // Simplified registration
    $query = "INSERT INTO users (username, email, password, phone_number) VALUES (:name, :email, '12345', '0000')";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":name", $data->username);
    $stmt->bindParam(":email", $data->email);
    
    if($stmt->execute()) {
        echo json_encode(["message" => "User created."]);
    } else {
        http_response_code(503);
        echo json_encode(["message" => "Error creating user."]);
    }
}
?>