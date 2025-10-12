<?php
session_start();

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}
// Database connection settings
$servername = "localhost";
$username = "root"; // Default username for XAMPP
$password = ""; // Leave empty for XAMPP
$database = "studentapp"; // Using the same database as in get_faculty.php

// Connect to MySQL
$conn = new mysqli($servername, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Function to fetch faculty data directly in this file
function getFacultyList($conn) {
    $sql = "SELECT * FROM faculty";
    $result = $conn->query($sql);
    
    $facultyList = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $facultyList[] = $row;
        }
    }
    
    return $facultyList;
}

// Get faculty list
$facultyList = getFacultyList($conn);

// Close connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Review System</title>
    <style>
        :root {
            --primary-bg:rgb(240, 235, 251);
            --accent-color:rgb(4, 15, 21);
            --light-color: #ffffff;
            --text-color: #000000;
            --input-border: #ccc;
            --hover-accent: #2980b9;
        }
    
        body {
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--primary-bg);
            color: var(--text-color);
        }
    
        .container {
            max-width: 700px;
            margin: 40px auto;
            padding: 40px;
            background: var(--light-color);
            border-radius: 16px;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15);
        }
    
        h2 {
            text-align: center;
            color: var(--primary-bg);
            font-size: 32px;
            margin-bottom: 30px;
        }
    
        label {
            display: block;
            margin-top: 15px;
            font-weight: 600;
        }
    
        input[type="text"],
        select,
        textarea {
            width: 100%;
            padding: 12px;
            margin-top: 8px;
            border: 1px solid var(--input-border);
            border-radius: 8px;
            font-size: 15px;
            transition: border-color 5s ease;
        }
    
        input:focus,
        select:focus,
        textarea:focus {
            border-color: var(--accent-color);
            outline: none;
        }
    
        .rating {
            display: flex;
            justify-content: space-between;
            margin-top: 10px;
            padding: 5px 0;
        }
    
        .rating label {
            flex: 1;
            text-align: center;
            padding: 8px;
            border-radius: 6px;
            background-color: #f0f0f0;
            cursor: pointer;
            transition: background-color 0.3s;
            margin: 0 5px;
            font-weight: normal;
        }
    
        .rating input[type="radio"] {
            display: none;
        }
    
        .rating input[type="radio"]:checked + label {
            background-color: var(--accent-color);
            color: var(--light-color);
        }
    
        .btn {
            display: block;
            width: 100%;
            padding: 14px;
            margin-top: 20px;
            background-color: var(--accent-color);
            color: var(--light-color);
            font-size: 16px;
            font-weight: bold;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
    
        .btn:hover {
            background-color: var(--hover-accent);
        }
    
        .go-back-button {
            position: fixed;
            bottom: 20px;
            left: 20px;
            padding: 10px 18px;
            background-color: var(--accent-color);
            color: var(--light-color);
            border: none;
            border-radius: 8px;
            font-size: 14px;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            z-index: 1000;
        }
    
        .go-back-button:hover {
            background-color: var(--hover-accent);
        }
    
        #reviews {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
        }
    </style>
    
</head>
<body>

    <div class="container">
        <h2>Faculty Review</h2>
        
        <form id="reviewForm">
            <label for="faculty">Faculty Names:</label>
            <select id="faculty" required>
                <option value="">Select Faculty</option>
                <?php foreach($facultyList as $faculty): ?>
                    <option value="<?php echo htmlspecialchars($faculty['name']); ?>"><?php echo htmlspecialchars($faculty['name']); ?></option>
                <?php endforeach; ?>
            </select>

            <label for="course">Course Name:</label>
            <input type="text" id="course" placeholder="Enter Course Name" required>

            <label>Rating:</label>
            <div class="rating">
                <?php for($i = 1; $i <= 5; $i++): ?>
                <input type="radio" name="rating" id="rating<?php echo $i; ?>" value="<?php echo $i; ?>">
                <label for="rating<?php echo $i; ?>"><?php echo $i; ?></label>
                <?php endfor; ?>
            </div>

            <label for="review">Feedback:</label>
            <textarea id="review" rows="4" placeholder="Write your review here..." required></textarea>

            <button type="submit" class="btn">Submit Review</button>
        </form>

        <div id="reviews"></div>
    </div>
    <button class="go-back-button" onclick="history.back()">← Go Back</button>
    <script>
        // No need to fetch faculty list as it's now loaded via PHP
        
        async function loadReviews() {
            try {
                let response = await fetch("get_reviews.php");
                let data = await response.json();
                
                let reviewsContainer = document.getElementById("reviews");
                reviewsContainer.innerHTML = "<h3>Recent Reviews</h3>";
                
                if (data.length === 0) {
                    reviewsContainer.innerHTML += "<p>No reviews yet.</p>";
                    return;
                }
                
                data.forEach(review => {
                    let reviewElement = document.createElement("div");
                    reviewElement.className = "review-item";
                    reviewElement.innerHTML = `
                        <h4>${review.faculty_name} - ${review.course}</h4>
                        <p>Rating: ${review.rating}/5</p>
                        <p>${review.review}</p>
                        <hr>
                    `;
                    reviewsContainer.appendChild(reviewElement);
                });
            } catch (error) {
                console.error("Error loading reviews:", error);
            }
        }

        document.getElementById("reviewForm").addEventListener("submit", async function(event) {
            event.preventDefault();

            let faculty = document.getElementById("faculty").value;
            let course = document.getElementById("course").value;
            let rating = document.querySelector('input[name="rating"]:checked');
            let reviewText = document.getElementById("review").value;

            if (!rating) {
                alert("Please select a rating!");
                return;
            }

            let reviewData = {
                faculty: faculty,
                course: course,
                rating: rating.value,
                review: reviewText
            };

            try {
                let response = await fetch("submit_review.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify(reviewData)
                });

                let result = await response.json();
                alert(result.message);

                // Reload reviews
                loadReviews();
                document.getElementById("reviewForm").reset();
            } catch (error) {
                console.error("Error submitting review:", error);
                alert("Failed to submit review. Please try again.");
            }
        });

        // Load reviews on page load
        document.addEventListener("DOMContentLoaded", () => {
            loadReviews();
        });
    </script>

</body>
</html>
