<?php
require_once 'api/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$tracking_id = mysqli_real_escape_string($conn, $_GET['id'] ?? '');
$user_role = $_SESSION['role'];
$user_name = $_SESSION['name'];
$user_id = $_SESSION['user_id'];

// Get initials
$words = explode(" ", $user_name);
$initials = "";
foreach ($words as $w) { if(!empty($w)) $initials .= strtoupper($w[0]); }
$display_initials = substr($initials, 0, 2);

$query = "SELECT c.*, u.name as real_name, u.email as student_email 
          FROM concerns c 
          LEFT JOIN users u ON c.student_id = u.student_id 
          WHERE c.tracking_id = '$tracking_id'";

$result = mysqli_query($conn, $query);
$concern = mysqli_fetch_assoc($result);

if (!$concern) {
    $redirect = ($user_role === 'coach') ? 'concerns-table.php' : 'student-dashboard.php';
    echo "<script>alert('Concern not found!'); window.location.href='$redirect';</script>";
    exit;
}

// Check if student owns this concern (for reply permission)
$can_reply = false;
if ($user_role === 'student' && $concern['student_id'] === $_SESSION['student_id']) {
    $can_reply = true;
}

// Fetch attachments
$attachments_query = "SELECT * FROM concern_attachments WHERE tracking_id = '$tracking_id' ORDER BY uploaded_at ASC";
$attachments_result = mysqli_query($conn, $attachments_query);
$attachments = [];
while ($att = mysqli_fetch_assoc($attachments_result)) {
    $attachments[] = $att;
}
$attachment_count = count($attachments);

// Fetch responses
$responses_query = "SELECT * FROM concern_responses WHERE tracking_id = '$tracking_id' ORDER BY created_at ASC";
$responses_result = mysqli_query($conn, $responses_query);
$responses = [];
if ($responses_result) {
    while ($resp = mysqli_fetch_assoc($responses_result)) {
        $responses[] = $resp;
    }
}

$display_name = ($concern['is_anonymous'] == 1) ? "Anonymous Student" : $concern['real_name'];
$display_id = ($concern['is_anonymous'] == 1) ? "---" : $concern['student_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Concern Details - Kasama Support Hub</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .concern-detail-container { max-width: 1200px; margin: 0 auto; }
        .concern-header { background: white; padding: 25px 30px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); margin-bottom: 25px; }
        .concern-id-badge { display: inline-block; background: #e8f5e9; color: #2e7d32; padding: 8px 16px; border-radius: 6px; font-weight: 600; font-size: 18px; margin-bottom: 15px; }
        .concern-meta { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-top: 20px; }
        .meta-item { display: flex; flex-direction: column; gap: 5px; }
        .meta-label { font-size: 12px; color: #666; text-transform: uppercase; font-weight: 600; }
        .meta-value { font-size: 14px; color: #333; font-weight: 500; }
        .concern-content { display: grid; grid-template-columns: 2fr 1fr; gap: 25px; }
        .concern-card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); margin-bottom: 20px; }
        .concern-description { line-height: 1.8; color: #555; font-size: 15px; white-space: pre-wrap; }
        .response-form { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
        .response-form textarea { width: 100%; min-height: 100px; padding: 12px; border: 1px solid #e0e0e0; border-radius: 8px; margin-bottom: 15px; font-family: inherit; font-size: 14px; box-sizing: border-box; resize: vertical; }
        .info-card { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); margin-bottom: 20px; }
        .btn-submit { background: #4a7c2c; color: white; padding: 12px 24px; border-radius: 8px; border: none; cursor: pointer; font-weight: 600; font-size: 14px; }
        .btn-submit:hover { background: #3d6624; }
        .btn-submit:disabled { background: #ccc; cursor: not-allowed; }
        
        /* Chat-Style Response Thread */
        .chat-container { max-height: 500px; overflow-y: auto; padding: 10px 0; }
        .chat-message { display: flex; margin-bottom: 15px; }
        .chat-message.coach { justify-content: flex-start; }
        .chat-message.student { justify-content: flex-end; }
        
        .chat-bubble { max-width: 75%; padding: 12px 16px; border-radius: 12px; position: relative; }
        .chat-message.coach .chat-bubble { background: #f0f7ec; border-bottom-left-radius: 4px; }
        .chat-message.student .chat-bubble { background: #e3f2fd; border-bottom-right-radius: 4px; }
        
        .chat-sender { font-weight: 600; font-size: 13px; margin-bottom: 5px; display: flex; align-items: center; gap: 8px; }
        .chat-message.coach .chat-sender { color: #2e7d32; }
        .chat-message.student .chat-sender { color: #1565c0; }
        
        .chat-text { color: #333; line-height: 1.5; font-size: 14px; }
        .chat-time { font-size: 11px; color: #999; margin-top: 6px; }
        
        .chat-avatar { width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 14px; font-weight: 600; flex-shrink: 0; }
        .chat-message.coach .chat-avatar { background: #4a7c2c; color: white; margin-right: 10px; }
        .chat-message.student .chat-avatar { background: #1565c0; color: white; margin-left: 10px; order: 2; }
        
        .no-messages { text-align: center; padding: 40px; color: #888; }
        .no-messages .icon { font-size: 48px; margin-bottom: 10px; }
        
        /* Status Badge Colors */
        .status-pending { color: #ef6c00; }
        .status-in-progress { color: #1565c0; }
        .status-resolved { color: #2e7d32; }
        
        /* Reopened Notice */
        .reopened-notice { background: #fff3e0; padding: 12px 16px; border-radius: 8px; margin-bottom: 15px; display: flex; align-items: center; gap: 10px; }
        .reopened-notice .icon { font-size: 20px; }
        .reopened-notice .text { color: #e65100; font-size: 14px; }
        
        /* Attachments */
        .attachment-item { display: flex; align-items: center; justify-content: space-between; padding: 12px 15px; background: #f8f9fa; border-radius: 8px; margin-bottom: 10px; border: 1px solid #e9ecef; cursor: pointer; transition: all 0.2s ease; }
        .attachment-item:hover { background: #e8f5e9; border-color: #4a7c2c; }
        .attachment-info { display: flex; align-items: center; gap: 12px; }
        .attachment-icon { font-size: 24px; }
        .attachment-name { font-weight: 500; color: #333; font-size: 14px; }
        .attachment-meta { font-size: 12px; color: #888; }
        .btn-download { padding: 6px 12px; background: #1a4a72; color: white; border: none; border-radius: 6px; cursor: pointer; text-decoration: none; font-size: 12px; }
        
        .btn-back { background: white; border: 1px solid #ddd; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-size: 14px; }
        .btn-back:hover { background: #f5f5f5; }

        @media (max-width: 900px) {
            .concern-content { grid-template-columns: 1fr; }
            .chat-bubble { max-width: 85%; }
        }
    </style>
</head>
<body>
    <nav class="top-nav">
        <div class="nav-content">
            <div class="nav-left"><span class="nav-title">Kasama Support Hub</span></div>
            <div class="nav-right"><a href="api/logout.php" style="color:white; text-decoration:none; font-weight:bold;">Logout</a></div>
        </div>
    </nav>

    <div class="dashboard-wrapper">
        <header class="dashboard-header">
            <div class="header-left">
                <img src="images/phinma-logo.png" alt="Logo" class="header-logo">
                <span class="header-title">Concern Details</span>
            </div>
            <div class="header-right">
                <?php if ($user_role === 'coach'): ?>
                    <button class="btn-back" onclick="window.location.href='concerns-table.php'">← Back to Table</button>
                <?php else: ?>
                    <button class="btn-back" onclick="window.location.href='student-dashboard.php'">← Back to Dashboard</button>
                <?php endif; ?>
                <div class="user-profile">
                    <div class="user-avatar"><?php echo $display_initials; ?></div>
                    <span class="user-name"><?php echo htmlspecialchars($user_name); ?></span>
                </div>
            </div>
        </header>

        <main class="dashboard-main">
            <div class="concern-detail-container">
                <div class="concern-header">
                    <div class="concern-id-badge"><?php echo $concern['tracking_id']; ?></div>
                    <h1 style="font-size: 24px; color: #1a1a1a;"><?php echo htmlspecialchars($concern['subject']); ?></h1>
                    
                    <div class="concern-meta">
                        <div class="meta-item">
                            <span class="meta-label">Student</span>
                            <span class="meta-value"><?php echo $display_name; ?></span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Student ID</span>
                            <span class="meta-value"><?php echo $display_id; ?></span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Category</span>
                            <span class="meta-value"><?php echo $concern['category']; ?></span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Status</span>
                            <?php 
                            $status_class = 'status-' . strtolower(str_replace(' ', '-', $concern['status']));
                            ?>
                            <span class="meta-value <?php echo $status_class; ?>" id="statusBadge"><?php echo $concern['status']; ?></span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Urgency</span>
                            <span class="meta-value"><?php echo $concern['urgency']; ?></span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Submitted</span>
                            <span class="meta-value"><?php echo date('M d, Y h:i A', strtotime($concern['created_at'])); ?></span>
                        </div>
                    </div>
                </div>

                <div class="concern-content">
                    <div class="concern-main">
                        <!-- Description -->
                        <div class="concern-card">
                            <h2 class="card-title">📝 Concern Description</h2>
                            <div class="concern-description"><?php echo nl2br(htmlspecialchars($concern['description'])); ?></div>
                        </div>

                        <!-- Attachments -->
                        <div class="concern-card">
                            <h2 class="card-title">📎 Attachments <?php if ($attachment_count > 0) echo "($attachment_count)"; ?></h2>
                            <?php if ($attachment_count > 0): ?>
                                <div class="attachments-list">
                                    <?php foreach ($attachments as $att): 
                                        $icons = ['pdf'=>'📄','doc'=>'📝','docx'=>'📝','xls'=>'📊','xlsx'=>'📊','jpg'=>'🖼️','jpeg'=>'🖼️','png'=>'🖼️','gif'=>'🖼️'];
                                        $icon = $icons[$att['file_extension']] ?? '📎';
                                        $size = $att['file_size'];
                                        $size_formatted = $size >= 1048576 ? round($size / 1048576, 2) . ' MB' : round($size / 1024, 2) . ' KB';
                                    ?>
                                    <div class="attachment-item" onclick="window.open('<?php echo $att['file_path']; ?>', '_blank')">
                                        <div class="attachment-info">
                                            <span class="attachment-icon"><?php echo $icon; ?></span>
                                            <div>
                                                <div class="attachment-name"><?php echo htmlspecialchars($att['original_name']); ?></div>
                                                <div class="attachment-meta"><?php echo $size_formatted; ?> • <?php echo date('M d, Y', strtotime($att['uploaded_at'])); ?></div>
                                            </div>
                                        </div>
                                        <div onclick="event.stopPropagation();">
                                            <a href="<?php echo $att['file_path']; ?>" download class="btn-download">⬇️ Download</a>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p style="color: #888; font-style: italic;">No attachments for this concern.</p>
                            <?php endif; ?>
                        </div>

                        <!-- Conversation Thread -->
                        <div class="concern-card">
                            <h2 class="card-title">💬 Conversation Thread</h2>
                            <div class="chat-container" id="chatContainer">
                                <?php if (count($responses) > 0): ?>
                                    <?php foreach ($responses as $resp): 
                                        $is_coach = ($resp['sender_role'] ?? 'coach') === 'coach';
                                        $msg_class = $is_coach ? 'coach' : 'student';
                                        $avatar_text = strtoupper(substr($resp['responder_name'], 0, 2));
                                        if ($resp['responder_name'] === 'Anonymous Student') $avatar_text = '?';
                                        $sender_icon = $is_coach ? '🧑‍🏫' : '🧑‍🎓';
                                    ?>
                                    <div class="chat-message <?php echo $msg_class; ?>">
                                        <?php if ($is_coach): ?>
                                        <div class="chat-avatar"><?php echo $avatar_text; ?></div>
                                        <?php endif; ?>
                                        <div class="chat-bubble">
                                            <div class="chat-sender">
                                                <?php echo $sender_icon; ?> <?php echo htmlspecialchars($resp['responder_name']); ?>
                                            </div>
                                            <div class="chat-text"><?php echo nl2br(htmlspecialchars($resp['message'])); ?></div>
                                            <div class="chat-time"><?php echo date('M d, Y - h:i A', strtotime($resp['created_at'])); ?></div>
                                        </div>
                                        <?php if (!$is_coach): ?>
                                        <div class="chat-avatar"><?php echo $avatar_text; ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="no-messages">
                                        <div class="icon">💬</div>
                                        <p>No messages yet. <?php echo $user_role === 'coach' ? 'Be the first to reply!' : 'Waiting for coach response.'; ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Reply Form -->
                        <?php if ($user_role === 'coach'): ?>
                        <!-- COACH REPLY FORM -->
                        <div class="response-form">
                            <h2 class="card-title">✏️ Send Reply</h2>
                            <textarea placeholder="Write your response to the student..." id="responseMessage" required></textarea>
                            <div style="margin-bottom: 15px;">
                                <label style="font-weight: 600; margin-bottom: 8px; display: block;">Update Status:</label>
                                <select id="statusUpdate" style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid #ddd;">
                                    <option value="Pending" <?php if($concern['status']=='Pending') echo 'selected'; ?>>Pending</option>
                                    <option value="In Progress" <?php if($concern['status']=='In Progress') echo 'selected'; ?>>In Progress</option>
                                    <option value="Resolved" <?php if($concern['status']=='Resolved') echo 'selected'; ?>>Resolved</option>
                                </select>
                            </div>
                            <button class="btn-submit" id="coachSubmitBtn" onclick="submitCoachResponse()">📤 Send Response</button>
                        </div>
                        <?php elseif ($can_reply): ?>
                        <!-- STUDENT REPLY FORM -->
                        <div class="response-form">
                            <h2 class="card-title">✏️ Add Follow-up</h2>
                            <?php if ($concern['status'] === 'Resolved'): ?>
                            <div class="reopened-notice">
                                <span class="icon">ℹ️</span>
                                <span class="text">This concern is resolved. Sending a reply will reopen it for further review.</span>
                            </div>
                            <?php endif; ?>
                            <textarea placeholder="Add additional information or follow-up to your concern..." id="studentMessage" required></textarea>
                            <button class="btn-submit" id="studentSubmitBtn" onclick="submitStudentReply()" style="background: #1565c0;">💬 Send Follow-up</button>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Sidebar -->
                    <div class="concern-sidebar">
                        <?php if ($user_role === 'coach'): ?>
                        <div class="info-card">
                            <h3>📧 Student Contact</h3>
                            <p style="font-size:14px; margin-top:10px;">
                                <?php echo ($concern['is_anonymous'] == 1) ? "Contact hidden (Anonymous)" : htmlspecialchars($concern['student_email']); ?>
                            </p>
                        </div>
                        <?php endif; ?>
                        <div class="info-card">
                            <h3>📊 Quick Stats</h3>
                            <p style="font-size:14px; margin-top:10px;">
                                <strong>Messages:</strong> <?php echo count($responses); ?><br>
                                <strong>Attachments:</strong> <?php echo $attachment_count; ?>
                            </p>
                        </div>
                        <div class="info-card">
                            <h3>📅 Timeline</h3>
                            <p style="font-size:13px; margin-top:10px; line-height: 1.8;">
                                <strong>Submitted:</strong><br><?php echo date('M d, Y h:i A', strtotime($concern['created_at'])); ?><br><br>
                                <?php if ($concern['first_response_at']): ?>
                                <strong>First Response:</strong><br><?php echo date('M d, Y h:i A', strtotime($concern['first_response_at'])); ?><br><br>
                                <?php endif; ?>
                                <?php if ($concern['resolved_at'] && $concern['status'] === 'Resolved'): ?>
                                <strong>Resolved:</strong><br><?php echo date('M d, Y h:i A', strtotime($concern['resolved_at'])); ?>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
    // Scroll chat to bottom
    document.addEventListener('DOMContentLoaded', function() {
        var chatContainer = document.getElementById('chatContainer');
        if (chatContainer) {
            chatContainer.scrollTop = chatContainer.scrollHeight;
        }
    });

    // Coach submit response
    function submitCoachResponse() {
        var message = document.getElementById('responseMessage').value.trim();
        var status = document.getElementById('statusUpdate').value;
        var btn = document.getElementById('coachSubmitBtn');
        
        if (!message) {
            alert('Please write a response message.');
            return;
        }
        
        btn.disabled = true;
        btn.textContent = 'Sending...';
        
        var formData = new FormData();
        formData.append('tracking_id', '<?php echo $tracking_id; ?>');
        formData.append('message', message);
        formData.append('status', status);
        
        fetch('api/submit-response.php', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('✅ Response sent successfully!');
                    location.reload();
                } else {
                    alert('❌ Error: ' + data.message);
                    btn.disabled = false;
                    btn.textContent = '📤 Send Response';
                }
            })
            .catch(err => {
                alert('❌ Connection error');
                btn.disabled = false;
                btn.textContent = '📤 Send Response';
            });
    }

    // Student submit reply
    function submitStudentReply() {
        var message = document.getElementById('studentMessage').value.trim();
        var btn = document.getElementById('studentSubmitBtn');
        
        if (!message) {
            alert('Please write a message.');
            return;
        }
        
        btn.disabled = true;
        btn.textContent = 'Sending...';
        
        var formData = new FormData();
        formData.append('tracking_id', '<?php echo $tracking_id; ?>');
        formData.append('message', message);
        
        fetch('api/submit-student-reply.php', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    var msg = '✅ Follow-up sent successfully!';
                    if (data.status_reopened) {
                        msg += '\n\nThis concern has been reopened for further review.';
                    }
                    alert(msg);
                    location.reload();
                } else {
                    alert('❌ Error: ' + data.message);
                    btn.disabled = false;
                    btn.textContent = '💬 Send Follow-up';
                }
            })
            .catch(err => {
                alert('❌ Connection error');
                btn.disabled = false;
                btn.textContent = '💬 Send Follow-up';
            });
    }
    </script>
</body>
</html>