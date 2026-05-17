<?php
require_once 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header("Location: index.php");
    exit;
}
$user_id = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar navbar-dark bg-primary">
    <div class="container">
        <span class="navbar-brand">Welcome, <?= htmlspecialchars($_SESSION['username']) ?> (Student)</span>
        <a href="logout.php" class="btn btn-outline-light">Logout</a>
    </div>
</nav>
<div class="container mt-4">
    <div class="row">
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header bg-info text-white">Available Courses</div>
                <div class="card-body">
                    <input type="text" id="searchInput" class="form-control mb-3" placeholder="Search by title or code...">
                    <div id="courseList">Loading...</div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header bg-success text-white">My Enrolled Courses</div>
                <div class="card-body" id="enrolledList">Loading...</div>
            </div>
            <div class="card">
                <div class="card-header bg-secondary text-white">XML Export</div>
                <div class="card-body">
                    <a href="api/export_courses_xml.php" target="_blank" class="btn btn-sm btn-secondary">Download Courses as XML</a>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
const userId = <?= $user_id ?>;
function loadCourses() {
    fetch('api/get_courses.php')
        .then(res => res.json())
        .then(data => {
            let html = '<div class="list-group">';
            data.courses.forEach(course => {
                const isRegistered = course.registered;
                const isFull = course.enrolled >= course.capacity;
                let btnDisabled = isRegistered ? 'disabled' : (isFull ? 'disabled' : '');
                let btnText = isRegistered ? '✔ Registered' : (isFull ? 'Full' : 'Register');
                let btnClass = isRegistered ? 'btn-secondary' : (isFull ? 'btn-warning' : 'btn-primary');
                html += `
                    <div class="list-group-item course-item" data-title="${course.title.toLowerCase()} ${course.course_code.toLowerCase()}">
                        <h5>${course.course_code} - ${course.title}</h5>
                        <p>${course.description}</p>
                        <small>Schedule: ${course.schedule} | Capacity: ${course.enrolled}/${course.capacity}</small><br>
                        <button class="btn btn-sm ${btnClass} mt-2" onclick="registerCourse(${course.id})" ${btnDisabled}>${btnText}</button>
                    </div>
                `;
            });
            html += '</div>';
            document.getElementById('courseList').innerHTML = html;
            filterCourses();
        })
        .catch(() => document.getElementById('courseList').innerHTML = '<div class="alert alert-danger">Error loading courses</div>');
}

function loadEnrolled() {
    fetch(`api/get_courses.php?enrolled_only=1&user_id=${userId}`)
        .then(res => res.json())
        .then(data => {
            let html = '<ul class="list-group">';
            data.courses.forEach(course => {
                html += `
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        ${course.course_code} - ${course.title}
                        <button class="btn btn-sm btn-danger" onclick="dropCourse(${course.id})">Drop</button>
                    </li>
                `;
            });
            if(data.courses.length === 0) html += '<li class="list-group-item">No enrolled courses</li>';
            html += '</ul>';
            document.getElementById('enrolledList').innerHTML = html;
        });
}

function registerCourse(courseId) {
    fetch('api/register_course.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `course_id=${courseId}`
    })
    .then(res => res.json())
    .then(data => {
        alert(data.message);
        loadCourses();
        loadEnrolled();
    });
}

function dropCourse(courseId) {
    if(!confirm('Drop this course?')) return;
    fetch('api/drop_course.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `course_id=${courseId}`
    })
    .then(res => res.json())
    .then(data => {
        alert(data.message);
        loadCourses();
        loadEnrolled();
    });
}

function filterCourses() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    const items = document.querySelectorAll('.course-item');
    items.forEach(item => {
        const text = item.getAttribute('data-title') || '';
        item.style.display = text.includes(searchTerm) ? 'block' : 'none';
    });
}
document.getElementById('searchInput').addEventListener('keyup', filterCourses);
loadCourses();
loadEnrolled();
</script>
<script src="script.js"></script>
</body>
</html>