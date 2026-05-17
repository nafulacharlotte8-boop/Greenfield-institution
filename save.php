<?php
// 1. Connect to the database
include 'db_connect.php'; 

// 2. Capture the data from the form
$name   = $_POST['std_name'];
$email  = $_POST['std_email'];
$course = $_POST['std_course'];

// 3. Create the SQL command to insert data
$sql = "INSERT INTO students (full_name, email, course) VALUES ('$name', '$email', '$course')";

// 4. Run the command
if (mysqli_query($conn, $sql)) {
    echo "<h1>Registration Successful!</h1>";
    echo "<p>Student $name has been added to the database.</p>";
    echo "<a href='index.php'>Register another student</a>";
} else {
    echo "Error: " . mysqli_error($conn);
}
?>