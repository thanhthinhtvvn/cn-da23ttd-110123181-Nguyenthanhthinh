<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'bootstrap.php';

api_require_method('GET');

$result = $conn->query(
    'SELECT id, question, option_a, option_b, option_c, option_d
     FROM survey_questions
     WHERE is_active = 1
     ORDER BY sort_order ASC, id ASC'
);
if (!$result) {
    error_log('Could not query mobile survey questions: ' . $conn->error);
    api_respond(['error' => 'Survey questions are temporarily unavailable.'], 500);
}

$questions = [];
while ($row = $result->fetch_assoc()) {
    $questions[] = [
        'id' => (int) $row['id'],
        'question' => (string) $row['question'],
        'options' => [
            'A' => (string) $row['option_a'],
            'B' => (string) $row['option_b'],
            'C' => (string) $row['option_c'],
            'D' => (string) $row['option_d'],
        ],
    ];
}

api_respond(['data' => $questions]);
