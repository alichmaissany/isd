<?php
$host = "localhost";        // your MySQL host
$user = "root";             // your MySQL username
$pass = "";                 // your MySQL password
$db   = "car_plate_attendance_system";   // the database you already created

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("❌ Database Connection Failed: " . mysqli_connect_error());
}
?>
