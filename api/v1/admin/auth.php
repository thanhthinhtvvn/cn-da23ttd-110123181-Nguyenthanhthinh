<?php
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'bootstrap.php';

function api_require_admin(mysqli $database): array
{
    $authorization = $_SERVER['HTTP_AUTHORIZATION']
        ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
        ?? '';
    if (preg_match('/^Bearer ([a-f0-9]{64})$/i', $authorization, $matches) !== 1) {
        api_respond(['error' => 'Admin authentication is required.'], 401);
    }

    $tokenHash = hash('sha256', strtolower($matches[1]));
    $statement = $database->prepare(
        'SELECT a.id, a.username, a.full_name, a.password, t.id AS token_id,
                t.credential_fingerprint
         FROM admin_api_tokens t
         JOIN admins a ON a.id = t.admin_id
         WHERE t.token_hash = ? AND t.expires_at > NOW()
         LIMIT 1'
    );
    if (!$statement) {
        error_log('Could not prepare mobile admin authorization: ' . $database->error);
        api_respond(['error' => 'Admin authorization is temporarily unavailable.'], 500);
    }
    $statement->bind_param('s', $tokenHash);
    if (!$statement->execute()) {
        error_log('Could not query mobile admin authorization: ' . $statement->error);
        api_respond(['error' => 'Admin authorization is temporarily unavailable.'], 500);
    }
    $admin = $statement->get_result()->fetch_assoc();
    $statement->close();

    if (!$admin || !hash_equals(
        (string) $admin['credential_fingerprint'],
        hash('sha256', (string) $admin['password'])
    )) {
        api_respond(['error' => 'Admin authentication is invalid or expired.'], 401);
    }

    $tokenId = (int) $admin['token_id'];
    unset($admin['password'], $admin['credential_fingerprint'], $admin['token_id']);
    $update = $database->prepare('UPDATE admin_api_tokens SET last_used_at = NOW() WHERE id = ?');
    if (!$update) {
        error_log('Could not prepare mobile admin token update: ' . $database->error);
        api_respond(['error' => 'Admin authorization is temporarily unavailable.'], 500);
    }
    $update->bind_param('i', $tokenId);
    if (!$update->execute()) {
        error_log('Could not update mobile admin token: ' . $update->error);
        api_respond(['error' => 'Admin authorization is temporarily unavailable.'], 500);
    }
    $update->close();

    return $admin;
}
