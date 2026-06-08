<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit;
}
// Only teachers manage students
if ($_SESSION['role'] !== 'teacher') {
    echo "<script>alert('Access Denied: Only Teachers can manage students.'); window.location='dashboard.php';</script>";
    exit;
}

require_once __DIR__ . '/../classes/Student.php';

$student = new Student();
$msg     = "";
$error   = "";
$editRow = null;

// --- ADD STUDENT ---
if (isset($_POST['add_student'])) {
    $student->student_number = trim($_POST['student_number']);
    $student->name           = trim($_POST['name']);
    if ($student->create()) {
        $msg = "Student added successfully!";
    } else {
        $error = "Failed to add student. Student number may already exist.";
    }
}

// --- UPDATE STUDENT ---
if (isset($_POST['update_student'])) {
    $student->student_id     = (int)$_POST['student_id'];
    $student->student_number = trim($_POST['student_number']);
    $student->name           = trim($_POST['name']);
    if ($student->update()) {
        $msg = "Student updated successfully!";
    } else {
        $error = "Failed to update student.";
    }
}

// --- DELETE STUDENT ---
if (isset($_GET['delete'])) {
    $student->student_id = (int)$_GET['delete'];
    if ($student->delete()) {
        $msg = "Student deleted successfully!";
    } else {
        $error = "Failed to delete student. They may be enrolled in a subject.";
    }
}

// --- LOAD FOR EDIT ---
if (isset($_GET['edit'])) {
    $student->student_id = (int)$_GET['edit'];
    $editRow = $student->readOne();
}

$students = $student->readAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Students - Student Grading System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">Back to Dashboard</a>
            <span class="text-white">Teacher: <?php echo htmlspecialchars($_SESSION['name']); ?></span>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Student Management</h2>
            <?php if (!$editRow): ?>
                <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addStudentModal">+ Add Student</button>
            <?php endif; ?>
        </div>

        <?php if ($msg): ?><div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

        <!-- Edit Form -->
        <?php if ($editRow): ?>
        <div class="card mb-4 border-warning">
            <div class="card-header bg-warning text-dark"><h5>Edit Student</h5></div>
            <div class="card-body">
                <form action="students.php" method="post">
                    <input type="hidden" name="student_id" value="<?php echo $editRow['student_id']; ?>">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label">Student Number</label>
                            <input type="text" name="student_number" class="form-control"
                                   value="<?php echo htmlspecialchars($editRow['student_number']); ?>" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="name" class="form-control"
                                   value="<?php echo htmlspecialchars($editRow['name']); ?>" required>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" name="update_student" class="btn btn-warning w-100">Update</button>
                        </div>
                    </div>
                </form>
                <a href="students.php" class="btn btn-secondary mt-2">Cancel</a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Students Table -->
        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>Student Number</th>
                    <th>Full Name</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = 1; while ($row = $students->fetch(PDO::FETCH_ASSOC)): ?>
                <tr>
                    <td><?php echo $i++; ?></td>
                    <td><?php echo htmlspecialchars($row['student_number']); ?></td>
                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                    <td>
                        <a href="students.php?edit=<?php echo $row['student_id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                        <a href="students.php?delete=<?php echo $row['student_id']; ?>"
                           class="btn btn-danger btn-sm"
                           onclick="return confirm('Delete this student? This will remove them from all enrollments.')">Delete</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- Add Student Modal -->
    <div class="modal fade" id="addStudentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Student</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="students.php" method="post">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Student Number</label>
                            <input type="text" name="student_number" class="form-control" placeholder="e.g. 2024-00001" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="name" class="form-control" placeholder="Juan Dela Cruz" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_student" class="btn btn-success">Save Student</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
