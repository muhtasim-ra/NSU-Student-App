<?php
$servername = "localhost";
$username = "root"; // Default username for XAMPP
$password = ""; // Leave empty for XAMPP
$database = "studentapp";

// Connect to MySQL
$conn = new mysqli($servername, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch faculty data
$sql = "SELECT * FROM faculty";
$result = $conn->query($sql);

$facultyList = [];
while ($row = $result->fetch_assoc()) {
    $facultyList[] = $row;
}

// Return JSON response
echo json_encode($facultyList);

$conn->close();
?>
