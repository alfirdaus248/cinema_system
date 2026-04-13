<?php
// server/api/showtimes.php

// 1. CONFIGURATION
ini_set('display_errors', 1);
error_reporting(E_ALL);

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') { http_response_code(200); exit(); }

include_once '../config/database.php';
$db = (new Database())->getConnection();
$method = $_SERVER['REQUEST_METHOD'];

// 2. GET (List Showtimes)
if ($method == 'GET') {
    $query = "SELECT 
                s.showtime_id, s.start_time, s.end_time, s.price, 
                m.title AS movie_title, 
                st.name AS studio_name 
              FROM showtimes s
              JOIN movies m ON s.movie_id = m.movie_id
              JOIN studios st ON s.studio_id = st.studio_id
              ORDER BY s.start_time ASC";

    $stmt = $db->prepare($query);
    $stmt->execute();
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
}

// 3. POST (Create Schedule - NOW WITH CONFLICT DETECTION)
elseif ($method == 'POST') {
    $data = json_decode(file_get_contents("php://input"));

    if(!empty($data->movie_id) && !empty($data->studio_id) && !empty($data->start_time)) {
        
        // A. Calculate End Time (Assuming 2 hours duration + 15 min cleaning)
        // In a real app, you'd fetch the movie's specific duration from the DB.
        // For now, we hardcode 2 hours (120 mins).
        $startTime = $data->start_time;
        $endTime = date('Y-m-d H:i:s', strtotime($startTime . ' + 120 minutes'));

        // B. CHECK FOR CONFLICTS
        // "Find any show in THIS studio where dates overlap"
        $checkQuery = "SELECT * FROM showtimes 
                       WHERE studio_id = :studio 
                       AND (start_time < :new_end AND end_time > :new_start)";
        
        $stmtCheck = $db->prepare($checkQuery);
        $stmtCheck->bindParam(":studio", $data->studio_id);
        $stmtCheck->bindParam(":new_start", $startTime);
        $stmtCheck->bindParam(":new_end", $endTime);
        $stmtCheck->execute();

        if($stmtCheck->rowCount() > 0) {
            // Conflict Found!
            http_response_code(409); // 409 Conflict
            echo json_encode(["message" => "Error: This time slot overlaps with another movie in this studio!"]);
            exit();
        }

        // C. No Conflict? Insert!
        $query = "INSERT INTO showtimes (movie_id, studio_id, start_time, end_time, price) VALUES (:movie, :studio, :start, :end, :price)";
        $stmt = $db->prepare($query);

        $stmt->bindParam(":movie", $data->movie_id);
        $stmt->bindParam(":studio", $data->studio_id);
        $stmt->bindParam(":start", $startTime);
        $stmt->bindParam(":end", $endTime); 
        $stmt->bindParam(":price", $data->price);

        if($stmt->execute()) {
            http_response_code(201);
            echo json_encode(["message" => "Showtime created."]);
        } else {
            http_response_code(503);
            echo json_encode(["message" => "Error creating showtime."]);
        }
    }
}

// 4. DELETE (Remove Schedule)
elseif ($method == 'DELETE') {
    $data = json_decode(file_get_contents("php://input"));
    
    if(!empty($data->id)) {
        try {
            $db->beginTransaction();

            $queryBookings = "DELETE FROM bookings WHERE showtime_id = :sid";
            $stmtB = $db->prepare($queryBookings);
            $stmtB->bindParam(":sid", $data->id);
            $stmtB->execute();

            $queryShow = "DELETE FROM showtimes WHERE showtime_id = :sid";
            $stmtS = $db->prepare($queryShow);
            $stmtS->bindParam(":sid", $data->id);
            $stmtS->execute();

            $db->commit();
            echo json_encode(["message" => "Showtime deleted."]);
        } catch (Exception $e) {
            $db->rollBack();
            http_response_code(503);
            echo json_encode(["message" => "Error deleting showtime."]);
        }
    }
}
?>