<?php
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header("Location: index.php");
    exit();
}

$uid  = (int)$_SESSION['user_id'];
$name = $_SESSION['full_name'];

$st_stmt = mysqli_prepare($conn, "SELECT s.*, u.full_name, u.username
                                 FROM students s
                                 JOIN users u ON s.user_id = u.user_id
                                 WHERE s.user_id = ? LIMIT 1");
mysqli_stmt_bind_param($st_stmt, "i", $uid);
mysqli_stmt_execute($st_stmt);
$student = mysqli_fetch_assoc(mysqli_stmt_get_result($st_stmt));
mysqli_stmt_close($st_stmt);

$sid        = $student ? (int)$student['student_id'] : 0;
$class_name = $student ? $student['class_name'] : '';

$att_total = 0;
$att_present = 0;
if ($sid > 0) {
    $a_q = mysqli_query($conn, "SELECT status FROM attendance WHERE student_id = $sid");
    while ($ar = mysqli_fetch_assoc($a_q)) {
        $att_total++;
        if ($ar['status'] == 'Present') $att_present++;
    }
}
$att_pct = ($att_total > 0) ? round(($att_present / $att_total) * 100, 1) : 0;

$selected_exam = isset($_GET['exam_filter']) ? trim($_GET['exam_filter']) : 'ALL';
$exam_titles = [];
if ($sid > 0) {
    $ex_q = mysqli_query($conn, "SELECT DISTINCT exam_title FROM results WHERE student_id = $sid ORDER BY exam_title ASC");
    while ($ex_r = mysqli_fetch_assoc($ex_q)) {
        if (!empty($ex_r['exam_title'])) {
            $exam_titles[] = $ex_r['exam_title'];
        }
    }
}

$results_rows = [];
$sum_obtained = 0;
$sum_total    = 0;
if ($sid > 0) {
    if ($selected_exam !== '' && $selected_exam !== 'ALL') {
        $r_stmt = mysqli_prepare($conn, "SELECT * FROM results WHERE student_id = ? AND exam_title = ? ORDER BY result_id ASC");
        mysqli_stmt_bind_param($r_stmt, "is", $sid, $selected_exam);
        mysqli_stmt_execute($r_stmt);
        $r_res = mysqli_stmt_get_result($r_stmt);
    } else {
        $r_stmt = mysqli_prepare($conn, "SELECT * FROM results WHERE student_id = ? ORDER BY result_id ASC");
        mysqli_stmt_bind_param($r_stmt, "i", $sid);
        mysqli_stmt_execute($r_stmt);
        $r_res = mysqli_stmt_get_result($r_stmt);
    }
    while ($rr = mysqli_fetch_assoc($r_res)) {
        $results_rows[] = $rr;
        $sum_obtained += (int)$rr['marks_obtained'];
        $sum_total    += (int)$rr['total_marks'];
    }
    mysqli_stmt_close($r_stmt);
}
$overall_pct = ($sum_total > 0) ? round(($sum_obtained / $sum_total) * 100, 1) : 0;

$fees_q  = ($sid > 0) ? mysqli_query($conn, "SELECT * FROM fees WHERE student_id = $sid ORDER BY fee_id DESC") : false;
$ds_q    = mysqli_query($conn, "SELECT * FROM datesheet WHERE class_name IN ('All', '" . mysqli_real_escape_string($conn, $class_name) . "') ORDER BY exam_date ASC");
$tt_q    = mysqli_query($conn, "SELECT * FROM timetable WHERE class_name = '" . mysqli_real_escape_string($conn, $class_name) . "' ORDER BY day_name ASC, period_no ASC");
$lib_q   = ($sid > 0) ? mysqli_query($conn, "SELECT * FROM library_issues WHERE student_id = $sid ORDER BY issue_id DESC") : false;
$notif_q = mysqli_query($conn, "SELECT * FROM notifications WHERE target_role IN ('all', 'student') ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Dashboard - School ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-primary px-4 mb-4">
    <span class="navbar-brand mb-0 h1">Student Portal</span>
    <div class="d-flex align-items-center gap-2 text-white">
        <span class="me-2">Welcome, <?php echo htmlspecialchars($name); ?></span>
        <a href="logout.php" class="btn btn-sm btn-outline-light">Logout</a>
    </div>
</nav>

<div class="container pb-5">
    <div class="row g-4 mb-4">
        <div class="col-md-8">
            <div class="card shadow-sm p-4 h-100">
                <h5 class="mb-3 text-primary">Student Details</h5>
                <?php if ($student) { ?>
                <div class="row g-2 small">
                    <div class="col-sm-6"><strong>Name:</strong> <?php echo htmlspecialchars($student['full_name']); ?></div>
                    <div class="col-sm-3"><strong>Class:</strong> <?php echo htmlspecialchars($student['class_name']); ?></div>
                    <div class="col-sm-3"><strong>Roll No:</strong> <?php echo htmlspecialchars($student['roll_no']); ?></div>
                    <div class="col-sm-6"><strong>Father Name:</strong> <?php echo !empty($student['father_name']) ? htmlspecialchars($student['father_name']) : '-'; ?></div>
                    <div class="col-sm-6"><strong>Mother Name:</strong> <?php echo !empty($student['mother_name']) ? htmlspecialchars($student['mother_name']) : '-'; ?></div>
                    <div class="col-sm-6"><strong>Aadhaar Card No:</strong> <?php echo !empty($student['aadhaar_no']) ? htmlspecialchars($student['aadhaar_no']) : '-'; ?></div>
                    <div class="col-sm-6"><strong>Parent Phone:</strong> <?php echo !empty($student['parent_phone']) ? htmlspecialchars($student['parent_phone']) : '-'; ?></div>
                    <div class="col-12"><strong>Address:</strong> <?php echo !empty($student['address']) ? htmlspecialchars($student['address']) : '-'; ?></div>
                </div>
                <?php } else { ?>
                    <p class="text-muted mb-0">Student profile nahi milya.</p>
                <?php } ?>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm p-4 h-100 text-center d-flex flex-column justify-content-center">
                <h6 class="text-muted">Attendance Percentage</h6>
                <h2 class="text-success fw-bold"><?php echo $att_pct; ?>%</h2>
                <div class="small text-muted">Present: <?php echo $att_present; ?> / Total Recorded: <?php echo $att_total; ?></div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm p-4 mb-4" id="marksheetArea">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div>
                <h5 class="mb-0 text-primary">Report Card / Exam Marksheet</h5>
                <?php if ($student) { ?>
                <small class="text-muted">
                    Student: <?php echo htmlspecialchars($student['full_name']); ?> |
                    Class: <?php echo htmlspecialchars($student['class_name']); ?> |
                    Roll: <?php echo htmlspecialchars($student['roll_no']); ?> |
                    Exam: <?php echo htmlspecialchars($selected_exam); ?>
                </small>
                <?php } ?>
            </div>

            <div class="d-flex gap-2 align-items-center">
                <form method="GET" class="d-flex gap-2">
                    <select name="exam_filter" class="form-select form-select-sm" style="width: 150px;" onchange="this.form.submit()">
                        <option value="ALL" <?php if($selected_exam=='ALL') echo 'selected'; ?>>All Exams</option>
                        <?php foreach ($exam_titles as $et) {
                            $sel = ($selected_exam == $et) ? 'selected' : '';
                            echo "<option value=\"" . htmlspecialchars($et) . "\" $sel>" . htmlspecialchars($et) . "</option>";
                        } ?>
                    </select>
                </form>
                <button type="button" onclick="printMarksheet()" class="btn btn-sm btn-primary">Print Marksheet</button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-secondary">
                    <tr>
                        <th>Exam</th>
                        <th>Subject</th>
                        <th>Marks Obtained</th>
                        <th>Total Marks</th>
                        <th>%</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($results_rows) == 0) { ?>
                        <tr><td colspan="5" class="text-center text-muted">Koi marks record nahi milya.</td></tr>
                    <?php } else {
                        foreach ($results_rows as $rr) {
                            $ob = (int)$rr['marks_obtained'];
                            $to = (int)$rr['total_marks'];
                            $pct = ($to > 0) ? round(($ob / $to) * 100, 1) : 0;
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($rr['exam_title']); ?></td>
                        <td><?php echo htmlspecialchars($rr['subject']); ?></td>
                        <td><?php echo $ob; ?></td>
                        <td><?php echo $to; ?></td>
                        <td><?php echo $pct; ?>%</td>
                    </tr>
                    <?php } ?>
                    <tr class="table-light fw-bold">
                        <td colspan="2">Grand Total</td>
                        <td><?php echo $sum_obtained; ?></td>
                        <td><?php echo $sum_total; ?></td>
                        <td><?php echo $overall_pct; ?>%</td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm p-4 h-100">
                <h5 class="mb-3 text-primary">Fee Status</h5>
                <table class="table table-bordered table-sm">
                    <thead class="table-secondary">
                        <tr><th>Title</th><th>Amount</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php if ($fees_q && mysqli_num_rows($fees_q) > 0) {
                            while ($f = mysqli_fetch_assoc($fees_q)) {
                                $f_title = $f['fee_title'] ?? ($f['title'] ?? ($f['fee_type'] ?? 'School Fee'));
                                $f_amt   = $f['amount'] ?? ($f['fee_amount'] ?? 0);
                                $f_stat  = $f['status'] ?? 'Pending';
                                $badge   = ($f_stat == 'Paid') ? 'bg-success' : 'bg-danger';
                                echo "<tr>
                                    <td>" . htmlspecialchars($f_title) . "</td>
                                    <td>₹" . htmlspecialchars($f_amt) . "</td>
                                    <td><span class='badge $badge'>" . htmlspecialchars($f_stat) . "</span></td>
                                </tr>";
                            }
                        } else {
                            echo "<tr><td colspan='3' class='text-muted text-center'>Koi fee record nahi.</td></tr>";
                        } ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm p-4 h-100">
                <h5 class="mb-3 text-primary">Class Timetable (<?php echo htmlspecialchars($class_name); ?>)</h5>
                <table class="table table-bordered table-sm">
                    <thead class="table-secondary">
                        <tr><th>Day</th><th>Period</th><th>Subject</th><th>Teacher</th><th>Timing</th></tr>
                    </thead>
                    <tbody>
                        <?php if ($tt_q && mysqli_num_rows($tt_q) > 0) {
                            while ($t = mysqli_fetch_assoc($tt_q)) {
                                echo "<tr>
                                    <td>" . htmlspecialchars($t['day_name']) . "</td>
                                    <td>P" . (int)$t['period_no'] . "</td>
                                    <td>" . htmlspecialchars($t['subject']) . "</td>
                                    <td>" . htmlspecialchars($t['teacher_name']) . "</td>
                                    <td>" . htmlspecialchars($t['timing']) . "</td>
                                </tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5' class='text-muted text-center'>Timetable haje add nahi hoya.</td></tr>";
                        } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="card shadow-sm p-4 h-100">
                <h5 class="mb-3 text-primary">Exam Datesheet</h5>
                <table class="table table-bordered table-sm">
                    <thead class="table-secondary">
                        <tr><th>Subject</th><th>Date</th><th>Timing</th></tr>
                    </thead>
                    <tbody>
                        <?php if ($ds_q && mysqli_num_rows($ds_q) > 0) {
                            while ($ds = mysqli_fetch_assoc($ds_q)) {
                                echo "<tr>
                                    <td>" . htmlspecialchars($ds['subject']) . "</td>
                                    <td>" . htmlspecialchars($ds['exam_date']) . "</td>
                                    <td>" . htmlspecialchars($ds['timing']) . "</td>
                                </tr>";
                            }
                        } else {
                            echo "<tr><td colspan='3' class='text-muted text-center'>Koi datesheet nahi.</td></tr>";
                        } ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm p-4 h-100">
                <h5 class="mb-3 text-primary">Issued Books</h5>
                <table class="table table-bordered table-sm">
                    <thead class="table-secondary">
                        <tr><th>Book</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php if ($lib_q && mysqli_num_rows($lib_q) > 0) {
                            while ($lb = mysqli_fetch_assoc($lib_q)) {
                                echo "<tr>
                                    <td>" . htmlspecialchars($lb['book_name']) . "</td>
                                    <td>" . htmlspecialchars($lb['status']) . "</td>
                                </tr>";
                            }
                        } else {
                            echo "<tr><td colspan='2' class='text-muted text-center'>Koi book issue nahi.</td></tr>";
                        } ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm p-4 h-100">
                <h5 class="mb-3 text-primary">Notices</h5>
                <?php if ($notif_q && mysqli_num_rows($notif_q) > 0) {
                    while ($n = mysqli_fetch_assoc($notif_q)) {
                        echo "<div class='border-start border-4 border-primary ps-2 mb-2'>
                            <strong class='small'>" . htmlspecialchars($n['title']) . "</strong>
                            <div class='small text-muted'>" . htmlspecialchars($n['message']) . "</div>
                        </div>";
                    }
                } else {
                    echo "<p class='text-muted small mb-0'>Koi notice nahi.</p>";
                } ?>
            </div>
        </div>
    </div>
</div>

<script>
const dmcStudent = <?php echo json_encode([
    'name'        => $student['full_name'] ?? $name,
    'class'       => $student['class_name'] ?? '-',
    'roll'        => $student['roll_no'] ?? '-',
    'father'      => !empty($student['father_name']) ? $student['father_name'] : '-',
    'mother'      => !empty($student['mother_name']) ? $student['mother_name'] : '-',
    'aadhaar'     => !empty($student['aadhaar_no']) ? $student['aadhaar_no'] : '-',
    'phone'       => !empty($student['parent_phone']) ? $student['parent_phone'] : '-',
    'exam'        => $selected_exam,
    'attendance'  => $att_pct . '%',
    'rows'        => $results_rows,
    'obtained'    => $sum_obtained,
    'total'       => $sum_total,
    'overall_pct' => $overall_pct . '%',
], JSON_UNESCAPED_UNICODE); ?>;

function escHtml(v) {
    return String(v ?? '').replace(/[&<>"']/g, m => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[m]));
}

function printMarksheet() {
    const w = window.open('', '_blank', 'width=840,height=700');
    if (!w) {
        window.print();
        return;
    }

    let rowsHtml = '';
    if (!dmcStudent.rows || dmcStudent.rows.length === 0) {
        rowsHtml = `<tr><td colspan="5" style="text-align:center;color:#666;">Koi marks record nahi milya.</td></tr>`;
    } else {
        dmcStudent.rows.forEach(r => {
            const ob = Number(r.marks_obtained || 0);
            const to = Number(r.total_marks || 0);
            const pct = to > 0 ? ((ob / to) * 100).toFixed(1) + '%' : '0%';
            rowsHtml += `
                <tr>
                    <td>${escHtml(r.exam_title || '-')}</td>
                    <td>${escHtml(r.subject || '-')}</td>
                    <td>${ob}</td>
                    <td>${to}</td>
                    <td>${pct}</td>
                </tr>
            `;
        });
        rowsHtml += `
            <tr style="font-weight:bold;background:#f3f4f6;">
                <td colspan="2">Grand Total</td>
                <td>${dmcStudent.obtained}</td>
                <td>${dmcStudent.total}</td>
                <td>${escHtml(dmcStudent.overall_pct)}</td>
            </tr>
        `;
    }

    w.document.write(`
        <html><head><title>DMC - ${escHtml(dmcStudent.name)}</title>
        <style>
            body { font-family: Arial, sans-serif; padding: 28px; color: #111; }
            .dmc-box { border: 2px solid #111; padding: 24px; border-radius: 6px; }
            .hdr { text-align: center; border-bottom: 2px solid #111; padding-bottom: 12px; margin-bottom: 16px; }
            .hdr h2 { margin: 0; font-size: 22px; }
            .hdr p { margin: 4px 0 0; font-size: 13px; color: #444; }
            .info-tbl, .marks-tbl { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
            .info-tbl td, .info-tbl th, .marks-tbl td, .marks-tbl th { border: 1px solid #444; padding: 8px 10px; font-size: 13px; text-align: left; }
            .info-tbl th, .marks-tbl th { background: #e9ecef; }
            .summary { display: flex; justify-content: space-between; font-size: 14px; font-weight: bold; margin: 12px 0 36px; }
            .sign { display: flex; justify-content: space-between; font-size: 13px; margin-top: 40px; }
        </style></head><body>
        <div class="dmc-box">
            <div class="hdr">
                <h2>DETAILED MARKS CERTIFICATE (DMC)</h2>
                <p>School ERP System &bull; Exam: <strong>${escHtml(dmcStudent.exam)}</strong></p>
            </div>
            <table class="info-tbl">
                <tr><th>Student Name</th><td>${escHtml(dmcStudent.name)}</td><th>Class / Roll No</th><td>${escHtml(dmcStudent.class)} / ${escHtml(dmcStudent.roll)}</td></tr>
                <tr><th>Father Name</th><td>${escHtml(dmcStudent.father)}</td><th>Mother Name</th><td>${escHtml(dmcStudent.mother)}</td></tr>
                <tr><th>Aadhaar No</th><td>${escHtml(dmcStudent.aadhaar)}</td><th>Parent Phone</th><td>${escHtml(dmcStudent.phone)}</td></tr>
            </table>
            <table class="marks-tbl">
                <thead>
                    <tr><th>Exam</th><th>Subject</th><th>Marks Obtained</th><th>Total Marks</th><th>%</th></tr>
                </thead>
                <tbody>${rowsHtml}</tbody>
            </table>
            <div class="summary">
                <span>Attendance: ${escHtml(dmcStudent.attendance)}</span>
                <span>Overall Percentage: ${escHtml(dmcStudent.overall_pct)}</span>
            </div>
            <div class="sign">
                <span>Class Teacher</span>
                <span>Controller of Examinations</span>
                <span>Principal &amp; Seal</span>
            </div>
        </div>
        <script>window.onload = () => { window.print(); };<\/script>
        </body></html>
    `);
    w.document.close();
}
</script>
</body>
</html>