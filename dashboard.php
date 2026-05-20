<?php
// Dashboard Page
$pageTitle = "Dashboard";
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/header.php';

try {
    $db = DB::getConnection();

    // 1. Fetch Floors, Zones, and Types for filter dropdowns
    $floorsStmt = $db->query("SELECT DISTINCT floor FROM slots ORDER BY floor ASC");
    $floors = $floorsStmt->fetchAll(PDO::FETCH_COLUMN);

    $zonesStmt = $db->query("SELECT DISTINCT zone FROM slots ORDER BY zone ASC");
    $zones = $zonesStmt->fetchAll(PDO::FETCH_COLUMN);

    $typesStmt = $db->query("SELECT DISTINCT vehicle_type FROM slots ORDER BY vehicle_type ASC");
    $types = $typesStmt->fetchAll(PDO::FETCH_COLUMN);

    // 2. Initial query for pre-rendering slot grid
    $slotsQuery = "
        SELECT 
            s.slot_id, 
            s.slot_number, 
            s.floor, 
            s.zone, 
            s.status, 
            s.vehicle_type, 
            v.plate_number
        FROM slots s
        LEFT JOIN bookings b ON s.slot_id = b.slot_id AND b.status = 'parked'
        LEFT JOIN vehicles v ON b.vehicle_id = v.vehicle_id
        ORDER BY s.slot_number ASC
    ";
    $slotsStmt = $db->query($slotsQuery);
    $initialSlots = $slotsStmt->fetchAll();

    // 3. Pre-render initial statistics
    $statsStmt = $db->query("SELECT status, COUNT(*) as count FROM slots GROUP BY status");
    $initialCounts = ['free' => 0, 'occupied' => 0, 'reserved' => 0];
    while ($row = $statsStmt->fetch()) {
        $initialCounts[$row['status']] = (int)$row['count'];
    }
    $totalSlots = array_sum($initialCounts);

    // 4. Generate hourly occupancy rates for prediction algorithm
    $hoursData = [];
    for ($i = 0; $i < 24; $i++) {
        // Default historical peak-hour curve representation
        if ($i >= 8 && $i <= 11) $hoursData[$i] = 70 + rand(0, 15);
        elseif ($i >= 12 && $i <= 14) $hoursData[$i] = 55 + rand(0, 15);
        elseif ($i >= 17 && $i <= 20) $hoursData[$i] = 80 + rand(0, 15);
        else $hoursData[$i] = 10 + rand(0, 20);
    }
    // Blend actual database entries into prediction metrics
    $dbHoursStmt = $db->query("SELECT HOUR(entry_time) as hr, COUNT(*) as cnt FROM bookings WHERE entry_time IS NOT NULL GROUP BY hr");
    $maxCount = 1;
    $dbHours = [];
    while ($row = $dbHoursStmt->fetch()) {
        $dbHours[$row['hr']] = $row['cnt'];
        if ($row['cnt'] > $maxCount) $maxCount = $row['cnt'];
    }
    foreach ($dbHours as $hr => $cnt) {
        $hoursData[$hr] = round(15 + ($cnt / $maxCount) * 75);
    }

} catch (PDOException $e) {
    echo "<div class='flash-message error'>Database Error: " . htmlspecialchars($e->getMessage()) . "</div>";
    $floors = $zones = $types = $initialSlots = [];
    $totalSlots = 0;
    $initialCounts = ['free' => 0, 'occupied' => 0, 'reserved' => 0];
    $hoursData = array_fill(0, 24, 50);
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Real-Time Monitor</h1>
        <p class="page-subtitle">Visual parking layout and status overview</p>
    </div>
    
    <!-- Action buttons -->
    <div style="display: flex; gap: 12px;">
        <a href="entry.php" class="btn btn-success">
            <i class="fa-solid fa-plus"></i> Check-In Vehicle
        </a>
        <a href="bookings.php" class="btn btn-warning">
            <i class="fa-solid fa-bookmark"></i> Pre-Book Slot
        </a>
    </div>
</div>

<!-- Dashboard Stats Counter Cards -->
<section class="stats-grid">
    <div class="stat-card primary">
        <div class="stat-card-left">
            <span class="stat-card-label">Total Slots Available</span>
            <span class="stat-card-value" id="stat-val-total"><?php echo $totalSlots; ?></span>
        </div>
        <div class="stat-card-icon"><i class="fa-solid fa-layer-group"></i></div>
    </div>
    <div class="stat-card success">
        <div class="stat-card-left">
            <span class="stat-card-label">Free Slots</span>
            <span class="stat-card-value" id="stat-val-free"><?php echo $initialCounts['free']; ?></span>
        </div>
        <div class="stat-card-icon"><i class="fa-solid fa-square-check"></i></div>
    </div>
    <div class="stat-card danger">
        <div class="stat-card-left">
            <span class="stat-card-label">Occupied Slots</span>
            <span class="stat-card-value" id="stat-val-occupied"><?php echo $initialCounts['occupied']; ?></span>
        </div>
        <div class="stat-card-icon"><i class="fa-solid fa-car-rear"></i></div>
    </div>
    <div class="stat-card warning">
        <div class="stat-card-left">
            <span class="stat-card-label">Reserved Slots</span>
            <span class="stat-card-value" id="stat-val-reserved"><?php echo $initialCounts['reserved']; ?></span>
        </div>
        <div class="stat-card-icon"><i class="fa-solid fa-clock"></i></div>
    </div>
</section>

<!-- Dashboard Main Layout -->
<div class="dashboard-layout">
    
    <!-- Left Column: Slots Visual Grid -->
    <div>
        <div class="card-widget">
            <div class="widget-header">
                <h3 class="widget-title">
                    <i class="fa-solid fa-square-parking" style="color: var(--color-primary);"></i>
                    Slots Grid
                </h3>
                
                <!-- Floor/Zone Filters -->
                <div class="widget-filters">
                    <select id="filter-floor" class="filter-select">
                        <option value="all">All Floors</option>
                        <?php foreach ($floors as $floor): ?>
                            <option value="<?php echo htmlspecialchars($floor); ?>"><?php echo htmlspecialchars($floor); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <select id="filter-zone" class="filter-select">
                        <option value="all">All Zones</option>
                        <?php foreach ($zones as $zone): ?>
                            <option value="<?php echo htmlspecialchars($zone); ?>"><?php echo htmlspecialchars($zone); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <select id="filter-type" class="filter-select">
                        <option value="all">All Types</option>
                        <?php foreach ($types as $type): ?>
                            <option value="<?php echo htmlspecialchars($type); ?>"><?php echo htmlspecialchars(ucfirst($type)); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Visual Slot Grid -->
            <div class="slots-grid" id="slots-grid">
                <?php if (empty($initialSlots)): ?>
                    <p style="grid-column: 1 / -1; text-align: center; color: var(--text-muted); padding: 40px;">No parking slots defined in the database. Please go to Settings to add slots.</p>
                <?php else: ?>
                    <?php foreach ($initialSlots as $slot): 
                        // Vehicle type icons
                        $iconClass = "fa-car";
                        if ($slot['vehicle_type'] === 'bike') $iconClass = "fa-motorcycle";
                        elseif ($slot['vehicle_type'] === 'truck') $iconClass = "fa-truck-moving";
                    ?>
                        <div 
                            class="slot-card <?php echo $slot['status']; ?>" 
                            id="slot-card-<?php echo $slot['slot_id']; ?>"
                            data-floor="<?php echo htmlspecialchars($slot['floor']); ?>"
                            data-zone="<?php echo htmlspecialchars($slot['zone']); ?>"
                            data-type="<?php echo htmlspecialchars($slot['vehicle_type']); ?>"
                            onclick="location.href='<?php echo $slot['status'] === 'occupied' ? 'exit.php?plate=' . urlencode($slot['plate_number']) : ($slot['status'] === 'free' ? 'entry.php?slot_id=' . $slot['slot_id'] : 'bookings.php'); ?>'"
                            title="<?php echo htmlspecialchars($slot['floor'] . ' - ' . $slot['zone']); ?> (<?php echo ucfirst($slot['vehicle_type']); ?>)"
                        >
                            <span class="slot-status-dot"></span>
                            <i class="fa-solid <?php echo $iconClass; ?>" style="color: var(--text-muted); font-size: 20px; margin-top: 10px;"></i>
                            <div class="slot-number"><?php echo htmlspecialchars($slot['slot_number']); ?></div>
                            <span class="slot-type-badge"><?php echo htmlspecialchars($slot['vehicle_type']); ?></span>
                            
                            <!-- Plate number placeholder for AJAX poller -->
                            <div class="slot-plate-container">
                                <?php if ($slot['status'] === 'occupied' && $slot['plate_number']): ?>
                                    <div class="slot-plate"><?php echo htmlspecialchars($slot['plate_number']); ?></div>
                                <?php elseif ($slot['status'] === 'reserved' && $slot['plate_number']): ?>
                                    <div class="slot-plate" style="color: var(--color-reserved); border-color: rgba(245, 158, 11, 0.4);"><?php echo htmlspecialchars($slot['plate_number']); ?></div>
                                <?php endif; ?>
                            </div>

                            <span class="slot-status-label"><?php echo ucfirst($slot['status']); ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Right Column: Sidebar Predictions & Activity Feed -->
    <div>
        <!-- AI Predictions Panel -->
        <div class="card-widget prediction-box">
            <h4 class="prediction-title">
                <i class="fa-solid fa-brain"></i>
                AI Occupancy Prediction
            </h4>
            <p class="prediction-desc" id="prediction-desc">
                Analyzing historical patterns...
            </p>
        </div>

        <!-- Live Activity Ticker -->
        <div class="card-widget">
            <div class="widget-header">
                <h3 class="widget-title">
                    <i class="fa-solid fa-list-ul" style="color: var(--color-primary);"></i>
                    Recent Activity
                </h3>
            </div>
            
            <ul class="activity-feed" id="activity-feed">
                <!-- Loaded via AJAX poller -->
                <li style="text-align: center; color: var(--text-muted); padding: 20px;">
                    <i class="fa-solid fa-spinner fa-spin" style="margin-right: 8px;"></i>
                    Connecting feed...
                </li>
            </ul>
        </div>
    </div>

</div>

<!-- Pass database averages to Javascript -->
<script>
    window.historicalOccupancyAverages = <?php echo json_encode($hoursData); ?>;
</script>

<?php 
$extraScripts = ['assets/js/dashboard.js'];
require_once __DIR__ . '/includes/footer.php'; 
?>
