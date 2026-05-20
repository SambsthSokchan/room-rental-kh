<?php
require_once __DIR__ . '/Database.php';

class User {
    private $conn;
    private $table = "users";

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    public function register($data) {
        $check = $this->conn->prepare(
            "SELECT id FROM users WHERE email = :email"
        );
        $check->execute([
            ':email'      => $data['email']
        ]);
        if ($check->rowCount() > 0) return false;

        $query = "INSERT INTO users
                    (first_name, last_name, email, password, phone, university, role)
                  VALUES
                    (:first_name, :last_name, :email, :password, :phone, :university, :role)";

        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            ':first_name' => $data['first_name'],
            ':last_name'  => $data['last_name'],
            ':email'      => $data['email'],
            ':password'   => password_hash($data['password'], PASSWORD_DEFAULT),
            ':phone'      => $data['phone'] ?? '',
            ':university' => $data['university'] ?? '',
            ':role'       => $data['role'] ?? 'student',
        ]);
    }

    public function login($email, $password) {
        $stmt = $this->conn->prepare(
            "SELECT * FROM users WHERE email = :email LIMIT 1"
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }
        return false;
    }

    public function getUserById($id) {
        $stmt = $this->conn->prepare(
            "SELECT id, first_name, last_name, email, phone, university, profile_image, role
             FROM users WHERE id = :id LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>
