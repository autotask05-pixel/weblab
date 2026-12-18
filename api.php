<?php
header('Content-Type: application/json; charset=utf-8');

// Keep real database credentials in config.php, outside Git.
$configFile = __DIR__ . '/config.php';
$config = require (is_file($configFile) ? $configFile : __DIR__ . '/config.example.php');

$courses = [
    'Full-Stack Web Development',
    'Computer Networks & Security',
    'Database Systems & SQL',
    'Systems Programming in Rust',
];
$modes = ['Online', 'In-Person', 'Hybrid'];
$experienceLevels = ['Beginner', 'Intermediate', 'Advanced'];

function sendError($message, $statusCode) {
    http_response_code($statusCode);
    echo json_encode(['ok' => false, 'error' => $message]);
    exit;
}

// Read text safely, including requests that send unexpected array values.
function readText($input, $key, $default = '') {
    $value = $input[$key] ?? $default;
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || strpos($value, "\0") !== false) {
        sendError('Invalid value for ' . $key . '.', 422);
    }
    return trim($value);
}

function connectDatabase($config) {
    $dsn = 'mysql:host=' . $config['host'] . ';port=' . $config['port']
         . ';dbname=' . $config['database'] . ';charset=utf8mb4';
    try {
        return new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        sendError('Database connection failed.', 500);
    }
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $course = readText($_GET, 'course');
    if ($course !== '' && !in_array($course, $courses, true)) {
        sendError('Invalid course filter.', 422);
    }

    $pdo = connectDatabase($config);

    try {
        // COUNT(*) counts every record, while the roster shows only the newest 20.
        $total = (int) $pdo->query('SELECT COUNT(*) FROM enrollments')->fetchColumn();
        $statistics = $pdo->query(
            'SELECT mode, COUNT(*) AS total FROM enrollments GROUP BY mode'
        )->fetchAll();

        $where = '';
        $params = [];

        if ($course !== '') {
            $where = ' WHERE course = :course';
            $params['course'] = $course;
        }

        // Use the same filter to count the matching enrollments.
        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM enrollments' . $where);
        $countStmt->execute($params);
        $matched = (int) $countStmt->fetchColumn();

        $sql = 'SELECT id, full_name, course, mode, start_date, experience, created_at
                FROM enrollments' . $where . ' ORDER BY id DESC LIMIT 20';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        echo json_encode([
            'ok' => true,
            'data' => $stmt->fetchAll(),
            'total' => $total,
            'matched' => $matched,
            'statistics' => $statistics,
        ]);
    } catch (PDOException $e) {
        sendError('Could not load enrollments.', 500);
    }
    exit;
}

if ($method === 'POST') {
    $full_name = readText($_POST, 'full_name');
    $email = readText($_POST, 'email');
    $phone = readText($_POST, 'phone');
    $course = readText($_POST, 'course');
    $mode = readText($_POST, 'mode');
    $start_date = readText($_POST, 'start_date');
    $experience = readText($_POST, 'experience', 'Beginner');
    $notes = readText($_POST, 'notes');

    if ($full_name === '' || $email === '' || $phone === '' || $course === '' || $start_date === '') {
        sendError('Please fill in all required fields.', 422);
    }
    if (mb_strlen($full_name, 'UTF-8') > 120) {
        sendError('Full name must be 120 characters or fewer.', 422);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 160) {
        sendError('Please enter a valid email address (up to 160 characters).', 422);
    }

    $phoneDigits = preg_replace('/\D/', '', $phone);
    if (!preg_match('/^\+?[0-9 ().-]+$/', $phone) || strlen($phone) > 25
        || strlen($phoneDigits) < 7 || strlen($phoneDigits) > 15) {
        sendError('Please enter a phone number with 7 to 15 digits.', 422);
    }

    $date = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $start_date)
        ? DateTime::createFromFormat('!Y-m-d', $start_date) : false;
    if (!$date || $date->format('Y-m-d') !== $start_date || $start_date < '1000-01-01') {
        sendError('Please enter a valid start date.', 422);
    }
    if (!in_array($course, $courses, true)) {
        sendError('Please select a valid course.', 422);
    }
    if (!in_array($mode, $modes, true)) {
        sendError('Invalid delivery mode selected.', 422);
    }
    if (!in_array($experience, $experienceLevels, true)) {
        sendError('Invalid experience level selected.', 422);
    }
    if (mb_strlen($notes, 'UTF-8') > 2000) {
        sendError('Additional notes must be 2000 characters or fewer.', 422);
    }

    $pdo = connectDatabase($config);

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO enrollments (full_name, email, phone, course, mode, start_date, experience, notes)
             VALUES (:full_name, :email, :phone, :course, :mode, :start_date, :experience, :notes)'
        );
        $stmt->execute([
            'full_name' => $full_name,
            'email' => $email,
            'phone' => $phone,
            'course' => $course,
            'mode' => $mode,
            'start_date' => $start_date,
            'experience' => $experience,
            'notes' => $notes !== '' ? $notes : null,
        ]);

        echo json_encode(['ok' => true, 'message' => 'Enrollment submitted successfully!', 'id' => $pdo->lastInsertId()]);
    } catch (PDOException $e) {
        // MySQL error 1062 means a duplicate value for a unique column.
        if (($e->errorInfo[1] ?? null) === 1062) {
            sendError('This email is already enrolled.', 409);
        }
        sendError('Could not save enrollment.', 500);
    }
    exit;
}

header('Allow: GET, POST');
sendError('Method not allowed.', 405);
