<?php
require_once 'config.php';
header('Content-Type: application/json');

// Only students can use this
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$tracking_id = mysqli_real_escape_string($conn, $_POST['tracking_id'] ?? '');
$message = mysqli_real_escape_string($conn, $_POST['message'] ?? '');

if (empty($tracking_id) || empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Tracking ID and message are required']);
    exit;
}

// Verify this concern belongs to the student
$student_id = $_SESSION['student_id'];
$concern_query = "SELECT c.id, c.status, c.subject, c.is_anonymous 
                  FROM concerns c 
                  WHERE c.tracking_id = '$tracking_id' AND c.student_id = '$student_id'";
$concern_result = mysqli_query($conn, $concern_query);

if (!$concern_result || mysqli_num_rows($concern_result) === 0) {
    echo json_encode(['success' => false, 'message' => 'Concern not found or access denied']);
    exit;
}

$concern = mysqli_fetch_assoc($concern_result);
$concern_id = $concern['id'];
$old_status = $concern['status'];

// Get student info
$responder_id = $_SESSION['user_id'];
$responder_name = $concern['is_anonymous'] ? 'Anonymous Student' : $_SESSION['name'];

// Insert student reply
$insert_sql = "INSERT INTO concern_responses (concern_id, tracking_id, responder_id, responder_name, sender_role, message) 
               VALUES ('$concern_id', '$tracking_id', '$responder_id', '$responder_name', 'student', '$message')";

if (!mysqli_query($conn, $insert_sql)) {
    echo json_encode(['success' => false, 'message' => 'Failed to save reply: ' . mysqli_error($conn)]);
    exit;
}

// If concern was Resolved, reopen it to "In Progress"
$status_reopened = false;
if ($old_status === 'Resolved') {
    mysqli_query($conn, "UPDATE concerns SET status = 'In Progress', updated_at = NOW() WHERE tracking_id = '$tracking_id'");
    $status_reopened = true;
}

// Update the updated_at timestamp
mysqli_query($conn, "UPDATE concerns SET updated_at = NOW() WHERE tracking_id = '$tracking_id'");

// ============================================
// NOTIFY ALL COACHES ABOUT STUDENT REPLY
// ============================================
require_once 'create-notification.php';

$coaches_query = "SELECT id FROM users WHERE role = 'coach'";
$coaches_result = mysqli_query($conn, $coaches_query);

$short_subject = strlen($concern['subject']) > 30 ? substr($concern['subject'], 0, 30) . '...' : $concern['subject'];
$display_name = $concern['is_anonymous'] ? 'A student' : $_SESSION['name'];

$notif_message = $status_reopened 
    ? "$display_name reopened concern: \"$short_subject\""
    : "$display_name replied to: \"$short_subject\"";

$notif_title = $status_reopened ? 'Concern Reopened 🔄' : 'New Student Reply 💬';

while ($coach = mysqli_fetch_assoc($coaches_result)) {
    create_notification(
        $coach['id'],
        'student_reply',
        $notif_title,
        $notif_message,
        'concern',
        $tracking_id,
        "concern-details.php?id=$tracking_id",
        $responder_id
    );
}
// ============================================

echo json_encode([
    'success' => true, 
    'message' => 'Reply sent successfully',
    'status_reopened' => $status_reopened
]);
?>