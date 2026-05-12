<?php

/*
    auth.php - lightweight auth/session helpers for splunkr.
*/

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('splunkr_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function current_user() {
    return $_SESSION['user'] ?? null;
}

function is_logged_in() {
    return current_user() !== null;
}

function find_user_by_username($username) {
    global $pdo;

    $stmt = $pdo->prepare('SELECT id, username, email, password_hash, created_at, is_admin FROM users WHERE username = :username LIMIT 1');
    $stmt->bindValue(':username', $username, PDO::PARAM_STR);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function find_user_by_email($email) {
    global $pdo;

    $stmt = $pdo->prepare('SELECT id, username, email, password_hash, created_at, is_admin FROM users WHERE email = :email LIMIT 1');
    $stmt->bindValue(':email', $email, PDO::PARAM_STR);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function register_user($username, $email, $password, $inviteCode = '') {
    global $pdo;

    if (find_user_by_username($username) || find_user_by_email($email)) {
        return ['ok' => false, 'error' => 'Username or email is already in use.'];
    }

    $inviteCode = function_exists('normalize_invite_code') ? normalize_invite_code((string) $inviteCode) : trim((string) $inviteCode);
    $signupOpen = function_exists('is_public_signup_enabled') ? is_public_signup_enabled() : true;

    if (!$signupOpen && $inviteCode === '') {
        return ['ok' => false, 'error' => 'An invite code is required to register right now.'];
    }

    if ($inviteCode !== '') {
        $invite = $pdo->prepare('SELECT id, redeemed_by FROM invite_codes WHERE code = :code LIMIT 1');
        $invite->bindValue(':code', $inviteCode, PDO::PARAM_STR);
        $invite->execute();
        $inviteRow = $invite->fetch(PDO::FETCH_ASSOC);

        if (!$inviteRow) {
            return ['ok' => false, 'error' => 'That invite code is not valid.'];
        }

        if (!empty($inviteRow['redeemed_by'])) {
            return ['ok' => false, 'error' => 'That invite code has already been used.'];
        }
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('INSERT INTO users (username, email, password_hash, created_at) VALUES (:username, :email, :password_hash, NOW())');
        $stmt->bindValue(':username', $username, PDO::PARAM_STR);
        $stmt->bindValue(':email', $email, PDO::PARAM_STR);
        $stmt->bindValue(':password_hash', $passwordHash, PDO::PARAM_STR);

        if (!$stmt->execute()) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Unable to create account right now.'];
        }

        $userId = (int) $pdo->lastInsertId();

        if ($inviteCode !== '') {
            $redeem = $pdo->prepare('UPDATE invite_codes SET redeemed_by = :redeemed_by, redeemed_at = NOW() WHERE code = :code AND redeemed_by IS NULL');
            $redeem->bindValue(':redeemed_by', $userId, PDO::PARAM_INT);
            $redeem->bindValue(':code', $inviteCode, PDO::PARAM_STR);

            if (!$redeem->execute() || $redeem->rowCount() === 0) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'That invite code could not be redeemed.'];
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'error' => 'Unable to create account right now.'];
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => $userId,
        'username' => $username,
        'email' => $email,
        'is_admin' => 0,
    ];

    return ['ok' => true];
}

function login_user($usernameOrEmail, $password) {
    $candidate = filter_var($usernameOrEmail, FILTER_VALIDATE_EMAIL)
        ? find_user_by_email($usernameOrEmail)
        : find_user_by_username($usernameOrEmail);

    if (!$candidate || !password_verify($password, $candidate['password_hash'])) {
        return ['ok' => false, 'error' => 'Invalid username/email or password.'];
    }

    if (function_exists('is_user_banned') && is_user_banned((int) $candidate['id'])) {
        return ['ok' => false, 'error' => 'This account is banned.'];
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int) $candidate['id'],
        'username' => $candidate['username'],
        'email' => $candidate['email'],
        'is_admin' => (int) ($candidate['is_admin'] ?? 0),
    ];

    return ['ok' => true];
}

function logout_user() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function is_admin() {
    $user = current_user();
    if (!$user) {
        return false;
    }

    if (array_key_exists('is_admin', $user)) {
        return (bool) $user['is_admin'];
    }

    global $pdo;
    $stmt = $pdo->prepare('SELECT is_admin FROM users WHERE id = :id LIMIT 1');
    $stmt->bindValue(':id', (int) $user['id'], PDO::PARAM_INT);
    $stmt->execute();
    $flag = $stmt->fetchColumn();

    $_SESSION['user']['is_admin'] = (int) $flag;
    return (bool) $flag;
}

function require_admin() {
    if (!is_admin()) {
        http_response_code(403);
        die('Forbidden.');
    }
}

function require_user_action_allowed(string $context = 'write', string $submission_url = ''): void {
    if (function_exists('get_action_block_reason')) {
        $block = get_action_block_reason($context, $submission_url);
        if ($block !== null) {
            http_response_code(403);
            die($block);
        }
    }
}

// CSRF helpers

function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validate_csrf_token($token) {
    if (empty($_SESSION['csrf_token']) || !is_string($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function csrf_field() {
    $token = generate_csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

function require_csrf() {
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf_token($token)) {
        http_response_code(403);
        die('Invalid request token. Please go back and try again.');
    }
}
