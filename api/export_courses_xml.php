<?php
require_once '../config.php';
if (!isset($_SESSION['user_id'])) die("Unauthorized");

$stmt = $pdo->query("SELECT * FROM courses ORDER BY id");
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/xml');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo "<courses>\n";
foreach($courses as $c) {
    echo "  <course>\n";
    echo "    <id>{$c['id']}</id>\n";
    echo "    <code>" . htmlspecialchars($c['course_code']) . "</code>\n";
    echo "    <title>" . htmlspecialchars($c['title']) . "</title>\n";
    echo "    <description>" . htmlspecialchars($c['description']) . "</description>\n";
    echo "    <capacity>{$c['capacity']}</capacity>\n";
    echo "    <enrolled>{$c['enrolled']}</enrolled>\n";
    echo "    <schedule>" . htmlspecialchars($c['schedule']) . "</schedule>\n";
    echo "  </course>\n";
}
echo "</courses>";
?>