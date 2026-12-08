<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'bootstrap.php';

api_require_method('GET');

$page = api_positive_integer($_GET['page'] ?? null, 1, 1000000);
$limit = api_positive_integer($_GET['limit'] ?? null, 20, 50);
$offset = ($page - 1) * $limit;

$countResult = $conn->query('SELECT COUNT(*) AS total FROM events');
if (!$countResult) {
    error_log('Could not count mobile events: ' . $conn->error);
    api_respond(['error' => 'Events are temporarily unavailable.'], 500);
}
$total = (int) ($countResult->fetch_assoc()['total'] ?? 0);

$result = $conn->query(
    'SELECT id, title, description, image, start_at, end_at, created_at
     FROM events
     ORDER BY created_at DESC, id DESC
     LIMIT ' . $limit . ' OFFSET ' . $offset
);
if (!$result) {
    error_log('Could not query mobile events: ' . $conn->error);
    api_respond(['error' => 'Events are temporarily unavailable.'], 500);
}

$items = [];
$eventIds = [];
while ($row = $result->fetch_assoc()) {
    $eventId = (int) $row['id'];
    $eventIds[] = $eventId;
    $imagePath = api_image_path($row['image'] ?? null, 'events');
    $items[] = [
        'id' => $eventId,
        'title' => (string) $row['title'],
        'description' => (string) ($row['description'] ?? ''),
        'image_path' => $imagePath,
        'image_paths' => $imagePath === null ? [] : [$imagePath],
        'start_at' => $row['start_at'],
        'end_at' => $row['end_at'],
        'created_at' => $row['created_at'],
    ];
}

if (count($eventIds) > 0) {
    $eventIdList = implode(',', array_map('intval', $eventIds));
    $galleryResult = $conn->query(
        'SELECT event_id, image FROM event_images WHERE event_id IN (' . $eventIdList . ')
         ORDER BY sort_order ASC, id ASC'
    );
    if (!$galleryResult) {
        error_log('Could not query mobile event galleries: ' . $conn->error);
        api_respond(['error' => 'Events are temporarily unavailable.'], 500);
    }

    $itemIndexes = [];
    foreach ($items as $index => $item) {
        $itemIndexes[$item['id']] = $index;
    }
    while ($galleryImage = $galleryResult->fetch_assoc()) {
        $eventId = (int) $galleryImage['event_id'];
        $imagePath = api_image_path($galleryImage['image'] ?? null, 'events');
        if ($imagePath !== null && isset($itemIndexes[$eventId])
            && !in_array($imagePath, $items[$itemIndexes[$eventId]]['image_paths'], true)) {
            $items[$itemIndexes[$eventId]]['image_paths'][] = $imagePath;
        }
    }
}

api_respond([
    'data' => $items,
    'pagination' => [
        'page' => $page,
        'limit' => $limit,
        'total' => $total,
        'pages' => $total === 0 ? 0 : (int) ceil($total / $limit),
    ],
]);
