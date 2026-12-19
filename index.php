<?php
include 'db.php';
$error = "";

if (isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = mysqli_prepare($conn, "SELECT user_id, username, password, full_name, role FROM users WHERE username = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    $valid_password = false;
    if ($row) {
        if (password_verify($password, $row['password']) || hash_equals($row['password'], $password)) {
            $valid_password = true;
        }
    }

    if ($row && $valid_password) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$row['user_id'];
        $_SESSION['full_name'] = $row['full_name'];
        $_SESSION['role'] = $row['role'];

        if ($row['role'] == 'principal') {
            header("Location: principal_dashboard.php");
        } elseif ($row['role'] == 'clerk') {
            header("Location: admission_office.php");
        } elseif ($row['role'] == 'teacher') {
            header("Location: teacher_dashboard.php");
        } elseif ($row['role'] == 'staff') {
            header("Location: staff_dashboard.php");
        } elseif ($row['role'] == 'librarian') {
            header("Location: library.php");
        } elseif ($row['role'] == 'accountant') {
            header("Location: fees.php");
        } else {
            $uid = (int)$row['user_id'];
            $st_stmt = mysqli_prepare($conn, "SELECT status FROM students WHERE user_id = ? LIMIT 1");
            mysqli_stmt_bind_param($st_stmt, "i", $uid);
            mysqli_stmt_execute($st_stmt);
            $st_row = mysqli_fetch_assoc(mysqli_stmt_get_result($st_stmt));
            mysqli_stmt_close($st_stmt);

            if ($st_row && $st_row['status'] == 'Detained') {
                session_unset();
                session_destroy();
                $error = "Tuhada admission Detained (Hold) ha. Admission Office nal sampark karo!";
            } else {
                header("Location: student_dashboard.php");
            }
        }
        if (!$error) exit();
    } else {
        $error = "Galat Username ya Password!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>School Management System - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center" style="height: 100vh;">
    <div class="card shadow p-4" style="width: 440px;">
        <h4 class="text-center mb-3 text-primary">School Portal Login</h4>
        <?php if($error) echo "<div class='alert alert-danger py-2'>" . htmlspecialchars($error) . "</div>"; ?>
        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" placeholder="admin / office1 / teach1 / fee1 / lib1 / stu101" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" placeholder="1234" required>
            </div>
            <button type="submit" name="login" class="btn btn-primary w-100">Login</button>
        </form>
        <div class="text-center mt-3">
            <a href="forgot_password.php" class="text-decoration-none">Forgot Password?</a>
        </div>
    </div>
</body>
</html>