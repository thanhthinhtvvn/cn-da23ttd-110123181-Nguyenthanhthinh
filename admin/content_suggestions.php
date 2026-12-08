<?php
session_start();
require_once '../config/db.php';
require_once '../includes/auth.php';
check_admin_login();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$respond = static function (array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
};

$type = $_GET['type'] ?? null;
$queryValue = $_GET['q'] ?? null;
if (!is_string($type) || !in_array($type, ['events', 'artifacts', 'reviews'], true)
    || !is_string($queryValue)) {
    $respond(['error' => 'Invalid content search request.'], 400);
    exit;
}

$query = trim($queryValue);
if ($query === '' || strlen($query) > 160) {
    $respond([]);
    exit;
}

$statement = null;
if ($type === 'reviews') {
    $reviewId = ctype_digit($query) ? (int) $query : 0;
    $pattern = '%' . $query . '%';
    $statement = $conn->prepare(
        'SELECT id, email, content FROM reviews
         WHERE id = ? OR email LIKE ? OR content LIKE ?
         ORDER BY created_at DESC, id DESC LIMIT 8'
    );
    if ($statement) {
        $statement->bind_param('iss', $reviewId, $pattern, $pattern);
    }
} else {
    $sql = $type === 'events'
        ? 'SELECT title AS name, description FROM events
           WHERE title LIKE ? OR description LIKE ?
           ORDER BY created_at DESC, id DESC LIMIT 8'
        : 'SELECT name, description FROM artifacts
           WHERE name LIKE ? OR description LIKE ?
           ORDER BY created_at DESC, id DESC LIMIT 8';

    $statement = $conn->prepare($sql);
    if ($statement) {
        $pattern = '%' . $query . '%';
        $statement->bind_param('ss', $pattern, $pattern);
    }
}

if (!$statement) {
    error_log('Content suggestions query preparation failed: ' . $conn->error);
    $respond(['error' => 'Suggestions are temporarily unavailable.'], 500);
    exit;
}

if (!$statement->execute()) {
    error_log('Content suggestions query failed: ' . $statement->error);
    $statement->close();
    $respond(['error' => 'Suggestions are temporarily unavailable.'], 500);
    exit;
}

$result = $statement->get_result();
if (!$result) {
    error_log('Could not read content suggestions: ' . $statement->error);
    $statement->close();
    $respond(['error' => 'Suggestions are temporarily unavailable.'], 500);
    exit;
}

$suggestions = [];
while ($row = $result->fetch_assoc()) {
    if ($type === 'reviews') {
        $reviewId = (int) $row['id'];
        $suggestions[] = [
            'name' => trim((string) ($row['email'] ?? '')) !== ''
                ? (string) $row['email']
                : 'Đánh giá #' . $reviewId,
            'description' => mb_substr(trim(strip_tags((string) ($row['content'] ?? ''))), 0, 100, 'UTF-8'),
            'value' => (string) $reviewId,
        ];
    } else {
        $suggestions[] = [
            'name' => (string) ($row['name'] ?? ''),
            'description' => mb_substr(trim(strip_tags((string) ($row['description'] ?? ''))), 0, 100, 'UTF-8'),
        ];
    }
}
$statement->close();

$respond($suggestions);
