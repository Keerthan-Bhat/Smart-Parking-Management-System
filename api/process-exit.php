<?php
// API - Process Vehicle Check-Out & Fee Payment
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

// Auth check
Auth::checkAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../exit.php");
    exit;
}

$bookingId = isset($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0;

if ($bookingId <= 0) {
    $_SESSION['flash_error'] = "Invalid booking reference.";
    header("Location: ../exit.php");
    exit;
}

try {
    $db = DB::getConnection();
    $db->beginTransaction();

    // 1. Fetch booking details
    $bookingStmt = $db->prepare("
        SELECT 
            b.booking_id, 
            b.slot_id, 
            b.vehicle_id, 
            b.entry_time, 
            b.status,
            s.slot_number,
            v.plate_number,
            v.type as vehicle_type,
            r.per_hour_fee
        FROM bookings b
        JOIN slots s ON b.slot_id = s.slot_id
        JOIN vehicles v ON b.vehicle_id = v.vehicle_id
        LEFT JOIN rates r ON v.type = r.vehicle_type
        WHERE b.booking_id = ? AND b.status = 'parked'
        FOR UPDATE
    ");
    $bookingStmt->execute([$bookingId]);
    $booking = $bookingStmt->fetch();

    if (!$booking) {
        $_SESSION['flash_error'] = "Checkout failed: Booking record is not active or has already checked out.";
        $db->rollBack();
        header("Location: ../exit.php");
        exit;
    }

    // 2. Perform fee calculation
    $entryTime = new DateTime($booking['entry_time']);
    $exitTime = new DateTime(); // Current time
    
    $interval = $entryTime->diff($exitTime);
    
    // Total hours rounded up (minimum 1 hour)
    $totalMinutes = ($interval->days * 24 * 60) + ($interval->h * 60) + $interval->i;
    $totalHours = ceil($totalMinutes / 60);
    if ($totalHours < 1) {
        $totalHours = 1;
    }

    $rate = $booking['per_hour_fee'] !== null ? (float)$booking['per_hour_fee'] : 2.00; // fallback $2/hr
    $calculatedFee = $totalHours * $rate;

    // 3. Update database status
    $updateBooking = $db->prepare("
        UPDATE bookings 
        SET exit_time = NOW(), status = 'completed', fee = ? 
        WHERE booking_id = ?
    ");
    $updateBooking->execute([$calculatedFee, $bookingId]);

    // Free the slot
    $updateSlot = $db->prepare("UPDATE slots SET status = 'free' WHERE slot_id = ?");
    $updateSlot->execute([$booking['slot_id']]);

    $db->commit();

    // 4. Session flag for rendering printable receipt in checkout screen
    $_SESSION['flash_success'] = "Vehicle {$booking['plate_number']} successfully checked out from Slot {$booking['slot_number']}. Total Fee: " . APP_CURRENCY . number_format($calculatedFee, 2);
    $_SESSION['receipt_booking_id'] = $bookingId;

    header("Location: ../exit.php");
    exit;

} catch (Exception $e) {
    if (isset($db)) $db->rollBack();
    $_SESSION['flash_error'] = "Error during check-out: " . $e->getMessage();
    header("Location: ../exit.php");
    exit;
}
?>
