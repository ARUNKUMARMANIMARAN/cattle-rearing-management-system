<?php
session_start();

// Redirect if not logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: index.php");
    exit();
}

// Initialize TLMM fail count and phone verification flag
if (!isset($_SESSION['tlmm_fail_count'])) {
    $_SESSION['tlmm_fail_count'] = 0;
}
if (!isset($_SESSION['phone_verified'])) {
    $_SESSION['phone_verified'] = false;
}

// Database configuration
$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "PSM";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get logged-in user data
$user_id = $_SESSION['user_id'];
$user_query = "SELECT fullname, email, username, address FROM users WHERE id = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user_data = $user_result->fetch_assoc();
$stmt->close();

// Set default phone number
$user_data['phone'] = '016 278 7922';

// Determine order_id – from GET, POST, or fetch the latest unpaid order
$order_id = 0;

if (isset($_GET['order_id']) && is_numeric($_GET['order_id'])) {
    $order_id = (int)$_GET['order_id'];
} elseif (isset($_POST['order_id']) && is_numeric($_POST['order_id'])) {
    $order_id = (int)$_POST['order_id'];
} else {
    $sql = "SELECT id FROM product_orders WHERE user_id = ? AND payment_status != 'Paid' ORDER BY created_at DESC LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $order_id = $row['id'];
    }
    $stmt->close();
}

if (!$order_id) {
    die("No unpaid order found. Please place an order first from the Products page.");
}

// Fetch the order details
$stmt = $conn->prepare("SELECT * FROM product_orders WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    die("Order not found.");
}

// ---------- TOYYIBPAY CONFIGURATION ----------
$toyyibpay_secret_key = 'g2f70vaq-ho6k-n5rf-lllj-ez5c0w6wh7e6';
$category_code        = 'q5l2r8jz';
$toyyibpay_base_url   = 'https://dev.toyyibpay.com/';

function createToyyibpayBill($order, $user, &$error_detail = '') {
    global $toyyibpay_secret_key, $category_code, $toyyibpay_base_url;

    // FIXED: Use total_price instead of product_quantity
    $amount_rm = $order['total_price'];
    $amount_cents = $amount_rm * 100;

    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    $script_dir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
    $return_url = $protocol . $host . $script_dir . '/payment.php?order_id=' . $order['id'] . '&payment_status=success';
    $callback_url = $protocol . $host . $script_dir . '/payment_callback.php';

    $phone = !empty($user['phone']) ? $user['phone'] : '0162787922';

    $bill_params = [
        'userSecretKey'       => $toyyibpay_secret_key,
        'categoryCode'        => $category_code,
        'billName'            => 'Cattle Product Order',
        'billDescription'     => 'Order #' . $order['id'] . ' - ' . $order['product_type'],
        'billPriceSetting'    => 1,
        'billPayorInfo'       => 1,
        'billAmount'          => $amount_cents,
        'billReturnUrl'       => $return_url,
        'billCallbackUrl'     => $callback_url,
        'billExternalReferenceNo' => 'ORD' . $order['id'] . '_' . time(),
        'billTo'              => $user['fullname'],
        'billEmail'           => $user['email'],
        'billPhone'           => $phone,
        'billSplitPayment'    => 0,
        'billSplitPaymentArgs' => '',
        'billPaymentChannel'   => '0'
    ];

    $curl = curl_init();
    curl_setopt($curl, CURLOPT_URL, $toyyibpay_base_url . 'api/createBill');
    curl_setopt($curl, CURLOPT_POST, true);
    curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($bill_params));
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($curl);
    $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($curl);
    curl_close($curl);

    if ($curl_error) {
        $error_detail = "cURL error: " . $curl_error;
        return false;
    }

    if ($http_code != 200) {
        $error_detail = "HTTP $http_code – Response: " . $response;
        return false;
    }

    $result = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        $error_detail = "Invalid JSON response: " . $response;
        return false;
    }

    if (is_array($result) && isset($result[0]['BillCode'])) {
        return $result[0]['BillCode'];
    }

    if (isset($result['error'])) {
        $error_detail = "API Error: " . (is_array($result['error']) ? ($result['error']['message'] ?? json_encode($result['error'])) : $result['error']);
    } else {
        $error_detail = "Unexpected response: " . $response;
    }
    return false;
}

// ========== HANDLE PHONE VERIFICATION ==========
$phone_error = '';
$show_phone_verification = false;

// Check if we should show phone verification
if ($_SESSION['tlmm_fail_count'] >= 2 && !$_SESSION['phone_verified']) {
    $show_phone_verification = true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_phone'])) {
    $entered_phone = trim($_POST['phone_number']);
    // Compare with the phone stored in the order (from product_orders table)
    if ($entered_phone === $order['phone']) {
        $_SESSION['phone_verified'] = true;
        $_SESSION['tlmm_fail_count'] = 0;
        // Redirect to reload the page and show payment button
        header("Location: payment.php?order_id=" . $order_id);
        exit();
    } else {
        $phone_error = "The phone number you entered does not match the order's phone number. Please try again.";
        // Keep fail count, show form again
    }
}

// ========== TLMM ==========
// Generate a unique nonce for this session (stored in session)
if (!isset($_SESSION['tlmm_nonce'])) {
    $_SESSION['tlmm_nonce'] = bin2hex(random_bytes(16));
}

$mouse_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_with_toyyibpay'])) {
    // If phone is already verified, skip TLMM validation
    if ($_SESSION['phone_verified']) {
        // Proceed directly to create bill
        $error_detail = '';
        $billCode = createToyyibpayBill($order, $user_data, $error_detail);
        if ($billCode) {
            // Clear nonce and phone_verified to prevent reuse
            unset($_SESSION['tlmm_nonce']);
            unset($_SESSION['phone_verified']);
            unset($_SESSION['tlmm_fail_count']);
            header("Location: " . $toyyibpay_base_url . $billCode);
            exit();
        } else {
            $error_message = "Unable to create payment bill. Reason: " . htmlspecialchars($error_detail);
        }
    } else {
        // Normal TLMM validation
        // Verify mouse movement data
        $movement_points = isset($_POST['mouse_movement']) ? json_decode($_POST['mouse_movement'], true) : [];
        $client_nonce = isset($_POST['movement_nonce']) ? $_POST['movement_nonce'] : '';
        $client_timestamp = isset($_POST['movement_timestamp']) ? (int)$_POST['movement_timestamp'] : 0;

        // Check nonce matches session
        if ($client_nonce !== $_SESSION['tlmm_nonce']) {
            $mouse_error = "Invalid movement session. Please refresh and try again.";
            $_SESSION['tlmm_fail_count']++;
        }
        // Check that the timestamp is within the last 5 seconds (prevents replay)
        elseif (abs(time() - $client_timestamp) > 5) {
            $mouse_error = "Movement signature expired. Please refresh and try again.";
            $_SESSION['tlmm_fail_count']++;
        }
        // Validate movement points
        elseif (!is_array($movement_points) || count($movement_points) < 5) {
            $mouse_error = "Please move your mouse on the page for at least 2 seconds before paying.";
            $_SESSION['tlmm_fail_count']++;
        }
        else {
            $valid = true;
            $prev_x = null; $prev_y = null; $prev_time = null;
            foreach ($movement_points as $point) {
                if (!isset($point['x'], $point['y'], $point['t'])) {
                    $valid = false;
                    break;
                }
                $x = (int)$point['x'];
                $y = (int)$point['y'];
                $t = (int)$point['t'];
                if ($prev_x !== null) {
                    // Check that movement is not zero (bot could simulate, but at least not all same)
                    if ($x == $prev_x && $y == $prev_y) {
                        $valid = false;
                        break;
                    }
                    // Check time difference is plausible (human mouse move, between 10ms and 500ms)
                    $dt = $t - $prev_time;
                    if ($dt < 10 || $dt > 500) {
                        $valid = false;
                        break;
                    }
                }
                $prev_x = $x; $prev_y = $y; $prev_time = $t;
            }
            if (!$valid) {
                $mouse_error = "Invalid mouse movement pattern. Please try again with natural mouse movement.";
                $_SESSION['tlmm_fail_count']++;
            }
        }

        if (empty($mouse_error)) {
            // TLMM passed – reset fail count and proceed
            $_SESSION['tlmm_fail_count'] = 0;
            $error_detail = '';
            $billCode = createToyyibpayBill($order, $user_data, $error_detail);
            if ($billCode) {
                // Clear nonce to prevent replay
                unset($_SESSION['tlmm_nonce']);
                header("Location: " . $toyyibpay_base_url . $billCode);
                exit();
            } else {
                $error_message = "Unable to create payment bill. Reason: " . htmlspecialchars($error_detail);
            }
        } else {
            // Regenerate nonce for next attempt
            $_SESSION['tlmm_nonce'] = bin2hex(random_bytes(16));
        }
    }
}

// Handle payment success callback
if (isset($_GET['payment_status']) && $_GET['payment_status'] === 'success') {
    $update_sql = "UPDATE product_orders SET payment_status = 'Paid' WHERE id = ? AND user_id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("ii", $order_id, $user_id);
    $update_stmt->execute();
    $update_stmt->close();
    
    $track_sql = "INSERT INTO order_tracking (order_id, status, notes) VALUES (?, 'paid', 'Payment successful via ToyyibPay')";
    $track_stmt = $conn->prepare($track_sql);
    $track_stmt->bind_param("i", $order_id);
    $track_stmt->execute();
    $track_stmt->close();
    
    $payment_successful = true;
} else {
    $payment_successful = false;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Payment – Cattle Rearing System</title>
    <style>
        /* ===== YOUR EXISTING CSS (unchanged) ===== */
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
        }

        .user-avatar:hover {
            transform: rotate(10deg) scale(1.1);
        }

        .user-info {
            text-align: right;
        }

        .user-name {
            font-weight: 600;
            color: var(--dark);
            font-size: 16px;
        }

        .user-role {
            font-size: 12px;
            color: var(--primary);
            background: rgba(76, 175, 80, 0.1);
            padding: 3px 10px;
            border-radius: 20px;
            display: inline-block;
            margin-top: 3px;
        }

        .btn-logout {
            background: linear-gradient(135deg, var(--danger), #e53935);
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 10px;
        }

        .btn-logout:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(244, 67, 54, 0.3);
        }

        .payment-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--radius);
            padding: 40px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255, 255, 255, 0.2);
            max-width: 600px;
            margin: 0 auto 30px;
        }

        .payment-container h2 {
            font-size: 28px;
            margin-bottom: 20px;
            color: var(--primary-dark);
        }

        .order-summary {
            background: rgba(76, 175, 80, 0.05);
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .order-summary p {
            margin: 8px 0;
            color: var(--dark);
        }

        .btn-pay {
            width: 100%;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            border: none;
            padding: 15px;
            border-radius: 10px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }

        .btn-pay:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .btn-pay:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(76, 175, 80, 0.3);
        }

        .error-message {
            background: rgba(244, 67, 54, 0.1);
            border-left: 4px solid var(--danger);
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            color: var(--danger);
            font-weight: 500;
        }

        /* New style for mouse movement instruction */
        .mouse-instruction {
            background: rgba(76, 175, 80, 0.05);
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 14px;
            text-align: center;
            border: 1px solid rgba(76, 175, 80, 0.2);
        }

        /* Phone verification styles */
        .phone-verification {
            background: rgba(255, 152, 0, 0.08);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            text-align: center;
            border: 2px solid rgba(255, 152, 0, 0.3);
        }

        .phone-verification p {
            margin-bottom: 10px;
            color: var(--dark);
        }

        .phone-verification input[type="text"] {
            width: 80%;
            padding: 12px 15px;
            border: 2px solid rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            font-size: 16px;
            text-align: center;
            margin: 10px 0;
        }

        .phone-verification input[type="text"]:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.1);
        }

        .phone-verification button {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }

        .phone-verification button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(76, 175, 80, 0.3);
        }

        .verified-badge {
            background: rgba(76, 175, 80, 0.1);
            border: 2px solid var(--primary);
            color: var(--primary-dark);
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 600;
        }

        .success-popup {
            display: <?php echo $payment_successful ? 'flex' : 'none'; ?>;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(5px);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s ease;
        }

        .popup-content {
            background: white;
            padding: 40px;
            border-radius: var(--radius);
            text-align: center;
            max-width: 400px;
            width: 90%;
            animation: slideUp 0.3s ease;
        }

        .popup-icon {
            font-size: 60px;
            margin-bottom: 20px;
        }

        .popup-content h2 {
            font-size: 24px;
            margin-bottom: 15px;
            color: var(--primary-dark);
        }

        .popup-content p {
            color: var(--gray);
            margin-bottom: 25px;
        }

        .popup-content button {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 30px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }

        .popup-content button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(76, 175, 80, 0.3);
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .main-footer {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--radius);
            margin-top: 30px;
            padding: 40px 30px 20px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: var(--shadow);
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }

        .footer-section h3 {
            color: var(--primary-dark);
            font-size: 18px;
            margin-bottom: 20px;
            font-weight: 600;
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
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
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
            font-size: 13px;
        }

        @media (max-width: 768px) {
            .payment-container {
                padding: 20px;
            }
            .footer-content {
                grid-template-columns: 1fr;
                text-align: center;
            }
            .footer-links a {
                justify-content: center;
            }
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
        <header class="header">
            <div class="logo">
                <h1>CATTLE REARING SYSTEM</h1>
                <p>Fresh Products, Direct from Farm</p>
            </div>
            <div class="user-profile">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($user_data['fullname'], 0, 1)); ?>
                </div>
                <div class="user-info">
                    <div class="user-name"><?php echo htmlspecialchars($user_data['fullname']); ?></div>
                    <div class="user-role">Buyer Account</div>
                    <button class="btn-logout" onclick="window.location.href='index.php'">
                        <span>🚪</span> Logout
                    </button>
                </div>
            </div>
        </header>

        <div class="payment-container">
            <h2>Complete Payment</h2>
            <div class="order-summary">
                <p><strong>Order #<?php echo $order_id; ?></strong></p>
                <p>Product: <?php echo htmlspecialchars($order['product_type']); ?></p>
                <p>Quantity: <?php echo $order['product_quantity']; ?> <?php echo (in_array($order['product_type'], ['Milk','Ghee']) ? 'L' : 'kg'); ?></p>
                <!-- FIXED: Display total_price instead of product_quantity -->
                <p>Total: RM <?php echo number_format($order['total_price'], 2); ?></p>
            </div>

            <?php if (!empty($error_message)): ?>
                <div class="error-message">⚠️ <?php echo $error_message; ?></div>
            <?php endif; ?>
            <?php if (!empty($mouse_error)): ?>
                <div class="error-message">⚠️ <?php echo $mouse_error; ?></div>
            <?php endif; ?>
            <?php if (!empty($phone_error)): ?>
                <div class="error-message">⚠️ <?php echo $phone_error; ?></div>
            <?php endif; ?>

            <?php if ($_SESSION['phone_verified']): ?>
                <!-- Phone verified: show payment button without TLMM -->
                <div class="verified-badge">
                    ✅ <strong>Phone number verified.</strong> You can now proceed with payment.
                </div>
                <form method="POST">
                    <input type="hidden" name="pay_with_toyyibpay" value="1">
                    <button type="submit" class="btn-pay">Pay with ToyyibPay</button>
                </form>

            <?php elseif ($show_phone_verification): ?>
                <!-- Show phone verification form -->
                <div class="phone-verification">
                    <p><strong>🔐 Security verification required</strong></p>
                    <p>TLMM verification failed multiple times. Please enter the phone number associated with this order to verify your identity.</p>
                    <form method="POST">
                        <input type="text" name="phone_number" placeholder="Enter phone number (e.g., 0123456789)" required>
                        <br>
                        <button type="submit" name="verify_phone">Verify Phone</button>
                    </form>
                    <p style="margin-top: 10px; font-size: 12px; color: var(--gray);">
                        The phone number used when placing this order.
                    </p>
                </div>

            <?php else: ?>
                <!-- Normal TLMM flow -->
                <div class="mouse-instruction">
                    🖱️ <strong>Security verification:</strong> Move your mouse naturally anywhere on this page for at least 2 seconds before paying.
                    <br><small>This proves you are a human.</small>
                    <br><small style="color: var(--danger);">Attempts remaining: <?php echo max(0, 2 - $_SESSION['tlmm_fail_count']); ?></small>
                </div>

                <form id="paymentForm" method="POST">
                    <input type="hidden" name="mouse_movement" id="mouse_movement" value="">
                    <input type="hidden" name="movement_nonce" id="movement_nonce" value="<?php echo $_SESSION['tlmm_nonce']; ?>">
                    <input type="hidden" name="movement_timestamp" id="movement_timestamp" value="">
                    <button type="submit" name="pay_with_toyyibpay" id="payButton" class="btn-pay">Pay with ToyyibPay</button>
                </form>
            <?php endif; ?>
        </div>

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

    <div id="successPopup" class="success-popup">
        <div class="popup-content">
            <div class="popup-icon">✅</div>
            <h2>Payment Successful!</h2>
            <p>Your order has been paid. We will start processing it right away.</p>
            <button onclick="window.location.href='product2.php'">Back to Orders</button>
        </div>
    </div>

    <script>
        // Mouse movement capture for Option P – only if not phone_verified and not showing phone verification
        <?php if (!$_SESSION['phone_verified'] && !$show_phone_verification): ?>
        (function() {
            let points = [];
            let lastTime = 0;
            let recording = true;
            const MIN_DURATION = 2000; // 2 seconds
            let startTime = Date.now();

            function recordMove(e) {
                if (!recording) return;
                const now = Date.now();
                const clientX = e.clientX;
                const clientY = e.clientY;
                // Sample at most every 30ms to avoid too many points
                if (now - lastTime >= 30) {
                    points.push({ x: clientX, y: clientY, t: now - startTime });
                    lastTime = now;
                }
            }

            window.addEventListener('mousemove', recordMove);

            // Before form submit, prepare the data
            const form = document.getElementById('paymentForm');
            const movementInput = document.getElementById('mouse_movement');
            const timestampInput = document.getElementById('movement_timestamp');

            if (form) {
                form.addEventListener('submit', function(e) {
                    // Stop recording
                    recording = false;
                    // Ensure at least 2 seconds of movement
                    const duration = Date.now() - startTime;
                    if (duration < MIN_DURATION && points.length < 5) {
                        alert('Please move your mouse on the page for at least 2 seconds before paying.');
                        e.preventDefault();
                        return false;
                    }
                    // If no points, alert
                    if (points.length === 0) {
                        alert('No mouse movement detected. Please move your mouse and try again.');
                        e.preventDefault();
                        return false;
                    }
                    // Set the movement data as JSON
                    movementInput.value = JSON.stringify(points);
                    timestampInput.value = Math.floor(Date.now() / 1000); // current timestamp in seconds
                    // Continue submission
                    return true;
                });
            }
        })();
        <?php endif; ?>
    </script>
    <script>
        setTimeout(function() {
            var popup = document.getElementById('successPopup');
            if (popup && popup.style.display === 'flex') {
                popup.style.display = 'none';
                window.location.href = 'product2.php';
            }
        }, 5000);
    </script>
</body>
</html>