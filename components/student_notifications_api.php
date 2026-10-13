<?php
/**
 * Small endpoint for the student notification bell.
 * Called by components/student_notifications.php (no route needed).
 *
 *   POST action=seen             -> marks the bell as opened (clears the red count)
 *   POST action=change_password  -> current_password, new_password, confirm_password
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json');

// Paths below are relative to this folder, same depth as /public
chdir(__DIR__);
require_once "../app/models/Students.php";

$userId = (int) ($_SESSION['user_id'] ?? 0);
if (!$userId || ($_SESSION['role'] ?? '') !== 'student') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Please log in again.']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Not allowed.']);
    exit;
}

$model = new Students();
$model->ensureNotificationSchema();
$action = $_POST['action'] ?? '';

try {
    if ($action === 'seen') {
        $model->markStudentNotificationsSeen($userId);
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'read') {
        $key = (string) ($_POST['key'] ?? '');
        if (preg_match('/^(?:[ando]:\d+|ret:\d+:\d+)$/', $key)) {
            $model->markNotificationRead($userId, $key);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid key.']);
        }
        exit;
    }

    if ($action === 'change_password') {
        $result = $model->changeStudentPassword(
            $userId,
            (string) ($_POST['current_password'] ?? ''),
            (string) ($_POST['new_password'] ?? ''),
            (string) ($_POST['confirm_password'] ?? '')
        );
        echo json_encode($result);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Unknown action.']);
} catch (\Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'Something went wrong. Please try again.']);
}