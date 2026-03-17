<?php
// This will be included in public pages
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Luxury Salon | Premium Beauty Experience</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="assets/css/image-upload.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #8A6FDF;
            --secondary: #FF8A8C;
            --accent: #FFD166;
            --dark: #2D3047;
            --light: #F8F9FA;
            --gray: #6C757D;
            --transition: all 0.3s ease;
            --shadow: 0 10px 30px rgba(0,0,0,0.08);
            --radius: 15px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            line-height: 1.6;
            color: var(--dark);
            background: var(--light);
        }
        
        /* Header Styles */
        .header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            box-shadow: var(--shadow);
        }
        
        .header-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--dark);
            text-decoration: none;
        }
        
        .logo span {
            color: var(--primary);
        }
        
        .nav-links {
            display: flex;
            gap: 2rem;
            list-style: none;
        }
        
        .nav-links a {
            color: var(--dark);
            text-decoration: none;
            font-weight: 500;
            position: relative;
            padding: 0.5rem 0;
        }
        
        .nav-links a::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--primary);
            transition: var(--transition);
        }
        
        .nav-links a:hover::after,
        .nav-links a.active::after {
            width: 100%;
        }
        
        .nav-links a.active {
            color: var(--primary);
        }
        
        .btn-book {
            background: linear-gradient(135deg, var(--primary), #7B5DC9);
            color: white;
            padding: 0.8rem 2rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-block;
            animation: slideInRight 0.6s ease-out;
        }
        
        .btn-book:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(138, 111, 223, 0.4);
        }
        
        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--dark);
            cursor: pointer;
            transition: all 0.3s ease;
            animation: slideInLeft 0.6s ease-out;
        }
        
        .mobile-menu-btn:hover {
            color: var(--primary);
            transform: scale(1.1);
        }
        
        /* Hero Section */
        .hero {
            min-height: 100vh;
            background: linear-gradient(rgba(45, 48, 71, 0.85), rgba(45, 48, 71, 0.85)), 
                        url('assets/images/hero-bg.jpg') center/cover no-repeat fixed;
            color: white;
            display: flex;
            align-items: center;
            padding: 8rem 2rem 2rem;
        }
        
        .hero-content {
            max-width: 1200px;
            margin: 0 auto;
            width: 100%;
            animation: slideUp 0.8s ease-out;
        }
        
        .hero h1 {
            font-size: 4rem;
            font-weight: 300;
            line-height: 1.2;
            margin-bottom: 1rem;
            animation: slideInLeft 0.8s ease-out;
        }
        
        .hero h1 strong {
            font-weight: 700;
            background: linear-gradient(135deg, var(--accent), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            animation: slideInRight 1s ease-out;
        }
        
        .hero p {
            font-size: 1.2rem;
            max-width: 600px;
            margin-bottom: 2rem;
            opacity: 0.9;
            animation: fadeIn 1.2s ease-out;
        }
        
        /* Responsive Header */
        @media (max-width: 768px) {
            .header-container {
                padding: 0.8rem 1rem;
            }
            
            .logo {
                font-size: 1.4rem;
            }
            
            .mobile-menu-btn {
                display: block;
            }
            
            .nav-links {
                display: none;
                position: fixed;
                top: 70px;
                left: 0;
                right: 0;
                width: 100%;
                background: white;
                flex-direction: column;
                padding: 1.5rem;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
                z-index: 999;
                max-height: calc(100vh - 70px);
                overflow-y: auto;
                animation: slideDown 0.4s ease-out;
            }
            
            .nav-links.active {
                display: flex;
            }
            
            .nav-links li {
                margin: 0.8rem 0;
            }
            
            .nav-links a {
                display: block;
                padding: 0.8rem 0;
                border-bottom: 1px solid #e9ecef;
            }
            
            .nav-links a::after {
                height: 3px;
                border-radius: 2px;
            }
            
            .hero {
                min-height: 70vh;
                padding: 8rem 1.5rem 2rem;
                background-attachment: scroll;
            }
            
            .hero h1 {
                font-size: 2.5rem;
            }
            
            .hero p {
                font-size: 1rem;
            }
        }
        
        @media (max-width: 480px) {
            .header {
                position: sticky;
                top: 0;
            }
            
            .header-container {
                padding: 0.7rem 0.8rem;
            }
            
            .logo {
                font-size: 1.2rem;
            }
            
            .btn-book {
                display: none;
            }
            
            .nav-links {
                padding: 1rem;
                top: 60px;
            }
            
            .nav-links li {
                margin: 0.6rem 0;
            }
            
            .nav-links a {
                padding: 0.6rem 0;
                font-size: 0.95rem;
            }
            
            .hero {
                min-height: 60vh;
                padding: 6rem 1rem 2rem;
            }
            
            .hero h1 {
                font-size: 1.8rem;
                font-weight: 400;
            }
            
            .hero h1 strong {
                font-weight: 700;
            }
            
            .hero p {
                font-size: 0.95rem;
                margin-bottom: 1.5rem;
            }
        }
        
        /* Slidedown Animation */
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Slideright Animation */
        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        /* Slideleft Animation */
        @keyframes slideInLeft {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        /* Slideup Animation */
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
        
        /* Fade In Animation */
        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="header-container">
            <a href="index.php" class="logo">Elegance<span>SALON</span></a>
            
            <button class="mobile-menu-btn" id="mobileMenuBtn">
                <i class="fas fa-bars"></i>
            </button>
            
            <nav>
                <ul class="nav-links" id="navLinks">
                    <li><a href="index.php" class="<?php echo $currentPage == 'index.php' ? 'active' : ''; ?>">Home</a></li>
                    <li><a href="about.php" class="<?php echo $currentPage == 'about.php' ? 'active' : ''; ?>">About</a></li>
                    <li><a href="services.php" class="<?php echo $currentPage == 'services.php' ? 'active' : ''; ?>">Services</a></li>
                    <li><a href="stylists.php" class="<?php echo $currentPage == 'stylists.php' ? 'active' : ''; ?>">Stylists</a></li>
                    <li><a href="booking.php" class="<?php echo $currentPage == 'booking.php' ? 'active' : ''; ?>">Booking</a></li>
                    <li><a href="contact.php" class="<?php echo $currentPage == 'contact.php' ? 'active' : ''; ?>">Contact</a></li>
                </ul>
            </nav>
            
            <a href="login.php" class="btn-book">Login</a>
        </div>
    </header>
    
    <main>