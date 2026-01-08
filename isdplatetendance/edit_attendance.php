<?php
session_start();
include "db.php";

$id = $_GET['id'];
$record = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM attendance WHERE id=$id"));

if (strtotime($record['date']) < strtotime("-1 day")) {
    die("Editing not allowed.");
}

if (isset($_POST['update'])) {
    $status = $_POST['status'];
    mysqli_query($conn, "UPDATE attendance SET status='$status' WHERE id=$id");
    header("Location: view_attendance.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Edit Attendance</title>
</head>
<body>

<h2 class="title">✏️ Edit Attendance</h2>

<form method="POST">
    <label for="status">Status</label>
    <select id="status" name="status" required>
        <option value="Present" <?= $record['status']=='Present'?'selected':'' ?>>✅ Present</option>
        <option value="Absent" <?= $record['status']=='Absent'?'selected':'' ?>>❌ Absent</option>
    </select>

    <button type="submit" name="update">Update Status</button>
</form>

<div style="text-align: center; margin-top: 30px;">
    <a href="view_attendance.php" class="back-btn">← Back to Records</a>
</div>

</body>
</html>
