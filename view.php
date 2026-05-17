<?php
session_start();
// If the "Session" pass isn't found, kick them back to the login page
if (!isset($_SESSION['lecturer_logged_in'])) {
    header("Location: login.php");
    exit();
}
include 'db_connect.php';
// ... the rest of your view.php code stays below here ...
$sql = "SELECT * FROM students";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Greenfield - Student List</title>
    <style>
        table { border-collapse: collapse; width: 50%; }
        th, td { border: 1px solid black; padding: 10px; text-align: left; }
    </style>
</head>
<body>
    <h2>Registered Students</h2>
    <table>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Course</th>
        </tr>
        <?php
        while($row = mysqli_fetch_assoc($result)) {
            echo "<tr>
                    <td>" . $row['id'] . "</td>
                    <td>" . $row['full_name'] . "</td>
                    <td>" . $row['email'] . "</td>
                    <td>" . $row['course'] . "</td>
                  </tr>";
        }
        ?>
    </table>
    <br>
    <a href="index.php">Register Another Student</a>
</body>
</html>