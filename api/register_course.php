<?php
require_once '../config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    echo json_encode(['success'=>false, 'message'=>'Unauthorized']);
    exit;
}
$user_id = $_SESSION['user_id'];
$course_id = $_POST['course_id'] ?? 0;

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("SELECT capacity, enrolled FROM courses WHERE id = ? FOR UPDATE");
    $stmt->execute([$course_id]);
    $course = $stmt->fetch();
    if(!$course) throw new Exception("Course not found.");
    if($course['enrolled'] >= $course['capacity']) throw new Exception("Course is full.");
    $check = $pdo->prepare("SELECT id FROM registrations WHERE user_id = ? AND course_id = ?");
    $check->execute([$user_id, $course_id]);
    if($check->fetch()) throw new Exception("Already registered.");
    $pdo->prepare("INSERT INTO registrations (user_id, course_id) VALUES (?, ?)")->execute([$user_id, $course_id]);
    $pdo->prepare("UPDATE courses SET enrolled = enrolled + 1 WHERE id = ?")->execute([$course_id]);
    $pdo->commit();
    echo json_encode(['success'=>true, 'message'=>'Registered successfully!']);
} catch(Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success'=>false, 'message'=>$e->getMessage()]);
}
?>