<?php
include 'db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['principal', 'accountant'])) {
    header("Location: index.php");
    exit();
}

$classes = ['LKG', 'UKG', '1st', '2nd', '3rd', '4th', '5th', '6th', '7th', '8th', '9th', '10th', '11th', '12th'];
$months  = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
$current_month = date('F');

$role = $_SESSION['role'];
$msg = "";
$error = "";

$fee_cols = [];
$col_res = mysqli_query($conn, "SHOW COLUMNS FROM fees");
if ($col_res) {
    while ($c_row = mysqli_fetch_assoc($col_res)) {
        $fee_cols[] = $c_row['Field'];
    }
}

$title_col = 'fee_title';
foreach (['fee_title', 'title', 'fee_type', 'description', 'name'] as $cand) {
    if (in_array($cand, $fee_cols)) {
        $title_col = $cand;
        break;
    }
}
$has_month_col = in_array('fee_month', $fee_cols);
$has_paid_date = in_array('paid_date', $fee_cols);

$stu_q = mysqli_query($conn, "SELECT s.student_id, s.class_name, s.roll_no, s.father_name, s.mother_name, s.aadhaar_no, u.full_name
                            FROM students s
                            JOIN users u ON s.user_id = u.user_id
                            WHERE s.status = 'Active'
                            ORDER BY s.class_name ASC, CAST(s.roll_no AS UNSIGNED) ASC, s.roll_no ASC, u.full_name ASC");

$students_by_class = [];
$all_students_map  = [];
while ($row = mysqli_fetch_assoc($stu_q)) {
    $cls = $row['class_name'];
    if (!isset($students_by_class[$cls])) {
        $students_by_class[$cls] = [];
    }
    $students_by_class[$cls][] = $row;
    $all_students_map[(int)$row['student_id']] = $row;
}

if (isset($_POST['add_fee'])) {
    $sid       = (int)$_POST['student_id'];
    $fee_month = trim($_POST['fee_month'] ?? $current_month);
    $raw_title = trim($_POST['fee_title'] ?? '');
    $fee_title = ($raw_title !== '') ? $raw_title : ($fee_month !== '' ? $fee_month . " Fee" : "School Fee");
    $amount    = (float)$_POST['amount'];
    $status    = $_POST['status'];
    $paid_date = ($status == 'Paid') ? date('Y-m-d') : null;

    if ($sid <= 0 || !isset($all_students_map[$sid])) {
        $error = "Kripya Class te Roll No chuno taan jo Student select ho sake!";
    } else {
        $cols = ['student_id', $title_col];
        $vals = ['?', '?'];
        $types = 'is';
        $params = [$sid, $fee_title];

        if ($has_month_col) {
            $cols[] = 'fee_month';
            $vals[] = '?';
            $types .= 's';
            $params[] = $fee_month;
        }
        $cols[] = 'amount'; $vals[] = '?'; $types .= 'd'; $params[] = $amount;
        $cols[] = 'status'; $vals[] = '?'; $types .= 's'; $params[] = $status;
        if ($has_paid_date) {
            $cols[] = 'paid_date'; $vals[] = '?'; $types .= 's'; $params[] = $paid_date;
        }

        $sql_ins = "INSERT INTO fees (" . implode(", ", $cols) . ") VALUES (" . implode(", ", $vals) . ")";
        $stmt = mysqli_prepare($conn, $sql_ins);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
            if (mysqli_stmt_execute($stmt)) {
                $msg = "Fee record ($fee_title - $fee_month) save ho geya!";
            } else {
                $error = "Fee error: " . mysqli_stmt_error($stmt);
            }
            mysqli_stmt_close($stmt);
        }
    }
}

if (isset($_GET['pay_id'])) {
    $fid = (int)$_GET['pay_id'];
    if ($has_paid_date) {
        $pdate = date('Y-m-d');
        $stmt = mysqli_prepare($conn, "UPDATE fees SET status='Paid', paid_date = ? WHERE fee_id = ?");
        mysqli_stmt_bind_param($stmt, "si", $pdate, $fid);
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE fees SET status='Paid' WHERE fee_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $fid);
    }
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header("Location: fees.php?paid=1");
    exit();
}

if (isset($_GET['paid'])) {
    $msg = "Fee Paid mark ho gayi!";
}

$fees_list = mysqli_query($conn, "SELECT f.*, s.class_name, s.roll_no, s.father_name, s.mother_name, s.aadhaar_no, u.full_name
                                  FROM fees f
                                  JOIN students s ON f.student_id = s.student_id
                                  JOIN users u ON s.user_id = u.user_id
                                  ORDER BY f.fee_id DESC");

$back_page = ($role == 'principal') ? 'principal_dashboard.php' : 'logout.php';
$back_text = ($role == 'principal') ? 'Back to Principal' : 'Logout';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Fee Management - School ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-warning px-4 mb-4">
    <span class="navbar-brand mb-0 h1 text-dark fw-bold">Fee & Accounts Department</span>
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

    <div class="card shadow-sm p-4 mb-4">
        <h5 class="mb-3 text-primary">Generate / Add Student Fee</h5>
        <form method="POST" class="row g-3" id="feeForm">
            <div class="col-md-3">
                <label class="form-label fw-semibold">1. Select Class</label>
                <select id="feeClass" class="form-select" required>
                    <option value="">-- Select Class --</option>
                    <?php foreach ($classes as $c) echo "<option value=\"" . htmlspecialchars($c) . "\">" . htmlspecialchars($c) . "</option>"; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">2. Select Roll No & Student Name</label>
                <select name="student_id" id="feeStudent" class="form-select" required disabled>
                    <option value="">-- Pehlan Class Chuno --</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Month</label>
                <select name="fee_month" class="form-select">
                    <?php foreach ($months as $m) {
                        $sel = ($current_month == $m) ? 'selected' : '';
                        echo "<option value=\"" . htmlspecialchars($m) . "\" $sel>" . htmlspecialchars($m) . "</option>";
                    } ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Fee Title <span class="text-muted fw-normal">(Optional)</span></label>
                <input type="text" name="fee_title" class="form-control" placeholder="Optional (e.g. Tuition Fee)">
            </div>

            <div class="col-12">
                <div class="p-3 rounded bg-light border">
                    <div class="row g-2 small">
                        <div class="col-md-3"><strong>Roll No:</strong> <span id="infoRoll">-</span></div>
                        <div class="col-md-3"><strong>Father Name:</strong> <span id="infoFather">-</span></div>
                        <div class="col-md-3"><strong>Mother Name:</strong> <span id="infoMother">-</span></div>
                        <div class="col-md-3"><strong>Aadhaar No:</strong> <span id="infoAadhaar">-</span></div>
                    </div>
                </div>
            </div>

            <div class="col-12" id="classStudentsCard" style="display: none;">
                <div class="border rounded p-2 bg-white">
                    <div class="small fw-semibold text-muted mb-1">Selected Class Students (Click Roll No or Row to Select):</div>
                    <div class="table-responsive" style="max-height: 180px; overflow-y: auto;">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="table-light">
                                <tr><th>Roll No</th><th>Student Name</th><th>Father Name</th><th>Mother Name</th><th>Aadhaar No</th></tr>
                            </thead>
                            <tbody id="classStudentsBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Amount (₹)</label>
                <input type="number" step="0.01" name="amount" class="form-control" placeholder="Amount ₹" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Status</label>
                <select name="status" class="form-select">
                    <option value="Pending">Pending</option>
                    <option value="Paid">Paid</option>
                </select>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" name="add_fee" class="btn btn-primary w-100">Save Fee Record</button>
            </div>
        </form>
    </div>

    <div class="card shadow-sm p-4">
        <h5 class="mb-3 text-primary">Fee Records & Individual Receipts</h5>
        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-secondary">
                    <tr>
                        <th>Class</th><th>Roll</th><th>Student</th><th>Father / Mother</th>
                        <th>Aadhaar No</th><th>Month & Fee Title</th><th>Amount</th><th>Status</th><th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($f = mysqli_fetch_assoc($fees_list)) {
                        $badge   = ($f['status'] == 'Paid') ? 'bg-success' : 'bg-danger';
                        $f_month = !empty($f['fee_month']) ? $f['fee_month'] : '-';
                        $f_title = $f[$title_col] ?? ($f['fee_title'] ?? 'School Fee');
                        $p_date  = !empty($f['paid_date']) ? $f['paid_date'] : '-';
                        $slip_payload = htmlspecialchars(json_encode([
                            'receipt_no' => 'FEE-' . (int)$f['fee_id'],
                            'student'    => $f['full_name'],
                            'class'      => $f['class_name'],
                            'roll'       => $f['roll_no'],
                            'father'     => $f['father_name'] ?: '-',
                            'mother'     => $f['mother_name'] ?: '-',
                            'aadhaar'    => $f['aadhaar_no'] ?: '-',
                            'month'      => $f_month,
                            'title'      => $f_title,
                            'amount'     => number_format((float)$f['amount'], 2),
                            'status'     => $f['status'],
                            'paid_date'  => $p_date,
                        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($f['class_name']); ?></td>
                        <td><?php echo htmlspecialchars($f['roll_no']); ?></td>
                        <td><?php echo htmlspecialchars($f['full_name']); ?></td>
                        <td class="small">
                            <div>F: <?php echo htmlspecialchars($f['father_name'] ?: '-'); ?></div>
                            <div>M: <?php echo htmlspecialchars($f['mother_name'] ?: '-'); ?></div>
                        </td>
                        <td><?php echo htmlspecialchars($f['aadhaar_no'] ?: '-'); ?></td>
                        <td>
                            <span class="badge bg-light text-dark border me-1"><?php echo htmlspecialchars($f_month); ?></span>
                            <?php echo htmlspecialchars($f_title); ?>
                        </td>
                        <td>₹<?php echo htmlspecialchars($f['amount']); ?></td>
                        <td><span class="badge <?php echo $badge; ?>"><?php echo htmlspecialchars($f['status']); ?></span></td>
                        <td class="text-nowrap">
                            <button type="button" class="btn btn-sm btn-dark" onclick='printFeeSlip(<?php echo $slip_payload; ?>)'>Print Slip</button>
                            <?php if ($f['status'] == 'Pending') { ?>
                                <a href="?pay_id=<?php echo (int)$f['fee_id']; ?>" class="btn btn-sm btn-success">Mark Paid</a>
                            <?php } ?>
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
const feeClassEl = document.getElementById('feeClass');
const feeStudentEl = document.getElementById('feeStudent');
const classStudentsCard = document.getElementById('classStudentsCard');
const classStudentsBody = document.getElementById('classStudentsBody');
let currentClassList = [];

function showStudentInfo(st) {
    document.getElementById('infoRoll').textContent = st?.roll_no || '-';
    document.getElementById('infoFather').textContent = st?.father_name || '-';
    document.getElementById('infoMother').textContent = st?.mother_name || '-';
    document.getElementById('infoAadhaar').textContent = st?.aadhaar_no || '-';
}

function selectStudentById(sid) {
    feeStudentEl.value = String(sid);
    const found = currentClassList.find(item => String(item.student_id) === String(sid));
    showStudentInfo(found || null);
}

feeClassEl.addEventListener('change', function () {
    const cls = this.value;
    currentClassList = studentsByClass[cls] || [];
    feeStudentEl.innerHTML = '';
    classStudentsBody.innerHTML = '';
    showStudentInfo(null);

    if (!cls || currentClassList.length === 0) {
        feeStudentEl.disabled = true;
        feeStudentEl.innerHTML = '<option value="">-- Koi student nahi --</option>';
        classStudentsCard.style.display = 'none';
        return;
    }

    feeStudentEl.disabled = false;
    feeStudentEl.innerHTML = '<option value="">-- Select Roll No & Student Name --</option>';
    classStudentsCard.style.display = 'block';

    currentClassList.forEach(st => {
        const opt = document.createElement('option');
        opt.value = st.student_id;
        opt.textContent = `Roll ${st.roll_no} - ${st.full_name}`;
        feeStudentEl.appendChild(opt);

        const tr = document.createElement('tr');
        tr.style.cursor = 'pointer';
        tr.innerHTML = `
            <td><button type="button" class="btn btn-sm btn-outline-primary py-0 px-2">Roll ${st.roll_no}</button></td>
            <td>${st.full_name}</td><td>${st.father_name || '-'}</td>
            <td>${st.mother_name || '-'}</td><td>${st.aadhaar_no || '-'}</td>
        `;
        tr.addEventListener('click', () => selectStudentById(st.student_id));
        classStudentsBody.appendChild(tr);
    });
});

feeStudentEl.addEventListener('change', function () { selectStudentById(this.value); });

function printFeeSlip(d) {
    const w = window.open('', '_blank', 'width=720,height=600');
    w.document.write(`
        <html><head><title>Fee Slip - ${d.receipt_no}</title>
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
            <h2>School ERP — Fee Receipt</h2>
            <div class="sub">Receipt No: <strong>${d.receipt_no}</strong> | Status: <strong>${d.status}</strong></div>
            <table>
                <tr><th>Student Name</th><td>${d.student}</td><th>Class / Roll</th><td>${d.class} / ${d.roll}</td></tr>
                <tr><th>Father Name</th><td>${d.father}</td><th>Mother Name</th><td>${d.mother}</td></tr>
                <tr><th>Aadhaar No</th><td>${d.aadhaar}</td><th>Month</th><td>${d.month}</td></tr>
                <tr><th>Fee Title</th><td>${d.title}</td><th>Paid Date</th><td>${d.paid_date}</td></tr>
                <tr><th>Total Amount</th><td colspan="3"><strong>₹${d.amount}</strong></td></tr>
            </table>
            <div class="sign"><span>Accountant Signature</span><span>Principal / Seal</span></div>
        </div>
        <script>window.onload = () => { window.print(); };<\/script>
        </body></html>
    `);
    w.document.close();
}
</script>
</body>
</html>