<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

mysqli_report(MYSQLI_REPORT_OFF);
require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'db.php';

function api_respond(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function api_require_method(string $method): void
{
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== $method) {
        header('Allow: ' . $method);
        api_respond(['error' => 'Method not allowed.'], 405);
    }
}

function api_read_json(): array
{
    $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($contentLength > 65536) {
        api_respond(['error' => 'Request body is too large.'], 413);
    }

    $body = file_get_contents('php://input');
    if ($body === false || trim($body) === '') {
        api_respond(['error' => 'A JSON request body is required.'], 400);
    }
    if (strlen($body) > 65536) {
        api_respond(['error' => 'Request body is too large.'], 413);
    }

    try {
        $payload = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        api_respond(['error' => 'Invalid JSON request body.'], 400);
    }

    if (!is_array($payload)) {
        api_respond(['error' => 'The JSON request body must be an object.'], 400);
    }

    return $payload;
}

function api_image_path(?string $image, string $folder): ?string
{
    $image = trim((string) $image);
    if ($image === '') {
        return null;
    }

    if (filter_var($image, FILTER_VALIDATE_URL)) {
        $scheme = strtolower((string) parse_url($image, PHP_URL_SCHEME));
        return $scheme === 'https' ? $image : null;
    }

    $filename = basename(str_replace('\\', '/', $image));
    if ($filename === '' || $filename === '.' || $filename === '..') {
        return null;
    }

    $relativePath = 'uploads/' . $folder . '/' . rawurlencode($filename);
    $localPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'uploads'
        . DIRECTORY_SEPARATOR . $folder . DIRECTORY_SEPARATOR . $filename;

    return is_file($localPath) ? $relativePath : null;
}

function api_positive_integer($value, int $default, int $maximum): int
{
    if ($value === null || $value === '') {
        return $default;
    }

    if ((!is_string($value) && !is_int($value)) || !ctype_digit((string) $value)) {
        api_respond(['error' => 'Pagination values must be positive integers.'], 400);
    }

    return min(max(1, (int) $value), $maximum);
}

function api_bind_parameters(mysqli_stmt $statement, string $types, array $values): void
{
    $arguments = [$types];
    foreach ($values as $index => $value) {
        $arguments[] = &$values[$index];
    }

    if (!call_user_func_array([$statement, 'bind_param'], $arguments)) {
        error_log('Could not bind mobile API query parameters: ' . $statement->error);
        api_respond(['error' => 'The request could not be processed.'], 500);
    }
}

function api_enforce_public_rate_limit(mysqli $database, string $endpoint, int $maximumRequests): void
{
    $ipHash = hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    if (!$database->query(
        'DELETE FROM api_public_rate_limits
         WHERE window_started_at < DATE_SUB(NOW(), INTERVAL 1 DAY)'
    )) {
        error_log('Could not clean mobile public API rate limits: ' . $database->error);
        api_respond(['error' => 'This service is temporarily unavailable.'], 500);
    }

    $upsert = $database->prepare(
        'INSERT INTO api_public_rate_limits (ip_hash, endpoint, window_started_at, request_count)
         VALUES (?, ?, NOW(), 1)
         ON DUPLICATE KEY UPDATE
           request_count = IF(
               window_started_at <= DATE_SUB(NOW(), INTERVAL 15 MINUTE),
               1,
               request_count + 1
           ),
           window_started_at = IF(
               window_started_at <= DATE_SUB(NOW(), INTERVAL 15 MINUTE),
               NOW(),
               window_started_at
           )'
    );
    if (!$upsert) {
        error_log('Could not prepare mobile public API rate limit: ' . $database->error);
        api_respond(['error' => 'This service is temporarily unavailable.'], 500);
    }
    $upsert->bind_param('ss', $ipHash, $endpoint);
    if (!$upsert->execute()) {
        error_log('Could not update mobile public API rate limit: ' . $upsert->error);
        api_respond(['error' => 'This service is temporarily unavailable.'], 500);
    }
    $upsert->close();

    $lookup = $database->prepare(
        'SELECT request_count, window_started_at FROM api_public_rate_limits
         WHERE ip_hash = ? AND endpoint = ? LIMIT 1'
    );
    if (!$lookup) {
        error_log('Could not prepare mobile public API rate-limit lookup: ' . $database->error);
        api_respond(['error' => 'This service is temporarily unavailable.'], 500);
    }
    $lookup->bind_param('ss', $ipHash, $endpoint);
    if (!$lookup->execute()) {
        error_log('Could not query mobile public API rate limit: ' . $lookup->error);
        api_respond(['error' => 'This service is temporarily unavailable.'], 500);
    }
    $limit = $lookup->get_result()->fetch_assoc();
    $lookup->close();

    if ((int) ($limit['request_count'] ?? 0) > $maximumRequests) {
        $windowStartedAt = strtotime((string) ($limit['window_started_at'] ?? ''));
        $retryAfter = $windowStartedAt === false
            ? 900
            : max(1, 900 - (time() - $windowStartedAt));
        header('Retry-After: ' . $retryAfter);
        api_respond(['error' => 'Too many requests. Please try again later.'], 429);
    }
}
