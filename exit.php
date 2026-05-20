<?php
// Vehicle Check-out & Receipt Printing Page
$pageTitle = "Vehicle Exit";
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/header.php';

$activeParkings = [];
$previewBooking = null;
$receiptBooking = null;

try {
    $db = DB::getConnection();

    // 1. Fetch all currently parked vehicles for the quick-select list
    $parkedStmt = $db->query("
        SELECT b.booking_id, v.plate_number, s.slot_number 
        FROM bookings b 
        JOIN vehicles v ON b.vehicle_id = v.vehicle_id 
        JOIN slots s ON b.slot_id = s.slot_id 
        WHERE b.status = 'parked' 
        ORDER BY v.plate_number ASC
    ");
    $activeParkings = $parkedStmt->fetchAll();

    // 2. Handle Selected Preview (via GET selection or plate search)
    $selectedBookingId = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;
    $searchPlate = isset($_GET['plate']) ? trim($_GET['plate']) : '';

    if ($selectedBookingId > 0) {
        $previewQuery = "
            SELECT 
                b.booking_id, b.entry_time, s.slot_number, s.floor, s.zone,
                v.plate_number, v.type as vehicle_type, r.per_hour_fee
            FROM bookings b
            JOIN slots s ON b.slot_id = s.slot_id
            JOIN vehicles v ON b.vehicle_id = v.vehicle_id
            LEFT JOIN rates r ON v.type = r.vehicle_type
            WHERE b.booking_id = ? AND b.status = 'parked'
            LIMIT 1;
        ";
        $previewStmt = $db->prepare($previewQuery);
        $previewStmt->execute([$selectedBookingId]);
        $previewBooking = $previewStmt->fetch();
    } elseif (!empty($searchPlate)) {
        $previewQuery = "
            SELECT 
                b.booking_id, b.entry_time, s.slot_number, s.floor, s.zone,
                v.plate_number, v.type as vehicle_type, r.per_hour_fee
            FROM bookings b
            JOIN slots s ON b.slot_id = s.slot_id
            JOIN vehicles v ON b.vehicle_id = v.vehicle_id
            LEFT JOIN rates r ON v.type = r.vehicle_type
            WHERE v.plate_number = ? AND b.status = 'parked'
            LIMIT 1;
        ";
        $previewStmt = $db->prepare($previewQuery);
        $previewStmt->execute([$searchPlate]);
        $previewBooking = $previewStmt->fetch();
    }

    // 3. Handle Receipt Popup (set in session after processing exit)
    if (isset($_SESSION['receipt_booking_id'])) {
        $receiptId = (int)$_SESSION['receipt_booking_id'];
        unset($_SESSION['receipt_booking_id']); // consume session token

        $receiptQuery = "
            SELECT 
                b.booking_id, b.entry_time, b.exit_time, b.fee, b.booking_type,
                s.slot_number, s.floor, s.zone,
                v.plate_number, v.type as vehicle_type, r.per_hour_fee
            FROM bookings b
            JOIN slots s ON b.slot_id = s.slot_id
            JOIN vehicles v ON b.vehicle_id = v.vehicle_id
            LEFT JOIN rates r ON v.type = r.vehicle_type
            WHERE b.booking_id = ?
            LIMIT 1;
        ";
        $receiptStmt = $db->prepare($receiptQuery);
        $receiptStmt->execute([$receiptId]);
        $receiptBooking = $receiptStmt->fetch();
    }

} catch (PDOException $e) {
    $_SESSION['flash_error'] = "Database Error: " . $e->getMessage();
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Vehicle Check-Out</h1>
        <p class="page-subtitle">Calculate parking durations, bill fees, and print invoices</p>
    </div>
</div>

<div class="dashboard-layout" style="grid-template-columns: 1fr 1fr;">
    
    <!-- Left Panel: Select Parked Vehicle -->
    <div>
        <div class="card-widget">
            <div class="widget-header">
                <h3 class="widget-title">
                    <i class="fa-solid fa-car-rear" style="color: var(--color-primary);"></i>
                    Select Parked Vehicle
                </h3>
            </div>

            <!-- Selection Form -->
            <form action="exit.php" method="GET" style="margin-bottom: 24px;">
                <div class="form-group">
                    <label for="booking_id_select" class="form-label">Parked Vehicles List</label>
                    <select name="booking_id" id="booking_id_select" class="form-control" onchange="this.form.submit()">
                        <option value="">-- Choose a Vehicle / Slot --</option>
                        <?php foreach ($activeParkings as $parked): ?>
                            <option value="<?php echo $parked['booking_id']; ?>" <?php echo $selectedBookingId === (int)$parked['booking_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($parked['plate_number']); ?> (Slot <?php echo htmlspecialchars($parked['slot_number']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>

            <div style="text-align: center; color: var(--text-muted); font-size: 13px; border-top: 1px dashed var(--border-color); padding-top: 18px;">
                <p>Or use the top search bar to look up a vehicle plate number directly.</p>
            </div>
        </div>
    </div>

    <!-- Right Panel: Checkout Fee Calculation & Bill -->
    <div>
        <?php if ($previewBooking): 
            // Calculate current running fee preview
            $entry = new DateTime($previewBooking['entry_time']);
            $now = new DateTime();
            $diff = $entry->diff($now);
            
            $minutes = ($diff->days * 24 * 60) + ($diff->h * 60) + $diff->i;
            $hours = ceil($minutes / 60);
            if ($hours < 1) $hours = 1;
            
            $rate = $previewBooking['per_hour_fee'] !== null ? (float)$previewBooking['per_hour_fee'] : 2.00;
            $fee = $hours * $rate;
        ?>
            <div class="card-widget">
                <div class="widget-header">
                    <h3 class="widget-title">
                        <i class="fa-solid fa-calculator" style="color: var(--color-occupied);"></i>
                        Billing Preview
                    </h3>
                </div>

                <div style="background-color: rgba(0,0,0,0.15); border: 1px solid var(--border-color); border-radius: 8px; padding: 20px; margin-bottom: 24px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 12px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 8px;">
                        <span style="color: var(--text-secondary);">Plate Number:</span>
                        <strong style="font-family: 'Fira Code', monospace; font-size: 16px; color: var(--text-primary);"><?php echo htmlspecialchars($previewBooking['plate_number']); ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 12px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 8px;">
                        <span style="color: var(--text-secondary);">Vehicle Type:</span>
                        <span style="text-transform: capitalize; font-weight: 600;"><?php echo htmlspecialchars($previewBooking['vehicle_type']); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 12px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 8px;">
                        <span style="color: var(--text-secondary);">Assigned Slot:</span>
                        <strong style="color: var(--color-primary);"><?php echo htmlspecialchars($previewBooking['slot_number']); ?> (<?php echo htmlspecialchars($previewBooking['floor']); ?>, <?php echo htmlspecialchars($previewBooking['zone']); ?>)</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 12px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 8px;">
                        <span style="color: var(--text-secondary);">Check-In Time:</span>
                        <span><?php echo date('M d, Y - H:i:s', strtotime($previewBooking['entry_time'])); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 12px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 8px;">
                        <span style="color: var(--text-secondary);">Duration Parked:</span>
                        <strong><?php echo $hours; ?> Hour(s) <span style="font-size:11px; font-weight: normal; color: var(--text-muted);">(rounded up)</span></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 12px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 8px;">
                        <span style="color: var(--text-secondary);">Hourly Rate:</span>
                        <span><?php echo APP_CURRENCY . number_format($rate, 2); ?> / hour</span>
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; margin-top: 20px; font-size: 20px; font-weight: 700; color: var(--color-occupied);">
                        <span>Total Bill:</span>
                        <span><?php echo APP_CURRENCY . number_format($fee, 2); ?></span>
                    </div>
                </div>

                <form action="api/process-exit.php" method="POST">
                    <input type="hidden" name="booking_id" value="<?php echo $previewBooking['booking_id']; ?>">
                    <div style="display: flex; gap: 12px; justify-content: flex-end;">
                        <a href="exit.php" class="btn">Clear</a>
                        <button type="submit" class="btn btn-danger" style="padding: 12px 24px;">
                            Confirm Checkout & Pay
                            <i class="fa-solid fa-credit-card" style="margin-left: 6px;"></i>
                        </button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="card-widget" style="display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 250px; text-align: center;">
                <i class="fa-solid fa-receipt" style="font-size: 40px; color: var(--text-muted); margin-bottom: 16px;"></i>
                <p style="color: var(--text-secondary); max-width: 300px;">Please select an active vehicle from the left panel to preview calculation and process payment.</p>
            </div>
        <?php endif; ?>
    </div>

</div>

<!-- Auto-showing Receipt Modal -->
<?php if ($receiptBooking): 
    // Calculate total hours printed on receipt
    $rEntry = new DateTime($receiptBooking['entry_time']);
    $rExit = new DateTime($receiptBooking['exit_time']);
    $rDiff = $rEntry->diff($rExit);
    
    $rMinutes = ($rDiff->days * 24 * 60) + ($rDiff->h * 60) + $rDiff->i;
    $rHours = ceil($rMinutes / 60);
    if ($rHours < 1) $rHours = 1;
?>
    <div class="modal-overlay active" id="receipt-modal">
        <div class="modal-container">
            <div class="modal-header">
                <h3 class="modal-title">Checkout Successful</h3>
                <button class="modal-close" onclick="closeModal('receipt-modal')">&times;</button>
            </div>
            <div class="modal-body">
                
                <div class="receipt-wrapper">
                    <!-- Thermal Receipt Template -->
                    <div class="receipt-card">
                        <div class="receipt-header">
                            <div class="receipt-title"><?php echo strtoupper(APP_NAME); ?></div>
                            <div>SMART PARKING MANAGEMENT</div>
                            <div style="font-size: 11px; margin-top: 4px;">Date: <?php echo date('d-m-Y H:i:s'); ?></div>
                        </div>

                        <div class="receipt-row">
                            <span>Ticket ID:</span>
                            <span>#FLW-<?php echo str_pad($receiptBooking['booking_id'], 6, '0', STR_PAD_LEFT); ?></span>
                        </div>
                        <div class="receipt-row">
                            <span>Plate Number:</span>
                            <span><?php echo htmlspecialchars($receiptBooking['plate_number']); ?></span>
                        </div>
                        <div class="receipt-row">
                            <span>Vehicle Type:</span>
                            <span style="text-transform: capitalize;"><?php echo htmlspecialchars($receiptBooking['vehicle_type']); ?></span>
                        </div>
                        <div class="receipt-row">
                            <span>Parking Slot:</span>
                            <span><?php echo htmlspecialchars($receiptBooking['slot_number']); ?> (<?php echo htmlspecialchars($receiptBooking['floor']); ?>)</span>
                        </div>
                        
                        <div class="receipt-divider"></div>

                        <div class="receipt-row">
                            <span>Checked In:</span>
                            <span><?php echo date('d/m/Y H:i', strtotime($receiptBooking['entry_time'])); ?></span>
                        </div>
                        <div class="receipt-row">
                            <span>Checked Out:</span>
                            <span><?php echo date('d/m/Y H:i', strtotime($receiptBooking['exit_time'])); ?></span>
                        </div>
                        <div class="receipt-row">
                            <span>Duration:</span>
                            <span><?php echo $rHours; ?> Hour(s)</span>
                        </div>
                        <div class="receipt-row">
                            <span>Rate:</span>
                            <span><?php echo APP_CURRENCY . number_format($receiptBooking['per_hour_fee'], 2); ?>/hr</span>
                        </div>
                        <div class="receipt-row">
                            <span>Billing Type:</span>
                            <span style="text-transform: capitalize;"><?php echo htmlspecialchars($receiptBooking['booking_type']); ?></span>
                        </div>

                        <div class="receipt-total">
                            <span>TOTAL PAID:</span>
                            <span><?php echo APP_CURRENCY . number_format($receiptBooking['fee'], 2); ?></span>
                        </div>

                        <div class="receipt-footer">
                            <p>Thank you for parking with us!</p>
                            <p style="margin-top: 4px;">AI Optimized Spaces by ParkFlow</p>
                        </div>
                    </div>
                </div>

                <div style="display: flex; gap: 12px; justify-content: center; margin-top: 24px;">
                    <button class="btn" onclick="closeModal('receipt-modal')">Close</button>
                    <button class="btn btn-primary" onclick="printReceipt()">
                        <i class="fa-solid fa-print"></i>
                        Print Receipt
                    </button>
                </div>

            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
