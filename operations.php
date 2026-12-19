<?php
include 'db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['principal', 'clerk', 'teacher', 'staff'])) {
    header("Location: index.php");
    exit();
}

$classes = ['LKG', 'UKG', '1st', '2nd', '3rd', '4th', '5th', '6th', '7th', '8th', '9th', '10th', '11th', '12th'];
$days    = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
$role    = $_SESSION['role'];
$uid     = (int)$_SESSION['user_id'];
$name    = $_SESSION['full_name'];
$msg     = "";
$error   = "";

// 1. Add Timetable Slot (Principal / Clerk)
if (isset($_POST['add_timetable']) && in_array($role, ['principal', 'clerk'])) {
    $class_name   = $_POST['tt_class'];
    $day_name     = $_POST['day_name'];
    $period_no    = (int)$_POST['period_no'];
    $subject      = trim($_POST['subject']);
    $teacher_name = trim($_POST['teacher_name']);
    $timing       = trim($_POST['timing']);

    $stmt = mysqli_prepare($conn, "INSERT INTO timetable (class_name, day_name, period_no, subject, teacher_name, timing) VALUES (?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "ssisss", $class_name, $day_name, $period_no, $subject, $teacher_name, $timing);
    $msg = mysqli_stmt_execute($stmt) ? "Timetable add ho geya!" : "Timetable error: " . mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
}

// 2. Update Timetable Slot (Principal / Clerk)
if (isset($_POST['update_timetable']) && in_array($role, ['principal', 'clerk'])) {
    $tt_id        = (int)$_POST['tt_id'];
    $class_name   = $_POST['edit_class'];
    $day_name     = $_POST['edit_day'];
    $period_no    = (int)$_POST['edit_period'];
    $subject      = trim($_POST['edit_subject']);
    $teacher_name = trim($_POST['edit_teacher']);
    $timing       = trim($_POST['edit_timing']);

    $stmt = mysqli_prepare($conn, "UPDATE timetable SET class_name = ?, day_name = ?, period_no = ?, subject = ?, teacher_name = ?, timing = ? WHERE tt_id = ?");
    mysqli_stmt_bind_param($stmt, "ssisssi", $class_name, $day_name, $period_no, $subject, $teacher_name, $timing, $tt_id);
    $msg = mysqli_stmt_execute($stmt) ? "Timetable update ho geya!" : "Timetable update error: " . mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
}

// 3. Delete Timetable Slot (Principal / Clerk)
if (isset($_GET['delete_tt_id']) && in_array($role, ['principal', 'clerk'])) {
    $del_tt_id = (int)$_GET['delete_tt_id'];
    $stmt = mysqli_prepare($conn, "DELETE FROM timetable WHERE tt_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $del_tt_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header("Location: operations.php?op_msg=" . urlencode("Timetable slot delete ho geya!"));
    exit();
}

// 4. Apply Leave (Teacher / Staff)
if (isset($_POST['apply_leave'])) {
    $from_date = $_POST['from_date'];
    $to_date   = $_POST['to_date'];
    $reason    = trim($_POST['reason']);

    $stmt = mysqli_prepare($conn, "INSERT INTO leave_requests (user_id, applicant_name, role, from_date, to_date, reason) VALUES (?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "isssss", $uid, $name, $role, $from_date, $to_date, $reason);
    $msg = mysqli_stmt_execute($stmt) ? "Leave request submit ho gayi!" : "Leave error: " . mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
}

// 5. Update Leave Request (Dates / Reason / Status)
if (isset($_POST['update_leave'])) {
    $lid       = (int)$_POST['leave_id'];
    $from_date = $_POST['edit_from_date'];
    $to_date   = $_POST['edit_to_date'];
    $reason    = trim($_POST['edit_reason']);

    if ($role == 'principal' && isset($_POST['edit_status'])) {
        $status = $_POST['edit_status'];
        $stmt = mysqli_prepare($conn, "UPDATE leave_requests SET from_date = ?, to_date = ?, reason = ?, status = ? WHERE leave_id = ?");
        mysqli_stmt_bind_param($stmt, "ssssi", $from_date, $to_date, $reason, $status, $lid);
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE leave_requests SET from_date = ?, to_date = ?, reason = ? WHERE leave_id = ? AND user_id = ?");
        mysqli_stmt_bind_param($stmt, "sssii", $from_date, $to_date, $reason, $lid, $uid);
    }
    $msg = mysqli_stmt_execute($stmt) ? "Leave record update ho geya!" : "Leave update error: " . mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
}

// 6. Delete Leave Request
if (isset($_GET['delete_leave_id'])) {
    $del_lid = (int)$_GET['delete_leave_id'];
    if ($role == 'principal') {
        $stmt = mysqli_prepare($conn, "DELETE FROM leave_requests WHERE leave_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $del_lid);
    } else {
        $stmt = mysqli_prepare($conn, "DELETE FROM leave_requests WHERE leave_id = ? AND user_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $del_lid, $uid);
    }
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header("Location: operations.php?op_msg=" . urlencode("Leave record delete ho geya!"));
    exit();
}

// 7. Approve / Reject Leave (Principal)
if (isset($_GET['leave_action'], $_GET['lid']) && $role == 'principal') {
    $lid = (int)$_GET['lid'];
    $new_status = ($_GET['leave_action'] == 'approve') ? 'Approved' : 'Rejected';
    $stmt = mysqli_prepare($conn, "UPDATE leave_requests SET status = ? WHERE leave_id = ?");
    mysqli_stmt_bind_param($stmt, "si", $new_status, $lid);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header("Location: operations.php");
    exit();
}

// 8. Add Transport Bus (Principal / Clerk / Staff)
if (isset($_POST['add_bus']) && in_array($role, ['principal', 'clerk', 'staff'])) {
    $bus_no       = trim($_POST['bus_no']);
    $route_name   = trim($_POST['route_name']);
    $driver_name  = trim($_POST['driver_name']);
    $driver_phone = trim($_POST['driver_phone']);
    $monthly_fee  = (float)$_POST['monthly_fee'];

    $stmt = mysqli_prepare($conn, "INSERT INTO transport (bus_no, route_name, driver_name, driver_phone, monthly_fee) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "ssssd", $bus_no, $route_name, $driver_name, $driver_phone, $monthly_fee);
    $msg = mysqli_stmt_execute($stmt) ? "Transport route add ho geya!" : "Transport error: " . mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
}

// 9. Update Transport Bus (Principal / Clerk / Staff)
if (isset($_POST['update_bus']) && in_array($role, ['principal', 'clerk', 'staff'])) {
    $bus_id       = (int)$_POST['bus_id'];
    $bus_no       = trim($_POST['edit_bus_no']);
    $route_name   = trim($_POST['edit_route_name']);
    $driver_name  = trim($_POST['edit_driver_name']);
    $driver_phone = trim($_POST['edit_driver_phone']);
    $monthly_fee  = (float)$_POST['edit_monthly_fee'];

    $stmt = mysqli_prepare($conn, "UPDATE transport SET bus_no = ?, route_name = ?, driver_name = ?, driver_phone = ?, monthly_fee = ? WHERE bus_id = ?");
    mysqli_stmt_bind_param($stmt, "ssssdi", $bus_no, $route_name, $driver_name, $driver_phone, $monthly_fee, $bus_id);
    $msg = mysqli_stmt_execute($stmt) ? "Transport record update ho geya!" : "Transport update error: " . mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
}

// 10. Delete Transport Bus (Principal / Clerk / Staff)
if (isset($_GET['delete_bus_id']) && in_array($role, ['principal', 'clerk', 'staff'])) {
    $del_bus_id = (int)$_GET['delete_bus_id'];
    $stmt = mysqli_prepare($conn, "DELETE FROM transport WHERE bus_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $del_bus_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header("Location: operations.php?op_msg=" . urlencode("Transport record delete ho geya!"));
    exit();
}

// 11. Add Inventory Item (Principal / Clerk / Staff)
if (isset($_POST['add_item']) && in_array($role, ['principal', 'clerk', 'staff'])) {
    $item_name = trim($_POST['item_name']);
    $category  = trim($_POST['category']);
    $quantity  = (int)$_POST['quantity'];
    $cond      = $_POST['item_condition'];

    $stmt = mysqli_prepare($conn, "INSERT INTO inventory (item_name, category, quantity, item_condition) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "ssis", $item_name, $category, $quantity, $cond);
    $msg = mysqli_stmt_execute($stmt) ? "Inventory item save ho geya!" : "Inventory error: " . mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
}

// 12. Update Inventory Item (Principal / Clerk / Staff)
if (isset($_POST['update_item']) && in_array($role, ['principal', 'clerk', 'staff'])) {
    $item_id   = (int)$_POST['item_id'];
    $item_name = trim($_POST['edit_item_name']);
    $category  = trim($_POST['edit_category']);
    $quantity  = (int)$_POST['edit_quantity'];
    $cond      = $_POST['edit_condition'];

    $stmt = mysqli_prepare($conn, "UPDATE inventory SET item_name = ?, category = ?, quantity = ?, item_condition = ? WHERE item_id = ?");
    mysqli_stmt_bind_param($stmt, "ssisi", $item_name, $category, $quantity, $cond, $item_id);
    $msg = mysqli_stmt_execute($stmt) ? "Inventory item update ho geya!" : "Inventory update error: " . mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
}

// 13. Delete Inventory Item (Principal / Clerk / Staff)
if (isset($_GET['delete_item_id']) && in_array($role, ['principal', 'clerk', 'staff'])) {
    $del_item_id = (int)$_GET['delete_item_id'];
    $stmt = mysqli_prepare($conn, "DELETE FROM inventory WHERE item_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $del_item_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header("Location: operations.php?op_msg=" . urlencode("Inventory item delete ho geya!"));
    exit();
}

if (isset($_GET['op_msg'])) {
    $msg = $_GET['op_msg'];
}

$tt_list    = mysqli_query($conn, "SELECT * FROM timetable ORDER BY class_name ASC, day_name ASC, period_no ASC");
$leave_list = mysqli_query($conn, "SELECT * FROM leave_requests ORDER BY leave_id DESC");
$bus_list   = mysqli_query($conn, "SELECT * FROM transport ORDER BY bus_id DESC");
$inv_list   = mysqli_query($conn, "SELECT * FROM inventory ORDER BY item_id DESC");

$back_map = [
    'principal' => 'principal_dashboard.php',
    'clerk'     => 'admission_office.php',
    'teacher'   => 'teacher_dashboard.php',
    'staff'     => 'staff_dashboard.php'
];
$back_page      = $back_map[$role] ?? 'index.php';
$can_manage_tt  = in_array($role, ['principal', 'clerk']);
$can_manage_ops = in_array($role, ['principal', 'clerk', 'staff']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>School Operations - Timetable, Leave, Transport & Inventory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark px-4 mb-4">
    <span class="navbar-brand mb-0 h1">School Operations Module</span>
    <div class="d-flex align-items-center gap-2 text-white">
        <span class="me-2"><?php echo htmlspecialchars($name); ?> (<?php echo htmlspecialchars($role); ?>)</span>
        <a href="<?php echo $back_page; ?>" class="btn btn-sm btn-light">Back</a>
        <a href="logout.php" class="btn btn-sm btn-outline-light">Logout</a>
    </div>
</nav>

<div class="container pb-5">
    <?php if ($msg) echo "<div class='alert alert-success'>" . htmlspecialchars($msg) . "</div>"; ?>
    <?php if ($error) echo "<div class='alert alert-danger'>" . htmlspecialchars($error) . "</div>"; ?>

    <!-- Timetable Management -->
    <div class="card shadow-sm p-4 mb-4">
        <h5 class="mb-3 text-primary">Timetable Management (LKG to 12th)</h5>
        <?php if ($can_manage_tt) { ?>
        <form method="POST" class="row g-2 mb-3">
            <div class="col-md-2">
                <select name="tt_class" class="form-select" required>
                    <?php foreach ($classes as $c) echo "<option value='$c'>$c</option>"; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="day_name" class="form-select" required>
                    <?php foreach ($days as $d) echo "<option value='$d'>$d</option>"; ?>
                </select>
            </div>
            <div class="col-md-1">
                <input type="number" name="period_no" class="form-control" placeholder="Per#" min="1" max="10" required>
            </div>
            <div class="col-md-2">
                <input type="text" name="subject" class="form-control" placeholder="Subject" required>
            </div>
            <div class="col-md-2">
                <input type="text" name="teacher_name" class="form-control" placeholder="Teacher Name" required>
            </div>
            <div class="col-md-2">
                <input type="text" name="timing" class="form-control" placeholder="9:00-9:45" required>
            </div>
            <div class="col-md-1">
                <button type="submit" name="add_timetable" class="btn btn-primary w-100">Add</button>
            </div>
        </form>
        <?php } ?>

        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-secondary">
                    <tr>
                        <th>Class</th>
                        <th>Day</th>
                        <th>Period</th>
                        <th>Subject</th>
                        <th>Teacher</th>
                        <th>Timing</th>
                        <?php if ($can_manage_tt) echo "<th>Update / Delete</th>"; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($t = mysqli_fetch_assoc($tt_list)) { ?>
                    <tr>
                        <?php if ($can_manage_tt) { ?>
                        <form method="POST">
                            <input type="hidden" name="tt_id" value="<?php echo (int)$t['tt_id']; ?>">
                            <td style="min-width: 95px;">
                                <select name="edit_class" class="form-select form-select-sm" required>
                                    <?php foreach ($classes as $c) {
                                        $sel = ($t['class_name'] == $c) ? 'selected' : '';
                                        echo "<option value='$c' $sel>$c</option>";
                                    } ?>
                                </select>
                            </td>
                            <td style="min-width: 115px;">
                                <select name="edit_day" class="form-select form-select-sm" required>
                                    <?php foreach ($days as $d) {
                                        $sel = ($t['day_name'] == $d) ? 'selected' : '';
                                        echo "<option value='$d' $sel>$d</option>";
                                    } ?>
                                </select>
                            </td>
                            <td style="width: 75px;">
                                <input type="number" name="edit_period" value="<?php echo (int)$t['period_no']; ?>" min="1" max="10" class="form-control form-control-sm" required>
                            </td>
                            <td style="min-width: 120px;">
                                <input type="text" name="edit_subject" value="<?php echo htmlspecialchars($t['subject']); ?>" class="form-control form-control-sm" required>
                            </td>
                            <td style="min-width: 125px;">
                                <input type="text" name="edit_teacher" value="<?php echo htmlspecialchars($t['teacher_name']); ?>" class="form-control form-control-sm" required>
                            </td>
                            <td style="min-width: 115px;">
                                <input type="text" name="edit_timing" value="<?php echo htmlspecialchars($t['timing']); ?>" class="form-control form-control-sm" required>
                            </td>
                            <td class="text-nowrap">
                                <button type="submit" name="update_timetable" class="btn btn-sm btn-outline-primary">Update</button>
                                <a href="?delete_tt_id=<?php echo (int)$t['tt_id']; ?>"
                                   onclick="return confirm('Ki tusi eh timetable slot delete karna chaahunde ho?')"
                                   class="btn btn-sm btn-outline-danger">Delete</a>
                            </td>
                        </form>
                        <?php } else { ?>
                            <td><span class="badge bg-info text-dark"><?php echo htmlspecialchars($t['class_name']); ?></span></td>
                            <td><?php echo htmlspecialchars($t['day_name']); ?></td>
                            <td>P<?php echo (int)$t['period_no']; ?></td>
                            <td><?php echo htmlspecialchars($t['subject']); ?></td>
                            <td><?php echo htmlspecialchars($t['teacher_name']); ?></td>
                            <td><?php echo htmlspecialchars($t['timing']); ?></td>
                        <?php } ?>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Leave Management -->
    <div class="card shadow-sm p-4 mb-4">
        <h5 class="mb-3 text-success">Leave Management</h5>
        <form method="POST" class="row g-2 mb-3">
            <div class="col-md-2">
                <input type="date" name="from_date" class="form-control" required>
            </div>
            <div class="col-md-2">
                <input type="date" name="to_date" class="form-control" required>
            </div>
            <div class="col-md-6">
                <input type="text" name="reason" class="form-control" placeholder="Leave reason..." required>
            </div>
            <div class="col-md-2">
                <button type="submit" name="apply_leave" class="btn btn-success w-100">Apply Leave</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-secondary">
                    <tr>
                        <th>Applicant</th>
                        <th>Role</th>
                        <th>From</th>
                        <th>To</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Update / Delete</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($lv = mysqli_fetch_assoc($leave_list)) {
                        $badge = ($lv['status']=='Approved') ? 'bg-success' : (($lv['status']=='Rejected') ? 'bg-danger' : 'bg-warning text-dark');
                        $can_edit_this = ($role == 'principal' || (int)$lv['user_id'] === $uid);
                    ?>
                    <tr>
                        <?php if ($can_edit_this) { ?>
                        <form method="POST">
                            <input type="hidden" name="leave_id" value="<?php echo (int)$lv['leave_id']; ?>">
                            <td><?php echo htmlspecialchars($lv['applicant_name']); ?></td>
                            <td><?php echo htmlspecialchars($lv['role']); ?></td>
                            <td style="min-width: 135px;">
                                <input type="date" name="edit_from_date" value="<?php echo htmlspecialchars($lv['from_date']); ?>" class="form-control form-control-sm" required>
                            </td>
                            <td style="min-width: 135px;">
                                <input type="date" name="edit_to_date" value="<?php echo htmlspecialchars($lv['to_date']); ?>" class="form-control form-control-sm" required>
                            </td>
                            <td style="min-width: 160px;">
                                <input type="text" name="edit_reason" value="<?php echo htmlspecialchars($lv['reason']); ?>" class="form-control form-control-sm" required>
                            </td>
                            <td style="min-width: 115px;">
                                <?php if ($role == 'principal') { ?>
                                    <select name="edit_status" class="form-select form-select-sm">
                                        <option value="Pending" <?php if($lv['status']=='Pending') echo 'selected'; ?>>Pending</option>
                                        <option value="Approved" <?php if($lv['status']=='Approved') echo 'selected'; ?>>Approved</option>
                                        <option value="Rejected" <?php if($lv['status']=='Rejected') echo 'selected'; ?>>Rejected</option>
                                    </select>
                                <?php } else { ?>
                                    <span class="badge <?php echo $badge; ?>"><?php echo htmlspecialchars($lv['status']); ?></span>
                                <?php } ?>
                            </td>
                            <td class="text-nowrap">
                                <button type="submit" name="update_leave" class="btn btn-sm btn-outline-primary">Update</button>
                                <?php if ($role == 'principal') { ?>
                                    <a href="?leave_action=approve&lid=<?php echo (int)$lv['leave_id']; ?>" class="btn btn-sm btn-success">Approve</a>
                                    <a href="?leave_action=reject&lid=<?php echo (int)$lv['leave_id']; ?>" class="btn btn-sm btn-warning text-dark">Reject</a>
                                <?php } ?>
                                <a href="?delete_leave_id=<?php echo (int)$lv['leave_id']; ?>"
                                   onclick="return confirm('Ki tusi eh leave record delete karna chaahunde ho?')"
                                   class="btn btn-sm btn-outline-danger">Delete</a>
                            </td>
                        </form>
                        <?php } else { ?>
                            <td><?php echo htmlspecialchars($lv['applicant_name']); ?></td>
                            <td><?php echo htmlspecialchars($lv['role']); ?></td>
                            <td><?php echo htmlspecialchars($lv['from_date']); ?></td>
                            <td><?php echo htmlspecialchars($lv['to_date']); ?></td>
                            <td><?php echo htmlspecialchars($lv['reason']); ?></td>
                            <td><span class="badge <?php echo $badge; ?>"><?php echo htmlspecialchars($lv['status']); ?></span></td>
                            <td><span class="text-muted small">-</span></td>
                        <?php } ?>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Transport & Inventory -->
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card shadow-sm p-4">
                <h5 class="mb-3 text-primary">Transport Management</h5>
                <?php if ($can_manage_ops) { ?>
                <form method="POST" class="row g-2 mb-3">
                    <div class="col-md-4"><input type="text" name="bus_no" class="form-control form-control-sm" placeholder="Bus No" required></div>
                    <div class="col-md-4"><input type="text" name="route_name" class="form-control form-control-sm" placeholder="Route" required></div>
                    <div class="col-md-4"><input type="text" name="driver_name" class="form-control form-control-sm" placeholder="Driver Name" required></div>
                    <div class="col-md-5"><input type="text" name="driver_phone" class="form-control form-control-sm" placeholder="Driver Phone" required></div>
                    <div class="col-md-4"><input type="number" step="0.01" name="monthly_fee" class="form-control form-control-sm" placeholder="Bus Fee ₹" required></div>
                    <div class="col-md-3"><button type="submit" name="add_bus" class="btn btn-sm btn-primary w-100">Add Bus</button></div>
                </form>
                <?php } ?>

                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle">
                        <thead class="table-secondary">
                            <tr>
                                <th>Bus</th>
                                <th>Route</th>
                                <th>Driver</th>
                                <th>Phone</th>
                                <th>Fee</th>
                                <?php if ($can_manage_ops) echo "<th>Action</th>"; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($b = mysqli_fetch_assoc($bus_list)) { ?>
                            <tr>
                                <?php if ($can_manage_ops) { ?>
                                <form method="POST">
                                    <input type="hidden" name="bus_id" value="<?php echo (int)$b['bus_id']; ?>">
                                    <td style="min-width: 85px;"><input type="text" name="edit_bus_no" value="<?php echo htmlspecialchars($b['bus_no']); ?>" class="form-control form-control-sm" required></td>
                                    <td style="min-width: 110px;"><input type="text" name="edit_route_name" value="<?php echo htmlspecialchars($b['route_name']); ?>" class="form-control form-control-sm" required></td>
                                    <td style="min-width: 105px;"><input type="text" name="edit_driver_name" value="<?php echo htmlspecialchars($b['driver_name']); ?>" class="form-control form-control-sm" required></td>
                                    <td style="min-width: 105px;"><input type="text" name="edit_driver_phone" value="<?php echo htmlspecialchars($b['driver_phone']); ?>" class="form-control form-control-sm" required></td>
                                    <td style="min-width: 85px;"><input type="number" step="0.01" name="edit_monthly_fee" value="<?php echo htmlspecialchars($b['monthly_fee']); ?>" class="form-control form-control-sm" required></td>
                                    <td class="text-nowrap">
                                        <button type="submit" name="update_bus" class="btn btn-sm btn-outline-primary">Update</button>
                                        <a href="?delete_bus_id=<?php echo (int)$b['bus_id']; ?>"
                                           onclick="return confirm('Ki tusi eh bus record delete karna chaahunde ho?')"
                                           class="btn btn-sm btn-outline-danger">Delete</a>
                                    </td>
                                </form>
                                <?php } else { ?>
                                    <td><?php echo htmlspecialchars($b['bus_no']); ?></td>
                                    <td><?php echo htmlspecialchars($b['route_name']); ?></td>
                                    <td><?php echo htmlspecialchars($b['driver_name']); ?></td>
                                    <td><?php echo htmlspecialchars($b['driver_phone']); ?></td>
                                    <td>₹<?php echo htmlspecialchars($b['monthly_fee']); ?></td>
                                <?php } ?>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow-sm p-4">
                <h5 class="mb-3 text-primary">Inventory / Assets</h5>
                <?php if ($can_manage_ops) { ?>
                <form method="POST" class="row g-2 mb-3">
                    <div class="col-md-4"><input type="text" name="item_name" class="form-control form-control-sm" placeholder="Item Name" required></div>
                    <div class="col-md-3"><input type="text" name="category" class="form-control form-control-sm" placeholder="Category" required></div>
                    <div class="col-md-2"><input type="number" name="quantity" class="form-control form-control-sm" placeholder="Qty" required></div>
                    <div class="col-md-3">
                        <select name="item_condition" class="form-select form-select-sm">
                            <option>Good</option><option>Needs Repair</option><option>Damaged</option>
                        </select>
                    </div>
                    <div class="col-12"><button type="submit" name="add_item" class="btn btn-sm btn-success">Save Asset</button></div>
                </form>
                <?php } ?>

                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle">
                        <thead class="table-secondary">
                            <tr>
                                <th>Item</th>
                                <th>Category</th>
                                <th>Qty</th>
                                <th>Condition</th>
                                <?php if ($can_manage_ops) echo "<th>Action</th>"; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($it = mysqli_fetch_assoc($inv_list)) { ?>
                            <tr>
                                <?php if ($can_manage_ops) { ?>
                                <form method="POST">
                                    <input type="hidden" name="item_id" value="<?php echo (int)$it['item_id']; ?>">
                                    <td style="min-width: 110px;"><input type="text" name="edit_item_name" value="<?php echo htmlspecialchars($it['item_name']); ?>" class="form-control form-control-sm" required></td>
                                    <td style="min-width: 100px;"><input type="text" name="edit_category" value="<?php echo htmlspecialchars($it['category']); ?>" class="form-control form-control-sm" required></td>
                                    <td style="width: 75px;"><input type="number" name="edit_quantity" value="<?php echo (int)$it['quantity']; ?>" class="form-control form-control-sm" required></td>
                                    <td style="min-width: 115px;">
                                        <select name="edit_condition" class="form-select form-select-sm">
                                            <option value="Good" <?php if($it['item_condition']=='Good') echo 'selected'; ?>>Good</option>
                                            <option value="Needs Repair" <?php if($it['item_condition']=='Needs Repair') echo 'selected'; ?>>Needs Repair</option>
                                            <option value="Damaged" <?php if($it['item_condition']=='Damaged') echo 'selected'; ?>>Damaged</option>
                                        </select>
                                    </td>
                                    <td class="text-nowrap">
                                        <button type="submit" name="update_item" class="btn btn-sm btn-outline-primary">Update</button>
                                        <a href="?delete_item_id=<?php echo (int)$it['item_id']; ?>"
                                           onclick="return confirm('Ki tusi eh inventory item delete karna chaahunde ho?')"
                                           class="btn btn-sm btn-outline-danger">Delete</a>
                                    </td>
                                </form>
                                <?php } else { ?>
                                    <td><?php echo htmlspecialchars($it['item_name']); ?></td>
                                    <td><?php echo htmlspecialchars($it['category']); ?></td>
                                    <td><?php echo (int)$it['quantity']; ?></td>
                                    <td><?php echo htmlspecialchars($it['item_condition']); ?></td>
                                <?php } ?>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>