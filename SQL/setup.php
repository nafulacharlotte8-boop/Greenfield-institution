<?php
// setup.php - Run this file once to create the database and tables

$host = 'localhost';
$dbname = 'greenfield_db';
$user = 'root';
$pass = '';

try {
    // First connect without database to create it
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database if not exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname`");
    $pdo->exec("USE `$dbname`");
    
    // Create tables
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            email VARCHAR(100) NOT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('student', 'admin') DEFAULT 'student',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS courses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            course_code VARCHAR(10) UNIQUE NOT NULL,
            title VARCHAR(100) NOT NULL,
            description TEXT,
            capacity INT NOT NULL CHECK (capacity >= 0),
            enrolled INT DEFAULT 0 CHECK (enrolled >= 0),
            schedule VARCHAR(100)
        )
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS registrations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            course_id INT NOT NULL,
            reg_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_registration (user_id, course_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
        )
    ");
    
    // Insert admin (only if not exists)
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = 'admin'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        $adminHash = password_hash('admin123', PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'admin')")
            ->execute(['admin', 'admin@greenfield.edu', $adminHash]);
    }
    
    // Insert sample student (only if not exists)
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = 'john_doe'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        $studentHash = password_hash('student123', PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'student')")
            ->execute(['john_doe', 'john@student.edu', $studentHash]);
    }
    
    // Insert sample courses (only if not exists)
    $stmt = $pdo->prepare("SELECT id FROM courses LIMIT 1");
    $stmt->execute();
    if (!$stmt->fetch()) {
        $pdo->exec("
            INSERT INTO courses (course_code, title, description, capacity, enrolled, schedule) VALUES
            ('CS101', 'Introduction to Programming', 'Learn basics of Python and logic.', 30, 0, 'Mon/Wed 10:00-11:30'),
            ('CS201', 'Data Structures', 'Advanced programming concepts.', 25, 0, 'Tue/Thu 13:00-14:30'),
            ('MATH150', 'Calculus I', 'Limits, derivatives, integrals.', 35, 0, 'Mon/Wed/Fri 09:00-10:00'),
            ('ENG210', 'Academic Writing', 'Research papers and citations.', 20, 0, 'Tue/Thu 15:00-16:30')
        ");
    }
    
    echo "<h2 style='color:green'>✅ Database setup complete!</h2>";
    echo "<p>You can now <a href='../index.php'>go to login page</a></p>";
    echo "<p><strong>Admin login:</strong> admin / admin123</p>";
    echo "<p><strong>Student login:</strong> john_doe / student123</p>";
    echo "<p style='color:red'>For security, delete <code>setup.php</code> after running it.</p>";
    
} catch (PDOException $e) {
    die("<h2 style='color:red'>Error: </h2>" . $e->getMessage());
}
?>