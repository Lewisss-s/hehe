<?php
require_once __DIR__ . '/../config/Database.php';

class Student {
    private $conn;
    private $table_name = "students";

    public $student_id;
    public $student_number;
    public $name;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " (student_number, name) VALUES (:num, :name)";
        $stmt  = $this->conn->prepare($query);
        $stmt->bindParam(":num",  $this->student_number);
        $stmt->bindParam(":name", $this->name);
        try {
            return $stmt->execute();
        } catch (PDOException $e) {
            return false; // Duplicate student_number
        }
    }

    public function readAll() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY name ASC";
        $stmt  = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function readOne() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE student_id = :id";
        $stmt  = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->student_id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $this->student_number = $row['student_number'];
            $this->name           = $row['name'];
        }
        return $row;
    }

    public function update() {
        $query = "UPDATE " . $this->table_name
               . " SET student_number = :num, name = :name WHERE student_id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":num",  $this->student_number);
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":id",   $this->student_id);
        try {
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE student_id = :id";
        $stmt  = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->student_id);
        try {
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }
}
?>
