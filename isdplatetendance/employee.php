<?php
session_start();
include "db.php";

if (!isset($_SESSION['admin'])) {
    header("Location: index.php");
    exit;
}

/* -------------------------
   DELETE EMPLOYEE
-------------------------- */
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    mysqli_query($conn, "DELETE FROM employees WHERE id=$id");
    header("Location: employee.php");
    exit;
}

/* -------------------------
   ADD NEW EMPLOYEE
-------------------------- */
if (isset($_POST['add'])) {
    $name = $_POST['full_name'];
    $dept = $_POST['department'];
    $email = $_POST['email'];

    mysqli_query($conn, "INSERT INTO employees(full_name, department, email) 
                         VALUES('$name', '$dept', '$email')");
    $success = "Employee added successfully!";
}

/* -------------------------
   UPDATE EMPLOYEE
-------------------------- */
if (isset($_POST['update'])) {
    $id    = $_POST['id'];
    $name  = $_POST['full_name'];
    $dept  = $_POST['department'];
    $email = $_POST['email'];

    mysqli_query($conn, "UPDATE employees 
                         SET full_name='$name', department='$dept', email='$email'
                         WHERE id=$id");

    $success = "Employee updated successfully!";
}

/* -------------------------
   SEARCH
-------------------------- */
$search = "";
$where = "";

if (isset($_GET['search']) && $_GET['search'] != "") {
    $search = $_GET['search'];
    $where = "WHERE full_name LIKE '%$search%' OR department LIKE '%$search%' OR email LIKE '%$search%'";
}

/* -------------------------
   GET EMPLOYEES
-------------------------- */
$result = mysqli_query($conn, "SELECT * FROM employees $where ORDER BY id DESC");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Management</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<h1 class="title">👥 Employee Management</h1>

<?php if (!empty($success)) echo "<div class='success'>✓ $success</div>"; ?>

<!-- Search Bar -->
<form method="GET" style="width: min(480px, 95vw); margin: 0 auto 30px; display: flex; gap: 10px;">
    <input type="text" name="search" placeholder="🔍 Search by name, department, or email..." value="<?= htmlspecialchars($search) ?>" style="flex: 1; margin-top: 0;">
    <button type="submit" style="width: auto; margin-top: 0; padding: 12px 24px;">Search</button>
</form>

<!-- Add / Edit Employee Form -->
<?php
// Check if editing
$edit = null;
if (isset($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    $edit = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM employees WHERE id=$edit_id"));
}
?>

<form method="POST">
    <h3><?= $edit ? "✏️ Edit Employee" : "➕ Add New Employee" ?></h3>

    <?php if ($edit): ?>
        <input type="hidden" name="id" value="<?= $edit['id'] ?>">
    <?php endif; ?>

    <label for="full_name">Full Name</label>
    <input type="text" id="full_name" name="full_name" placeholder="Enter employee name" required value="<?= htmlspecialchars($edit['full_name'] ?? '') ?>">

    <label for="department">Department</label>
    <input type="text" id="department" name="department" placeholder="e.g., Engineering, Sales, HR" required value="<?= htmlspecialchars($edit['department'] ?? '') ?>">

    <label for="email">Email Address</label>
    <input type="email" id="email" name="email" placeholder="employee@example.com" required value="<?= htmlspecialchars($edit['email'] ?? '') ?>">

    <button type="submit" name="<?= $edit ? 'update' : 'add' ?>">
        <?= $edit ? "💾 Update Employee" : "➕ Add Employee" ?>
    </button>
</form>

<!-- Employee Table -->
<h3>📋 Employee List</h3>

<table>
    <thead>
    <tr>
        <th>ID</th>
        <th>Full Name</th>
        <th>Department</th>
        <th>Email</th>
        <th>Actions</th>
    </tr>
    </thead>
    <tbody>

    <?php while ($row = mysqli_fetch_assoc($result)) { ?>
    <tr>
        <td><strong>#<?= $row['id'] ?></strong></td>
        <td><?= htmlspecialchars($row['full_name']) ?></td>
        <td><span class="pill"><?= htmlspecialchars($row['department']) ?></span></td>
        <td><a href="mailto:<?= $row['email'] ?>"><?= htmlspecialchars($row['email']) ?></a></td>
        <td>
            <a href="employee.php?edit=<?= $row['id'] ?>">✏️ Edit</a> |
            <a href="employee.php?delete=<?= $row['id'] ?>" 
               onclick="return confirm('Are you sure you want to delete this employee?')">🗑️ Delete</a>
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
