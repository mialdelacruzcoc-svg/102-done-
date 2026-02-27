<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasama Support Hub - Login</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Custom styles for Registration Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.6);
            backdrop-filter: blur(5px);
        }
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 15px;
            width: 90%;
            max-width: 450px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            position: relative;
        }
        .close-btn {
            position: absolute;
            right: 20px;
            top: 15px;
            font-size: 28px;
            cursor: pointer;
            color: #666;
        }
        .register-link-container {
            margin-top: 20px;
            text-align: center;
            border-top: 1px solid #eee;
            padding-top: 15px;
        }
        .btn-register-open {
            color: #007bff;
            text-decoration: none;
            font-weight: bold;
            cursor: pointer;
        }
        .reg-input-group {
            margin-bottom: 15px;
        }
        .reg-input-group label {
            display: block;
            margin-bottom: 5px;
            font-size: 0.9rem;
            color: #333;
        }
        .reg-input-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-sizing: border-box;
        }
        .btn-submit-reg {
            width: 100%;
            padding: 12px;
            background-color: #28a745;
            color: white;
            border: none;
            border-radius: 5px;
            font-weight: bold;
            cursor: pointer;
        }

        /* FIXED: Siguraduhon nga ma-click ang forgot password link */
        .forgot-password {
            display: block;
            margin-top: 10px;
            color: #4a7c2c;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            position: relative;
            z-index: 10;
        }
        .forgot-password:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <div class="login-wrapper">
        <div class="login-container">
            
            <div class="login-left">
                <div class="shape shape-1"></div>
                <div class="shape shape-2"></div>
                <div class="shape shape-3"></div>
                <div class="shape shape-4"></div>
                
                <div class="content-wrapper">
                    <img src="images/coc-logo.png" alt="COC Logo" class="coc-logo">
                    <h1>Cagayan De Oro College</h1>
                    <p class="address">Max Suniel St. Carmen, Cagayan de Oro City, Misamis Oriental, Philippines 9000</p>
                    
                    <div class="support-info">
                        <h2 class="support-tagline">Your concerns matter. We're here to help.</h2>
                        <ul class="support-features">
                            <li>Submit concerns confidentially</li>
                            <li>Get personalized guidance from coaches</li>
                            <li>Access resources and FAQs</li>
                            <li>Book one-on-one appointments</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="login-right">
                <div class="phinma-header">
                    <img src="images/phinma-logo.png" alt="PHINMA" class="phinma-logo">
                    <div class="phinma-info">
                        <div class="phinma-title">PHINMA EDUCATION</div>
                        <div class="phinma-subtitle">MAKING LIVES BETTER THROUGH EDUCATION</div>
                        <div class="kasama-title">Kasama Support Hub</div>
                    </div>
                </div>

                <div class="signin-section">
                    <h2>Sign In</h2>
                    
                    <form id="loginForm">
                        <div class="input-group">
                            <label>* Username</label>
                            <input type="text" id="username" placeholder="Enter Username" required>
                        </div>
                        
                        <div class="input-group">
                            <label>* Password</label>
                            <input type="password" id="password" placeholder="Enter Password" required>
                        </div>
                        
                        <button type="submit" class="btn-signin">Sign In </button>
                        
                        <div class="register-link-container">
                            <p> Still don't have an account? <span id="openRegister" class="btn-register-open">Register Here!</span></p>
                            <a href="forgot-password.php" class="forgot-password">Forgot Password?</a>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>

    <div id="registerModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" id="closeModal">&times;</span>
            <h2 style="margin-bottom: 20px; color: #1a4a72;">Student Registration</h2>
            <p style="font-size: 14px; color: #666; margin-bottom: 20px;">Step 1: Verify your PHINMA Email</p>
            <form id="registerForm">
                <div class="reg-input-group">
                    <label>Student ID (e.g., 03-2223-012345)</label>
                    <input type="text" name="student_id" id="reg_student_id" required placeholder="Enter ID" maxlength="15">
                </div>
                <div class="reg-input-group">
                    <label>Full Name</label>
                    <input type="text" name="name" id="reg_name" required placeholder="Juan Dela Cruz">
                </div>
                <div class="reg-input-group">
                    <label>PHINMA Email</label>
                    <input type="email" name="email" id="reg_email" required placeholder="name.coc@phinmaed.com">
                </div>
                <button type="submit" id="regSubmitBtn" class="btn-submit-reg">Get Verification Code 📧</button>
            </form>
        </div>
    </div>

    <script>
    // --- LOGIN LOGIC ---
    document.getElementById('loginForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const username = document.getElementById('username').value;
        const password = document.getElementById('password').value;
        
        const submitBtn = this.querySelector('.btn-signin');
        const originalText = submitBtn.textContent;
        submitBtn.textContent = 'Logging in...';
        submitBtn.disabled = true;
        
        fetch('api/login.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `username=${encodeURIComponent(username)}&password=${encodeURIComponent(password)}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Welcome, ' + data.data.name + '!');
                window.location.href = data.data.redirect;
            } else {
                alert('Error: ' + data.message);
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            }
        })
        .catch(error => {
            alert('Login failed. Please try again.');
            submitBtn.textContent = originalText;
            submitBtn.disabled = false;
        });
    });

    // --- REGISTRATION MODAL LOGIC ---
    const modal = document.getElementById('registerModal');
    const openBtn = document.getElementById('openRegister');
    const closeBtn = document.getElementById('closeModal');

    openBtn.onclick = () => modal.style.display = 'block';
    closeBtn.onclick = () => modal.style.display = 'none';
    window.onclick = (e) => { if (e.target == modal) modal.style.display = 'none'; }

    // --- AUTO-FORMAT STUDENT ID ---
    const regStudentId = document.getElementById('reg_student_id');
    regStudentId.addEventListener('input', (e) => {
        let v = e.target.value.replace(/\D/g, ''); // Remove non-digits
        if (v.length > 2) v = v.slice(0,2) + '-' + v.slice(2);
        if (v.length > 7) v = v.slice(0,7) + '-' + v.slice(7);
        if (v.length > 15) v = v.slice(0, 15); // Max: XX-XXXX-XXXXXX
        e.target.value = v;
    });

    // --- REGISTRATION SUBMIT ---
    document.getElementById('registerForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const btn = document.getElementById('regSubmitBtn');
        const email = document.getElementById('reg_email').value;
        const name = document.getElementById('reg_name').value;
        const studentId = document.getElementById('reg_student_id').value;

        // Validate Student ID format (5 or 6 digits at end)
        const idPattern = /^\d{2}-\d{4}-\d{5,6}$/;
        if (!idPattern.test(studentId)) {
            alert('Invalid Student ID format. Use format: 03-2223-01234 or 03-2223-012345');
            return;
        }

        btn.textContent = 'Sending Code...';
        btn.disabled = true;

        const formData = new FormData(this);

        fetch('api/send-verification-code.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                sessionStorage.setItem('reg_email', email);
                sessionStorage.setItem('reg_name', name);
                sessionStorage.setItem('reg_id', studentId);
                
                alert('Verification code sent! Please check your email.');
                window.location.href = 'verify-code.php';
            } else {
                alert(data.message);
                btn.textContent = 'Get Verification Code 📧';
                btn.disabled = false;
            }
        })
        .catch(error => {
            alert('Registration error. Please try again.');
            btn.textContent = 'Get Verification Code 📧';
            btn.disabled = false;
        });
    });
    </script>
</body>
</html>