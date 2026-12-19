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

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ===== AJAX CHECK FOR DUPLICATE CATTLE ID =====
if (isset($_GET['check_id']) && isset($_GET['cattle_id'])) {
    header('Content-Type: application/json');
    $cattle_id = $conn->real_escape_string($_GET['cattle_id']);
    $edit_id = isset($_GET['edit_id']) ? intval($_GET['edit_id']) : 0;
    $sql = "SELECT id FROM cattle_inventory WHERE cattle_id = '$cattle_id'";
    if ($edit_id > 0) {
        $sql .= " AND id != $edit_id";
    }
    $result = $conn->query($sql);
    echo json_encode(['exists' => $result->num_rows > 0]);
    exit;
}

// Define breed options (exactly as in database) - Updated to match the required list
$breed_options = [
    'Kedah - Kelantan (KKK)',
    'Mafriwal',
    'Local Indian Diary (LID)',
    'Brakmas',
    'Charoke',
    'Bali Cattle',
    'Selembu'
];

// Handle form submission
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add' || $_POST['action'] === 'update') {
            // Handle add/update
            $cattle_id = $conn->real_escape_string($_POST['cattle_id']);
            $color = $conn->real_escape_string($_POST['color']);
            $weight = floatval($_POST['weight']);
            $gender = $conn->real_escape_string($_POST['gender']);
            $breed_type = $conn->real_escape_string($_POST['breed_type']);
            $price = floatval($_POST['price']);
            
            // Handle image upload
            $image_path = '';
            if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
                $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                $max_size = 5 * 1024 * 1024; // 5MB
                
                if (in_array($_FILES['image']['type'], $allowed_types) && $_FILES['image']['size'] <= $max_size) {
                    $upload_dir = 'uploads/cattle/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                    $filename = 'cattle_' . time() . '_' . uniqid() . '.' . $file_extension;
                    $target_path = $upload_dir . $filename;
                    
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
                        $image_path = $target_path;
                    }
                }
            } elseif ($_POST['action'] === 'update' && isset($_POST['current_image'])) {
                $image_path = $_POST['current_image'];
            }
            
            if ($_POST['action'] === 'add') {
                // Check if cattle_id already exists (extra safety, but AJAX also handles)
                $check_sql = "SELECT id FROM cattle_inventory WHERE cattle_id = '$cattle_id'";
                $check_result = $conn->query($check_sql);
                if ($check_result->num_rows > 0) {
                    $message = "Cattle ID already exists! Please use a different ID.";
                    $message_type = "error";
                } else {
                    // Insert new cattle
                    $sql = "INSERT INTO cattle_inventory (cattle_id, color, weight, gender, breed_type, image, price) 
                            VALUES ('$cattle_id', '$color', $weight, '$gender', '$breed_type', '$image_path', $price)";
                    
                    if ($conn->query($sql) === TRUE) {
                        $message = "Cattle added successfully!";
                        $message_type = "success";
                    } else {
                        $message = "Error: " . $conn->error;
                        $message_type = "error";
                    }
                }
            } elseif ($_POST['action'] === 'update') {
                // Update existing cattle
                $id = intval($_POST['cattle_id_edit']);
                
                // Check if cattle_id exists for another record (extra safety)
                $check_sql = "SELECT id FROM cattle_inventory WHERE cattle_id = '$cattle_id' AND id != $id";
                $check_result = $conn->query($check_sql);
                if ($check_result->num_rows > 0) {
                    $message = "Cattle ID already exists for another record! Please use a different ID.";
                    $message_type = "error";
                } else {
                    $sql = "UPDATE cattle_inventory SET 
                            cattle_id = '$cattle_id',
                            color = '$color',
                            weight = $weight,
                            gender = '$gender',
                            breed_type = '$breed_type',
                            price = $price";
                    
                    if (!empty($image_path)) {
                        $sql .= ", image = '$image_path'";
                    }
                    
                    $sql .= " WHERE id = $id";
                    
                    if ($conn->query($sql) === TRUE) {
                        $message = "Cattle updated successfully!";
                        $message_type = "success";
                    } else {
                        $message = "Error: " . $conn->error;
                        $message_type = "error";
                    }
                }
            }
        } elseif ($_POST['action'] === 'delete') {
            // Handle delete
            $id = intval($_POST['id']);
            
            // Get image path to delete file
            $sql = "SELECT image FROM cattle_inventory WHERE id = $id";
            $result = $conn->query($sql);
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                if (!empty($row['image']) && file_exists($row['image'])) {
                    unlink($row['image']);
                }
            }
            
            $sql = "DELETE FROM cattle_inventory WHERE id = $id";
            if ($conn->query($sql) === TRUE) {
                $message = "Cattle deleted successfully!";
                $message_type = "success";
            } else {
                $message = "Error: " . $conn->error;
                $message_type = "error";
            }
        }
    }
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

// Get all cattle inventory
$search_query = "";
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_term = $conn->real_escape_string($_GET['search']);
    $search_query = "WHERE (breed_type LIKE '%$search_term%' OR gender LIKE '%$search_term%')";
}

$sql = "SELECT * FROM cattle_inventory $search_query ORDER BY created_at DESC";
$result = $conn->query($sql);

// Store all cattle data in an array for JavaScript access
$cattle_data = [];
while($row = $result->fetch_assoc()) {
    $cattle_data[$row['id']] = $row;
}

// Reset result pointer for display
$result->data_seek(0);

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
    <title>Inventory Management - Cattle Rearing System</title>
    <style>
        /* ===== REUSE STYLES FROM home1.php ===== */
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

        /* ===== INVENTORY SPECIFIC STYLES ===== */
        .inventory-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 30px;
            animation: fadeIn 0.8s ease-out 0.3s both;
        }

        .search-container {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .search-box {
            flex: 1;
            min-width: 300px;
            position: relative;
        }

        .search-input {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid rgba(76, 175, 80, 0.2);
            border-radius: var(--radius);
            font-size: 16px;
            background: rgba(255, 255, 255, 0.9);
            transition: var(--transition);
            outline: none;
        }

        .search-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.1);
        }

        .search-btn, .add-btn {
            padding: 15px 30px;
            border: none;
            border-radius: var(--radius);
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .search-btn {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            min-width: 120px;
        }

        .search-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(76, 175, 80, 0.3);
        }

        .add-btn {
            background: linear-gradient(135deg, var(--accent), #FFB74D);
            color: white;
            min-width: 60px;
        }

        .add-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(255, 152, 0, 0.3);
        }

        /* Inventory Grid */
        .inventory-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }

        .cattle-card {
            background: linear-gradient(135deg, #ffffff, #f9f9f9);
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            border: 1px solid rgba(76, 175, 80, 0.1);
            transition: var(--transition);
            position: relative;
        }

        .cattle-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
            border-color: rgba(76, 175, 80, 0.3);
        }

        .cattle-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-bottom: 2px solid rgba(76, 175, 80, 0.1);
        }

        .cattle-content {
            padding: 20px;
        }

        .cattle-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .cattle-id {
            font-size: 14px;
            color: var(--gray);
            font-weight: 500;
        }

        .cattle-actions {
            display: flex;
            gap: 10px;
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

        .cattle-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-bottom: 15px;
        }

        .detail-item {
            display: flex;
            flex-direction: column;
        }

        .detail-label {
            font-size: 12px;
            color: var(--gray);
            margin-bottom: 3px;
        }

        .detail-value {
            font-size: 14px;
            font-weight: 600;
            color: var(--dark);
        }

        .cattle-price {
            text-align: center;
            padding: 10px;
            background: linear-gradient(135deg, rgba(76, 175, 80, 0.1), rgba(139, 195, 74, 0.05));
            border-radius: 10px;
            margin-top: 15px;
        }

        .price-label {
            font-size: 12px;
            color: var(--gray);
        }

        .price-value {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary);
        }

        /* Modal Styles */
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
            max-width: 500px;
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

        .radio-group {
            display: flex;
            gap: 20px;
            margin-top: 10px;
        }

        .radio-label {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .radio-input {
            width: 18px;
            height: 18px;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid rgba(0, 0, 0, 0.1);
        }

        .btn-primary {
            flex: 1;
            padding: 15px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(76, 175, 80, 0.3);
        }

        .btn-secondary {
            flex: 1;
            padding: 15px;
            background: rgba(0, 0, 0, 0.05);
            color: var(--dark);
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }

        .btn-secondary:hover {
            background: rgba(0, 0, 0, 0.1);
        }

        .image-preview {
            width: 100%;
            height: 150px;
            border: 2px dashed rgba(0, 0, 0, 0.1);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
            overflow: hidden;
            background: rgba(0, 0, 0, 0.02);
        }

        .preview-image {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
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

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--gray);
        }

        .empty-icon {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .search-container {
                flex-direction: column;
            }
            
            .search-box {
                min-width: 100%;
            }
            
            .search-btn, .add-btn {
                width: 100%;
            }
            
            .inventory-grid {
                grid-template-columns: 1fr;
            }
            
            .cattle-details {
                grid-template-columns: 1fr;
            }
            
            .modal-content {
                width: 95%;
                margin: 20px;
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

        /* AJAX error message inside modal */
        .id-error {
            color: var(--danger);
            font-size: 13px;
            margin-top: 5px;
            display: none;
        }
        .id-error.show {
            display: block;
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

    <!-- Message Notification -->
    <?php if ($message): ?>
    <div class="message-notification message-<?php echo $message_type; ?>">
        <?php echo ($message_type === 'success' ? '✅' : '❌') . ' ' . $message; ?>
    </div>
    <?php endif; ?>

    <!-- Main Container -->
    <div class="main-container">
        <!-- Header – updated to match product2.php -->
        <header class="header">
            <div class="logo">
                <h1>📦 INVENTORY MANAGEMENT</h1>
                <p>Manage Cattle Inventory</p>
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

        <!-- Navigation -->
        <nav class="main-nav">
            <a href="home1.php" class="nav-item">
                <div class="nav-icon">🏠</div>
                <div class="nav-text">
                    <h3>Dashboard</h3>
                    <p>Overview of your farm operations</p>
                </div>
            </a>
            
            <a href="inventory.php" class="nav-item active">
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
            
            <a href="medicine_calculator.php" class="nav-item">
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

        <!-- Inventory Section -->
        <section class="inventory-section">
            <h2 style="font-size: 24px; color: var(--dark); margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                <span style="font-size: 32px;">🐮</span> Cattle Inventory Management
            </h2>
            
            <!-- Search and Add Section -->
            <form method="GET" action="" class="search-container">
                <div class="search-box">
                    <input type="text" 
                           name="search" 
                           class="search-input" 
                           placeholder="Search by breed type or gender (e.g., 'Kedah', 'Male', 'Female')"
                           value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                </div>
                <button type="submit" class="search-btn">
                    <span>🔍</span> Search
                </button>
                <button type="button" class="add-btn" onclick="openAddModal()">
                    <span>➕</span> Add Cattle
                </button>
            </form>

            <!-- Inventory Grid -->
            <div class="inventory-grid">
                <?php if ($result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                    <div class="cattle-card" id="cattle-<?php echo $row['id']; ?>">
                        <img src="<?php echo !empty($row['image']) ? htmlspecialchars($row['image']) : 'https://via.placeholder.com/300x200/4CAF50/ffffff?text=Cattle'; ?>" 
                             alt="Cattle Image" 
                             class="cattle-image"
                             onerror="this.src='https://via.placeholder.com/300x200/4CAF50/ffffff?text=Cattle'">
                        
                        <div class="cattle-content">
                            <div class="cattle-header">
                                <div>
                                    <h3 style="font-size: 18px; color: var(--dark); margin-bottom: 5px;"><?php echo htmlspecialchars($row['breed_type']); ?></h3>
                                    <div class="cattle-id">ID: <?php echo htmlspecialchars($row['cattle_id']); ?></div>
                                </div>
                                <div class="cattle-actions">
                                    <button class="action-btn edit-btn" onclick="openEditModal(<?php echo $row['id']; ?>)">
                                        ✏️
                                    </button>
                                    <form method="POST" style="display: inline;" onsubmit="return confirmDelete()">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                        <button type="submit" class="action-btn delete-btn">
                                            🗑️
                                        </button>
                                    </form>
                                </div>
                            </div>
                            
                            <div class="cattle-details">
                                <div class="detail-item">
                                    <span class="detail-label">Color</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($row['color']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Weight</span>
                                    <span class="detail-value"><?php echo $row['weight']; ?> kg</span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Gender</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($row['gender']); ?></span>
                                </div>
                                <!-- Quantity removed -->
                            </div>
                            
                            <div class="cattle-price">
                                <div class="price-label">Price per unit</div>
                                <div class="price-value">RM <?php echo number_format($row['price'], 2); ?></div>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="grid-column: 1 / -1; text-align: center; padding: 40px;">
                        <div style="font-size: 64px; margin-bottom: 20px;">🐮</div>
                        <h3 style="font-size: 20px; color: var(--gray); margin-bottom: 10px;">No Cattle Found</h3>
                        <p style="color: var(--gray);">Add your first cattle to get started!</p>
                        <button class="add-btn" onclick="openAddModal()" style="margin-top: 20px; padding: 12px 24px;">
                            <span>➕</span> Add Your First Cattle
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <!-- Add/Edit Modal -->
    <div id="cattleModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="modalTitle">Add New Cattle</h2>
                <button class="close-btn" onclick="closeModal()">×</button>
            </div>
            
            <form id="cattleForm" method="POST" enctype="multipart/form-data" class="modal-body">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="cattle_id_edit" id="cattleIdEdit">
                <input type="hidden" name="current_image" id="currentImage">
                
                <div class="form-group">
                    <label class="form-label" for="cattle_id">Cattle ID *</label>
                    <input type="text" id="cattle_id" name="cattle_id" class="form-control" required>
                    <div id="idError" class="id-error">⚠️ This Cattle ID already exists. Please use a different ID.</div>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="color">Color *</label>
                    <select id="color" name="color" class="form-control" required>
                        <option value="">Select Color</option>
                        <option value="Black">Black</option>
                        <option value="White">White</option>
                        <option value="Brown">Brown</option>
                        <option value="Red">Red</option>
                        <option value="Spotted">Spotted</option>
                        <option value="Mixed">Mixed</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="weight">Weight (kg) *</label>
                    <input type="number" id="weight" name="weight" class="form-control" step="0.1" min="0" required>
                </div>
                
                <!-- Quantity removed -->
                
                <div class="form-group">
                    <label class="form-label">Gender *</label>
                    <div class="radio-group">
                        <label class="radio-label">
                            <input type="radio" name="gender" value="Male" class="radio-input" required> Male
                        </label>
                        <label class="radio-label">
                            <input type="radio" name="gender" value="Female" class="radio-input"> Female
                        </label>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="breed_type">Breed Type *</label>
                    <select id="breed_type" name="breed_type" class="form-control" required>
                        <option value="">Select Breed Type</option>
                        <?php foreach ($breed_options as $opt): ?>
                            <option value="<?php echo htmlspecialchars($opt); ?>"><?php echo htmlspecialchars($opt); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="image">Cattle Image</label>
                    <div class="image-preview" id="imagePreview">
                        <span style="color: var(--gray);">No image selected</span>
                    </div>
                    <input type="file" id="image" name="image" class="form-control" accept="image/*" onchange="previewImage(event)">
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="price">Price (RM) *</label>
                    <input type="number" id="price" name="price" class="form-control" step="0.01" min="0" required>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn-secondary" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn-primary" id="submitBtn">Save Cattle</button>
                </div>
            </form>
        </div>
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
        // Store cattle data from PHP
        const cattleData = <?php echo json_encode($cattle_data); ?>;

        // Modal Functions
        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Add New Cattle';
            document.getElementById('formAction').value = 'add';
            document.getElementById('cattleForm').reset();
            document.getElementById('imagePreview').innerHTML = '<span style="color: var(--gray);">No image selected</span>';
            document.getElementById('currentImage').value = '';
            document.getElementById('submitBtn').textContent = 'Save Cattle';
            document.getElementById('cattleModal').style.display = 'flex';
            // Clear any previous error
            document.getElementById('idError').classList.remove('show');
        }

        function openEditModal(id) {
            const cattle = cattleData[id];
            if (!cattle) {
                alert('Cattle data not found');
                return;
            }

            document.getElementById('modalTitle').textContent = 'Edit Cattle';
            document.getElementById('formAction').value = 'update';
            document.getElementById('cattleIdEdit').value = cattle.id;
            
            // Fill form with data
            document.getElementById('cattle_id').value = cattle.cattle_id;
            document.getElementById('color').value = cattle.color;
            document.getElementById('weight').value = cattle.weight;
            // quantity removed
            
            // Set gender radio button
            document.querySelectorAll('input[name="gender"]').forEach(radio => {
                if (radio.value === cattle.gender) {
                    radio.checked = true;
                }
            });
            
            document.getElementById('breed_type').value = cattle.breed_type;
            document.getElementById('price').value = cattle.price;
            
            // Set image preview
            if (cattle.image) {
                document.getElementById('imagePreview').innerHTML = 
                    `<img src="${cattle.image}" alt="Preview" class="preview-image" 
                          onerror="this.src='https://via.placeholder.com/300x150/4CAF50/ffffff?text=Cattle'">`;
                document.getElementById('currentImage').value = cattle.image;
            } else {
                document.getElementById('imagePreview').innerHTML = 
                    '<span style="color: var(--gray);">No image selected</span>';
            }
            
            document.getElementById('submitBtn').textContent = 'Save Changes';
            document.getElementById('cattleModal').style.display = 'flex';
            // Clear any previous error
            document.getElementById('idError').classList.remove('show');
        }

        function closeModal() {
            document.getElementById('cattleModal').style.display = 'none';
        }

        // Image Preview
        function previewImage(event) {
            const input = event.target;
            const preview = document.getElementById('imagePreview');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" alt="Preview" class="preview-image">`;
                }
                
                reader.readAsDataURL(input.files[0]);
            } else {
                preview.innerHTML = '<span style="color: var(--gray);">No image selected</span>';
            }
        }

        // Confirm Delete
        function confirmDelete() {
            return confirm('Are you sure you want to delete this cattle? This action cannot be undone.');
        }

        // Auto-hide message notification
        setTimeout(() => {
            const notification = document.querySelector('.message-notification');
            if (notification) {
                notification.style.animation = 'slideInRight 0.3s ease reverse';
                setTimeout(() => notification.remove(), 300);
            }
        }, 5000);

        // Close modal on outside click
        window.onclick = function(event) {
            const modal = document.getElementById('cattleModal');
            if (event.target === modal) {
                closeModal();
            }
        }

        // ===== AJAX ID VALIDATION =====
        // Clear error when user types in cattle_id
        document.getElementById('cattle_id').addEventListener('input', function() {
            document.getElementById('idError').classList.remove('show');
        });

        // Intercept form submission to check ID via AJAX
        document.getElementById('cattleForm').addEventListener('submit', function(e) {
            // First, run basic validations (weight, price)
            const weight = document.getElementById('weight').value;
            const price = document.getElementById('price').value;
            if (weight <= 0) {
                alert('Weight must be greater than 0');
                e.preventDefault();
                return;
            }
            if (price <= 0) {
                alert('Price must be greater than 0');
                e.preventDefault();
                return;
            }

            // Then check duplicate ID via AJAX
            e.preventDefault(); // prevent normal submit
            const cattleId = document.getElementById('cattle_id').value.trim();
            const action = document.getElementById('formAction').value;
            const editId = document.getElementById('cattleIdEdit').value;

            // Build URL for check
            let url = 'inventory.php?check_id=1&cattle_id=' + encodeURIComponent(cattleId);
            if (action === 'update' && editId) {
                url += '&edit_id=' + editId;
            }

            fetch(url)
                .then(response => response.json())
                .then(data => {
                    if (data.exists) {
                        // Show error inside modal
                        document.getElementById('idError').classList.add('show');
                        // Keep modal open, do not submit
                    } else {
                        // ID is unique, submit the form
                        document.getElementById('cattleForm').submit();
                    }
                })
                .catch(err => {
                    console.error('AJAX error:', err);
                    // In case of network error, allow submission anyway (fallback)
                    document.getElementById('cattleForm').submit();
                });
        });
    </script>
</body>
</html>