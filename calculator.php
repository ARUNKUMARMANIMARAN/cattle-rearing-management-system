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

$conn->close();

// Initialize variables
$cattle_weight = '';
$cattle_type = '';
$recommended_food = '';
$food_amount = '';
$calculation_done = false;

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $cattle_weight = floatval($_POST['cattle_weight']);
    $cattle_type = $_POST['cattle_type'];
    $calculation_done = true;
    
    // Food recommendation logic based on cattle type and weight
    switch($cattle_type) {
        case 'Kedah - Kelantan (KKK)':
            // 2.5% of body weight for this type
            $food_amount = $cattle_weight * 0.025;
            $recommended_food = "Grass Hay + Protein Supplement";
            break;
        case 'Mafriwal':
            // 3% of body weight for dairy breeds
            $food_amount = $cattle_weight * 0.03;
            $recommended_food = "Alfalfa Hay + Dairy Concentrate + Minerals";
            break;
        case 'Local Indian Diary (LID)':
            // 2.8% of body weight
            $food_amount = $cattle_weight * 0.028;
            $recommended_food = "Mixed Grass + Protein Pellets + Calcium Supplement";
            break;
        case 'Brakmas':
            // 2.3% of body weight for beef breeds
            $food_amount = $cattle_weight * 0.023;
            $recommended_food = "Pasture Grass + Energy Supplement";
            break;
        case 'Charoke':
            // 2.6% of body weight
            $food_amount = $cattle_weight * 0.026;
            $recommended_food = "Haylage + Protein Mix + Vitamins";
            break;
        case 'Bali Cattle':
            // 2.2% of body weight
            $food_amount = $cattle_weight * 0.022;
            $recommended_food = "Natural Pasture + Mineral Blocks";
            break;
        case 'Selembu':
            // 2.4% of body weight
            $food_amount = $cattle_weight * 0.024;
            $recommended_food = "Mixed Forage + Energy Pellets";
            break;
        default:
            $food_amount = 0;
            $recommended_food = "Please select a valid cattle type";
    }
    
    // Round to 2 decimal places
    $food_amount = round($food_amount, 2);
}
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
    <title>Food Calculator - Cattle Rearing System</title>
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

        /* ===== HEADER – updated to match product2.php ===== */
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
            text-transform: uppercase;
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

        /* ===== CALCULATOR CONTAINER ===== */
        .calculator-container {
            max-width: 800px;
            margin: 0 auto;
            animation: fadeIn 0.8s ease-out;
        }

        .calculator-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--radius);
            padding: 40px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 30px;
        }

        .calculator-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .calculator-header h1 {
            font-size: 36px;
            font-weight: 700;
            color: var(--primary-dark);
            margin-bottom: 10px;
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .calculator-header p {
            font-size: 16px;
            color: var(--gray);
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.6;
        }

        /* Calculator Form */
        .calculator-form {
            background: linear-gradient(135deg, rgba(76, 175, 80, 0.05), rgba(139, 195, 74, 0.02));
            border-radius: var(--radius);
            padding: 40px;
            border: 2px solid rgba(76, 175, 80, 0.1);
            margin-bottom: 40px;
        }

        .form-group {
            margin-bottom: 30px;
        }

        .form-label {
            display: block;
            font-size: 16px;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-label span {
            color: var(--primary);
        }

        .form-input {
            width: 100%;
            padding: 16px 20px;
            border: 2px solid rgba(76, 175, 80, 0.2);
            border-radius: 12px;
            font-size: 16px;
            transition: var(--transition);
            background: white;
            color: var(--dark);
        }

        .form-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(76, 175, 80, 0.1);
        }

        .form-select {
            width: 100%;
            padding: 16px 20px;
            border: 2px solid rgba(76, 175, 80, 0.2);
            border-radius: 12px;
            font-size: 16px;
            transition: var(--transition);
            background: white;
            color: var(--dark);
            cursor: pointer;
        }

        .form-select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(76, 175, 80, 0.1);
        }

        .calculate-btn {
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
            margin-top: 20px;
        }

        .calculate-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(76, 175, 80, 0.3);
        }

        /* Calculator Result */
        .calculator-result {
            background: linear-gradient(135deg, rgba(76, 175, 80, 0.1), rgba(139, 195, 74, 0.05));
            border-radius: var(--radius);
            padding: 40px;
            border: 2px solid rgba(76, 175, 80, 0.2);
            display: <?php echo $calculation_done ? 'block' : 'none'; ?>;
            animation: fadeIn 0.6s ease-out;
        }

        .result-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .result-header h2 {
            font-size: 28px;
            font-weight: 700;
            color: var(--primary-dark);
            margin-bottom: 10px;
        }

        .result-header p {
            font-size: 16px;
            color: var(--gray);
        }

        .result-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 30px;
            margin-bottom: 40px;
        }

        .result-card {
            background: white;
            border-radius: 12px;
            padding: 30px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
            border: 1px solid rgba(76, 175, 80, 0.1);
            transition: var(--transition);
        }

        .result-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(76, 175, 80, 0.15);
        }

        .result-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, rgba(76, 175, 80, 0.1), rgba(139, 195, 74, 0.05));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 32px;
            color: var(--primary);
        }

        .result-value {
            font-size: 32px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 10px;
            line-height: 1;
        }

        .result-label {
            font-size: 14px;
            color: var(--gray);
            font-weight: 500;
        }

        .recommendation-card {
            background: linear-gradient(135deg, rgba(255, 152, 0, 0.1), rgba(255, 152, 0, 0.05));
            border-radius: 12px;
            padding: 30px;
            border: 2px solid rgba(255, 152, 0, 0.2);
            margin-top: 30px;
        }

        .recommendation-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .recommendation-header h3 {
            font-size: 20px;
            font-weight: 600;
            color: var(--dark);
        }

        .recommendation-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--accent), #FFB74D);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
        }

        .recommendation-text {
            font-size: 18px;
            color: var(--dark);
            line-height: 1.6;
            padding: 20px;
            background: white;
            border-radius: 12px;
            border: 1px solid rgba(255, 152, 0, 0.1);
        }

        .recommendation-text strong {
            color: var(--primary);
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
            
            .result-grid {
                grid-template-columns: 1fr;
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
            
            .calculator-card {
                padding: 20px;
            }
            
            .calculator-form {
                padding: 20px;
            }
            
            .footer-content {
                grid-template-columns: 1fr;
                gap: 30px;
            }
            
            .user-profile {
                width: 100%;
                justify-content: flex-start;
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

        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--primary-dark);
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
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
                <h1>🧮 FOOD CALCULATOR</h1>
                <p>Smart Nutrition Planning for Cattle</p>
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
            
            <a href="calculator.php" class="nav-item active">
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
            
            <a href="review.php" class="nav-item">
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
                    <p>Details of farm owners</p>
                </div>
            </a>
        </nav>

        <!-- Calculator Container -->
        <div class="calculator-container">
            <div class="calculator-card">
                <div class="calculator-header">
                    <h1>Cattle Food Calculator</h1>
                    <p>Enter your cattle's details below to get personalized food recommendations and daily feeding amounts based on scientific nutritional guidelines.</p>
                </div>

                <form method="POST" action="" class="calculator-form">
                    <div class="form-group">
                        <label class="form-label">
                            <span>⚖️</span> Cattle Weight (in kilograms)
                        </label>
                        <input type="number" 
                               name="cattle_weight" 
                               class="form-input" 
                               placeholder="Enter cattle weight (e.g., 450)"
                               min="50"
                               max="1500"
                               step="0.1"
                               value="<?php echo htmlspecialchars($cattle_weight); ?>"
                               required>
                        <small style="display: block; margin-top: 8px; color: var(--gray); font-size: 14px;">
                            Enter weight between 50kg to 1500kg
                        </small>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            <span>🐄</span> Cattle Type
                        </label>
                        <select name="cattle_type" class="form-select" required>
                            <option value="" disabled <?php echo empty($cattle_type) ? 'selected' : ''; ?>>Select cattle type</option>
                            <option value="Kedah - Kelantan (KKK)" <?php echo $cattle_type == 'Kedah - Kelantan (KKK)' ? 'selected' : ''; ?>>Kedah - Kelantan (KKK)</option>
                            <option value="Mafriwal" <?php echo $cattle_type == 'Mafriwal' ? 'selected' : ''; ?>>Mafriwal</option>
                            <option value="Local Indian Diary (LID)" <?php echo $cattle_type == 'Local Indian Diary (LID)' ? 'selected' : ''; ?>>Local Indian Diary (LID)</option>
                            <option value="Brakmas" <?php echo $cattle_type == 'Brakmas' ? 'selected' : ''; ?>>Brakmas</option>
                            <option value="Charoke" <?php echo $cattle_type == 'Charoke' ? 'selected' : ''; ?>>Charoke</option>
                            <option value="Bali Cattle" <?php echo $cattle_type == 'Bali Cattle' ? 'selected' : ''; ?>>Bali Cattle</option>
                            <option value="Selembu" <?php echo $cattle_type == 'Selembu' ? 'selected' : ''; ?>>Selembu</option>
                        </select>
                    </div>

                    <button type="submit" class="calculate-btn">
                        <span>📊</span> Calculate Food Requirements
                    </button>
                </form>

                <!-- Results Section -->
                <div class="calculator-result" id="resultSection">
                    <?php if ($calculation_done): ?>
                    <div class="result-header">
                        <h2>✨ Food Recommendation Results</h2>
                        <p>Based on your <?php echo htmlspecialchars($cattle_type); ?> cattle weighing <?php echo htmlspecialchars($cattle_weight); ?>kg</p>
                    </div>

                    <div class="result-grid">
                        <div class="result-card">
                            <div class="result-icon">⚖️</div>
                            <div class="result-value"><?php echo htmlspecialchars($cattle_weight); ?> kg</div>
                            <div class="result-label">Cattle Weight</div>
                        </div>

                        <div class="result-card">
                            <div class="result-icon">🐄</div>
                            <div class="result-value"><?php echo htmlspecialchars($cattle_type); ?></div>
                            <div class="result-label">Cattle Type</div>
                        </div>

                        <div class="result-card">
                            <div class="result-icon">🥗</div>
                            <div class="result-value"><?php echo htmlspecialchars($food_amount); ?> kg</div>
                            <div class="result-label">Daily Food Amount</div>
                        </div>

                        <div class="result-card">
                            <div class="result-icon">📅</div>
                            <div class="result-value"><?php echo round($food_amount * 30, 2); ?> kg</div>
                            <div class="result-label">Monthly Requirement</div>
                        </div>
                    </div>

                    <div class="recommendation-card">
                        <div class="recommendation-header">
                            <div class="recommendation-icon">💡</div>
                            <h3>Recommended Food Composition</h3>
                        </div>
                        <div class="recommendation-text">
                            For optimal health and productivity of your <strong><?php echo htmlspecialchars($cattle_type); ?></strong> cattle, 
                            we recommend: <strong><?php echo htmlspecialchars($recommended_food); ?></strong>. 
                            Feed <strong><?php echo htmlspecialchars($food_amount); ?> kg</strong> daily, divided into 2-3 meals.
                            <?php if ($cattle_type == 'Mafriwal' || $cattle_type == 'Local Indian Diary (LID)'): ?>
                                <br><br>💧 <strong>Water Requirement:</strong> Provide 40-60 liters of fresh water daily.
                            <?php endif; ?>
                            <?php if ($cattle_type == 'Brakmas' || $cattle_type == 'Charoke'): ?>
                                <br><br>🏃 <strong>Exercise:</strong> Ensure 2-3 hours of grazing daily for optimal growth.
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <footer class="main-footer">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>About Calculator</h3>
                    <ul class="footer-links">
                        <li><a href="#"><span>📊</span> How It Works</a></li>
                        <li><a href="#"><span>🎯</span> Accuracy</a></li>
                        <li><a href="#"><span>👥</span> Nutrition Experts</a></li>
                        <li><a href="#"><span>🏆</span> Research Based</a></li>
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
                © 2024 Cattle Food Calculator. All Rights Reserved. | Scientific Nutrition Planning for Healthy Cattle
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
            const form = document.querySelector('.calculator-form');
            const resultSection = document.getElementById('resultSection');
            
            // If calculation was done, show result with animation
            <?php if ($calculation_done): ?>
                resultSection.style.display = 'block';
                setTimeout(() => {
                    resultSection.style.opacity = '1';
                    resultSection.style.transform = 'translateY(0)';
                }, 100);
            <?php endif; ?>
            
            // Form submission animation
            form.addEventListener('submit', function(e) {
                const weightInput = document.querySelector('input[name="cattle_weight"]');
                const typeSelect = document.querySelector('select[name="cattle_type"]');
                
                // Validate weight
                if (weightInput.value < 50 || weightInput.value > 1500) {
                    e.preventDefault();
                    weightInput.style.borderColor = 'var(--danger)';
                    weightInput.style.boxShadow = '0 0 0 4px rgba(244, 67, 54, 0.1)';
                    
                    // Show error message
                    let errorMsg = weightInput.parentNode.querySelector('.error-message');
                    if (!errorMsg) {
                        errorMsg = document.createElement('small');
                        errorMsg.className = 'error-message';
                        errorMsg.style.color = 'var(--danger)';
                        errorMsg.style.display = 'block';
                        errorMsg.style.marginTop = '8px';
                        errorMsg.innerHTML = '⚠️ Please enter a weight between 50kg and 1500kg';
                        weightInput.parentNode.appendChild(errorMsg);
                    }
                    return false;
                }
                
                // Validate cattle type
                if (!typeSelect.value) {
                    e.preventDefault();
                    typeSelect.style.borderColor = 'var(--danger)';
                    typeSelect.style.boxShadow = '0 0 0 4px rgba(244, 67, 54, 0.1)';
                    return false;
                }
                
                // Add loading animation
                const submitBtn = form.querySelector('.calculate-btn');
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<span>⏳</span> Calculating...';
                submitBtn.disabled = true;
                
                // Show loading animation for a moment before submitting
                setTimeout(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }, 1000);
            });
            
            // Input validation real-time
            const weightInput = document.querySelector('input[name="cattle_weight"]');
            const typeSelect = document.querySelector('select[name="cattle_type"]');
            
            weightInput.addEventListener('input', function() {
                if (this.value >= 50 && this.value <= 1500) {
                    this.style.borderColor = 'var(--primary)';
                    this.style.boxShadow = '0 0 0 4px rgba(76, 175, 80, 0.1)';
                    
                    // Remove error message if exists
                    const errorMsg = this.parentNode.querySelector('.error-message');
                    if (errorMsg) {
                        errorMsg.remove();
                    }
                }
            });
            
            typeSelect.addEventListener('change', function() {
                if (this.value) {
                    this.style.borderColor = 'var(--primary)';
                    this.style.boxShadow = '0 0 0 4px rgba(76, 175, 80, 0.1)';
                }
            });
            
            // Cattle type information popup
            const cattleTypes = {
                'Kedah - Kelantan (KKK)': 'Local Malaysian breed, known for hardiness and adaptability to tropical climate.',
                'Mafriwal': 'Dairy breed developed in Malaysia, good milk production with heat tolerance.',
                'Local Indian Diary (LID)': 'Indian dairy breeds adapted to Malaysian conditions, good milk yield.',
                'Brakmas': 'Beef breed, known for good growth rate and meat quality.',
                'Charoke': 'Crossbred for both meat and milk production.',
                'Bali Cattle': 'Indonesian breed, small size but efficient feed converters.',
                'Selembu': 'Local breed known for disease resistance and low maintenance.'
            };
            
            typeSelect.addEventListener('focus', function() {
                // Show info tooltip
                const tooltip = document.createElement('div');
                tooltip.id = 'cattle-info-tooltip';
                tooltip.style.position = 'absolute';
                tooltip.style.background = 'rgba(255, 255, 255, 0.95)';
                tooltip.style.border = '2px solid var(--primary)';
                tooltip.style.borderRadius = '12px';
                tooltip.style.padding = '15px';
                tooltip.style.boxShadow = '0 10px 30px rgba(0,0,0,0.1)';
                tooltip.style.zIndex = '1000';
                tooltip.style.maxWidth = '300px';
                tooltip.innerHTML = `
                    <h4 style="margin-bottom: 10px; color: var(--primary);">Cattle Type Information</h4>
                    <div style="font-size: 12px; color: var(--gray);">
                        ${Object.entries(cattleTypes).map(([type, desc]) => 
                            `<div style="margin-bottom: 8px;"><strong>${type}:</strong> ${desc}</div>`
                        ).join('')}
                    </div>
                `;
                
                const rect = typeSelect.getBoundingClientRect();
                tooltip.style.top = (rect.top + window.scrollY - tooltip.offsetHeight - 10) + 'px';
                tooltip.style.left = rect.left + 'px';
                
                document.body.appendChild(tooltip);
            });
            
            typeSelect.addEventListener('blur', function() {
                const tooltip = document.getElementById('cattle-info-tooltip');
                if (tooltip) {
                    tooltip.remove();
                }
            });
            
            // Auto-focus on weight input
            weightInput.focus();
            
            // Animate form elements on load
            const formGroups = document.querySelectorAll('.form-group');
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