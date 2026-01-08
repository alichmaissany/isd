<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css?time=<?php echo time();?>">
    <title>Admin Dashboard</title>
</head>
<body>

<h1 class="title">📊 Admin Dashboard</h1>

<div class="container">
    <a href="take_attendance.php" class="card">
        <div class="card-icon">📷</div>
        <div class="card-title">Take Attendance</div>
        <div class="card-desc">Record attendance via vehicle plate</div>
    </a>
    
    <a href="view_attendance.php" class="card">
        <div class="card-icon">📋</div>
        <div class="card-title">View Attendance</div>
        <div class="card-desc">Check attendance records</div>
    </a>
    
    <a href="add_vehicle.php" class="card">
        <div class="card-icon">🚗</div>
        <div class="card-title">Add Vehicle</div>
        <div class="card-desc">Register new vehicles</div>
    </a>
    
    <a href="employee.php" class="card">
        <div class="card-icon">👥</div>
        <div class="card-title">Manage Employees</div>
        <div class="card-desc">Manage employee details</div>
    </a>
</div>

</body>
</html>
