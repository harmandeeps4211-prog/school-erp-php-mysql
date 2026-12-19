<?php
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher') {
    header("Location: index.php");
    exit();
}

$classes = ['LKG', 'UKG', '1st', '2nd', '3rd', '4th', '5th', '6th', '7th', '8th', '9th', '10th', '11th', '12th'];
$uid = (int)$_SESSION['user_id'];
$name = $_SESSION['full_name'];

$t_stmt = mysqli_prepare($conn, "SELECT * FROM teachers WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($t_stmt, "i", $uid);
mysqli_stmt_execute($t_stmt);
$teacher = mysqli_fetch_assoc(mysqli_stmt_get_result($t_stmt));
mysqli_stmt_close($t_stmt);

$msg = "";
$error = "";

// 1. Mark Attendance
if (isset($_POST['save_attendance'])) {
    $sid    = (int)$_POST['att_student_id'];
    $date   = $_POST['att_date'];
    $status = $_POST['att_status'];

    $a_stmt = mysqli_prepare($conn, "INSERT INTO attendance (student_id, att_date, status, marked_by) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($a_stmt, "issi", $sid, $date, $status, $uid);
    if (mysqli_stmt_execute($a_stmt)) {
        $msg = "Attendance save ho gayi!";
    } else {
        $error = "Attendance error: " . mysqli_stmt_error($a_stmt);
    }
    mysqli_stmt_close($a_stmt);
}

// 2. Enter Exam Result (e.g. Final Exam)
if (isset($_POST['save_result'])) {
    $sid      = (int)$_POST['res_student_id'];
    $exam     = trim($_POST['exam_title']);
    $subject  = trim($_POST['subject']);
    $obtained = (int)$_POST['marks_obtained'];
    $total    = (int)$_POST['total_marks'];

    $r_stmt = mysqli_prepare($conn, "INSERT INTO results (student_id, exam_title, subject, marks_obtained, total_marks) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($r_stmt, "issii", $sid, $exam, $subject, $obtained, $total);
    if (mysqli_stmt_execute($r_stmt)) {
        $msg = "Result ($exam - $subject) save ho geya!";
    } else {
        $error = "Result error: " . mysqli_stmt_error($r_stmt);
    }
    mysqli_stmt_close($r_stmt);
}

// 3. Delete Result Row (Teacher)
if (isset($_GET['delete_result_id'])) {
    $del_rid = (int)$_GET['delete_result_id'];
    $del_stmt = mysqli_prepare($conn, "DELETE FROM results WHERE result_id = ?");
    mysqli_stmt_bind_param($del_stmt, "i", $del_rid);
    if (mysqli_stmt_execute($del_stmt)) {
        $msg = "Result row delete ho gayi!";
    } else {
        $error = "Delete error: " . mysqli_stmt_error($del_stmt);
    }
    mysqli_stmt_close($del_stmt);
}

$filter_class = isset($_GET['class_filter']) ? $_GET['class_filter'] : ($teacher && !empty($teacher['assigned_class']) ? $teacher['assigned_class'] : 'ALL');

if ($filter_class != '' && $filter_class != 'ALL') {
    $s_stmt = mysqli_prepare($conn, "SELECT s.*, u.full_name FROM students s JOIN users u ON s.user_id = u.user_id WHERE s.status='Active' AND s.class_name = ? ORDER BY s.roll_no ASC");
    mysqli_stmt_bind_param($s_stmt, "s", $filter_class);
    mysqli_stmt_execute($s_stmt);
    $students_q = mysqli_stmt_get_result($s_stmt);
} else {
    $students_q = mysqli_query($conn, "SELECT s.*, u.full_name FROM students s JOIN users u ON s.user_id = u.user_id WHERE s.status='Active' ORDER BY s.class_name ASC, s.roll_no ASC");
}

$all_students = [];
while ($row = mysqli_fetch_assoc($students_q)) {
    $all_students[] = $row;
}

$notifs = mysqli_query($conn, "SELECT * FROM notifications WHERE target_role IN ('all', 'teacher') ORDER BY created_at DESC");

$recent_results = mysqli_query($conn, "SELECT r.*, s.class_name, s.roll_no, u.full_name
                                      FROM results r
                                      JOIN students s ON r.student_id = s.student_id
                                      JOIN users u ON s.user_id = u.user_id
                                      ORDER BY r.result_id DESC LIMIT 25");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Teacher Dashboard - School ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-success px-4 mb-4">
    <span class="navbar-brand mb-0 h1">Teacher Dashboard (LKG to 12th)</span>
    <div class="d-flex flex-wrap align-items-center gap-2 text-white">
        <span class="me-2">Welcome, <?php echo htmlspecialchars($name); ?></span>
        <a href="subjects.php" class="btn btn-sm btn-light text-dark fw-semibold">Subjects</a>
        <a href="operations.php" class="btn btn-sm btn-warning text-dark fw-semibold">Operations</a>
        <a href="logout.php" class="btn btn-sm btn-outline-light">Logout</a>
    </div>
</nav>

<div class="container pb-5">
    <?php if ($msg) echo "<div class='alert alert-success'>" . htmlspecialchars($msg) . "</div>"; ?>
    <?php if ($error) echo "<div class='alert alert-danger'>" . htmlspecialchars($error) . "</div>"; ?>

    <?php if ($teacher) { ?>
    <div class="alert alert-info py-2">
        <strong>Subject:</strong> <?php echo htmlspecialchars($teacher['subject']); ?> |
        <strong>Assigned Class:</strong> <?php echo htmlspecialchars($teacher['assigned_class']); ?>
    </div>
    <?php } ?>

    <!-- Class Filter -->
    <div class="card shadow-sm p-3 mb-4">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-4">
                <label class="form-label mb-0 fw-semibold">Filter Students by Class (LKG to 12th)</label>
            </div>
            <div class="col-md-4">
                <select name="class_filter" class="form-select">
                    <option value="ALL" <?php if($filter_class=='ALL') echo 'selected'; ?>>All Classes</option>
                    <?php foreach ($classes as $c) {
                        $sel = ($filter_class == $c) ? 'selected' : '';
                        echo "<option value='$c' $sel>$c</option>";
                    } ?>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-success">Apply Filter</button>
            </div>
        </form>
    </div>

    <!-- Attendance & Exam Result Forms -->
    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm p-4 h-100">
                <h5 class="mb-3 text-success">Mark Attendance</h5>
                <form method="POST" class="row g-2">
                    <div class="col-12">
                        <select name="att_student_id" class="form-select" required>
                            <option value="">-- Select Student --</option>
                            <?php foreach ($all_students as $st) {
                                echo "<option value='{$st['student_id']}'>" . htmlspecialchars($st['class_name']) . " | Roll " . htmlspecialchars($st['roll_no']) . " - " . htmlspecialchars($st['full_name']) . "</option>";
                            } ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <input type="date" name="att_date" value="<?php echo date('Y-m-d'); ?>" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <select name="att_status" class="form-select">
                            <option value="Present">Present</option>
                            <option value="Absent">Absent</option>
                        </select>
                    </div>
                    <div class="col-12 mt-2">
                        <button type="submit" name="save_attendance" class="btn btn-success">Save Attendance</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm p-4 h-100">
                <h5 class="mb-3 text-success">Enter Exam Result (e.g. Final Exam)</h5>
                <form method="POST" class="row g-2">
                    <div class="col-12">
                        <select name="res_student_id" class="form-select" required>
                            <option value="">-- Select Student --</option>
                            <?php foreach ($all_students as $st) {
                                echo "<option value='{$st['student_id']}'>" . htmlspecialchars($st['class_name']) . " | Roll " . htmlspecialchars($st['roll_no']) . " - " . htmlspecialchars($st['full_name']) . "</option>";
                            } ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <input type="text" name="exam_title" class="form-control" placeholder="Exam (e.g. Final Exam)" required>
                    </div>
                    <div class="col-md-6">
                        <input type="text" name="subject" class="form-control" placeholder="Subject (e.g. English)" required>
                    </div>
                    <div class="col-md-6">
                        <input type="number" name="marks_obtained" class="form-control" placeholder="Marks Obtained" required>
                    </div>
                    <div class="col-md-6">
                        <input type="number" name="total_marks" class="form-control" placeholder="Total Marks (e.g. 100)" required>
                    </div>
                    <div class="col-12 mt-2">
                        <button type="submit" name="save_result" class="btn btn-primary">Save Result</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Recent Results (With Delete Button) -->
    <div class="card shadow-sm p-4 mb-4">
        <h5 class="mb-3 text-success">Manage Entered Results (Delete Old / Add Final)</h5>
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
                    <?php while ($rr = mysqli_fetch_assoc($recent_results)) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($rr['class_name']); ?></td>
                        <td><?php echo htmlspecialchars($rr['roll_no']); ?></td>
                        <td><?php echo htmlspecialchars($rr['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($rr['exam_title']); ?></td>
                        <td><?php echo htmlspecialchars($rr['subject']); ?></td>
                        <td><?php echo (int)$rr['marks_obtained'] . " / " . (int)$rr['total_marks']; ?></td>
                        <td>
                            <a href="?delete_result_id=<?php echo (int)$rr['result_id']; ?>&class_filter=<?php echo urlencode($filter_class); ?>"
                               onclick="return confirm('Ki tusi eh result row delete karna chaahunde ho?')"
                               class="btn btn-sm btn-outline-danger">Delete</a>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Notifications -->
    <div class="card shadow-sm p-4">
        <h5 class="mb-3 text-success">Notifications</h5>
        <?php if (mysqli_num_rows($notifs) == 0) {
            echo "<p class='text-muted mb-0'>Koi notice nahi ha.</p>";
        } else {
            while ($n = mysqli_fetch_assoc($notifs)) {
                echo "<div class='border-start border-4 border-success ps-3 mb-2'>
                    <strong>" . htmlspecialchars($n['title']) . "</strong>: " . htmlspecialchars($n['message']) . "
                </div>";
            }
        } ?>
    </div>
</div>
</body>
</html>