<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit;
}

// Only Teachers can record grades
if ($_SESSION['role'] !== 'teacher') {
    echo "<script>alert('Access Denied: Only Teachers can record grades.'); window.location='dashboard.php';</script>";
    exit;
}

require_once __DIR__ . '/../classes/Subject.php';
require_once __DIR__ . '/../config/Database.php';

$msg         = "";
$error       = "";
$enrollment_id = (int)($_GET['enrollment_id'] ?? $_POST['enrollment_id'] ?? 0);
$subject_id    = (int)($_GET['subject_id']    ?? $_POST['subject_id']    ?? 0);

if ($enrollment_id <= 0 || $subject_id <= 0) {
    header("Location: dashboard.php");
    exit;
}

$subj = new Subject();
$subj->subject_id = $subject_id;

$subjectData = $subj->readOne();
if (!$subjectData || $subjectData['teacher_id'] != $_SESSION['user_id']) {
    echo "<script>alert('Access Denied: This is not your subject.'); window.location='dashboard.php';</script>";
    exit;
}

// Check minimum student count
$limitCheck = $subj->checkStudentLimit();
if ($limitCheck['status'] !== 'ok') {
    echo "<script>alert('Grade entry is locked: " . addslashes($limitCheck['msg']) . "'); window.location='view_subject.php?id=$subject_id';</script>";
    exit;
}

// Handle Grade Save
if (isset($_POST['save_grade'])) {
    if ($subj->saveGrades($enrollment_id, $_POST)) {
        $msg = "Grades saved successfully!";
    } else {
        $error = "Failed to save grades.";
    }
}

$db = new Database();
$conn = $db->getConnection();

// Get Student Info
$q = "SELECT s.name, sub.subject_name, sub.subject_id
      FROM enrollments e
      JOIN students s   ON e.student_id  = s.student_id
      JOIN subjects sub ON e.subject_id  = sub.subject_id
      WHERE e.enrollment_id = :eid AND e.subject_id = :sid";
$stmt = $conn->prepare($q);
$stmt->bindParam(":eid", $enrollment_id);
$stmt->bindParam(":sid", $subject_id);
$stmt->execute();
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    header("Location: dashboard.php");
    exit;
}

// Get Existing Grades
$q2   = "SELECT * FROM grades WHERE enrollment_id = :eid";
$stmt2 = $conn->prepare($q2);
$stmt2->bindParam(":eid", $enrollment_id);
$stmt2->execute();
$grade = $stmt2->fetch(PDO::FETCH_ASSOC);

$final_grade = $subj->calculateFinalGrade($enrollment_id);

// Grade to numerical equivalent
function gradeEquivalent($fg) {
    if ($fg >= 97) return "1.00";
    if ($fg >= 94) return "1.25";
    if ($fg >= 91) return "1.50";
    if ($fg >= 88) return "1.75";
    if ($fg >= 85) return "2.00";
    if ($fg >= 82) return "2.25";
    if ($fg >= 79) return "2.50";
    if ($fg >= 76) return "2.75";
    if ($fg >= 75) return "3.00";
    return "5.00 (Failed)";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Record Grades - Student Grading System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="view_subject.php?id=<?php echo $subject_id; ?>">&#8592; Back to Subject</a>
            <span class="text-white">Teacher Mode — Grade Entry</span>
        </div>
    </nav>

    <div class="container mt-4">
        <h2>&#128221; Grade Entry</h2>
        <h4 class="text-primary">Student: <?php echo htmlspecialchars($student['name']); ?></h4>
        <h5 class="text-muted">Subject: <?php echo htmlspecialchars($student['subject_name']); ?></h5>

        <?php if ($msg): ?><div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

        <form action="grades.php" method="post">
            <input type="hidden" name="enrollment_id" value="<?php echo $enrollment_id; ?>">
            <input type="hidden" name="subject_id"    value="<?php echo $subject_id; ?>">

            <div class="row mt-4">
                <!-- LECTURE (60%) -->
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">&#128218; Lecture (60% of Final Grade)</h5>
                        </div>
                        <div class="card-body">
                            <?php
                            $lecFields = [
                                'lec_midterm'      => ['Midterm Exam',         '20%'],
                                'lec_final'        => ['Final Exam',           '20%'],
                                'lec_attendance'   => ['Attendance',           '10%'],
                                'lec_output'       => ['Output / Portfolio',   '25%'],
                                'lec_quiz'         => ['Quiz / Long Exam',     '15%'],
                                'lec_participation'=> ['Class Participation',  '10%'],
                            ];
                            foreach ($lecFields as $field => [$label, $weight]):
                            ?>
                            <div class="mb-2">
                                <label class="form-label"><?php echo $label; ?> <span class="text-muted">(<?php echo $weight; ?>)</span></label>
                                <input type="number" name="<?php echo $field; ?>" class="form-control"
                                       value="<?php echo htmlspecialchars($grade[$field] ?? '0'); ?>"
                                       step="0.01" min="0" max="100" required>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- LABORATORY (40%) -->
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0">&#128300; Laboratory (40% of Final Grade)</h5>
                        </div>
                        <div class="card-body">
                            <?php
                            $labFields = [
                                'lab_reports'    => ['Laboratory Reports',        '50%'],
                                'lab_exam'       => ['Practical Exam',            '30%'],
                                'lab_attendance' => ['Attendance / Participation', '20%'],
                            ];
                            foreach ($labFields as $field => [$label, $weight]):
                            ?>
                            <div class="mb-2">
                                <label class="form-label"><?php echo $label; ?> <span class="text-muted">(<?php echo $weight; ?>)</span></label>
                                <input type="number" name="<?php echo $field; ?>" class="form-control"
                                       value="<?php echo htmlspecialchars($grade[$field] ?? '0'); ?>"
                                       step="0.01" min="0" max="100" required>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Grade Preview (read-only) -->
                        <div class="card-footer bg-light">
                            <h6 class="text-muted">Grade Formula Preview</h6>
                            <ul class="small text-muted mb-0">
                                <li>Lecture Score = (Midterm×20% + Final×20% + Attendance×10% + Output×25% + Quiz×15% + Participation×10%) × 60%</li>
                                <li>Lab Score = (Reports×50% + Exam×30% + Attendance×20%) × 40%</li>
                                <li>Final Grade = Lecture Score + Lab Score</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" name="save_grade" class="btn btn-primary btn-lg">&#128190; Save Grades</button>
                <a href="view_subject.php?id=<?php echo $subject_id; ?>" class="btn btn-secondary btn-lg">Cancel</a>
            </div>
        </form>

        <?php if ($final_grade > 0): ?>
        <div class="alert alert-info mt-4">
            <div class="row">
                <div class="col-md-6">
                    <h4>&#127941; Calculated Final Grade: <strong><?php echo $final_grade; ?>%</strong></h4>
                    <h5>Numerical Equivalent: <strong><?php echo gradeEquivalent($final_grade); ?></strong></h5>
                </div>
                <div class="col-md-6">
                    <div class="progress mt-2" style="height: 30px;">
                        <div class="progress-bar <?php echo $final_grade >= 75 ? 'bg-success' : 'bg-danger'; ?>"
                             style="width: <?php echo min($final_grade, 100); ?>%">
                            <?php echo $final_grade; ?>%
                        </div>
                    </div>
                    <small class="text-muted"><?php echo $final_grade >= 75 ? '&#10003; Passing' : '&#10007; Below passing (75%)'; ?></small>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
