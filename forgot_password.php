<?php
include 'db.php';

$msg = "";
$error = "";

if (isset($_POST['reset_password'])) {
    $username     = trim($_POST['username']);
    $full_name    = trim($_POST['full_name']);
    $new_password = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];

    if ($new_password !== $confirm_pass) {
        $error = "New Password te Confirm Password ikko jahe nahi ne!";
    } elseif (strlen($new_password) < 4) {
        $error = "Password ghatton ghatt 4 characters da hona chahida ha!";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT user_id, full_name FROM users WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        if (!$user) {
            $error = "Eh username database vich nahi milya!";
        } elseif (strcasecmp(trim($user['full_name']), $full_name) !== 0) {
            $error = "Username nal Full Name match nahi kar reha!";
        } else {
            $uid = (int)$user['user_id'];
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);

            $u_stmt = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE user_id = ?");
            mysqli_stmt_bind_param($u_stmt, "si", $hashed, $uid);

            if (mysqli_stmt_execute($u_stmt)) {
                $msg = "Password successfully update ho geya ha! Hun naye password nal login kar sakde ho.";
            } else {
                $error = "Password update karan vich error aaya!";
            }
            mysqli_stmt_close($u_stmt);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Forgot Password - School ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center" style="min-height: 100vh;">
    <div class="card shadow p-4" style="width: 440px;">
        <h4 class="text-center mb-3 text-primary">Forgot Password</h4>

        <?php if ($msg) echo "<div class='alert alert-success py-2'>" . htmlspecialchars($msg) . "</div>"; ?>
        <?php if ($error) echo "<div class='alert alert-danger py-2'>" . htmlspecialchars($error) . "</div>"; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" placeholder="Enter your username" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Registered Full Name</label>
                <input type="text" name="full_name" class="form-control" placeholder="Enter exact full name" required>
            </div>
            <div class="mb-3">
                <label class="form-label">New Password</label>
                <input type="password" name="new_password" class="form-control" placeholder="New password" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Confirm New Password</label>
                <input type="password" name="confirm_password" class="form-control" placeholder="Confirm new password" required>
            </div>
            <button type="submit" name="reset_password" class="btn btn-primary w-100">Reset Password</button>
        </form>

        <div class="text-center mt-3">
            <a href="index.php" class="text-decoration-none">Back to Login</a>
        </div>
    </div>
</body>
</html>