<?php
function museum_track_public_visit(mysqli $database): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET'
        || !empty($_SESSION['admin_id'])
        || headers_sent()) {
        return;
    }

    $cookieName = 'museum_visitor_id';
    $visitorId = $_COOKIE[$cookieName] ?? '';
    if (!is_string($visitorId) || !preg_match('/^[a-f0-9]{64}$/', $visitorId)) {
        $visitorId = bin2hex(random_bytes(32));
        $secureCookie = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
        setcookie($cookieName, $visitorId, [
            'expires' => time() + 31536000,
            'path' => '/',
            'secure' => $secureCookie,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[$cookieName] = $visitorId;
    }

    $visitDate = (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
    $visitorHash = hash('sha256', $visitorId);
    $statement = $database->prepare(
        'INSERT INTO site_visitor_daily (visit_date, visitor_hash, page_views)
         VALUES (?, ?, 1)
         ON DUPLICATE KEY UPDATE page_views = page_views + 1'
    );
    if (!$statement) {
        error_log('Could not prepare visitor tracking query: ' . $database->error);
        return;
    }
    $statement->bind_param('ss', $visitDate, $visitorHash);
    if (!$statement->execute()) {
        error_log('Could not record public page view: ' . $statement->error);
    }
    $statement->close();
}
