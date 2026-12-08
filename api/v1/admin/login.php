<?php
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'bootstrap.php';

api_require_method('POST');
$payload = api_read_json();
$username = $payload['username'] ?? null;
$password = $payload['password'] ?? null;

if (!is_string($username) || !is_string($password)) {
    api_respond(['error' => 'Username and password are required.'], 400);
}

$username = trim($username);
if ($username === '' || strlen($username) > 50 || $password === '' || strlen($password) > 255) {
    api_respond(['error' => 'Invalid username or password.'], 400);
}

$ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
$ipHash = hash('sha256', (string) $ipAddress);
$usernameHash = hash('sha256', strtolower($username));

if (!$conn->query(
    "DELETE FROM admin_api_login_attempts
     WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 15 MINUTE)"
)) {
    error_log('Could not clean mobile admin login attempts: ' . $conn->error);
    api_respond(['error' => 'Admin sign-in is temporarily unavailable.'], 500);
}

$attemptStatement = $conn->prepare(
    'SELECT COUNT(*) AS total FROM admin_api_login_attempts
     WHERE ip_hash = ? AND username_hash = ?
       AND attempted_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)'
);
if (!$attemptStatement) {
    error_log('Could not prepare mobile admin login throttle: ' . $conn->error);
    api_respond(['error' => 'Admin sign-in is temporarily unavailable.'], 500);
}
$attemptStatement->bind_param('ss', $ipHash, $usernameHash);
if (!$attemptStatement->execute()) {
    error_log('Could not query mobile admin login throttle: ' . $attemptStatement->error);
    api_respond(['error' => 'Admin sign-in is temporarily unavailable.'], 500);
}
$attemptCount = (int) ($attemptStatement->get_result()->fetch_assoc()['total'] ?? 0);
$attemptStatement->close();

if ($attemptCount >= 5) {
    api_respond(['error' => 'Too many sign-in attempts. Try again in 15 minutes.'], 429);
}

$adminStatement = $conn->prepare(
    'SELECT id, username, password, full_name FROM admins WHERE username = ? LIMIT 1'
);
if (!$adminStatement) {
    error_log('Could not prepare mobile admin lookup: ' . $conn->error);
    api_respond(['error' => 'Admin sign-in is temporarily unavailable.'], 500);
}
$adminStatement->bind_param('s', $username);
if (!$adminStatement->execute()) {
    error_log('Could not query mobile admin account: ' . $adminStatement->error);
    api_respond(['error' => 'Admin sign-in is temporarily unavailable.'], 500);
}
$admin = $adminStatement->get_result()->fetch_assoc();
$adminStatement->close();

if (!$admin || !password_verify($password, (string) $admin['password'])) {
    $failedAttempt = $conn->prepare(
        'INSERT INTO admin_api_login_attempts (ip_hash, username_hash) VALUES (?, ?)'
    );
    if (!$failedAttempt) {
        error_log('Could not prepare mobile admin failed-login record: ' . $conn->error);
        api_respond(['error' => 'Admin sign-in is temporarily unavailable.'], 500);
    }
    $failedAttempt->bind_param('ss', $ipHash, $usernameHash);
    if (!$failedAttempt->execute()) {
        error_log('Could not record mobile admin failed login: ' . $failedAttempt->error);
        api_respond(['error' => 'Admin sign-in is temporarily unavailable.'], 500);
    }
    $failedAttempt->close();
    api_respond(['error' => 'Username or password is incorrect.'], 401);
}

$clearAttempts = $conn->prepare(
    'DELETE FROM admin_api_login_attempts WHERE ip_hash = ? AND username_hash = ?'
);
if (!$clearAttempts) {
    error_log('Could not prepare mobile admin login-attempt cleanup: ' . $conn->error);
    api_respond(['error' => 'Admin sign-in is temporarily unavailable.'], 500);
}
$clearAttempts->bind_param('ss', $ipHash, $usernameHash);
if (!$clearAttempts->execute()) {
    error_log('Could not clear mobile admin login attempts: ' . $clearAttempts->error);
    api_respond(['error' => 'Admin sign-in is temporarily unavailable.'], 500);
}
$clearAttempts->close();

$token = bin2hex(random_bytes(32));
$tokenHash = hash('sha256', $token);
$credentialFingerprint = hash('sha256', (string) $admin['password']);
$adminId = (int) $admin['id'];
if (!$conn->query('DELETE FROM admin_api_tokens WHERE expires_at <= NOW()')) {
    error_log('Could not clean expired mobile admin tokens: ' . $conn->error);
    api_respond(['error' => 'Admin sign-in is temporarily unavailable.'], 500);
}
$tokenStatement = $conn->prepare(
    'INSERT INTO admin_api_tokens (admin_id, token_hash, credential_fingerprint, expires_at)
     VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 30 DAY))'
);
if (!$tokenStatement) {
    error_log('Could not prepare mobile admin token creation: ' . $conn->error);
    api_respond(['error' => 'Admin sign-in is temporarily unavailable.'], 500);
}
$tokenStatement->bind_param('iss', $adminId, $tokenHash, $credentialFingerprint);
if (!$tokenStatement->execute()) {
    error_log('Could not create mobile admin token: ' . $tokenStatement->error);
    api_respond(['error' => 'Admin sign-in is temporarily unavailable.'], 500);
}
$tokenStatement->close();

api_respond([
    'token_type' => 'Bearer',
    'access_token' => $token,
    'expires_in' => 2592000,
    'admin' => [
        'id' => $adminId,
        'username' => (string) $admin['username'],
        'full_name' => (string) $admin['full_name'],
    ],
]);
