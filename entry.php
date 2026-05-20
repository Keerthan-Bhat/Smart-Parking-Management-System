<?php
// Vehicle Check-In Page
$pageTitle = "Vehicle Entry";
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/header.php';

// Check if a specific slot_id was passed via dashboard click
$preselectedSlotId = isset($_GET['slot_id']) ? (int)$_GET['slot_id'] : null;
$preselectedType = 'car';

try {
    $db = DB::getConnection();
    
    // Fetch all currently free slots for the manual dropdown selection
    $slotsStmt = $db->query("SELECT slot_id, slot_number, floor, zone, vehicle_type FROM slots WHERE status = 'free' ORDER BY slot_number ASC");
    $freeSlots = $slotsStmt->fetchAll();

    // If preselected slot exists, retrieve its configured vehicle type
    if ($preselectedSlotId) {
        $typeStmt = $db->prepare("SELECT vehicle_type FROM slots WHERE slot_id = ? LIMIT 1");
        $typeStmt->execute([$preselectedSlotId]);
        $preselectedType = $typeStmt->fetchColumn() ?: 'car';
    }

} catch (PDOException $e) {
    $_SESSION['flash_error'] = "Database Error: " . $e->getMessage();
    $freeSlots = [];
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Vehicle Check-In</h1>
        <p class="page-subtitle">Register vehicle arrival and assign a parking slot</p>
    </div>
</div>

<div class="card-widget" style="max-width: 600px; margin: 0 auto;">
    <div class="widget-header">
        <h3 class="widget-title">
            <i class="fa-solid fa-arrow-right-to-bracket" style="color: var(--color-free);"></i>
            Register Check-In
        </h3>
    </div>

    <form action="api/process-entry.php" method="POST" id="check-in-form">
        <!-- License Plate -->
        <div class="form-group">
            <label for="plate_number" class="form-label">License Plate Number</label>
            <input 
                type="text" 
                name="plate_number" 
                id="plate_number" 
                class="form-control" 
                placeholder="e.g., TX-9988-C" 
                style="text-transform: uppercase; font-family: 'Fira Code', monospace; font-size: 16px; font-weight: 600; letter-spacing: 1px;"
                required 
                autofocus
            >
        </div>

        <!-- Vehicle Type -->
        <div class="form-group">
            <label for="vehicle_type" class="form-label">Vehicle Type</label>
            <select name="vehicle_type" id="vehicle_type" class="form-control" required>
                <option value="car" <?php echo $preselectedType === 'car' ? 'selected' : ''; ?>>Car / SUV</option>
                <option value="bike" <?php echo $preselectedType === 'bike' ? 'selected' : ''; ?>>Motorcycle / Bicycle</option>
                <option value="truck" <?php echo $preselectedType === 'truck' ? 'selected' : ''; ?>>Heavy Truck / Bus</option>
            </select>
        </div>

        <!-- Slot Assignment -->
        <div class="form-group" style="margin-bottom: 30px;">
            <label for="slot_id" class="form-label">Slot Assignment</label>
            <select name="slot_id" id="slot_id" class="form-control" required>
                <option value="auto" <?php echo empty($preselectedSlotId) ? 'selected' : ''; ?>>Auto-Assign Nearest Available Slot (Recommended)</option>
                <?php foreach ($freeSlots as $slot): ?>
                    <option 
                        value="<?php echo $slot['slot_id']; ?>" 
                        data-type="<?php echo $slot['vehicle_type']; ?>"
                        <?php echo $preselectedSlotId === (int)$slot['slot_id'] ? 'selected' : ''; ?>
                    >
                        Slot <?php echo htmlspecialchars($slot['slot_number']); ?> (<?php echo htmlspecialchars($slot['floor']); ?>, <?php echo htmlspecialchars($slot['zone']); ?> - <?php echo ucfirst($slot['vehicle_type']); ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Action buttons -->
        <div style="display: flex; justify-content: flex-end; gap: 12px; border-top: 1px solid var(--border-color); padding-top: 20px;">
            <a href="dashboard.php" class="btn">Cancel</a>
            <button type="submit" class="btn btn-primary">
                Confirm Check-In
                <i class="fa-solid fa-arrow-right-to-bracket" style="margin-left: 6px;"></i>
            </button>
        </div>
    </form>
</div>

<!-- Dynamic Slot Filter JS -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const typeSelect = document.getElementById('vehicle_type');
    const slotSelect = document.getElementById('slot_id');
    const slotOptions = Array.from(slotSelect.options);

    function filterSlots() {
        const selectedType = typeSelect.value;
        const currentSelection = slotSelect.value;
        let validSelectionExists = false;

        slotOptions.forEach(option => {
            if (option.value === 'auto') {
                option.style.display = 'block';
                return;
            }

            const slotType = option.getAttribute('data-type');
            if (slotType === selectedType) {
                option.style.display = 'block';
                if (option.value === currentSelection) {
                    validSelectionExists = true;
                }
            } else {
                option.style.display = 'none';
            }
        });

        // Reset to auto-assign if current selection is invalid
        if (!validSelectionExists && currentSelection !== 'auto') {
            slotSelect.value = 'auto';
        }
    }

    typeSelect.addEventListener('change', filterSlots);
    filterSlots(); // Run on initial load
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
