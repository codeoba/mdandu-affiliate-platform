<?php

namespace App;

class Auth
{
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
    }

    public static function user(): ?array
    {
        self::startSession();
        $uid = (int)($_SESSION['user_id'] ?? 0);
        if ($uid <= 0) {
            return null;
        }
        $pdo = Database::connect();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? AND is_active = 1');
        $stmt->execute([$uid]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function login(string $email, string $password): ?array
    {
        self::startSession();
        $pdo = Database::connect();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? AND is_active = 1');
        $stmt->execute([strtolower(trim($email))]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return null;
        }
        $_SESSION['user_id'] = (int)$user['id'];
        return $user;
    }

    public static function register(string $name, string $email, string $phone, string $password, string $role, string $sponsorCode = '', string $location = '', string $payoutMethod = 'M-Pesa', string $payoutAccount = ''): array
    {
        $allowedRoles = ['affiliate', 'merchant', 'buyer'];
        if (!in_array($role, $allowedRoles, true)) {
            $role = 'affiliate';
        }
        $email = strtolower(trim($email));
        $name = trim($name);
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            throw new \InvalidArgumentException('Jaza jina, barua pepe sahihi, na nenosiri lenye herufi 6+.');
        }

        $pdo = Database::connect();
        $exists = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $exists->execute([$email]);
        if ($exists->fetchColumn()) {
            throw new \RuntimeException('Barua pepe hii tayari imesajiliwa.');
        }

        $prefix = strtoupper(preg_replace('/[^A-Z0-9]/i', '', substr($name, 0, 4))) ?: 'USER';
        $refCode = $prefix . strtoupper(bin2hex(random_bytes(2)));
        $apiKey = $role === 'merchant' ? 'mdk_' . strtolower(bin2hex(random_bytes(8))) : '';

        $sponsorId = null;
        $cleanSponsor = strtoupper(trim($sponsorCode));
        if ($cleanSponsor !== '') {
            $sStmt = $pdo->prepare('SELECT id FROM users WHERE ref_code = ? AND is_active = 1');
            $sStmt->execute([$cleanSponsor]);
            $found = (int)$sStmt->fetchColumn();
            if ($found > 0) {
                $sponsorId = $found;
            }
        }

        $stmt = $pdo->prepare('INSERT INTO users (name, email, phone, password_hash, role, ref_code, sponsor_id, api_key, location, payout_method, payout_account, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$name, $email, trim($phone), password_hash($password, PASSWORD_DEFAULT), $role, $refCode, $sponsorId, $apiKey, trim($location), trim($payoutMethod) ?: 'M-Pesa', trim($payoutAccount), time()]);

        $id = (int)$pdo->lastInsertId();
        self::startSession();
        $_SESSION['user_id'] = $id;

        return self::user();
    }

    public static function updateProfile(int $userId, array $data): array
    {
        $name = trim((string)($data['name'] ?? ''));
        $phone = trim((string)($data['phone'] ?? ''));
        $location = trim((string)($data['location'] ?? ''));
        $bio = trim((string)($data['bio'] ?? ''));
        $payoutMethod = trim((string)($data['payout_method'] ?? 'M-Pesa'));
        $payoutAccount = trim((string)($data['payout_account'] ?? ''));
        $avatarUrl = trim((string)($data['avatar_url'] ?? ''));

        if ($name === '') {
            throw new \InvalidArgumentException('Jina haliwezi kuwa tupu.');
        }

        $pdo = Database::connect();
        if ($avatarUrl !== '') {
            $stmt = $pdo->prepare('UPDATE users SET name = ?, phone = ?, location = ?, bio = ?, payout_method = ?, payout_account = ?, avatar_url = ? WHERE id = ?');
            $stmt->execute([$name, $phone, $location, $bio, $payoutMethod, $payoutAccount, $avatarUrl, $userId]);
        } else {
            $stmt = $pdo->prepare('UPDATE users SET name = ?, phone = ?, location = ?, bio = ?, payout_method = ?, payout_account = ? WHERE id = ?');
            $stmt->execute([$name, $phone, $location, $bio, $payoutMethod, $payoutAccount, $userId]);
        }

        $uStmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
        $uStmt->execute([$userId]);
        return $uStmt->fetch();
    }

    public static function changePassword(int $userId, string $currentPassword, string $newPassword): void
    {
        if (strlen($newPassword) < 6) {
            throw new \InvalidArgumentException('Nenosiri jipya lazima liwe na herufi 6 au zaidi.');
        }
        $pdo = Database::connect();
        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $hash = (string)$stmt->fetchColumn();
        if (!password_verify($currentPassword, $hash)) {
            throw new \RuntimeException('Nenosiri la sasa si sahihi.');
        }
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($newPassword, PASSWORD_DEFAULT), $userId]);
    }

    public static function resetPasswordByEmailAndPhone(string $email, string $phone, string $newPassword): void
    {
        $email = strtolower(trim($email));
        $digits = preg_replace('/\D+/', '', $phone);
        $tail = strlen($digits) >= 9 ? substr($digits, -9) : $digits;
        if ($email === '' || $tail === '' || strlen($newPassword) < 6) {
            throw new \InvalidArgumentException('Jaza barua pepe, namba ya simu iliyosajiliwa, na nenosiri jipya (6+).');
        }
        $pdo = Database::connect();
        $stmt = $pdo->prepare('SELECT id, phone FROM users WHERE email = ? AND is_active = 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user) {
            throw new \RuntimeException('Akaunti haikupatikana.');
        }
        $uDigits = preg_replace('/\D+/', '', (string)$user['phone']);
        $uTail = strlen($uDigits) >= 9 ? substr($uDigits, -9) : $uDigits;
        if ($uTail === '' || $uTail !== $tail) {
            throw new \RuntimeException('Namba ya simu hailingani na iliyosajiliwa kwenye akaunti hii.');
        }
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($newPassword, PASSWORD_DEFAULT), (int)$user['id']]);
    }

    public static function logout(): void
    {
        self::startSession();
        $_SESSION = [];
        if (!headers_sent()) {
            session_destroy();
        }
    }

    public static function csrfToken(): string
    {
        self::startSession();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
        }
        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrf(?string $token): bool
    {
        self::startSession();
        $expected = $_SESSION['csrf_token'] ?? '';
        return $expected !== '' && is_string($token) && hash_equals($expected, $token);
    }
}
