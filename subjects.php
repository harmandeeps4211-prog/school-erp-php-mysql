<?php
include 'db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['principal', 'clerk', 'teacher'])) {
    header("Location: index.php");
    exit();
}

$classes = ['LKG', 'UKG', '1st', '2nd', '3rd', '4th', '5th', '6th', '7th', '8th', '9th', '10th', '11th', '12th'];
$role = $_SESSION['role'];
$msg = "";
$error = "";

// 1. Add Subject (Principal / Clerk)
if (isset($_POST['add_subject']) && in_array($role, ['principal', 'clerk'])) {
    $class_name   = $_POST['class_name'];
    $subject_name = trim($_POST['subject_name']);
    $subject_code = trim($_POST['subject_code']);

    if ($subject_name == '') {
        $error = "Subject da naam likhna zaroori ha!";
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO subjects (class_name, subject_name, subject_code) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sss", $class_name, $subject_name, $subject_code);
        if (mysqli_stmt_execute($stmt)) {
            $msg = "Subject ($class_name - $subject_name) add ho geya!";
        } else {
            $error = "Subject add error: " . mysqli_stmt_error($stmt);
        }
        mysqli_stmt_close($stmt);
    }
}

// 2. Delete Subject (Principal / Clerk)
if (isset($_GET['delete_id']) && in_array($role, ['principal', 'clerk'])) {
    $del_id = (int)$_GET['delete_id'];
    $stmt = mysqli_prepare($conn, "DELETE FROM subjects WHERE subject_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $del_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header("Location: subjects.php");
    exit();
}

// Filter by class
$filter_class = isset($_GET['filter_class']) ? $_GET['filter_class'] : 'ALL';
if ($filter_class != '' && $filter_class != 'ALL') {
    $stmt = mysqli_prepare($conn, "SELECT * FROM subjects WHERE class_name = ? ORDER BY class_name ASC, subject_name ASC");
    mysqli_stmt_bind_param($stmt, "s", $filter_class);
    mysqli_stmt_execute($stmt);
    $sub_list = mysqli_stmt_get_result($stmt);
} else {
    $sub_list = mysqli_query($conn, "SELECT * FROM subjects ORDER BY class_name ASC, subject_name ASC");
}

$back_map = [
    'principal' => 'principal_dashboard.php',
    'clerk'     => 'admission_office.php',
    'teacher'   => 'teacher_dashboard.php'
];
$back_page = $back_map[$role] ?? 'index.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Subjects Management - School ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-primary px-4 mb-4">
    <span class="navbar-brand mb-0 h1">Subjects Management (LKG to 12th)</span>
    <div class="d-flex align-items-center gap-2 text-white">
        <span class="me-2"><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
        <a href="<?php echo $back_page; ?>" class="btn btn-sm btn-light">Back</a>
        <a href="logout.php" class="btn btn-sm btn-outline-light">Logout</a>
    </div>
</nav>

<div class="container pb-5">
    <?php if ($msg) echo "<div class='alert alert-success'>" . htmlspecialchars($msg) . "</div>"; ?>
    <?php if ($error) echo "<div class='alert alert-danger'>" . htmlspecialchars($error) . "</div>"; ?>

    <?php if (in_array($role, ['principal', 'clerk'])) { ?>
    <div class="card shadow-sm p-4 mb-4">
        <h5 class="mb-3 text-primary">Add New Subject (LKG to 12th)</h5>
        <form method="POST" class="row g-2">
            <div class="col-md-3">
                <select name="class_name" class="form-select" required>
                    <option value="">-- Select Class --</option>
                    <?php foreach ($classes as $c) {
                        echo "<option value='$c'>$c</option>";
                    } ?>
                </select>
            </div>
            <div class="col-md-4">
                <input type="text" name="subject_name" class="form-control" placeholder="Subject Name (e.g. Punjabi, Science)" required>
            </div>
            <div class="col-md-3">
                <input type="text" name="subject_code" class="form-control" placeholder="Subject Code (optional)">
            </div>
            <div class="col-md-2">
                <button type="submit" name="add_subject" class="btn btn-primary w-100">Add Subject</button>
            </div>
        </form>
    </div>
    <?php } ?>

    <div class="card shadow-sm p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <h5 class="mb-0 text-primary">Subjects List</h5>
            <form method="GET" class="d-flex gap-2">
                <select name="filter_class" class="form-select form-select-sm" style="width: 140px;">
                    <option value="ALL" <?php if($filter_class=='ALL') echo 'selected'; ?>>All Classes</option>
                    <?php foreach ($classes as $c) {
                        $sel = ($filter_class == $c) ? 'selected' : '';
                        echo "<option value='$c' $sel>$c</option>";
                    } ?>
                </select>
                <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
            </form>
        </div>

        <table class="table table-bordered table-sm align-middle">
            <thead class="table-secondary">
                <tr>
                    <th>Class</th>
                    <th>Subject Code</th>
                    <th>Subject Name</th>
                    <?php if (in_array($role, ['principal', 'clerk'])) echo "<th>Action</th>"; ?>
                </tr>
            </thead>
            <tbody>
                <?php while ($sb = mysqli_fetch_assoc($sub_list)) {
                    echo "<tr>
                        <td><span class='badge bg-info text-dark'>" . htmlspecialchars($sb['class_name']) . "</span></td>
                        <td>" . htmlspecialchars($sb['subject_code']) . "</td>
                        <td>" . htmlspecialchars($sb['subject_name']) . "</td>";
                    if (in_array($role, ['principal', 'clerk'])) {
                        echo "<td><a href='?delete_id={$sb['subject_id']}' onclick=\"return confirm('Subject delete karna ha?')\" class='btn btn-sm btn-outline-danger'>Delete</a></td>";
                    }
                    echo "</tr>";
                } ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>