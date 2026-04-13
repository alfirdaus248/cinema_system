<?php
// server/api/studios.php

// 1. CONFIGURATION
ini_set('display_errors', 1);
error_reporting(E_ALL);

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS"); // Added PUT
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') { http_response_code(200); exit(); }

include_once '../config/database.php';
$db = (new Database())->getConnection();
$method = $_SERVER['REQUEST_METHOD'];

// 2. GET (List)
if ($method == 'GET') {
    $query = "SELECT * FROM studios ORDER BY studio_id ASC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
}

// 3. POST (Create - Now with Floor Level)
elseif ($method == 'POST') {
    $data = json_decode(file_get_contents("php://input"));
    
    if(!empty($data->name) && !empty($data->capacity)) {
        // Updated Query to include floor_level
        $query = "INSERT INTO studios (name, capacity, screen_type, floor_level, is_active) 
                  VALUES (:name, :cap, :type, :floor, 1)";
        $stmt = $db->prepare($query);
        
        $name = htmlspecialchars(strip_tags($data->name));
        // PHP 5.6 Ternary check
        $type = isset($data->screen_type) ? htmlspecialchars(strip_tags($data->screen_type)) : 'Standard';
        $floor = isset($data->floor_level) ? (int)$data->floor_level : 1;

        $stmt->bindParam(":name", $name);
        $stmt->bindParam(":cap", $data->capacity);
        $stmt->bindParam(":type", $type);
        $stmt->bindParam(":floor", $floor);

        if($stmt->execute()) {
            http_response_code(201);
            echo json_encode(["message" => "Studio added."]);
        } else {
            http_response_code(503);
            echo json_encode(["message" => "Unable to add studio."]);
        }
    }
}

// 4. PUT (Update Status - Maintenance Mode)
elseif ($method == 'PUT') {
    $data = json_decode(file_get_contents("php://input"));

    if(!empty($data->id) && isset($data->is_active)) {
        $query = "UPDATE studios SET is_active = :active WHERE studio_id = :id";
        $stmt = $db->prepare($query);
        
        $stmt->bindParam(":active", $data->is_active);
        $stmt->bindParam(":id", $data->id);

        if($stmt->execute()) {
            echo json_encode(["message" => "Studio status updated."]);
        } else {
            http_response_code(503);
            echo json_encode(["message" => "Unable to update status."]);
        }
    }
}

// 5. DELETE (Remove)
elseif ($method == 'DELETE') {
    $data = json_decode(file_get_contents("php://input"));
    if(!empty($data->id)) {
        try {
            $query = "DELETE FROM studios WHERE studio_id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":id", $data->id);
            if($stmt->execute()) { echo json_encode(["message" => "Studio deleted."]); }
            else { throw new Exception("Cannot delete studio (likely has active showtimes)."); }
        } catch(Exception $e) {
            http_response_code(503); echo json_encode(["message" => $e->getMessage()]);
        }
    }
}
?>