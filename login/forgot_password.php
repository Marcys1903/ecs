<?php
session_start();
require_once '../config/db_connection.php';
require_once '../includes/functions.php';

// Security headers
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline';");

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// CSRF token generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errors = [];
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // CSRF token validation
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $errors['general'] = "Security validation failed. Please try again.";
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } else {
        $email = isset($_POST['email']) ? sanitize_input($_POST['email']) : '';
        
        // Validation
        if (empty($email)) {
            $errors['email'] = "Email is required";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = "Please enter a valid email address";
        }
        
        // If no errors, process the request
        if (empty($errors)) {
            try {
                // Check if user exists
                $stmt = $pdo->prepare("SELECT id, first_name, email FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($user) {
                    // Generate reset token
                    $reset_token = bin2hex(random_bytes(32));
                    $token_expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
                    
                    // Store token in database
                    $stmt = $pdo->prepare("UPDATE users SET reset_token = ?, token_expiry = ? WHERE email = ?");
                    if ($stmt->execute([$reset_token, $token_expiry, $email])) {
                        // Send reset email
                        $reset_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset_password.php?token=" . $reset_token;
                        
                        if (send_password_reset_email($email, $user['first_name'], $reset_link)) {
                            $success_message = "Password reset instructions have been sent to your email. Please check your inbox and spam folder.";
                        } else {
                            $errors['general'] = "Failed to send reset email. Please try again.";
                        }
                    } else {
                        $errors['general'] = "Failed to generate reset token. Please try again.";
                    }
                } else {
                    // For security, don't reveal if email exists or not
                    $success_message = "If your email exists in our system, you will receive password reset instructions shortly.";
                }
            } catch (PDOException $e) {
                error_log("Forgot password error: " . $e->getMessage());
                $errors['general'] = "An error occurred. Please try again.";
            }
        }
        
        // Regenerate CSRF token after form submission
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Barangay Commonwealth Emergency Hub</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        :root {
            --primary-color: #d5a6bd;
            --primary-dark: #b58ba5;
            --secondary-color: #8a7ea6;
            --secondary-dark: #736890;
            --background-color: #f9f7fa;
            --text-color: #333344;
            --text-light: #666677;
            --border-color: #e5dbe3;
            --card-bg: #ffffff;
            --sidebar-bg: #ffffff;
            
            /* Icon colors */
            --icon-red: #d5a6a6;
            --icon-blue: #a6c1d5;
            --icon-green: #a6d5c1;
            --icon-purple: #8a7ea6;
            --icon-indigo: #736890;
            --icon-cyan: #a6d5d5;
            --icon-orange: #d5bca6;
            --icon-pink: #d5a6bd;
            --icon-teal: #a6d5c8;
            
            /* Icon background colors */
            --icon-bg-red: #f0e1e1;
            --icon-bg-blue: #e1ecf0;
            --icon-bg-green: #e1f0e9;
            --icon-bg-purple: #e9e1f0;
            --icon-bg-indigo: #e1e1f0;
            --icon-bg-cyan: #e1f0f0;
            --icon-bg-orange: #f0e9e1;
            --icon-bg-pink: #f0e1e9;
            --icon-bg-teal: #e1f0ec;
            
            /* Chart colors */
            --chart-red: #d5a6a6;
            --chart-orange: #d5bca6;
            --chart-green: #a6d5c1;
            --chart-blue: #a6c1d5;
            --chart-purple: #8a7ea6;
            --chart-pink: #d5a6bd;
        }
        
        /* Dark mode variables */
        .dark-mode {
            --background-color: #0f172a;
            --text-color: #f1f5f9;
            --text-light: #94a3b8;
            --border-color: #334155;
            --card-bg: #1e293b;
            --sidebar-bg: #1e293b;
        }
        
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 50%, var(--secondary-dark) 100%);
            position: relative;
            overflow-x: hidden;
            transition: all 0.6s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        /* Enhanced animated background with mesh gradient effect */
        .bg-decoration {
            position: fixed;
            border-radius: 50%;
            opacity: 0.15;
            z-index: 0;
            pointer-events: none;
            filter: blur(80px);
        }
        
        .bg-decoration-1 {
            width: 700px;
            height: 700px;
            background: radial-gradient(circle, var(--icon-green) 0%, transparent 70%);
            top: -250px;
            left: -250px;
            animation: float 25s ease-in-out infinite;
        }
        
        .bg-decoration-2 {
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, var(--icon-blue) 0%, transparent 70%);
            bottom: -150px;
            right: -150px;
            animation: float 20s ease-in-out infinite reverse;
        }
        
        .bg-decoration-3 {
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, var(--icon-purple) 0%, transparent 70%);
            top: 40%;
            left: 20%;
            animation: float 30s ease-in-out infinite;
        }
        
        .bg-decoration-4 {
            width: 350px;
            height: 350px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.4) 0%, transparent 70%);
            top: 60%;
            right: 25%;
            animation: float 22s ease-in-out infinite reverse;
        }
        
        @keyframes float {
            0%, 100% { transform: translate(0, 0) scale(1) rotate(0deg); }
            33% { transform: translate(60px, -60px) scale(1.15) rotate(120deg); }
            66% { transform: translate(-40px, 40px) scale(0.85) rotate(240deg); }
        }
        
        /* Enhanced watermark with glow effect */
        .watermark-logo {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 700px;
            height: 700px;
            opacity: 0.12;
            z-index: 0;
            pointer-events: none;
            transition: opacity 0.6s ease;
            animation: floatWatermark 25s ease-in-out infinite;
            filter: drop-shadow(0 0 60px rgba(213, 166, 189, 0.3));
        }
        
        @keyframes floatWatermark {
            0%, 100% { transform: translate(-50%, -50%) scale(1) rotate(0deg); }
            50% { transform: translate(-50%, -52%) scale(1.08) rotate(5deg); }
        }
        
        /* Enhanced dark mode toggle with gradient */
        .dark-mode-toggle {
            position: fixed;
            top: 40px;
            right: 20px;
            background: linear-gradient(135deg, rgba(213, 166, 189, 0.25), rgba(181, 139, 165, 0.25));
            backdrop-filter: blur(15px);
            border: 2px solid rgba(255, 255, 255, 0.35);
            color: white;
            width: 55px;
            height: 55px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 22px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 1000;
            opacity: 0;
            animation: slideInRight 0.8s ease forwards 0.3s;
            box-shadow: 0 8px 25px rgba(0,0,0,0.3);
        }
        
        .dark-mode-toggle:hover {
            background: linear-gradient(135deg, rgba(213, 166, 189, 0.4), rgba(181, 139, 165, 0.4));
            transform: rotate(180deg) scale(1.15);
            box-shadow: 0 12px 35px rgba(213, 166, 189, 0.4);
        }
        
        .back-button {
            position: fixed;
            top: 20px;
            left: 20px;
            background: linear-gradient(135deg, rgba(213, 166, 189, 0.25), rgba(181, 139, 165, 0.25));
            backdrop-filter: blur(15px);
            border: 2px solid rgba(255, 255, 255, 0.35);
            color: white;
            padding: 14px 28px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 1000;
            opacity: 0;
            animation: slideInLeft 0.8s ease forwards 0.5s;
            box-shadow: 0 8px 25px rgba(0,0,0,0.3);
            font-size: 15px;
        }
        
        .back-button:hover {
            background: linear-gradient(135deg, rgba(213, 166, 189, 0.4), rgba(181, 139, 165, 0.4));
            transform: translateX(-8px);
            box-shadow: 0 12px 35px rgba(213, 166, 189, 0.4);
        }
        
        /* Enhanced left side branding with glass morphism */
        .logo-left {
            position: fixed;
            top: 50%;
            left: 180px;
            transform: translateY(-50%);
            z-index: 1;
            opacity: 0;
            animation: fadeInScale 1.2s ease forwards 1s;
            text-align: center;
        }
        
        .logo-left img {
            width: 280px;
            height: 280px;
            object-fit: contain;
            filter: drop-shadow(0 20px 50px rgba(0,0,0,0.5)) drop-shadow(0 0 30px rgba(213, 166, 189, 0.3));
            margin-bottom: 25px;
            animation: pulse 4s ease-in-out infinite;
        }
        
        .logo-left h1 {
            color: white;
            font-size: 56px;
            font-weight: 900;
            margin-bottom: 15px;
            text-shadow: 0 8px 30px rgba(0,0,0,0.6), 0 0 50px rgba(213, 166, 189, 0.4);
            letter-spacing: 4px;
            background: linear-gradient(135deg, #ffffff, #f0e1e9, #d5a6bd, #ffffff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            background-size: 200% 200%;
            animation: gradientShift 3s ease infinite;
            line-height: 1.1;
            text-transform: uppercase;
            font-family: 'Poppins', 'Inter', sans-serif;
        }
        
        @keyframes gradientShift {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }
        
        .logo-left .tagline {
            color: rgba(255, 255, 255, 0.95);
            font-size: 22px;
            font-weight: 600;
            margin-bottom: 45px;
            text-shadow: 0 3px 15px rgba(0,0,0,0.3);
            letter-spacing: 1px;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.9), rgba(255, 255, 255, 0.7));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .forgot-container {
            position: fixed;
            right: 100px;
            top: 50%;
            transform: translateY(-50%);
            width: 500px;
            background: var(--card-bg);
            backdrop-filter: blur(25px);
            border-radius: 45px 35px 45px 35px;
            padding: 45px 40px;
            box-shadow: 0 30px 80px rgba(0,0,0,0.3), 
                        0 0 0 1px rgba(255, 255, 255, 0.25),
                        inset 0 1px 0 rgba(255, 255, 255, 0.3);
            z-index: 10;
            opacity: 0;
            animation: slideInRight 1.2s ease forwards 1.5s;
            border: 1px solid rgba(255, 255, 255, 0.25);
            transition: all 0.6s ease;
            overflow-y: auto;
            max-height: 90vh;
            height: auto;
        }

        /* Add scrollbar styling back */
        .forgot-container::-webkit-scrollbar {
            width: 6px;
        }

        .forgot-container::-webkit-scrollbar-track {
            background: transparent;
        }

        .forgot-container::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 10px;
        }

        .forgot-container::-webkit-scrollbar-thumb:hover {
            background: var(--primary-dark);
        }
        
        /* Enhanced logo with bounce animation */
        .forgot-logo {
            text-align: center;
            margin-bottom: 15px;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 120px;
        }
        
        .forgot-logo img {
            width: 120px;
            height: 120px;
            object-fit: contain;
            filter: drop-shadow(0 8px 20px rgba(0,0,0,0.3)) drop-shadow(0 0 20px rgba(213, 166, 189, 0.2));
            animation: bounce 3s ease-in-out infinite;
        }
        
        @keyframes bounce {
            0%, 100% { transform: translateY(0) scale(1); }
            50% { transform: translateY(-15px) scale(1.05); }
        }
        
        .forgot-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .forgot-header h2 {
            color: var(--text-color);
            font-size: 32px;
            margin-bottom: 10px;
            font-weight: 800;
            transition: color 0.3s ease;
            background: linear-gradient(135deg, var(--text-color), var(--primary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .forgot-header p {
            color: var(--text-light);
            font-size: 15px;
            transition: color 0.3s ease;
            font-weight: 500;
        }
        
        .form-group {
            margin-bottom: 22px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: 700;
            color: var(--text-color);
            font-size: 14px;
            transition: color 0.3s ease;
            letter-spacing: 0.5px;
        }
        
        .input-wrapper {
            position: relative;
        }
        
        .input-wrapper i {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
            font-size: 16px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 2;
        }
        
        .form-group input {
            width: 100%;
            padding: 15px 20px 15px 50px;
            border: 2px solid var(--border-color);
            border-radius: 15px;
            font-size: 15px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            background: var(--card-bg);
            color: var(--text-color);
            font-weight: 500;
            text-align: left;
        }

        /* Add placeholder styling to ensure it's also left-aligned */
        .form-group input::placeholder {
            color: var(--text-light);
            opacity: 0.7;
            text-align: left;
        }

        .form-group input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 5px rgba(213, 166, 189, 0.15), 0 8px 20px rgba(213, 166, 189, 0.1);
            transform: translateY(-3px);
        }

        .form-group input:focus + .input-wrapper i {
            color: var(--primary-color);
            transform: translateY(-50%) scale(1.15);
        }
        
        /* Enhanced button with gradient and ripple effect */
        .btn-primary {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 50%, var(--secondary-dark) 100%);
            color: white;
            border: none;
            border-radius: 15px;
            font-size: 17px;
            font-weight: 800;
            cursor: pointer;
            transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 8px 25px rgba(213, 166, 189, 0.5);
            position: relative;
            overflow: hidden;
            letter-spacing: 1px;
        }
        
        .btn-primary::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.25);
            transform: translate(-50%, -50%);
            transition: width 0.8s, height 0.8s;
        }
        
        .btn-primary:hover::before {
            width: 400px;
            height: 400px;
        }
        
        .btn-primary:hover {
            transform: translateY(-4px);
            box-shadow: 0 15px 40px rgba(213, 166, 189, 0.6), 0 0 30px rgba(213, 166, 189, 0.3);
        }
        
        .btn-primary:active {
            transform: translateY(-2px);
        }
        
        .login-link {
            text-align: center;
            margin-top: 25px;
            color: var(--text-light);
            font-size: 14px;
            transition: color 0.3s ease;
            font-weight: 500;
        }
        
        .login-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 800;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .login-link a::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--primary-color);
            transition: width 0.3s ease;
        }
        
        .login-link a:hover::after {
            width: 100%;
        }
        
        .footer {
            text-align: center;
            margin-top: 25px;
            font-size: 13px;
            color: var(--text-light);
            transition: color 0.3s ease;
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        
        /* Enhanced error message */
        .error-message {
            color: #d5a6a6;
            background: linear-gradient(135deg, rgba(213, 166, 166, 0.15), rgba(213, 166, 166, 0.08));
            border: 2px solid rgba(213, 166, 166, 0.5);
            padding: 14px 18px;
            border-radius: 15px;
            margin-bottom: 22px;
            font-size: 14px;
            animation: shake 0.6s ease;
            box-shadow: 0 4px 15px rgba(213, 166, 166, 0.2);
            font-weight: 600;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-12px); }
            75% { transform: translateX(12px); }
        }
        
        /* Enhanced success message */
        .success-message {
            color: #a6d5c1;
            background: linear-gradient(135deg, rgba(166, 213, 193, 0.15), rgba(166, 213, 193, 0.08));
            border: 2px solid rgba(166, 213, 193, 0.5);
            padding: 14px 18px;
            border-radius: 15px;
            margin-bottom: 22px;
            font-size: 14px;
            animation: slideDown 0.6s ease;
            box-shadow: 0 4px 15px rgba(166, 213, 193, 0.2);
            font-weight: 600;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-25px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Instructions section */
        .instructions {
            margin: 25px 0;
            padding: 20px;
            background: linear-gradient(135deg, rgba(213, 166, 189, 0.08), rgba(181, 139, 165, 0.05));
            border-radius: 15px;
            border-left: 4px solid var(--primary-color);
        }
        
        .instructions h3 {
            color: var(--text-color);
            font-size: 16px;
            margin-bottom: 15px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .instructions p {
            color: var(--text-light);
            font-size: 14px;
            margin-bottom: 10px;
            font-weight: 500;
            padding-left: 5px;
        }
        
        .instructions p i {
            color: var(--primary-color);
            margin-right: 10px;
            font-size: 12px;
        }
        
        @keyframes slideInLeft {
            from {
                opacity: 0;
                transform: translateX(-60px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translate(60px, -50%);
            }
            to {
                opacity: 1;
                transform: translate(0, -50%);
            }
        }
        
        @keyframes fadeInScale {
            from {
                opacity: 0;
                transform: translateY(-50%) scale(0.85);
            }
            to {
                opacity: 1;
                transform: translateY(-50%) scale(1);
            }
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.08);
            }
        }
        
        /* Loading state */
        .btn-primary.loading {
            pointer-events: none;
            opacity: 0.7;
            position: relative;
        }

        .btn-primary.loading::after {
            content: "";
            position: absolute;
            width: 20px;
            height: 20px;
            top: 50%;
            left: 50%;
            margin-left: -10px;
            margin-top: -10px;
            border: 2px solid #ffffff;
            border-radius: 50%;
            border-top-color: transparent;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        @media (max-width: 1400px) {
            .logo-left {
                left: 60px;
            }
            
            .forgot-container {
                right: 60px;
            }
        }
        
        @media (max-width: 1200px) {
            .logo-left {
                left: 40px;
            }
            
            .logo-left img {
                width: 220px;
                height: 220px;
            }
            
            .logo-left h1 {
                font-size: 44px;
            }
            
            .logo-left .tagline {
                font-size: 18px;
            }
            
            .forgot-container {
                right: 40px;
                width: 450px;
            }
        }
        
        @media (max-width: 992px) {
            .logo-left {
                left: 30px;
            }
            
            .logo-left img {
                width: 180px;
                height: 180px;
            }
            
            .logo-left h1 {
                font-size: 38px;
            }
            
            .logo-left .tagline {
                font-size: 16px;
            }
        }
        
        @media (max-width: 768px) {
            .logo-left {
                top: 100px;
                left: 50%;
                transform: translateX(-50%);
                width: 100%;
                padding: 0 20px;
            }
            
            .logo-left img {
                width: 160px;
                height: 160px;
            }
            
            .logo-left h1 {
                font-size: 32px;
                letter-spacing: 3px;
            }
            
            .logo-left .tagline {
                font-size: 15px;
                margin-bottom: 25px;
            }
            
            .forgot-container {
                right: 50%;
                transform: translate(50%, -50%);
                width: 90%;
                max-width: 420px;
                margin-top: 200px;
                padding: 35px 25px;
            }
            
            .forgot-logo img {
                width: 100px;
                height: 100px;
            }
            
            .watermark-logo {
                width: 600px;
                height: 600px;
            }
        }
        
        @media (max-width: 576px) {
            .logo-left h1 {
                font-size: 28px;
                letter-spacing: 2px;
            }
            
            .logo-left .tagline {
                font-size: 14px;
            }
            
            .forgot-container {
                padding: 30px 20px;
                border-radius: 35px 25px 35px 25px;
            }
            
            .forgot-header h2 {
                font-size: 26px;
            }
        }
    </style>
</head>
<body>
    
    <div class="bg-decoration bg-decoration-1"></div>
    <div class="bg-decoration bg-decoration-2"></div>
    <div class="bg-decoration bg-decoration-3"></div>
    <div class="bg-decoration bg-decoration-4"></div>
    
    <img src="../img/logowhiteborder.png" alt="Emergency Hub Watermark" class="watermark-logo">
    
    <button class="dark-mode-toggle" id="darkModeToggle" title="Toggle Dark Mode">
        <i class="fas fa-moon"></i>
    </button>
    
    <a href="login.php" class="back-button">
        <i class="fas fa-arrow-left"></i>
        Back to Login
    </a>
    
   
    <div class="logo-left">
        <img src="../img/logowhiteborder.png" alt="Emergency Communication Hub Logo">
        <h1>EMERGENCY HUB</h1>
        <p class="tagline">Barangay Commonwealth Emergency Services</p>
    </div>
    
     
    <div class="forgot-container">
        <div class="forgot-logo">
            <img src="../img/logowhiteborder.png" alt="Emergency Communication Hub">
        </div>
        
        <div class="forgot-header">
            <h2>Forgot Password</h2>
            <p>Enter your email to receive reset instructions</p>
        </div>
        
        <?php if (!empty($errors['general'])): ?>
            <div class="error-message">
                <p><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($errors['general']); ?></p>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success_message)): ?>
            <div class="success-message">
                <p><i class="fas fa-check-circle"></i> <?php echo $success_message; ?></p>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" id="forgotPasswordForm">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            
            <div class="form-group">
                <label for="email">Email Address</label>
                <div class="input-wrapper">
                    <i class="fas fa-envelope"></i>
                    <input type="email" id="email" name="email" 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                           placeholder="Enter your email address" 
                           class="<?php echo !empty($errors['email']) ? 'error' : (isset($_POST['email']) && empty($errors['email']) ? 'success' : ''); ?>"
                           required>
                </div>
                <?php if (!empty($errors['email'])): ?>
                    <span class="error" style="color: #d5a6a6; font-size: 13px; margin-top: 5px; display: block;"><?php echo $errors['email']; ?></span>
                <?php endif; ?>
            </div>
            
            <button type="submit" class="btn-primary" id="submitBtn">
                <i class="fas fa-paper-plane"></i> Send Reset Instructions
            </button>
        </form>
        
        <div class="instructions">
            <h3><i class="fas fa-info-circle"></i> What happens next?</h3>
            <p><i class="fas fa-circle"></i> We'll send a password reset link to your email</p>
            <p><i class="fas fa-circle"></i> Click the link in the email (valid for 1 hour)</p>
            <p><i class="fas fa-circle"></i> Create a new password for your account</p>
        </div>
        
        <div class="login-link">
            Remember your password? <a href="login.php">Back to Login</a>
        </div>
        
        <div class="footer">
            © 2025 Barangay Commonwealth Emergency Communication Hub
        </div>
    </div>
    
    <script>
        // Dark mode toggle functionality
        const darkModeToggle = document.getElementById('darkModeToggle');
        const body = document.body;
        const darkModeIcon = darkModeToggle.querySelector('i');
        
        if (localStorage.getItem('darkMode') === 'enabled') {
            body.classList.add('dark-mode');
            darkModeIcon.classList.remove('fa-moon');
            darkModeIcon.classList.add('fa-sun');
        }
        
        darkModeToggle.addEventListener('click', function() {
            body.classList.toggle('dark-mode');
            
            if (body.classList.contains('dark-mode')) {
                darkModeIcon.classList.remove('fa-moon');
                darkModeIcon.classList.add('fa-sun');
                localStorage.setItem('darkMode', 'enabled');
            } else {
                darkModeIcon.classList.remove('fa-sun');
                darkModeIcon.classList.add('fa-moon');
                localStorage.setItem('darkMode', 'disabled');
            }
        });
        
        // Form validation
        const form = document.getElementById('forgotPasswordForm');
        const submitBtn = document.getElementById('submitBtn');
        const emailInput = document.getElementById('email');
        
        // Real-time validation for email field
        emailInput.addEventListener('blur', function() {
            validateEmailField(this);
        });
        
        emailInput.addEventListener('input', function() {
            // Clear error state when user starts typing
            if (this.classList.contains('error')) {
                this.classList.remove('error');
                const errorElement = this.parentNode.parentNode.querySelector('.error');
                if (errorElement) {
                    errorElement.textContent = '';
                }
            }
        });
        
        // Email validation function
        function validateEmailField(field) {
            const value = field.value.trim();
            let isValid = true;
            let errorMessage = '';
            
            // Required field validation
            if (value === '') {
                isValid = false;
                errorMessage = 'Email is required';
            }
            
            // Email format validation
            if (value !== '') {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(value)) {
                    isValid = false;
                    errorMessage = 'Please enter a valid email address';
                }
            }
            
            // Update field appearance
            if (!isValid) {
                field.classList.add('error');
            } else if (value !== '') {
                field.classList.remove('error');
                field.classList.add('success');
            }
            
            // Update error message
            let errorElement = field.parentNode.parentNode.querySelector('.error');
            if (!isValid) {
                if (!errorElement) {
                    errorElement = document.createElement('span');
                    errorElement.className = 'error';
                    field.parentNode.parentNode.appendChild(errorElement);
                }
                errorElement.textContent = errorMessage;
            } else if (errorElement) {
                errorElement.textContent = '';
            }
            
            return isValid;
        }
        
        // Form submission
        form.addEventListener('submit', function(e) {
            let isValid = validateEmailField(emailInput);
            
            if (!isValid) {
                e.preventDefault();
                // Scroll to error
                const errorElement = emailInput.parentNode.parentNode.querySelector('.error');
                if (errorElement) {
                    errorElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            } else {
                // Show loading state
                submitBtn.classList.add('loading');
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner"></i> Sending...';
            }
        });
        
        // Enhanced input animations
        emailInput.addEventListener('focus', function() {
            this.parentElement.style.transform = 'scale(1.02)';
        });
        
        emailInput.addEventListener('blur', function() {
            this.parentElement.style.transform = 'scale(1)';
        });
    </script>
</body>
</html>