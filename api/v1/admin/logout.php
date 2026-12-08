<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';

api_require_method('POST');
api_require_admin($conn);

$authorization = $_SERVER['HTTP_AUTHORIZATION']
    ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
    ?? '';
preg_match('/^Bearer ([a-f0-9]{64})$/i', $authorization, $matches);
$tokenHash = hash('sha256', strtolower($matches[1]));
$statement = $conn->prepare('DELETE FROM admin_api_tokens WHERE token_hash = ?');
if (!$statement) {
    error_log('Could not prepare mobile admin logout: ' . $conn->error);
    api_respond(['error' => 'Could not sign out. Please try again.'], 500);
}
$statement->bind_param('s', $tokenHash);
if (!$statement->execute()) {
    error_log('Could not revoke mobile admin token: ' . $statement->error);
    api_respond(['error' => 'Could not sign out. Please try again.'], 500);
}
$statement->close();

api_respond(['data' => ['signed_out' => true]]);
