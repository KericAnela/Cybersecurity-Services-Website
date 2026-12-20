<?php
require_once __DIR__ . '/UserService.php';
require_once __DIR__ . '/../dao/UserDao.php';
require_once __DIR__ . '/../../utils/Logger.php';
require_once __DIR__ . '/../../utils/Roles.php';
require_once __DIR__ . '/../../config/config.php';

use Firebase\JWT\JWT;

class AuthService
{
    private $user_service;
    private $user_dao;

    public function __construct($user_service = null, $user_dao = null)
    {
        $this->user_service = $user_service ?? new UserService();
        $this->user_dao = $user_dao ?? new UserDao();
    }

    private function scalarOrEmpty($value): string
    {
        if (is_scalar($value) || $value === null) {
            return trim((string) $value);
        }
        throw new ValidationException('Invalid field format: expected a string.');
    }

    /** Create a client account and log the user in immediately. */
    public function register($data)
    {
        if (!is_array($data)) {
            throw new ValidationException('Invalid request payload.');
        }

        $email = strtolower($this->scalarOrEmpty($data['email'] ?? ''));

        $rawFullName = $data['full_name'] ?? null;
        if ($rawFullName !== null && $rawFullName !== '') {
            $fullName = $this->scalarOrEmpty($rawFullName);
        } else {
            $firstName = $this->scalarOrEmpty($data['first_name'] ?? '');
            $lastName = $this->scalarOrEmpty($data['last_name'] ?? '');
            $fullName = trim($firstName . ' ' . $lastName);
        }

        $rawUsername = $data['username'] ?? null;
        if ($rawUsername !== null && $rawUsername !== '') {
            $username = $this->scalarOrEmpty($rawUsername);
        } else {
            $emailLocal = $email !== '' ? strstr($email, '@', true) : '';
            $username = is_string($emailLocal) ? $emailLocal : '';
        }

        $password = $data['password'] ?? '';
        if (is_array($password)) {
            throw new ValidationException('Invalid password format.');
        }
        $password = (string) $password;

        if ($fullName === '' || $email === '' || $username === '' || $password === '') {
            throw new ValidationException('Full name, email, username, and password are required.');
        }

        if (isset($data['password_confirm']) && (string) ($data['password_confirm'] ?? '') !== $password) {
            throw new ValidationException('Passwords do not match.');
        }

        $phone = null;
        if (array_key_exists('phone', $data) && $data['phone'] !== null) {
            $phoneVal = $this->scalarOrEmpty($data['phone']);
            $phone = $phoneVal !== '' ? $phoneVal : null;
        }

        $payload = [
            'full_name' => $fullName,
            'email' => $email,
            'username' => $username,
            'password' => $password,
            'phone' => $phone,
            // Never trust a role/account_type sent by the client during registration
            'account_type' => Roles::CLIENT,
        ];

        $userId = $this->user_service->create($payload);
        $user = $this->public_user($this->find_user_by_id($userId));

        if (!is_array($user)) {
            throw new Exception('Failed to load created user.');
        }

        $logId = is_scalar($user['id'] ?? null) ? (string) $user['id'] : 'unknown';
        $logEmail = is_scalar($user['email'] ?? null) ? (string) $user['email'] : '';
        $logRole = is_scalar($user['account_type'] ?? null) ? (string) $user['account_type'] : '';

        Logger::info("REGISTER user={$logId} email={$logEmail} account_type={$logRole}");
        return ['user' => $user, 'token' => $this->create_token($user)];
    }

    /** Authenticate with email or username and password, then issue a JWT. */
    public function login($data)
    {
        if (!is_array($data)) {
            throw new ValidationException('Invalid request payload.');
        }

        $rawIdentifier = $this->scalarOrEmpty($data['email'] ?? $data['identifier'] ?? $data['username'] ?? '');
        $rawPassword = $data['password'] ?? '';
        if (is_array($rawPassword)) {
            throw new ValidationException('Invalid password format.');
        }
        $password = (string) $rawPassword;

        if ($rawIdentifier === '' || $password === '') {
            throw new ValidationException('Email or username and password are required.');
        }

        $isEmail = strpos($rawIdentifier, '@') !== false;
        $identifier = $isEmail ? strtolower($rawIdentifier) : $rawIdentifier;

        $user = $isEmail
            ? $this->find_user_by_email($identifier)
            : $this->find_user_by_email_or_username($identifier);

        if (!is_array($user) || empty($user['password_hash']) || !password_verify($password, (string) $user['password_hash'])) {
            Logger::error("LOGIN FAILED identifier={$rawIdentifier}");
            throw new UnauthorizedException('Invalid credentials.');
        }

        $publicUser = $this->public_user($user);
        $logId = is_scalar($publicUser['id'] ?? null) ? (string) $publicUser['id'] : 'unknown';
        $logRole = is_scalar($publicUser['account_type'] ?? null) ? (string) $publicUser['account_type'] : '';

        Logger::info("LOGIN user={$logId} account_type={$logRole}");
        return ['user' => $publicUser, 'token' => $this->create_token($publicUser)];
    }

    /** The logged-in user's own account. */
    public function get_profile($user_id)
    {
        return $this->public_user($this->find_user_by_id($user_id));
    }

    /** Users may change their full name and phone – NOT their email or account_type. */
    public function update_profile($user_id, $data)
    {
        $current = $this->find_user_by_id($user_id);
        if (!is_array($current)) {
            throw new Exception('User not found.');
        }

        $fullName = array_key_exists('full_name', $data) && $data['full_name'] !== null
            ? $this->scalarOrEmpty($data['full_name'])
            : (string) ($current['full_name'] ?? '');

        if ($fullName === '') {
            throw new ValidationException('Full name cannot be empty.');
        }

        $phone = array_key_exists('phone', $data) ? $data['phone'] : ($current['phone'] ?? null);
        if ($phone !== null) {
            $phoneScalar = $this->scalarOrEmpty($phone);
            $phone = $phoneScalar !== '' ? $phoneScalar : null;
        }

        $changes = [
            'full_name' => $fullName,
            'email' => $current['email'],
            'phone' => $phone,
            'account_type' => $current['account_type'],
        ];

        $this->user_service->update($user_id, $changes);
        return $this->public_user($this->find_user_by_id($user_id));
    }

    private function create_token($user)
    {
        $payload = [
            'user' => [
                'id' => $user['id'],
                'email' => $user['email'],
                'full_name' => $user['full_name'],
                'username' => $user['username'] ?? null,
                'account_type' => $user['account_type'],
            ],
            'iat' => time(),
            'exp' => time() + (int) Config::JWT_EXPIRATION(),
        ];
        return JWT::encode($payload, Config::JWT_SECRET(), 'HS256');
    }

    private function public_user($user)
    {
        if (!is_array($user)) {
            return $user;
        }
        unset($user['password'], $user['password_hash']);
        return $user;
    }

    private function find_user_by_email($email)
    {
        if (method_exists($this->user_dao, 'get_by_email')) {
            return $this->user_dao->get_by_email($email);
        }
        if (method_exists($this->user_service, 'get_by_email')) {
            return $this->user_service->get_by_email($email);
        }
        throw new Exception('get_by_email method is missing on UserDao/BaseDao.');
    }

    private function find_user_by_email_or_username($identifier)
    {
        if (method_exists($this->user_dao, 'getByEmailOrUsername')) {
            return $this->user_dao->getByEmailOrUsername($identifier);
        }
        return $this->find_user_by_email($identifier);
    }

    private function find_user_by_id($id)
    {
        if (method_exists($this->user_dao, 'get_by_id')) {
            return $this->user_dao->get_by_id($id);
        }
        if (method_exists($this->user_dao, 'getById')) {
            return $this->user_dao->getById($id);
        }
        if (method_exists($this->user_service, 'get_by_id')) {
            return $this->user_service->get_by_id($id);
        }
        throw new Exception('get_by_id method is missing on UserDao/BaseDao.');
    }
}