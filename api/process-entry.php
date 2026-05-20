<?php
// API - Process Vehicle Check-In
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

// Auth check
Auth::checkAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../entry.php");
    exit;
}

$plateNumber = strtoupper(trim($_POST['plate_number'] ?? ''));
$vehicleType = $_POST['vehicle_type'] ?? 'car';
$slotId = $_POST['slot_id'] ?? 'auto';

if (empty($plateNumber)) {
    $_SESSION['flash_error'] = "License plate number is required.";
    header("Location: ../entry.php");
    exit;
}

try {
    $db = DB::getConnection();
    $db->beginTransaction();

    // 1. Get or create vehicle record
    $vStmt = $db->prepare("SELECT vehicle_id, type FROM vehicles WHERE plate_number = ?");
    $vStmt->execute([$plateNumber]);
    $vehicle = $vStmt->fetch();

    if ($vehicle) {
        $vehicleId = $vehicle['vehicle_id'];
        // If vehicle type is different, update it
        if ($vehicle['type'] !== $vehicleType) {
            $updateV = $db->prepare("UPDATE vehicles SET type = ? WHERE vehicle_id = ?");
            $updateV->execute([$vehicleType, $vehicleId]);
        }
    } else {
        // Insert new vehicle
        $insertV = $db->prepare("INSERT INTO vehicles (plate_number, type) VALUES (?, ?)");
        $insertV->execute([$plateNumber, $vehicleType]);
        $vehicleId = $db->lastInsertId();
    }

    // 2. Check if vehicle is already parked inside the lot
    $checkParked = $db->prepare("SELECT booking_id FROM bookings WHERE vehicle_id = ? AND status = 'parked'");
    $checkParked->execute([$vehicleId]);
    if ($checkParked->fetch()) {
        $_SESSION['flash_error'] = "Vehicle {$plateNumber} is already checked in and parked.";
        $db->rollBack();
        header("Location: ../entry.php");
        exit;
    }

    // 3. Resolve the parking slot assignment
    $finalSlotId = null;
    $isReservationCheckIn = false;
    $reservationBookingId = null;

    // Check if there is an active future/current reservation for this vehicle & slot
    $checkReservation = $db->prepare("
        SELECT booking_id, slot_id 
        FROM bookings 
        WHERE vehicle_id = ? AND status = 'reserved' 
        LIMIT 1
    ");
    $checkReservation->execute([$vehicleId]);
    $reservation = $checkReservation->fetch();

    if ($reservation) {
        // The vehicle has a reservation! Use that slot.
        $finalSlotId = $reservation['slot_id'];
        $reservationBookingId = $reservation['booking_id'];
        $isReservationCheckIn = true;
    } else {
        // Normal check-in
        if ($slotId === 'auto') {
            // Find nearest available free slot matching vehicle type
            // Ordering by slot_number ensures structured filing
            $findSlot = $db->prepare("
                SELECT slot_id 
                FROM slots 
                WHERE status = 'free' AND vehicle_type = ? 
                ORDER BY slot_number ASC 
                LIMIT 1
            ");
            $findSlot->execute([$vehicleType]);
            $freeSlot = $findSlot->fetch();
            
            if (!$freeSlot) {
                $_SESSION['flash_error'] = "Check-in failed: No free slots available for vehicle type '" . ucfirst($vehicleType) . "'.";
                $db->rollBack();
                header("Location: ../entry.php");
                exit;
            }
            $finalSlotId = $freeSlot['slot_id'];
        } else {
            // Manual selection check
            $finalSlotId = (int)$slotId;
            $checkSlot = $db->prepare("SELECT status, vehicle_type FROM slots WHERE slot_id = ?");
            $checkSlot->execute([$finalSlotId]);
            $slotDetails = $checkSlot->fetch();
            
            if (!$slotDetails) {
                $_SESSION['flash_error'] = "Check-in failed: Selected slot does not exist.";
                $db->rollBack();
                header("Location: ../entry.php");
                exit;
            }
            
            if ($slotDetails['status'] !== 'free') {
                $_SESSION['flash_error'] = "Check-in failed: Selected slot is already " . $slotDetails['status'] . ".";
                $db->rollBack();
                header("Location: ../entry.php");
                exit;
            }

            if ($slotDetails['vehicle_type'] !== $vehicleType) {
                $_SESSION['flash_error'] = "Check-in failed: Selected slot is configured for " . $slotDetails['vehicle_type'] . "s, but vehicle is a " . $vehicleType . ".";
                $db->rollBack();
                header("Location: ../entry.php");
                exit;
            }
        }
    }

    // 4. Update Database States
    // Get Slot Number for display feedback
    $numStmt = $db->prepare("SELECT slot_number FROM slots WHERE slot_id = ?");
    $numStmt->execute([$finalSlotId]);
    $slotNumber = $numStmt->fetchColumn();

    if ($isReservationCheckIn) {
        // Convert reservation into active parked booking
        $updateBooking = $db->prepare("
            UPDATE bookings 
            SET entry_time = NOW(), status = 'parked' 
            WHERE booking_id = ?
        ");
        $updateBooking->execute([$reservationBookingId]);
    } else {
        // Create new walk-in booking record
        $insertBooking = $db->prepare("
            INSERT INTO bookings (slot_id, vehicle_id, booking_type, entry_time, status) 
            VALUES (?, ?, 'walk_in', NOW(), 'parked')
        ");
        $insertBooking->execute([$finalSlotId, $vehicleId]);
    }

    // Update Slot status to occupied
    $updateSlot = $db->prepare("UPDATE slots SET status = 'occupied' WHERE slot_id = ?");
    $updateSlot->execute([$finalSlotId]);

    $db->commit();

    $message = "Vehicle {$plateNumber} successfully checked in to Slot {$slotNumber}.";
    if ($isReservationCheckIn) {
        $message .= " (Reservation claimed)";
    }
    $_SESSION['flash_success'] = $message;
    header("Location: ../dashboard.php");
    exit;

} catch (Exception $e) {
    if (isset($db)) $db->rollBack();
    $_SESSION['flash_error'] = "Error during check-in: " . $e->getMessage();
    header("Location: ../entry.php");
    exit;
}
?>
