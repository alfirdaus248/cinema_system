<?php
// server/api/bookings.php

// 1. CONFIGURATION
ini_set('display_errors', 0);
error_reporting(E_ALL);

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, PUT, DELETE, OPTIONS"); // Added PUT
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') { http_response_code(200); exit(); }

include_once '../config/database.php';
$db = (new Database())->getConnection();
$method = $_SERVER['REQUEST_METHOD'];

// 2. GET (Read History)
if ($method == 'GET') {
    if (isset($_GET['showtime_id'])) {
        // For Seat Map
        $stmt = $db->prepare("SELECT seat_numbers FROM bookings WHERE showtime_id = :sid");
        $stmt->bindParam(":sid", $_GET['showtime_id']);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $taken = [];
        foreach($rows as $r) $taken = array_merge($taken, explode(',', $r['seat_numbers']));
        echo json_encode($taken);
    } else {
        // For List
        $query = "SELECT b.*, u.username, m.title AS movie_title, s.start_time 
                  FROM bookings b
                  JOIN users u ON b.user_id = u.user_id
                  JOIN showtimes s ON b.showtime_id = s.showtime_id
                  JOIN movies m ON s.movie_id = m.movie_id
                  ORDER BY b.booking_id DESC";
        $stmt = $db->prepare($query);
        $stmt->execute();
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    }
}

// 3. POST (Create Booking - Now accepts status)
elseif ($method == 'POST') {
    $data = json_decode(file_get_contents("php://input"));
    $seats = $data->seats_selected; 
    $seatStr = implode(",", $seats);
    
    // Default to 'paid' if not specified, but allow 'pending'
    $status = isset($data->payment_status) ? $data->payment_status : 'paid';

    try {
        $db->beginTransaction();
        
        $stmt = $db->prepare("SELECT price, st.capacity FROM showtimes s JOIN studios st ON s.studio_id = st.studio_id WHERE showtime_id = :sid FOR UPDATE");
        $stmt->bindParam(":sid", $data->showtime_id);
        $stmt->execute();
        $info = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmt = $db->prepare("SELECT seat_numbers FROM bookings WHERE showtime_id = :sid");
        $stmt->bindParam(":sid", $data->showtime_id);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $taken = [];
        foreach($rows as $r) $taken = array_merge($taken, explode(',', $r['seat_numbers']));
        
        foreach($seats as $s) { if(in_array($s, $taken)) throw new Exception("Seat $s taken"); }

        $total = $info['price'] * count($seats);
        
        // Updated INSERT to use :status variable
        // $ins = $db->prepare("INSERT INTO bookings (user_id, showtime_id, seats_count, seat_numbers, total_price, payment_status) VALUES (:uid, :sid, :cnt, :nums, :total, :status)");
        // $ins->bindParam(":uid", $data->user_id);
        // $ins->bindParam(":sid", $data->showtime_id);
        // $ins->bindParam(":cnt", count($seats));
        // $ins->bindParam(":nums", $seatStr);
        // $ins->bindParam(":total", $total);
        // $ins->bindParam(":status", $status);

        $seatCount = count($seats);

        $ins = $db->prepare("INSERT INTO bookings (user_id, showtime_id, seats_count, seat_numbers, total_price, payment_status) VALUES (:uid, :sid, :cnt, :nums, :total, :status)");
        $ins->bindParam(":uid", $data->user_id);
        $ins->bindParam(":sid", $data->showtime_id);
        $ins->bindParam(":cnt", $seatCount);
        $ins->bindParam(":nums", $seatStr);
        $ins->bindParam(":total", $total);
        $ins->bindParam(":status", $status);
        
        if($ins->execute()) { $db->commit(); echo json_encode(["message"=>"Success", "total_paid"=>$total]); }
        else { throw new Exception("Insert failed"); }

    } catch (Exception $e) {
        $db->rollBack(); http_response_code(400); echo json_encode(["message" => $e->getMessage()]);
    }
}

// 4. PUT (Update Payment Status - NEW)
elseif ($method == 'PUT') {
    $data = json_decode(file_get_contents("php://input"));
    
    if(!empty($data->id) && !empty($data->status)) {
        $query = "UPDATE bookings SET payment_status = :status WHERE booking_id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":status", $data->status);
        $stmt->bindParam(":id", $data->id);
        
        if($stmt->execute()) {
            echo json_encode(["message" => "Payment status updated."]);
        } else {
            http_response_code(503); echo json_encode(["message" => "Error updating status."]);
        }
    }
}

// 5. DELETE (Cancel Booking)
elseif ($method == 'DELETE') {
    $data = json_decode(file_get_contents("php://input"));
    if(!empty($data->id)) {
        $query = "DELETE FROM bookings WHERE booking_id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":id", $data->id);
        if($stmt->execute()) { echo json_encode(["message" => "Booking cancelled."]); }
        else { http_response_code(503); echo json_encode(["message" => "Error."]); }
    }
}
?>