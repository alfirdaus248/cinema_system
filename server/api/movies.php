<?php
// server/api/movies.php

// 1. CONFIGURATION & HEADERS
ini_set('display_errors', 1);
error_reporting(E_ALL);

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') { http_response_code(200); exit(); }

include_once '../config/database.php';
$db = (new Database())->getConnection();
$method = $_SERVER["REQUEST_METHOD"];

// 2. GET (READ)
if ($method == 'GET') {
    $query = "SELECT * FROM movies ORDER BY movie_id DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
}

// 3. POST (CREATE)
elseif ($method == 'POST') {
    $data = json_decode(file_get_contents("php://input"));
    if(!empty($data->title) && !empty($data->duration_min)) {
        $query = "INSERT INTO movies (title, genre, duration_min, poster_url, rating, release_date) VALUES (:title, :genre, :dur, :url, :rate, :date)";
        $stmt = $db->prepare($query);
        
        $title = htmlspecialchars(strip_tags($data->title));
        $genre = htmlspecialchars(strip_tags($data->genre));
        $duration = htmlspecialchars(strip_tags($data->duration_min));
        $poster = htmlspecialchars(strip_tags($data->poster_url));
        $rating = htmlspecialchars(strip_tags($data->rating));
        $release = htmlspecialchars(strip_tags($data->release_date));

        $stmt->bindParam(":title", $title);
        $stmt->bindParam(":genre", $genre);
        $stmt->bindParam(":dur", $duration);
        $stmt->bindParam(":url", $poster);
        $stmt->bindParam(":rate", $rating);
        $stmt->bindParam(":date", $release);

        if($stmt->execute()) {
            http_response_code(201);
            echo json_encode(["message" => "Movie created."]);
        } else {
            http_response_code(503);
            echo json_encode(["message" => "Unable to create movie."]);
        }
    } else {
        http_response_code(400); echo json_encode(["message" => "Incomplete data."]);
    }
}

// 4. DELETE (The Robust Fix)
elseif ($method == 'DELETE') {
    $data = json_decode(file_get_contents("php://input"));
    
    if(!empty($data->id)) {
        try {
            $db->beginTransaction();

            // STEP A: Delete the Grandchildren (Bookings)
            // "Delete rows from bookings WHERE the related showtime is showing THIS movie"
            $queryBookings = "DELETE bookings FROM bookings 
                              INNER JOIN showtimes ON bookings.showtime_id = showtimes.showtime_id 
                              WHERE showtimes.movie_id = :mid";
            $stmtB = $db->prepare($queryBookings);
            $stmtB->bindParam(":mid", $data->id);
            $stmtB->execute();

            // STEP B: Delete the Children (Showtimes)
            $queryShows = "DELETE FROM showtimes WHERE movie_id = :mid";
            $stmtS = $db->prepare($queryShows);
            $stmtS->bindParam(":mid", $data->id);
            $stmtS->execute();

            // STEP C: Delete the Parent (Movie)
            $queryMovie = "DELETE FROM movies WHERE movie_id = :mid";
            $stmtM = $db->prepare($queryMovie);
            $stmtM->bindParam(":mid", $data->id);
            $stmtM->execute();

            $db->commit();
            echo json_encode(["message" => "Movie and all related sales data deleted."]);

        } catch (Exception $e) {
            $db->rollBack();
            http_response_code(503);
            echo json_encode(["message" => "Database error: " . $e->getMessage()]);
        }
    }
}
?>