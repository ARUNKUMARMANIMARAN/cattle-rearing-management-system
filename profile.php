<?php
session_start();

// Redirect if not logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Database configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "PSM";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user_id'];
$success_message = "";
$error_message = "";

// Fetch current user data
$stmt = $conn->prepare("SELECT fullname, email, username, address, gender FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize input
    $fullname = trim($_POST['fullname']);
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $username = trim($_POST['username']);
    $address = trim($_POST['address']);
    $gender = $_POST['gender'];
    $new_password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    $update_fields = [];
    $params = [];
    $types = "";
    
    // Validate required fields
    if (empty($fullname) || empty($email) || empty($username) || empty($address) || empty($gender)) {
        $error_message = "All fields are required!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format!";
    } else {
        // Check email uniqueness (excluding current user)
        $check_email = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check_email->bind_param("si", $email, $user_id);
        $check_email->execute();
        $check_email->store_result();
        if ($check_email->num_rows > 0) {
            $error_message = "Email already registered by another user!";
        } else {
            // Check username uniqueness
            $check_username = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
            $check_username->bind_param("si", $username, $user_id);
            $check_username->execute();
            $check_username->store_result();
            if ($check_username->num_rows > 0) {
                $error_message = "Username already taken by another user!";
            } else {
                // Build update query
                $update_fields[] = "fullname = ?";
                $params[] = $fullname;
                $types .= "s";
                
                $update_fields[] = "email = ?";
                $params[] = $email;
                $types .= "s";
                
                $update_fields[] = "username = ?";
                $params[] = $username;
                $types .= "s";
                
                $update_fields[] = "address = ?";
                $params[] = $address;
                $types .= "s";
                
                $update_fields[] = "gender = ?";
                $params[] = $gender;
                $types .= "s";
                
                // If password is provided, validate and update
                if (!empty($new_password)) {
                    if (strlen($new_password) < 6) {
                        $error_message = "Password must be at least 6 characters!";
                    } elseif ($new_password !== $confirm_password) {
                        $error_message = "Passwords do not match!";
                    } else {
                        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                        $update_fields[] = "password = ?";
                        $params[] = $hashed_password;
                        $types .= "s";
                    }
                }
                
                if (empty($error_message)) {
                    $params[] = $user_id;
                    $types .= "i";
                    $sql = "UPDATE users SET " . implode(", ", $update_fields) . " WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param($types, ...$params);
                    
                    if ($stmt->execute()) {
                        // Update session fullname in case it changed
                        $_SESSION['fullname'] = $fullname;
                        // Redirect to home2.php after a short delay (or immediately)
                        header("Location: home2.php");
                        exit();
                    } else {
                        $error_message = "Update failed: " . $conn->error;
                    }
                    $stmt->close();
                }
            }
            $check_username->close();
        }
        $check_email->close();
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Cattle Rearing System</title>
    <style>
        /* ===== RESET & BASE STYLES (identical to signup.php) ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }

        :root {
            --primary: #4CAF50;
            --primary-light: #8BC34A;
            --primary-dark: #388E3C;
            --light: #f8f9fa;
            --dark: #212121;
            --gray: #757575;
            --gray-light: #e0e0e0;
            --success: #4CAF50;
            --error: #f44336;
            --shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
            --shadow-hover: 0 15px 40px rgba(76, 175, 80, 0.2);
            --radius: 20px;
            --transition: all 0.3s ease;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e8f5e8 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .container {
            width: 100%;
            max-width: 480px;
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            transition: var(--transition);
        }

        .container:hover {
            box-shadow: var(--shadow-hover);
        }

        .header {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            padding: 40px 30px;
            text-align: center;
            position: relative;
        }

        .logo {
            font-size: 48px;
            margin-bottom: 15px;
            display: inline-block;
            background: white;
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            margin: 0 auto 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .header h1 {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .header p {
            font-size: 16px;
            opacity: 0.9;
            margin-top: 20px;
            font-weight: 300;
        }

        .form-container {
            padding: 40px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--dark);
            font-weight: 600;
            font-size: 14px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
            transition: var(--transition);
        }

        .form-control {
            width: 100%;
            padding: 15px 15px 15px 45px;
            border: 2px solid var(--gray-light);
            border-radius: 12px;
            font-size: 16px;
            transition: var(--transition);
            background: white;
            color: var(--dark);
        }

        .form-control:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.1);
        }

        .form-control:focus + i {
            color: var(--primary);
        }

        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--gray);
            cursor: pointer;
            padding: 5px;
            font-size: 18px;
        }

        .password-toggle:hover {
            color: var(--primary);
        }

        .radio-group {
            display: flex;
            gap: 20px;
            margin-top: 10px;
        }

        .radio-option {
            flex: 1;
            position: relative;
        }

        .radio-option input[type="radio"] {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
        }

        .radio-label {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 15px;
            background: white;
            border: 2px solid var(--gray-light);
            border-radius: 12px;
            cursor: pointer;
            transition: var(--transition);
            font-weight: 500;
            color: var(--dark);
        }

        .radio-label:hover {
            border-color: var(--primary-light);
        }

        .radio-option input[type="radio"]:checked + .radio-label {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            border-color: var(--primary);
        }

        .radio-label i {
            font-size: 20px;
        }

        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        .btn-save, .btn-cancel {
            flex: 1;
            padding: 18px;
            border: none;
            border-radius: 12px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            letter-spacing: 0.5px;
        }

        .btn-save {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
        }

        .btn-save:hover {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(76, 175, 80, 0.3);
        }

        .btn-cancel {
            background: #f5f5f5;
            color: var(--dark);
            border: 1px solid var(--gray-light);
        }

        .btn-cancel:hover {
            background: #e0e0e0;
            transform: translateY(-2px);
        }

        .password-strength {
            margin-top: 5px;
            height: 4px;
            background: var(--gray-light);
            border-radius: 2px;
            overflow: hidden;
        }

        .strength-meter {
            height: 100%;
            width: 0;
            transition: var(--transition);
            border-radius: 2px;
        }

        .strength-weak { width: 33%; background: #f44336; }
        .strength-medium { width: 66%; background: #FF9800; }
        .strength-strong { width: 100%; background: #4CAF50; }

        .strength-text {
            font-size: 12px;
            margin-top: 5px;
            color: var(--gray);
            text-align: right;
        }

        .message {
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 25px;
            font-weight: 500;
            text-align: center;
        }

        .message.success {
            background: #e8f5e9;
            color: #2e7d32;
            border-left: 4px solid #4CAF50;
        }

        .message.error {
            background: #ffebee;
            color: #c62828;
            border-left: 4px solid #f44336;
        }

        .footer {
            text-align: center;
            padding: 20px;
            color: var(--gray);
            font-size: 14px;
            border-top: 1px solid rgba(0, 0, 0, 0.05);
            background: rgba(248, 249, 250, 0.5);
        }

        .footer a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }

        @media (max-width: 600px) {
            .container {
                margin: 10px;
                border-radius: 15px;
            }
            .header {
                padding: 30px 20px;
            }
            .header h1 {
                font-size: 26px;
            }
            .form-container {
                padding: 30px 20px;
            }
            .radio-group {
                flex-direction: column;
                gap: 10px;
            }
            .form-control {
                padding: 12px 12px 12px 40px;
            }
            .btn-group {
                flex-direction: column;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo">
                <span>🐄</span>
            </div>
            <h1>MY PROFILE</h1>
            <p>Update your account information</p>
        </div>

        <?php if ($error_message): ?>
            <div class="message error">
                <span>✗</span> <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <form id="profileForm" method="POST" action="">
                <!-- Full Name -->
                <div class="form-group">
                    <label for="fullname">👤 Full Name</label>
                    <div class="input-wrapper">
                        <input type="text" id="fullname" name="fullname" class="form-control" 
                               placeholder="Your full name" required 
                               value="<?php echo htmlspecialchars($user['fullname']); ?>">
                    </div>
                </div>

                <!-- Email -->
                <div class="form-group">
                    <label for="email">✉️ Email Address</label>
                    <div class="input-wrapper">
                        <input type="email" id="email" name="email" class="form-control" 
                               placeholder="Your email" required
                               value="<?php echo htmlspecialchars($user['email']); ?>">
                    </div>
                </div>

                <!-- Username -->
                <div class="form-group">
                    <label for="username">@ Username</label>
                    <div class="input-wrapper">
                        <input type="text" id="username" name="username" class="form-control" 
                               placeholder="Your username" required
                               value="<?php echo htmlspecialchars($user['username']); ?>">
                    </div>
                </div>

                <!-- Address -->
                <div class="form-group">
                    <label for="address">📍 Address</label>
                    <div class="input-wrapper">
                        <input type="text" id="address" name="address" class="form-control" 
                               placeholder="Your address" required
                               value="<?php echo htmlspecialchars($user['address']); ?>">
                    </div>
                </div>

                <!-- Password (optional) -->
                <div class="form-group">
                    <label for="password">🔒 New Password (leave blank to keep unchanged)</label>
                    <div class="input-wrapper">
                        <input type="password" id="password" name="password" class="form-control" 
                               placeholder="New password (optional)">
                        <button type="button" class="password-toggle" onclick="togglePassword('password')">
                            👁️
                        </button>
                    </div>
                    <div class="password-strength">
                        <div class="strength-meter" id="passwordStrength"></div>
                    </div>
                    <div class="strength-text" id="strengthText">Password strength: None</div>
                </div>

                <!-- Confirm Password -->
                <div class="form-group">
                    <label for="confirm_password">🔒 Confirm New Password</label>
                    <div class="input-wrapper">
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                               placeholder="Confirm new password">
                        <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                            👁️
                        </button>
                    </div>
                </div>

                <!-- Gender -->
                <div class="form-group">
                    <label>⚤ Gender</label>
                    <div class="radio-group">
                        <div class="radio-option">
                            <input type="radio" id="male" name="gender" value="male" <?php echo ($user['gender'] == 'male') ? 'checked' : ''; ?> required>
                            <label for="male" class="radio-label">♂ Male</label>
                        </div>
                        <div class="radio-option">
                            <input type="radio" id="female" name="gender" value="female" <?php echo ($user['gender'] == 'female') ? 'checked' : ''; ?>>
                            <label for="female" class="radio-label">♀ Female</label>
                        </div>
                    </div>
                </div>

                <!-- Buttons: Save and Cancel -->
                <div class="btn-group">
                    <button type="submit" class="btn-save">💾 Save Changes</button>
                    <button type="button" class="btn-cancel" onclick="window.location.href='home2.php'">❌ Cancel</button>
                </div>
            </form>
        </div>

        <div class="footer">
            <p>Your information is safe with us.</p>
        </div>
    </div>

    <script>
        // Password toggle function
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const toggleBtn = field.nextElementSibling;
            if (field.type === 'password') {
                field.type = 'text';
                toggleBtn.textContent = '🙈';
            } else {
                field.type = 'password';
                toggleBtn.textContent = '👁️';
            }
        }

        // Password strength checker (only for new password)
        document.getElementById('password').addEventListener('input', function(e) {
            const password = e.target.value;
            const strengthMeter = document.getElementById('passwordStrength');
            const strengthText = document.getElementById('strengthText');
            
            let strength = 0;
            let text = '';
            
            if (password.length === 0) {
                strengthMeter.className = 'strength-meter';
                strengthText.textContent = 'Password strength: None';
                return;
            }
            
            if (password.length >= 8) strength++;
            if (password.length >= 12) strength++;
            if (/[a-z]/.test(password)) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            strengthMeter.className = 'strength-meter';
            if (strength <= 2) {
                strengthMeter.classList.add('strength-weak');
                text = 'Weak';
            } else if (strength <= 4) {
                strengthMeter.classList.add('strength-medium');
                text = 'Medium';
            } else {
                strengthMeter.classList.add('strength-strong');
                text = 'Strong';
            }
            strengthText.textContent = `Password strength: ${text}`;
        });

        // Form validation
        document.getElementById('profileForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm_password').value;
            
            if (password !== confirm) {
                alert('Passwords do not match!');
                e.preventDefault();
                return false;
            }
            if (password.length > 0 && password.length < 6) {
                alert('Password must be at least 6 characters!');
                e.preventDefault();
                return false;
            }
            return true;
        });
    </script>
</body>
</html>