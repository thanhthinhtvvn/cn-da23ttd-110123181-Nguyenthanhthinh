<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'bootstrap.php';

api_require_method('POST');
api_enforce_public_rate_limit($conn, 'reviews', 10);
$payload = api_read_json();

foreach (['guest_name', 'email', 'content'] as $field) {
    if (array_key_exists($field, $payload)
        && $payload[$field] !== null
        && !is_string($payload[$field])
    ) {
        api_respond(['error' => 'Review fields must be text.'], 400);
    }
}

$guestName = is_string($payload['guest_name'] ?? null) ? trim($payload['guest_name']) : '';
$email = is_string($payload['email'] ?? null) ? trim($payload['email']) : '';
$content = is_string($payload['content'] ?? null) ? trim($payload['content']) : '';
$ratingValue = $payload['rating'] ?? null;
$answers = $payload['answers'] ?? null;

if ($guestName !== '' && mb_strlen($guestName, 'UTF-8') > 100) {
    api_respond(['error' => 'Display name must be 100 characters or fewer.'], 400);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
    api_respond(['error' => 'A valid email address is required.'], 400);
}
if (!is_int($ratingValue) || $ratingValue < 1 || $ratingValue > 5) {
    api_respond(['error' => 'Rating must be an integer from 1 to 5.'], 400);
}
if (mb_strlen($content, 'UTF-8') > 5000) {
    api_respond(['error' => 'Review text must be 5000 characters or fewer.'], 400);
}
if (!is_array($answers)) {
    api_respond(['error' => 'Survey answers are required.'], 400);
}

$questionResult = $conn->query(
    'SELECT id FROM survey_questions WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
);
if (!$questionResult) {
    error_log('Could not load active questions for mobile review: ' . $conn->error);
    api_respond(['error' => 'Reviews are temporarily unavailable.'], 500);
}

$activeQuestionIds = [];
while ($row = $questionResult->fetch_assoc()) {
    $activeQuestionIds[] = (int) $row['id'];
}

foreach ($activeQuestionIds as $questionId) {
    $answer = $answers[(string) $questionId] ?? $answers[$questionId] ?? null;
    if (!is_string($answer) || !in_array(strtoupper($answer), ['A', 'B', 'C', 'D'], true)) {
        api_respond(['error' => 'Please answer every active survey question.'], 400);
    }
    $answers[(string) $questionId] = strtoupper($answer);
}

foreach ($answers as $questionId => $answer) {
    if (!ctype_digit((string) $questionId)
        || !in_array((int) $questionId, $activeQuestionIds, true)
        || !is_string($answer)
        || !in_array(strtoupper($answer), ['A', 'B', 'C', 'D'], true)
    ) {
        api_respond(['error' => 'Survey answers contain an invalid question or option.'], 400);
    }
}

if (!$conn->begin_transaction()) {
    error_log('Could not begin mobile review transaction: ' . $conn->error);
    api_respond(['error' => 'Review submission is temporarily unavailable.'], 500);
}

$reviewStatement = $conn->prepare(
    'INSERT INTO reviews (guest_name, email, content, rating, image, admin_notification_seen)
     VALUES (?, ?, ?, ?, NULL, 0)'
);
if (!$reviewStatement) {
    $conn->rollback();
    error_log('Could not prepare mobile review insert: ' . $conn->error);
    api_respond(['error' => 'Review submission is temporarily unavailable.'], 500);
}
$reviewStatement->bind_param('sssi', $guestName, $email, $content, $ratingValue);
try {
    if (!$reviewStatement->execute()) {
        $reviewStatement->close();
        $conn->rollback();
        error_log('Could not save mobile review: ' . $conn->error);
        api_respond(['error' => 'Review could not be saved.'], 500);
    }
} catch (mysqli_sql_exception $exception) {
    $reviewStatement->close();
    $conn->rollback();
    error_log('Could not save mobile review: ' . $exception->getMessage());
    api_respond(['error' => 'Review could not be saved.'], 500);
}

$reviewId = (int) $reviewStatement->insert_id;
$reviewStatement->close();

if ($activeQuestionIds) {
    $answerStatement = $conn->prepare(
        'INSERT INTO survey_answers (review_id, question_id, selected_option) VALUES (?, ?, ?)'
    );
    if (!$answerStatement) {
        $conn->rollback();
        error_log('Could not prepare mobile survey answers: ' . $conn->error);
        api_respond(['error' => 'Review could not be saved.'], 500);
    }

    foreach ($activeQuestionIds as $questionId) {
        $selectedOption = $answers[(string) $questionId];
        $answerStatement->bind_param('iis', $reviewId, $questionId, $selectedOption);
        try {
            if (!$answerStatement->execute()) {
                $answerStatement->close();
                $conn->rollback();
                error_log('Could not save a mobile survey answer: ' . $conn->error);
                api_respond(['error' => 'Review could not be saved.'], 500);
            }
        } catch (mysqli_sql_exception $exception) {
            $answerStatement->close();
            $conn->rollback();
            error_log('Could not save a mobile survey answer: ' . $exception->getMessage());
            api_respond(['error' => 'Review could not be saved.'], 500);
        }
    }
    $answerStatement->close();
}

if (!$conn->commit()) {
    error_log('Could not commit mobile review transaction: ' . $conn->error);
    api_respond(['error' => 'Review could not be saved.'], 500);
}

api_respond(['data' => ['review_id' => $reviewId]], 201);
