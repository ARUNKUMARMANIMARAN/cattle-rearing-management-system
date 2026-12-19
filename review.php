<?php
session_start();

// ===== PREVENT CACHING =====
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Thu, 01 Jan 1970 00:00:00 GMT");
header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT");

// Check if user is logged in and is a Buyer
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_type'] !== 'Buyer') {
    header("Location: index.php");
    exit();
}

// Database configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "PSM";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get user data
$user_id = $_SESSION['user_id'];
$user_query = "SELECT fullname, email, username, address FROM users WHERE id = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user_data = $user_result->fetch_assoc();
$stmt->close();

// Initialize variables
$success_message = '';
$error_message = '';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get form data
    $q1 = $conn->real_escape_string($_POST['q1']);
    $q2 = $conn->real_escape_string($_POST['q2']);
    $q3 = $conn->real_escape_string($_POST['q3']);
    $q4 = $conn->real_escape_string($_POST['q4']);
    $q5 = $conn->real_escape_string($_POST['q5']);
    $q6 = $conn->real_escape_string($_POST['q6']);
    $rating = intval($_POST['rating']);
    
    // Validate rating
    if ($rating < 1 || $rating > 5) {
        $error_message = "Please select a rating between 1 and 5 stars.";
    } else {
        // Check if user has already submitted a review
        $check_query = "SELECT id FROM reviews WHERE user_id = ?";
        $stmt = $conn->prepare($check_query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $check_result = $stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            // Update existing review
            $update_query = "UPDATE reviews SET q1 = ?, q2 = ?, q3 = ?, q4 = ?, q5 = ?, q6 = ?, rating = ? WHERE user_id = ?";
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param("ssssssii", $q1, $q2, $q3, $q4, $q5, $q6, $rating, $user_id);
            
            if ($stmt->execute()) {
                $success_message = "Your review has been updated successfully!";
            } else {
                $error_message = "Error updating review: " . $stmt->error;
            }
        } else {
            // Insert new review
            $insert_query = "INSERT INTO reviews (user_id, q1, q2, q3, q4, q5, q6, rating) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($insert_query);
            $stmt->bind_param("issssssi", $user_id, $q1, $q2, $q3, $q4, $q5, $q6, $rating);
            
            if ($stmt->execute()) {
                $success_message = "Thank you for your review! Your feedback has been submitted successfully.";
            } else {
                $error_message = "Error submitting review: " . $stmt->error;
            }
        }
        $stmt->close();
    }
}

// Get existing review data if available
$existing_review = null;
$get_review_query = "SELECT * FROM reviews WHERE user_id = ?";
$stmt = $conn->prepare($get_review_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$review_result = $stmt->get_result();
if ($review_result->num_rows > 0) {
    $existing_review = $review_result->fetch_assoc();
}
$stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- ===== PREVENT CACHING – META TAGS ===== -->
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Review & Rating - Cattle Rearing System</title>
    <style>
        /* ===== RESET & BASE STYLES ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', 'Segoe UI', system-ui, sans-serif;
        }

        :root {
            --primary: #4CAF50;
            --primary-light: #8BC34A;
            --primary-dark: #388E3C;
            --primary-glow: rgba(76, 175, 80, 0.15);
            --secondary: #2196F3;
            --accent: #FF9800;
            --danger: #f44336;
            --light: #f8f9fa;
            --dark: #1a1a1a;
            --gray: #666;
            --gray-light: #e8e8e8;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            --shadow-hover: 0 20px 50px rgba(76, 175, 80, 0.2);
            --radius: 16px;
            --transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.1);
        }

        body {
            background: linear-gradient(135deg, #f0f9f0 0%, #e3f2e3 100%);
            min-height: 100vh;
            color: var(--dark);
            overflow-x: hidden;
            position: relative;
        }

        /* Animated Background Elements */
        .bg-elements {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            overflow: hidden;
        }

        .bg-circle {
            position: absolute;
            border-radius: 50%;
            background: var(--primary-glow);
            filter: blur(40px);
            animation: float 25s infinite ease-in-out;
        }

        .circle-1 { width: 400px; height: 400px; top: -100px; left: -100px; animation-delay: 0s; }
        .circle-2 { width: 300px; height: 300px; bottom: -50px; right: -50px; animation-delay: -5s; }
        .circle-3 { width: 200px; height: 200px; top: 20%; right: 10%; animation-delay: -10s; }
        .circle-4 { width: 250px; height: 250px; bottom: 30%; left: 5%; animation-delay: -15s; }

        @keyframes float {
            0%, 100% { transform: translate(0, 0) scale(1); }
            33% { transform: translate(30px, -40px) scale(1.05); }
            66% { transform: translate(-20px, 20px) scale(0.95); }
        }

        /* ===== MAIN CONTAINER ===== */
        .main-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        /* ===== HEADER ===== */
        .header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 20px 30px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: slideDown 0.6s ease-out;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .logo {
            display: flex;
            flex-direction: column;
        }

        .logo h1 {
            font-size: 28px;
            font-weight: 700;
            color: var(--primary-dark);
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 5px;
        }

        .logo p {
            font-size: 14px;
            color: var(--gray);
            font-weight: 500;
        }

        /* ===== USER PROFILE – from product2.php ===== */
        .user-profile {
            display: flex;
            align-items: center;
            gap: 15px;
            position: relative;
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 18px;
            box-shadow: 0 5px 15px rgba(76, 175, 80, 0.3);
            transition: var(--transition);
            cursor: pointer;
            flex-shrink: 0;
        }

        .user-avatar:hover {
            transform: rotate(10deg) scale(1.1);
        }

        .user-info {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            line-height: 1.3;
        }

        .user-name {
            font-weight: 600;
            color: var(--dark);
            font-size: 16px;
            text-transform: uppercase; /* matches product2.php */
        }

        .user-details {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 2px;
        }

        .user-role {
            font-size: 12px;
            color: var(--primary);
            background: rgba(76, 175, 80, 0.1);
            padding: 2px 10px;
            border-radius: 20px;
            display: inline-block;
        }

        .btn-logout {
            background: linear-gradient(135deg, var(--danger), #e53935);
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            font-size: 14px;
            white-space: nowrap;
        }

        .btn-logout:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(244, 67, 54, 0.3);
        }

        /* ===== NAVIGATION ===== */
        .main-nav {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            animation: fadeIn 0.8s ease-out 0.2s both;
            flex-wrap: wrap;
        }

        .nav-item {
            flex: 1;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border-radius: var(--radius);
            padding: 25px;
            text-decoration: none;
            color: var(--dark);
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 20px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
        }

        .nav-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(90deg, var(--primary), var(--primary-light));
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.6s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .nav-item:hover::before {
            transform: scaleX(1);
        }

        .nav-item:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
            background: rgba(255, 255, 255, 0.95);
        }

        .nav-item.active {
            background: linear-gradient(135deg, rgba(76, 175, 80, 0.1), rgba(139, 195, 74, 0.05));
            border: 1px solid rgba(76, 175, 80, 0.2);
        }

        .nav-icon {
            font-size: 32px;
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            box-shadow: 0 5px 15px rgba(76, 175, 80, 0.3);
        }

        .nav-text h3 {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 5px;
            color: var(--dark);
        }

        .nav-text p {
            font-size: 13px;
            color: var(--gray);
            line-height: 1.4;
        }

        /* ===== REVIEW CONTAINER ===== */
        .review-container {
            max-width: 900px;
            margin: 0 auto;
            animation: fadeIn 0.8s ease-out;
        }

        .review-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--radius);
            padding: 40px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 30px;
        }

        .review-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .review-header h1 {
            font-size: 36px;
            font-weight: 700;
            color: var(--primary-dark);
            margin-bottom: 10px;
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .review-header p {
            font-size: 16px;
            color: var(--gray);
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.6;
        }

        /* Review Form */
        .review-form {
            background: linear-gradient(135deg, rgba(76, 175, 80, 0.05), rgba(139, 195, 74, 0.02));
            border-radius: var(--radius);
            padding: 40px;
            border: 2px solid rgba(76, 175, 80, 0.1);
        }

        .form-group {
            margin-bottom: 30px;
        }

        .question-label {
            display: block;
            font-size: 18px;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 15px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            line-height: 1.5;
        }

        .question-number {
            background: var(--primary);
            color: white;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            font-weight: 600;
            flex-shrink: 0;
            margin-top: 2px;
        }

        .form-textarea {
            width: 100%;
            padding: 16px 20px;
            border: 2px solid rgba(76, 175, 80, 0.2);
            border-radius: 12px;
            font-size: 16px;
            transition: var(--transition);
            background: white;
            color: var(--dark);
            font-family: inherit;
            resize: vertical;
            min-height: 120px;
            line-height: 1.5;
        }

        .form-textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(76, 175, 80, 0.1);
        }

        .character-count {
            display: block;
            text-align: right;
            font-size: 12px;
            color: var(--gray);
            margin-top: 8px;
        }

        /* Rating Section */
        .rating-section {
            background: linear-gradient(135deg, rgba(255, 152, 0, 0.05), rgba(255, 152, 0, 0.02));
            border-radius: var(--radius);
            padding: 30px;
            border: 2px solid rgba(255, 152, 0, 0.2);
            margin: 40px 0;
            text-align: center;
        }

        .rating-label {
            font-size: 20px;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .rating-stars {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-bottom: 20px;
        }

        .star {
            font-size: 48px;
            cursor: pointer;
            color: #ddd;
            transition: var(--transition);
        }

        .star:hover,
        .star.hovered {
            color: #FFD700;
            transform: scale(1.2);
        }

        .star.selected {
            color: #FF9800;
        }

        .rating-value {
            font-size: 18px;
            font-weight: 600;
            color: var(--accent);
            margin-top: 10px;
        }

        .rating-text {
            font-size: 14px;
            color: var(--gray);
            margin-top: 5px;
        }

        /* Submit Button */
        .submit-btn {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            border: none;
            padding: 18px 40px;
            border-radius: 12px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            width: 100%;
            margin-top: 30px;
        }

        .submit-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(76, 175, 80, 0.3);
        }

        /* Messages */
        .message {
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 30px;
            text-align: center;
            animation: fadeIn 0.6s ease-out;
        }

        .success-message {
            background: linear-gradient(135deg, rgba(76, 175, 80, 0.1), rgba(139, 195, 74, 0.05));
            border: 2px solid rgba(76, 175, 80, 0.2);
            color: var(--primary-dark);
        }

        .error-message {
            background: linear-gradient(135deg, rgba(244, 67, 54, 0.1), rgba(244, 67, 54, 0.05));
            border: 2px solid rgba(244, 67, 54, 0.2);
            color: var(--danger);
        }

        /* ===== FOOTER ===== */
        .main-footer {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--radius);
            padding: 40px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-top: 30px;
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 40px;
            margin-bottom: 30px;
        }

        .footer-section h3 {
            font-size: 16px;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid rgba(76, 175, 80, 0.2);
        }

        .footer-links {
            list-style: none;
        }

        .footer-links li {
            margin-bottom: 12px;
        }

        .footer-links a {
            color: var(--gray);
            text-decoration: none;
            font-size: 14px;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .footer-links a:hover {
            color: var(--primary);
            transform: translateX(5px);
        }

        .copyright {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid rgba(0, 0, 0, 0.05);
            color: var(--gray);
            font-size: 14px;
        }

        /* ===== RESPONSIVE DESIGN ===== */
        @media (max-width: 1200px) {
            .main-container {
                padding: 15px;
            }
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 20px;
                padding: 20px;
            }
            
            .main-nav {
                flex-direction: column;
            }
            
            .nav-item {
                padding: 20px;
            }
            
            .review-card {
                padding: 20px;
            }
            
            .review-form {
                padding: 20px;
            }
            
            .rating-stars {
                gap: 5px;
            }
            
            .star {
                font-size: 36px;
            }
            
            .footer-content {
                grid-template-columns: 1fr;
                gap: 30px;
            }
        }

        /* ===== CUSTOM SCROLLBAR ===== */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: rgba(76, 175, 80, 0.05);
            border-radius: 10px;
        }

        ::webkit-scrollbar-thumb {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            border-radius: 10px;
        }

        ::webkit-scrollbar-thumb:hover {
            background: var(--primary-dark);
        }

        /* ===== UTILITY CLASSES ===== */
        .btn-logout {
            /* already defined above */
        }
    </style>
</head>
<body>
    <!-- Animated Background -->
    <div class="bg-elements">
        <div class="bg-circle circle-1"></div>
        <div class="bg-circle circle-2"></div>
        <div class="bg-circle circle-3"></div>
        <div class="bg-circle circle-4"></div>
    </div>

    <!-- Main Container -->
    <div class="main-container">
        <!-- Header – updated to match product2.php -->
        <header class="header">
            <div class="logo">
                <h1>⭐ REVIEW & RATING</h1>
                <p>Share Your Experience & Help Us Improve</p>
            </div>
            <div class="user-profile">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($user_data['fullname'], 0, 1)); ?>
                </div>
                <div class="user-info">
                    <div class="user-name"><?php echo htmlspecialchars($user_data['fullname']); ?></div>
                    <div class="user-details">
                        <span class="user-role">Buyer Account</span>
                        <!-- ===== LOGOUT BUTTON NOW USES window.location.replace ===== -->
                        <button class="btn-logout" onclick="window.location.replace('index.php?logout=1')">
                            <span>🚪</span> Logout
                        </button>
                    </div>
                </div>
            </div>
        </header>

        <!-- Navigation -->
        <nav class="main-nav">
            <a href="home2.php" class="nav-item">
                <div class="nav-icon">🏠</div>
                <div class="nav-text">
                    <h3>Dashboard</h3>
                    <p>Overview of your orders & activities</p>
                </div>
            </a>
            <a href="calculator.php" class="nav-item">
                <div class="nav-icon">🍽️</div>
                <div class="nav-text">
                    <h3>Food Calculator</h3>
                    <p>Calculate nutrition & meal planning</p>
                </div>
            </a>
            <a href="order_tracking.php" class="nav-item">
                <div class="nav-icon">📦</div>
                <div class="nav-text">
                    <h3>Order Tracking</h3>
                    <p>Track your orders in real-time</p>
                </div>
            </a>
            <a href="review.php" class="nav-item active">
                <div class="nav-icon">⭐</div>
                <div class="nav-text">
                    <h3>Review & Rating</h3>
                    <p>Rate products & share feedback</p>
                </div>
            </a>
            <a href="product2.php" class="nav-item">
                <div class="nav-icon">🛍️</div>
                <div class="nav-text">
                    <h3>Products</h3>
                    <p>Browse fresh farm products</p>
                </div>
            </a>
            <a href="about.php" class="nav-item">
                <div class="nav-icon">ℹ️</div>
                <div class="nav-text">
                    <h3>About Us</h3>
                    <p>Details of owners</p>
                </div>
            </a>
        </nav>

        <!-- Review Container -->
        <div class="review-container">
            <div class="review-card">
                <div class="review-header">
                    <h1>Share Your Feedback</h1>
                    <p>Your honest feedback helps us improve our system and provide better service. Please take a few minutes to answer the following questions.</p>
                </div>

                <!-- Success/Error Messages -->
                <?php if ($success_message): ?>
                    <div class="message success-message">
                        <strong>✅ Success!</strong> <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error_message): ?>
                    <div class="message error-message">
                        <strong>❌ Error!</strong> <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" class="review-form">
                    <!-- Question 1 -->
                    <div class="form-group">
                        <label class="question-label">
                            <span class="question-number">1</span>
                            How satisfied are you with the overall user experience of our system?
                        </label>
                        <textarea name="q1" class="form-textarea" placeholder="Share your thoughts about the system's usability, design, and navigation..." maxlength="500"><?php echo isset($existing_review['q1']) ? htmlspecialchars($existing_review['q1']) : ''; ?></textarea>
                        <span class="character-count">Maximum 500 characters</span>
                    </div>

                    <!-- Question 2 -->
                    <div class="form-group">
                        <label class="question-label">
                            <span class="question-number">2</span>
                            How easy was it to find and purchase products on our platform?
                        </label>
                        <textarea name="q2" class="form-textarea" placeholder="Describe your experience with product discovery, search functionality, and checkout process..." maxlength="500"><?php echo isset($existing_review['q2']) ? htmlspecialchars($existing_review['q2']) : ''; ?></textarea>
                        <span class="character-count">Maximum 500 characters</span>
                    </div>

                    <!-- Question 3 -->
                    <div class="form-group">
                        <label class="question-label">
                            <span class="question-number">3</span>
                            What improvements would you suggest for the Food Calculator feature?
                        </label>
                        <textarea name="q3" class="form-textarea" placeholder="Share your ideas for improving the food calculation, recommendations, or interface..." maxlength="500"><?php echo isset($existing_review['q3']) ? htmlspecialchars($existing_review['q3']) : ''; ?></textarea>
                        <span class="character-count">Maximum 500 characters</span>
                    </div>

                    <!-- Question 4 -->
                    <div class="form-group">
                        <label class="question-label">
                            <span class="question-number">4</span>
                            How helpful was the order tracking feature in monitoring your purchases?
                        </label>
                        <textarea name="q4" class="form-textarea" placeholder="Tell us about your experience with order tracking, notifications, and delivery updates..." maxlength="500"><?php echo isset($existing_review['q4']) ? htmlspecialchars($existing_review['q4']) : ''; ?></textarea>
                        <span class="character-count">Maximum 500 characters</span>
                    </div>

                    <!-- Question 5 -->
                    <div class="form-group">
                        <label class="question-label">
                            <span class="question-number">5</span>
                            What features would you like to see added to our system in the future?
                        </label>
                        <textarea name="q5" class="form-textarea" placeholder="Suggest new features or improvements that would enhance your experience..." maxlength="500"><?php echo isset($existing_review['q5']) ? htmlspecialchars($existing_review['q5']) : ''; ?></textarea>
                        <span class="character-count">Maximum 500 characters</span>
                    </div>

                    <!-- Question 6 -->
                    <div class="form-group">
                        <label class="question-label">
                            <span class="question-number">6</span>
                            Any additional comments or suggestions for improvement?
                        </label>
                        <textarea name="q6" class="form-textarea" placeholder="Share any other feedback, suggestions, or concerns you might have..." maxlength="500"><?php echo isset($existing_review['q6']) ? htmlspecialchars($existing_review['q6']) : ''; ?></textarea>
                        <span class="character-count">Maximum 500 characters</span>
                    </div>

                    <!-- Rating Section -->
                    <div class="rating-section">
                        <div class="rating-label">
                            <span>⭐</span> Overall Rating
                        </div>
                        
                        <div class="rating-stars" id="ratingStars">
                            <span class="star" data-value="1">★</span>
                            <span class="star" data-value="2">★</span>
                            <span class="star" data-value="3">★</span>
                            <span class="star" data-value="4">★</span>
                            <span class="star" data-value="5">★</span>
                        </div>
                        
                        <div class="rating-value" id="ratingValue">
                            <?php echo isset($existing_review['rating']) ? $existing_review['rating'] . ' Stars' : 'Select your rating'; ?>
                        </div>
                        
                        <div class="rating-text">
                            Click on the stars to rate our system from 1 (Poor) to 5 (Excellent)
                        </div>
                        
                        <!-- Hidden input for rating -->
                        <input type="hidden" name="rating" id="ratingInput" value="<?php echo isset($existing_review['rating']) ? $existing_review['rating'] : ''; ?>">
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="submit-btn">
                        <span>📤</span> <?php echo isset($existing_review['id']) ? 'Update Review' : 'Submit Review'; ?>
                    </button>
                </form>
            </div>
        </div>

        <!-- Footer -->
        <footer class="main-footer">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>About Reviews</h3>
                    <ul class="footer-links">
                        <li><a href="#"><span>📝</span> How Reviews Help</a></li>
                        <li><a href="#"><span>🎯</span> Our Commitment</a></li>
                        <li><a href="#"><span>👥</span> Community Impact</a></li>
                        <li><a href="#"><span>🏆</span> Quality Standards</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <ul class="footer-links">
                        <li><a href="home2.php"><span>🏠</span> Dashboard</a></li>
                        <li><a href="calculator.php"><span>🧮</span> Food Calculator</a></li>
                        <li><a href="payment.php"><span>💳</span> Payment</a></li>
                        <li><a href="order_tracking.php"><span>📦</span> Order Tracking</a></li>
                        <li><a href="review.php"><span>⭐</span> Review & Rating</a></li>
                        <li><a href="products.php"><span>🛍️</span> Products</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Support</h3>
                    <ul class="footer-links">
                        <li><a href="#"><span>📞</span> Contact Us</a></li>
                        <li><a href="#"><span>💬</span> Live Chat</a></li>
                        <li><a href="#"><span>📖</span> Documentation</a></li>
                        <li><a href="#"><span>🔧</span> Help Center</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Legal</h3>
                    <ul class="footer-links">
                        <li><a href="#"><span>📄</span> Privacy Policy</a></li>
                        <li><a href="#"><span>⚖️</span> Terms of Service</a></li>
                        <li><a href="#"><span>🔒</span> Security</a></li>
                        <li><a href="#"><span>📝</span> Compliance</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="copyright">
                © 2024 Review & Rating System. All Rights Reserved. | Your Feedback Shapes Our Future
            </div>
        </footer>
    </div>

    <!-- JavaScript -->
    <script>
        // ===== JAVASCRIPT TO PREVENT BACK BUTTON – from product2.php =====
        // 1. Force reload when page is restored from bfcache
        window.addEventListener('pageshow', function(event) {
            if (event.persisted) {
                window.location.reload(true);
            }
        });

        // 2. Trap the back button – push a new state and forward again
        (function() {
            var currentPage = location.href;
            history.pushState(null, null, currentPage);
            window.onpopstate = function() {
                history.go(1);
            };
        })();

        // ===== EXISTING JAVASCRIPT (unchanged) =====
        document.addEventListener('DOMContentLoaded', function() {
            // Star rating system
            const stars = document.querySelectorAll('.star');
            const ratingValue = document.getElementById('ratingValue');
            const ratingInput = document.getElementById('ratingInput');
            
            // If there's an existing rating, highlight the stars
            const existingRating = ratingInput.value;
            if (existingRating) {
                highlightStars(parseInt(existingRating));
            }
            
            // Add hover effect
            stars.forEach(star => {
                star.addEventListener('mouseover', function() {
                    const value = parseInt(this.getAttribute('data-value'));
                    highlightStars(value);
                    stars.forEach(s => s.classList.add('hovered'));
                });
                
                star.addEventListener('mouseout', function() {
                    const currentRating = ratingInput.value ? parseInt(ratingInput.value) : 0;
                    highlightStars(currentRating);
                    stars.forEach(s => s.classList.remove('hovered'));
                });
                
                star.addEventListener('click', function() {
                    const value = parseInt(this.getAttribute('data-value'));
                    ratingInput.value = value;
                    highlightStars(value);
                    
                    // Update rating text
                    let ratingText = '';
                    switch(value) {
                        case 1: ratingText = '1 Star - Poor'; break;
                        case 2: ratingText = '2 Stars - Fair'; break;
                        case 3: ratingText = '3 Stars - Good'; break;
                        case 4: ratingText = '4 Stars - Very Good'; break;
                        case 5: ratingText = '5 Stars - Excellent'; break;
                        default: ratingText = 'Select your rating';
                    }
                    ratingValue.textContent = ratingText;
                });
            });
            
            function highlightStars(value) {
                stars.forEach(star => {
                    star.classList.remove('selected');
                    if (parseInt(star.getAttribute('data-value')) <= value) {
                        star.classList.add('selected');
                    }
                });
            }
            
            // Character counter for textareas
            const textareas = document.querySelectorAll('.form-textarea');
            textareas.forEach(textarea => {
                const characterCount = textarea.parentNode.querySelector('.character-count');
                
                // Update count on input
                textarea.addEventListener('input', function() {
                    const maxLength = parseInt(textarea.getAttribute('maxlength'));
                    const currentLength = textarea.value.length;
                    
                    // Update character count
                    characterCount.textContent = `${currentLength}/${maxLength} characters`;
                    
                    // Change color if near limit
                    if (currentLength > maxLength * 0.9) {
                        characterCount.style.color = 'var(--danger)';
                    } else if (currentLength > maxLength * 0.75) {
                        characterCount.style.color = 'var(--accent)';
                    } else {
                        characterCount.style.color = 'var(--gray)';
                    }
                });
                
                // Trigger input event to update count initially
                textarea.dispatchEvent(new Event('input'));
            });
            
            // Form validation
            const form = document.querySelector('.review-form');
            form.addEventListener('submit', function(e) {
                let valid = true;
                
                // Check if all questions are answered
                textareas.forEach(textarea => {
                    if (!textarea.value.trim()) {
                        valid = false;
                        textarea.style.borderColor = 'var(--danger)';
                        textarea.style.boxShadow = '0 0 0 4px rgba(244, 67, 54, 0.1)';
                        
                        // Add error message if not exists
                        let errorMsg = textarea.parentNode.querySelector('.error-message');
                        if (!errorMsg) {
                            errorMsg = document.createElement('small');
                            errorMsg.className = 'error-message';
                            errorMsg.style.color = 'var(--danger)';
                            errorMsg.style.display = 'block';
                            errorMsg.style.marginTop = '8px';
                            errorMsg.innerHTML = '⚠️ Please answer this question';
                            textarea.parentNode.appendChild(errorMsg);
                        }
                    } else {
                        textarea.style.borderColor = '';
                        textarea.style.boxShadow = '';
                        
                        // Remove error message if exists
                        const errorMsg = textarea.parentNode.querySelector('.error-message');
                        if (errorMsg) {
                            errorMsg.remove();
                        }
                    }
                });
                
                // Check if rating is selected
                if (!ratingInput.value) {
                    valid = false;
                    ratingValue.style.color = 'var(--danger)';
                    ratingValue.innerHTML = '⚠️ Please select a rating';
                } else {
                    ratingValue.style.color = '';
                }
                
                if (!valid) {
                    e.preventDefault();
                    
                    // Show error message
                    let errorMsg = document.querySelector('.error-message-global');
                    if (!errorMsg) {
                        errorMsg = document.createElement('div');
                        errorMsg.className = 'message error-message error-message-global';
                        errorMsg.innerHTML = '<strong>❌ Please complete all fields</strong> Fill in all questions and select a rating before submitting.';
                        form.prepend(errorMsg);
                    }
                    
                    // Scroll to error
                    window.scrollTo({
                        top: form.offsetTop - 100,
                        behavior: 'smooth'
                    });
                } else {
                    // Add loading animation
                    const submitBtn = form.querySelector('.submit-btn');
                    const originalText = submitBtn.innerHTML;
                    submitBtn.innerHTML = '<span>⏳</span> Submitting...';
                    submitBtn.disabled = true;
                    
                    // Show loading animation
                    setTimeout(() => {
                        submitBtn.innerHTML = originalText;
                        submitBtn.disabled = false;
                    }, 1000);
                }
            });
            
            // Auto-save draft (optional feature)
            let draftTimeout;
            textareas.forEach(textarea => {
                textarea.addEventListener('input', function() {
                    clearTimeout(draftTimeout);
                    draftTimeout = setTimeout(() => {
                        // Save to localStorage as draft
                        const formData = new FormData(form);
                        const draft = {};
                        formData.forEach((value, key) => {
                            draft[key] = value;
                        });
                        localStorage.setItem('review_draft', JSON.stringify(draft));
                        
                        // Show draft saved message
                        showNotification('Draft saved', 'Your progress has been auto-saved.');
                    }, 2000);
                });
            });
            
            // Load draft if exists
            const draft = localStorage.getItem('review_draft');
            if (draft && !existingReview) {
                const draftData = JSON.parse(draft);
                textareas.forEach(textarea => {
                    if (draftData[textarea.name]) {
                        textarea.value = draftData[textarea.name];
                        textarea.dispatchEvent(new Event('input'));
                    }
                });
                
                if (draftData.rating) {
                    ratingInput.value = draftData.rating;
                    highlightStars(parseInt(draftData.rating));
                    
                    let ratingText = '';
                    switch(parseInt(draftData.rating)) {
                        case 1: ratingText = '1 Star - Poor'; break;
                        case 2: ratingText = '2 Stars - Fair'; break;
                        case 3: ratingText = '3 Stars - Good'; break;
                        case 4: ratingText = '4 Stars - Very Good'; break;
                        case 5: ratingText = '5 Stars - Excellent'; break;
                    }
                    ratingValue.textContent = ratingText;
                }
            }
            
            // Clear draft on successful submission
            form.addEventListener('submit', function() {
                localStorage.removeItem('review_draft');
            });
            
            // Notification function
            function showNotification(title, message) {
                const notification = document.createElement('div');
                notification.style.cssText = `
                    position: fixed;
                    bottom: 20px;
                    right: 20px;
                    background: rgba(255, 255, 255, 0.95);
                    backdrop-filter: blur(10px);
                    padding: 15px 20px;
                    border-radius: 12px;
                    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
                    border-left: 4px solid var(--primary);
                    display: flex;
                    align-items: center;
                    gap: 15px;
                    z-index: 10000;
                    animation: slideInRight 0.3s ease;
                    max-width: 300px;
                `;
                
                notification.innerHTML = `
                    <div style="font-size: 24px;">💾</div>
                    <div>
                        <div style="font-weight: 600; color: var(--dark); margin-bottom: 5px;">${title}</div>
                        <div style="font-size: 12px; color: var(--gray);">${message}</div>
                    </div>
                `;
                
                document.body.appendChild(notification);
                
                setTimeout(() => {
                    notification.style.animation = 'slideOutRight 0.3s ease';
                    setTimeout(() => notification.remove(), 300);
                }, 3000);
            }
            
            // Add CSS for animations
            const style = document.createElement('style');
            style.textContent = `
                @keyframes slideInRight {
                    from {
                        opacity: 0;
                        transform: translateX(100%);
                    }
                    to {
                        opacity: 1;
                        transform: translateX(0);
                    }
                }
                
                @keyframes slideOutRight {
                    from {
                        opacity: 1;
                        transform: translateX(0);
                    }
                    to {
                        opacity: 0;
                        transform: translateX(100%);
                    }
                }
            `;
            document.head.appendChild(style);
            
            // Animate form elements on load
            const formGroups = document.querySelectorAll('.form-group, .rating-section');
            formGroups.forEach((group, index) => {
                group.style.opacity = '0';
                group.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    group.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                    group.style.opacity = '1';
                    group.style.transform = 'translateY(0)';
                }, 300 + (index * 100));
            });
        });
    </script>
</body>
</html>