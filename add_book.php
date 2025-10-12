<?php
header("Content-Type: application/json");

$servername = "localhost";
$username = "root";
$password = "";
$database = "studentapp";

// Connect to MySQL
$conn = new mysqli($servername, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die(json_encode(["error" => "Connection failed: " . $conn->connect_error]));
}

// Get JSON input
$data = json_decode(file_get_contents("php://input"), true);

// Check if data is valid
if (!isset($data["title"], $data["author"], $data["edition"], $data["condition"], $data["price"])) {
    echo json_encode(["error" => "Missing required fields"]);
    exit;
}

// Extract data
$title = $data["title"];
$author = $data["author"];
$edition = $data["edition"];
$book_condition = $data["condition"];
$price = $data["price"];

// Insert into database
$sql = "INSERT INTO books (title, author, edition, book_condition, price) VALUES (?, ?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssssd", $title, $author, $edition, $book_condition, $price);

if ($stmt->execute()) {
    echo json_encode(["message" => "Book added successfully"]);
} else {
    echo json_encode(["error" => "Error adding book: " . $stmt->error]);
}

$stmt->close();
$conn->close();
?>
