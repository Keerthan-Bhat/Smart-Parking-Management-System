<?php
// Login Page
require_once __DIR__ . '/includes/auth.php';

// Redirect if already logged in
if (Auth::isLoggedIn()) {
    header("Location: dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    $result = Auth::login($username, $password);
    
    if ($result === true) {
        header("Location: dashboard.php");
        exit;
    } else {
        $error = $result;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - ParkFlow AI</title>
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-container">

    <div class="login-card">
        <div class="login-header">
            <div class="login-logo">
                <i class="fa-solid fa-bolt"></i>
                <span>ParkFlow AI</span>
            </div>
            <p class="login-subtitle">Smart Parking Management System</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="flash-message error" style="margin-bottom: 20px;">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <form action="index.php" method="POST">
            <div class="form-group">
                <label for="username" class="form-label">Username</label>
                <input type="text" name="username" id="username" class="form-control" placeholder="e.g., admin" required autocomplete="username">
            </div>

            <div class="form-group" style="margin-bottom: 26px;">
                <label for="password" class="form-label">Password</label>
                <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required autocomplete="current-password">
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; font-size: 15px; font-weight: 700; border-radius: 8px;">
                Sign In
                <i class="fa-solid fa-arrow-right-to-bracket" style="margin-left: 6px;"></i>
            </button>
        </form>
        
        <div style="margin-top: 24px; text-align: center; font-size: 12px; color: var(--text-muted); border-top: 1px dashed var(--border-color); padding-top: 18px;">
            <p><strong>Demo Credentials:</strong></p>
            <p style="margin-top: 4px;">Admin: <code style="color: var(--text-primary);">admin</code> / <code style="color: var(--text-primary);">admin123</code></p>
            <p>Operator: <code style="color: var(--text-primary);">operator</code> / <code style="color: var(--text-primary);">operator123</code></p>
        </div>
    </div>

</body>
</html>
