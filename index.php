<?php
require_once 'config/db_connection.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay Commonwealth Emergency Communication Hub</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" 
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" 
        crossorigin=""/>
    <style>
        :root {
            --primary-color: #d5a6bd;
            --primary-dark: #b58ba5;
            --primary-light: #f0e1e9;
            --secondary-color: #8a7ea6;
            --accent-color: #a6c1d5;
            --alert-color: #d5a6a6;
            --text-color: #333344;
            --text-light: #666677;
            --background-color: #f9f7fa;
            --card-bg: rgba(255, 255, 255, 0.92);
            --glass-border: rgba(213, 166, 189, 0.25);
            --glass-shadow: 0 8px 32px 0 rgba(213, 166, 189, 0.15);
            --card-shadow: 0 20px 60px -5px rgba(213, 166, 189, 0.15);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            color: var(--text-color);
            line-height: 1.6;
            min-height: 100vh;
            overflow-x: hidden;
            background: linear-gradient(135deg, #f9f7fa 0%, #f5f3f8 50%, #f7f2f6 100%);
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Enhanced header with glassmorphism */
        header {
            padding: 20px 0;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            backdrop-filter: blur(16px) saturate(180%);
            -webkit-backdrop-filter: blur(16px) saturate(180%);
            background-color: rgba(255, 255, 255, 0.92);
            border-bottom: 1px solid var(--glass-border);
            box-shadow: 0 8px 32px rgba(213, 166, 189, 0.1);
            transition: all 0.3s ease;
        }

        header.scrolled {
            padding: 15px 0;
            background-color: rgba(255, 255, 255, 0.97);
            box-shadow: 0 8px 40px rgba(213, 166, 189, 0.15);
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logo-icon {
            width: 60px;
            height: 60px;
            border-radius: 20%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            box-shadow: 0 8px 25px rgba(213, 166, 189, 0.3);
            background: #FFFF;
            transition: all 0.3s ease;
        }

        .logo-icon img {
            width: 120px;
            height: 120px;
            object-fit: contain;
        }

        .logo-icon:hover {
            transform: scale(1.05);
        }

        .logo-text h1 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-color);
        }

        .logo-text p {
            font-size: 0.8rem;
            color: var(--text-light);
        }

        .nav-buttons {
            display: flex;
            gap: 15px;
        }

        .btn {
            padding: 10px 25px;
            border-radius: 50px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            font-size: 0.9rem;
            border: none;
        }

        .btn-login {
            background: transparent;
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
        }

        .btn-register {
            background: var(--primary-color);
            color: white;
            border: 2px solid var(--primary-color);
            box-shadow: 0 8px 20px rgba(213, 166, 189, 0.3);
        }

        .btn-login:hover {
            background: var(--primary-light);
            transform: translateY(-2px);
        }

        .btn-register:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(213, 166, 189, 0.4);
        }

        /* Emergency Alert Banner */
        .alert-banner {
            background: linear-gradient(135deg, var(--alert-color), #c99a9a);
            color: white;
            padding: 15px 0;
            margin-top: 100px;
            display: none;
        }

        .alert-banner.active {
            display: block;
            animation: slideDown 0.5s ease;
        }

        @keyframes slideDown {
            from {
                transform: translateY(-100%);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .alert-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .alert-icon {
            font-size: 24px;
            animation: pulse 1.5s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        /* Hero Section */
        .hero {
            padding: 150px 0 100px;
            text-align: center;
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, rgba(249, 247, 250, 0.95) 0%, rgba(245, 243, 248, 0.9) 50%, rgba(247, 242, 246, 0.95) 100%);
        }

        .hero-bg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            opacity: 0.15;
        }

        .hero-bg::before {
            content: '';
            position: absolute;
            width: 400px;
            height: 400px;
            border-radius: 50%;
            background: var(--primary-color);
            top: 5%;
            left: 5%;
            filter: blur(100px);
        }

        .hero-bg::after {
            content: '';
            position: absolute;
            width: 400px;
            height: 400px;
            border-radius: 50%;
            background: var(--secondary-color);
            bottom: 5%;
            right: 5%;
            filter: blur(100px);
        }

        .hero h1 {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 20px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            line-height: 1.2;
            letter-spacing: -1px;
        }

        .hero p {
            font-size: 1.2rem;
            max-width: 700px;
            margin: 0 auto 40px;
            color: var(--text-light);
        }

        .emergency-quick-access {
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
            margin-top: 40px;
        }

        .emergency-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 25px;
            background: var(--card-bg);
            border-radius: 20px;
            backdrop-filter: blur(16px) saturate(180%);
            -webkit-backdrop-filter: blur(16px) saturate(180%);
            border: 1px solid var(--glass-border);
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
            text-decoration: none;
            color: var(--text-color);
            min-width: 180px;
        }

        .emergency-btn:hover {
            transform: translateY(-8px);
            box-shadow: 0 30px 60px rgba(213, 166, 189, 0.15);
        }

        .emergency-btn.fire {
            border-top: 5px solid var(--alert-color);
        }

        .emergency-btn.police {
            border-top: 5px solid var(--secondary-color);
        }

        .emergency-btn.medical {
            border-top: 5px solid var(--accent-color);
        }

        .emergency-btn.disaster {
            border-top: 5px solid #a6b8d5;
        }

        .emergency-btn i {
            font-size: 40px;
            margin-bottom: 15px;
        }

        .emergency-btn.fire i { color: var(--alert-color); }
        .emergency-btn.police i { color: var(--secondary-color); }
        .emergency-btn.medical i { color: var(--accent-color); }
        .emergency-btn.disaster i { color: #a6b8d5; }

        /* Services Section */
        .services {
            padding: 120px 0;
        }

        .section-title {
            text-align: center;
            margin-bottom: 70px;
        }

        .section-title h2 {
            font-size: 2.8rem;
            font-weight: 800;
            color: var(--text-color);
            margin-bottom: 15px;
            position: relative;
            display: inline-block;
        }

        .section-title h2::after {
            content: '';
            position: absolute;
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 5px;
            background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
            border-radius: 3px;
        }

        .section-title p {
            font-size: 1.1rem;
            color: var(--text-light);
            max-width: 600px;
            margin: 0 auto;
        }

        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 35px;
        }

        .service-card {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 35px;
            backdrop-filter: blur(16px) saturate(180%);
            -webkit-backdrop-filter: blur(16px) saturate(180%);
            border: 1px solid var(--glass-border);
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            height: 100%;
            position: relative;
            overflow: hidden;
        }

        .service-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 6px;
            background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
        }

        .service-card:hover {
            transform: translateY(-12px);
            box-shadow: 0 30px 60px rgba(213, 166, 189, 0.2);
            border-color: var(--primary-light);
        }

        .service-icon {
            width: 75px;
            height: 75px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-light), #f0e1e9);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 25px;
            color: var(--primary-color);
            font-size: 32px;
            box-shadow: 0 10px 25px rgba(213, 166, 189, 0.15);
            transition: all 0.3s ease;
        }

        .service-card:hover .service-icon {
            transform: scale(1.15);
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            box-shadow: 0 15px 35px rgba(213, 166, 189, 0.3);
        }

        .service-card h3 {
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 15px;
            color: var(--text-color);
        }

        .service-card p {
            color: var(--text-light);
            margin-bottom: 20px;
            flex-grow: 1;
        }

        .service-link {
            color: var(--primary-color);
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s ease;
        }

        .service-link:hover {
            gap: 15px;
        }

        /* Live Alerts Section */
        .alerts-section {
            padding: 120px 0;
            background: linear-gradient(135deg, rgba(249, 247, 250, 0.9) 0%, rgba(240, 237, 245, 0.9) 100%);
        }

        .alerts-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .alert-card {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: var(--card-shadow);
            border-left: 5px solid var(--alert-color);
            transition: all 0.3s ease;
        }

        .alert-card.critical {
            border-left-color: var(--alert-color);
        }

        .alert-card.warning {
            border-left-color: #d5bca6;
        }

        .alert-card.info {
            border-left-color: var(--secondary-color);
        }

        .alert-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .alert-type {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .alert-type.critical {
            background: #f0e1e9;
            color: var(--primary-dark);
        }

        .alert-type.warning {
            background: #f0e9e1;
            color: #b59a7a;
        }

        .alert-type.info {
            background: #e9e1f0;
            color: var(--secondary-color);
        }

        /* Map Section */
        .map-section {
            padding: 120px 0;
            background: linear-gradient(135deg, #f9f7fa 0%, #f0e9f2 100%);
        }

        .map-container {
            display: flex;
            gap: 50px;
            align-items: center;
        }

        .map-info {
            flex: 1;
        }

        .map-info h2 {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 20px;
            color: var(--text-color);
            position: relative;
            display: inline-block;
        }

        .map-info h2::after {
            content: '';
            position: absolute;
            bottom: -15px;
            left: 0;
            width: 100px;
            height: 5px;
            background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
            border-radius: 3px;
        }

        .map-info p {
            color: var(--text-light);
            margin-bottom: 35px;
        }

        .contact-details {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 30px;
            backdrop-filter: blur(16px) saturate(180%);
            -webkit-backdrop-filter: blur(16px) saturate(180%);
            border: 1px solid var(--glass-border);
            box-shadow: var(--card-shadow);
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 18px;
            margin-bottom: 20px;
        }

        .contact-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-light), #f0e1e9);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-color);
            box-shadow: 0 8px 20px rgba(213, 166, 189, 0.15);
            font-size: 20px;
            flex-shrink: 0;
        }

        .contact-text h4 {
            font-size: 1.05rem;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .contact-text p {
            font-size: 0.95rem;
            color: var(--text-light);
            margin: 0;
        }

        .emergency-contacts {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 25px;
        }

        .contact-number {
            background: linear-gradient(135deg, var(--primary-light), #f7f2f6);
            padding: 15px;
            border-radius: 12px;
            text-align: center;
            border: 1px solid #e5dbe3;
        }

        .contact-number h5 {
            color: var(--secondary-color);
            margin-bottom: 5px;
            font-size: 0.9rem;
        }

        .contact-number p {
            font-weight: 700;
            color: var(--text-color);
            font-size: 1.1rem;
            margin: 0;
        }

        .map-wrapper {
            flex: 1;
            height: 450px;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--glass-border);
        }

        #map {
            width: 100%;
            height: 100%;
        }

        /* Footer */
        footer {
            background: linear-gradient(135deg, #2a2838, #1a1828);
            color: #f9f7fa;
            padding: 80px 0 40px;
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 50px;
            margin-bottom: 50px;
        }

        .footer-column h3 {
            font-size: 1.4rem;
            margin-bottom: 25px;
            position: relative;
            padding-bottom: 12px;
            font-weight: 700;
        }

        .footer-column h3::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 4px;
            background: var(--primary-color);
            border-radius: 2px;
        }

        .footer-links {
            list-style: none;
        }

        .footer-links li {
            margin-bottom: 12px;
        }

        .footer-links a {
            color: rgba(249, 247, 250, 0.8);
            text-decoration: none;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .footer-links a:hover {
            color: var(--primary-color);
            transform: translateX(6px);
        }

        .footer-bottom {
            text-align: center;
            padding-top: 35px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.95rem;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(213, 166, 189, 0.95);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(4px);
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideUp {
            from {
                transform: translateY(30px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .modal-content {
            background: var(--card-bg);
            border-radius: 20px;
            width: 90%;
            max-width: 550px;
            padding: 50px 40px;
            text-align: center;
            position: relative;
            box-shadow: 0 30px 80px rgba(213, 166, 189, 0.3);
            animation: slideUp 0.3s ease;
        }

        .modal-content button {
            position: absolute;
            top: 20px;
            right: 20px;
            background: none;
            border: none;
            font-size: 28px;
            color: var(--text-light);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .modal-content button:hover {
            color: var(--primary-color);
            transform: scale(1.2);
        }

        .modal-content h3 {
            color: var(--text-color);
            margin-bottom: 15px;
            font-size: 2rem;
        }

        .modal-content p {
            color: var(--text-light);
            margin-bottom: 25px;
        }

        .loading-bar {
            width: 100%;
            height: 5px;
            background: #e5dbe3;
            border-radius: 3px;
            overflow: hidden;
            margin-top: 20px;
        }

        #loadingBar {
            width: 0%;
            height: 100%;
            background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
            transition: width 1.5s ease-in-out;
        }

        .spinner {
            font-size: 70px;
            color: var(--primary-color);
            margin-bottom: 25px;
            animation: spin 2s linear infinite;
        }

        /* Responsive Design */
        @media (max-width: 992px) {
            .hero h1 {
                font-size: 2.8rem;
            }
            
            .map-container {
                flex-direction: column;
                gap: 40px;
            }
            
            .map-info, .map-wrapper {
                width: 100%;
            }

            .services-grid {
                grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .hero {
                padding: 140px 0 70px;
            }

            .hero h1 {
                font-size: 2.2rem;
            }
            
            .hero p {
                font-size: 1rem;
            }
            
            .emergency-quick-access {
                flex-direction: column;
                align-items: center;
            }
            
            .section-title h2 {
                font-size: 2rem;
            }
            
            .header-content {
                flex-direction: column;
                gap: 20px;
            }
            
            .nav-buttons {
                width: 100%;
                justify-content: center;
            }

            .services-grid {
                grid-template-columns: 1fr;
            }

            .footer-content {
                gap: 30px;
            }
        }

        @media (max-width: 576px) {
            .hero {
                padding: 120px 0 60px;
            }

            .hero h1 {
                font-size: 1.8rem;
            }
            
            .services-grid {
                grid-template-columns: 1fr;
            }
            
            .service-card {
                padding: 25px;
            }

            .map-wrapper {
                height: 350px;
            }

            .modal-content {
                width: 95%;
                padding: 40px 25px;
            }

            .modal-content h3 {
                font-size: 1.6rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <div class="logo-icon">
                         <img src="img/ecsnobg.png" alt="Barangay Commonwealth Emergency Hub Logo">
                        </div>
                    <div class="logo-text">
                        <h1>Barangay Commonwealth</h1>
                        <p>Emergency Communication Hub</p>
                    </div>
                </div>
                <div class="nav-buttons">
                    <a href="login/login.php" class="btn btn-login">Login</a>
                    <a href="login/register.php" class="btn btn-register">Register</a>
                </div>
            </div>
        </div>
    </header>

    <!-- Emergency Alert Banner -->
    <div class="alert-banner" id="emergencyAlert">
        <div class="container">
            <div class="alert-content">
                <div style="display: flex; align-items: center; gap: 15px;">
                    <div class="alert-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div>
                        <strong id="alertTitle">Emergency Alert</strong>
                        <span id="alertMessage">Loading emergency alerts...</span>
                    </div>
                </div>
                <button onclick="dismissAlert()" style="background: none; border: none; color: white; cursor: pointer;">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-bg"></div>
        <div class="container">
            <h1>Your Emergency Communication Center</h1>
            <p>Centralized emergency response coordination, real-time alerts, and community safety communications for Barangay Commonwealth</p>
            
            <div class="emergency-quick-access">
                <a href="report-incident.php" class="emergency-btn fire">
                    <i class="fas fa-fire"></i>
                    <span>Report Fire</span>
                </a>
                <a href="report-incident.php?type=police" class="emergency-btn police">
                    <i class="fas fa-shield-alt"></i>
                    <span>Police Assistance</span>
                </a>
                <a href="report-incident.php?type=medical" class="emergency-btn medical">
                    <i class="fas fa-ambulance"></i>
                    <span>Medical Emergency</span>
                </a>
                <a href="report-incident.php?type=disaster" class="emergency-btn disaster">
                    <i class="fas fa-house-flood-water"></i>
                    <span>Disaster Response</span>
                </a>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section class="services" id="services">
        <div class="container">
            <div class="section-title">
                <h2>Emergency Services</h2>
                <p>Comprehensive emergency communication and response services for the Barangay Commonwealth community</p>
            </div>
            <div class="services-grid">
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <h3>Emergency Reporting</h3>
                    <p>Report emergencies including fires, medical incidents, crimes, and natural disasters through our unified reporting system.</p>
                    <a href="report-incident.php" class="service-link">
                        Report Emergency <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-bullhorn"></i>
                    </div>
                    <h3>Live Alerts & Updates</h3>
                    <p>Receive real-time emergency alerts, traffic advisories, weather warnings, and community safety updates.</p>
                    <a href="#alerts" class="service-link">
                        View Alerts <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-map-marked-alt"></i>
                    </div>
                    <h3>Emergency Resources</h3>
                    <p>Access maps of emergency facilities, evacuation centers, hospitals, and safe zones in your area.</p>
                    <a href="#" class="service-link">
                        View Resources <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3>Community Response</h3>
                    <p>Join our community emergency response team and participate in safety training programs.</p>
                    <a href="volunteer-application.php" class="service-link">
                        Get Involved <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-phone-volume"></i>
                    </div>
                    <h3>Emergency Contacts</h3>
                    <p>Quick access to all emergency services including fire, police, medical, and disaster response teams.</p>
                    <a href="#contacts" class="service-link">
                        View Contacts <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Live Alerts Section -->
    <section class="alerts-section" id="alerts">
        <div class="container">
            <div class="section-title">
                <h2>Live Emergency Alerts</h2>
                <p>Real-time updates on emergencies and important community notifications</p>
            </div>
            
            <div class="alerts-container">
                <div class="alert-card critical">
                    <div class="alert-header">
                        <h4>Fire Alert - High Risk Area</h4>
                        <span class="alert-type critical">CRITICAL</span>
                    </div>
                    <p>Fire reported near Commonwealth Market. Avoid the area. Fire trucks en route.</p>
                    <small><i class="far fa-clock"></i> Updated 15 minutes ago</small>
                </div>
                
                <div class="alert-card warning">
                    <div class="alert-header">
                        <h4>Traffic Advisory</h4>
                        <span class="alert-type warning">WARNING</span>
                    </div>
                    <p>Road closure on Commonwealth Avenue due to emergency response operations. Use alternate routes.</p>
                    <small><i class="far fa-clock"></i> Updated 1 hour ago</small>
                </div>
                
                <div class="alert-card info">
                    <div class="alert-header">
                        <h4>Weather Update</h4>
                        <span class="alert-type info">INFO</span>
                    </div>
                    <p>Heavy rainfall expected tonight. Prepare for possible flooding in low-lying areas.</p>
                    <small><i class="far fa-clock"></i> Updated 3 hours ago</small>
                </div>
            </div>
        </div>
    </section>

    <!-- Map & Contacts Section -->
    <section class="map-section" id="contacts">
        <div class="container">
            <div class="map-container">
                <div class="map-info">
                    <h2>Emergency Contacts & Locations</h2>
                    <p>Find emergency services and contact information for immediate assistance in Barangay Commonwealth.</p>
                    
                    <div class="contact-details">
                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div class="contact-text">
                                <h4>Command Center</h4>
                                <p>Barangay Commonwealth Emergency Hub, Commonwealth Ave, Quezon City</p>
                            </div>
                        </div>
                        
                        <div class="emergency-contacts">
                            <div class="contact-number">
                                <h5>National Emergency</h5>
                                <p>911</p>
                            </div>
                            <div class="contact-number">
                                <h5>Fire Department</h5>
                                <p>160</p>
                            </div>
                            <div class="contact-number">
                                <h5>Police</h5>
                                <p>117</p>
                            </div>
                            <div class="contact-number">
                                <h5>Medical</h5>
                                <p>1669</p>
                            </div>
                        </div>
                        
                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="contact-text">
                                <h4>Operation Hours</h4>
                                <p>24/7 Emergency Response & Monitoring</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="map-wrapper">
                    <div id="map"></div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-column">
                    <h3>Quick Links</h3>
                    <ul class="footer-links">
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Home</a></li>
                        <li><a href="#services"><i class="fas fa-chevron-right"></i> Services</a></li>
                        <li><a href="#alerts"><i class="fas fa-chevron-right"></i> Live Alerts</a></li>
                        <li><a href="#contacts"><i class="fas fa-chevron-right"></i> Contacts</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3>Emergency Services</h3>
                    <ul class="footer-links">
                        <li><a href="report-incident.php"><i class="fas fa-chevron-right"></i> Report Emergency</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Fire Response</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Police Assistance</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Medical Emergency</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3>Resources</h3>
                    <ul class="footer-links">
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Evacuation Centers</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Safety Guidelines</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Emergency Kit Checklist</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Disaster Preparedness</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3>Connect With Us</h3>
                    <ul class="footer-links">
                        <li><a href="#"><i class="fab fa-facebook-f"></i> Facebook</a></li>
                        <li><a href="#"><i class="fab fa-twitter"></i> Twitter</a></li>
                        <li><a href="#"><i class="fab fa-telegram"></i> Telegram</a></li>
                        <li><a href="#"><i class="fas fa-sms"></i> SMS Alerts</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2025 Barangay Commonwealth Emergency Communication Hub. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
            crossorigin=""></script>
    
    <script>
        function initMap() {
            const barangayCommonwealth = [14.697802050250742, 121.08813188818199];
            const map = L.map('map').setView(barangayCommonwealth, 15);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);
            
            // Add multiple emergency service markers
            const emergencyServices = [
                {
                    coords: [14.697802050250742, 121.08813188818199],
                    type: 'command',
                    title: 'Emergency Command Center',
                    description: 'Main emergency coordination hub'
                },
                {
                    coords: [14.700, 121.090],
                    type: 'fire',
                    title: 'Fire Station #1',
                    description: 'Primary fire response unit'
                },
                {
                    coords: [14.695, 121.086],
                    type: 'hospital',
                    title: 'Commonwealth Hospital',
                    description: '24/7 Emergency medical services'
                },
                {
                    coords: [14.699, 121.085],
                    type: 'police',
                    title: 'Police Station',
                    description: 'Local police headquarters'
                }
            ];
            
            emergencyServices.forEach(service => {
                let iconColor, iconClass;
                
                switch(service.type) {
                    case 'fire':
                        iconColor = 'var(--alert-color)';
                        iconClass = 'fa-fire';
                        break;
                    case 'hospital':
                        iconColor = 'var(--accent-color)';
                        iconClass = 'fa-hospital';
                        break;
                    case 'police':
                        iconColor = 'var(--secondary-color)';
                        iconClass = 'fa-shield-alt';
                        break;
                    default:
                        iconColor = 'var(--primary-color)';
                        iconClass = 'fa-broadcast-tower';
                }
                
                const icon = L.divIcon({
                    className: 'custom-marker',
                    html: `<div style="background: ${iconColor}; width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 3px solid white; box-shadow: 0 4px 12px rgba(0,0,0,0.2);"><i class="fas ${iconClass}" style="color: white; font-size: 16px;"></i></div>`,
                    iconSize: [35, 35],
                    iconAnchor: [17.5, 17.5]
                });
                
                const marker = L.marker(service.coords, {icon: icon}).addTo(map);
                const popupContent = `
                    <div style="padding: 12px; max-width: 280px;">
                        <h3 style="margin: 0 0 10px; color: ${iconColor}; font-size: 1.1rem;">${service.title}</h3>
                        <p style="margin: 0; color: #333; font-weight: 500;">${service.description}</p>
                        <p style="margin: 10px 0 0; color: #666;">Emergency Hotline: <strong>911</strong></p>
                    </div>
                `;
                marker.bindPopup(popupContent);
            });
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            initMap();
            
            // Header scroll effect
            window.addEventListener('scroll', function() {
                const header = document.querySelector('header');
                if (window.scrollY > 50) {
                    header.classList.add('scrolled');
                } else {
                    header.classList.remove('scrolled');
                }
            });
            
            // Check for emergency alerts
            checkEmergencyAlerts();
            
            // Simulate real-time alert updates
            setInterval(checkEmergencyAlerts, 30000); // Check every 30 seconds
        });
        
        function checkEmergencyAlerts() {
            // In a real application, this would fetch from an API
            const alerts = [
                {title: "Fire Alert", message: "High temperature warning in district 5", level: "warning"},
                {title: "Flood Warning", message: "Heavy rainfall expected - prepare evacuation plans", level: "critical"},
                null // No active alert
            ];
            
            const randomAlert = alerts[Math.floor(Math.random() * alerts.length)];
            
            if (randomAlert) {
                showEmergencyAlert(randomAlert.title, randomAlert.message, randomAlert.level);
            } else {
                dismissAlert();
            }
        }
        
        function showEmergencyAlert(title, message, level) {
            const alertBanner = document.getElementById('emergencyAlert');
            const alertTitle = document.getElementById('alertTitle');
            const alertMessage = document.getElementById('alertMessage');
            
            alertTitle.textContent = title;
            alertMessage.textContent = message;
            
            // Set color based on level
            if (level === 'critical') {
                alertBanner.style.background = 'linear-gradient(135deg, var(--alert-color), #c99a9a)';
            } else if (level === 'warning') {
                alertBanner.style.background = 'linear-gradient(135deg, #d5bca6, #c9b09a)';
            }
            
            alertBanner.classList.add('active');
        }
        
        function dismissAlert() {
            const alertBanner = document.getElementById('emergencyAlert');
            alertBanner.classList.remove('active');
        }
    </script>
</body>
</html>