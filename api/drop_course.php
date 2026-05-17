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
    $stmt = $pdo->prepare("DELETE FROM registrations WHERE user_id = ? AND course_id = ?");
    $stmt->execute([$user_id, $course_id]);
    if($stmt->rowCount() == 0) throw new Exception("Not registered.");
    $pdo->prepare("UPDATE courses SET enrolled = enrolled - 1 WHERE id = ?")->execute([$course_id]);
    $pdo->commit();
    echo json_encode(['success'=>true, 'message'=>'Dropped course.']);
} catch(Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success'=>false, 'message'=>$e->getMessage()]);
}
?>