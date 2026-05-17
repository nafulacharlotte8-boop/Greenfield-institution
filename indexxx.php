<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="index.css">
    <title>Greanfield Institute - Registration</title>
</head>
<body>
    <div class="form-container">
      <h2>Student Registration Form</h2>
      <form action="save.php" method="POST">
        <label>Full Name:</label><br>
        <input type="text" name="std_name" required><br><br>
        
        <label>Email Address:</label><br>
        <input type="email" name="std_email" required><br><br>
        
        <label>Course Name:</label><br>
        <input type="text" name="std_course" required><br><br>
        
        <input type="submit" value="Register Now">
      </form>
      
    </div>
</body>
</html>