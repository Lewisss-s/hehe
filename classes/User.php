<?php
require_once __DIR__ . '/../config/Database.php';

class User {
    private $conn;
    private $table_name = "users";

    public $user_id;
    public $username;
    public $password;
    public $full_name;
    public $role;

    public $db_error = ""; // Holds the last error message for callers

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    public function login() {
        $query = "SELECT user_id, username, password, full_name, role FROM "
               . $this->table_name
               . " WHERE username = :username LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $clean = htmlspecialchars(strip_tags($this->username));
        $stmt->bindParam(":username", $clean);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row && password_verify($this->password, $row['password'])) {
            $this->user_id   = $row['user_id'];
            $this->role      = $row['role'];
            $this->full_name = $row['full_name'];
            return true;
        }
        return false;
    }

    /**
     * Returns true on success.
     * On failure sets $this->db_error and returns false.
     */
    public function register($new_username, $new_password, $full_name, $role) {
        // Validate role value explicitly (only accept known roles)
        if (!in_array($role, ['teacher', 'registrar'])) {
            $this->db_error = "Invalid role selected.";
            return false;
        }

        $query = "INSERT INTO " . $this->table_name
               . " (username, password, full_name, role) VALUES (:uname, :pass, :name, :role)";
        $stmt = $this->conn->prepare($query);

        $pass_hash = password_hash($new_password, PASSWORD_DEFAULT);

        $stmt->bindParam(":uname", $new_username);
        $stmt->bindParam(":pass",  $pass_hash);
        $stmt->bindParam(":name",  $full_name);
        $stmt->bindParam(":role",  $role);

        try {
            return $stmt->execute();
        } catch (PDOException $e) {
            // Duplicate username → SQLSTATE 23000
            if ($e->getCode() == 23000) {
                $this->db_error = "Username already exists. Please choose a different username.";
            } else {
                $this->db_error = "Database error: " . $e->getMessage();
            }
            return false;
        }
    }

    public function readAllTeachers() {
        $query = "SELECT user_id, full_name, username FROM "
               . $this->table_name
               . " WHERE role = 'teacher' ORDER BY full_name ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }
}
?>
