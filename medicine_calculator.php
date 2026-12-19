<?php
session_start();

// ===== PREVENT CACHING =====
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Thu, 01 Jan 1970 00:00:00 GMT");
header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT");

// Check if user is logged in and is an Owner
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_type'] !== 'Owner') {
    header("Location: index.php");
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
$breed_type = '';
$symptom = '';
$medicine_name = '';
$dosage_per_kg = '';
$total_dosage = '';
$calculation_done = false;

// Medicine database (simulated – replace with real data)
$medicines = [
    'Fever' => ['name' => 'Oxytetracycline', 'dosage_ml_per_kg' => 0.5],
    'Parasites' => ['name' => 'Ivermectin', 'dosage_ml_per_kg' => 0.2],
    'Respiratory' => ['name' => 'Tilmicosin', 'dosage_ml_per_kg' => 0.75],
    'Diarrhea' => ['name' => 'Sulfadimidine', 'dosage_ml_per_kg' => 1.0],
    'Mastitis' => ['name' => 'Ceftiofur', 'dosage_ml_per_kg' => 0.3],
];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $cattle_weight = floatval($_POST['cattle_weight']);
    $breed_type = $_POST['breed_type'];
    $symptom = $_POST['symptom'];
    $calculation_done = true;
    
    if (isset($medicines[$symptom])) {
        $medicine = $medicines[$symptom];
        $medicine_name = $medicine['name'];
        $dosage_per_kg = $medicine['dosage_ml_per_kg'];
        $total_dosage = $cattle_weight * $dosage_per_kg;
        $total_dosage = round($total_dosage, 2);
    } else {
        $medicine_name = "Consult a veterinarian";
        $dosage_per_kg = 0;
        $total_dosage = 0;
    }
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
    <title>Medicine Calculator - Cattle Rearing System</title>
    <style>
        /* ===== REUSE STYLES FROM calculator.php ===== */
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

        .main-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        /* ===== HEADER – UPDATED to match product2.php ===== */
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

        /* Calculator Container */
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

        .form-input, .form-select {
            width: 100%;
            padding: 16px 20px;
            border: 2px solid rgba(76, 175, 80, 0.2);
            border-radius: 12px;
            font-size: 16px;
            transition: var(--transition);
            background: white;
            color: var(--dark);
        }

        .form-input:focus, .form-select:focus {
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
            background: linear-gradient(135deg, rgba(33, 150, 243, 0.1), rgba(33, 150, 243, 0.05));
            border-radius: 12px;
            padding: 30px;
            border: 2px solid rgba(33, 150, 243, 0.2);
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
            background: linear-gradient(135deg, var(--secondary), #64B5F6);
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
            border: 1px solid rgba(33, 150, 243, 0.1);
        }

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

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 20px;
                padding: 20px;
            }
            .user-info {
                flex-direction: column;
                text-align: center;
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
            .result-grid {
                grid-template-columns: 1fr;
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

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <div class="bg-elements">
        <div class="bg-circle circle-1"></div>
        <div class="bg-circle circle-2"></div>
        <div class="bg-circle circle-3"></div>
        <div class="bg-circle circle-4"></div>
    </div>

    <div class="main-container">
        <!-- Header – updated to match product2.php -->
        <header class="header">
            <div class="logo">
                <h1>💊 MEDICINE CALCULATOR</h1>
                <p>Veterinary Dosage & Treatment Planning</p>
            </div>
            <div class="user-profile">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($user_data['fullname'], 0, 1)); ?>
                </div>
                <div class="user-info">
                    <div class="user-name"><?php echo htmlspecialchars($user_data['fullname']); ?></div>
                    <div class="user-details">
                        <span class="user-role">Owner Account</span>
                        <!-- ===== LOGOUT BUTTON NOW USES window.location.replace ===== -->
                        <button class="btn-logout" onclick="window.location.replace('index.php?logout=1')">
                            <span>🚪</span> Logout
                        </button>
                    </div>
                </div>
            </div>
        </header>

        <nav class="main-nav">
            <a href="home1.php" class="nav-item">
                <div class="nav-icon">🏠</div>
                <div class="nav-text">
                    <h3>Dashboard</h3>
                    <p>Overview of your farm operations</p>
                </div>
            </a>
            <a href="inventory.php" class="nav-item">
                <div class="nav-icon">📦</div>
                <div class="nav-text">
                    <h3>Inventory</h3>
                    <p>Manage cattle, feed & equipment</p>
                </div>
            </a>
            <a href="products.php" class="nav-item">
                <div class="nav-icon">🛒</div>
                <div class="nav-text">
                    <h3>Products</h3>
                    <p>Manage farm products & sales</p>
                </div>
            </a>
            <a href="report.php" class="nav-item">
                <div class="nav-icon">📊</div>
                <div class="nav-text">
                    <h3>Reports</h3>
                    <p>Analytics & performance metrics</p>
                </div>
            </a>
            <a href="medicine_calculator.php" class="nav-item active">
                <div class="nav-icon">💊</div>
                <div class="nav-text">
                    <h3>Medicine Calculator</h3>
                    <p>Calculate dosages & treatment plans</p>
                </div>
            </a>
            <a href="performance.php" class="nav-item">
                <div class="nav-icon"> 📈</div>
                <div class="nav-text">
                    <h3>Performance Tracker</h3>
                    <p>Orders, revenue & customers</p>
                </div>
            </a>
        </nav>

        <div class="calculator-container">
            <div class="calculator-card">
                <div class="calculator-header">
                    <h1>Cattle Medicine Dosage Calculator</h1>
                    <p>Enter cattle details and symptoms to get accurate medicine dosage recommendations based on weight and condition.</p>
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
                            <span>🐄</span> Cattle Breed
                        </label>
                        <select name="breed_type" class="form-select" required>
                            <option value="" disabled <?php echo empty($breed_type) ? 'selected' : ''; ?>>Select breed</option>
                            <option value="Kedah - Kelantan (KKK)" <?php echo $breed_type == 'Kedah - Kelantan (KKK)' ? 'selected' : ''; ?>>Kedah - Kelantan (KKK)</option>
                            <option value="Mafriwal" <?php echo $breed_type == 'Mafriwal' ? 'selected' : ''; ?>>Mafriwal</option>
                            <option value="Local Indian Diary (LID)" <?php echo $breed_type == 'Local Indian Diary (LID)' ? 'selected' : ''; ?>>Local Indian Diary (LID)</option>
                            <option value="Brakmas" <?php echo $breed_type == 'Brakmas' ? 'selected' : ''; ?>>Brakmas</option>
                            <option value="Charoke" <?php echo $breed_type == 'Charoke' ? 'selected' : ''; ?>>Charoke</option>
                            <option value="Bali Cattle" <?php echo $breed_type == 'Bali Cattle' ? 'selected' : ''; ?>>Bali Cattle</option>
                            <option value="Selembu" <?php echo $breed_type == 'Selembu' ? 'selected' : ''; ?>>Selembu</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            <span>🩺</span> Symptom / Condition
                        </label>
                        <select name="symptom" class="form-select" required>
                            <option value="" disabled <?php echo empty($symptom) ? 'selected' : ''; ?>>Select condition</option>
                            <option value="Fever" <?php echo $symptom == 'Fever' ? 'selected' : ''; ?>>Fever / High temperature</option>
                            <option value="Parasites" <?php echo $symptom == 'Parasites' ? 'selected' : ''; ?>>Internal/External parasites</option>
                            <option value="Respiratory" <?php echo $symptom == 'Respiratory' ? 'selected' : ''; ?>>Respiratory infection</option>
                            <option value="Diarrhea" <?php echo $symptom == 'Diarrhea' ? 'selected' : ''; ?>>Diarrhea / Scours</option>
                            <option value="Mastitis" <?php echo $symptom == 'Mastitis' ? 'selected' : ''; ?>>Mastitis (udder infection)</option>
                        </select>
                    </div>

                    <button type="submit" class="calculate-btn">
                        <span>💊</span> Calculate Dosage
                    </button>
                </form>

                <div class="calculator-result" id="resultSection">
                    <?php if ($calculation_done): ?>
                    <div class="result-header">
                        <h2>✨ Medicine Dosage Recommendation</h2>
                        <p>Based on <?php echo htmlspecialchars($breed_type); ?> cattle weighing <?php echo htmlspecialchars($cattle_weight); ?> kg with <?php echo htmlspecialchars($symptom); ?></p>
                    </div>

                    <div class="result-grid">
                        <div class="result-card">
                            <div class="result-icon">⚖️</div>
                            <div class="result-value"><?php echo htmlspecialchars($cattle_weight); ?> kg</div>
                            <div class="result-label">Cattle Weight</div>
                        </div>

                        <div class="result-card">
                            <div class="result-icon">🩺</div>
                            <div class="result-value"><?php echo htmlspecialchars($symptom); ?></div>
                            <div class="result-label">Condition</div>
                        </div>

                        <div class="result-card">
                            <div class="result-icon">💊</div>
                            <div class="result-value"><?php echo htmlspecialchars($dosage_per_kg); ?> ml/kg</div>
                            <div class="result-label">Dosage per kg</div>
                        </div>

                        <div class="result-card">
                            <div class="result-icon">💧</div>
                            <div class="result-value"><?php echo htmlspecialchars($total_dosage); ?> ml</div>
                            <div class="result-label">Total Daily Dose</div>
                        </div>
                    </div>

                    <div class="recommendation-card">
                        <div class="recommendation-header">
                            <div class="recommendation-icon">📋</div>
                            <h3>Recommended Treatment</h3>
                        </div>
                        <div class="recommendation-text">
                            <strong>Medicine:</strong> <?php echo htmlspecialchars($medicine_name); ?><br>
                            <strong>Dosage:</strong> Administer <strong><?php echo htmlspecialchars($total_dosage); ?> ml</strong> (<?php echo htmlspecialchars($dosage_per_kg); ?> ml × <?php echo htmlspecialchars($cattle_weight); ?> kg) once daily for 3‑5 days.<br>
                            <?php if ($symptom == 'Fever'): ?>
                                <br>💡 <strong>Extra tip:</strong> Provide plenty of clean water and shade. Monitor temperature twice daily.
                            <?php elseif ($symptom == 'Parasites'): ?>
                                <br>💡 <strong>Extra tip:</strong> Repeat after 14 days to break the parasite life cycle.
                            <?php elseif ($symptom == 'Respiratory'): ?>
                                <br>💡 <strong>Extra tip:</strong> Isolate the animal and ensure good ventilation in the barn.
                            <?php elseif ($symptom == 'Diarrhea'): ?>
                                <br>💡 <strong>Extra tip:</strong> Provide oral rehydration solution alongside treatment.
                            <?php elseif ($symptom == 'Mastitis'): ?>
                                <br>💡 <strong>Extra tip:</strong> Milk out the infected quarter before administering the medicine.
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <footer class="main-footer">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>About Medicine Calculator</h3>
                    <ul class="footer-links">
                        <li><a href="#"><span>📖</span> Veterinary Guidelines</a></li>
                        <li><a href="#"><span>🎯</span> Dosage Accuracy</a></li>
                        <li><a href="#"><span>👨‍⚕️</span> Consult a Vet</a></li>
                        <li><a href="#"><span>🏆</span> Approved Medicines</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <ul class="footer-links">
                        <li><a href="home1.php"><span>🏠</span> Dashboard</a></li>
                        <li><a href="inventory.php"><span>📦</span> Inventory</a></li>
                        <li><a href="report.php"><span>📊</span> Reports</a></li>
                        <li><a href="medicine_calculator.php"><span>💊</span> Medicine Calculator</a></li>
                        <li><a href="sales.php"><span>💰</span> Sales</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h3>Support</h3>
                    <ul class="footer-links">
                        <li><a href="#"><span>📞</span> Contact Vet</a></li>
                        <li><a href="#"><span>💬</span> Live Chat</a></li>
                        <li><a href="#"><span>📖</span> Medicine Guide</a></li>
                        <li><a href="#"><span>🔧</span> Help Center</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h3>Legal</h3>
                    <ul class="footer-links">
                        <li><a href="#"><span>📄</span> Veterinary Disclaimer</a></li>
                        <li><a href="#"><span>⚖️</span> Terms of Use</a></li>
                        <li><a href="#"><span>🔒</span> Privacy</a></li>
                        <li><a href="#"><span>📝</span> Compliance</a></li>
                    </ul>
                </div>
            </div>
            <div class="copyright">
                © 2025 Cattle Medicine Calculator. All Rights Reserved. | For reference only – always consult a licensed veterinarian.
            </div>
        </footer>
    </div>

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
            
            <?php if ($calculation_done): ?>
                resultSection.style.display = 'block';
                setTimeout(() => {
                    resultSection.style.opacity = '1';
                    resultSection.style.transform = 'translateY(0)';
                }, 100);
            <?php endif; ?>
            
            form.addEventListener('submit', function(e) {
                const weightInput = document.querySelector('input[name="cattle_weight"]');
                const breedSelect = document.querySelector('select[name="breed_type"]');
                const symptomSelect = document.querySelector('select[name="symptom"]');
                
                if (weightInput.value < 50 || weightInput.value > 1500) {
                    e.preventDefault();
                    weightInput.style.borderColor = 'var(--danger)';
                    weightInput.style.boxShadow = '0 0 0 4px rgba(244, 67, 54, 0.1)';
                    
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
                
                if (!breedSelect.value) {
                    e.preventDefault();
                    breedSelect.style.borderColor = 'var(--danger)';
                    breedSelect.style.boxShadow = '0 0 0 4px rgba(244, 67, 54, 0.1)';
                    return false;
                }
                
                if (!symptomSelect.value) {
                    e.preventDefault();
                    symptomSelect.style.borderColor = 'var(--danger)';
                    symptomSelect.style.boxShadow = '0 0 0 4px rgba(244, 67, 54, 0.1)';
                    return false;
                }
                
                const submitBtn = form.querySelector('.calculate-btn');
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<span>⏳</span> Calculating...';
                submitBtn.disabled = true;
                
                setTimeout(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }, 1000);
            });
            
            const weightInput = document.querySelector('input[name="cattle_weight"]');
            weightInput.addEventListener('input', function() {
                if (this.value >= 50 && this.value <= 1500) {
                    this.style.borderColor = 'var(--primary)';
                    this.style.boxShadow = '0 0 0 4px rgba(76, 175, 80, 0.1)';
                    const errorMsg = this.parentNode.querySelector('.error-message');
                    if (errorMsg) errorMsg.remove();
                }
            });
            
            const breedSelect = document.querySelector('select[name="breed_type"]');
            breedSelect.addEventListener('change', function() {
                if (this.value) {
                    this.style.borderColor = 'var(--primary)';
                    this.style.boxShadow = '0 0 0 4px rgba(76, 175, 80, 0.1)';
                }
            });
            
            const symptomSelect = document.querySelector('select[name="symptom"]');
            symptomSelect.addEventListener('change', function() {
                if (this.value) {
                    this.style.borderColor = 'var(--primary)';
                    this.style.boxShadow = '0 0 0 4px rgba(76, 175, 80, 0.1)';
                }
            });
            
            weightInput.focus();
        });
    </script>
</body>
</html>