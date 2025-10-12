<?php
header("Content-Type: application/json");
session_start();

$servername = "localhost";
$username = "root";
$password = "";
$database = "studentapp";

$conn = new mysqli($servername, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "Connection failed: " . $conn->connect_error]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($_SESSION['user']['id']) || !isset($data["book_id"])) {
    echo json_encode(["status" => "error", "message" => "Missing user session or book ID"]);
    exit;
}

$user_id = $_SESSION['user']['id'];
$book_id = $data["book_id"];

$stmt = $conn->prepare("INSERT INTO orders (user_id, book_id) VALUES (?, ?)");
$stmt->bind_param("ii", $user_id, $book_id);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Order placed successfully"]);
} else {
    echo json_encode(["status" => "error", "message" => "Order failed: " . $stmt->error]);
}

$stmt->close();
$conn->close();
?>

