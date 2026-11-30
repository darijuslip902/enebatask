<?php

namespace App\Services;

use App\HttpException;
use App\Request;
use PDO;

/**
 * Registration, login and sessions.
 * After login the browser gets a random token in an HttpOnly cookie.
 * The database only stores the SHA-256 hash of that token.
 */
class AuthService
{
    public const COOKIE_NAME = 'gv_session';
    public const SESSION_DAYS = 7;

    public function __construct(private PDO $db)
    {
    }

    public function register(string $name, string $email, string $password): array
    {
        $name = trim($name);
        $email = strtolower(trim($email));
        $errors = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            $errors['name'] = 'Name must be between 2 and 80 characters.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
            $errors['email'] = 'Please enter a valid email address.';
        }
        if (strlen($password) < 8 || strlen($password) > 200) {
            $errors['password'] = 'Password must be at least 8 characters.';
        }
        if ($errors) {
            throw new HttpException(422, 'Please fix the highlighted fields.', ['fields' => $errors]);
        }

        $exists = $this->db->prepare('SELECT 1 FROM users WHERE LOWER(email) = :email');
        $exists->execute(['email' => $email]);
        if ($exists->fetchColumn()) {
            throw new HttpException(409, 'An account with this email already exists.', ['fields' => ['email' => 'This email is already registered.']]);
        }

        $stmt = $this->db->prepare(
            'INSERT INTO users (name, email, password_hash) VALUES (:name, :email, :hash) RETURNING id, name, email'
        );
        try {
            $stmt->execute(['name' => $name, 'email' => $email, 'hash' => password_hash($password, PASSWORD_DEFAULT)]);
        } catch (\PDOException $e) {
            // 23505 = unique violation: the same email was registered a moment ago (e.g. double submit).
            if ($e->getCode() === '23505') {
                throw new HttpException(409, 'An account with this email already exists.', ['fields' => ['email' => 'This email is already registered.']]);
            }
            throw $e;
        }
        return self::formatUser($stmt->fetch());
    }

    /** Returns the user if the email and password are correct. */
    public function verifyCredentials(string $email, string $password): array
    {
        $stmt = $this->db->prepare('SELECT id, name, email, password_hash FROM users WHERE LOWER(email) = LOWER(:email)');
        $stmt->execute(['email' => trim($email)]);
        $user = $stmt->fetch();

        // Same message for "no such user" and "wrong password" so attackers cannot discover emails.
        // For unknown emails we still run password_verify on a dummy hash, so both cases take
        // about the same time and response timing does not reveal which emails exist.
        $hash = $user['password_hash'] ?? '$2y$10$1f0aklnQTdOYCfGrFhHP5.I1Z0JWRDFSdK9nS1VsKdAimxtRty1RW';
        if (!password_verify($password, $hash) || !$user) {
            throw new HttpException(401, 'Invalid email or password.');
        }
        return self::formatUser($user);
    }

    /** Creates a session and returns the raw token (to be placed in the cookie). */
    public function createSession(int $userId): string
    {
        $token = bin2hex(random_bytes(32));
        $this->db->prepare('DELETE FROM sessions WHERE expires_at < now()')->execute();
        $this->db->prepare(
            "INSERT INTO sessions (user_id, token_hash, expires_at) VALUES (:user, :hash, now() + interval '" . self::SESSION_DAYS . " days')"
        )->execute(['user' => $userId, 'hash' => hash('sha256', $token)]);
        return $token;
    }

    public function destroySession(?string $token): void
    {
        if ($token) {
            $this->db->prepare('DELETE FROM sessions WHERE token_hash = :hash')->execute(['hash' => hash('sha256', $token)]);
        }
    }

    /** The signed-in user, or null for visitors. */
    public function currentUser(Request $request): ?array
    {
        $token = $request->cookies[self::COOKIE_NAME] ?? null;
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        $stmt = $this->db->prepare(
            'SELECT u.id, u.name, u.email FROM sessions s JOIN users u ON u.id = s.user_id
             WHERE s.token_hash = :hash AND s.expires_at > now()'
        );
        $stmt->execute(['hash' => hash('sha256', $token)]);
        $user = $stmt->fetch();
        return $user ? self::formatUser($user) : null;
    }

    /** Use in protected endpoints: stops the request with 401 if nobody is signed in. */
    public function requireUser(Request $request): array
    {
        return $this->currentUser($request) ?? throw new HttpException(401, 'Please sign in to continue.');
    }

    private static function formatUser(array $row): array
    {
        return ['id' => (int) $row['id'], 'name' => $row['name'], 'email' => $row['email']];
    }
}
