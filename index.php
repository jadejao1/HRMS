<?php require_once 'inc/config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>HRMS - Home</title>
    <link rel="stylesheet" href="css/style2.css">
    <style>
        .hero { text-align: center; padding: 4rem 2rem; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 10px; margin-top: 2rem; }
        .hero h1 { font-size: 3rem; margin-bottom: 1rem; }
        .hero-buttons a { display: inline-block; background: white; color: #667eea; padding: 0.75rem 1.5rem; margin: 0 0.5rem; border-radius: 5px; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <div class="hero">
            <h1>Welcome to HRMS</h1>
            <p>Human Resource Management System – Streamline your workforce</p>
            <div class="hero-buttons">
                <a href="login.php">Login</a>
                <a href="register.php">Register</a>
            </div>
        </div>
    </div>
</body>
</html>