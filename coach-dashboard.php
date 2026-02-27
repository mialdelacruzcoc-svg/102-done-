    <?php
require_once 'api/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'coach') {
    header('Location: index.php');
    exit;
}

$coach_name = $_SESSION['name'];

$total_students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'student'"))['count'];
$total_concerns = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM concerns"))['count'];
$pending_concerns = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM concerns WHERE status = 'Pending'"))['count'];
$resolved_concerns = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM concerns WHERE status = 'Resolved'"))['count'];

$query_risk = "SELECT u.name, c.student_id, COUNT(c.id) as pending_count, MAX(c.created_at) as last_date 
                FROM concerns c 
                LEFT JOIN users u ON c.student_id = u.student_id 
                WHERE c.status = 'Pending' 
                GROUP BY c.student_id 
                ORDER BY last_date DESC";
$risk_result = mysqli_query($conn, $query_risk);

$apt_query = "SELECT a.*, u.name as student_name 
              FROM appointments a 
              JOIN users u ON a.student_id = u.student_id
              WHERE a.status IN ('Scheduled', 'Confirmed', 'Reschedule Requested') 
              ORDER BY a.appointment_date ASC";
$appointments_result = mysqli_query($conn, $apt_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coach Dashboard - Kasama Support Hub</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .modal { display: none; position: fixed; z-index: 10000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); }
        .modal-content { background: white; margin: 10% auto; padding: 25px; border-radius: 12px; width: 450px; box-shadow: 0 5px 15px rgba(0,0,0,0.3); }
        .status-badge { padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }
        .status-scheduled { background: #e3f2fd; color: #1565c0; }
        .status-confirmed { background: #e8f5e9; color: #2e7d32; }
        .status-reschedule { background: #fff3e0; color: #ef6c00; }
        .btn-confirm { background: #2e7d32; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; }
        .btn-resched { background: #ef6c00; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; }
        
        /* Notification Styles */
        .notif-wrapper {
            position: relative;
            display: inline-block;
        }
        .notif-bell {
            background: none;
            border: none;
            font-size: 22px;
            cursor: pointer;
            padding: 5px 10px;
            position: relative;
        }
        .notif-badge {
            position: absolute;
            top: -2px;
            right: 2px;
            background: #ff4444;
            color: white;
            border-radius: 50%;
            min-width: 18px;
            height: 18px;
            font-size: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        .notif-badge.hidden { display: none; }
        .notif-dropdown {
            display: none;
            position: absolute;
            top: 40px;
            right: 0;
            width: 340px;
            max-height: 450px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.2);
            z-index: 9999;
            overflow: hidden;
        }
        .notif-dropdown.show { display: block; }
        .notif-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            background: #f8f9fa;
        }
        .notif-header h4 { margin: 0; font-size: 14px; color: #333; }
        .mark-read-btn {
            background: none;
            border: none;
            color: #4a7c2c;
            font-size: 12px;
            cursor: pointer;
        }
        .notif-list {
            max-height: 320px;
            overflow-y: auto;
        }
        .notif-item {
            display: flex;
            gap: 10px;
            padding: 12px 15px;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            transition: background 0.2s;
        }
        .notif-item:hover { background: #f5f5f5; }
        .notif-item.unread { background: #f0f7ec; }
        .notif-item.unread:hover { background: #e5f2de; }
        .notif-empty {
            padding: 30px;
            text-align: center;
            color: #888;
        }
        .notif-footer {
            display: block;
            text-align: center;
            padding: 12px;
            background: #f8f9fa;
            color: #4a7c2c;
            font-weight: 600;
            text-decoration: none;
            border-top: 1px solid #eee;
            font-size: 13px;
            transition: background 0.2s;
        }
        .notif-footer:hover {
            background: #e8f5e9;
        }
    </style>
</head>
<body>
    <nav class="top-nav">
        <div class="nav-content">
            <div class="nav-left">
                <span class="hamburger">☰</span>
                <span class="nav-title">Kasama Support Hub</span>
            </div>
            <div class="nav-right" style="display: flex; align-items: center; gap: 15px;">
                <a href="api/logout.php" style="color: #ffffff; text-decoration: none; font-size: 14px; font-weight: bold;">Logout</a>
            </div>
        </div>
    </nav>

    <div class="dashboard-wrapper">
        <header class="dashboard-header">
            <div class="header-left">
                <img src="images/phinma-logo.png" alt="Logo" class="header-logo">
                <span class="header-title">Coach Dashboard</span>
            </div>
            <div class="header-right">
                <!-- NOTIFICATION BELL -->
                <div class="notif-wrapper">
                    <button class="notif-bell" id="notifBell" type="button">
                        🔔
                        <span class="notif-badge hidden" id="notifBadge">0</span>
                    </button>
                    <div class="notif-dropdown" id="notifDropdown">
                        <div class="notif-header">
                            <h4>🔔 Notifications</h4>
                            <button class="mark-read-btn" id="markAllBtn" type="button">Mark all read</button>
                        </div>
                        <div class="notif-list" id="notifList">
                            <div class="notif-empty">Loading...</div>
                        </div>
                        <!-- VIEW ALL LINK -->
                        <a href="coach-notifications.php" class="notif-footer">
                            View All Notifications →
                        </a>
                    </div>
                </div>
                <!-- END NOTIFICATION BELL -->
                
                <div class="user-profile">
                    <div class="user-avatar">CH</div>
                    <span class="user-name">Coach <?php echo $coach_name; ?></span>
                </div>
            </div>
        </header>

        <main class="dashboard-main">
            <h1 class="page-title">Dashboard Overview</h1>

            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-icon">👥</div>
                    <div class="stat-number green"><?php echo $total_students; ?></div>
                    <div class="stat-label">Total Students</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">📊</div>
                    <div class="stat-number blue"><?php echo $total_concerns; ?></div>
                    <div class="stat-label">Total Concerns</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">⏳</div>
                    <div class="stat-number orange"><?php echo $pending_concerns; ?></div>
                    <div class="stat-label">Pending</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">✅</div>
                    <div class="stat-number green"><?php echo $resolved_concerns; ?></div>
                    <div class="stat-label">Resolved</div>
                </div>
            </div>

            <div class="action-bar">
                <div class="action-bar">
    <div style="display: flex; gap: 12px; flex-wrap: wrap;">
        <button class="btn-submit" onclick="window.location.href='coach-appointments.php'">📅 Manage Appointments</button>
        <button class="btn-submit" style="background:#4a7c2c;" onclick="window.location.href='coach-faq-manager.php'">⚙️ Manage FAQ Hub</button>
        <button class="btn-submit" onclick="window.location.href='concerns-table.php'">📋 View All Concerns</button>
        <button class="btn-submit" onclick="window.location.href='analytics.php'">📊 View Detailed Analytics</button>
        <button class="btn-submit" style="background:#4a7c2c;" onclick="window.location.href='coach-notifications.php'">🔔 All Notifications</button>
        <button class="btn-submit" style="background:#4a7c2c;" onclick="window.location.href='coach-calendar.php'"> Manage Calendar</button>
    </div>
</div>

            <div class="analytics-section" style="margin-top: 30px;">
                <h2 class="section-title">📅 Upcoming Appointments</h2>
                <div class="risk-students-table">
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 20%;">Student Name</th>
                                <th style="width: 25%;">Date & Time</th>
                                <th style="width: 15%;">Status</th>
                                <th style="width: 40%;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($appointments_result && mysqli_num_rows($appointments_result) > 0): ?>
                                <?php while($apt = mysqli_fetch_assoc($appointments_result)): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($apt['student_name']); ?></strong></td>
                                    <td style="white-space: nowrap;">
                                        <span style="color: #666;"><?php echo date('M d, Y', strtotime($apt['appointment_date'])); ?></span>
                                        <strong style="margin-left: 8px; color: #4a7c2c;">| <?php echo $apt['appointment_time']; ?></strong>
                                    </td>
                                    <td>
                                        <?php 
                                            $status_class = ($apt['status'] == 'Confirmed') ? 'status-confirmed' : (($apt['status'] == 'Reschedule Requested') ? 'status-reschedule' : 'status-scheduled');
                                        ?>
                                        <span class="status-badge <?php echo $status_class; ?>" style="display: inline-block; min-width: 80px; text-align: center;">
                                            <?php echo $apt['status']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 8px; flex-wrap: nowrap;">
                                            <?php if($apt['status'] !== 'Confirmed'): ?>
                                                <button class="btn-confirm" onclick="updateAptStatus(<?php echo $apt['id']; ?>, 'Confirmed')" style="font-size: 12px; padding: 6px 10px;">Confirm</button>
                                            <?php endif; ?>
                                            <button class="btn-resched" onclick="openReschedModal(<?php echo $apt['id']; ?>)" style="font-size: 12px; padding: 6px 10px;">Reschedule</button>
                                            <button class="btn-action" onclick="updateAptStatus(<?php echo $apt['id']; ?>, 'Completed')" style="font-size: 12px; padding: 6px 10px; border: 1px solid #4a7c2c; background: white; color: #4a7c2c;">Done</button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" style="text-align:center; padding:30px; color:#999;">No scheduled appointments found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="analytics-section" style="margin-top: 30px;">
                <h2 class="section-title">⚠️ Students Needing Attention</h2>
                <div class="risk-students-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Student Name</th>
                                <th>Student ID</th>
                                <th>Pending Concerns</th>
                                <th>Last Submission</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(mysqli_num_rows($risk_result) > 0): ?>
                                <?php while($row = mysqli_fetch_assoc($risk_result)): ?>
                                <tr>
                                    <td><?php echo $row['name']; ?></td>
                                    <td><?php echo $row['student_id']; ?></td>
                                    <td><?php echo $row['pending_count']; ?></td>
                                    <td><?php echo date('M d, Y', strtotime($row['last_date'])); ?></td>
                                    <td><button class="btn-action" onclick="window.location.href='concerns-table.php'">Review</button></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="5" style="text-align: center; padding: 40px; color: #999;">No students requiring attention.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <div id="reschedModal" class="modal">
        <div class="modal-content">
            <h3>💬 Reschedule Request</h3>
            <p style="font-size: 14px; color: #666; margin-bottom: 15px;">Send a message to the student regarding the schedule change.</p>
            <input type="hidden" id="modal_apt_id">
            <textarea id="modal_message" style="width:100%; height:120px; padding:10px; border:1px solid #ddd; border-radius:8px; font-family: inherit;" placeholder="Hi! I cannot make it today, can we move it to..."></textarea>
            <div style="display:flex; justify-content:flex-end; gap:10px; margin-top: 20px;">
                <button onclick="closeModal()" style="background:none; border:none; cursor:pointer;">Cancel</button>
                <button onclick="submitReschedule()" style="background:#ef6c00; color:white; border:none; padding:10px 20px; border-radius:6px; cursor:pointer; font-weight:bold;">Send & Request Reschedule</button>
            </div>
        </div>
    </div>

    <script>
        // ============================================
        // NOTIFICATION SYSTEM
        // ============================================
        (function() {
            const bell = document.getElementById('notifBell');
            const dropdown = document.getElementById('notifDropdown');
            const badge = document.getElementById('notifBadge');
            const list = document.getElementById('notifList');
            const markAllBtn = document.getElementById('markAllBtn');
            
            let isOpen = false;
            
            // Toggle dropdown
            bell.addEventListener('click', function(e) {
                e.stopPropagation();
                isOpen = !isOpen;
                
                if (isOpen) {
                    dropdown.classList.add('show');
                    loadNotifications();
                } else {
                    dropdown.classList.remove('show');
                }
            });
            
            // Close when clicking outside
            document.addEventListener('click', function(e) {
                if (!e.target.closest('.notif-wrapper')) {
                    dropdown.classList.remove('show');
                    isOpen = false;
                }
            });
            
            // Mark all read
            markAllBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                markAllAsRead();
            });
            
            // Load notifications
            async function loadNotifications() {
                list.innerHTML = '<div class="notif-empty">Loading...</div>';
                
                try {
                    const response = await fetch('api/get-notifications.php?limit=10', {
                        method: 'GET',
                        credentials: 'same-origin'
                    });
                    
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        renderNotifications(data.data);
                        updateBadge(data.unread_count);
                    } else {
                        list.innerHTML = '<div class="notif-empty">Error: ' + (data.message || 'Unknown error') + '</div>';
                    }
                } catch (err) {
                    console.error('Fetch error:', err);
                    list.innerHTML = '<div class="notif-empty">Failed to load notifications</div>';
                }
            }
            
            // Render notifications
            function renderNotifications(notifications) {
                if (!notifications || notifications.length === 0) {
                    list.innerHTML = '<div class="notif-empty">🔔 No notifications yet</div>';
                    return;
                }
                
                let html = '';
                notifications.forEach(function(n) {
                    const unreadClass = n.is_read == 0 ? 'unread' : '';
                    const safeUrl = n.url ? n.url.replace(/'/g, "\\'") : '';
                    
                    html += '<div class="notif-item ' + unreadClass + '" onclick="openNotification(' + n.id + ', \'' + safeUrl + '\', ' + n.is_read + ')">';
                    html += '<span style="font-size: 20px;">' + n.icon + '</span>';
                    html += '<div style="flex: 1; min-width: 0;">';
                    html += '<div style="font-weight: 600; font-size: 13px; color: #333;">' + escapeHtml(n.title) + '</div>';
                    html += '<div style="font-size: 12px; color: #666; margin-top: 2px;">' + escapeHtml(n.message) + '</div>';
                    html += '<div style="font-size: 11px; color: #999; margin-top: 4px;">' + n.time_ago + '</div>';
                    html += '</div></div>';
                });
                
                list.innerHTML = html;
            }
            
            // Update badge
            function updateBadge(count) {
                if (count > 0) {
                    badge.textContent = count > 99 ? '99+' : count;
                    badge.classList.remove('hidden');
                } else {
                    badge.classList.add('hidden');
                }
            }
            
            // Mark all as read
            async function markAllAsRead() {
                try {
                    const formData = new FormData();
                    formData.append('mark_all', 'true');
                    
                    await fetch('api/mark-notification-read.php', {
                        method: 'POST',
                        body: formData,
                        credentials: 'same-origin'
                    });
                    
                    loadNotifications();
                    updateBadge(0);
                } catch (err) {
                    console.error('Error:', err);
                }
            }
            
            // Escape HTML
            function escapeHtml(text) {
                if (!text) return '';
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }
            
            // Initial badge count
            async function fetchBadgeCount() {
                try {
                    const response = await fetch('api/get-notifications.php?limit=1', {
                        credentials: 'same-origin'
                    });
                    const data = await response.json();
                    
                    if (data.success) {
                        updateBadge(data.unread_count);
                    }
                } catch (err) {
                    console.error('Badge fetch error:', err);
                }
            }
            
            // Load badge on page load
            fetchBadgeCount();
            
            // Refresh every 60 seconds
            setInterval(fetchBadgeCount, 60000);
        })();
        
        // Global function for notification click
        async function openNotification(id, url, isRead) {
            if (isRead == 0) {
                const formData = new FormData();
                formData.append('notification_id', id);
                await fetch('api/mark-notification-read.php', {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin'
                });
            }
            
            if (url) {
                window.location.href = url;
            }
        }

        // ============================================
        // APPOINTMENT FUNCTIONS
        // ============================================
        function openReschedModal(id) {
            document.getElementById('modal_apt_id').value = id;
            document.getElementById('reschedModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('reschedModal').style.display = 'none';
        }

        async function updateAptStatus(id, status) {
            const formData = new FormData();
            formData.append('id', id);
            formData.append('status', status);
            
            try {
                const response = await fetch('api/update-appointment-status.php', { method: 'POST', body: formData });
                const res = await response.json();
                if(res.success) { 
                    alert('Status updated to ' + status); 
                    location.reload(); 
                } else {
                    alert('Error: ' + res.message);
                }
            } catch (e) { alert('System error occurred.'); }
        }

        async function submitReschedule() {
            const id = document.getElementById('modal_apt_id').value;
            const msg = document.getElementById('modal_message').value;
            
            if(!msg) return alert('Please provide a message for the student.');

            const formData = new FormData();
            formData.append('id', id);
            formData.append('status', 'Reschedule Requested');
            formData.append('message', msg);
            
            try {
                const response = await fetch('api/update-appointment-status.php', { method: 'POST', body: formData });
                const res = await response.json();
                if(res.success) { 
                    alert('Reschedule request sent!'); 
                    location.reload(); 
                } else {
                    alert('Error: ' + res.message);
                }
            } catch (e) { alert('System error occurred.'); }
        }

        window.onclick = function(event) {
            if (event.target == document.getElementById('reschedModal')) closeModal();
        }
    </script>
</body>
</html>