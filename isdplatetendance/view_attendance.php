<?php
session_start();
include "db.php";

$attendance = mysqli_query($conn,
    "SELECT a.*, e.full_name 
     FROM attendance a 
     JOIN employees e ON a.employee_id = e.id
     ORDER BY date DESC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css?time=<?php echo time();?>">
    <title>View Attendance</title>
</head>
<body>

<h2 class="title">📋 Attendance Records</h2>

<table>
    <thead>
    <tr>
        <th>Employee</th>
        <th>Date</th>
        <th>Time</th>
        <th>Status</th>
        <th>Action</th>
    </tr>
    </thead>
    <tbody>

    <?php while($row = mysqli_fetch_assoc($attendance)) { 
        $editable = (strtotime($row['date']) >= strtotime("-1 day"));
        $statusClass = strtolower($row['status']) === 'present' ? 'success' : 'error';
    ?>
    <tr>
        <td><strong><?= htmlspecialchars($row['full_name']) ?></strong></td>
        <td><?= date('M d, Y', strtotime($row['date'])) ?></td>
        <td><?= date('h:i A', strtotime($row['time_in'])) ?></td>
        <td><span class="pill <?= $statusClass ?>"><?= $row['status'] ?></span></td>
        <td>
            <?php if ($editable) { ?>
                <a href="edit_attendance.php?id=<?= $row['id'] ?>">✏️ Edit</a>
            <?php } else { ?>
                <span style="opacity:0.5; cursor: not-allowed;">🔒 Locked</span>
            <?php } ?>
        </td>
    </tr>
    <?php } ?>
    </tbody>
</table>

<div style="text-align: center; margin-top: 40px;">
    <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
</div>

</body>
</html>
