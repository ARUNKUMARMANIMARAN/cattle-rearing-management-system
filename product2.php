<?php
session_start();

// ===== PREVENT CACHING =====
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Thu, 01 Jan 1970 00:00:00 GMT");
header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT");

// Check if user is logged in (any user type can place an order)
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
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

// Get logged-in user data
$user_id = $_SESSION['user_id'];
$user_query = "SELECT fullname, email, username, address FROM users WHERE id = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user_data = $user_result->fetch_assoc();
$stmt->close();

// Define dropdown options (must match ENUM values exactly) - UPDATED BREED LIST
$breed_options = [
    'Kedah - Kelantan (KKK)',
    'Mafriwal',
    'Local Indian Diary (LID)',
    'Brakmas',
    'Charoke',
    'Bali Cattle',
    'Selembu'
];

$product_options = [
    'Milk',
    'Ghee',
    'Cheese',
    'Bone meat',
    'Boneless meat'
];

// ===== PRICING: Define price per unit (RM per kg or per liter) =====
$product_prices = [
    'Milk'       => 8.00,   // RM per liter
    'Ghee'       => 25.00,  // RM per kg
    'Cheese'     => 30.00,  // RM per kg
    'Bone meat'  => 15.00,  // RM per kg
    'Boneless meat' => 25.00 // RM per kg
];

// NEW: Price per kg for cattle
$cattle_price_per_kg = 12.00; // RM per kg

// NEW: Cattle weight range options (value = average weight in kg)
$cattle_weight_options = [
    '100-200 kg' => 150,
    '200-300 kg' => 250,
    '300-400 kg' => 350,
    '400-500 kg' => 450,
    '500-600 kg' => 550,
    '600+ kg'    => 650
];

// Handle form submission (Add / Update / Delete / Pay)
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        // --- ADD NEW ORDER ---
        if ($_POST['action'] === 'add') {
            // Get form data
            $fullname = $conn->real_escape_string(trim($_POST['fullname']));
            $address = $conn->real_escape_string(trim($_POST['address']));
            $age = intval($_POST['age']);
            $phone = $conn->real_escape_string(trim($_POST['phone']));
            $breed_type = $conn->real_escape_string($_POST['breed_type']);
            $cattle_quantity = intval($_POST['cattle_quantity']);
            
            // NEW: Get selected cattle weight (average kg)
            $cattle_weight_label = $_POST['cattle_weight'];
            $cattle_weight_kg = isset($cattle_weight_options[$cattle_weight_label]) ? $cattle_weight_options[$cattle_weight_label] : 0;
            
            // --- NEW: Check if product is included ---
            $include_product = isset($_POST['include_product']) ? $_POST['include_product'] : 'no';
            if ($include_product === 'yes') {
                $product_type = $conn->real_escape_string($_POST['product_type']);
                $product_quantity = floatval($_POST['product_quantity']);
            } else {
                // If no product, set defaults (product type to first option, quantity 0)
                $product_type = 'Milk'; // first product option
                $product_quantity = 0.0;
            }
            
            // PRICING: New formula includes cattle weight
            $unit_price = isset($product_prices[$product_type]) ? $product_prices[$product_type] : 0;
            $total_price = ($cattle_quantity * $cattle_weight_kg * $cattle_price_per_kg) + ($product_quantity * $unit_price);
            
            // Validate
            $errors = [];
            if ($age <= 0 || $age > 120) $errors[] = "Please enter a valid age (1-120).";
            if (!preg_match('/^[0-9+\-\s()]+$/', $phone)) $errors[] = "Please enter a valid phone number.";
            if ($cattle_quantity <= 0) $errors[] = "Cattle quantity must be at least 1.";
            if ($cattle_weight_kg <= 0) $errors[] = "Please select a valid cattle weight range.";
            if ($include_product === 'yes') {
                if ($product_quantity <= 0) $errors[] = "Product quantity must be greater than 0.";
                if ($unit_price == 0) $errors[] = "Invalid product selected.";
            }
            
            if (empty($errors)) {
                $sql = "INSERT INTO product_orders (user_id, fullname, address, age, phone, breed_type, cattle_quantity, cattle_weight_kg, product_type, product_quantity, total_price, payment_status, order_date) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'unpaid', NOW())";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ississidsdd", $user_id, $fullname, $address, $age, $phone, $breed_type, $cattle_quantity, $cattle_weight_kg, $product_type, $product_quantity, $total_price);
                
                if ($stmt->execute()) {
                    // Get the inserted order ID
                    $new_order_id = $stmt->insert_id;
                    
                    // Insert tracking record with status 'unpaid'
                    $track_sql = "INSERT INTO order_tracking (order_id, status, notes) VALUES (?, 'unpaid', 'Order placed')";
                    $track_stmt = $conn->prepare($track_sql);
                    $track_stmt->bind_param("i", $new_order_id);
                    $track_stmt->execute();
                    $track_stmt->close();
                    
                    $message = "Order placed successfully! Total: RM " . number_format($total_price, 2);
                    $message_type = "success";
                } else {
                    $message = "Database error: " . $conn->error;
                    $message_type = "error";
                }
                $stmt->close();
            } else {
                $message = implode("<br>", $errors);
                $message_type = "error";
            }
        }
        
        // --- UPDATE ORDER ---
        elseif ($_POST['action'] === 'update') {
            $order_id = intval($_POST['order_id_edit']);
            $fullname = $conn->real_escape_string(trim($_POST['fullname']));
            $address = $conn->real_escape_string(trim($_POST['address']));
            $age = intval($_POST['age']);
            $phone = $conn->real_escape_string(trim($_POST['phone']));
            $breed_type = $conn->real_escape_string($_POST['breed_type']);
            $cattle_quantity = intval($_POST['cattle_quantity']);
            
            // NEW: Get selected cattle weight (average kg)
            $cattle_weight_label = $_POST['cattle_weight'];
            $cattle_weight_kg = isset($cattle_weight_options[$cattle_weight_label]) ? $cattle_weight_options[$cattle_weight_label] : 0;
            
            // --- FIXED: Use 'edit_include_product' instead of 'include_product' ---
            $include_product = isset($_POST['edit_include_product']) ? $_POST['edit_include_product'] : 'no';
            if ($include_product === 'yes') {
                $product_type = $conn->real_escape_string($_POST['product_type']);
                $product_quantity = floatval($_POST['product_quantity']);
            } else {
                // If no product, set defaults (product type to first option, quantity 0)
                $product_type = 'Milk';
                $product_quantity = 0.0;
            }
            
            // Recalculate total price
            $unit_price = isset($product_prices[$product_type]) ? $product_prices[$product_type] : 0;
            $total_price = ($cattle_quantity * $cattle_weight_kg * $cattle_price_per_kg) + ($product_quantity * $unit_price);
            
            // Validate ownership
            $check_sql = "SELECT user_id FROM product_orders WHERE id = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("i", $order_id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            if ($check_result->num_rows > 0) {
                $order_owner = $check_result->fetch_assoc();
                if ($order_owner['user_id'] != $user_id) {
                    $message = "You are not authorized to edit this order.";
                    $message_type = "error";
                } else {
                    $sql = "UPDATE product_orders SET 
                            fullname = ?, address = ?, age = ?, phone = ?, breed_type = ?, 
                            cattle_quantity = ?, cattle_weight_kg = ?, product_type = ?, product_quantity = ?, total_price = ? 
                            WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ssissidsddi", $fullname, $address, $age, $phone, $breed_type, $cattle_quantity, $cattle_weight_kg, $product_type, $product_quantity, $total_price, $order_id);
                    
                    if ($stmt->execute()) {
                        $message = "Order updated successfully! New total: RM " . number_format($total_price, 2);
                        $message_type = "success";
                    } else {
                        $message = "Update failed: " . $conn->error;
                        $message_type = "error";
                    }
                    $stmt->close();
                }
            }
            $check_stmt->close();
        }
        
        // --- DELETE ORDER ---
        elseif ($_POST['action'] === 'delete') {
            $order_id = intval($_POST['id']);
            
            // Verify ownership
            $check_sql = "SELECT user_id FROM product_orders WHERE id = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("i", $order_id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            if ($check_result->num_rows > 0) {
                $order_owner = $check_result->fetch_assoc();
                if ($order_owner['user_id'] != $user_id) {
                    $message = "You are not authorized to delete this order.";
                    $message_type = "error";
                } else {
                    $sql = "DELETE FROM product_orders WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $order_id);
                    if ($stmt->execute()) {
                        $message = "Order deleted successfully!";
                        $message_type = "success";
                    } else {
                        $message = "Delete failed: " . $conn->error;
                        $message_type = "error";
                    }
                    $stmt->close();
                }
            }
            $check_stmt->close();
        }
        
        // --- PAY FOR ORDER ---
        elseif ($_POST['action'] === 'pay') {
            $order_id = intval($_POST['id']);
            
            // Verify ownership
            $check_sql = "SELECT user_id, total_price FROM product_orders WHERE id = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("i", $order_id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            if ($check_result->num_rows > 0) {
                $order_owner = $check_result->fetch_assoc();
                if ($order_owner['user_id'] != $user_id) {
                    $message = "You are not authorized to pay for this order.";
                    $message_type = "error";
                } else {
                    // Update payment status to 'pending'
                    $update_sql = "UPDATE product_orders SET payment_status = 'pending' WHERE id = ?";
                    $update_stmt = $conn->prepare($update_sql);
                    $update_stmt->bind_param("i", $order_id);
                    $update_stmt->execute();
                    $update_stmt->close();
                    
                    // Redirect to payment page with order ID
                    header("Location: payment.php?order_id=" . $order_id);
                    exit();
                }
            }
            $check_stmt->close();
        }
    }
}

// --- MODIFIED: Fetch only orders that are NOT completed (exclude those with a 'completed' tracking record)
$sql = "SELECT o.* 
        FROM product_orders o 
        WHERE o.user_id = ? 
        AND NOT EXISTS (SELECT 1 FROM order_tracking t WHERE t.order_id = o.id AND t.status = 'completed')
        ORDER BY o.order_date DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$orders_result = $stmt->get_result();
$orders = [];
while ($row = $orders_result->fetch_assoc()) {
    $orders[$row['id']] = $row;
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
    <title>Place Order - Cattle Rearing System</title>
    <style>
        /* ===== REUSE STYLES FROM INVENTORY PAGE ===== */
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

        /* Header - UPDATED to match performance.php */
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

        /* ===== USER PROFILE – from performance.php ===== */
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
            text-transform: uppercase; /* matches the reference image */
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

        /* ===== REST OF STYLES (unchanged) ===== */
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

        .order-section, .orders-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 30px;
            animation: fadeIn 0.8s ease-out 0.3s both;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
            font-size: 14px;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid rgba(0, 0, 0, 0.1);
            border-radius: 10px;
            font-size: 14px;
            transition: var(--transition);
            background: rgba(0, 0, 0, 0.02);
        }

        .form-control:focus {
            border-color: var(--primary);
            background: white;
            outline: none;
            box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.1);
        }

        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            justify-content: flex-end;
        }

        .btn-cancel, .btn-secondary {
            background: rgba(0, 0, 0, 0.05);
            color: var(--dark);
            border: none;
            padding: 15px 30px;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }

        .btn-cancel:hover, .btn-secondary:hover {
            background: rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }

        .btn-submit, .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }

        .btn-submit:hover, .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(76, 175, 80, 0.3);
        }

        .orders-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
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
            position: relative;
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

        .order-total {
            background: rgba(76, 175, 80, 0.1);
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
            font-size: 20px;
            font-weight: 700;
            color: var(--primary);
        }

        .order-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            padding-top: 15px;
            border-top: 1px solid rgba(0, 0, 0, 0.05);
        }

        .action-btn {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            transition: var(--transition);
        }

        .edit-btn {
            background: rgba(33, 150, 243, 0.1);
            color: var(--secondary);
        }

        .edit-btn:hover {
            background: var(--secondary);
            color: white;
            transform: rotate(15deg);
        }

        .delete-btn {
            background: rgba(244, 67, 54, 0.1);
            color: var(--danger);
        }

        .delete-btn:hover {
            background: var(--danger);
            color: white;
            transform: rotate(15deg);
        }

        .pay-btn {
            background: rgba(76, 175, 80, 0.1);
            color: var(--primary);
        }

        .pay-btn:hover {
            background: var(--primary);
            color: white;
            transform: scale(1.05);
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s ease;
        }

        .modal-content {
            background: white;
            border-radius: var(--radius);
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            animation: slideUp 0.3s ease;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-header {
            padding: 20px 30px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            border-radius: var(--radius) var(--radius) 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-title {
            font-size: 20px;
            font-weight: 600;
        }

        .close-btn {
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }

        .close-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: rotate(90deg);
        }

        .modal-body {
            padding: 30px;
        }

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

        .unit-hint {
            font-size: 12px;
            color: var(--gray);
            margin-left: 8px;
            font-style: italic;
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
            .form-grid {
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

        .double-row {
            grid-column: span 2;
            display: flex;
            gap: 25px;
        }
        .double-row .form-group {
            flex: 1;
            margin-bottom: 0;
        }
        @media (max-width: 768px) {
            .double-row {
                flex-direction: column;
                gap: 20px;
            }
        }

        .radio-group-inline {
            display: flex;
            gap: 20px;
            align-items: center;
            margin-top: 5px;
        }
        .radio-group-inline label {
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: 500;
            color: var(--dark);
            cursor: pointer;
        }
        .radio-group-inline input[type="radio"] {
            width: 18px;
            height: 18px;
            accent-color: var(--primary);
        }

        #productSection {
            display: none;
        }
        #productSection.visible {
            display: block;
        }
    </style>
    <script>
        // ===== JAVASCRIPT TO PREVENT BACK BUTTON =====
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

        // ===== EXISTING FUNCTIONS (unchanged) =====
        function updateProductQuantityUnit() {
            const productType = document.getElementById('product_type').value;
            const quantityLabel = document.getElementById('product_quantity_label');
            const quantityHint = document.getElementById('product_quantity_hint');
            
            if (productType === 'Milk' || productType === 'Ghee') {
                quantityLabel.innerHTML = 'Product Quantity (Liters) *';
                quantityHint.innerHTML = '(in liters)';
            } else {
                quantityLabel.innerHTML = 'Product Quantity (kg) *';
                quantityHint.innerHTML = '(in kilograms)';
            }
        }
        
        function toggleProductSection() {
            const radios = document.getElementsByName('include_product');
            let show = false;
            for (const radio of radios) {
                if (radio.checked && radio.value === 'yes') {
                    show = true;
                    break;
                }
            }
            const productSection = document.getElementById('productSection');
            if (show) {
                productSection.classList.add('visible');
                productSection.style.display = 'block';
                document.getElementById('product_type').setAttribute('required', 'required');
                document.getElementById('product_quantity').setAttribute('required', 'required');
            } else {
                productSection.classList.remove('visible');
                productSection.style.display = 'none';
                document.getElementById('product_type').removeAttribute('required');
                document.getElementById('product_quantity').removeAttribute('required');
            }
        }

        function openEditModal(id) {
            const order = orderData[id];
            if (!order) return;
            
            document.getElementById('modalOrderId').value = order.id;
            document.getElementById('modal_fullname').value = order.fullname;
            document.getElementById('modal_address').value = order.address;
            document.getElementById('modal_age').value = order.age;
            document.getElementById('modal_phone').value = order.phone;
            document.getElementById('modal_breed_type').value = order.breed_type;
            document.getElementById('modal_cattle_quantity').value = order.cattle_quantity;
            
            const weightKg = order.cattle_weight_kg;
            let weightLabel = '';
            const weightOptions = <?php echo json_encode($cattle_weight_options); ?>;
            for (const [label, avgKg] of Object.entries(weightOptions)) {
                if (avgKg == weightKg) {
                    weightLabel = label;
                    break;
                }
            }
            if (weightLabel) {
                document.getElementById('modal_cattle_weight').value = weightLabel;
            }
            
            document.getElementById('modal_product_type').value = order.product_type;
            document.getElementById('modal_product_quantity').value = order.product_quantity;
            
            const includeYes = document.getElementById('edit_include_yes');
            const includeNo = document.getElementById('edit_include_no');
            if (order.product_quantity > 0) {
                includeYes.checked = true;
            } else {
                includeNo.checked = true;
            }
            toggleEditProductSection();
            updateModalUnitLabel();
            document.getElementById('orderModal').style.display = 'flex';
        }

        function toggleEditProductSection() {
            const radios = document.getElementsByName('edit_include_product');
            let show = false;
            for (const radio of radios) {
                if (radio.checked && radio.value === 'yes') {
                    show = true;
                    break;
                }
            }
            const productSection = document.getElementById('editProductSection');
            if (show) {
                productSection.style.display = 'block';
                document.getElementById('modal_product_type').setAttribute('required', 'required');
                document.getElementById('modal_product_quantity').setAttribute('required', 'required');
            } else {
                productSection.style.display = 'none';
                document.getElementById('modal_product_type').removeAttribute('required');
                document.getElementById('modal_product_quantity').removeAttribute('required');
            }
        }
        
        function updateModalUnitLabel() {
            const productType = document.getElementById('modal_product_type').value;
            const label = document.getElementById('modal_product_quantity_label');
            const hint = document.getElementById('modal_product_quantity_hint');
            
            if (productType === 'Milk' || productType === 'Ghee') {
                label.innerHTML = 'Product Quantity (Liters) *';
                hint.innerHTML = '(in liters)';
            } else {
                label.innerHTML = 'Product Quantity (kg) *';
                hint.innerHTML = '(in kilograms)';
            }
        }
        
        function closeModal() {
            document.getElementById('orderModal').style.display = 'none';
        }
        
        function confirmDelete() {
            return confirm('Are you sure you want to delete this order? This action cannot be undone.');
        }
        
        function confirmPay(orderId) {
            return confirm('Proceed to payment for this order? You will be redirected to the payment page.');
        }
        
        const orderData = <?php echo json_encode($orders); ?>;
        
        setTimeout(() => {
            const notification = document.querySelector('.message-notification');
            if (notification) {
                notification.style.animation = 'slideInRight 0.3s ease reverse';
                setTimeout(() => notification.remove(), 300);
            }
        }, 5000);
        
        window.onclick = function(event) {
            const modal = document.getElementById('orderModal');
            if (event.target === modal) closeModal();
        }
        
        document.getElementById('cattleForm')?.addEventListener('submit', function(e) {
            const productQuantity = parseFloat(document.getElementById('product_quantity').value);
            const cattleQuantity = parseInt(document.getElementById('cattle_quantity').value);
            const cattleWeight = document.getElementById('cattle_weight').value;
            if (cattleQuantity <= 0) {
                alert('Cattle quantity must be at least 1');
                e.preventDefault();
                return false;
            }
            if (!cattleWeight) {
                alert('Please select a cattle weight range');
                e.preventDefault();
                return false;
            }
            const includeProduct = document.querySelector('input[name="include_product"]:checked');
            if (includeProduct && includeProduct.value === 'yes') {
                if (productQuantity <= 0) {
                    alert('Product quantity must be greater than 0');
                    e.preventDefault();
                    return false;
                }
            }
            return true;
        });

        document.querySelector('#orderModal form')?.addEventListener('submit', function(e) {
            const productQuantity = parseFloat(document.getElementById('modal_product_quantity').value);
            const cattleQuantity = parseInt(document.getElementById('modal_cattle_quantity').value);
            const cattleWeight = document.getElementById('modal_cattle_weight').value;
            if (cattleQuantity <= 0) {
                alert('Cattle quantity must be at least 1');
                e.preventDefault();
                return false;
            }
            if (!cattleWeight) {
                alert('Please select a cattle weight range');
                e.preventDefault();
                return false;
            }
            const includeProduct = document.querySelector('input[name="edit_include_product"]:checked');
            if (includeProduct && includeProduct.value === 'yes') {
                if (productQuantity <= 0) {
                    alert('Product quantity must be greater than 0');
                    e.preventDefault();
                    return false;
                }
                const prodType = document.getElementById('modal_product_type').value;
                if (!prodType) {
                    alert('Please select a product type.');
                    e.preventDefault();
                    return false;
                }
            }
            return true;
        });
    </script>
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
        <?php echo ($message_type === 'success' ? '✅' : '❌') . ' ' . $message; ?>
    </div>
    <?php endif; ?>

    <div class="main-container">
        <!-- Header - UPDATED to match performance.php layout -->
        <header class="header">
            <div class="logo">
                <h1>CATTLE RARING SYSTEM</h1>
                <p>Fresh Products, Direct from Farm</p>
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
            <a href="review.php" class="nav-item">
                <div class="nav-icon">⭐</div>
                <div class="nav-text">
                    <h3>Review & Rating</h3>
                    <p>Rate products & share feedback</p>
                </div>
            </a>
            <a href="products.php" class="nav-item active">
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

        <!-- Add Order Form -->
        <section class="order-section">
            <h2 style="font-size: 24px; margin-bottom: 20px;">📋 Place New Order</h2>
            <form id="cattleForm" method="POST" action="">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="order_id_edit" id="order_id_edit">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Full Name *</label>
                        <input type="text" id="fullname" name="fullname" class="form-control" required 
                               value="<?php echo htmlspecialchars($user_data['fullname']); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Address *</label>
                        <input type="text" id="address" name="address" class="form-control" required 
                               value="<?php echo htmlspecialchars($user_data['address']); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Age *</label>
                        <input type="number" id="age" name="age" class="form-control" required min="1" max="120">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phone Number *</label>
                        <input type="tel" id="phone" name="phone" class="form-control" required 
                               placeholder="e.g., 012-3456789">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Cattle Breed *</label>
                        <select id="breed_type" name="breed_type" class="form-control" required>
                            <option value="">Select Breed</option>
                            <?php foreach ($breed_options as $opt): ?>
                                <option value="<?php echo htmlspecialchars($opt); ?>"><?php echo htmlspecialchars($opt); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Cattle Quantity *</label>
                        <input type="number" id="cattle_quantity" name="cattle_quantity" class="form-control" required min="1">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Cattle Weight (kg) *</label>
                        <select id="cattle_weight" name="cattle_weight" class="form-control" required>
                            <option value="">Select Weight Range</option>
                            <?php foreach ($cattle_weight_options as $label => $avgKg): ?>
                                <option value="<?php echo htmlspecialchars($label); ?>"><?php echo htmlspecialchars($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="unit-hint">(average weight of each cattle)</span>
                    </div>

                    <div class="form-group" style="grid-column: span 2;">
                        <label class="form-label">Do you want to include a product?</label>
                        <div class="radio-group-inline">
                            <label>
                                <input type="radio" name="include_product" value="yes" onchange="toggleProductSection()"> Yes
                            </label>
                            <label>
                                <input type="radio" name="include_product" value="no" checked onchange="toggleProductSection()"> No
                            </label>
                        </div>
                    </div>

                    <div id="productSection" style="grid-column: span 2; display: none;">
                        <div class="double-row" style="grid-column: span 2; display: flex; gap: 25px;">
                            <div class="form-group">
                                <label class="form-label">Product Type *</label>
                                <select id="product_type" name="product_type" class="form-control" onchange="updateProductQuantityUnit()">
                                    <option value="">Select Product</option>
                                    <?php foreach ($product_options as $opt): ?>
                                        <option value="<?php echo htmlspecialchars($opt); ?>"><?php echo htmlspecialchars($opt); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label" id="product_quantity_label">Product Quantity (kg) *</label>
                                <input type="number" id="product_quantity" name="product_quantity" class="form-control" step="0.1" min="0.1">
                                <span class="unit-hint" id="product_quantity_hint">(in kilograms)</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn-cancel" onclick="window.location.href='dashboard.php'">Cancel</button>
                    <button type="submit" name="submit_order" class="btn-submit">Save Order</button>
                </div>
            </form>
        </section>

        <!-- My Orders Section -->
        <section class="orders-section">
            <h2 style="font-size: 24px; margin-bottom: 20px;">📦 My Orders</h2>
            <?php if (count($orders) > 0): ?>
                <div class="orders-grid">
                    <?php foreach ($orders as $order): ?>
                    <div class="order-card" id="order-<?php echo $order['id']; ?>">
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
                                <div class="detail-item">
                                    <span class="detail-label">Cattle Weight</span>
                                    <span class="detail-value"><?php echo $order['cattle_weight_kg']; ?> kg (avg)</span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Name</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($order['fullname']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Phone</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($order['phone']); ?></span>
                                </div>
                            </div>
                            <div class="order-total">
                                <div class="total-label">Total Price</div>
                                <div class="total-value">RM <?php echo number_format($order['total_price'], 2); ?></div>
                            </div>
                            <div class="order-actions">
                                <button class="action-btn edit-btn" onclick="openEditModal(<?php echo $order['id']; ?>)">✏️</button>
                                <form method="POST" style="display: inline;" onsubmit="return confirmDelete()">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $order['id']; ?>">
                                    <button type="submit" class="action-btn delete-btn">🗑️</button>
                                </form>
                                <form method="POST" style="display: inline;" onsubmit="return confirmPay(<?php echo $order['id']; ?>)">
                                    <input type="hidden" name="action" value="pay">
                                    <input type="hidden" name="id" value="<?php echo $order['id']; ?>">
                                    <button type="submit" class="action-btn pay-btn">💳</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 40px;">
                    <div style="font-size: 48px; margin-bottom: 15px;">📭</div>
                    <h3 style="color: var(--gray);">No orders yet</h3>
                    <p style="color: var(--gray);">Use the form above to place your first order.</p>
                </div>
            <?php endif; ?>
        </section>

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

    <!-- Edit Order Modal -->
    <div id="orderModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="modalTitle">Edit Order</h2>
                <button class="close-btn" onclick="closeModal()">×</button>
            </div>
            <form method="POST" class="modal-body">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="order_id_edit" id="modalOrderId">
                
                <div class="form-group">
                    <label class="form-label">Full Name *</label>
                    <input type="text" id="modal_fullname" name="fullname" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Address *</label>
                    <input type="text" id="modal_address" name="address" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Age *</label>
                    <input type="number" id="modal_age" name="age" class="form-control" required min="1" max="120">
                </div>
                <div class="form-group">
                    <label class="form-label">Phone Number *</label>
                    <input type="tel" id="modal_phone" name="phone" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Cattle Breed *</label>
                    <select id="modal_breed_type" name="breed_type" class="form-control" required>
                        <option value="">Select Breed</option>
                        <?php foreach ($breed_options as $opt): ?>
                            <option value="<?php echo htmlspecialchars($opt); ?>"><?php echo htmlspecialchars($opt); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Cattle Quantity *</label>
                    <input type="number" id="modal_cattle_quantity" name="cattle_quantity" class="form-control" required min="1">
                </div>
                <div class="form-group">
                    <label class="form-label">Cattle Weight (kg) *</label>
                    <select id="modal_cattle_weight" name="cattle_weight" class="form-control" required>
                        <option value="">Select Weight Range</option>
                        <?php foreach ($cattle_weight_options as $label => $avgKg): ?>
                            <option value="<?php echo htmlspecialchars($label); ?>"><?php echo htmlspecialchars($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span class="unit-hint">(average weight of each cattle)</span>
                </div>

                <div class="form-group">
                    <label class="form-label">Include Product?</label>
                    <div class="radio-group-inline">
                        <label>
                            <input type="radio" name="edit_include_product" value="yes" id="edit_include_yes" onchange="toggleEditProductSection()"> Yes
                        </label>
                        <label>
                            <input type="radio" name="edit_include_product" value="no" id="edit_include_no" checked onchange="toggleEditProductSection()"> No
                        </label>
                    </div>
                </div>

                <div id="editProductSection" style="display: none;">
                    <div class="form-group">
                        <label class="form-label">Product Type *</label>
                        <select id="modal_product_type" name="product_type" class="form-control" onchange="updateModalUnitLabel()">
                            <option value="">Select Product</option>
                            <?php foreach ($product_options as $opt): ?>
                                <option value="<?php echo htmlspecialchars($opt); ?>"><?php echo htmlspecialchars($opt); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" id="modal_product_quantity_label">Product Quantity (kg) *</label>
                        <input type="number" id="modal_product_quantity" name="product_quantity" class="form-control" step="0.1" min="0.1">
                        <span class="unit-hint" id="modal_product_quantity_hint">(in kilograms)</span>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn-secondary" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn-primary">Update Order</button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>