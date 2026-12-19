<?php
session_start();

// ===== PREVENT CACHING =====
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Thu, 01 Jan 1970 00:00:00 GMT");
header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT");

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check login
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: index.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "PSM");
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user_id'];
$user = $conn->query("SELECT fullname, email, address FROM users WHERE id = $user_id")->fetch_assoc();

$message = '';
$message_type = '';

// Handle "Order Arrived" action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'order_arrived') {
    $order_id = (int)$_POST['order_id'];

    // Verify order belongs to user and is paid
    $check = $conn->prepare("SELECT id, product_type, product_quantity, total_price FROM product_orders WHERE id = ? AND user_id = ? AND payment_status = 'Paid'");
    $check->bind_param("ii", $order_id, $user_id);
    $check->execute();
    $order = $check->get_result()->fetch_assoc();

    if ($order) {
        // Check if already completed
        $comp_check = $conn->prepare("SELECT id FROM order_tracking WHERE order_id = ? AND status = 'completed'");
        $comp_check->bind_param("i", $order_id);
        $comp_check->execute();
        if ($comp_check->get_result()->num_rows == 0) {
            // Insert completed tracking record
            $insert = $conn->prepare("INSERT INTO order_tracking (order_id, status, notes) VALUES (?, 'completed', 'Buyer confirmed arrival')");
            $insert->bind_param("i", $order_id);
            if ($insert->execute()) {
                // ------------------ SEND WHATSAPP MESSAGE ------------------
                $phone_number = '60162787922'; // 016-278 7922 without leading zero, with country code (6 for Malaysia)
                $message_text = "Order #{$order_id} has been marked as arrived by the buyer.\n\n"
                              . "Product: {$order['product_type']}\n"
                              . "Quantity: {$order['product_quantity']}\n"
                              . "Total: RM " . number_format($order['total_price'], 2) . "\n\n"
                              . "Buyer: " . $user['fullname'] . " (" . $user['email'] . ")\n"
                              . "Delivery Address: " . $user['address'] . "\n\n"
                              . "Order completed at: " . date('Y-m-d H:i:s');
                
                // Encode message for URL
                $encoded_message = urlencode($message_text);
                // Redirect to WhatsApp with pre-filled message
                $whatsapp_url = "https://wa.me/{$phone_number}?text={$encoded_message}";
                
                // Instead of showing a message, redirect immediately to WhatsApp
                header("Location: " . $whatsapp_url);
                exit();
                // ---------------------------------------------------------
            } else {
                $message = "❌ Database error: " . $conn->error;
                $message_type = "error";
            }
            $insert->close();
        } else {
            $message = "⚠️ Order already marked as completed.";
            $message_type = "warning";
        }
        $comp_check->close();
    } else {
        $message = "❌ Invalid order or order not paid yet.";
        $message_type = "error";
    }
    $check->close();
}

// Fetch orders with latest tracking status
$sql = "SELECT o.*, 
        CASE 
            WHEN EXISTS (SELECT 1 FROM order_tracking WHERE order_id = o.id AND status = 'completed') THEN 'completed'
            ELSE (SELECT status FROM order_tracking WHERE order_id = o.id ORDER BY created_at DESC LIMIT 1)
        END as latest_status
        FROM product_orders o 
        WHERE o.user_id = $user_id 
        ORDER BY o.order_date DESC";

$orders = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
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
    <title>Order Tracking - Cattle Rearing System</title>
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

        /* Header - matching product2.php */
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

        /* Navigation */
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

        /* Order Tracking Section */
        .tracking-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 30px;
        }

        .orders-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 25px;
            margin-top: 20px;
        }

        .order-card {
            background: linear-gradient(135deg, #ffffff, #f9f9f9);
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            border: 1px solid rgba(76, 175, 80, 0.1);
            transition: var(--transition);
        }

        .order-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }

        .order-header {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .order-id {
            font-size: 14px;
            font-weight: 500;
            opacity: 0.9;
        }

        .order-date {
            font-size: 12px;
            opacity: 0.9;
        }

        .order-body {
            padding: 20px;
        }

        .order-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-bottom: 15px;
        }

        .detail-item {
            display: flex;
            flex-direction: column;
        }

        .detail-label {
            font-size: 11px;
            color: var(--gray);
            margin-bottom: 3px;
        }

        .detail-value {
            font-size: 14px;
            font-weight: 600;
            color: var(--dark);
        }

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-align: center;
            margin-top: 10px;
        }

        .status-red {
            background: rgba(244, 67, 54, 0.1);
            color: var(--danger);
            border: 1px solid rgba(244, 67, 54, 0.3);
        }

        .status-orange {
            background: rgba(255, 152, 0, 0.1);
            color: var(--accent);
            border: 1px solid rgba(255, 152, 0, 0.3);
        }

        .status-green {
            background: rgba(76, 175, 80, 0.1);
            color: var(--primary);
            border: 1px solid rgba(76, 175, 80, 0.3);
        }

        .order-total {
            background: rgba(76, 175, 80, 0.05);
            padding: 10px;
            border-radius: 8px;
            text-align: center;
            margin: 10px 0;
        }

        .order-total .total-label {
            font-size: 12px;
            color: var(--gray);
        }

        .order-total .total-value {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary);
        }

        .btn-arrived {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            width: 100%;
            margin-top: 15px;
        }

        .btn-arrived:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(76, 175, 80, 0.3);
        }

        .btn-disabled {
            background: rgba(0, 0, 0, 0.1);
            color: var(--gray);
            cursor: not-allowed;
            transform: none;
            text-align: center;
            padding: 10px;
            border-radius: 8px;
            margin-top: 15px;
        }

        .btn-disabled:hover {
            transform: none;
            box-shadow: none;
        }

        /* Message Notification */
        .message-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 25px;
            border-radius: var(--radius);
            color: white;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
            z-index: 2000;
            animation: slideInRight 0.3s ease;
            box-shadow: var(--shadow);
        }

        .message-success {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
        }

        .message-error {
            background: linear-gradient(135deg, var(--danger), #e53935);
        }

        .message-warning {
            background: linear-gradient(135deg, var(--accent), #FFB74D);
        }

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

        /* Footer */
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
            .orders-grid {
                grid-template-columns: 1fr;
            }
            .main-nav {
                flex-direction: column;
            }
            .footer-content {
                grid-template-columns: 1fr;
                text-align: center;
            }
            .footer-links a {
                justify-content: center;
            }
            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            .user-profile {
                width: 100%;
                justify-content: flex-start;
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

    <?php if ($message): ?>
    <div class="message-notification message-<?php echo $message_type; ?>">
        <?php echo ($message_type === 'success' ? '✅' : ($message_type === 'error' ? '❌' : '⚠️')) . ' ' . $message; ?>
    </div>
    <?php endif; ?>

    <div class="main-container">
        <!-- Header – updated to match product2.php -->
        <header class="header">
            <div class="logo">
                <h1>📦 ORDER TRACKING</h1>
                <p>Real-time updates on your orders</p>
            </div>
            <div class="user-profile">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($user['fullname'], 0, 1)); ?>
                </div>
                <div class="user-info">
                    <div class="user-name"><?php echo htmlspecialchars($user['fullname']); ?></div>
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
            <a href="order_tracking.php" class="nav-item active">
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
                    <p>Details of owners</p>
                </div>
            </a>
        </nav>

        <section class="tracking-section">
            <h2 style="font-size: 24px; margin-bottom: 20px;">📦 Order Tracking</h2>
            <p style="color: var(--gray); margin-bottom: 20px;">Track your orders from payment to delivery. Click "Order Arrived" when you receive your items.</p>

            <?php if (count($orders) > 0): ?>
                <div class="orders-grid">
                    <?php foreach ($orders as $order): 
                        $status = $order['latest_status'] ?? 'unpaid';
                        if ($status == 'unpaid') {
                            $status_class = 'status-red';
                            $status_text = 'Unpaid';
                            $show_arrived_button = false;
                        } elseif ($status == 'paid') {
                            $status_class = 'status-orange';
                            $status_text = 'Paid (Pending Delivery)';
                            $show_arrived_button = true;
                        } elseif ($status == 'completed') {
                            $status_class = 'status-green';
                            $status_text = 'Order Completed';
                            $show_arrived_button = false;
                        } else {
                            $status_class = 'status-red';
                            $status_text = 'Unpaid';
                            $show_arrived_button = false;
                        }
                    ?>
                    <div class="order-card">
                        <div class="order-header">
                            <span class="order-id">Order #<?php echo $order['id']; ?></span>
                            <span class="order-date"><?php echo date('d M Y, H:i', strtotime($order['order_date'])); ?></span>
                        </div>
                        <div class="order-body">
                            <div class="order-details">
                                <div class="detail-item">
                                    <span class="detail-label">Product</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($order['product_type']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Quantity</span>
                                    <span class="detail-value"><?php echo $order['product_quantity']; ?> 
                                        <?php echo (in_array($order['product_type'], ['Milk','Ghee']) ? 'L' : 'kg'); ?>
                                    </span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Cattle Breed</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($order['breed_type']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Cattle Qty</span>
                                    <span class="detail-value"><?php echo $order['cattle_quantity']; ?></span>
                                </div>
                                <?php if (!empty($order['cattle_weight_kg'])): ?>
                                <div class="detail-item">
                                    <span class="detail-label">Cattle Weight</span>
                                    <span class="detail-value"><?php echo $order['cattle_weight_kg']; ?> kg (avg)</span>
                                </div>
                                <?php endif; ?>
                                <div class="detail-item">
                                    <span class="detail-label">Delivery Address</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($order['address']); ?></span>
                                </div>
                            </div>
                            <div class="order-total">
                                <div class="total-label">Total Paid</div>
                                <div class="total-value">RM <?php echo number_format($order['total_price'], 2); ?></div>
                            </div>
                            <div class="status-badge <?php echo $status_class; ?>">
                                <?php echo $status_text; ?>
                            </div>
                            
                            <?php if ($show_arrived_button): ?>
                            <form method="POST" onsubmit="return confirm('Confirm that your order has arrived? This will notify the farm owner via WhatsApp.');">
                                <input type="hidden" name="action" value="order_arrived">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <button type="submit" class="btn-arrived">✅ Order Arrived</button>
                            </form>
                            <?php elseif ($status == 'completed'): ?>
                            <div class="btn-disabled">🎉 Order Completed</div>
                            <?php else: ?>
                            <div class="btn-disabled">⏳ Awaiting Payment</div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 40px;">
                    <div style="font-size: 48px; margin-bottom: 15px;">📭</div>
                    <h3 style="color: var(--gray);">No orders found</h3>
                    <p style="color: var(--gray);">Place an order from the Products page to start tracking.</p>
                    <a href="product2.php" class="btn-arrived" style="display: inline-block; margin-top: 20px; text-decoration: none; width: auto; padding: 10px 20px;">Browse Products</a>
                </div>
            <?php endif; ?>
        </section>

        <footer class="main-footer">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>About Tracking</h3>
                    <ul class="footer-links">
                        <li><a href="#"><span>📊</span> How Tracking Works</a></li>
                        <li><a href="#"><span>🎯</span> Real-time Updates</a></li>
                        <li><a href="#"><span>👥</span> Customer Support</a></li>
                        <li><a href="#"><span>🏆</span> Delivery Partners</a></li>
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
                        <li><a href="product2.php"><span>🛍️</span> Products</a></li>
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
                © 2025 Cattle Rearing System. All Rights Reserved. | Your Trust, Our Priority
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

        // Auto-hide message notification
        setTimeout(() => {
            const notification = document.querySelector('.message-notification');
            if (notification) {
                notification.style.animation = 'slideInRight 0.3s ease reverse';
                setTimeout(() => notification.remove(), 300);
            }
        }, 5000);
    </script>
</body>
</html>