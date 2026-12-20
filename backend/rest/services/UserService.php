<?php
require_once __DIR__ . '/BaseService.php';
require_once __DIR__ . '/../dao/UserDao.php';

class UserService extends BaseService {

    private const ALLOWED_ACCOUNT_TYPES = ['client', 'analyst', 'admin'];

    public function __construct() {
        parent::__construct(new UserDao());
        $this->entity_name = 'User';
    }

    private function normalizeAccountType($value): string {
        $normalized = strtolower(trim((string) ($value ?? '')));
        if ($normalized === '' || !in_array($normalized, self::ALLOWED_ACCOUNT_TYPES, true)) {
            throw new ValidationException("Account type is required and must be one of: " . implode(', ', self::ALLOWED_ACCOUNT_TYPES) . ".");
        }
        return $normalized;
    }

    public function create($data) {
        if (empty(trim((string) ($data['full_name'] ?? '')))) {
            throw new ValidationException("Full name is required.");
        }
        if (empty(trim((string) ($data['email'] ?? '')))) {
            throw new ValidationException("Email address is required.");
        }
        if (empty(trim((string) ($data['username'] ?? '')))) {
            throw new ValidationException("Username is required.");
        }

        $data['full_name'] = trim((string) $data['full_name']);
        $data['email'] = strtolower(trim((string) $data['email']));
        $data['username'] = trim((string) $data['username']);
        $data['account_type'] = $this->normalizeAccountType($data['account_type'] ?? null);

        if (isset($data['phone']) && trim((string) $data['phone']) === '') {
            $data['phone'] = null;
        } elseif (isset($data['phone'])) {
            $data['phone'] = trim((string) $data['phone']);
        }

        if (empty($data['password_hash']) && !empty($data['password'])) {
            $data['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        if (empty($data['password_hash'])) {
            throw new ValidationException("Password is required.");
        }

        unset($data['password']);

        return $this->dao->create($data);
    }

    public function update($id, $data) {
        $this->get_by_id($id);

        if (empty(trim((string) ($data['full_name'] ?? '')))) {
            throw new ValidationException("Full name is required for update.");
        }
        if (empty(trim((string) ($data['email'] ?? '')))) {
            throw new ValidationException("Email address is required for update.");
        }

        $data['full_name'] = trim((string) $data['full_name']);
        $data['email'] = strtolower(trim((string) $data['email']));
        $data['account_type'] = $this->normalizeAccountType($data['account_type'] ?? null);

        if (isset($data['phone']) && trim((string) $data['phone']) === '') {
            $data['phone'] = null;
        } elseif (isset($data['phone'])) {
            $data['phone'] = trim((string) $data['phone']);
        }

        return $this->dao->update($id, $data);
    }
}
