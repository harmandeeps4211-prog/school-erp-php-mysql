<?php
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'principal') {
    header("Location: index.php");
    exit();
}

$classes = ['LKG', 'UKG', '1st', '2nd', '3rd', '4th', '5th', '6th', '7th', '8th', '9th', '10th', '11th', '12th'];

$msg = "";
$error = "";

// 1. Add Datesheet (LKG to 12th)
if (isset($_POST['add_datesheet'])) {
    $exam_title = mysqli_real_escape_string($conn, $_POST['exam_title']);
    $class_name = mysqli_real_escape_string($conn, $_POST['ds_class']);
    $subject    = mysqli_real_escape_string($conn, $_POST['subject']);
    $exam_date  = mysqli_real_escape_string($conn, $_POST['exam_date']);
    $timing     = mysqli_real_escape_string($conn, $_POST['timing']);

    $sql = "INSERT INTO datesheet (exam_title, class_name, subject, exam_date, timing)
            VALUES ('$exam_title', '$class_name', '$subject', '$exam_date', '$timing')";
    if (mysqli_query($conn, $sql)) {
        $msg = "Datesheet add ho gayi!";
    } else {
        $error = "Datesheet error: " . mysqli_error($conn);
    }
}

// 2. Post Notification
if (isset($_POST['add_notif'])) {
    $title       = mysqli_real_escape_string($conn, $_POST['notif_title']);
    $message     = mysqli_real_escape_string($conn, $_POST['notif_msg']);
    $target_role = mysqli_real_escape_string($conn, $_POST['target_role']);

    $sql = "INSERT INTO notifications (title, message, target_role) VALUES ('$title', '$message', '$target_role')";
    if (mysqli_query($conn, $sql)) {
        $msg = "Notification publish ho gayi!";
    } else {
        $error = "Notification error: " . mysqli_error($conn);
    }
}

// 3. Delete Result Row (Principal / Admin)
if (isset($_GET['delete_result_id'])) {
    $del_rid = (int)$_GET['delete_result_id'];
    $del_stmt = mysqli_prepare($conn, "DELETE FROM results WHERE result_id = ?");
    mysqli_stmt_bind_param($del_stmt, "i", $del_rid);
    if (mysqli_stmt_execute($del_stmt)) {
        $msg = "Result row delete ho gayi!";
    } else {
        $error = "Result delete error: " . mysqli_stmt_error($del_stmt);
    }
    mysqli_stmt_close($del_stmt);
}

// 4. Mark Teacher Attendance
if (isset($_POST['save_teacher_att'])) {
    $t_uid    = (int)$_POST['t_user_id'];
    $att_date = $_POST['t_att_date'];
    $status   = $_POST['t_att_status'];

    $u_q = mysqli_query($conn, "SELECT full_name FROM users WHERE user_id = $t_uid LIMIT 1");
    $u_d = mysqli_fetch_assoc($u_q);
    $t_name = $u_d ? $u_d['full_name'] : 'Teacher';

    $ta_stmt = mysqli_prepare($conn, "INSERT INTO teacher_attendance (teacher_user_id, teacher_name, att_date, status) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($ta_stmt, "isss", $t_uid, $t_name, $att_date, $status);
    if (mysqli_stmt_execute($ta_stmt)) {
        $msg = "Teacher attendance save ho gayi!";
    } else {
        $error = "Teacher attendance error: " . mysqli_stmt_error($ta_stmt);
    }
    mysqli_stmt_close($ta_stmt);
}

// Summary counts
$stu_count     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM students WHERE status='Active'"))['c'];
$teacher_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM users WHERE role='teacher'"))['c'];
$pending_fee   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM fees WHERE status='Pending'"))['c'];
$notif_count   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM notifications"))['c'];

$datesheet_list = mysqli_query($conn, "SELECT * FROM datesheet ORDER BY exam_date ASC");
$notif_list     = mysqli_query($conn, "SELECT * FROM notifications ORDER BY created_at DESC LIMIT 10");
$results_list   = mysqli_query($conn, "SELECT r.*, s.class_name, s.roll_no, u.full_name
                                      FROM results r
                                      JOIN students s ON r.student_id = s.student_id
                                      JOIN users u ON s.user_id = u.user_id
                                      ORDER BY r.result_id DESC LIMIT 25");

$teachers_opts = [];
$t_opt_q = mysqli_query($conn, "SELECT user_id, full_name FROM users WHERE role='teacher' ORDER BY full_name ASC");
while ($to = mysqli_fetch_assoc($t_opt_q)) {
    $teachers_opts[] = $to;
}
$t_att_list = mysqli_query($conn, "SELECT * FROM teacher_attendance ORDER BY att_date DESC, t_att_id DESC LIMIT 15");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Principal Dashboard - School ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-primary px-4 mb-4">
    <span class="navbar-brand mb-0 h1">Principal / Admin Dashboard (LKG to 12th)</span>
    <div class="d-flex flex-wrap align-items-center gap-2 text-white">
        <span class="me-2">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
        <a href="admission_office.php" class="btn btn-sm btn-light text-primary fw-semibold">Admission Office</a>
        <a href="subjects.php" class="btn btn-sm btn-light text-dark fw-semibold">Subjects</a>
        <a href="operations.php" class="btn btn-sm btn-warning text-dark fw-semibold">Operations</a>
        <a href="fees.php" class="btn btn-sm btn-warning text-dark fw-semibold">Fee Dept</a>
        <a href="library.php" class="btn btn-sm btn-info text-dark fw-semibold">Library</a>
        <a href="logout.php" class="btn btn-sm btn-outline-light">Logout</a>
    </div>
</nav>

<div class="container pb-5">
    <?php if ($msg) echo "<div class='alert alert-success'>" . htmlspecialchars($msg) . "</div>"; ?>
    <?php if ($error) echo "<div class='alert alert-danger'>" . htmlspecialchars($error) . "</div>"; ?>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4 text-center">
        <div class="col-md-3">
            <div class="card shadow-sm p-3">
                <h6 class="text-muted">Active Students</h6>
                <h3><?php echo $stu_count; ?></h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm p-3">
                <h6 class="text-muted">Total Teachers</h6>
                <h3><?php echo $teacher_count; ?></h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm p-3">
                <h6 class="text-muted">Pending Fees</h6>
                <h3 class="text-danger"><?php echo $pending_fee; ?></h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm p-3">
                <h6 class="text-muted">Notifications</h6>
                <h3><?php echo $notif_count; ?></h3>
            </div>
        </div>
    </div>

    <!-- Datesheet & Notification Forms -->
    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm p-4 h-100">
                <h5 class="mb-3 text-primary">Add Exam Datesheet (LKG to 12th)</h5>
                <form method="POST" class="row g-2">
                    <div class="col-md-6">
                        <input type="text" name="exam_title" class="form-control" placeholder="Exam (e.g. Final Exam)" required>
                    </div>
                    <div class="col-md-6">
                        <select name="ds_class" class="form-select" required>
                            <option value="All">All Classes</option>
                            <?php foreach ($classes as $c) {
                                echo "<option value='$c'>$c</option>";
                            } ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <input type="text" name="subject" class="form-control" placeholder="Subject" required>
                    </div>
                    <div class="col-md-4">
                        <input type="date" name="exam_date" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <input type="text" name="timing" class="form-control" placeholder="10AM-1PM" required>
                    </div>
                    <div class="col-12 mt-2">
                        <button type="submit" name="add_datesheet" class="btn btn-primary">Add Datesheet</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm p-4 h-100">
                <h5 class="mb-3 text-primary">Post Notification</h5>
                <form method="POST" class="row g-2">
                    <div class="col-md-8">
                        <input type="text" name="notif_title" class="form-control" placeholder="Notice Title" required>
                    </div>
                    <div class="col-md-4">
                        <select name="target_role" class="form-select">
                            <option value="all">All</option>
                            <option value="student">Students Only</option>
                            <option value="teacher">Teachers Only</option>
                            <option value="staff">Staff Only</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <textarea name="notif_msg" class="form-control" rows="2" placeholder="Notice details..." required></textarea>
                    </div>
                    <div class="col-12 mt-2">
                        <button type="submit" name="add_notif" class="btn btn-warning">Publish Notice</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Teacher Attendance Card -->
    <div class="card shadow-sm p-4 mb-4">
        <h5 class="mb-3 text-primary">Teacher Attendance</h5>
        <form method="POST" class="row g-2 mb-3">
            <div class="col-md-4">
                <select name="t_user_id" class="form-select" required>
                    <option value="">-- Select Teacher --</option>
                    <?php foreach ($teachers_opts as $to) {
                        echo "<option value='{$to['user_id']}'>" . htmlspecialchars($to['full_name']) . "</option>";
                    } ?>
                </select>
            </div>
            <div class="col-md-3">
                <input type="date" name="t_att_date" value="<?php echo date('Y-m-d'); ?>" class="form-control" required>
            </div>
            <div class="col-md-3">
                <select name="t_att_status" class="form-select">
                    <option value="Present">Present</option>
                    <option value="Absent">Absent</option>
                    <option value="Leave">Leave</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" name="save_teacher_att" class="btn btn-primary w-100">Save</button>
            </div>
        </form>

        <table class="table table-bordered table-sm">
            <thead class="table-secondary">
                <tr><th>Teacher</th><th>Date</th><th>Status</th></tr>
            </thead>
            <tbody>
                <?php while ($ta = mysqli_fetch_assoc($t_att_list)) {
                    $badge = ($ta['status']=='Present') ? 'bg-success' : (($ta['status']=='Absent') ? 'bg-danger' : 'bg-warning text-dark');
                    echo "<tr>
                        <td>" . htmlspecialchars($ta['teacher_name']) . "</td>
                        <td>" . htmlspecialchars($ta['att_date']) . "</td>
                        <td><span class='badge $badge'>" . htmlspecialchars($ta['status']) . "</span></td>
                    </tr>";
                } ?>
            </tbody>
        </table>
    </div>

    <!-- Published Datesheet & Recent Notifications -->
    <div class="row g-4 mb-4">
        <div class="col-md-7">
            <div class="card shadow-sm p-4">
                <h5 class="mb-3 text-primary">Published Datesheet</h5>
                <table class="table table-bordered table-sm">
                    <thead class="table-secondary">
                        <tr><th>Exam</th><th>Class</th><th>Subject</th><th>Date</th><th>Timing</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($ds = mysqli_fetch_assoc($datesheet_list)) {
                            echo "<tr>
                                <td>" . htmlspecialchars($ds['exam_title']) . "</td>
                                <td>" . htmlspecialchars($ds['class_name']) . "</td>
                                <td>" . htmlspecialchars($ds['subject']) . "</td>
                                <td>" . htmlspecialchars($ds['exam_date']) . "</td>
                                <td>" . htmlspecialchars($ds['timing']) . "</td>
                            </tr>";
                        } ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="col-md-5">
            <div class="card shadow-sm p-4">
                <h5 class="mb-3 text-primary">Recent Notifications</h5>
                <?php if (mysqli_num_rows($notif_list) == 0) {
                    echo "<p class='text-muted mb-0'>Koi notice nahi ha.</p>";
                } else {
                    while ($n = mysqli_fetch_assoc($notif_list)) {
                        echo "<div class='border-start border-4 border-primary ps-3 mb-2'>
                            <strong>" . htmlspecialchars($n['title']) . "</strong> <span class='badge bg-secondary'>" . htmlspecialchars($n['target_role']) . "</span>
                            <div class='small text-muted'>" . htmlspecialchars($n['message']) . "</div>
                        </div>";
                    }
                } ?>
            </div>
        </div>
    </div>

    <!-- Exam Results Management (Admin Delete Option) -->
    <div class="card shadow-sm p-4">
        <h5 class="mb-3 text-primary">Student Exam Results (Delete Old Marks)</h5>
        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-secondary">
                    <tr>
                        <th>Class</th>
                        <th>Roll</th>
                        <th>Student</th>
                        <th>Exam</th>
                        <th>Subject</th>
                        <th>Marks</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($rs = mysqli_fetch_assoc($results_list)) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($rs['class_name']); ?></td>
                        <td><?php echo htmlspecialchars($rs['roll_no']); ?></td>
                        <td><?php echo htmlspecialchars($rs['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($rs['exam_title']); ?></td>
                        <td><?php echo htmlspecialchars($rs['subject']); ?></td>
                        <td><?php echo (int)$rs['marks_obtained'] . " / " . (int)$rs['total_marks']; ?></td>
                        <td>
                            <a href="?delete_result_id=<?php echo (int)$rs['result_id']; ?>"
                               onclick="return confirm('Ki tusi eh result row delete karna chaahunde ho?')"
                               class="btn btn-sm btn-outline-danger">Delete</a>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>