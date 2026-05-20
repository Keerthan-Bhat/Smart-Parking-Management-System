<?php
// API - Process Slot Booking Reservation
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

// Auth check
Auth::checkAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../bookings.php");
    exit;
}

$plateNumber = strtoupper(trim($_POST['plate_number'] ?? ''));
$vehicleType = $_POST['vehicle_type'] ?? 'car';
$slotId = isset($_POST['slot_id']) ? (int)$_POST['slot_id'] : 0;
$resFrom = $_POST['reservation_from'] ?? '';
$resTo = $_POST['reservation_to'] ?? '';

if (empty($plateNumber) || $slotId <= 0 || empty($resFrom) || empty($resTo)) {
    $_SESSION['flash_error'] = "All reservation form fields are required.";
    header("Location: ../bookings.php");
    exit;
}

try {
    $db = DB::getConnection();
    
    // Normalize times
    $fromDateTime = new DateTime($resFrom);
    $toDateTime = new DateTime($resTo);
    $now = new DateTime();

    // Check future times
    if ($fromDateTime <= $now && $fromDateTime->diff($now)->i > 5) { // 5 mins leniency
        $_SESSION['flash_error'] = "Reservation start time must be in the future.";
        header("Location: ../bookings.php");
        exit;
    }

    if ($toDateTime <= $fromDateTime) {
        $_SESSION['flash_error'] = "Reservation end time must be after the start time.";
        header("Location: ../bookings.php");
        exit;
    }

    $db->beginTransaction();

    // 1. Get or create vehicle
    $vStmt = $db->prepare("SELECT vehicle_id, type FROM vehicles WHERE plate_number = ?");
    $vStmt->execute([$plateNumber]);
    $vehicle = $vStmt->fetch();

    if ($vehicle) {
        $vehicleId = $vehicle['vehicle_id'];
        if ($vehicle['type'] !== $vehicleType) {
            $updateV = $db->prepare("UPDATE vehicles SET type = ? WHERE vehicle_id = ?");
            $updateV->execute([$vehicleType, $vehicleId]);
        }
    } else {
        $insertV = $db->prepare("INSERT INTO vehicles (plate_number, type) VALUES (?, ?)");
        $insertV->execute([$plateNumber, $vehicleType]);
        $vehicleId = $db->lastInsertId();
    }

    // 2. Check if vehicle is already parked or has active reservation
    $checkActive = $db->prepare("
        SELECT booking_id, status 
        FROM bookings 
        WHERE vehicle_id = ? AND status IN ('parked', 'reserved')
        LIMIT 1
    ");
    $checkActive->execute([$vehicleId]);
    $active = $checkActive->fetch();

    if ($active) {
        $_SESSION['flash_error'] = "This vehicle already has an active stay or reservation (Status: " . ucfirst($active['status']) . ").";
        $db->rollBack();
        header("Location: ../bookings.php");
        exit;
    }

    // 3. Check Slot availability & vehicle type compatibility
    $slotStmt = $db->prepare("SELECT status, vehicle_type, slot_number FROM slots WHERE slot_id = ? FOR UPDATE");
    $slotStmt->execute([$slotId]);
    $slot = $slotStmt->fetch();

    if (!$slot) {
        $_SESSION['flash_error'] = "Selected slot does not exist.";
        $db->rollBack();
        header("Location: ../bookings.php");
        exit;
    }

    if ($slot['status'] !== 'free') {
        $_SESSION['flash_error'] = "Selected slot is currently " . $slot['status'] . " and cannot be reserved.";
        $db->rollBack();
        header("Location: ../bookings.php");
        exit;
    }

    if ($slot['vehicle_type'] !== $vehicleType) {
        $_SESSION['flash_error'] = "Slot " . $slot['slot_number'] . " is designated for " . $slot['vehicle_type'] . "s, but you selected a " . $vehicleType . ".";
        $db->rollBack();
        header("Location: ../bookings.php");
        exit;
    }

    // 4. Create the Booking reservation
    $insertBooking = $db->prepare("
        INSERT INTO bookings (slot_id, vehicle_id, booking_type, reservation_from, reservation_to, status) 
        VALUES (?, ?, 'reservation', ?, ?, 'reserved')
    ");
    $insertBooking->execute([
        $slotId,
        $vehicleId,
        $fromDateTime->format('Y-m-d H:i:s'),
        $toDateTime->format('Y-m-d H:i:s')
    ]);

    // Update Slot status to reserved
    $updateSlot = $db->prepare("UPDATE slots SET status = 'reserved' WHERE slot_id = ?");
    $updateSlot->execute([$slotId]);

    $db->commit();

    $_SESSION['flash_success'] = "Slot {$slot['slot_number']} successfully reserved for vehicle {$plateNumber}!";
    header("Location: ../bookings.php");
    exit;

} catch (Exception $e) {
    if (isset($db)) $db->rollBack();
    $_SESSION['flash_error'] = "Error booking reservation: " . $e->getMessage();
    header("Location: ../bookings.php");
    exit;
}
?>
