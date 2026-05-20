<?php
// API - Gemini Chatbot Handler
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

// Auth check
if (!Auth::isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Get POST prompt
$input = json_decode(file_get_contents('php://input'), true);
$prompt = trim($input['prompt'] ?? '');

if (empty($prompt)) {
    echo json_encode(['success' => false, 'response' => 'Please type a message.']);
    exit;
}

try {
    $db = DB::getConnection();

    // 1. Gather Live Database Context
    // Slot status summary
    $slotsStmt = $db->query("SELECT slot_number, floor, zone, status, vehicle_type FROM slots ORDER BY slot_number ASC");
    $slots = $slotsStmt->fetchAll();
    
    $freeSlots = [];
    $occupiedSlots = [];
    $reservedSlots = [];
    foreach ($slots as $s) {
        $desc = "{$s['slot_number']} ({$s['floor']}, {$s['zone']}, {$s['vehicle_type']})";
        if ($s['status'] === 'free') $freeSlots[] = $desc;
        elseif ($s['status'] === 'occupied') $occupiedSlots[] = $desc;
        elseif ($s['status'] === 'reserved') $reservedSlots[] = $desc;
    }

    // Rates configuration
    $ratesStmt = $db->query("SELECT vehicle_type, per_hour_fee FROM rates");
    $rates = $ratesStmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Overall Stats
    $todayRevenueStmt = $db->query("SELECT SUM(fee) as total FROM bookings WHERE status = 'completed' AND DATE(exit_time) = CURDATE()");
    $todayRevenue = (float)$todayRevenueStmt->fetchColumn();

    $allCompletedStmt = $db->query("SELECT COUNT(*) as cnt, SUM(fee) as total FROM bookings WHERE status = 'completed'");
    $completedData = $allCompletedStmt->fetch();
    $totalStays = (int)$completedData['cnt'];
    $allRevenue = (float)$completedData['total'];

    // Peak hours counts
    $peakQuery = "SELECT HOUR(entry_time) as hr, COUNT(*) as cnt FROM bookings WHERE entry_time IS NOT NULL GROUP BY HOUR(entry_time) ORDER BY cnt DESC LIMIT 3";
    $peakStmt = $db->query($peakQuery);
    $peaks = [];
    while ($row = $peakStmt->fetch()) {
        $peaks[] = $row['hr'] . ":00 (" . $row['cnt'] . " bookings)";
    }

    // 2. Format Context details as structured text
    $context = "SYSTEM CONTEXT - ParkFlow AI Parking Lot State:\n";
    $context .= "- Current date/time: " . date('Y-m-d H:i:s') . "\n";
    $context .= "- Current Day of Week: " . date('l') . "\n";
    $context .= "- Total Slots: " . count($slots) . " (" . count($freeSlots) . " free, " . count($occupiedSlots) . " occupied, " . count($reservedSlots) . " reserved)\n";
    $context .= "- Free Slots List: " . implode(', ', $freeSlots) . "\n";
    $context .= "- Occupied Slots List: " . implode(', ', $occupiedSlots) . "\n";
    $context .= "- Reserved Slots List: " . implode(', ', $reservedSlots) . "\n";
    $context .= "- Parking Rates: Car/SUV: $" . ($rates['car'] ?? 2.00) . "/hr, Motorcycle: $" . ($rates['bike'] ?? 1.00) . "/hr, Truck/Bus: $" . ($rates['truck'] ?? 5.00) . "/hr\n";
    $context .= "- Financial Summary: Today's completed revenue: $" . number_format($todayRevenue, 2) . ". Historical totals: " . $totalStays . " stays, generating $" . number_format($allRevenue, 2) . "\n";
    $context .= "- Peak entry hours: " . implode(', ', $peaks) . "\n";
    
    // 3. Check Gemini API configuration and call, or execute fallbacks
    $apiKey = GEMINI_API_KEY;

    if (!empty($apiKey)) {
        // Send request to Gemini API
        $payload = [
            'contents' => [
                [
                    'parts' => [
                        [
                            'text' => "You are the automated analytics assistant for the " . APP_NAME . " Parking Management System. Use the system statistics context below to answer the operator's query directly and concisely in natural English. Use bullet points or markdown tables where appropriate.\n\n" . $context . "\n\nUser Query: \"" . $prompt . "\""
                        ]
                    ]
                ]
            ]
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, GEMINI_API_URL . '?key=' . $apiKey);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        // 5 seconds timeout
        curl_setopt($ch, CURLOPT_TIMEOUT, 6);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 && $response) {
            $resData = json_decode($response, true);
            $aiText = $resData['candidates'][0]['content']['parts'][0]['text'] ?? '';
            
            if (!empty($aiText)) {
                echo json_encode(['success' => true, 'response' => $aiText]);
                exit;
            }
        }
    }

    // 4. RULE-BASED FALLBACK ENGINE (Triggers if API key missing or cURL fails/timeouts)
    // Converts prompt to lowercase for match
    $q = strtolower($prompt);
    $reply = '';

    if (str_contains($q, 'how much') || str_contains($q, 'revenue') || str_contains($q, 'earn') || str_contains($q, 'money') || str_contains($q, 'finance') || str_contains($q, 'earnings')) {
        $reply = "### Financial Analytics Summary\n\n";
        $reply .= "* **Today's Completed Revenue:** " . APP_CURRENCY . number_format($todayRevenue, 2) . "\n";
        $reply .= "* **All-Time Completed Stays:** {$totalStays} check-ins\n";
        $reply .= "* **All-Time Gross Income:** " . APP_CURRENCY . number_format($allRevenue, 2) . "\n\n";
        $reply .= "_Note: To get more advanced financial forecasts, please set your Gemini API key in `config.php`._";
    } elseif (str_contains($q, 'free') || str_contains($q, 'empty') || str_contains($q, 'available') || str_contains($q, 'space') || str_contains($q, 'vacancy')) {
        $reply = "### Available Slots Summary\n\n";
        $reply .= "Currently, there are **" . count($freeSlots) . "** vacant slots in the lot:\n\n";
        if (count($freeSlots) > 0) {
            foreach ($freeSlots as $fs) {
                $reply .= "* Slot `{$fs}`\n";
            }
        } else {
            $reply .= "Warning: The parking lot is completely full!\n";
        }
    } elseif (str_contains($q, 'occupied') || str_contains($q, 'full') || str_contains($q, 'busy') || str_contains($q, 'parked')) {
        $reply = "### Occupied Slots Summary\n\n";
        $reply .= "Currently, there are **" . count($occupiedSlots) . "** occupied slots and **" . count($reservedSlots) . "** reserved slots.\n\n";
        if (count($occupiedSlots) > 0) {
            $reply .= "**Occupied Slots:**\n";
            foreach ($occupiedSlots as $os) {
                $reply .= "* Slot `{$os}`\n";
            }
        }
        if (count($reservedSlots) > 0) {
            $reply .= "\n**Reserved Slots:**\n";
            foreach ($reservedSlots as $rs) {
                $reply .= "* Slot `{$rs}`\n";
            }
        }
    } elseif (str_contains($q, 'rate') || str_contains($q, 'price') || str_contains($q, 'charge') || str_contains($q, 'cost') || str_contains($q, 'fee')) {
        $reply = "### Hourly Pricing Configuration\n\n";
        $reply .= "Current hourly parking rates for vehicles:\n\n";
        $reply .= "* **Cars / SUVs:** " . APP_CURRENCY . number_format($rates['car'] ?? 2.00, 2) . " / hour\n";
        $reply .= "* **Motorcycles / Bicycles:** " . APP_CURRENCY . number_format($rates['bike'] ?? 1.00, 2) . " / hour\n";
        $reply .= "* **Heavy Trucks / Buses:** " . APP_CURRENCY . number_format($rates['truck'] ?? 5.00, 2) . " / hour\n";
    } elseif (str_contains($q, 'peak') || str_contains($q, 'busy hour') || str_contains($q, 'heatmap')) {
        $reply = "### Peak Hour Analytics\n\n";
        $reply .= "Based on entry logs, our peak times are:\n\n";
        if (!empty($peaks)) {
            foreach ($peaks as $p) {
                $reply .= "* Hour **{$p}**\n";
            }
        } else {
            $reply .= "Not enough booking data to calculate peak times yet.\n";
        }
    } else {
        // General welcome fallback message
        $reply = "Hello! I am the **" . APP_NAME . " AI Assistant** running in analytical mode. I have access to your database details.\n\n";
        $reply .= "Currently, the lot status is:\n";
        $reply .= "* Total slots: **" . count($slots) . "** (**" . count($freeSlots) . "** empty, **" . count($occupiedSlots) . "** occupied, **" . count($reservedSlots) . "** reserved)\n";
        $reply .= "* Today's revenue: **" . APP_CURRENCY . number_format($todayRevenue, 2) . "**\n\n";
        $reply .= "Try asking me queries like:\n";
        $reply .= "1. _\"Which slots are empty?\"_\n";
        $reply .= "2. _\"How much revenue did we earn?\"_\n";
        $reply .= "3. _\"What are the current hourly parking rates?\"_\n\n";
        $reply .= "--- \n";
        $reply .= "*System Tip: Set your `GEMINI_API_KEY` in `config.php` to enable full natural language responses.*";
    }

    echo json_encode(['success' => true, 'response' => $reply]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'response' => 'Error processing chat query: ' . $e->getMessage()
    ]);
}
?>
