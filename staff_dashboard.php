<?php
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'staff') {
    header("Location: index.php");
    exit();
}

$students_q = mysqli_query($conn, "SELECT s.roll_no, s.class_name, s.parent_phone, u.full_name
                                 FROM students s JOIN users u ON s.user_id = u.user_id ORDER BY s.roll_no ASC");
$fees_q = mysqli_query($conn, "SELECT f.*, s.roll_no, s.class_name, u.full_name
                             FROM fees f
                             JOIN students s ON f.student_id = s.student_id
                             JOIN users u ON s.user_id = u.user_id
                             ORDER BY f.fee_id DESC");
$notifs_q = mysqli_query($conn, "SELECT * FROM notifications WHERE target_role IN ('all', 'staff') ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Staff Dashboard - School ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-secondary px-4 mb-4">
    <span class="navbar-brand mb-0 h1">Staff Dashboard</span>
    <div class="text-white">
        <span class="me-3">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
        <a href="logout.php" class="btn btn-sm btn-light">Logout</a>
    </div>
</nav>

<div class="container pb-5">
    <div class="card shadow-sm p-4 mb-4">
        <h5 class="mb-3 text-primary">Staff Notifications</h5>
        <?php if (mysqli_num_rows($notifs_q) == 0) {
            echo "<p class='text-muted mb-0'>Koi notice nahi ha.</p>";
        } else {
            while ($n = mysqli_fetch_assoc($notifs_q)) {
                echo "<div class='border-start border-4 border-secondary ps-3 mb-2'>
                    <strong>" . htmlspecialchars($n['title']) . "</strong>: " . htmlspecialchars($n['message']) . "
                </div>";
            }
        } ?>
    </div>

    <div class="card shadow-sm p-4 mb-4">
        <h5 class="mb-3 text-primary">Students Directory</h5>
        <table class="table table-bordered table-sm">
            <thead class="table-light">
                <tr><th>Roll No</th><th>Name</th><th>Class</th><th>Parent Phone</th></tr>
            </thead>
            <tbody>
                <?php while ($s = mysqli_fetch_assoc($students_q)) {
                    echo "<tr><td>{$s['roll_no']}</td><td>{$s['full_name']}</td><td>{$s['class_name']}</td><td>{$s['parent_phone']}</td></tr>";
                } ?>
            </tbody>
        </table>
    </div>

    <div class="card shadow-sm p-4">
        <h5 class="mb-3 text-primary">Fee Records Overview</h5>
        <table class="table table-bordered table-sm">
            <thead class="table-light">
                <tr><th>Roll No</th><th>Student</th><th>Class</th><th>Month</th><th>Amount</th><th>Status</th></tr>
            </thead>
            <tbody>
                <?php while ($f = mysqli_fetch_assoc($fees_q)) {
                    $badge = ($f['status']=='Paid') ? 'bg-success' : 'bg-danger';
                    echo "<tr><td>{$f['roll_no']}</td><td>{$f['full_name']}</td><td>{$f['class_name']}</td><td>{$f['month_name']}</td><td>₹{$f['amount']}</td><td><span class='badge $badge'>{$f['status']}</span></td></tr>";
                } ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>