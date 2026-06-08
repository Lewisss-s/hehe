<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit;
}

require_once __DIR__ . '/../classes/Subject.php';
require_once __DIR__ . '/../classes/User.php';

$subject = new Subject();
$msg     = "";
$error   = "";

// --- ADD SUBJECT (Registrar Only) ---
if (isset($_POST['add_subject'])) {
    if ($_SESSION['role'] !== 'registrar') {
        $error = "Access Denied: Only Registrars can add subjects.";
    } else {
        $subject->subject_code = trim($_POST['subject_code']);
        $subject->subject_name = trim($_POST['subject_name']);
        $subject->teacher_id   = (int)$_POST['teacher_id'];

        if ($subject->create()) {
            $msg = "Subject added successfully!";
        } else {
            $error = "Failed to add subject. Subject code may already exist.";
        }
    }
}

// --- DELETE SUBJECT (Registrar Only) ---
if (isset($_GET['delete']) && $_SESSION['role'] === 'registrar') {
    $subject->subject_id = (int)$_GET['delete'];
    if ($subject->delete()) {
        $msg = "Subject deleted successfully!";
    } else {
        $error = "Failed to delete subject.";
    }
}

// Get Teachers List (for adding form)
$user     = new User();
$teachers = $user->readAllTeachers();

// Get Subjects List — registrar sees all, teacher can only see own
if ($_SESSION['role'] === 'registrar') {
    $subjects = $subject->readAll();
} else {
    $subjects = $subject->readByTeacher($_SESSION['user_id']);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Dashboard - Student Grading System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">Grading System</a>
            <div class="d-flex align-items-center gap-3">
                <?php if ($_SESSION['role'] === 'teacher'): ?>
                    <a href="students.php" class="btn btn-sm btn-outline-light">Manage Students</a>
                <?php endif; ?>
                <span class="text-white">
                    Welcome, <strong><?php echo htmlspecialchars($_SESSION['name']); ?></strong>
                    (<?php echo ucfirst($_SESSION['role']); ?>)
                </span>
                <a href="logout.php" class="btn btn-sm btn-outline-light">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Subjects
                <?php if ($_SESSION['role'] === 'teacher'): ?>
                    <small class="text-muted fs-6">— Your Assigned Subjects</small>
                <?php endif; ?>
            </h2>

            <?php if ($_SESSION['role'] === 'registrar'): ?>
                <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addSubjectModal">
                    + Add Subject
                </button>
            <?php else: ?>
                <span class="badge bg-info text-dark fs-6">Teacher View</span>
            <?php endif; ?>
        </div>

        <?php if ($msg): ?><div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>Subject Code</th>
                    <th>Subject Name</th>
                    <th>Assigned Teacher</th>
                    <th>Students</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = 1; while ($row = $subjects->fetch(PDO::FETCH_ASSOC)): ?>
                <?php
                    $count  = (int)$row['student_count'];
                    $status = ($count >= 15 && $count <= 40) ? 'Active' : ($count < 15 ? 'Inactive (< 15)' : 'Over Limit');
                    $badge  = ($count >= 15 && $count <= 40) ? 'success' : 'warning';
                ?>
                <tr>
                    <td><?php echo $i++; ?></td>
                    <td><?php echo htmlspecialchars($row['subject_code']); ?></td>
                    <td><?php echo htmlspecialchars($row['subject_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['teacher_name'] ?? 'Unassigned'); ?></td>
                    <td><?php echo $count; ?>/40</td>
                    <td><span class="badge bg-<?php echo $badge; ?>"><?php echo $status; ?></span></td>
                    <td>
                        <a href="view_subject.php?id=<?php echo $row['subject_id']; ?>" class="btn btn-primary btn-sm">View</a>

                        <?php if ($_SESSION['role'] === 'registrar'): ?>
                            <a href="dashboard.php?delete=<?php echo $row['subject_id']; ?>"
                               class="btn btn-danger btn-sm"
                               onclick="return confirm('Delete this subject and all its data?')">Delete</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <?php if ($_SESSION['role'] === 'registrar'): ?>
        <p class="text-muted small">
            <strong>Note:</strong> Subjects require a minimum of 15 enrolled students before grade entry is activated. Maximum 40 students per subject.
        </p>
        <?php endif; ?>
    </div>

    <!-- Add Subject Modal ( For Registrar Only) -->
    <?php if ($_SESSION['role'] === 'registrar'): ?>
    <div class="modal fade" id="addSubjectModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Subject</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="dashboard.php" method="post">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Subject Code</label>
                            <input type="text" name="subject_code" class="form-control" placeholder="e.g. IT101" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Subject Name</label>
                            <input type="text" name="subject_name" class="form-control" placeholder="e.g. Introduction to Programming" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Assign Teacher</label>
                            <select name="teacher_id" class="form-control" required>
                                <option value="">-- Select Teacher --</option>
                                <?php while ($t = $teachers->fetch(PDO::FETCH_ASSOC)): ?>
                                    <option value="<?php echo $t['user_id']; ?>"><?php echo htmlspecialchars($t['full_name']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_subject" class="btn btn-primary">Save Subject</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
