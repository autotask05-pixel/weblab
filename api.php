<?php
header('Content-Type: application/json; charset=utf-8');

$host = 'sql209.infinityfree.com';
$port = 3306;
$db   = 'if0_43728590_XXX';       // Replace XXX with your actual DB suffix from the list
$user = 'if0_43728590';
$pass = 'YOUR_VPANEL_PASSWORD';   // Paste your vPanel / hosting password here

$dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Database connection failed.']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->query(
        'SELECT id, full_name, email, course, mode, start_date, experience, created_at
         FROM enrollments
         ORDER BY id DESC
         LIMIT 20'
    );
    echo json_encode(['ok' => true, 'data' => $stmt->fetchAll()]);
    exit;
}

if ($method === 'POST') {
    $full_name  = trim($_POST['full_name'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $phone      = trim($_POST['phone'] ?? '');
    $course     = trim($_POST['course'] ?? '');
    $mode       = trim($_POST['mode'] ?? '');
    $start_date = trim($_POST['start_date'] ?? '');
    $experience = trim($_POST['experience'] ?? 'Beginner');
    $notes      = trim($_POST['notes'] ?? '');

    $allowedModes = ['Online', 'In-Person', 'Hybrid'];
    $allowedExp   = ['Beginner', 'Intermediate', 'Advanced'];

    if ($full_name === '' || $course === '' || $phone === '' || $start_date === '') {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Please fill in all required fields.']);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Please enter a valid email address.']);
        exit;
    }

    if (!in_array($mode, $allowedModes, true)) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Invalid delivery mode selected.']);
        exit;
    }

    if (!in_array($experience, $allowedExp, true)) {
        $experience = 'Beginner';
    }

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO enrollments (full_name, email, phone, course, mode, start_date, experience, notes)
             VALUES (:full_name, :email, :phone, :course, :mode, :start_date, :experience, :notes)'
        );
        $stmt->execute([
            ':full_name'  => $full_name,
            ':email'      => $email,
            ':phone'      => $phone,
            ':course'     => $course,
            ':mode'       => $mode,
            ':start_date' => $start_date,
            ':experience' => $experience,
            ':notes'      => $notes !== '' ? $notes : null,
        ]);

        echo json_encode(['ok' => true, 'message' => 'Enrollment submitted successfully!', 'id' => $pdo->lastInsertId()]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            http_response_code(409);
            echo json_encode(['ok' => false, 'error' => 'This email is already enrolled.']);
        } else {
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'Could not save enrollment.']);
        }
    }
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);