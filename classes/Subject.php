<?php
require_once __DIR__ . '/../config/Database.php';

class Subject {
    private $conn;
    private $table_name  = "subjects";
    private $enroll_table = "enrollments";
    private $grade_table  = "grades";

    public $subject_id;
    public $subject_code;
    public $subject_name;
    public $teacher_id;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    // --- CREATE ---
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " (subject_code, subject_name, teacher_id) VALUES (:code, :name, :tid)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":code", $this->subject_code);
        $stmt->bindParam(":name", $this->subject_name);
        $stmt->bindParam(":tid", $this->teacher_id);
        try {
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    // --- READ ALL ---
    public function readAll() {
        $query = "SELECT s.*, u.full_name AS teacher_name,
                    (SELECT COUNT(*) FROM enrollments e WHERE e.subject_id = s.subject_id) AS student_count
                  FROM " . $this->table_name . " s
                  LEFT JOIN users u ON s.teacher_id = u.user_id
                  ORDER BY s.subject_id DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // --- READ ALL FOR TEACHER ---
    public function readByTeacher($teacher_id) {
        $query = "SELECT s.*, u.full_name AS teacher_name,
                    (SELECT COUNT(*) FROM enrollments e WHERE e.subject_id = s.subject_id) AS student_count
                  FROM " . $this->table_name . " s
                  LEFT JOIN users u ON s.teacher_id = u.user_id
                  WHERE s.teacher_id = :tid
                  ORDER BY s.subject_id DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":tid", $teacher_id);
        $stmt->execute();
        return $stmt;
    }

    // --- READ ONE ---
    public function readOne() {
        $query = "SELECT s.*, u.full_name AS teacher_name FROM " . $this->table_name . " s LEFT JOIN users u ON s.teacher_id = u.user_id WHERE s.subject_id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->subject_id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $this->subject_code  = $row['subject_code'];
            $this->subject_name  = $row['subject_name'];
            $this->teacher_id    = $row['teacher_id'];
        }
        return $row;
    }

    // --- UPDATE ---
    public function update() {
        $query = "UPDATE " . $this->table_name . " SET subject_code = :code, subject_name = :name, teacher_id = :tid WHERE subject_id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":code", $this->subject_code);
        $stmt->bindParam(":name", $this->subject_name);
        $stmt->bindParam(":tid", $this->teacher_id);
        $stmt->bindParam(":id", $this->subject_id);
        return $stmt->execute();
    }

    // --- DELETE (cascades to enrollments and grades via FK) ---
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE subject_id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->subject_id);
        return $stmt->execute();
    }

    // --- ENROLL STUDENT (max 40 per subject) ---
    public function enrollStudent($student_id) {
        // Check duplicate
        $check = "SELECT enrollment_id FROM " . $this->enroll_table . " WHERE subject_id = :sub AND student_id = :stu";
        $stmtCheck = $this->conn->prepare($check);
        $stmtCheck->bindParam(":sub", $this->subject_id);
        $stmtCheck->bindParam(":stu", $student_id);
        $stmtCheck->execute();
        if ($stmtCheck->rowCount() > 0) return ["error" => "Student is already enrolled in this subject."];

        // Check max limit (40)
        $count = $this->getStudentCount();
        if ($count >= 40) return ["error" => "Enrollment limit reached. Maximum 40 students per subject."];

        $query = "INSERT INTO " . $this->enroll_table . " (student_id, subject_id) VALUES (:stu, :sub)";
        $stmt  = $this->conn->prepare($query);
        $stmt->bindParam(":stu", $student_id);
        $stmt->bindParam(":sub", $this->subject_id);

        if ($stmt->execute()) {
            $last_id    = $this->conn->lastInsertId();
            $gradeQuery = "INSERT INTO " . $this->grade_table . " (enrollment_id) VALUES (:eid)";
            $gradeStmt  = $this->conn->prepare($gradeQuery);
            $gradeStmt->bindParam(":eid", $last_id);
            $gradeStmt->execute();
            return ["success" => true];
        }
        return ["error" => "Failed to enroll student."];
    }

    // --- UNENROLL STUDENT ---
    public function unenrollStudent($enrollment_id) {
        $query = "DELETE FROM " . $this->enroll_table . " WHERE enrollment_id = :eid AND subject_id = :sid";
        $stmt  = $this->conn->prepare($query);
        $stmt->bindParam(":eid", $enrollment_id);
        $stmt->bindParam(":sid", $this->subject_id);
        return $stmt->execute();
    }

    // --- GET ENROLLED STUDENTS ---
    public function getEnrolledStudents() {
        $query = "SELECT e.enrollment_id, s.student_id, s.name, s.student_number
                  FROM " . $this->enroll_table . " e
                  JOIN students s ON e.student_id = s.student_id
                  WHERE e.subject_id = :sid
                  ORDER BY s.name ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":sid", $this->subject_id);
        $stmt->execute();
        return $stmt;
    }

    // --- GET STUDENT COUNT ---
    public function getStudentCount() {
        $query = "SELECT COUNT(*) AS total FROM " . $this->enroll_table . " WHERE subject_id = :sid";
        $stmt  = $this->conn->prepare($query);
        $stmt->bindParam(":sid", $this->subject_id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)$row['total'];
    }

    // --- VALIDATION (15-40 Students per subject) ---
    public function checkStudentLimit() {
        $count = $this->getStudentCount();
        if ($count < 15) return ["status" => "fail", "msg" => "Low enrollment: $count student(s). Minimum 15 required to activate grading.", "count" => $count];
        if ($count > 40) return ["status" => "fail", "msg" => "Over limit: $count students. Maximum 40 allowed.", "count" => $count];
        return ["status" => "ok", "msg" => "Valid enrollment ($count students)", "count" => $count];
    }

    // --- CALCULATE FINAL GRADE ---
    public function calculateFinalGrade($enrollment_id) {
        $query = "SELECT * FROM " . $this->grade_table . " WHERE enrollment_id = :eid";
        $stmt  = $this->conn->prepare($query);
        $stmt->bindParam(":eid", $enrollment_id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) return 0;

        // Lecture components (each out of 100)
        $lec_midterm      = (float)$row['lec_midterm'];
        $lec_final        = (float)$row['lec_final'];
        $lec_attendance   = (float)$row['lec_attendance'];
        $lec_output       = (float)$row['lec_output'];
        $lec_quiz         = (float)$row['lec_quiz'];
        $lec_participation= (float)$row['lec_participation'];

        // Laboratory components (each out of 100)
        $lab_reports    = (float)$row['lab_reports'];
        $lab_exam       = (float)$row['lab_exam'];
        $lab_attendance = (float)$row['lab_attendance'];

        // Lecture score (weights sum to 1.00 within lecture)
        $lec_score = ($lec_midterm * 0.20) + ($lec_final * 0.20) + ($lec_attendance * 0.10)
                   + ($lec_output * 0.25)  + ($lec_quiz * 0.15)  + ($lec_participation * 0.10);

        // Lab score (weights sum to 1.00 within lab)
        $lab_score = ($lab_reports * 0.50) + ($lab_exam * 0.30) + ($lab_attendance * 0.20);

        // Final grade: lecture is 60%, lab is 40%
        $final_grade = ($lec_score * 0.60) + ($lab_score * 0.40);

        return round($final_grade, 2);
    }

    // --- SAVE GRADES ---
    public function saveGrades($enrollment_id, $data) {
        // Verify enrollment belongs to correct subject
        $check = "SELECT enrollment_id FROM " . $this->enroll_table . " WHERE enrollment_id = :eid AND subject_id = :sid";
        $stmtC = $this->conn->prepare($check);
        $stmtC->bindParam(":eid", $enrollment_id);
        $stmtC->bindParam(":sid", $this->subject_id);
        $stmtC->execute();
        if ($stmtC->rowCount() == 0) return false;

        // Check minimum 15 students before allowing grade entry
        $count = $this->getStudentCount();
        if ($count < 15) return false;

        $query = "UPDATE " . $this->grade_table . " SET
            lec_midterm       = :mid,  lec_final       = :fin,  lec_attendance   = :att,
            lec_output        = :out,  lec_quiz        = :quiz, lec_participation = :part,
            lab_reports       = :lrep, lab_exam        = :lex,  lab_attendance   = :latt
            WHERE enrollment_id = :eid";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":mid",  $data['lec_midterm']);
        $stmt->bindParam(":fin",  $data['lec_final']);
        $stmt->bindParam(":att",  $data['lec_attendance']);
        $stmt->bindParam(":out",  $data['lec_output']);
        $stmt->bindParam(":quiz", $data['lec_quiz']);
        $stmt->bindParam(":part", $data['lec_participation']);
        $stmt->bindParam(":lrep", $data['lab_reports']);
        $stmt->bindParam(":lex",  $data['lab_exam']);
        $stmt->bindParam(":latt", $data['lab_attendance']);
        $stmt->bindParam(":eid",  $enrollment_id);
        return $stmt->execute();
    }

    // --- GET ALL GRADES FOR SUBJECT (for export) ---
    public function getAllGradesForSubject() {
        $query = "SELECT s.student_number, s.name AS student_name, sub.subject_code, sub.subject_name,
                         g.lec_midterm, g.lec_final, g.lec_attendance, g.lec_output, g.lec_quiz, g.lec_participation,
                         g.lab_reports, g.lab_exam, g.lab_attendance, e.enrollment_id
                  FROM enrollments e
                  JOIN students s   ON e.student_id  = s.student_id
                  JOIN subjects sub ON e.subject_id  = sub.subject_id
                  LEFT JOIN grades g ON e.enrollment_id = g.enrollment_id
                  WHERE e.subject_id = :sid
                  ORDER BY s.name ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":sid", $this->subject_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
