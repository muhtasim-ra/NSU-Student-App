<?php
session_start();

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Total CGPA & Grade Calculator</title>

  <link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
  />

  <style>
    body {
      background-color: #C1E8FF;
      color: #0f1824;
      margin: 0;
      padding: 0;
      font-family: "Segoe UI", Tahoma, Arial, sans-serif;
    }
    
    .card {
      background-color: #ffffff;
      border: none;
      color: #0f1824;
    }
    .card-header {
      background-color: #0f1824;
      color: #C1E8FF;
    }
    
    .btn-primary {
      background-color: #7DA0CA;
      border: none;
    }
    .btn-primary:hover {
      background-color: #5483B3;
    }
    .btn-secondary {
      background-color: #0f1824;
      color: #C1E8FF;
      border: none;
    }
    .btn-secondary:hover {
      background-color: #7DA0CA;
    }
    
    .table {
      color: #0f1824;
    }

    /* Additional styles from cgpa_cal.html */
    body {
      background: #f1f8ff;
      font-family: 'Arial', sans-serif;
      padding: 20px;
    }

    h1 {
      color: #2c3e50;
      font-weight: bold;
    }

    .card {
      border: 1px solid #dcdfe1;
      margin-bottom: 20px;
    }

    .card-body {
      background-color: #ffffff;
    }

    .form-control {
      border: 1px solid #ccd1d9;
    }

    .btn-custom {
      background-color: #3498db;
      color: white;
    }

    .btn-custom:hover {
      background-color: #2980b9;
    }

    .table {
      background-color: #f8f9fa;
    }

    .table-bordered th, .table-bordered td {
      border-color: #ccd1d9;
    }

    .card-footer {
      background-color: #f1f8ff;
    }

    .container {
      max-width: 800px;
    }
  </style>
</head>
<body>

<div class="container mt-4">
  <h1 class="text-center">Total CGPA & Grade Calculator</h1>

  <!-- Card 1: Default/Manual CGPA & Credits -->
  <div class="card mt-4">
    <div class="card-header">Overall CGPA & Credits</div>
    <div class="card-body">
      <div class="row">
        <div class="col-md-6">
          <label>Total CGPA:</label>
          <input
            type="number"
            id="manualCGPA"
            class="form-control"
            placeholder="Enter CGPA (e.g. 3.20)"
            step="0.01"
          />
        </div>
        <div class="col-md-6">
          <label>Total Credits:</label>
          <input
            type="number"
            id="manualCredits"
            class="form-control"
            placeholder="Enter Credits (e.g. 60)"
            step="0.5"
          />
        </div>
      </div>
      <h3 class="mt-3">
        Total CGPA: 
        <span id="overallCGPA">0.00</span>
      </h3>
      <h3>
        Total Credits: 
        <span id="overallCredits">0</span>
      </h3>
    </div>
  </div>

  <!-- Card 2: Add new courses with Grade Points & Credits -->
  <div class="card mt-4">
    <div class="card-header">New Grades</div>
    <div class="card-body">
      <div id="courseList"></div>
      <button class="btn btn-secondary" onclick="addCourse()">
        Add Course
      </button>
    </div>
  </div>

  <!-- Card 3: Reference table for NSU grading policy -->
  <div class="card mt-4">
    <div class="card-header">NSU Grading Policy</div>
    <div class="card-body">
      <table class="table table-bordered">
        <thead>
          <tr>
            <th>Numerical Scores</th>
            <th>Letter Grade</th>
            <th>Grade Points</th>
          </tr>
        </thead>
        <tbody>
          <tr><td>93 and above</td><td>A</td><td>4.0</td></tr>
          <tr><td>90 - 92</td><td>A-</td><td>3.7</td></tr>
          <tr><td>87 - 89</td><td>B+</td><td>3.3</td></tr>
          <tr><td>83 - 86</td><td>B</td><td>3.0</td></tr>
          <tr><td>80 - 82</td><td>B-</td><td>2.7</td></tr>
          <tr><td>77 - 79</td><td>C+</td><td>2.3</td></tr>
          <tr><td>73 - 76</td><td>C</td><td>2.0</td></tr>
          <tr><td>70 - 72</td><td>C-</td><td>1.7</td></tr>
          <tr><td>67 - 69</td><td>D+</td><td>1.3</td></tr>
          <tr><td>60 - 66</td><td>D</td><td>1.0</td></tr>
          <tr><td>Below 60</td><td>F</td><td>0.0</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Bootstrap JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"> </script>

<!-- Combined JavaScript -->
<script>
// script.js

let totalCredits = 0;
let totalGradePoints = 0;

function addCourse() {
  const courseList = document.getElementById("courseList");

  // Create a row
  const newCourse = document.createElement("div");
  newCourse.classList.add("row", "course", "mb-2");

  // Fill it with 4 columns: Course Code, Grade, Credits, Remove button
  newCourse.innerHTML = `
    <div class="col-md-3">
      <input
        type="text"
        class="form-control course-code"
        placeholder="Course Code"
      />
    </div>
    <div class="col-md-3">
      <input
        type="number"
        class="form-control grade"
        placeholder="Grade Point (e.g., 4.0)"
        step="0.01"
        min="0"
        max="4"
      />
    </div>
    <div class="col-md-3">
      <input
        type="number"
        class="form-control credits"
        placeholder="Credits (e.g., 3)"
        step="0.5"
        min="0"
      />
    </div>
    <div class="col-md-3">
      <button
        class="btn btn-danger"
        onclick="removeCourse(this)"
      >
        Remove
      </button>
    </div>
  `;
  courseList.appendChild(newCourse);
}

function removeCourse(button) {
  button.parentElement.parentElement.remove();
  updateOverallCGPA();
}

document.addEventListener("input", function (e) {
  // Only recalc if relevant inputs change (to be safe, we can handle globally)
  if (
    e.target.id === "manualCGPA" ||
    e.target.id === "manualCredits" ||
    e.target.classList.contains("grade") ||
    e.target.classList.contains("credits")
  ) {
    updateOverallCGPA();
  }
});

function updateOverallCGPA() {
  // Start with the user's "manual" CGPA & Credits
  let oldCredits = parseFloat(document.getElementById("manualCredits").value) || 0;
  let oldCgpa = parseFloat(document.getElementById("manualCGPA").value) || 0;
  let oldPoints = oldCgpa * oldCredits;

  // Summation for new courses
  let newCredits = 0;
  let newPoints = 0;

  // For each added row
  const courses = document.querySelectorAll(".course");
  courses.forEach((course) => {
    let gradeVal = parseFloat(course.querySelector(".grade").value);
    let creditsVal = parseFloat(course.querySelector(".credits").value);

    if (!isNaN(gradeVal) && !isNaN(creditsVal)) {
      newCredits += creditsVal;
      newPoints += gradeVal * creditsVal;
    }
  });

  let combinedCredits = oldCredits + newCredits;
  let combinedPoints = oldPoints + newPoints;

  let finalCGPA = "0.00";
  if (combinedCredits > 0) {
    finalCGPA = (combinedPoints / combinedCredits).toFixed(2);
  }

  // Display
  document.getElementById("overallCGPA").textContent = finalCGPA;
  document.getElementById("overallCredits").textContent = combinedCredits;
}
</script>
</body>
</html>