<?php
// API - Fetch Slot Status, Live Stats, and Recent Activities
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

// Auth Check
if (!Auth::isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

try {
    $db = DB::getConnection();

    // 1. Housekeeping: Auto-release expired reservations (15-min grace period)
    $gracePeriod = RESERVATION_GRACE_PERIOD;
    
    // First, find bookings that are expired
    $expiredStmt = $db->prepare("
        SELECT booking_id, slot_id 
        FROM bookings 
        WHERE status = 'reserved' 
        AND NOW() > DATE_ADD(reservation_from, INTERVAL ? MINUTE)
    ");
    $expiredStmt->execute([$gracePeriod]);
    $expiredBookings = $expiredStmt->fetchAll();

    if (!empty($expiredBookings)) {
        $db->beginTransaction();
        
        $updateBooking = $db->prepare("UPDATE bookings SET status = 'cancelled' WHERE booking_id = ?");
        $updateSlot = $db->prepare("UPDATE slots SET status = 'free' WHERE slot_id = ?");
        
        foreach ($expiredBookings as $booking) {
            $updateBooking->execute([$booking['booking_id']]);
            $updateSlot->execute([$booking['slot_id']]);
        }
        
        $db->commit();
    }

    // 2. Fetch all slots with plate number if occupied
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
    $slots = $slotsStmt->fetchAll();

    // 3. Fetch current live stats
    $statsStmt = $db->query("SELECT status, COUNT(*) as count FROM slots GROUP BY status");
    $slotCounts = ['free' => 0, 'occupied' => 0, 'reserved' => 0];
    while ($row = $statsStmt->fetch()) {
        $slotCounts[$row['status']] = (int)$row['count'];
    }
    $totalSlots = array_sum($slotCounts);
    
    $occupancyRate = 0;
    if ($totalSlots > 0) {
        $occupancyRate = round((($slotCounts['occupied'] + $slotCounts['reserved']) / $totalSlots) * 100);
    }

    $earningsStmt = $db->query("SELECT SUM(fee) as total FROM bookings WHERE status = 'completed' AND DATE(exit_time) = CURDATE()");
    $todayEarnings = (float)$earningsStmt->fetch()['total'];

    // 4. Fetch recent activity (Limit to 8 items)
    $activityQuery = "
        SELECT 
            b.booking_id,
            b.booking_type,
            b.entry_time,
            b.exit_time,
            b.status,
            b.fee,
            s.slot_number,
            v.plate_number,
            v.type as vehicle_type
        FROM bookings b
        JOIN slots s ON b.slot_id = s.slot_id
        JOIN vehicles v ON b.vehicle_id = v.vehicle_id
        ORDER BY b.created_at DESC, b.booking_id DESC
        LIMIT 8
    ";
    $activityStmt = $db->query($activityQuery);
    $activitiesRaw = $activityStmt->fetchAll();
    
    $activities = [];
    foreach ($activitiesRaw as $act) {
        $timeStr = '';
        $title = '';
        $desc = '';
        $typeClass = '';

        if ($act['status'] === 'parked') {
            $timeStr = date('H:i', strtotime($act['entry_time']));
            $title = "Vehicle Entry: {$act['plate_number']}";
            $desc = "Parked in {$act['slot_number']} ({$act['vehicle_type']})";
            $typeClass = 'check-in';
        } elseif ($act['status'] === 'completed') {
            $timeStr = date('H:i', strtotime($act['exit_time']));
            $title = "Vehicle Exit: {$act['plate_number']}";
            $desc = "Departed {$act['slot_number']} - Fee: " . APP_CURRENCY . number_format($act['fee'], 2);
            $typeClass = 'check-out';
        } elseif ($act['status'] === 'reserved') {
            $timeStr = date('H:i', strtotime($act['entry_time'] ?: $act['created_at']));
            $title = "Slot Reserved: {$act['slot_number']}";
            $desc = "Reserved for {$act['plate_number']}";
            $typeClass = 'reserved';
        } elseif ($act['status'] === 'cancelled') {
            $timeStr = date('H:i', strtotime($act['exit_time'] ?: $act['created_at']));
            $title = "Reservation Cancelled";
            $desc = "Plate {$act['plate_number']} on slot {$act['slot_number']} released";
            $typeClass = 'cancelled';
        }

        $activities[] = [
            'id' => $act['booking_id'],
            'time' => $timeStr,
            'title' => $title,
            'desc' => $desc,
            'class' => $typeClass
        ];
    }

    echo json_encode([
        'success' => true,
        'slots' => $slots,
        'stats' => [
            'total' => $totalSlots,
            'free' => $slotCounts['free'],
            'occupied' => $slotCounts['occupied'],
            'reserved' => $slotCounts['reserved'],
            'occupancy_rate' => $occupancyRate,
            'today_earnings' => $todayEarnings
        ],
        'activities' => $activities
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Server Error: ' . $e->getMessage()
    ]);
}
?>
