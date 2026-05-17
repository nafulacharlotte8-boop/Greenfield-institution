<?php
require_once 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit;
}

// Handle add/edit/delete
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_course'])) {
        $code = $_POST['course_code'];
        $title = $_POST['title'];
        $desc = $_POST['description'];
        $capacity = $_POST['capacity'];
        $schedule = $_POST['schedule'];
        $stmt = $pdo->prepare("INSERT INTO courses (course_code, title, description, capacity, enrolled, schedule) VALUES (?,?,?,?,0,?)");
        $stmt->execute([$code, $title, $desc, $capacity, $schedule]);
        $success = "Course added.";
    } elseif (isset($_POST['update_course'])) {
        $id = $_POST['course_id'];
        $code = $_POST['course_code'];
        $title = $_POST['title'];
        $desc = $_POST['description'];
        $capacity = $_POST['capacity'];
        $schedule = $_POST['schedule'];
        $stmt = $pdo->prepare("UPDATE courses SET course_code=?, title=?, description=?, capacity=?, schedule=? WHERE id=?");
        $stmt->execute([$code, $title, $desc, $capacity, $schedule, $id]);
        $success = "Course updated.";
    } elseif (isset($_POST['delete_course'])) {
        $id = $_POST['course_id'];
        $pdo->prepare("DELETE FROM courses WHERE id=?")->execute([$id]);
        $success = "Course deleted.";
    }
}

$courses = $pdo->query("SELECT * FROM courses ORDER BY id")->fetchAll();
$registrations = $pdo->query("SELECT r.id, u.username, c.course_code, c.title, r.reg_date FROM registrations r JOIN users u ON r.user_id=u.id JOIN courses c ON r.course_id=c.id ORDER BY r.reg_date DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <span class="navbar-brand">Admin: <?= htmlspecialchars($_SESSION['username']) ?></span>
        <a href="logout.php" class="btn btn-outline-light">Logout</a>
    </div>
</nav>
<div class="container mt-4">
    <?php if(isset($success)): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <div class="row">
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">Add New Course</div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="add_course" value="1">
                        <div class="row">
                            <div class="col-md-6 mb-2"><input type="text" name="course_code" class="form-control" placeholder="Code (e.g., CS301)" required></div>
                            <div class="col-md-6 mb-2"><input type="text" name="title" class="form-control" placeholder="Title" required></div>
                            <div class="col-12 mb-2"><textarea name="description" class="form-control" placeholder="Description"></textarea></div>
                            <div class="col-md-4 mb-2"><input type="number" name="capacity" class="form-control" placeholder="Capacity" required></div>
                            <div class="col-md-8 mb-2"><input type="text" name="schedule" class="form-control" placeholder="Schedule (e.g., Mon 2-4PM)"></div>
                            <div class="col-12"><button type="submit" class="btn btn-primary">Add Course</button></div>
                        </div>
                    </form>
                </div>
            </div>
            <div class="card">
                <div class="card-header bg-warning">Existing Courses (Edit / Delete)</div>
                <div class="card-body">
                    <?php foreach($courses as $c): ?>
                        <form method="POST" class="border p-2 mb-2">
                            <input type="hidden" name="course_id" value="<?= $c['id'] ?>">
                            <div class="row">
                                <div class="col-md-3"><input type="text" name="course_code" class="form-control" value="<?= htmlspecialchars($c['course_code']) ?>" required></div>
                                <div class="col-md-9"><input type="text" name="title" class="form-control" value="<?= htmlspecialchars($c['title']) ?>" required></div>
                                <div class="col-12 mt-1"><textarea name="description" class="form-control"><?= htmlspecialchars($c['description']) ?></textarea></div>
                                <div class="col-md-3 mt-1"><input type="number" name="capacity" class="form-control" value="<?= $c['capacity'] ?>" required></div>
                                <div class="col-md-5 mt-1"><input type="text" name="schedule" class="form-control" value="<?= htmlspecialchars($c['schedule']) ?>"></div>
                                <div class="col-md-4 mt-1">
                                    <button type="submit" name="update_course" class="btn btn-sm btn-success">Update</button>
                                    <button type="submit" name="delete_course" class="btn btn-sm btn-danger" onclick="return confirm('Delete course?');">Delete</button>
                                </div>
                            </div>
                        </form>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-info text-white">Monitor Student Registrations</div>
                <div class="card-body">
                    <?php if(count($registrations) > 0): ?>
                        <table class="table table-bordered table-sm">
                            <thead><tr><th>Student</th><th>Course</th><th>Registered On</th></tr></thead>
                            <tbody>
                            <?php foreach($registrations as $reg): ?>
                                <tr>
                                    <td><?= htmlspecialchars($reg['username']) ?></td>
                                    <td><?= htmlspecialchars($reg['course_code']) ?> - <?= htmlspecialchars($reg['title']) ?></td>
                                    <td><?= $reg['reg_date'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p>No registrations yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>