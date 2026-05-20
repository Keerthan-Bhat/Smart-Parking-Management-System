<?php
// Reservation Management Page
$pageTitle = "Reservations";
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/header.php';

try {
    $db = DB::getConnection();

    // 1. Process Reservation Cancellation
    if (isset($_POST['action']) && $_POST['action'] === 'cancel') {
        $cancelId = (int)($_POST['booking_id'] ?? 0);
        
        if ($cancelId > 0) {
            $db->beginTransaction();
            
            // Verify booking status
            $stmt = $db->prepare("SELECT slot_id, status FROM bookings WHERE booking_id = ? FOR UPDATE");
            $stmt->execute([$cancelId]);
            $booking = $stmt->fetch();
            
            if ($booking && $booking['status'] === 'reserved') {
                // Update booking
                $upBooking = $db->prepare("UPDATE bookings SET status = 'cancelled', exit_time = NOW() WHERE booking_id = ?");
                $upBooking->execute([$cancelId]);
                
                // Free slot
                $upSlot = $db->prepare("UPDATE slots SET status = 'free' WHERE slot_id = ?");
                $upSlot->execute([$booking['slot_id']]);
                
                $db->commit();
                $_SESSION['flash_success'] = "Reservation cancelled and slot released successfully.";
            } else {
                $db->rollBack();
                $_SESSION['flash_error'] = "Could not cancel. Reservation may already be claimed, completed, or cancelled.";
            }
            
            header("Location: bookings.php");
            exit;
        }
    }

    // 2. Fetch all reservations
    $resStmt = $db->query("
        SELECT 
            b.booking_id, b.reservation_from, b.reservation_to, b.entry_time, b.status,
            s.slot_number, s.floor, s.zone,
            v.plate_number, v.type as vehicle_type
        FROM bookings b
        JOIN slots s ON b.slot_id = s.slot_id
        JOIN vehicles v ON b.vehicle_id = v.vehicle_id
        WHERE b.booking_type = 'reservation'
        ORDER BY b.created_at DESC, b.booking_id DESC
    ");
    $reservations = $resStmt->fetchAll();

    // 3. Fetch all currently free slots for the booking form
    $slotsStmt = $db->query("SELECT slot_id, slot_number, floor, zone, vehicle_type FROM slots WHERE status = 'free' ORDER BY slot_number ASC");
    $freeSlots = $slotsStmt->fetchAll();

} catch (PDOException $e) {
    $_SESSION['flash_error'] = "Database Error: " . $e->getMessage();
    $reservations = [];
    $freeSlots = [];
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Reservations Panel</h1>
        <p class="page-subtitle">Schedule future bookings and manage active slot reservations</p>
    </div>
</div>

<div class="dashboard-layout">
    
    <!-- Left Column: Reservations List -->
    <div>
        <div class="card-widget">
            <div class="widget-header">
                <h3 class="widget-title">
                    <i class="fa-solid fa-list" style="color: var(--color-primary);"></i>
                    Reservations History
                </h3>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Ticket</th>
                            <th>Slot</th>
                            <th>Vehicle</th>
                            <th>Time Window</th>
                            <th>Status</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reservations)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 30px;">No slot reservations found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($reservations as $res): 
                                $badgeClass = 'badge-completed';
                                if ($res['status'] === 'reserved') $badgeClass = 'badge-reserved';
                                elseif ($res['status'] === 'parked') $badgeClass = 'badge-occupied';
                                elseif ($res['status'] === 'cancelled') $badgeClass = 'badge-cancelled';
                                
                                $statusLabel = $res['status'];
                                if ($res['status'] === 'parked') $statusLabel = 'Claimed';
                            ?>
                                <tr>
                                    <td style="font-family: 'Fira Code', monospace; font-weight: 600;">
                                        #<?php echo str_pad($res['booking_id'], 4, '0', STR_PAD_LEFT); ?>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($res['slot_number']); ?></strong>
                                        <div style="font-size: 11px; color: var(--text-muted);"><?php echo htmlspecialchars($res['floor']); ?></div>
                                    </td>
                                    <td>
                                        <code style="font-family: 'Fira Code', monospace; font-size: 13px; font-weight: 600; color: var(--text-primary);"><?php echo htmlspecialchars($res['plate_number']); ?></code>
                                        <div style="font-size: 11px; color: var(--text-muted); text-transform: capitalize;"><?php echo htmlspecialchars($res['vehicle_type']); ?></div>
                                    </td>
                                    <td>
                                        <div style="font-size: 12px; font-weight: 500;">From: <?php echo date('M d, H:i', strtotime($res['reservation_from'])); ?></div>
                                        <div style="font-size: 12px; color: var(--text-secondary);">To: &nbsp;&nbsp;<?php echo date('M d, H:i', strtotime($res['reservation_to'])); ?></div>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $badgeClass; ?>"><?php echo $statusLabel; ?></span>
                                    </td>
                                    <td style="text-align: right;">
                                        <?php if ($res['status'] === 'reserved'): ?>
                                            <form action="bookings.php" method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to cancel this reservation and release the slot?')">
                                                <input type="hidden" name="action" value="cancel">
                                                <input type="hidden" name="booking_id" value="<?php echo $res['booking_id']; ?>">
                                                <button type="submit" class="btn btn-danger" style="padding: 6px 12px; font-size: 12px;" title="Cancel Reservation">
                                                    <i class="fa-solid fa-xmark"></i> Cancel
                                                </button>
                                            </form>
                                        <?php elseif ($res['status'] === 'parked'): ?>
                                            <a href="exit.php?booking_id=<?php echo $res['booking_id']; ?>" class="btn btn-success" style="padding: 6px 12px; font-size: 12px;">
                                                <i class="fa-solid fa-arrow-right-from-bracket"></i> Checkout
                                            </a>
                                        <?php else: ?>
                                            <span style="font-size: 12px; color: var(--text-muted);">No actions</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Column: Create Reservation Form -->
    <div>
        <div class="card-widget">
            <div class="widget-header">
                <h3 class="widget-title">
                    <i class="fa-solid fa-calendar-plus" style="color: var(--color-reserved);"></i>
                    Create Reservation
                </h3>
            </div>

            <form action="api/process-booking.php" method="POST" id="reservation-form">
                <!-- Plate Number -->
                <div class="form-group">
                    <label for="plate_number" class="form-label">License Plate Number</label>
                    <input 
                        type="text" 
                        name="plate_number" 
                        id="plate_number" 
                        class="form-control" 
                        placeholder="e.g. TX-9988-C" 
                        style="text-transform: uppercase; font-family: 'Fira Code', monospace; font-weight: 600;" 
                        required
                    >
                </div>

                <!-- Vehicle Type -->
                <div class="form-group">
                    <label for="vehicle_type" class="form-label">Vehicle Type</label>
                    <select name="vehicle_type" id="vehicle_type" class="form-control" required>
                        <option value="car">Car / SUV</option>
                        <option value="bike">Motorcycle / Bicycle</option>
                        <option value="truck">Heavy Truck / Bus</option>
                    </select>
                </div>

                <!-- Select Slot -->
                <div class="form-group">
                    <label for="slot_id" class="form-label">Available Slots</label>
                    <select name="slot_id" id="slot_id" class="form-control" required>
                        <option value="">-- Choose a Slot --</option>
                        <?php foreach ($freeSlots as $slot): ?>
                            <option value="<?php echo $slot['slot_id']; ?>" data-type="<?php echo $slot['vehicle_type']; ?>">
                                Slot <?php echo htmlspecialchars($slot['slot_number']); ?> (<?php echo htmlspecialchars($slot['floor']); ?>, <?php echo htmlspecialchars($slot['zone']); ?> - <?php echo ucfirst($slot['vehicle_type']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Time Window -->
                <div class="form-group">
                    <label for="reservation_from" class="form-label">Reservation Starts</label>
                    <input type="datetime-local" name="reservation_from" id="reservation_from" class="form-control" required>
                </div>

                <div class="form-group" style="margin-bottom: 26px;">
                    <label for="reservation_to" class="form-label">Reservation Ends</label>
                    <input type="datetime-local" name="reservation_to" id="reservation_to" class="form-control" required>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px;">
                    Book Reservation
                    <i class="fa-solid fa-bookmark" style="margin-left: 6px;"></i>
                </button>
            </form>
        </div>
    </div>

</div>

<!-- Filter Slots by Vehicle Type in form -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const typeSelect = document.getElementById('vehicle_type');
    const slotSelect = document.getElementById('slot_id');
    const slotOptions = Array.from(slotSelect.options);
    
    // Set default datetime inputs to current time & +2 hours
    const now = new Date();
    const tzOffset = now.getTimezoneOffset() * 60000;
    
    const localISOTime = (new Date(now - tzOffset)).toISOString().slice(0, 16);
    document.getElementById('reservation_from').value = localISOTime;
    document.getElementById('reservation_from').min = localISOTime;
    
    const twoHoursLater = new Date(now.getTime() + (2 * 60 * 60 * 1000));
    const localISOTime2 = (new Date(twoHoursLater - tzOffset)).toISOString().slice(0, 16);
    document.getElementById('reservation_to').value = localISOTime2;
    document.getElementById('reservation_to').min = localISOTime;

    function filterSlots() {
        const selectedType = typeSelect.value;
        const currentSelection = slotSelect.value;
        let validSelectionExists = false;

        slotOptions.forEach(option => {
            if (option.value === "") {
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

        if (!validSelectionExists) {
            slotSelect.value = "";
        }
    }

    typeSelect.addEventListener('change', filterSlots);
    filterSlots(); // initial load
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
