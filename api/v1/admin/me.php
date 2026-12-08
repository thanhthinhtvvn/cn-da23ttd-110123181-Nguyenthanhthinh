<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';

api_require_method('GET');
$admin = api_require_admin($conn);

api_respond([
    'data' => [
        'id' => (int) $admin['id'],
        'username' => (string) $admin['username'],
        'full_name' => (string) $admin['full_name'],
    ],
]);
