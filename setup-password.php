<?php
session_start();
// Siguruha nga naay email sa session para dili ma-bypass ang security
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Set Password - Kasama Support Hub</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .password-container { max-width: 450px; width: 100%; background: white; padding: 40px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); margin: auto; }
        .password-header { text-align: center; margin-bottom: 25px; }
        .password-header h1 { font-size: 24px; color: var(--primary-green); }
        .btn-finish { width: 100%; padding: 16px; background: var(--primary-green); color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; margin-top: 10px; }
        .btn-finish:hover { background: var(--dark-green); }
    </style>
</head>
<body style="display: flex; align-items: center; min-height: 100vh; background: #f0f2f5;">
    <div class="password-container">
        <div class="password-header">
            <h1>Create Password</h1>
            <p>Set a strong password for your account</p>
        </div>
        <div id="alertBox"></div>
        <form id="passwordForm">
            <div class="input-group">
                <label>New Password</label>
                <input type="password" id="password" required minlength="8" placeholder="Minimum 8 characters">
            </div>
            <div class="input-group">
                <label>Confirm Password</label>
                <input type="password" id="confirmPassword" required placeholder="Repeat your password">
            </div>
            <button type="submit" class="btn-finish" id="finishBtn">Complete Registration</button>
        </form>
    </div>

    <script>
        const email = sessionStorage.getItem('registration_email');
        const student_id = sessionStorage.getItem('registration_student_id');

        if (!email) window.location.href = 'register.php';

        document.getElementById('passwordForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const pass = document.getElementById('password').value;
            const confirm = document.getElementById('confirmPassword').value;

            if (pass !== confirm) {
                alert('Passwords do not match!');
                return;
            }

            const btn = document.getElementById('finishBtn');
            btn.disabled = true;
            btn.textContent = 'Saving account...';

            try {
                const response = await fetch('api/complete-registration.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `email=${encodeURIComponent(email)}&student_id=${encodeURIComponent(student_id)}&password=${encodeURIComponent(pass)}`
                });
                const data = await response.json();
                if (data.success) {
                    alert('Registration complete! Redirecting to login...');
                    sessionStorage.clear();
                    window.location.href = 'index.php';
                } else {
                    alert(data.message);
                    btn.disabled = false;
                }
            } catch (error) {
                alert('Connection error');
                btn.disabled = false;
            }
        });
    </script>
</body>
</html>