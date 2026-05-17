<?php
require_once '../config.php';
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error'=>'Unauthorized']);
    exit;
}
$user_id = $_SESSION['user_id'];
$enrolled_only = isset($_GET['enrolled_only']) && $_GET['enrolled_only'] == 1;
if($enrolled_only) {
    $sql = "SELECT c.* FROM courses c JOIN registrations r ON c.id = r.course_id WHERE r.user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
} else {
    $sql = "SELECT c.*, (SELECT COUNT(*) FROM registrations WHERE user_id = ? AND course_id = c.id) as registered FROM courses c";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
}
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode(['courses'=>$courses]);
?>