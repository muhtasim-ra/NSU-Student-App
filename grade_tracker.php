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
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Grade Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #001629;
            --secondary-color: #3498db;
            --accent-color: #006168;
        }

        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }

        .education-header {
            background: var(--primary-color);
            color: white;
            padding: 2rem;
            border-radius: 0 0 1rem 1rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .form-container {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            padding: 2rem;
            margin-bottom: 2rem;
        }

        .section-title {
            color: var(--primary-color);
            border-bottom: 2px solid var(--secondary-color);
            padding-bottom: 0.5rem;
            margin: 1.5rem 0;
        }

        .dynamic-input-group {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .btn-accent {
            background: var(--accent-color);
            color: white;
            transition: transform 0.2s ease;
        }

        .btn-accent:hover {
            background: #006168;
            color: white;
            transform: translateY(-1px);
        }

        #resultCard {
            display: none;
            border-left: 4px solid var(--secondary-color);
        }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="education-header text-center">
        <h1 class="display-5 fw-bold">Course Grade Tracker</h1>
        <p class="lead mb-0">Monitor Your Performance</p>
    </div>

    <div class="form-container">
        <form id="gradeForm">
            <div class="row g-3">
                <h4 class="section-title">Student Information</h4>
                
                <div class="col-md-6">
                    <label class="form-label">Full Name</label>
                    <input type="text" class="form-control" name="name" required>
                </div>
                
                <div class="col-md-6">
                    <label class="form-label">Student ID</label>
                    <input type="text" class="form-control" name="student_id" required>
                </div>
                
                <div class="col-12">
                    <label class="form-label">Course Name</label>
                    <input type="text" class="form-control" name="course" required>
                </div>
            </div>

            <h4 class="section-title">Enter Marks</h4>
            
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Attendance (out of 10)</label>
                    <input type="number" class="form-control" name="attendance" min="0" max="10" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Midterm Exam (out of 25)</label>
                    <input type="number" class="form-control" name="midterm" min="0" max="25" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Final Exam (out of 35)</label>
                    <input type="number" class="form-control" name="final_exam" min="0" max="35" required>
                </div>
            </div>

            <div class="mt-4">
                <h5 class="d-flex justify-content-between align-items-center mb-3">
                    <span>Quizzes (each out of 20)</span>
                    <button type="button" class="btn btn-sm btn-accent" onclick="addQuiz()">
                        <i class="bi bi-plus-circle"></i> Add Quiz
                    </button>
                </h5>
                <div id="quizzes" class="dynamic-input-group"></div>
            </div>

            <div class="mt-4">
                <h5 class="d-flex justify-content-between align-items-center mb-3">
                    <span>Assignments (each out of 10)</span>
                    <button type="button" class="btn btn-sm btn-accent" onclick="addAssignment()">
                        <i class="bi bi-plus-circle"></i> Add Assignment
                    </button>
                </h5>
                <div id="assignments" class="dynamic-input-group"></div>
            </div>

            <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                <button type="submit" class="btn btn-lg btn-primary">
                    <i class="bi bi-cloud-upload"></i> Submit Records
                </button>
            </div>
        </form>
    </div>

    <div id="resultCard" class="card">
        <div class="card-body">
            <h3 class="card-title mb-4">Final Summary</h3>
            <div id="result"></div>
            <button onclick="goBack()" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Return to Form
            </button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function addQuiz() {
        const container = document.getElementById('quizzes');
        const input = document.createElement('input');
        input.className = 'form-control';
        input.type = 'number';
        input.name = 'quizzes[]';
        input.min = 0;
        input.max = 20;
        input.required = true;
        container.appendChild(input);
    }

    function addAssignment() {
        const container = document.getElementById('assignments');
        const input = document.createElement('input');
        input.className = 'form-control';
        input.type = 'number';
        input.name = 'assignments[]';
        input.min = 0;
        input.max = 10;
        input.required = true;
        container.appendChild(input);
    }

    function goBack() {
        document.getElementById('resultCard').style.display = 'none';
        document.getElementById('gradeForm').reset();
        document.querySelector('.form-container').style.display = 'block';
    }

    document.getElementById('gradeForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const form = e.target;
        const formData = new FormData(form);

        fetch('grade.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            document.querySelector('.form-container').style.display = 'none';
            document.getElementById('resultCard').style.display = 'block';
            document.getElementById('result').innerHTML = `
                <div class="alert alert-success mb-3">
                    <strong>${data.name}</strong> - ${data.course}
                </div>
                <dl class="row">
                    <dt class="col-sm-6">Total Score</dt>
                    <dd class="col-sm-6">${data.total_score.toFixed(2)}</dd>
                    
                    <dt class="col-sm-6">Final Grade</dt>
                    <dd class="col-sm-6"><span class="badge bg-primary">${data.letter_grade}</span></dd>
                    
                    <dt class="col-sm-6">Grade Points</dt>
                    <dd class="col-sm-6">${data.grade_point}</dd>
                </dl>
            `;
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error submitting form. Please try again.');
        });
    });
</script>

</body>
</html>