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

// Get user data for header
$user_id = $_SESSION['user_id'];
$user_query = "SELECT fullname, email, username, address FROM users WHERE id = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user_data = $user_result->fetch_assoc();
$stmt->close();

// For AJAX report generation
if (isset($_GET['ajax']) && $_GET['ajax'] == 'report') {
    header('Content-Type: application/json');
    $type = $_GET['type'];
    $value = $_GET['value'];
    
    if ($type == 'monthly') {
        $sql = "SELECT * FROM product_orders WHERE DATE_FORMAT(order_date, '%Y-%m') = ? ORDER BY order_date DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $value);
    } else {
        $sql = "SELECT * FROM product_orders WHERE YEAR(order_date) = ? ORDER BY order_date DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $value);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $orders = [];
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
    $stmt->close();
    $conn->close();
    echo json_encode($orders);
    exit();
}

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
    <title>Reports - Cattle Raring System</title>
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

        /* Report Section */
        .report-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 30px;
            animation: fadeIn 0.8s ease-out 0.3s both;
        }

        .report-filters {
            display: flex;
            gap: 20px;
            align-items: flex-end;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .filter-group {
            flex: 1;
            min-width: 180px;
        }

        .filter-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
            font-size: 14px;
        }

        .filter-group select, .filter-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid rgba(0, 0, 0, 0.1);
            border-radius: 10px;
            font-size: 14px;
            transition: var(--transition);
            background: white;
        }

        .filter-group select:focus, .filter-group input:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.1);
        }

        .action-buttons {
            display: flex;
            gap: 12px;
            align-items: center;
            position: relative;
        }

        .generate-btn, .action-btn {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
            height: 48px;
            white-space: nowrap;
        }

        .action-btn {
            background: linear-gradient(135deg, var(--secondary), #42a5f5);
        }

        .generate-btn:hover, .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(76, 175, 80, 0.3);
        }

        .action-btn:hover {
            box-shadow: 0 10px 25px rgba(33, 150, 243, 0.3);
        }

        .action-btn.disabled {
            opacity: 0.5;
            pointer-events: none;
            cursor: not-allowed;
        }

        .download-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border-radius: 12px;
            box-shadow: var(--shadow);
            min-width: 180px;
            z-index: 100;
            overflow: hidden;
            display: none;
            margin-top: 8px;
            border: 1px solid rgba(0,0,0,0.1);
        }

        .download-dropdown a {
            display: block;
            padding: 12px 16px;
            text-decoration: none;
            color: var(--dark);
            font-size: 14px;
            transition: var(--transition);
            cursor: pointer;
        }

        .download-dropdown a:hover {
            background: rgba(76, 175, 80, 0.1);
            color: var(--primary);
        }

        .download-btn-wrapper {
            position: relative;
        }

        /* Report Table */
        .report-table-container {
            overflow-x: auto;
            margin-top: 20px;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            border-radius: var(--radius);
            overflow: hidden;
            background: white;
            box-shadow: var(--shadow);
        }

        .report-table th, .report-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--gray-light);
        }

        .report-table th {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            font-weight: 600;
            font-size: 14px;
        }

        .report-table tr:hover {
            background: rgba(76, 175, 80, 0.05);
        }

        .report-table .no-data {
            text-align: center;
            padding: 40px;
            color: var(--gray);
        }

        /* Loading indicator */
        .loading {
            text-align: center;
            padding: 40px;
            color: var(--gray);
            font-size: 18px;
        }

        .footer {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--radius);
            margin-top: 30px;
            padding: 40px 30px 20px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: var(--shadow);
            text-align: center;
            color: var(--gray);
        }

        @media (max-width: 768px) {
            .report-filters {
                flex-direction: column;
                align-items: stretch;
            }
            .action-buttons {
                flex-direction: column;
                width: 100%;
            }
            .generate-btn, .action-btn {
                width: 100%;
                justify-content: center;
            }
            .main-nav {
                flex-direction: column;
            }
            .download-dropdown {
                right: auto;
                left: 0;
                width: 100%;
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

    <div class="main-container">
        <!-- Header – updated to match product2.php -->
        <header class="header">
            <div class="logo">
                <h1>📊 REPORTS</h1>
                <p>Order Analytics & Insights</p>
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
            <a href="report.php" class="nav-item active">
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
                <div class="nav-icon">📈</div>
                <div class="nav-text">
                    <h3>Performance Tracker</h3>
                    <p>Orders, revenue & customers</p>
                </div>
            </a>
        </nav>

        <section class="report-section">
            <h2 style="font-size: 24px; margin-bottom: 20px;">📈 Generate Order Report</h2>

            <div class="report-filters">
                <div class="filter-group">
                    <label>Report Type</label>
                    <select id="reportType">
                        <option value="monthly">Monthly Report</option>
                        <option value="yearly">Yearly Report</option>
                    </select>
                </div>
                <div class="filter-group" id="monthlyGroup">
                    <label>Select Month</label>
                    <input type="month" id="monthValue" value="<?php echo date('Y-m'); ?>">
                </div>
                <div class="filter-group" id="yearlyGroup" style="display: none;">
                    <label>Select Year</label>
                    <select id="yearValue"></select>
                </div>
                <div class="action-buttons">
                    <button class="generate-btn" id="generateBtn">
                        <span>📊</span> Generate Report
                    </button>
                    <button class="action-btn" id="printBtn" disabled>
                        <span>🖨️</span> Print
                    </button>
                    <div class="download-btn-wrapper">
                        <button class="action-btn" id="downloadBtn" disabled>
                            <span>📥</span> Download
                        </button>
                        <div class="download-dropdown" id="downloadDropdown">
                            <a id="downloadCsv">📄 Download as CSV</a>
                            <a id="downloadPdf">📑 Download as PDF</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="report-table-container">
                <div id="reportResult">
                    <div class="loading">Select a period and click Generate Report.</div>
                </div>
            </div>
        </section>

        <div class="footer">
            <div class="copyright">
                © 2025 Cattle Rearing System. All Rights Reserved. | Data-driven insights for better decisions.
            </div>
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
        // Populate year dropdown dynamically (last 5 years + current year)
        function populateYears() {
            const yearSelect = document.getElementById('yearValue');
            const currentYear = new Date().getFullYear();
            yearSelect.innerHTML = '';
            for (let i = currentYear - 5; i <= currentYear + 1; i++) {
                const option = document.createElement('option');
                option.value = i;
                option.textContent = i;
                if (i === currentYear) option.selected = true;
                yearSelect.appendChild(option);
            }
        }
        populateYears();

        // Toggle month/year fields based on report type
        const reportType = document.getElementById('reportType');
        const monthlyGroup = document.getElementById('monthlyGroup');
        const yearlyGroup = document.getElementById('yearlyGroup');

        reportType.addEventListener('change', function() {
            if (this.value === 'monthly') {
                monthlyGroup.style.display = 'block';
                yearlyGroup.style.display = 'none';
            } else {
                monthlyGroup.style.display = 'none';
                yearlyGroup.style.display = 'block';
            }
        });

        // Generate report via AJAX
        const generateBtn = document.getElementById('generateBtn');
        const printBtn = document.getElementById('printBtn');
        const downloadBtn = document.getElementById('downloadBtn');
        const reportResult = document.getElementById('reportResult');
        const downloadDropdown = document.getElementById('downloadDropdown');

        let currentOrders = []; // store current orders for download/print
        let dropdownVisible = false;

        // Dropdown handling
        function hideDropdown() {
            downloadDropdown.style.display = 'none';
            dropdownVisible = false;
        }

        function showDropdown() {
            downloadDropdown.style.display = 'block';
            dropdownVisible = true;
        }

        downloadBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            if (downloadBtn.disabled) return;
            if (dropdownVisible) {
                hideDropdown();
            } else {
                showDropdown();
            }
        });

        // Close dropdown when clicking elsewhere
        document.addEventListener('click', function(e) {
            if (!downloadBtn.contains(e.target) && !downloadDropdown.contains(e.target)) {
                hideDropdown();
            }
        });

        async function fetchReport() {
            const type = reportType.value;
            let value = '';
            if (type === 'monthly') {
                value = document.getElementById('monthValue').value;
                if (!value) {
                    alert('Please select a month.');
                    return;
                }
            } else {
                value = document.getElementById('yearValue').value;
                if (!value) {
                    alert('Please select a year.');
                    return;
                }
            }

            reportResult.innerHTML = '<div class="loading">Loading report data...</div>';
            printBtn.disabled = true;
            downloadBtn.disabled = true;
            hideDropdown();

            try {
                const response = await fetch(`?ajax=report&type=${type}&value=${encodeURIComponent(value)}`);
                const orders = await response.json();
                currentOrders = orders;
                buildTable(orders, type, value);
                if (orders && orders.length > 0) {
                    printBtn.disabled = false;
                    downloadBtn.disabled = false;
                } else {
                    printBtn.disabled = true;
                    downloadBtn.disabled = true;
                }
            } catch (error) {
                console.error(error);
                reportResult.innerHTML = '<div class="loading">Failed to load report. Please try again.</div>';
                printBtn.disabled = true;
                downloadBtn.disabled = true;
            }
        }

        function buildTable(orders, type, value) {
            if (!orders || orders.length === 0) {
                reportResult.innerHTML = '<div class="loading">No orders found for the selected period.</div>';
                return;
            }

            let html = `<table class="report-table" id="reportTable">
                <thead>
                    <tr><th>Order ID</th><th>Customer Name</th><th>Product</th><th>Quantity (kg/L)</th><th>Total Price (RM)</th><th>Order Date</th><th>Payment Status</th><th>Cattle Breed</th><th>Cattle Qty</th><th>Cattle Weight (kg)</th></tr>
                </thead>
                <tbody>`;

            let totalRevenue = 0;
            for (const order of orders) {
                const quantity = parseFloat(order.product_quantity).toFixed(2);
                const price = parseFloat(order.total_price).toFixed(2);
                totalRevenue += parseFloat(order.total_price);
                const date = new Date(order.order_date).toLocaleDateString('en-MY');
                html += `<tr>
                    <td>${order.id}</td>
                    <td>${escapeHtml(order.fullname)}</td>
                    <td>${escapeHtml(order.product_type)}</td>
                    <td>${quantity}</td>
                    <td>RM ${price}</td>
                    <td>${date}</td>
                    <td>${escapeHtml(order.payment_status)}</td>
                    <td>${escapeHtml(order.breed_type)}</td>
                    <td>${order.cattle_quantity}</td>
                    <td>${order.cattle_weight_kg ? order.cattle_weight_kg + ' kg' : '-'}</td>
                </tr>`;
            }
            html += `</tbody>
                <tfoot>
                    <tr style="background: #f0f9f0; font-weight: bold;">
                        <td colspan="4" style="text-align: right;">Total Revenue:</td>
                        <td colspan="6">RM ${totalRevenue.toFixed(2)}</td>
                    </tr>
                </tfoot>
            </table>`;
            reportResult.innerHTML = html;
        }

        function escapeHtml(str) {
            if (!str) return '';
            return str.replace(/[&<>]/g, function(m) {
                if (m === '&') return '&amp;';
                if (m === '<') return '&lt;';
                if (m === '>') return '&gt;';
                return m;
            });
        }

        // Print report
        function printReport() {
            const table = document.getElementById('reportTable');
            if (!table) {
                alert('No report to print. Please generate a report first.');
                return;
            }
            const printWindow = window.open('', '_blank');
            if (!printWindow) {
                alert('Please allow pop-ups to print the report.');
                return;
            }
            const title = document.querySelector('.report-section h2')?.innerText || 'Order Report';
            printWindow.document.write(`
                <html>
                <head>
                    <title>Print Report</title>
                    <style>
                        body { font-family: 'Poppins', sans-serif; margin: 20px; }
                        table { border-collapse: collapse; width: 100%; }
                        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                        th { background-color: #4CAF50; color: white; }
                        .total-row { background: #f0f9f0; font-weight: bold; }
                    </style>
                </head>
                <body>
                    <h2>${title}</h2>
                    ${table.outerHTML}
                </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.print();
        }

        // CSV download
        function triggerCsvDownload() {
            if (!currentOrders || currentOrders.length === 0) {
                alert('No report data to download. Please generate a report first.');
                return;
            }
            const headers = [
                'Order ID', 'Customer Name', 'Product', 'Quantity (kg/L)', 
                'Total Price (RM)', 'Order Date', 'Payment Status', 
                'Cattle Breed', 'Cattle Qty', 'Cattle Weight (kg)'
            ];
            const rows = currentOrders.map(order => [
                order.id,
                order.fullname,
                order.product_type,
                parseFloat(order.product_quantity).toFixed(2),
                parseFloat(order.total_price).toFixed(2),
                new Date(order.order_date).toLocaleDateString('en-MY'),
                order.payment_status,
                order.breed_type,
                order.cattle_quantity,
                order.cattle_weight_kg ? order.cattle_weight_kg + ' kg' : '-'
            ]);
            const totalRevenue = currentOrders.reduce((sum, o) => sum + parseFloat(o.total_price), 0);
            rows.push(['', '', '', '', `Total Revenue: RM ${totalRevenue.toFixed(2)}`, '', '', '', '', '']);
            
            const csvContent = [headers, ...rows].map(row => 
                row.map(cell => `"${String(cell).replace(/"/g, '""')}"`).join(',')
            ).join('\n');
            
            const blob = new Blob(["\uFEFF" + csvContent], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            link.href = url;
            link.setAttribute('download', `order_report_${new Date().toISOString().slice(0,19)}.csv`);
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(url);
            hideDropdown();
        }

        // PDF download (using print -> Save as PDF)
        function triggerPdfDownload() {
            const table = document.getElementById('reportTable');
            if (!table) {
                alert('No report to export. Please generate a report first.');
                return;
            }
            const printWindow = window.open('', '_blank');
            if (!printWindow) {
                alert('Please allow pop-ups to generate PDF.');
                return;
            }
            const title = document.querySelector('.report-section h2')?.innerText || 'Order Report';
            printWindow.document.write(`
                <html>
                <head>
                    <title>Order Report</title>
                    <style>
                        body { font-family: 'Poppins', sans-serif; margin: 20px; }
                        table { border-collapse: collapse; width: 100%; }
                        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                        th { background-color: #4CAF50; color: white; }
                        .total-row { background: #f0f9f0; font-weight: bold; }
                        @media print {
                            body { margin: 0; }
                            .no-print { display: none; }
                        }
                    </style>
                </head>
                <body>
                    <h2>${title}</h2>
                    ${table.outerHTML}
                </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.print();  // User can choose "Save as PDF"
            hideDropdown();
        }

        generateBtn.addEventListener('click', fetchReport);
        printBtn.addEventListener('click', printReport);
        document.getElementById('downloadCsv').addEventListener('click', triggerCsvDownload);
        document.getElementById('downloadPdf').addEventListener('click', triggerPdfDownload);
    </script>
</body>
</html>