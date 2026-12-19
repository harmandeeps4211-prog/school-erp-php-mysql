<?php
include 'db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['principal', 'clerk'])) {
    header("Location: index.php");
    exit();
}

$classes = ['LKG', 'UKG', '1st', '2nd', '3rd', '4th', '5th', '6th', '7th', '8th', '9th', '10th', '11th', '12th'];

$msg = "";
$error = "";

// 1. Add New Student (With Father Name, Mother Name, Aadhaar No & Address)
if (isset($_POST['add_student'])) {
    $full_name    = trim($_POST['full_name']);
    $username     = trim($_POST['username']);
    $password     = $_POST['password'];
    $roll_no      = trim($_POST['roll_no']);
    $class_name   = $_POST['class_name'];
    $father_name  = trim($_POST['father_name']);
    $mother_name  = trim($_POST['mother_name']);
    $aadhaar_no   = trim($_POST['aadhaar_no']);
    $parent_phone = trim($_POST['parent_phone']);
    $address      = trim($_POST['address']);

    $u_stmt = mysqli_prepare($conn, "INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, 'student')");
    mysqli_stmt_bind_param($u_stmt, "sss", $username, $password, $full_name);

    if (mysqli_stmt_execute($u_stmt)) {
        $uid = mysqli_insert_id($conn);
        mysqli_stmt_close($u_stmt);

        $s_stmt = mysqli_prepare($conn, "INSERT INTO students (user_id, roll_no, class_name, father_name, mother_name, aadhaar_no, parent_phone, address, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Active')");
        mysqli_stmt_bind_param($s_stmt, "isssssss", $uid, $roll_no, $class_name, $father_name, $mother_name, $aadhaar_no, $parent_phone, $address);

        if (mysqli_stmt_execute($s_stmt)) {
            $msg = "Nava Student ($class_name) add ho geya! Login: $username / $password";
        } else {
            $error = "Student detail error: " . mysqli_stmt_error($s_stmt);
        }
        mysqli_stmt_close($s_stmt);
    } else {
        $error = "User error (shayad username pehlan ton ha): " . mysqli_stmt_error($u_stmt);
        mysqli_stmt_close($u_stmt);
    }
}

// 2. Update Student Profile Details (Father, Mother, Aadhaar, Phone, Address)
if (isset($_POST['update_student_details'])) {
    $sid          = (int)$_POST['student_id'];
    $father_name  = trim($_POST['edit_father']);
    $mother_name  = trim($_POST['edit_mother']);
    $aadhaar_no   = trim($_POST['edit_aadhaar']);
    $parent_phone = trim($_POST['edit_phone']);
    $address      = trim($_POST['edit_address']);

    $up_stmt = mysqli_prepare($conn, "UPDATE students SET father_name = ?, mother_name = ?, aadhaar_no = ?, parent_phone = ?, address = ? WHERE student_id = ?");
    mysqli_stmt_bind_param($up_stmt, "sssssi", $father_name, $mother_name, $aadhaar_no, $parent_phone, $address, $sid);
    if (mysqli_stmt_execute($up_stmt)) {
        $msg = "Student di profile details update ho gayiyan!";
    } else {
        $error = "Update error: " . mysqli_stmt_error($up_stmt);
    }
    mysqli_stmt_close($up_stmt);
}

// 3. Detain Student
if (isset($_GET['detain_id'])) {
    $sid = (int)$_GET['detain_id'];
    $d_stmt = mysqli_prepare($conn, "UPDATE students SET status='Detained' WHERE student_id = ?");
    mysqli_stmt_bind_param($d_stmt, "i", $sid);
    mysqli_stmt_execute($d_stmt);
    mysqli_stmt_close($d_stmt);
    $msg = "Student nu Detain (Hold) kar ditta geya ha!";
}

// 4. Re-Add / Re-Admit Student (Active + Class/Roll Update)
if (isset($_POST['readmit_student'])) {
    $sid       = (int)$_POST['student_id'];
    $new_class = $_POST['new_class'];
    $new_roll  = trim($_POST['new_roll']);

    $r_stmt = mysqli_prepare($conn, "UPDATE students SET status='Active', class_name = ?, roll_no = ? WHERE student_id = ?");
    mysqli_stmt_bind_param($r_stmt, "ssi", $new_class, $new_roll, $sid);

    if (mysqli_stmt_execute($r_stmt)) {
        $msg = "Student dubara Active ho geya ($new_class, Roll $new_roll)!";
    } else {
        $error = "Re-admit error: " . mysqli_stmt_error($r_stmt);
    }
    mysqli_stmt_close($r_stmt);
}

// 5. Delete Student Permanently
if (isset($_GET['delete_student_id'])) {
    $del_sid = (int)$_GET['delete_student_id'];

    $find_s = mysqli_prepare($conn, "SELECT user_id FROM students WHERE student_id = ? LIMIT 1");
    mysqli_stmt_bind_param($find_s, "i", $del_sid);
    mysqli_stmt_execute($find_s);
    $s_row = mysqli_fetch_assoc(mysqli_stmt_get_result($find_s));
    mysqli_stmt_close($find_s);

    $del_s = mysqli_prepare($conn, "DELETE FROM students WHERE student_id = ?");
    mysqli_stmt_bind_param($del_s, "i", $del_sid);
    mysqli_stmt_execute($del_s);
    mysqli_stmt_close($del_s);

    if ($s_row && !empty($s_row['user_id'])) {
        $s_uid = (int)$s_row['user_id'];
        $del_u = mysqli_prepare($conn, "DELETE FROM users WHERE user_id = ? AND role = 'student'");
        mysqli_stmt_bind_param($del_u, "i", $s_uid);
        mysqli_stmt_execute($del_u);
        mysqli_stmt_close($del_u);
    }

    $msg = "Student record delete ho geya ha!";
}

// 6. Add Teacher
if (isset($_POST['add_teacher'])) {
    $full_name      = trim($_POST['teacher_name']);
    $username       = trim($_POST['teacher_username']);
    $password       = $_POST['teacher_password'];
    $subject        = trim($_POST['subject']);
    $qualification  = trim($_POST['qualification']);
    $assigned_class = $_POST['assigned_class'];
    $phone          = trim($_POST['teacher_phone']);

    $u_stmt = mysqli_prepare($conn, "INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, 'teacher')");
    mysqli_stmt_bind_param($u_stmt, "sss", $username, $password, $full_name);

    if (mysqli_stmt_execute($u_stmt)) {
        $uid = mysqli_insert_id($conn);
        mysqli_stmt_close($u_stmt);

        $t_stmt = mysqli_prepare($conn, "INSERT INTO teachers (user_id, subject, qualification, assigned_class, phone) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($t_stmt, "issss", $uid, $subject, $qualification, $assigned_class, $phone);

        if (mysqli_stmt_execute($t_stmt)) {
            $msg = "Teacher ($assigned_class - $subject) add ho geya! Login: $username / $password";
        } else {
            $error = "Teacher detail error: " . mysqli_stmt_error($t_stmt);
        }
        mysqli_stmt_close($t_stmt);
    } else {
        $error = "Teacher login error: " . mysqli_stmt_error($u_stmt);
        mysqli_stmt_close($u_stmt);
    }
}

// 7. Update Teacher Class
if (isset($_POST['update_teacher_class'])) {
    $tid       = (int)$_POST['teacher_id'];
    $new_class = $_POST['new_teacher_class'];
    $ut_stmt = mysqli_prepare($conn, "UPDATE teachers SET assigned_class = ? WHERE teacher_id = ?");
    mysqli_stmt_bind_param($ut_stmt, "si", $new_class, $tid);
    mysqli_stmt_execute($ut_stmt);
    mysqli_stmt_close($ut_stmt);
    $msg = "Teacher di class update ho gayi ($new_class)!";
}

// 8. Remove Teacher
if (isset($_GET['remove_teacher_id'])) {
    $tid = (int)$_GET['remove_teacher_id'];

    $find_stmt = mysqli_prepare($conn, "SELECT user_id FROM teachers WHERE teacher_id = ? LIMIT 1");
    mysqli_stmt_bind_param($find_stmt, "i", $tid);
    mysqli_stmt_execute($find_stmt);
    $t_row = mysqli_fetch_assoc(mysqli_stmt_get_result($find_stmt));
    mysqli_stmt_close($find_stmt);

    $del_t = mysqli_prepare($conn, "DELETE FROM teachers WHERE teacher_id = ?");
    mysqli_stmt_bind_param($del_t, "i", $tid);
    mysqli_stmt_execute($del_t);
    mysqli_stmt_close($del_t);

    if ($t_row && !empty($t_row['user_id'])) {
        $t_uid = (int)$t_row['user_id'];
        $del_u = mysqli_prepare($conn, "DELETE FROM users WHERE user_id = ? AND role = 'teacher'");
        mysqli_stmt_bind_param($del_u, "i", $t_uid);
        mysqli_stmt_execute($del_u);
        mysqli_stmt_close($del_u);
    }

    $msg = "Teacher record remove ho geya ha!";
}

// Filters
$filter_class  = isset($_GET['filter_class']) ? $_GET['filter_class'] : 'ALL';
$filter_status = isset($_GET['filter_status']) ? $_GET['filter_status'] : 'ALL';

$where = [];
$params = [];
$types = "";

if ($filter_class != '' && $filter_class != 'ALL') {
    $where[] = "s.class_name = ?";
    $params[] = $filter_class;
    $types .= "s";
}
if ($filter_status != '' && $filter_status != 'ALL') {
    $where[] = "s.status = ?";
    $params[] = $filter_status;
    $types .= "s";
}
$where_sql = count($where) > 0 ? "WHERE " . implode(" AND ", $where) : "";

$stu_query = "SELECT s.*, u.full_name, u.username
              FROM students s JOIN users u ON s.user_id = u.user_id
              $where_sql
              ORDER BY s.status ASC, s.class_name ASC, s.roll_no ASC";

if (count($params) > 0) {
    $f_stmt = mysqli_prepare($conn, $stu_query);
    mysqli_stmt_bind_param($f_stmt, $types, ...$params);
    mysqli_stmt_execute($f_stmt);
    $students_list = mysqli_stmt_get_result($f_stmt);
} else {
    $students_list = mysqli_query($conn, $stu_query);
}

$teachers_list = mysqli_query($conn, "SELECT t.*, u.full_name, u.username
                                     FROM teachers t JOIN users u ON t.user_id = u.user_id
                                     ORDER BY t.assigned_class ASC, u.full_name ASC");

$active_count   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM students WHERE status='Active'"))['c'];
$detained_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM students WHERE status='Detained'"))['c'];
$teacher_count  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM teachers"))['c'];

$back_page = ($_SESSION['role'] == 'principal') ? 'principal_dashboard.php' : 'logout.php';
$back_text = ($_SESSION['role'] == 'principal') ? 'Back to Principal' : 'Logout';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admission & Admin Office - School ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark px-4 mb-4">
    <span class="navbar-brand mb-0 h1">Admission & Admin Office (Student & Teacher Records)</span>
    <div class="d-flex flex-wrap align-items-center gap-2 text-white">
        <span class="me-2"><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
        <a href="operations.php" class="btn btn-sm btn-warning text-dark fw-semibold">Operations (Timetable)</a>
        <a href="subjects.php" class="btn btn-sm btn-info text-dark fw-semibold">Subjects</a>
        <a href="<?php echo $back_page; ?>" class="btn btn-sm btn-light"><?php echo $back_text; ?></a>
        <?php if ($_SESSION['role'] == 'principal') { ?>
            <a href="logout.php" class="btn btn-sm btn-outline-light">Logout</a>
        <?php } ?>
    </div>
</nav>

<div class="container-fluid px-4 pb-5">
    <?php if ($msg) echo "<div class='alert alert-success'>" . htmlspecialchars($msg) . "</div>"; ?>
    <?php if ($error) echo "<div class='alert alert-danger'>" . htmlspecialchars($error) . "</div>"; ?>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4 text-center">
        <div class="col-md-4">
            <div class="card shadow-sm p-3">
                <h6 class="text-muted">Active Students</h6>
                <h3 class="text-success"><?php echo $active_count; ?></h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm p-3">
                <h6 class="text-muted">Detained Students</h6>
                <h3 class="text-danger"><?php echo $detained_count; ?></h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm p-3">
                <h6 class="text-muted">Total Teachers</h6>
                <h3 class="text-primary"><?php echo $teacher_count; ?></h3>
            </div>
        </div>
    </div>

    <!-- Add Student & Add Teacher Forms -->
    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="card shadow-sm p-4 h-100">
                <h5 class="mb-3 text-primary">Add New Student (LKG to 12th)</h5>
                <form method="POST" class="row g-2">
                    <div class="col-md-6">
                        <input type="text" name="full_name" class="form-control" placeholder="Student Full Name" required>
                    </div>
                    <div class="col-md-3">
                        <select name="class_name" class="form-select" required>
                            <option value="">Class</option>
                            <?php foreach ($classes as $c) {
                                echo "<option value='$c'>$c</option>";
                            } ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <input type="text" name="roll_no" class="form-control" placeholder="Roll No" required>
                    </div>

                    <div class="col-md-4">
                        <input type="text" name="father_name" class="form-control" placeholder="Father's Name" required>
                    </div>
                    <div class="col-md-4">
                        <input type="text" name="mother_name" class="form-control" placeholder="Mother's Name" required>
                    </div>
                    <div class="col-md-4">
                        <input type="text" name="aadhaar_no" maxlength="14" class="form-control" placeholder="Aadhaar Card No (12 digits)" required>
                    </div>

                    <div class="col-md-4">
                        <input type="text" name="username" class="form-control" placeholder="Login Username" required>
                    </div>
                    <div class="col-md-4">
                        <input type="text" name="password" class="form-control" placeholder="Login Password" required>
                    </div>
                    <div class="col-md-4">
                        <input type="text" name="parent_phone" class="form-control" placeholder="Parent Phone">
                    </div>

                    <div class="col-12">
                        <input type="text" name="address" class="form-control" placeholder="Full Home Address (House No, Street, City/Village)" required>
                    </div>

                    <div class="col-12 mt-2">
                        <button type="submit" name="add_student" class="btn btn-primary">Add Student</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card shadow-sm p-4 h-100">
                <h5 class="mb-3 text-success">Add Teacher & Assign Class (LKG to 12th)</h5>
                <form method="POST" class="row g-2">
                    <div class="col-md-6">
                        <input type="text" name="teacher_name" class="form-control" placeholder="Teacher Full Name" required>
                    </div>
                    <div class="col-md-3">
                        <select name="assigned_class" class="form-select" required>
                            <option value="">Class</option>
                            <?php foreach ($classes as $c) {
                                echo "<option value='$c'>$c</option>";
                            } ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <input type="text" name="subject" class="form-control" placeholder="Subject" required>
                    </div>
                    <div class="col-md-6">
                        <input type="text" name="qualification" class="form-control" placeholder="Qualification (e.g. B.Ed, MCA)" required>
                    </div>
                    <div class="col-md-6">
                        <input type="text" name="teacher_phone" class="form-control" placeholder="Phone No">
                    </div>
                    <div class="col-md-6">
                        <input type="text" name="teacher_username" class="form-control" placeholder="Login Username" required>
                    </div>
                    <div class="col-md-6">
                        <input type="text" name="teacher_password" class="form-control" placeholder="Login Password" required>
                    </div>
                    <div class="col-12 mt-2">
                        <button type="submit" name="add_teacher" class="btn btn-success">Add Teacher</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Manage Students: View / Edit Profile Details, Detain, Re-Add & Delete -->
    <div class="card shadow-sm p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <h5 class="mb-0 text-primary">Manage Students (Profile Details, Detain, Re-Add & Delete)</h5>
            <form method="GET" class="d-flex gap-2">
                <select name="filter_class" class="form-select form-select-sm" style="width: 130px;">
                    <option value="ALL">All Classes</option>
                    <?php foreach ($classes as $c) {
                        $sel = ($filter_class == $c) ? 'selected' : '';
                        echo "<option value='$c' $sel>$c</option>";
                    } ?>
                </select>
                <select name="filter_status" class="form-select form-select-sm" style="width: 130px;">
                    <option value="ALL" <?php if($filter_status=='ALL') echo 'selected'; ?>>All Status</option>
                    <option value="Active" <?php if($filter_status=='Active') echo 'selected'; ?>>Active Only</option>
                    <option value="Detained" <?php if($filter_status=='Detained') echo 'selected'; ?>>Detained Only</option>
                </select>
                <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-secondary">
                    <tr>
                        <th>Class / Roll</th>
                        <th>Student & Login</th>
                        <th>Father Name</th>
                        <th>Mother Name</th>
                        <th>Aadhaar No</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th>Save Details</th>
                        <th>Status & Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($st = mysqli_fetch_assoc($students_list)) { ?>
                    <tr>
                        <td>
                            <span class="badge bg-info text-dark"><?php echo htmlspecialchars($st['class_name']); ?></span><br>
                            <small class="fw-semibold">Roll: <?php echo htmlspecialchars($st['roll_no']); ?></small>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($st['full_name']); ?></strong><br>
                            <small class="text-muted">User: <?php echo htmlspecialchars($st['username']); ?></small>
                        </td>
                        <form method="POST">
                            <input type="hidden" name="student_id" value="<?php echo (int)$st['student_id']; ?>">
                            <td style="min-width: 120px;">
                                <input type="text" name="edit_father" value="<?php echo htmlspecialchars($st['father_name'] ?? ''); ?>" class="form-control form-control-sm" placeholder="Father Name">
                            </td>
                            <td style="min-width: 120px;">
                                <input type="text" name="edit_mother" value="<?php echo htmlspecialchars($st['mother_name'] ?? ''); ?>" class="form-control form-control-sm" placeholder="Mother Name">
                            </td>
                            <td style="min-width: 130px;">
                                <input type="text" name="edit_aadhaar" value="<?php echo htmlspecialchars($st['aadhaar_no'] ?? ''); ?>" maxlength="14" class="form-control form-control-sm" placeholder="Aadhaar No">
                            </td>
                            <td style="min-width: 110px;">
                                <input type="text" name="edit_phone" value="<?php echo htmlspecialchars($st['parent_phone'] ?? ''); ?>" class="form-control form-control-sm" placeholder="Phone">
                            </td>
                            <td style="min-width: 160px;">
                                <input type="text" name="edit_address" value="<?php echo htmlspecialchars($st['address'] ?? ''); ?>" class="form-control form-control-sm" placeholder="Address">
                            </td>
                            <td>
                                <button type="submit" name="update_student_details" class="btn btn-sm btn-outline-primary">Save</button>
                            </td>
                        </form>
                        <td class="text-nowrap">
                            <span class="badge <?php echo ($st['status']=='Active') ? 'bg-success' : 'bg-danger'; ?> mb-1">
                                <?php echo $st['status']; ?>
                            </span><br>
                            <?php if ($st['status'] == 'Active') { ?>
                                <a href="?detain_id=<?php echo (int)$st['student_id']; ?>"
                                   onclick="return confirm('Ki tusi is student nu Detain karna chaahunde ho?')"
                                   class="btn btn-sm btn-outline-warning text-dark">Detain</a>
                            <?php } else { ?>
                                <form method="POST" class="d-inline-flex flex-wrap gap-1 align-items-center mb-1">
                                    <input type="hidden" name="student_id" value="<?php echo (int)$st['student_id']; ?>">
                                    <select name="new_class" class="form-select form-select-sm" style="width: 80px;" required>
                                        <?php foreach ($classes as $c) {
                                            $sel = ($st['class_name'] == $c) ? 'selected' : '';
                                            echo "<option value='$c' $sel>$c</option>";
                                        } ?>
                                    </select>
                                    <input type="text" name="new_roll" value="<?php echo htmlspecialchars($st['roll_no']); ?>" class="form-control form-control-sm" style="width: 65px;" required>
                                    <button type="submit" name="readmit_student" class="btn btn-sm btn-success">Re-Add</button>
                                </form>
                            <?php } ?>
                            <a href="?delete_student_id=<?php echo (int)$st['student_id']; ?>"
                               onclick="return confirm('Ki tusi is student nu permanently delete karna chaahunde ho?')"
                               class="btn btn-sm btn-outline-danger">Delete</a>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Manage Teachers & Class Assignment -->
    <div class="card shadow-sm p-4">
        <h5 class="mb-3 text-success">Teachers & Assigned Classes (LKG to 12th)</h5>
        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-secondary">
                    <tr>
                        <th>Teacher Name</th>
                        <th>Qualification</th>
                        <th>Subject</th>
                        <th>Phone</th>
                        <th>Username</th>
                        <th>Current Class</th>
                        <th>Change Class</th>
                        <th>Remove</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($tc = mysqli_fetch_assoc($teachers_list)) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($tc['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($tc['qualification']); ?></td>
                        <td><?php echo htmlspecialchars($tc['subject']); ?></td>
                        <td><?php echo htmlspecialchars($tc['phone']); ?></td>
                        <td><?php echo htmlspecialchars($tc['username']); ?></td>
                        <td><span class="badge bg-success"><?php echo htmlspecialchars($tc['assigned_class']); ?></span></td>
                        <td>
                            <form method="POST" class="d-inline-flex gap-1">
                                <input type="hidden" name="teacher_id" value="<?php echo (int)$tc['teacher_id']; ?>">
                                <select name="new_teacher_class" class="form-select form-select-sm" style="width: 100px;">
                                    <?php foreach ($classes as $c) {
                                        $sel = ($tc['assigned_class'] == $c) ? 'selected' : '';
                                        echo "<option value='$c' $sel>$c</option>";
                                    } ?>
                                </select>
                                <button type="submit" name="update_teacher_class" class="btn btn-sm btn-outline-success">Update</button>
                            </form>
                        </td>
                        <td>
                            <a href="?remove_teacher_id=<?php echo (int)$tc['teacher_id']; ?>"
                               onclick="return confirm('Ki tusi is teacher nu remove karna chaahunde ho?')"
                               class="btn btn-sm btn-outline-danger">Remove</a>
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