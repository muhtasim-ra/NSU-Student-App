<?php
$servername = "localhost";
$username = "root";
$password = "";
$database = "faculty_reviews";

// Connect to MySQL
$conn = new mysqli($servername, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get JSON input from the frontend
$data = json_decode(file_get_contents("php://input"), true);

// Extract data
$faculty_name = $data["faculty"];
$course = $data["course"];
$rating = $data["rating"];
$review = $data["review"];

// Insert into database
$sql = "INSERT INTO reviews (faculty_name, course, rating, review) VALUES (?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssis", $faculty_name, $course, $rating, $review);

if ($stmt->execute()) {
    echo json_encode(["message" => "Review submitted successfully"]);
} else {
    echo json_encode(["error" => "Error submitting review"]);
}

$stmt->close();
$conn->close();
?>
