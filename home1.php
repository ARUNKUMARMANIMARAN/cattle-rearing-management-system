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

// Get user data
$user_id = $_SESSION['user_id'];
$user_query = "SELECT fullname, email, username, address FROM users WHERE id = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user_data = $user_result->fetch_assoc();
$stmt->close();

// Get farm statistics (simulated)
$total_cattle = 48;
$healthy_cattle = 42;
$pending_orders = 12;
$monthly_revenue = 12580;
$milk_production = 240; // liters per day
$total_products = 8;
$low_stock_products = 3;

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
    <title>Owner Dashboard - Cattle Rearing System</title>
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

        /* ===== HERO SECTION ===== */
        .hero-section {
            background: linear-gradient(135deg, rgba(76, 175, 80, 0.9), rgba(139, 195, 74, 0.9));
            border-radius: var(--radius);
            padding: 50px;
            margin-bottom: 30px;
            color: white;
            position: relative;
            overflow: hidden;
            animation: fadeIn 0.8s ease-out 0.3s both;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M0,0 L100,0 L100,100 Z" fill="rgba(255,255,255,0.1)"/></svg>');
            background-size: cover;
        }

        .hero-content {
            position: relative;
            z-index: 1;
            max-width: 800px;
        }

        .hero-title {
            font-size: 42px;
            font-weight: 800;
            margin-bottom: 15px;
            line-height: 1.2;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .hero-subtitle {
            font-size: 18px;
            opacity: 0.9;
            margin-bottom: 25px;
            max-width: 600px;
        }

        .hero-stats {
            display: flex;
            gap: 25px;
            flex-wrap: wrap;
        }

        .hero-stat {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            padding: 15px 25px;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            min-width: 180px;
        }

        .hero-stat-value {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .hero-stat-label {
            font-size: 14px;
            opacity: 0.9;
        }

        /* ===== DASHBOARD GRID ===== */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .dashboard-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: var(--transition);
            animation: fadeInUp 0.6s ease-out var(--delay) both;
        }

        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .card-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .stat-item {
            text-align: center;
            padding: 20px;
            background: linear-gradient(135deg, rgba(76, 175, 80, 0.05), rgba(139, 195, 74, 0.02));
            border-radius: 12px;
            border: 1px solid rgba(76, 175, 80, 0.1);
            transition: var(--transition);
        }

        .stat-item:hover {
            transform: translateY(-3px);
            background: linear-gradient(135deg, rgba(76, 175, 80, 0.1), rgba(139, 195, 74, 0.05));
            border-color: rgba(76, 175, 80, 0.2);
        }

        .stat-value {
            font-size: 36px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 5px;
            line-height: 1;
        }

        .stat-label {
            font-size: 14px;
            color: var(--gray);
            font-weight: 500;
        }

        .stat-change {
            font-size: 12px;
            color: var(--primary);
            background: rgba(76, 175, 80, 0.1);
            padding: 3px 8px;
            border-radius: 20px;
            display: inline-block;
            margin-top: 8px;
        }

        /* Chart Container */
        .chart-container {
            height: 200px;
            background: linear-gradient(135deg, rgba(76, 175, 80, 0.05), rgba(139, 195, 74, 0.02));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gray);
            font-weight: 500;
            border: 2px dashed rgba(76, 175, 80, 0.2);
            margin-top: 20px;
        }

        /* Activities List */
        .activities-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .activity-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: rgba(76, 175, 80, 0.03);
            border-radius: 12px;
            border-left: 4px solid var(--primary);
            transition: var(--transition);
        }

        .activity-item:hover {
            background: rgba(76, 175, 80, 0.08);
            transform: translateX(5px);
        }

        .activity-icon {
            width: 40px;
            height: 40px;
            background: rgba(76, 175, 80, 0.1);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-size: 18px;
        }

        .activity-content h4 {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 3px;
            color: var(--dark);
        }

        .activity-content p {
            font-size: 12px;
            color: var(--gray);
        }

        /* ===== PRODUCTS SECTION ===== */
        .products-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 30px;
            animation: fadeIn 0.8s ease-out 0.4s both;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .section-title {
            font-size: 22px;
            font-weight: 600;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 20px;
        }

        .product-card {
            background: linear-gradient(135deg, #ffffff, #f9f9f9);
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            border: 1px solid rgba(76, 175, 80, 0.1);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(76, 175, 80, 0.15);
            border-color: rgba(76, 175, 80, 0.3);
        }

        .product-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .badge-new { background: var(--primary); color: white; }
        .badge-popular { background: var(--accent); color: white; }
        .badge-low { background: var(--danger); color: white; }

        .product-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, rgba(76, 175, 80, 0.1), rgba(139, 195, 74, 0.05));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: var(--primary);
            margin-bottom: 15px;
        }

        .product-name {
            font-size: 16px;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 8px;
        }

        .product-category {
            font-size: 12px;
            color: var(--gray);
            background: rgba(0, 0, 0, 0.03);
            padding: 3px 8px;
            border-radius: 20px;
            display: inline-block;
            margin-bottom: 10px;
        }

        .product-price {
            font-size: 20px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 10px;
        }

        .product-stock {
            font-size: 12px;
            color: var(--gray);
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .stock-indicator {
            width: 8px;
            height: 8px;
            border-radius: 50%;
        }

        .stock-high { background: var(--primary); }
        .stock-medium { background: var(--accent); }
        .stock-low { background: var(--danger); }

        /* ===== FEATURES GRID ===== */
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .feature-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255, 255, 255, 0.2);
            text-align: center;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            opacity: 0;
            transition: opacity 0.4s ease;
            z-index: 0;
        }

        .feature-card:hover::before {
            opacity: 0.05;
        }

        .feature-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
        }

        .feature-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: white;
            font-size: 30px;
            box-shadow: 0 8px 25px rgba(76, 175, 80, 0.3);
            position: relative;
            z-index: 1;
            transition: var(--transition);
        }

        .feature-card:hover .feature-icon {
            transform: rotate(10deg) scale(1.1);
        }

        .feature-card h3 {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 12px;
            color: var(--dark);
            position: relative;
            z-index: 1;
        }

        .feature-card p {
            font-size: 14px;
            color: var(--gray);
            line-height: 1.5;
            position: relative;
            z-index: 1;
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
            
            .hero-title {
                font-size: 36px;
            }
            
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .products-grid {
                grid-template-columns: repeat(2, 1fr);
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
            
            .hero-section {
                padding: 30px 20px;
            }
            
            .hero-title {
                font-size: 28px;
            }
            
            .hero-stats {
                flex-direction: column;
            }
            
            .hero-stat {
                width: 100%;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .products-grid {
                grid-template-columns: 1fr;
            }
            
            .features-grid {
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
            /* already defined above */;
        }

        .sparkle {
            position: absolute;
            width: 4px;
            height: 4px;
            background: white;
            border-radius: 50%;
            opacity: 0;
            animation: sparkle 2s infinite;
        }

        @keyframes sparkle {
            0%, 100% { opacity: 0; transform: scale(0); }
            50% { opacity: 1; transform: scale(1); }
        }
        
        .view-all-btn {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .view-all-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(76, 175, 80, 0.3);
        }

        /* Voice Indicator */
        .voice-indicator {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
            cursor: pointer;
            box-shadow: var(--shadow);
            z-index: 1000;
            transition: var(--transition);
            animation: pulse-glow 2s infinite;
        }

        @keyframes pulse-glow {
            0%, 100% { 
                box-shadow: 0 0 0 0 rgba(76, 175, 80, 0.7); 
            }
            50% { 
                box-shadow: 0 0 0 10px rgba(76, 175, 80, 0); 
            }
        }

        .voice-indicator:hover {
            transform: scale(1.1);
            animation: none;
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
                <h1>🐄 CATTLE REARING SYSTEM</h1>
                <p>Smart Farming Dashboard</p>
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
            <a href="home1.php" class="nav-item active">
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

        <!-- Hero Section -->
        <section class="hero-section">
            <div class="hero-content">
                <h1 class="hero-title">Welcome to Your Smart Farm Dashboard</h1>
                <p class="hero-subtitle">Monitor and manage your cattle rearing operations with real-time insights and intelligent analytics.</p>
                
                <div class="hero-stats">
                    <div class="hero-stat">
                        <div class="hero-stat-value"><?php echo $total_cattle; ?>+</div>
                        <div class="hero-stat-label">Total Cattle</div>
                    </div>
                    <div class="hero-stat">
                        <div class="hero-stat-value">RM <?php echo number_format($monthly_revenue); ?></div>
                        <div class="hero-stat-label">Monthly Revenue</div>
                    </div>
                    <div class="hero-stat">
                        <div class="hero-stat-value"><?php echo $milk_production; ?>L</div>
                        <div class="hero-stat-label">Daily Milk Production</div>
                    </div>
                    <div class="hero-stat">
                        <div class="hero-stat-value"><?php echo $total_products; ?></div>
                        <div class="hero-stat-label">Active Products</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Dashboard Grid -->
        <div class="dashboard-grid">
            <!-- Farm Statistics Card -->
            <div class="dashboard-card" style="--delay: 0.1s">
                <div class="card-header">
                    <h2 class="card-title">
                        <span class="card-icon">📈</span>
                        Farm Statistics
                    </h2>
                    <span style="font-size: 12px; color: var(--primary); background: rgba(76, 175, 80, 0.1); padding: 5px 10px; border-radius: 20px;">Live</span>
                </div>
                
                <div class="stats-grid">
                    <div class="stat-item">
                        <div class="stat-value"><?php echo $total_cattle; ?></div>
                        <div class="stat-label">Total Cattle</div>
                        <div class="stat-change">+12% this month</div>
                    </div>
                    
                    <div class="stat-item">
                        <div class="stat-value"><?php echo $healthy_cattle; ?></div>
                        <div class="stat-label">Healthy Cattle</div>
                        <div class="stat-change">94% health rate</div>
                    </div>
                    
                    <div class="stat-item">
                        <div class="stat-value">RM <?php echo number_format($monthly_revenue); ?></div>
                        <div class="stat-label">Monthly Revenue</div>
                        <div class="stat-change">+8% from last month</div>
                    </div>
                    
                    <div class="stat-item">
                        <div class="stat-value"><?php echo $pending_orders; ?></div>
                        <div class="stat-label">Pending Orders</div>
                        <div class="stat-change">3 new today</div>
                    </div>
                </div>
                
                <div class="chart-container">
                    📊 Cattle Growth Trend Chart
                </div>
            </div>

            <!-- Recent Activities Card -->
            <div class="dashboard-card" style="--delay: 0.2s">
                <div class="card-header">
                    <h2 class="card-title">
                        <span class="card-icon">🔄</span>
                        Recent Activities
                    </h2>
                    <button class="view-all-btn" onclick="window.location.href='activities.php'">
                        View All →
                    </button>
                </div>
                
                <div class="activities-list">
                    <div class="activity-item">
                        <div class="activity-icon">🐮</div>
                        <div class="activity-content">
                            <h4>New Cattle Added</h4>
                            <p>Added 3 Holstein cows to the farm • 2 hours ago</p>
                        </div>
                    </div>
                    
                    <div class="activity-item">
                        <div class="activity-icon">💊</div>
                        <div class="activity-content">
                            <h4>Vaccination Completed</h4>
                            <p>Completed vaccination for 15 cattle • 5 hours ago</p>
                        </div>
                    </div>
                    
                    <div class="activity-item">
                        <div class="activity-icon">🛒</div>
                        <div class="activity-content">
                            <h4>New Product Added</h4>
                            <p>Added "Organic Milk" to products catalog • Yesterday</p>
                        </div>
                    </div>
                    
                    <div class="activity-item">
                        <div class="activity-icon">🥛</div>
                        <div class="activity-content">
                            <h4>Milk Production Record</h4>
                            <p>Recorded 240L milk production • Yesterday</p>
                        </div>
                    </div>
                    
                    <div class="activity-item">
                        <div class="activity-icon">📱</div>
                        <div class="activity-content">
                            <h4>IOT Device Connected</h4>
                            <p>New health monitoring sensor connected • 2 days ago</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Products Section -->
        <section class="products-section">
            <div class="section-header">
                <h2 class="section-title">
                    <span class="card-icon">🛒</span>
                    Featured Products
                </h2>
                <button class="view-all-btn" onclick="window.location.href='products.php'">
                    <span>📦</span> Manage All Products
                </button>
            </div>
            
            <div class="products-grid">
                <div class="product-card">
                    <span class="product-badge badge-new">New</span>
                    <div class="product-icon">🥛</div>
                    <h3 class="product-name">Organic Fresh Milk</h3>
                    <span class="product-category">Dairy</span>
                    <div class="product-price">RM 4.99/L</div>
                    <div class="product-stock">
                        <span class="stock-indicator stock-high"></span>
                        In Stock: 120L
                    </div>
                </div>
                
                <div class="product-card">
                    <span class="product-badge badge-popular">Popular</span>
                    <div class="product-icon">🧀</div>
                    <h3 class="product-name">Farmhouse Cheese</h3>
                    <span class="product-category">Dairy</span>
                    <div class="product-price">RM 12.99/kg</div>
                    <div class="product-stock">
                        <span class="stock-indicator stock-medium"></span>
                        In Stock: 45kg
                    </div>
                </div>
                
                <div class="product-card">
                    <div class="product-icon">🥩</div>
                    <h3 class="product-name">Premium Beef</h3>
                    <span class="product-category">Meat</span>
                    <div class="product-price">RM 24.99/kg</div>
                    <div class="product-stock">
                        <span class="stock-indicator stock-low"></span>
                        In Stock: 15kg
                    </div>
                </div>
                
                <div class="product-card">
                    <div class="product-icon">🍦</div>
                    <h3 class="product-name">Artisan Ice Cream</h3>
                    <span class="product-category">Dairy</span>
                    <div class="product-price">RM 8.99/tub</div>
                    <div class="product-stock">
                        <span class="stock-indicator stock-high"></span>
                        In Stock: 85 units
                    </div>
                </div>
                
                <div class="product-card">
                    <span class="product-badge badge-low">Low Stock</span>
                    <div class="product-icon">🥚</div>
                    <h3 class="product-name">Free Range Eggs</h3>
                    <span class="product-category">Poultry</span>
                    <div class="product-price">RM 5.99/dozen</div>
                    <div class="product-stock">
                        <span class="stock-indicator stock-low"></span>
                        In Stock: 8 dozen
                    </div>
                </div>
                
                <div class="product-card">
                    <div class="product-icon">🍯</div>
                    <h3 class="product-name">Raw Honey</h3>
                    <span class="product-category">Natural</span>
                    <div class="product-price">RM 14.99/jar</div>
                    <div class="product-stock">
                        <span class="stock-indicator stock-high"></span>
                        In Stock: 32 jars
                    </div>
                </div>
            </div>
        </section>

        <!-- Features Grid -->
        <div class="features-grid">
            <div class="feature-card" style="--delay: 0.3s">
                <div class="feature-icon">🏠</div>
                <h3>Smart Housing</h3>
                <p>Automated climate control, feeding systems, and health monitoring for optimal cattle comfort.</p>
            </div>
            
            <div class="feature-card" style="--delay: 0.4s">
                <div class="feature-icon">📱</div>
                <h3>IOT Integration</h3>
                <p>Real-time monitoring of cattle health, location tracking, and environmental sensors.</p>
            </div>
            
            <div class="feature-card" style="--delay: 0.5s">
                <div class="feature-icon">📊</div>
                <h3>Advanced Analytics</h3>
                <p>Predictive analytics for milk production, health trends, and growth patterns.</p>
            </div>
            
            <div class="feature-card" style="--delay: 0.6s">
                <div class="feature-icon">🤝</div>
                <h3>Market Connect</h3>
                <p>Direct connection with buyers, automated sales, and supply chain management.</p>
            </div>
        </div>

        <!-- Footer -->
        <footer class="main-footer">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>About System</h3>
                    <ul class="footer-links">
                        <li><a href="#"><span>🏢</span> About Us</a></li>
                        <li><a href="#"><span>🎯</span> Our Mission</a></li>
                        <li><a href="#"><span>👥</span> Team</a></li>
                        <li><a href="#"><span>🏆</span> Achievements</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <ul class="footer-links">
                        <li><a href="home1.php"><span>🏠</span> Dashboard</a></li>
                        <li><a href="inventory.php"><span>📦</span> Inventory</a></li>
                        <li><a href="products.php"><span>🛒</span> Products</a></li>
                        <li><a href="report.php"><span>📊</span> Reports</a></li>
                        <li><a href="iot.php"><span>📡</span> IOT</a></li>
                        <li><a href="sales.php"><span>💰</span> Sales</a></li>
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
                © 2024 Cattle Rearing System. All Rights Reserved. | Revolutionizing Agriculture Through Technology
            </div>
        </footer>
    </div>

    <!-- Voice Indicator -->
    <div class="voice-indicator" onclick="speakGreeting()" title="Click to replay greeting">
        🔊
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

        // ===== ORIGINAL SCRIPT (unchanged) =====
        // Animated elements on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        // Observe all cards for animation
        document.querySelectorAll('.dashboard-card, .feature-card, .product-card').forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            card.style.transitionDelay = `${index * 0.1}s`;
            observer.observe(card);
        });

        // Create sparkle effects
        function createSparkles() {
            const colors = ['#4CAF50', '#8BC34A', '#FF9800', '#2196F3'];
            for (let i = 0; i < 20; i++) {
                const sparkle = document.createElement('div');
                sparkle.className = 'sparkle';
                sparkle.style.left = `${Math.random() * 100}%`;
                sparkle.style.top = `${Math.random() * 100}%`;
                sparkle.style.background = colors[Math.floor(Math.random() * colors.length)];
                sparkle.style.animationDelay = `${Math.random() * 2}s`;
                document.querySelector('.hero-section').appendChild(sparkle);
            }
        }

        createSparkles();

        // Update live stats
        function updateLiveStats() {
            const stats = document.querySelectorAll('.stat-value');
            stats.forEach(stat => {
                const current = parseInt(stat.textContent);
                if (!isNaN(current)) {
                    const change = Math.floor(Math.random() * 5) - 2;
                    const newValue = Math.max(0, current + change);
                    stat.textContent = newValue;
                    
                    // Update percentage changes
                    const changeElement = stat.nextElementSibling.nextElementSibling;
                    if (changeElement && changeElement.classList.contains('stat-change')) {
                        const sign = change >= 0 ? '+' : '';
                        changeElement.textContent = `${sign}${change}% this month`;
                        changeElement.style.color = change >= 0 ? '#4CAF50' : '#f44336';
                    }
                }
            });
        }

        // Update stats every 10 seconds
        setInterval(updateLiveStats, 10000);

        // Interactive hover effects
        document.querySelectorAll('.nav-item, .stat-item, .feature-card, .product-card').forEach(item => {
            item.addEventListener('mouseenter', function() {
                if (this.classList.contains('feature-card')) {
                    this.style.transform = 'translateY(-8px) scale(1.02)';
                } else if (this.classList.contains('product-card')) {
                    this.style.transform = 'translateY(-5px) rotate(1deg)';
                } else {
                    this.style.transform = 'translateY(-5px)';
                }
            });
            
            item.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1) rotate(0)';
            });
        });

        // Product card animations
        document.querySelectorAll('.product-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                const icon = this.querySelector('.product-icon');
                if (icon) {
                    icon.style.transform = 'rotate(15deg) scale(1.1)';
                }
            });
            
            card.addEventListener('mouseleave', function() {
                const icon = this.querySelector('.product-icon');
                if (icon) {
                    icon.style.transform = 'rotate(0) scale(1)';
                }
            });
        });

        // Notification system
        function showNotification(title, message, icon = '🔔') {
            const notification = document.createElement('div');
            notification.style.cssText = `
                position: fixed;
                top: 20px;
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
                <div style="font-size: 24px;">${icon}</div>
                <div>
                    <div style="font-weight: 600; color: var(--dark); margin-bottom: 5px;">${title}</div>
                    <div style="font-size: 12px; color: var(--gray);">${message}</div>
                </div>
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.animation = 'slideOutRight 0.3s ease';
                setTimeout(() => notification.remove(), 300);
            }, 5000);
        }

        // Show welcome notification
        setTimeout(() => {
            showNotification(
                'Welcome Back!', 
                'Your farm dashboard is now updated with real-time statistics.',
                '👋'
            );
        }, 1000);

        // Show product notification
        setTimeout(() => {
            showNotification(
                'Product Alert', 
                '3 products are running low on stock. Check the products section.',
                '🛒'
            );
        }, 3000);

        // Add CSS for notifications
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

        // Time-based greeting
        const hour = new Date().getHours();
        const greeting = hour < 12 ? 'Good Morning' : hour < 18 ? 'Good Afternoon' : 'Good Evening';
        document.querySelector('.hero-title').textContent = `${greeting}! Welcome to Your Smart Farm Dashboard`;

        // Randomize product stock indicators
        function randomizeProductStock() {
            document.querySelectorAll('.product-card').forEach(card => {
                const stock = Math.floor(Math.random() * 100) + 1;
                const indicator = card.querySelector('.stock-indicator');
                const stockText = card.querySelector('.product-stock');
                
                if (stock > 70) {
                    indicator.className = 'stock-indicator stock-high';
                    stockText.innerHTML = `<span class="stock-indicator stock-high"></span> In Stock: ${stock} units`;
                } else if (stock > 30) {
                    indicator.className = 'stock-indicator stock-medium';
                    stockText.innerHTML = `<span class="stock-indicator stock-medium"></span> In Stock: ${stock} units`;
                } else {
                    indicator.className = 'stock-indicator stock-low';
                    stockText.innerHTML = `<span class="stock-indicator stock-low"></span> In Stock: ${stock} units`;
                }
            });
        }

        // Randomize stock every 30 seconds
        setInterval(randomizeProductStock, 30000);

        // Voice Greeting Function
        function speakGreeting() {
            if ('speechSynthesis' in window) {
                const speech = new SpeechSynthesisUtterance();
                speech.text = `Welcome back <?php echo addslashes($user_data['fullname']); ?>. Your farm dashboard is now active with <?php echo $total_cattle; ?> cattle and <?php echo $milk_production; ?> liters of daily milk production. Have a productive day managing your farm.`;
                speech.volume = 1;
                speech.rate = 0.9;
                speech.pitch = 1;
                
                // Try to find an Indian female voice
                const voices = window.speechSynthesis.getVoices();
                const indianFemaleVoice = voices.find(voice => 
                    voice.lang.includes('en-IN') || 
                    voice.name.toLowerCase().includes('female') ||
                    voice.name.toLowerCase().includes('india')
                );
                
                if (indianFemaleVoice) {
                    speech.voice = indianFemaleVoice;
                } else {
                    // Fallback to any available voice
                    speech.lang = 'en-IN';
                }
                
                // Animate voice indicator while speaking
                const voiceIndicator = document.querySelector('.voice-indicator');
                voiceIndicator.style.animation = 'pulse-glow 0.5s infinite';
                
                // Speak after a short delay
                setTimeout(() => {
                    window.speechSynthesis.speak(speech);
                }, 500);
                
                // Reset animation when speech ends
                speech.onend = function() {
                    voiceIndicator.style.animation = 'pulse-glow 2s infinite';
                };
            }
        }

        // Wait for voices to be loaded
        if ('speechSynthesis' in window) {
            window.speechSynthesis.onvoiceschanged = function() {
                // Auto-play greeting on page load
                setTimeout(speakGreeting, 2000);
            };
            
            // If voices are already loaded
            if (speechSynthesis.getVoices().length > 0) {
                setTimeout(speakGreeting, 2000);
            }
        }

        // Auto-stop speech when navigating away
        window.addEventListener('beforeunload', function() {
            if ('speechSynthesis' in window) {
                window.speechSynthesis.cancel();
            }
        });
    </script>
</body>
</html>