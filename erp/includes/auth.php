<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['lifetime' => SESSION_LIFETIME, 'httponly' => true, 'samesite' => 'Strict']);
        session_start();
    }
}

function isLoggedIn(): bool {
    startSession();
    return isset($_SESSION['user_id']) && isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

function requireAuth(): void {
    if (!isLoggedIn()) {
        header('Location: ' . APP_BASE_URL . '/index.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
    // Session timeout
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_LIFETIME) {
        logout();
    }
    $_SESSION['last_activity'] = time();
}

function requireRole(array $roles): void {
    requireAuth();
    if (!in_array($_SESSION['user_role'], $roles)) {
        http_response_code(403);
        require __DIR__ . '/403.php';
        exit;
    }
}

function hasPermission(string $module, string $action): bool {
    if (!isLoggedIn()) return false;
    $role = $_SESSION['user_role'];
    if ($role === 'ADMIN') return true;

    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT `can_{$action}` FROM permissions WHERE role = ? AND module = ?");
    // Validate action to prevent SQL injection via column name
    $allowed = ['view','create','edit','validate','export'];
    if (!in_array($action, $allowed)) return false;
    $stmt = $pdo->prepare("SELECT * FROM permissions WHERE role = ? AND module = ?");
    $stmt->execute([$role, $module]);
    $perm = $stmt->fetch();
    if (!$perm) return false;
    return (bool)$perm["can_{$action}"];
}

function login(string $username, string $password): array {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        auditLog(null, $username, 'LOGIN_FAILED', null, null);
        return ['success' => false, 'message' => 'Identifiants incorrects'];
    }

    startSession();
    session_regenerate_id(true);
    $_SESSION['user_id']    = $user['id'];
    $_SESSION['user_role']  = $user['role'];
    $_SESSION['user_name']  = $user['full_name'];
    $_SESSION['username']   = $user['username'];
    $_SESSION['entity_id']  = $user['entity_id'];
    $_SESSION['logged_in']  = true;
    $_SESSION['last_activity'] = time();

    // Update last login
    $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
    auditLog($user['id'], $username, 'LOGIN', null, null);

    return ['success' => true, 'role' => $user['role']];
}

function logout(): void {
    startSession();
    if (isset($_SESSION['user_id'])) {
        auditLog($_SESSION['user_id'], $_SESSION['username'] ?? '', 'LOGOUT', null, null);
    }
    session_destroy();
    header('Location: ' . APP_BASE_URL . '/index.php');
    exit;
}

function currentUser(): array {
    return [
        'id'        => $_SESSION['user_id'] ?? null,
        'role'      => $_SESSION['user_role'] ?? null,
        'name'      => $_SESSION['user_name'] ?? '',
        'username'  => $_SESSION['username'] ?? '',
        'entity_id' => $_SESSION['entity_id'] ?? null,
    ];
}

function auditLog(?int $userId, string $username, string $action, ?string $module, ?int $recordId,
                  string $champ = '', string $avant = '', string $apres = ''): void {
    try {
        $pdo = getDB();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $pdo->prepare("INSERT INTO audit_log (user_id,username,action,module,record_id,champ,valeur_avant,valeur_apres,ip_address,user_agent)
                       VALUES (?,?,?,?,?,?,?,?,?,?)")
            ->execute([$userId, $username, $action, $module, $recordId, $champ, $avant, $apres, $ip, $ua]);
    } catch (Exception $e) {
        // Audit ne doit pas bloquer l'application
    }
}
