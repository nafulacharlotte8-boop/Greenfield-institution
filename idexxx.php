<?php
session_start();

// ==================== DATABASE SETUP (auto-create if missing) ====================
$host = 'localhost';
$dbname = 'greenfield_system';
$dbuser = 'root';
$dbpass = '';

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8", $dbuser, $dbpass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database if not exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS $dbname");
    $pdo->exec("USE $dbname");
    
    // Create tables if they don't exist
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('student','admin') DEFAULT 'student',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS courses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            course_code VARCHAR(20) UNIQUE NOT NULL,
            course_name VARCHAR(200) NOT NULL,
            description TEXT,
            capacity INT DEFAULT 30,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS registrations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            course_id INT NOT NULL,
            registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
            UNIQUE KEY unique_registration (user_id, course_id)
        );
    ");
    
    // Insert default admin & student if no users exist
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    if ($stmt->fetchColumn() == 0) {
        $adminPass = password_hash('admin123', PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES ('Admin User', 'admin@greenfield.edu', ?, 'admin')")->execute([$adminPass]);
        $studentPass = password_hash('student123', PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES ('John Doe', 'john@example.com', ?, 'student')")->execute([$studentPass]);
        
        // Sample courses
        $pdo->exec("
            INSERT INTO courses (course_code, course_name, description, capacity) VALUES
            ('CS101', 'Introduction to Programming', 'Learn basics of programming using Python.', 30),
            ('CS201', 'Data Structures', 'Advanced concepts of data structures and algorithms.', 25),
            ('WEB301', 'Web Development', 'Full-stack web development with HTML, CSS, JS, PHP.', 20),
            ('DB401', 'Database Systems', 'Relational databases, SQL, and design principles.', 30)
        ");
        // Enroll John Doe in CS101
        $pdo->exec("INSERT INTO registrations (user_id, course_id) SELECT (SELECT id FROM users WHERE email='john@example.com'), (SELECT id FROM courses WHERE course_code='CS101')");
    }
} catch(PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// ==================== HELPER FUNCTIONS ====================
function isLoggedIn() { return isset($_SESSION['user_id']); }
function isAdmin() { return isset($_SESSION['role']) && $_SESSION['role'] === 'admin'; }

function getEnrolledCourses($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT c.*, r.registration_date FROM registrations r JOIN courses c ON r.course_id = c.id WHERE r.user_id = ? ORDER BY c.course_code");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getAvailableCourses($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT c.*, (SELECT COUNT(*) FROM registrations WHERE course_id = c.id) as enrolled_count
        FROM courses c
        WHERE c.id NOT IN (SELECT course_id FROM registrations WHERE user_id = ?)
        ORDER BY c.course_code
    ");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function checkCourseCapacity($course_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT capacity, (SELECT COUNT(*) FROM registrations WHERE course_id = ?) as enrolled FROM courses WHERE id = ?");
    $stmt->execute([$course_id, $course_id]);
    $row = $stmt->fetch();
    if (!$row) return false;
    if ($row['capacity'] === null) return true;
    return $row['enrolled'] < $row['capacity'];
}

// ==================== HANDLE REQUESTS (AJAX & FORM POSTS) ====================
$is_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

// AJAX endpoints
if ($is_ajax && isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    if (!isLoggedIn()) { echo json_encode(['success'=>false,'message'=>'Not logged in']); exit; }
    $action = $_GET['ajax'];
    $user_id = $_SESSION['user_id'];
    
    if ($action == 'register' && isset($_POST['course_id'])) {
        $course_id = $_POST['course_id'];
        // check duplicate
        $stmt = $pdo->prepare("SELECT * FROM registrations WHERE user_id = ? AND course_id = ?");
        $stmt->execute([$user_id, $course_id]);
        if ($stmt->fetch()) { echo json_encode(['success'=>false,'message'=>'Already registered']); exit; }
        if (!checkCourseCapacity($course_id)) { echo json_encode(['success'=>false,'message'=>'Course is full']); exit; }
        $stmt = $pdo->prepare("INSERT INTO registrations (user_id, course_id) VALUES (?, ?)");
        $success = $stmt->execute([$user_id, $course_id]);
        echo json_encode(['success'=>$success, 'message'=>$success ? 'Registered successfully' : 'Registration failed']);
        exit;
    }
    elseif ($action == 'drop' && isset($_POST['course_id'])) {
        $stmt = $pdo->prepare("DELETE FROM registrations WHERE user_id = ? AND course_id = ?");
        $success = $stmt->execute([$user_id, $_POST['course_id']]);
        echo json_encode(['success'=>$success]);
        exit;
    }
    elseif ($action == 'search' && isset($_GET['search'])) {
        $search = '%' . $_GET['search'] . '%';
        $stmt = $pdo->prepare("
            SELECT c.*, (SELECT COUNT(*) FROM registrations WHERE course_id = c.id) as enrolled_count,
                   CASE WHEN r.id IS NOT NULL THEN 1 ELSE 0 END as is_enrolled
            FROM courses c
            LEFT JOIN registrations r ON c.id = r.course_id AND r.user_id = ?
            WHERE c.course_name LIKE ? OR c.course_code LIKE ?
            ORDER BY c.course_code
        ");
        $stmt->execute([$user_id, $search, $search]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }
    exit;
}

// Handle login / register / admin actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['login'])) {
        $email = $_POST['email'];
        $password = $_POST['password'];
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            header("Location: index.php");
            exit;
        } else { $login_error = "Invalid email or password"; }
    }
    elseif (isset($_POST['register'])) {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        try {
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
            $stmt->execute([$name, $email, $password]);
            $reg_success = "Registration successful! Please login.";
        } catch(PDOException $e) { $reg_error = "Email already exists."; }
    }
    elseif (isAdmin() && isset($_POST['add_course'])) {
        $stmt = $pdo->prepare("INSERT INTO courses (course_code, course_name, description, capacity) VALUES (?,?,?,?)");
        $stmt->execute([$_POST['code'], $_POST['name'], $_POST['desc'], $_POST['capacity']]);
        header("Location: index.php");
        exit;
    }
    elseif (isAdmin() && isset($_POST['edit_course'])) {
        $stmt = $pdo->prepare("UPDATE courses SET course_code=?, course_name=?, description=?, capacity=? WHERE id=?");
        $stmt->execute([$_POST['code'], $_POST['name'], $_POST['desc'], $_POST['capacity'], $_POST['id']]);
        header("Location: index.php");
        exit;
    }
}

if (isset($_GET['logout'])) { session_destroy(); header("Location: index.php"); exit; }
if (isAdmin() && isset($_GET['delete_course'])) {
    $pdo->prepare("DELETE FROM courses WHERE id=?")->execute([$_GET['delete_course']]);
    header("Location: index.php");
    exit;
}
if (isAdmin() && isset($_GET['delete_reg'])) {
    $pdo->prepare("DELETE FROM registrations WHERE id=?")->execute([$_GET['delete_reg']]);
    header("Location: index.php");
    exit;
}

// XML Export
if (isset($_GET['export_xml'])) {
    header('Content-Type: application/xml; charset=utf-8');
    $courses = $pdo->query("SELECT * FROM courses ORDER BY course_code")->fetchAll();
    $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><courses></courses>');
    foreach($courses as $c) {
        $node = $xml->addChild('course');
        $node->addChild('id', $c['id']);
        $node->addChild('course_code', $c['course_code']);
        $node->addChild('course_name', $c['course_name']);
        $node->addChild('description', $c['description']);
        $node->addChild('capacity', $c['capacity']);
    }
    echo $xml->asXML();
    exit;
}

// ==================== START HTML OUTPUT ====================
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Greenfield Institute - Course Registration System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; }
        .container { display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; }
        .form-box { background: white; padding: 2rem; border-radius: 10px; box-shadow: 0 0 20px rgba(0,0,0,0.1); width: 400px; }
        .form-box h2 { color: #2c3e50; margin-bottom: 0.5rem; }
        input, button, select { width: 100%; padding: 10px; margin: 8px 0; border-radius: 5px; border: 1px solid #ddd; }
        button { background: #3498db; color: white; border: none; cursor: pointer; font-weight: bold; }
        button:hover { background: #2980b9; }
        .error { background: #e74c3c; color: white; padding: 10px; border-radius: 5px; margin-bottom: 10px; }
        .success { background: #2ecc71; color: white; padding: 10px; border-radius: 5px; margin-bottom: 10px; }
        .dashboard-container { max-width: 1200px; margin: 20px auto; padding: 20px; background: white; border-radius: 10px; }
        header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; }
        .logout-btn { background: #e74c3c; padding: 8px 15px; border-radius: 5px; color: white; text-decoration: none; }
        .courses-container { display: flex; gap: 20px; flex-wrap: wrap; }
        .available-courses, .enrolled-courses { flex: 1; min-width: 300px; }
        .course-card { background: #f9f9f9; border: 1px solid #ddd; border-radius: 8px; padding: 15px; margin-bottom: 15px; }
        .course-card h3 { margin-bottom: 5px; color: #2c3e50; }
        .course-card button { width: auto; padding: 5px 15px; margin-top: 10px; }
        .drop-btn { background: #e67e22; }
        .admin-menu { display: flex; gap: 20px; justify-content: center; margin: 40px 0; flex-wrap: wrap; }
        .card-link { background: #3498db; color: white; padding: 20px; border-radius: 10px; text-decoration: none; font-size: 1.2rem; text-align: center; width: 200px; }
        .search-section { margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        .search-section input { flex: 1; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #3498db; color: white; }
        .back-link { display: inline-block; margin: 10px 0; color: #3498db; text-decoration: none; }
        .form-inline input { width: auto; display: inline-block; margin-right: 5px; }
        .xml-link { background: #2ecc71; padding: 8px 12px; border-radius: 5px; color: white; text-decoration: none; }
    </style>
</head>
<body>

<?php if (!isLoggedIn()): ?>
    <!-- LOGIN / REGISTRATION FORMS -->
    <div class="container">
        <div class="form-box">
            <?php if (isset($_GET['show']) && $_GET['show'] == 'register'): ?>
                <h2>Student Registration</h2>
                <?php if(isset($reg_error)) echo "<div class='error'>$reg_error</div>"; ?>
                <?php if(isset($reg_success)) echo "<div class='success'>$reg_success</div>"; ?>
                <form method="POST">
                    <input type="text" name="name" placeholder="Full Name" required>
                    <input type="email" name="email" placeholder="Email" required>
                    <input type="password" name="password" placeholder="Password" required>
                    <button type="submit" name="register">Register</button>
                </form>
                <p>Already have an account? <a href="index.php">Login here</a></p>
            <?php else: ?>
                <h2>Greenfield Institute</h2>
                <h3>Course Registration System</h3>
                <?php if(isset($login_error)) echo "<div class='error'>$login_error</div>"; ?>
                <form method="POST">
                    <input type="email" name="email" placeholder="Email" required>
                    <input type="password" name="password" placeholder="Password" required>
                    <button type="submit" name="login">Login</button>
                </form>
                <p>Don't have an account? <a href="?show=register">Register here</a></p>
            <?php endif; ?>
        </div>
    </div>

<?php elseif (isAdmin()): ?>
    <!-- ADMIN DASHBOARD -->
    <div class="dashboard-container">
        <header>
            <h1>Admin Panel - <?php echo htmlspecialchars($_SESSION['user_name']); ?></h1>
            <a href="?logout=1" class="logout-btn">Logout</a>
        </header>
        <div class="admin-menu">
            <a href="#manageCourses" class="card-link" onclick="document.getElementById('manage').style.display='block'; document.getElementById('viewReg').style.display='none';">📚 Manage Courses</a>
            <a href="#viewRegistrations" class="card-link" onclick="document.getElementById('manage').style.display='none'; document.getElementById('viewReg').style.display='block';">📋 View Registrations</a>
            <a href="?export_xml=1" target="_blank" class="card-link">📄 Export XML</a>
        </div>
        
        <!-- Manage Courses Section -->
        <div id="manage">
            <h2>Manage Courses</h2>
            <h3>Add New Course</h3>
            <form method="POST" class="form-inline">
                <input type="text" name="code" placeholder="Course Code" required>
                <input type="text" name="name" placeholder="Course Name" required>
                <input type="text" name="desc" placeholder="Description">
                <input type="number" name="capacity" placeholder="Capacity">
                <button type="submit" name="add_course">Add Course</button>
            </form>
            <h3>Existing Courses</h3>
            <table border="1" cellpadding="8">
                <tr><th>Code</th><th>Name</th><th>Description</th><th>Capacity</th><th>Actions</th></tr>
                <?php foreach($pdo->query("SELECT * FROM courses ORDER BY course_code") as $c): ?>
                <tr>
                    <form method="POST">
                        <input type="hidden" name="id" value="<?= $c['id'] ?>">
                        <td><input type="text" name="code" value="<?= htmlspecialchars($c['course_code']) ?>"></td>
                        <td><input type="text" name="name" value="<?= htmlspecialchars($c['course_name']) ?>"></td>
                        <td><input type="text" name="desc" value="<?= htmlspecialchars($c['description']) ?>"></td>
                        <td><input type="number" name="capacity" value="<?= $c['capacity'] ?>"></td>
                        <td><button type="submit" name="edit_course">Update</button> <a href="?delete_course=<?= $c['id'] ?>" onclick="return confirm('Delete?')">Delete</a></td>
                    </form>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
        
        <!-- View Registrations Section -->
        <div id="viewReg" style="display:none;">
            <h2>All Registrations</h2>
            <table border="1" cellpadding="8">
                <tr><th>Student</th><th>Course</th><th>Registered On</th><th>Action</th></tr>
                <?php
                $regs = $pdo->query("
                    SELECT r.id, u.name as student, c.course_code, c.course_name, r.registration_date
                    FROM registrations r
                    JOIN users u ON r.user_id = u.id
                    JOIN courses c ON r.course_id = c.id
                    ORDER BY r.registration_date DESC
                ")->fetchAll();
                foreach($regs as $reg): ?>
                <tr>
                    <td><?= htmlspecialchars($reg['student']) ?></td>
                    <td><?= htmlspecialchars($reg['course_code']) ?> - <?= htmlspecialchars($reg['course_name']) ?></td>
                    <td><?= $reg['registration_date'] ?></td>
                    <td><a href="?delete_reg=<?= $reg['id'] ?>" onclick="return confirm('Remove this registration?')">Remove</a></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

<?php else: ?>
    <!-- STUDENT DASHBOARD -->
    <?php
    $user_id = $_SESSION['user_id'];
    $enrolled = getEnrolledCourses($user_id);
    $available = getAvailableCourses($user_id);
    ?>
    <div class="dashboard-container">
        <header>
            <h1>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></h1>
            <a href="?logout=1" class="logout-btn">Logout</a>
        </header>
        <div class="search-section">
            <input type="text" id="searchInput" placeholder="Search courses by name or code...">
            <button onclick="searchCourses()">Search</button>
            <a href="?export_xml=1" target="_blank" class="xml-link">📄 Export Courses as XML</a>
        </div>
        <div class="courses-container">
            <div class="available-courses">
                <h2>Available Courses</h2>
                <div id="availableList">
                    <?php foreach($available as $course): 
                        $remaining = $course['capacity'] ? $course['capacity'] - $course['enrolled_count'] : '∞';
                        $seatsLeft = $course['capacity'] ? "({$remaining} seats left)" : "";
                    ?>
                        <div class="course-card" data-id="<?= $course['id'] ?>">
                            <h3><?= htmlspecialchars($course['course_code']) ?> - <?= htmlspecialchars($course['course_name']) ?></h3>
                            <p><?= htmlspecialchars($course['description']) ?></p>
                            <small>Capacity: <?= $course['capacity'] ?: 'Unlimited' ?> <?= $seatsLeft ?></small>
                            <button onclick="registerCourse(<?= $course['id'] ?>)">Register</button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="enrolled-courses">
                <h2>My Enrolled Courses</h2>
                <div id="enrolledList">
                    <?php foreach($enrolled as $course): ?>
                        <div class="course-card">
                            <h3><?= htmlspecialchars($course['course_code']) ?> - <?= htmlspecialchars($course['course_name']) ?></h3>
                            <p><?= htmlspecialchars($course['description']) ?></p>
                            <small>Registered on: <?= $course['registration_date'] ?></small>
                            <button onclick="dropCourse(<?= $course['id'] ?>)" class="drop-btn">Drop</button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
    function registerCourse(courseId) {
        fetch('?ajax=register', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest'},
            body: 'course_id=' + courseId
        })
        .then(res => res.json())
        .then(data => { alert(data.message); if(data.success) location.reload(); })
        .catch(err => console.error(err));
    }
    function dropCourse(courseId) {
        if(confirm('Drop this course?')) {
            fetch('?ajax=drop', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest'},
                body: 'course_id=' + courseId
            })
            .then(res => res.json())
            .then(data => { if(data.success) location.reload(); else alert('Failed to drop'); });
        }
    }
    function searchCourses() {
        let search = document.getElementById('searchInput').value;
        fetch(`?ajax=search&search=${encodeURIComponent(search)}`, {
            headers: {'X-Requested-With': 'XMLHttpRequest'}
        })
        .then(res => res.json())
        .then(courses => {
            let availableHtml = '', enrolledHtml = '';
            courses.forEach(c => {
                let card = `<div class="course-card"><h3>${escapeHtml(c.course_code)} - ${escapeHtml(c.course_name)}</h3><p>${escapeHtml(c.description)}</p><small>Capacity: ${c.capacity || 'Unlimited'} (${c.enrolled_count || 0} enrolled)</small>`;
                if(c.is_enrolled) {
                    card += `<button onclick="dropCourse(${c.id})" class="drop-btn">Drop</button></div>`;
                    enrolledHtml += card;
                } else {
                    card += `<button onclick="registerCourse(${c.id})">Register</button></div>`;
                    availableHtml += card;
                }
            });
            document.getElementById('availableList').innerHTML = availableHtml || '<p>No available courses found</p>';
            document.getElementById('enrolledList').innerHTML = enrolledHtml || '<p>No enrolled courses</p>';
        });
    }
    function escapeHtml(str) {
        return str.replace(/[&<>]/g, function(m) { if(m==='&') return '&amp;'; if(m==='<') return '&lt;'; if(m==='>') return '&gt;'; return m; });
    }
    // For admin toggling
    if(document.getElementById('manage') && document.getElementById('viewReg')) {
        document.getElementById('manage').style.display = 'block';
        document.getElementById('viewReg').style.display = 'none';
    }
</script>
</body>
</html>