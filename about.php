<?php
session_start();

// ===== PREVENT CACHING =====
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// ===== CHECK LOGIN =====
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_type'] !== 'Buyer') {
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - Cattle Rearing System</title>
    <style>
        /* ===== SAME STYLES AS home2.php (buyer dashboard) – unchanged ===== */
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
            align-items: center;
            gap: 15px;
        }

        .logo-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: white;
            box-shadow: 0 8px 20px rgba(76, 175, 80, 0.3);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .logo-text h1 {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary-dark);
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 5px;
        }

        .logo-text p {
            font-size: 13px;
            color: var(--gray);
            font-weight: 500;
        }

        /* ===== USER PROFILE – Avatar + Name (top) + Role & Logout (same line) ===== */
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
            align-items: flex-end;  /* Right‑align the text */
            line-height: 1.3;
        }

        .user-name {
            font-weight: 600;
            color: var(--dark);
            font-size: 16px;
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

        .main-nav {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            animation: fadeIn 0.8s ease-out 0.2s both;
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

        /* About Us Specific Styles */
        .about-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--radius);
            padding: 40px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 30px;
            animation: fadeIn 0.8s ease-out 0.3s both;
        }

        .about-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .about-header h2 {
            font-size: 36px;
            font-weight: 700;
            color: var(--primary-dark);
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 15px;
        }

        .about-header p {
            font-size: 16px;
            color: var(--gray);
            max-width: 800px;
            margin: 0 auto;
            line-height: 1.6;
        }

        .farm-description {
            margin-bottom: 50px;
            background: rgba(76, 175, 80, 0.03);
            padding: 30px;
            border-radius: var(--radius);
            border-left: 5px solid var(--primary);
        }

        .farm-description h3 {
            font-size: 24px;
            margin-bottom: 20px;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .farm-description p {
            font-size: 16px;
            line-height: 1.8;
            color: var(--dark);
            margin-bottom: 15px;
        }

        .team-section {
            margin-top: 50px;
        }

        .team-section h3 {
            font-size: 28px;
            font-weight: 700;
            color: var(--primary-dark);
            text-align: center;
            margin-bottom: 30px;
            position: relative;
            display: inline-block;
            width: 100%;
        }

        .team-section h3:after {
            content: '';
            display: block;
            width: 60px;
            height: 3px;
            background: var(--primary);
            margin: 10px auto 0;
            border-radius: 3px;
        }

        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 30px;
            margin-top: 20px;
            margin-bottom: 50px;
        }

        .team-card {
            background: white;
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border: 1px solid rgba(76, 175, 80, 0.1);
            text-align: center;
            padding: 25px 20px;
            position: relative;
        }

        .team-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-hover);
            border-color: var(--primary);
        }

        .team-image {
            width: 140px;
            height: 140px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto 20px;
            border: 3px solid var(--primary);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            background: #f0f9f0;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .team-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center center;
        }

        .team-image-placeholder {
            font-size: 48px;
            color: var(--primary);
            background: rgba(76, 175, 80, 0.1);
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .team-name {
            font-size: 20px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .team-role {
            font-size: 14px;
            color: var(--primary);
            background: rgba(76, 175, 80, 0.1);
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            margin-bottom: 15px;
        }

        .team-bio {
            font-size: 14px;
            color: var(--gray);
            line-height: 1.5;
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

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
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
            .team-grid {
                grid-template-columns: 1fr;
            }
            .footer-content {
                grid-template-columns: 1fr;
                gap: 30px;
            }
            .user-profile {
                flex-wrap: wrap;
                justify-content: flex-end;
            }
            .user-info {
                align-items: flex-end;
            }
            .user-details {
                flex-wrap: wrap;
                justify-content: flex-end;
                gap: 8px;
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
                <div class="logo-icon">🐮</div>
                <div class="logo-text">
                    <h1>CATTLE REARING SYSTEM</h1>
                    <p>Fresh Products, Direct from Farm</p>
                </div>
            </div>
            <div class="user-profile">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($user_data['fullname'], 0, 1)); ?>
                </div>
                <div class="user-info">
                    <div class="user-name"><?php echo htmlspecialchars($user_data['fullname']); ?></div>
                    <div class="user-details">
                        <span class="user-role">Buyer Account</span>
                        <button class="btn-logout" onclick="window.location.href='index.php?logout=1'">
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
            <a href="about.php" class="nav-item active">
                <div class="nav-icon">ℹ️</div>
                <div class="nav-text">
                    <h3>About Us</h3>
                    <p>Details of owners</p>
                </div>
            </a>
        </nav>

        <section class="about-section">
            <div class="about-header">
                <h2>About Our Farm</h2>
                <p>We are a family-owned cattle farm dedicated to providing the freshest, highest-quality dairy and meat products directly from our sustainable farm to your table.</p>
            </div>

            <div class="farm-description">
                <h3><span>🌾</span> Our Story</h3>
                <p>Established in 1985, our farm has been a pillar of the local community for over three generations. We started with just 10 head of cattle and a dream to bring natural, chemical-free products to families. Today, we manage over 500 cattle across 100 acres of lush green pasture, using traditional grazing methods combined with modern veterinary care.</p>
                <p>Our cattle are never given growth hormones or unnecessary antibiotics. We believe in ethical farming – our animals roam freely, eat natural feed, and are treated with the utmost respect. This philosophy translates into superior milk, cheese, and meat that you can taste the difference.</p>
                <p>We are committed to sustainability: we recycle water, generate biogas from manure, and plant trees to offset our carbon footprint. When you buy from us, you support a healthier planet and a local farming legacy.</p>
            </div>

            <div class="about-header" style="margin-top: 20px;">
                <h2>The Passionate People Behind Your Fresh Farm Products</h2>
            </div>

            <!-- Current Owners Section -->
            <div class="team-section">
                <h3>Current Owners</h3>
                <div id="ownersGrid" class="team-grid">
                    <!-- Owners will be loaded here -->
                </div>
            </div>

            <!-- New Generation Section -->
            <div class="team-section">
                <h3>New Generation</h3>
                <div id="newGenGrid" class="team-grid">
                    <!-- New generation will be loaded here -->
                </div>
            </div>

            <!-- Our Cattle Breeds Section -->
            <div class="team-section">
                <h3>Our Cattle Breeds</h3>
                <div id="cattleBreedsGrid" class="team-grid">
                    <!-- Cattle breeds will be loaded here -->
                </div>
            </div>

            <!-- Avatar section has been removed -->
        </section>

        <footer class="main-footer">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>About System</h3>
                    <ul class="footer-links">
                        <li><a href="about.php"><span>🏢</span> About Us</a></li>
                        <li><a href="#"><span>🎯</span> Our Mission</a></li>
                        <li><a href="#"><span>👥</span> Team</a></li>
                        <li><a href="#"><span>🏆</span> Achievements</a></li>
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
                © 2024 Farm Fresh Buyer Portal. All Rights Reserved. | Fresh Products, Direct from Farm
            </div>
        </footer>
    </div>

    <script>
        // Team Data – Owners (5 members) and New Generation (4 members)
        const owners = [
            {
                "name": "Mahendran Subramaniam",
                "role": "Founder & Head Farmer",
                "bio": "With over 40 years of experience in cattle farming, Mr. Mahendran started this farm with a vision to bring healthy, natural products to the community. His expertise in animal husbandry and sustainable farming is the backbone of our operation.",
                "image": "IMAGES/mahendran.jpg"
            },
            {
                "name": "Thanapal Letchumanan",
                "role": "Co-Founder & Operations",
                "bio": "Mr. Mahendran's cousin and right-hand man. Mr.Thanapal manages daily farm operations, logistics, and quality control. He ensures that every product leaving our farm meets the highest standards of freshness.",
                "image": "IMAGES/thanapal.jpg"
            },
            {
                "name": "Sundaresan Subramaniam",
                "role": "Co-Founder & Livestock Manager",
                "bio": "Mr. Mahendran's elder brother, Mr. Sundaresan oversees cattle health, breeding programs, and nutrition. His veterinary background ensures our animals are healthy and well-cared for.",
                "image": "IMAGES/sundaresan.jpg"
            },
            {
                "name": "Santhiran Raman",
                "role": "Co-Founder & Finance",
                "bio": "Mr. Mahendran's cousin handling financial planning, budgeting, and investor relations. He ensures the farm remains profitable while upholding ethical practices.",
                "image": "IMAGES/Santhiran.png"
            },
            {
                "name": "Pathmanathan Sellamuthu",
                "role": "Co-Founder & Supply Chain",
                "bio": "The fifth founding cousin, Selvam manages distribution, cold storage, and delivery logistics. He ensures products reach customers fresh and on time.",
                "image": "IMAGES/sekar.jpg"
            }
        ];

        const newGeneration = [
            {
                "name": "Sujei Kumar Anbalagan",
                "role": "Next Generation Owner - Technology",
                "bio": "Son of Mr. Anbalagan, Mr. Sujei brings modern technology to the farm. He manages the online ordering system, digital marketing, and customer relations. A passionate software engineer for sustainable agriculture.",
                "image": "IMAGES/sujei.jpg"
            },
            {
                "name": "Kishnu Sundaresan",
                "role": "Next Generation Owner - Supply Chain & Quality Assurance",
                "bio": "Son of Mr. Mahendran's elder brother Mr. Selvam, handling supply chain and quality assurance.He introduced organic certification and new dairy products. He is a engineer who is also helping the family buisness.",
                "image": "IMAGES/Kishnu.jpg"
            },
            {
                "name": "Kumaresh Anbalagan",
                "role": "Next Generation Owner - Expansion",
                "bio": "Son of Mr. Anbalagan. Mr. Kumaresh is a networking engineer. Mr. Kumaresh looks after farm expansion and partnership programs. He is responsible for bringing our products to more stores and creating community farming initiatives.",
                "image": "IMAGES/kumaresh.jpg"
            },
            {
                "name": "Aravind Santhiran",
                "role": "Next Generation Owner - Technology & Marketing",
                "bio": "Son of Mr.Santhiran. A cybersecurity specialist. He is also responsible for marketing of the cattles and dairy products in the farm.",
                "image": "IMAGES/aravind.jpg"
            }
        ];

        // Cattle Breeds Data
        const cattleBreeds = [
            {
                "name": "Kedah - Kelantan (KKK)",
                "description": "Local Malaysian breed, known for hardiness and adaptability to tropical climate. Ideal for beef production and crossbreeding.",
                "image": "IMAGES/kkk.jpg"
            },
            {
                "name": "Mafriwal",
                "description": "Dairy breed developed in Malaysia, good milk production with heat tolerance. Excellent for fresh milk and dairy products.",
                "image": "IMAGES/mafriwal.jpeg"
            },
            {
                "name": "Local Indian Diary (LID)",
                "description": "Indian dairy breeds adapted to Malaysian conditions, good milk yield. Gentle temperament and efficient feed conversion.",
                "image": "IMAGES/lid.jpg"
            },
            {
                "name": "Brakmas",
                "description": "Beef breed, known for good growth rate and meat quality. Highly resistant to local diseases and parasites.",
                "image": "IMAGES/brakmas.jpg"
            },
            {
                "name": "Charoke",
                "description": "Crossbred for both meat and milk production. Balanced performance with excellent fertility and mothering ability.",
                "image": "IMAGES/charoke.png"
            },
            {
                "name": "Bali Cattle",
                "description": "Indonesian breed, small size but efficient feed converters. Hardy and thrives on low-quality forage.",
                "image": "IMAGES/bali.jpg"
            },
            {
                "name": "Selembu",
                "description": "Local breed known for disease resistance and low maintenance. Excellent for small‑scale farmers and organic systems.",
                "image": "IMAGES/selembu.jpg"
            }
        ];

        // Helper function to create a team card (reused for cattle breeds)
        function createTeamCard(member) {
            const card = document.createElement('div');
            card.className = 'team-card';
            const imageHtml = member.image ? 
                `<div class="team-image"><img src="${member.image}" alt="${member.name}" onerror="this.parentElement.innerHTML='<div class=\'team-image-placeholder\'>🐄</div>'"></div>` :
                `<div class="team-image"><div class="team-image-placeholder">🐄</div></div>`;
            const roleHtml = member.role ? `<div class="team-role">${member.role}</div>` : '<div class="team-role">Cattle Breed</div>';
            card.innerHTML = `
                ${imageHtml}
                <h3 class="team-name">${member.name}</h3>
                ${roleHtml}
                <p class="team-bio">${member.description || member.bio}</p>
            `;
            return card;
        }

        // Render all sections
        function renderTeam() {
            const ownersContainer = document.getElementById('ownersGrid');
            const newGenContainer = document.getElementById('newGenGrid');
            const cattleContainer = document.getElementById('cattleBreedsGrid');
            
            if (ownersContainer) {
                ownersContainer.innerHTML = '';
                owners.forEach(owner => ownersContainer.appendChild(createTeamCard(owner)));
            }
            if (newGenContainer) {
                newGenContainer.innerHTML = '';
                newGeneration.forEach(member => newGenContainer.appendChild(createTeamCard(member)));
            }
            if (cattleContainer) {
                cattleContainer.innerHTML = '';
                cattleBreeds.forEach(breed => cattleContainer.appendChild(createTeamCard(breed)));
            }
        }

        // Animate cards on scroll
        function applyScrollAnimation() {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, { threshold: 0.2, rootMargin: '0px 0px -50px 0px' });
            
            document.querySelectorAll('.team-card').forEach((card, idx) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(30px)';
                card.style.transition = `opacity 0.5s ease ${idx * 0.05}s, transform 0.5s ease ${idx * 0.05}s`;
                observer.observe(card);
            });
        }

        renderTeam();
        setTimeout(applyScrollAnimation, 200);
    </script>
</body>
</html>