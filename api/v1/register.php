<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'bootstrap.php';

api_require_method('POST');
api_enforce_public_rate_limit($conn, 'register', 10);
$payload = api_read_json();

foreach (['full_name', 'phone', 'visit_date', 'visit_time'] as $requiredField) {
    if (array_key_exists($requiredField, $payload) && !is_string($payload[$requiredField])) {
        api_respond(['error' => 'Registration fields must be text.'], 400);
    }
}
foreach (['organization', 'notes'] as $optionalField) {
    if (array_key_exists($optionalField, $payload)
        && $payload[$optionalField] !== null
        && !is_string($payload[$optionalField])
    ) {
        api_respond(['error' => 'Registration fields must be text.'], 400);
    }
}

$fullName = is_string($payload['full_name'] ?? null) ? trim($payload['full_name']) : '';
$phone = is_string($payload['phone'] ?? null) ? trim($payload['phone']) : '';
$visitDate = is_string($payload['visit_date'] ?? null) ? trim($payload['visit_date']) : '';
$visitTime = is_string($payload['visit_time'] ?? null) ? trim($payload['visit_time']) : '';
$organization = is_string($payload['organization'] ?? null) ? trim($payload['organization']) : '';
$notes = is_string($payload['notes'] ?? null) ? trim($payload['notes']) : '';
$groupSizeValue = $payload['group_size'] ?? null;

if ($fullName === '' || $phone === '' || $visitDate === '' || $visitTime === '') {
    api_respond(['error' => 'Name, phone, visit date, and visit time are required.'], 400);
}
if (mb_strlen($fullName, 'UTF-8') > 100 || !preg_match('/^[0-9]{10}$/', $phone)) {
    api_respond(['error' => 'Please check the visitor name and 10-digit phone number.'], 400);
}
if ($organization !== '' && mb_strlen($organization, 'UTF-8') > 100) {
    api_respond(['error' => 'Organization must be 100 characters or fewer.'], 400);
}
if (mb_strlen($notes, 'UTF-8') > 5000) {
    api_respond(['error' => 'Notes must be 5000 characters or fewer.'], 400);
}

if (is_int($groupSizeValue)) {
    $groupSize = $groupSizeValue;
} elseif (is_string($groupSizeValue) && ctype_digit($groupSizeValue)) {
    $groupSize = (int) $groupSizeValue;
} else {
    $groupSize = 0;
}
if ($groupSize < 1 || $groupSize > 50) {
    api_respond(['error' => 'Group size must be from 1 to 50.'], 400);
}

$parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $visitDate);
$dateErrors = DateTimeImmutable::getLastErrors();
if (!$parsedDate
    || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
    || $parsedDate->format('Y-m-d') !== $visitDate
) {
    api_respond(['error' => 'Please choose a valid visit date.'], 400);
}
if ($visitDate < date('Y-m-d')) {
    api_respond(['error' => 'Visit date cannot be in the past.'], 400);
}

$allowedTimes = ['07:00 - 09:00', '09:00 - 11:00', '13:00 - 15:00', '15:00 - 17:00'];
if (!in_array($visitTime, $allowedTimes, true)) {
    api_respond(['error' => 'Please choose a valid visit time slot.'], 400);
}

$duplicateStatement = $conn->prepare(
    'SELECT id FROM visit_registrations
     WHERE visit_date = ? AND visit_time = ? AND TRIM(phone) = ?
     LIMIT 1'
);
if (!$duplicateStatement) {
    error_log('Could not prepare mobile visit-registration duplicate check: ' . $conn->error);
    api_respond(['error' => 'Visit registration is temporarily unavailable.'], 500);
}
$duplicateStatement->bind_param('sss', $visitDate, $visitTime, $phone);
if (!$duplicateStatement->execute()) {
    error_log('Could not check mobile visit-registration duplicate: ' . $duplicateStatement->error);
    api_respond(['error' => 'Visit registration is temporarily unavailable.'], 500);
}
$duplicate = $duplicateStatement->get_result()->fetch_assoc();
$duplicateStatement->close();
if ($duplicate) {
    api_respond(['error' => 'This phone number already has a registration for that time slot.'], 409);
}

$statement = $conn->prepare(
    'INSERT INTO visit_registrations
     (full_name, email, phone, visit_date, visit_time, group_size, organization, notes, admin_notification_seen)
     VALUES (?, NULL, ?, ?, ?, ?, ?, ?, 0)'
);
if (!$statement) {
    error_log('Could not prepare mobile visit-registration insert: ' . $conn->error);
    api_respond(['error' => 'Visit registration is temporarily unavailable.'], 500);
}
$statement->bind_param(
    'ssssiss',
    $fullName,
    $phone,
    $visitDate,
    $visitTime,
    $groupSize,
    $organization,
    $notes
);
try {
    if (!$statement->execute()) {
        error_log('Could not save mobile visit registration: ' . $statement->error);
        $statement->close();
        api_respond(['error' => 'Visit registration could not be saved.'], 500);
    }
} catch (mysqli_sql_exception $exception) {
    $errorCode = (int) $exception->getCode();
    $statement->close();
    if ($errorCode === 1062) {
        api_respond(['error' => 'This phone number already has a registration for that time slot.'], 409);
    }
    error_log('Could not save mobile visit registration: ' . $exception->getMessage());
    api_respond(['error' => 'Visit registration could not be saved.'], 500);
}

$registrationId = (int) $statement->insert_id;
$statement->close();

api_respond(['data' => ['registration_id' => $registrationId]], 201);
