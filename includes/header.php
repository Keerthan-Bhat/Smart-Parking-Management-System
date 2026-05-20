<?php
// Shared Header Component
require_once __DIR__ . '/auth.php';
Auth::checkAuth();
$currentUser = Auth::getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . " - " . APP_NAME : APP_NAME; ?></title>
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="app-container">
        <!-- Sidebar Navigation -->
        <?php include_once __DIR__ . '/sidebar.php'; ?>

        <!-- Main Content Wrapper -->
        <div class="main-content">
            <!-- Top Header -->
            <header class="top-header">
                <div style="display: flex; align-items: center;">
                    <button class="menu-toggle" id="sidebar-toggle">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <h2 style="font-size: 18px; font-weight: 600; color: var(--text-secondary); display: inline-flex; align-items: center; gap: 8px;">
                        <i class="fa-solid fa-square-parking" style="color: var(--color-primary);"></i>
                        Parking Lot Control Panel
                    </h2>
                </div>

                <!-- Plate Number Quick Search -->
                <form action="dashboard.php" method="GET" class="header-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" name="search" placeholder="Search Plate Number (e.g. TX-99)" value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                </form>

                <div class="header-actions">
                    <!-- AI Chat Button -->
                    <a href="ai-chat.php" class="ai-chat-trigger">
                        <i class="fa-solid fa-robot"></i>
                        <span>AI Assistant</span>
                    </a>

                    <!-- User Profile & Log out -->
                    <div class="user-profile">
                        <div class="profile-avatar">
                            <?php echo strtoupper(substr($currentUser['name'], 0, 1)); ?>
                        </div>
                        <div class="profile-info">
                            <span class="profile-name"><?php echo htmlspecialchars($currentUser['name']); ?></span>
                            <span class="profile-role"><?php echo htmlspecialchars($currentUser['role']); ?></span>
                        </div>
                        <a href="logout.php" class="logout-btn" title="Logout">
                            <i class="fa-solid fa-right-from-bracket"></i>
                        </a>
                    </div>
                </div>
            </header>
            <div class="page-container">
                
                <!-- Alert Notifications -->
                <?php if (isset($_SESSION['flash_error'])): ?>
                    <div class="flash-message error">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span><?php echo $_SESSION['flash_error']; unset($_SESSION['flash_error']); ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['flash_success'])): ?>
                    <div class="flash-message success">
                        <i class="fa-solid fa-circle-check"></i>
                        <span><?php echo $_SESSION['flash_success']; unset($_SESSION['flash_success']); ?></span>
                    </div>
                <?php endif; ?>
