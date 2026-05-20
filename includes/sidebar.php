<?php
// Shared Sidebar Navigation & Mini-Stats
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$isAdmin = Auth::isAdmin();
$currentScript = basename($_SERVER['PHP_SELF']);

// Query live stats for the sidebar panel
try {
    $db = DB::getConnection();
    
    // Count slot statuses
    $stmt = $db->query("SELECT status, COUNT(*) as count FROM slots GROUP BY status");
    $slotCounts = ['free' => 0, 'occupied' => 0, 'reserved' => 0];
    $totalSlots = 0;
    while ($row = $stmt->fetch()) {
        $slotCounts[$row['status']] = (int)$row['count'];
    }
    $totalSlots = array_sum($slotCounts);
    
    // Occupancy Rate
    $occupancyRate = 0;
    if ($totalSlots > 0) {
        $occupancyRate = round((($slotCounts['occupied'] + $slotCounts['reserved']) / $totalSlots) * 100);
    }
    
    // Today's Earnings
    $earningsStmt = $db->query("SELECT SUM(fee) as total FROM bookings WHERE status = 'completed' AND DATE(exit_time) = CURDATE()");
    $todayEarnings = (float)$earningsStmt->fetch()['total'];
    
} catch (PDOException $e) {
    // Fail silently or set defaults if DB fails
    $slotCounts = ['free' => 0, 'occupied' => 0, 'reserved' => 0];
    $totalSlots = 0;
    $occupancyRate = 0;
    $todayEarnings = 0.00;
}
?>
<aside class="sidebar" id="sidebar-menu">
    <div class="sidebar-brand">
        <i class="fa-solid fa-bolt brand-icon"></i>
        <span class="brand-name"><?php echo APP_NAME; ?></span>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-label">Management</div>
        <ul class="nav-list">
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link <?php echo $currentScript === 'dashboard.php' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-chart-line"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="entry.php" class="nav-link <?php echo $currentScript === 'entry.php' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-arrow-right-to-bracket"></i>
                    <span>Vehicle Entry</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="exit.php" class="nav-link <?php echo $currentScript === 'exit.php' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    <span>Vehicle Exit</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="bookings.php" class="nav-link <?php echo $currentScript === 'bookings.php' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-calendar-check"></i>
                    <span>Reservations</span>
                </a>
            </li>
        </ul>

        <div class="nav-label">Analytics & Config</div>
        <ul class="nav-list">
            <li class="nav-item">
                <a href="reports.php" class="nav-link <?php echo $currentScript === 'reports.php' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-chart-pie"></i>
                    <span>Reports & Revenue</span>
                </a>
            </li>
            <?php if ($isAdmin): ?>
            <li class="nav-item">
                <a href="settings.php" class="nav-link <?php echo $currentScript === 'settings.php' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-sliders"></i>
                    <span>System Settings</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </nav>

    <!-- Sidebar Mini Statistics Dashboard -->
    <div class="sidebar-stats">
        <div class="stat-mini-card">
            <span class="stat-mini-label">Occupancy Rate</span>
            <span class="stat-mini-value <?php echo $occupancyRate > 80 ? 'occupancy-high' : ($occupancyRate < 30 ? 'occupancy-low' : ''); ?>">
                <?php echo $occupancyRate; ?>%
            </span>
        </div>
        <div class="stat-mini-card">
            <span class="stat-mini-label">Free Slots</span>
            <span class="stat-mini-value" style="color: var(--color-free);"><?php echo $slotCounts['free']; ?> / <?php echo $totalSlots; ?></span>
        </div>
        <div class="stat-mini-card">
            <span class="stat-mini-label">Reservations Active</span>
            <span class="stat-mini-value" style="color: var(--color-reserved);"><?php echo $slotCounts['reserved']; ?></span>
        </div>
        <div class="stat-mini-card" style="border-top: 1px dashed var(--border-color); padding-top: 10px; margin-top: 10px;">
            <span class="stat-mini-label">Today's Revenue</span>
            <span class="stat-mini-value" style="color: var(--color-primary);"><?php echo APP_CURRENCY . number_format($todayEarnings, 2); ?></span>
        </div>
    </div>
</aside>
