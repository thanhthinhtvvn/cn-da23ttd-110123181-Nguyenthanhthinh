<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'bootstrap.php';

api_require_method('GET');

$page = api_positive_integer($_GET['page'] ?? null, 1, 1000000);
$limit = api_positive_integer($_GET['limit'] ?? null, 20, 50);
$offset = ($page - 1) * $limit;
$searchValue = $_GET['q'] ?? '';
$letterValue = $_GET['letter'] ?? '';

if (!is_string($searchValue) || strlen($searchValue) > 160) {
    api_respond(['error' => 'Search text must be 160 characters or fewer.'], 400);
}
if (!is_string($letterValue) || ($letterValue !== '' && preg_match('/^[A-Za-z]$/', $letterValue) !== 1)) {
    api_respond(['error' => 'Letter must be a single A-Z character.'], 400);
}

$search = trim($searchValue);
$letter = strtoupper($letterValue);
$conditions = [];
$parameters = [];
$types = '';

if ($search !== '') {
    $conditions[] = '(name LIKE ? OR description LIKE ?)';
    $pattern = '%' . $search . '%';
    $parameters[] = $pattern;
    $parameters[] = $pattern;
    $types .= 'ss';
}
if ($letter !== '') {
    $conditions[] = 'UPPER(LEFT(name, 1)) = ?';
    $parameters[] = $letter;
    $types .= 's';
}

$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
$countStatement = $conn->prepare('SELECT COUNT(*) AS total FROM artifacts' . $where);
if (!$countStatement) {
    error_log('Could not prepare mobile artifact count: ' . $conn->error);
    api_respond(['error' => 'Artifacts are temporarily unavailable.'], 500);
}
if ($parameters) {
    api_bind_parameters($countStatement, $types, $parameters);
}
if (!$countStatement->execute()) {
    error_log('Could not query mobile artifact count: ' . $countStatement->error);
    api_respond(['error' => 'Artifacts are temporarily unavailable.'], 500);
}
$total = (int) ($countStatement->get_result()->fetch_assoc()['total'] ?? 0);
$countStatement->close();

$statement = $conn->prepare(
    'SELECT id, name, description, image, created_at FROM artifacts'
    . $where . ' ORDER BY name ASC, id ASC LIMIT ' . $limit . ' OFFSET ' . $offset
);
if (!$statement) {
    error_log('Could not prepare mobile artifact listing: ' . $conn->error);
    api_respond(['error' => 'Artifacts are temporarily unavailable.'], 500);
}
if ($parameters) {
    api_bind_parameters($statement, $types, $parameters);
}
if (!$statement->execute()) {
    error_log('Could not query mobile artifact listing: ' . $statement->error);
    api_respond(['error' => 'Artifacts are temporarily unavailable.'], 500);
}

$items = [];
$result = $statement->get_result();
while ($row = $result->fetch_assoc()) {
    $items[] = [
        'id' => (int) $row['id'],
        'name' => (string) $row['name'],
        'description' => (string) ($row['description'] ?? ''),
        'image_path' => api_image_path($row['image'] ?? null, 'artifacts'),
        'created_at' => $row['created_at'],
    ];
}
$statement->close();

api_respond([
    'data' => $items,
    'pagination' => [
        'page' => $page,
        'limit' => $limit,
        'total' => $total,
        'pages' => $total === 0 ? 0 : (int) ceil($total / $limit),
    ],
]);
