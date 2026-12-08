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

$queryValue = $_GET['q'] ?? null;
if (!is_string($queryValue)) {
    $respond(['error' => 'Invalid registration search request.'], 400);
    exit;
}

$query = trim($queryValue);
if ($query === '' || strlen($query) > 160) {
    $respond([]);
    exit;
}

$registrationId = 0;
if (preg_match('/^VR-0*(\d+)$/i', $query, $registrationCodeMatch) || ctype_digit($query)) {
    $registrationId = (int) (isset($registrationCodeMatch[1]) ? $registrationCodeMatch[1] : $query);
}

$statement = $conn->prepare(
    'SELECT id, full_name, email, phone
     FROM visit_registrations
     WHERE id = ? OR full_name LIKE ? OR email LIKE ? OR phone LIKE ?
     ORDER BY created_at DESC, id DESC
     LIMIT 8'
);
if (!$statement) {
    error_log('Registration suggestions query preparation failed: ' . $conn->error);
    $respond(['error' => 'Suggestions are temporarily unavailable.'], 500);
    exit;
}

$pattern = '%' . $query . '%';
$statement->bind_param('isss', $registrationId, $pattern, $pattern, $pattern);
if (!$statement->execute()) {
    error_log('Registration suggestions query failed: ' . $statement->error);
    $statement->close();
    $respond(['error' => 'Suggestions are temporarily unavailable.'], 500);
    exit;
}

$result = $statement->get_result();
if (!$result) {
    error_log('Could not read registration suggestions: ' . $statement->error);
    $statement->close();
    $respond(['error' => 'Suggestions are temporarily unavailable.'], 500);
    exit;
}

$suggestions = [];
while ($row = $result->fetch_assoc()) {
    $id = (int) $row['id'];
    $contact = trim(implode(' · ', array_filter([
        (string) ($row['email'] ?? ''),
        (string) ($row['phone'] ?? ''),
    ])));
    $suggestions[] = [
        'name' => (string) $row['full_name'],
        'description' => 'VR-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT)
            . ($contact !== '' ? ' · ' . $contact : ''),
        'value' => 'VR-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT),
    ];
}
$statement->close();

$respond($suggestions);
