<?php
session_start();
session_destroy(); // Clears the login status
header("Location: login.php"); // Sends them back to login
exit();
?>