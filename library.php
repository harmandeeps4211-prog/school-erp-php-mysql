<?php
include 'db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['principal', 'librarian'])) {
    header("Location: index.php");
    exit();
}

$classes = ['LKG', 'UKG', '1st', '2nd', '3rd', '4th', '5th', '6th', '7th', '8th', '9th', '10th', '11th', '12th'];
$role = $_SESSION['role'];
$msg = "";
$error = "";

$fine_per_day = 5;

$stu_q = mysqli_query($conn, "SELECT s.student_id, s.class_name, s.roll_no, u.full_name
                            FROM students s
                            JOIN users u ON s.user_id = u.user_id
                            WHERE s.status = 'Active'
                            ORDER BY s.class_name ASC, s.roll_no ASC, u.full_name ASC");

$students_by_class = [];
$all_students_map = [];
while ($row = mysqli_fetch_assoc($stu_q)) {
    $cls = $row['class_name'];
    if (!isset($students_by_class[$cls])) {
        $students_by_class[$cls] = [];
    }
    $students_by_class[$cls][] = $row;
    $all_students_map[(int)$row['student_id']] = $row;
}

if (isset($_POST['issue_book'])) {
    $class_name = trim($_POST['class_name']);
    $student_id = (int)$_POST['student_id'];
    $book_name  = trim($_POST['book_name']);
    $barcode    = trim($_POST['barcode']);
    $issue_date = $_POST['issue_date'];
    $due_date   = $_POST['due_date'];

    if ($student_id <= 0 || !isset($all_students_map[$student_id])) {
        $error = "Kripya sahi Class, Roll No te Student chuno!";
    } elseif ($book_name == '' || $barcode == '') {
        $error = "Book Name te Barcode donon bharna zaroori ha!";
    } else {
        $actual_class = $all_students_map[$student_id]['class_name'];
        $final_class  = ($class_name !== '') ? $class_name : $actual_class;

        $stmt = mysqli_prepare($conn, "INSERT INTO library_issues (student_id, class_name, book_name, barcode, issue_date, due_date, status, fine_amount, fine_status) VALUES (?, ?, ?, ?, ?, ?, 'Issued', 0, 'No Fine')");
        mysqli_stmt_bind_param($stmt, "isssss", $student_id, $final_class, $book_name, $barcode, $issue_date, $due_date);
        if (mysqli_stmt_execute($stmt)) {
            $s_info = $all_students_map[$student_id];
            $msg = "Book ($book_name | Barcode: $barcode) Roll {$s_info['roll_no']} - {$s_info['full_name']} ({$s_info['class_name']}) nu issue ho gayi! Due Date: $due_date";
        } else {
            $error = "Issue error: " . mysqli_stmt_error($stmt);
        }
        mysqli_stmt_close($stmt);
    }
}

if (isset($_POST['return_book_submit'])) {
    $issue_id    = (int)$_POST['issue_id'];
    $fine_amount = (float)$_POST['fine_amount'];
    $fine_status = ($fine_amount > 0) ? $_POST['fine_status'] : 'No Fine';
    $ret_date    = date('Y-m-d');

    $stmt = mysqli_prepare($conn, "UPDATE library_issues SET status = 'Returned', return_date = ?, fine_amount = ?, fine_status = ? WHERE issue_id = ?");
    mysqli_stmt_bind_param($stmt, "sdsi", $ret_date, $fine_amount, $fine_status, $issue_id);
    if (mysqli_stmt_execute($stmt)) {
        $msg = "Book return ho gayi! Fine: ₹" . number_format($fine_amount, 2) . " ($fine_status)";
    } else {
        $error = "Return error: " . mysqli_stmt_error($stmt);
    }
    mysqli_stmt_close($stmt);
}

if (isset($_GET['pay_fine_id'])) {
    $fid = (int)$_GET['pay_fine_id'];
    $stmt = mysqli_prepare($conn, "UPDATE library_issues SET fine_status = 'Paid' WHERE issue_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $fid);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header("Location: library.php?fine_paid=1");
    exit();
}

if (isset($_GET['fine_paid'])) {
    $msg = "Library fine Paid mark ho geya ha!";
}

$issues = mysqli_query($conn, "SELECT li.*, u.full_name, s.roll_no, s.class_name AS student_class
                               FROM library_issues li
                               JOIN students s ON li.student_id = s.student_id
                               JOIN users u ON s.user_id = u.user_id
                               ORDER BY li.issue_id DESC");

$total_fine_collected = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(fine_amount), 0) AS tot FROM library_issues WHERE fine_status = 'Paid'"))['tot'];
$total_fine_pending   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(fine_amount), 0) AS tot FROM library_issues WHERE fine_status = 'Unpaid'"))['tot'];

$back_page = ($role == 'principal') ? 'principal_dashboard.php' : 'logout.php';
$back_text = ($role == 'principal') ? 'Back to Principal' : 'Logout';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Library Management - School ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-info px-4 mb-4">
    <span class="navbar-brand mb-0 h1 text-dark fw-bold">Library Management System (Barcode, Class & Fine)</span>
    <div class="d-flex align-items-center gap-2">
        <span class="me-2 text-dark fw-semibold"><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
        <a href="<?php echo $back_page; ?>" class="btn btn-sm btn-dark"><?php echo $back_text; ?></a>
        <?php if ($role == 'principal') { ?>
            <a href="logout.php" class="btn btn-sm btn-outline-dark">Logout</a>
        <?php } ?>
    </div>
</nav>

<div class="container pb-5">
    <?php if ($msg) echo "<div class='alert alert-success'>" . htmlspecialchars($msg) . "</div>"; ?>
    <?php if ($error) echo "<div class='alert alert-danger'>" . htmlspecialchars($error) . "</div>"; ?>

    <div class="row g-3 mb-4 text-center">
        <div class="col-md-4">
            <div class="card shadow-sm p-3">
                <h6 class="text-muted">Late Fine Rate</h6>
                <h4 class="text-primary mb-0">₹<?php echo $fine_per_day; ?> / day</h4>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm p-3">
                <h6 class="text-muted">Total Fine Collected (Paid)</h6>
                <h4 class="text-success mb-0">₹<?php echo number_format((float)$total_fine_collected, 2); ?></h4>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm p-3">
                <h6 class="text-muted">Pending Fine (Unpaid)</h6>
                <h4 class="text-danger mb-0">₹<?php echo number_format((float)$total_fine_pending, 2); ?></h4>
            </div>
        </div>
    </div>

    <div class="card shadow-sm p-4 mb-4">
        <h5 class="mb-3 text-primary">Issue Book (Class -> Roll No -> Student Name + Book & Barcode)</h5>
        <form method="POST" class="row g-3" id="issueForm">
            <div class="col-md-3">
                <label class="form-label fw-semibold">1. Select Class</label>
                <select name="class_name" id="libClass" class="form-select" required>
                    <option value="">-- Select Class --</option>
                    <?php foreach ($classes as $c) {
                        echo "<option value=\"" . htmlspecialchars($c) . "\">" . htmlspecialchars($c) . "</option>";
                    } ?>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold">2. Select Roll No</label>
                <select id="libRoll" class="form-select" required disabled>
                    <option value="">-- Pehlan Class Chuno --</option>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold">3. Student Name</label>
                <select name="student_id" id="libStudent" class="form-select" required disabled>
                    <option value="">-- Student Name --</option>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold">Issue Date</label>
                <input type="date" name="issue_date" value="<?php echo date('Y-m-d'); ?>" class="form-control" required>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Book Name</label>
                <input type="text" name="book_name" class="form-control" placeholder="Enter Book Name" required>
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold">Book Barcode</label>
                <input type="text" name="barcode" id="bookBarcode" class="form-control" placeholder="e.g. BK-1024" required>
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold">Due Date (Return Last Date)</label>
                <input type="date" name="due_date" value="<?php echo date('Y-m-d', strtotime('+7 days')); ?>" class="form-control" required>
            </div>

            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" name="issue_book" class="btn btn-primary w-100">Issue Book</button>
            </div>
        </form>
    </div>

    <div class="card shadow-sm p-4">
        <h5 class="mb-3 text-primary">Issued, Returned & Fine Records</h5>
        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-secondary">
                    <tr>
                        <th>Class</th>
                        <th>Roll</th>
                        <th>Student Name</th>
                        <th>Book & Barcode</th>
                        <th>Issue / Due Date</th>
                        <th>Status</th>
                        <th>Fine (₹) & Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $today_ts = strtotime(date('Y-m-d'));
                    while ($b = mysqli_fetch_assoc($issues)) {
                        $show_class = !empty($b['class_name']) ? $b['class_name'] : $b['student_class'];
                        $due_date   = !empty($b['due_date']) ? $b['due_date'] : '';

                        $calc_fine = 0;
                        $late_days = 0;
                        if ($b['status'] == 'Issued' && $due_date !== '') {
                            $due_ts = strtotime($due_date);
                            if ($today_ts > $due_ts) {
                                $late_days = (int)floor(($today_ts - $due_ts) / 86400);
                                $calc_fine = $late_days * $fine_per_day;
                            }
                        }

                        $f_amt = isset($b['fine_amount']) ? (float)$b['fine_amount'] : 0;
                        $f_st  = !empty($b['fine_status']) ? $b['fine_status'] : ($calc_fine > 0 ? 'Unpaid' : 'No Fine');
                        $slip_amt = ($b['status'] == 'Issued') ? $calc_fine : $f_amt;

                        $slip_payload = htmlspecialchars(json_encode([
                            'slip_no'   => 'LIB-' . (int)$b['issue_id'],
                            'student'   => $b['full_name'],
                            'class'     => $show_class,
                            'roll'      => $b['roll_no'],
                            'book'      => $b['book_name'],
                            'barcode'   => $b['barcode'],
                            'issue_dt'  => $b['issue_date'],
                            'due_dt'    => $due_date ?: '-',
                            'late_days' => $late_days,
                            'fine_amt'  => number_format((float)$slip_amt, 2),
                            'fine_stat' => $f_st,
                        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                    ?>
                    <tr>
                        <td><span class="badge bg-info text-dark"><?php echo htmlspecialchars($show_class); ?></span></td>
                        <td><?php echo htmlspecialchars($b['roll_no']); ?></td>
                        <td><?php echo htmlspecialchars($b['full_name']); ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($b['book_name']); ?></strong><br>
                            <code><?php echo htmlspecialchars($b['barcode']); ?></code>
                        </td>
                        <td class="small">
                            <div>Issue: <?php echo htmlspecialchars($b['issue_date']); ?></div>
                            <div>Due: <strong><?php echo $due_date ? htmlspecialchars($due_date) : '-'; ?></strong></div>
                            <?php if ($late_days > 0) echo "<span class='badge bg-danger'>Late by $late_days day(s)</span>"; ?>
                        </td>
                        <td>
                            <span class="badge <?php echo ($b['status']=='Issued') ? 'bg-warning text-dark' : 'bg-success'; ?>">
                                <?php echo htmlspecialchars($b['status']); ?>
                            </span>
                            <?php if (!empty($b['return_date'])) {
                                echo "<div class='small text-muted'>" . htmlspecialchars($b['return_date']) . "</div>";
                            } ?>
                        </td>
                        <td>
                            <?php if ($b['status'] == 'Issued') { ?>
                                <form method="POST" class="d-flex flex-wrap gap-1 align-items-center mb-1">
                                    <input type="hidden" name="issue_id" value="<?php echo (int)$b['issue_id']; ?>">
                                    <input type="number" step="0.01" min="0" name="fine_amount" value="<?php echo $calc_fine; ?>" class="form-control form-control-sm" style="width: 80px;" title="Fine Amount ₹">
                                    <select name="fine_status" class="form-select form-select-sm" style="width: 95px;">
                                        <option value="Paid">Paid</option>
                                        <option value="Unpaid">Unpaid</option>
                                    </select>
                                    <button type="submit" name="return_book_submit" class="btn btn-sm btn-success">Return</button>
                                </form>
                            <?php } else {
                                if ($f_amt > 0) {
                                    $f_badge = ($f_st == 'Paid') ? 'bg-success' : 'bg-danger';
                                    echo "<div><strong>₹" . number_format($f_amt, 2) . "</strong> <span class='badge $f_badge'>" . htmlspecialchars($f_st) . "</span></div>";
                                    if ($f_st == 'Unpaid') {
                                        echo "<a href='?pay_fine_id=" . (int)$b['issue_id'] . "' class='btn btn-sm btn-outline-success mt-1 me-1'>Mark Paid</a>";
                                    }
                                } else {
                                    echo "<span class='text-muted small'>No Fine (₹0)</span>";
                                }
                            } ?>
                            <button type="button" class="btn btn-sm btn-outline-dark mt-1" onclick='printFineSlip(<?php echo $slip_payload; ?>)'>Print Fine Slip</button>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
const studentsByClass = <?php echo json_encode($students_by_class, JSON_UNESCAPED_UNICODE); ?>;

const classSel   = document.getElementById('libClass');
const rollSel    = document.getElementById('libRoll');
const studentSel = document.getElementById('libStudent');

function populateClassStudents(selectedClass) {
    rollSel.innerHTML = '';
    studentSel.innerHTML = '';

    const list = studentsByClass[selectedClass] || [];
    if (list.length === 0) {
        rollSel.innerHTML = '<option value="">-- Is class vich student nahi --</option>';
        studentSel.innerHTML = '<option value="">-- Koi student nahi --</option>';
        rollSel.disabled = true;
        studentSel.disabled = true;
        return;
    }

    rollSel.disabled = false;
    studentSel.disabled = false;

    rollSel.innerHTML = '<option value="">-- Select Roll No --</option>';
    studentSel.innerHTML = '<option value="">-- Select Student Name --</option>';

    list.forEach(st => {
        const rOpt = document.createElement('option');
        rOpt.value = st.student_id;
        rOpt.textContent = `Roll ${st.roll_no}`;
        rollSel.appendChild(rOpt);

        const sOpt = document.createElement('option');
        sOpt.value = st.student_id;
        sOpt.textContent = `${st.full_name} (Roll ${st.roll_no})`;
        studentSel.appendChild(sOpt);
    });
}

classSel.addEventListener('change', function () {
    populateClassStudents(this.value);
});

rollSel.addEventListener('change', function () {
    if (this.value) studentSel.value = this.value;
});

studentSel.addEventListener('change', function () {
    if (this.value) rollSel.value = this.value;
});

function printFineSlip(d) {
    const w = window.open('', '_blank', 'width=700,height=560');
    w.document.write(`
        <html><head><title>Library Fine Slip - ${d.slip_no}</title>
        <style>
            body { font-family: Arial, sans-serif; padding: 28px; color: #111; }
            .box { border: 2px solid #222; padding: 24px; border-radius: 8px; }
            h2 { margin: 0 0 6px; text-align: center; }
            .sub { text-align: center; color: #555; margin-bottom: 18px; }
            table { width: 100%; border-collapse: collapse; margin-top: 12px; }
            td, th { border: 1px solid #ccc; padding: 8px 10px; text-align: left; }
            .sign { display: flex; justify-content: space-between; margin-top: 44px; font-size: 14px; }
        </style></head><body>
        <div class="box">
            <h2>School ERP — Library Fine Slip</h2>
            <div class="sub">Slip No: <strong>${d.slip_no}</strong> | Fine Status: <strong>${d.fine_stat}</strong></div>
            <table>
                <tr><th>Student Name</th><td>${d.student}</td><th>Class / Roll</th><td>${d.class} / ${d.roll}</td></tr>
                <tr><th>Book Name</th><td>${d.book}</td><th>Barcode</th><td>${d.barcode}</td></tr>
                <tr><th>Issue Date</th><td>${d.issue_dt}</td><th>Due Date</th><td>${d.due_dt}</td></tr>
                <tr><th>Late Days</th><td>${d.late_days}</td><th>Fine Amount</th><td><strong>₹${d.fine_amt}</strong></td></tr>
            </table>
            <div class="sign"><span>Librarian Signature</span><span>Student / Parent</span></div>
        </div>
        <script>window.onload = () => { window.print(); };<\/script>
        </body></html>
    `);
    w.document.close();
}
</script>
</body>
</html>