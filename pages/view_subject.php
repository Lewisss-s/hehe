<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit;
}

$subject_id = (int)($_GET['id'] ?? 0);
if ($subject_id <= 0) {
    header("Location: dashboard.php");
    exit;
}

$msg   = "";
$error = "";

require_once __DIR__ . '/../classes/Subject.php';
require_once __DIR__ . '/../classes/Student.php';

$subject = new Subject();
$subject->subject_id = $subject_id;
$subjectData = $subject->readOne();

if (!$subjectData) {
    header("Location: dashboard.php");
    exit;
}

// Teachers can only manage their own subject
if ($_SESSION['role'] === 'teacher' && $subjectData['teacher_id'] != $_SESSION['user_id']) {
    echo "<script>alert('Access Denied: This is not your subject.'); window.location='dashboard.php';</script>";
    exit;
}

// --- ENROLL STUDENT (Teacher Only) ---
if (isset($_POST['enroll_student']) && $_SESSION['role'] === 'teacher') {
    $sid = (int)$_POST['student_id'];
    $subject->subject_id = $subject_id;
    $result = $subject->enrollStudent($sid);
    if (isset($result['success'])) {
        $msg = "Student enrolled successfully!";
    } else {
        $error = $result['error'] ?? "Failed to enroll student.";
    }
}

// --- UNENROLL STUDENT (Teacher Only) ---
if (isset($_GET['unenroll']) && $_SESSION['role'] === 'teacher') {
    $subject->subject_id = $subject_id;
    if ($subject->unenrollStudent((int)$_GET['unenroll'])) {
        $msg = "Student removed from subject.";
    } else {
        $error = "Failed to remove student.";
    }
}

$limitCheck   = $subject->checkStudentLimit();
$studentCount = $subject->getStudentCount();

// to fetch enrolled students into array 
$enrolledStmt = $subject->getEnrolledStudents();
$enrolledRows = $enrolledStmt->fetchAll(PDO::FETCH_ASSOC);
$studentObj  = new Student();
$allStudents = $studentObj->readAll()->fetchAll(PDO::FETCH_ASSOC);

// Building a list of already-enrolled student IDs
$enrolledIds = array_column($enrolledRows, 'student_id');
?>
<!DOCTYPE html>
<html>
<head>
    <title>View Subject - Student Grading System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">&#8592; Back to Dashboard</a>
            <div class="d-flex align-items-center gap-3">
                <span class="text-white">User: <?php echo htmlspecialchars($_SESSION['name']); ?></span>
                <a href="logout.php" class="btn btn-sm btn-outline-danger">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">

        <!-- Subject Header -->
        <div class="card mb-4">
            <div class="card-body">
                <h2><?php echo htmlspecialchars($subject->subject_name); ?></h2>
                <p class="text-muted mb-2">Subject Code: <strong><?php echo htmlspecialchars($subject->subject_code); ?></strong></p>
                <p class="text-muted mb-2">Teacher: <strong><?php echo htmlspecialchars($subjectData['teacher_name'] ?? 'Unassigned'); ?></strong></p>

                <div class="alert <?php echo ($limitCheck['status'] === 'ok') ? 'alert-success' : 'alert-warning'; ?> mb-0">
                    <strong>Student Count Status:</strong> <?php echo htmlspecialchars($limitCheck['msg']); ?>
                    <br><small>Rule: 15–40 students per subject. Grade entry is locked until minimum 15 students are enrolled.</small>
                </div>
            </div>
        </div>

        <?php if ($msg): ?><div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

        <!-- Enrolled Students Table -->
        <div class="card">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Enrolled Students</h5>
                <span class="badge bg-light text-dark"><?php echo $studentCount; ?> / 40</span>
            </div>
            <div class="card-body">
                <?php if (empty($enrolledRows)): ?>
                    <div class="alert alert-warning mb-0">No students enrolled yet.</div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>Student Number</th>
                                <th>Student Name</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; foreach ($enrolledRows as $row): ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td><?php echo htmlspecialchars($row['student_number']); ?></td>
                                <td><?php echo htmlspecialchars($row['name']); ?></td>
                                <td>
                                    <?php if ($_SESSION['role'] === 'teacher'): ?>
                                        <?php if ($limitCheck['status'] === 'ok'): ?>
                                            <a href="grades.php?enrollment_id=<?php echo $row['enrollment_id']; ?>&subject_id=<?php echo $subject_id; ?>"
                                               class="btn btn-warning btn-sm">Enter Grades</a>
                                        <?php else: ?>
                                            <span class="text-muted small">Grades locked (need 15+ students)</span>
                                        <?php endif; ?>
                                        <a href="view_subject.php?id=<?php echo $subject_id; ?>&unenroll=<?php echo $row['enrollment_id']; ?>"
                                           class="btn btn-danger btn-sm"
                                           onclick="return confirm('Remove this student from the subject?')">Remove</a>
                                    <?php else: ?>
                                        <span class="text-muted">View Only</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Enroll Student Form (Teacher Only) -->
        <?php if ($_SESSION['role'] === 'teacher'): ?>
        <div class="card mt-4">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0">Enroll Student into this Subject</h5>
            </div>
            <div class="card-body">
                <?php if ($studentCount >= 40): ?>
                    <div class="alert alert-danger">Maximum enrollment reached (40 students). Cannot enroll more.</div>
                <?php else: ?>
                <form method="post" class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Select Student</label>
                        <select name="student_id" class="form-control" required>
                            <option value="">-- Select Student --</option>
                            <?php foreach ($allStudents as $s): ?>
                                <?php if (!in_array($s['student_id'], $enrolledIds)): ?>
                                <option value="<?php echo $s['student_id']; ?>">
                                    <?php echo htmlspecialchars($s['student_number'] . ' — ' . $s['name']); ?>
                                </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" name="enroll_student" class="btn btn-success w-100">Enroll Student</button>
                    </div>
                </form>
                <small class="text-muted mt-2 d-block">
                    Students must be added in <a href="students.php">Manage Students</a> first before they can be enrolled here.
                </small>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="mt-4 mb-5">
            <a href="dashboard.php" class="btn btn-secondary btn-lg">&#8592; Back to Dashboard</a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
