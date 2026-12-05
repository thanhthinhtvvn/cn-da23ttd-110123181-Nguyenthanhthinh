<?php
require_once 'config/db.php';

header('Content-Type: application/json; charset=utf-8');

$respond = static function (array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
};

$queryValue = $_GET['q'] ?? '';
if (!is_string($queryValue)) {
    $respond(['error' => 'Invalid search query.'], 400);
    exit;
}

$query = trim($queryValue);
if ($query === '' || strlen($query) > 160) {
    $respond([]);
    exit;
}

$hasOrigin = museum_has_column($conn, 'artifacts', 'origin');
$originSelection = $hasOrigin ? 'origin' : 'NULL AS origin';
$conditions = 'name LIKE ?';
if ($hasOrigin) {
    $conditions .= ' OR origin LIKE ?';
}
$statement = $conn->prepare(
    "SELECT name, {$originSelection} FROM artifacts WHERE {$conditions} ORDER BY name ASC LIMIT 8"
);
if (!$statement) {
    error_log('Artifact suggestions query preparation failed: ' . $conn->error);
    $respond(['error' => 'Suggestions are temporarily unavailable.'], 500);
    exit;
}

$pattern = '%' . $query . '%';
if ($hasOrigin) {
    $statement->bind_param('ss', $pattern, $pattern);
} else {
    $statement->bind_param('s', $pattern);
}
if (!$statement->execute()) {
    error_log('Artifact suggestions query failed: ' . $statement->error);
    $statement->close();
    $respond(['error' => 'Suggestions are temporarily unavailable.'], 500);
    exit;
}

$result = $statement->get_result();
$suggestions = [];
while ($row = $result->fetch_assoc()) {
    $suggestions[] = [
        'name' => (string) ($row['name'] ?? ''),
        'origin' => trim((string) ($row['origin'] ?? '')),
    ];
}
$statement->close();

$respond($suggestions);
