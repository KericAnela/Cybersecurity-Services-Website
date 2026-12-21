<?php
require_once __DIR__ . '/BaseDao.php';

class UserDao extends BaseDao {

    public function __construct() {
        parent::__construct('users', [
            'full_name',
            'email',
            'username',
            'password_hash',
            'phone',
            'account_type'
        ]);
    }

    public function get_all() {
        return $this->getAll();
    }

    public function get_by_id($id) {
        return $this->getById($id);
    }

    public function get_by_email($email) {
        $sql = "SELECT * FROM users WHERE email = :email LIMIT 1";
        $stmt = self::connection()->prepare($sql);
        $stmt->execute(['email' => $email]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    public function getByEmailOrUsername($identifier) {
        $sql = "SELECT * FROM users WHERE email = :email OR username = :username LIMIT 1";
        $stmt = self::connection()->prepare($sql);
        $stmt->execute([
            'email' => $identifier,
            'username' => $identifier
        ]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    // Create (POST)
    public function create($data) {
        $conn = self::connection();
        $sql = "INSERT INTO users (full_name, email, username, password_hash, phone, account_type)
                VALUES (:full_name, :email, :username, :password_hash, :phone, :account_type)";

        $stmt = $conn->prepare($sql);
        $stmt->execute([
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'username' => $data['username'],
            'password_hash' => $data['password_hash'],
            'phone' => $data['phone'] ?? null,
            'account_type' => $data['account_type']
        ]);

        $id = $conn->lastInsertId();
        return $this->get_by_id($id);
    }

    // Update (PUT/PATCH)
    public function update($id, $data) {
        $conn = self::connection();
        $sql = "UPDATE users
                SET full_name = :full_name,
                    email = :email,
                    phone = :phone,
                    account_type = :account_type
                WHERE id = :id";

        $stmt = $conn->prepare($sql);
        $stmt->execute([
            'id' => $id,
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'account_type' => $data['account_type']
        ]);

        return $this->get_by_id($id);
    }
}
