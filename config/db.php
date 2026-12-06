<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');

$dbConfig = [
    'host' => getenv('MUSEUM_DB_HOST') ?: 'localhost',
    'user' => getenv('MUSEUM_DB_USER') ?: 'root',
    'password' => getenv('MUSEUM_DB_PASS') ?: '',
    'name' => getenv('MUSEUM_DB_NAME') ?: 'museum_khmer',
];

$localDbConfigPath = __DIR__ . '/db.local.php';
if (is_file($localDbConfigPath)) {
    $localDbConfig = require $localDbConfigPath;
    if (!is_array($localDbConfig)) {
        throw new RuntimeException('Database configuration must return an array.');
    }
    $dbConfig = array_replace($dbConfig, $localDbConfig);
}

foreach (['host', 'user', 'password', 'name'] as $setting) {
    if (!isset($dbConfig[$setting]) || !is_string($dbConfig[$setting])) {
        throw new RuntimeException("Invalid database configuration: {$setting}.");
    }
}

define('DB_HOST', $dbConfig['host']);
define('DB_USER', $dbConfig['user']);
define('DB_PASS', $dbConfig['password']);
define('DB_NAME', $dbConfig['name']);

// Kết nối MySQLi
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Kiểm tra kết nối
if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

// Thiết lập charset UTF-8
$conn->set_charset("utf8mb4");

// Keep database-generated timestamps aligned with the museum's local time.
if (!$conn->query("SET time_zone = '+07:00'")) {
    error_log('Could not set database session time zone: ' . $conn->error);
    die('Không thể thiết lập múi giờ cho cơ sở dữ liệu.');
}

function museum_has_column(mysqli $database, string $table, string $column): bool
{
    $safeTable = str_replace('`', '', $table);
    $safeColumn = str_replace('`', '', $column);
    $result = $database->query("SHOW COLUMNS FROM `{$safeTable}` LIKE '{$database->real_escape_string($safeColumn)}'");
    return $result !== false && $result->num_rows > 0;
}

function museum_ensure_feature_schema(mysqli $database): void
{
    $database->query(
        "CREATE TABLE IF NOT EXISTS survey_questions (
            id int(11) NOT NULL AUTO_INCREMENT,
            question varchar(500) NOT NULL,
            option_a varchar(200) NOT NULL,
            option_b varchar(200) NOT NULL,
            option_c varchar(200) NOT NULL,
            option_d varchar(200) NOT NULL,
            is_active tinyint(1) NOT NULL DEFAULT 1,
            sort_order int(11) NOT NULL DEFAULT 0,
            created_at datetime DEFAULT current_timestamp(),
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $database->query(
        "CREATE TABLE IF NOT EXISTS survey_answers (
            id int(11) NOT NULL AUTO_INCREMENT,
            review_id int(11) NOT NULL,
            question_id int(11) NOT NULL,
            selected_option varchar(1) NOT NULL,
            created_at datetime DEFAULT current_timestamp(),
            PRIMARY KEY (id),
            UNIQUE KEY uq_survey_answer (review_id, question_id),
            KEY idx_survey_answers_question (question_id),
            CONSTRAINT fk_survey_answers_review
                FOREIGN KEY (review_id) REFERENCES reviews (id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_survey_answers_question
                FOREIGN KEY (question_id) REFERENCES survey_questions (id) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    if (!$database->query(
        "CREATE TABLE IF NOT EXISTS site_visitor_daily (
            visit_date DATE NOT NULL,
            visitor_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            page_views INT UNSIGNED NOT NULL DEFAULT 0,
            first_seen_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            last_seen_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (visit_date, visitor_hash),
            KEY idx_site_visitor_daily_date (visit_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    )) {
        error_log('Could not create site_visitor_daily table: ' . $database->error);
    }
    if (!$database->query(
        "CREATE TABLE IF NOT EXISTS event_images (
            id int(11) NOT NULL AUTO_INCREMENT,
            event_id int(11) NOT NULL,
            image varchar(255) NOT NULL,
            sort_order int(11) NOT NULL DEFAULT 0,
            created_at datetime DEFAULT current_timestamp(),
            PRIMARY KEY (id),
            KEY idx_event_images_event_order (event_id, sort_order, id),
            CONSTRAINT fk_event_images_event
                FOREIGN KEY (event_id) REFERENCES events (id) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    )) {
        error_log('Could not create event_images table: ' . $database->error);
    }

    $questionCount = $database->query('SELECT COUNT(*) AS total FROM survey_questions');
    if ($questionCount) {
        $countRow = $questionCount->fetch_assoc();
        if ((int) ($countRow['total'] ?? 0) === 0) {
            $defaults = [
                ['Khu trưng bày có sạch sẽ và thoáng mát không?', 'Rất hài lòng', 'Hài lòng', 'Cần cải thiện', 'Không hài lòng'],
                ['Thái độ và sự hỗ trợ của nhân viên như thế nào?', 'Rất thân thiện', 'Thân thiện', 'Trung bình', 'Cần cải thiện'],
                ['Bạn đánh giá trải nghiệm tham quan tổng thể thế nào?', 'Rất thú vị', 'Thú vị', 'Bình thường', 'Cần cải thiện'],
            ];
            $seed = $database->prepare(
                'INSERT INTO survey_questions (question, option_a, option_b, option_c, option_d, is_active, sort_order)
                 VALUES (?, ?, ?, ?, ?, 1, ?)'
            );
            foreach ($defaults as $index => $question) {
                $sortOrder = $index + 1;
                $seed->bind_param('sssssi', $question[0], $question[1], $question[2], $question[3], $question[4], $sortOrder);
                $seed->execute();
            }
            $seed->close();
        }
    }

    $alterations = [
        'artifacts' => [
            'deterioration_status' => "ADD COLUMN deterioration_status VARCHAR(30) NULL",
            'deterioration_note' => "ADD COLUMN deterioration_note TEXT NULL",
        ],
        'events' => [
            'start_at' => "ADD COLUMN start_at DATETIME NULL",
            'end_at' => "ADD COLUMN end_at DATETIME NULL",
        ],
        'visit_registrations' => [
            'assigned_admin_id' => "ADD COLUMN assigned_admin_id INT NULL",
            'assignment_status' => "ADD COLUMN assignment_status VARCHAR(30) NOT NULL DEFAULT 'pending'",
            'assignment_note' => "ADD COLUMN assignment_note TEXT NULL",
            'admin_notification_seen' => "ADD COLUMN admin_notification_seen TINYINT(1) NOT NULL DEFAULT 1",
        ],
        'reviews' => [
            'email' => "ADD COLUMN email VARCHAR(100) NULL",
            'guest_name' => "ADD COLUMN guest_name VARCHAR(100) NULL",
            'survey_cleanliness' => "ADD COLUMN survey_cleanliness TINYINT UNSIGNED NULL",
            'survey_staff' => "ADD COLUMN survey_staff TINYINT UNSIGNED NULL",
            'survey_experience' => "ADD COLUMN survey_experience TINYINT UNSIGNED NULL",
            'handwritten_text' => "ADD COLUMN handwritten_text VARCHAR(1000) NULL",
            'image' => "ADD COLUMN image VARCHAR(255) NULL",
            'admin_notification_seen' => "ADD COLUMN admin_notification_seen TINYINT(1) NOT NULL DEFAULT 1",
        ],
    ];

    foreach ($alterations as $table => $columns) {
        $tableResult = $database->query("SHOW TABLES LIKE '" . $database->real_escape_string($table) . "'");
        if (!$tableResult || $tableResult->num_rows === 0) {
            continue;
        }
        foreach ($columns as $column => $alterSql) {
            if (!museum_has_column($database, $table, $column)) {
                if (!$database->query("ALTER TABLE `{$table}` {$alterSql}")) {
                    error_log("Could not add {$table}.{$column}: " . $database->error);
                }
            }
        }
    }

    $visitTable = $database->query("SHOW TABLES LIKE 'visit_registrations'");
    if ($visitTable && $visitTable->num_rows > 0) {
        $emailColumn = $database->query("SHOW COLUMNS FROM visit_registrations LIKE 'email'");
        if ($emailColumn && ($emailDefinition = $emailColumn->fetch_assoc())
            && strtoupper((string) $emailDefinition['Null']) !== 'YES') {
            if (!$database->query('ALTER TABLE visit_registrations MODIFY email VARCHAR(100) NULL DEFAULT NULL')) {
                error_log('Could not make visit registration email optional: ' . $database->error);
            }
        }

        $visitIndexes = $database->query('SHOW INDEX FROM visit_registrations');
        if ($visitIndexes) {
            $existingIndexes = [];
            while ($index = $visitIndexes->fetch_assoc()) {
                $existingIndexes[$index['Key_name']] = true;
            }

            $uniqueIndexes = [
                'uq_visit_registrations_email_slot' => [
                    'email',
                    'SELECT 1 FROM visit_registrations
                     GROUP BY LOWER(TRIM(email)), visit_date, visit_time
                     HAVING COUNT(*) > 1 LIMIT 1',
                ],
                'uq_visit_registrations_phone_slot' => [
                    'phone',
                    'SELECT 1 FROM visit_registrations
                     GROUP BY TRIM(phone), visit_date, visit_time
                     HAVING COUNT(*) > 1 LIMIT 1',
                ],
            ];

            foreach ($uniqueIndexes as $indexName => [$column, $duplicateSql]) {
                if (isset($existingIndexes[$indexName])) {
                    continue;
                }

                $duplicates = $database->query($duplicateSql);
                if (!$duplicates) {
                    error_log("Could not check duplicate visit registrations for {$indexName}: " . $database->error);
                    continue;
                }
                if ($duplicates->num_rows > 0) {
                    error_log("Skipped {$indexName} because duplicate visit registrations already exist.");
                    continue;
                }

                if (!$database->query(
                    "ALTER TABLE visit_registrations
                     ADD UNIQUE KEY `{$indexName}` (`{$column}`, `visit_date`, `visit_time`)"
                )) {
                    error_log("Could not add {$indexName}: " . $database->error);
                }
            }
        } else {
            error_log('Could not inspect visit registration indexes: ' . $database->error);
        }
    }

}

museum_ensure_feature_schema($conn);

// Hàm thực thi query và trả về tất cả kết quả
function query($sql) {
    global $conn;
    $result = $conn->query($sql);
    if (!$result) {
        die("Query failed: " . $conn->error);
    }
    return $result;
}

// Hàm escape dữ liệu
function escape($str) {
    global $conn;
    return $conn->real_escape_string($str);
}
?>
