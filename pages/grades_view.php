<?php

session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../index.php"); exit; }

$subject_id = (int) ($_GET['subject_id'] ?? 0);
if (!$subject_id) { header("Location: dashboard.php"); exit; }

require_once __DIR__ . '/../classes/Subject.php';

$subject = new Subject();
$subject->subject_id = $subject_id;
$subjectData = $subject->readOne();

if (!$subjectData) { header("Location: dashboard.php"); exit; }

$enrolled = $subject->getEnrolledStudents();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Grades – <?php echo htmlspecialchars($subjectData['subject_name']); ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php require '_nav.php'; ?>

<div class="page-wrapper">

    <div class="card">
        <div class="page-header">
            <div>
                <h2>Grades Overview</h2>
                <p style="color:#888;margin-top:4px;">
                    <?php echo htmlspecialchars($subjectData['subject_code']); ?> –
                    <?php echo htmlspecialchars($subjectData['subject_name']); ?>
                </p>
            </div>
            <a href="dashboard.php" class="btn btn-secondary">← Back</a>
        </div>
    </div>

    <div class="card">
        <?php if (empty($enrolled)): ?>
            <p class="empty-state">No students enrolled in this subject yet.</p>
        <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Student No.</th>
                    <th>Name</th>
                    <th>Lecture Score</th>
                    <th>Lab Score</th>
                    <th>Final Grade</th>
                    <th>Remark</th>
                    <?php if ($_SESSION['role'] == 'teacher'): ?>
                    <th>Action</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php
                $no = 1;
                foreach ($enrolled as $s):
                    $eid        = $s['enrollment_id'];
                    $final      = $subject->calculateFinalGrade($eid);
                    $remark     = $final >= 75 ? 'Passed' : ($final > 0 ? 'Failed' : 'No Grades');
                    $remarkClass= $final >= 75 ? 'badge-success' : ($final > 0 ? 'badge-danger' : 'badge-warning');
                ?>
                <tr>
                    <td><?php echo $no++; ?></td>
                    <td><?php echo htmlspecialchars($s['student_number']); ?></td>
                    <td><?php echo htmlspecialchars($s['name']); ?></td>
                    <td><?php echo $final > 0 ? $final . '%' : '—'; ?></td>
                    <td><?php echo $final > 0 ? $final . '%' : '—'; ?></td>
                    <td><strong><?php echo $final > 0 ? $final . '%' : '—'; ?></strong></td>
                    <td><span class="badge <?php echo $remarkClass; ?>"><?php echo $remark; ?></span></td>
                    <?php if ($_SESSION['role'] == 'teacher'): ?>
                    <td>
                        <a href="grades.php?enrollment_id=<?php echo $eid; ?>" class="btn btn-sm btn-warning">Edit Grades</a>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    
    

</div>
</body>
</html>
