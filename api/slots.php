<?php
/**
 * Real-time Available Slot Calculator API
 * Checks branch hours, branch holidays, stylist hours/weekly_off/leaves,
 * total service duration, and existing bookings to prevent double booking.
 */
require_once __DIR__ . '/../config/app.php';
header('Content-Type: application/json');

$branchId = (int)($_GET['branch_id'] ?? 0);
$stylistId = (int)($_GET['stylist_id'] ?? 0); // 0 = Any available
$date = trim($_GET['date'] ?? date('Y-m-d'));
$duration = max(15, (int)($_GET['duration'] ?? 60));
$serviceIds = array_values(array_filter(array_map('intval', explode(',', (string)($_GET['service_ids'] ?? '')))));

if (!$branchId || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode(['ok' => false, 'slots' => [], 'message' => 'Invalid parameters']);
    exit;
}

if ($date < date('Y-m-d')) {
    echo json_encode(['ok' => true, 'slots' => [], 'reason' => 'Past date']);
    exit;
}

// 1. Check Branch & Holidays
$stmt = db()->prepare('SELECT * FROM branches WHERE id = ? AND is_active = 1');
$stmt->execute([$branchId]);
$branch = $stmt->fetch();
if (!$branch) {
    echo json_encode(['ok' => false, 'slots' => []]);
    exit;
}

$hStmt = db()->prepare('SELECT id FROM branch_holidays WHERE holiday_date = ? AND (branch_id IS NULL OR branch_id = ?)');
$hStmt->execute([$date, $branchId]);
if ($hStmt->fetch()) {
    echo json_encode(['ok' => true, 'slots' => [], 'reason' => 'Salon holiday']);
    exit;
}

// 2. Get candidate stylists
$dayName = date('l', strtotime($date));
if ($stylistId > 0) {
    $stStmt = db()->prepare('SELECT * FROM stylists WHERE id = ? AND branch_id = ? AND is_active = 1');
    $stStmt->execute([$stylistId, $branchId]);
    $stylists = $stStmt->fetchAll();
} else {
    $stStmt = db()->prepare('SELECT * FROM stylists WHERE branch_id = ? AND is_active = 1');
    $stStmt->execute([$branchId]);
    $stylists = $stStmt->fetchAll();
}

// Filter out stylists on weekly off or leave
$availableStylists = [];
foreach ($stylists as $st) {
    if (strcasecmp((string)$st['weekly_off'], $dayName) === 0) {
        continue;
    }
    $lStmt = db()->prepare('SELECT id FROM stylist_leaves WHERE stylist_id = ? AND leave_date = ?');
    $lStmt->execute([$st['id'], $date]);
    if ($lStmt->fetch()) {
        continue;
    }
    if (!empty($serviceIds) && $stylistId === 0) {
        $in = implode(',', array_fill(0, count($serviceIds), '?'));
        $mChk = db()->prepare("SELECT COUNT(*) FROM stylist_services WHERE stylist_id = ? AND service_id IN ($in)");
        $mChk->execute(array_merge([(int)$st['id']], $serviceIds));
        $stHasMap = db()->prepare('SELECT COUNT(*) FROM stylist_services WHERE stylist_id = ?');
        $stHasMap->execute([(int)$st['id']]);
        if ((int)$stHasMap->fetchColumn() > 0 && (int)$mChk->fetchColumn() === 0) {
            continue;
        }
    }
    $availableStylists[] = $st;
}

if (empty($availableStylists)) {
    echo json_encode(['ok' => true, 'slots' => [], 'reason' => 'No stylists available on this date']);
    exit;
}

// 3. Fetch existing active bookings for that date & branch
$bStmt = db()->prepare("SELECT stylist_id, start_time, end_time FROM bookings WHERE branch_id = ? AND booking_date = ? AND status NOT IN ('cancelled', 'no-show')");
$bStmt->execute([$branchId, $date]);
$existingBookings = $bStmt->fetchAll();

$intervalMins = max(15, (int)get_setting('slot_interval_minutes', '30'));
$branchOpen = strtotime($date . ' ' . $branch['open_time']);
$branchClose = strtotime($date . ' ' . $branch['close_time']);
$nowTs = time() + 1800; // require at least 30 mins lead time today

$slots = [];
for ($t = $branchOpen; ($t + $duration * 60) <= $branchClose; $t += $intervalMins * 60) {
    if ($date === date('Y-m-d') && $t < $nowTs) {
        continue;
    }
    $slotStart = $t;
    $slotEnd = $t + ($duration * 60);
    $freeStylistId = null;

    foreach ($availableStylists as $st) {
        $stStart = strtotime($date . ' ' . $st['work_start']);
        $stEnd = strtotime($date . ' ' . $st['work_end']);
        if ($slotStart < $stStart || $slotEnd > $stEnd) {
            continue;
        }
        $conflict = false;
        foreach ($existingBookings as $bk) {
            if ((int)$bk['stylist_id'] === (int)$st['id']) {
                $bkStart = strtotime($date . ' ' . $bk['start_time']);
                $bkEnd = strtotime($date . ' ' . $bk['end_time']);
                if ($slotStart < $bkEnd && $slotEnd > $bkStart) {
                    $conflict = true;
                    break;
                }
            }
        }
        if (!$conflict) {
            $freeStylistId = (int)$st['id'];
            break;
        }
    }

    if ($freeStylistId !== null) {
        $slots[] = [
            'time' => date('H:i', $slotStart),
            'label' => date('h:i A', $slotStart),
            'stylist_id' => $freeStylistId,
        ];
    }
}

echo json_encode(['ok' => true, 'slots' => $slots]);
