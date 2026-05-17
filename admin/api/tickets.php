<?php
session_start();
require_once __DIR__ . '/../../includes/db.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'create' || $action === 'update') {
    $id        = intval($_POST['id'] ?? 0);
    $name      = trim($_POST['event_name'] ?? '');
    $date      = trim($_POST['event_date'] ?? '');
    $venue     = trim($_POST['venue'] ?? '');
    $priceVip      = floatval($_POST['price_vip'] ?? 0);
    $pricePremium  = floatval($_POST['price_premium'] ?? 0);
    $priceStandard = floatval($_POST['price_standard'] ?? 0);
    $priceGeneral  = floatval($_POST['price_general'] ?? 0);
    $priceStart    = $priceGeneral > 0 ? $priceGeneral : min(array_filter([$priceVip, $pricePremium, $priceStandard, $priceGeneral]) ?: [0]);
    $status    = $_POST['status'] ?? 'Upcoming';

    $venueCapacities = ['Araneta Coliseum' => 150, 'SMX Convention Center' => 300, 'SM Mall of Asia Arena' => 500];
    $capacity  = isset($venueCapacities[$venue]) ? $venueCapacities[$venue] : intval($_POST['total_capacity'] ?? 150);

    $posterPath = null;
    if (isset($_FILES['poster']) && $_FILES['poster']['error'] === UPLOAD_ERR_OK && !empty($_FILES['poster']['tmp_name'])) {
        $uploadDir = __DIR__ . '/../uploads/events/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $ext = strtolower(pathinfo($_FILES['poster']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','webp'];
        if (in_array($ext, $allowed)) {
            $fname = 'event_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $dest = $uploadDir . $fname;
            if (move_uploaded_file($_FILES['poster']['tmp_name'], $dest)) {
                $posterPath = 'admin/uploads/events/' . $fname;
            } else {
                error_log('FPW Upload Error: move_uploaded_file failed for poster to ' . $dest);
            }
        } else {
            error_log('FPW Upload Error: disallowed extension ' . $ext);
        }
    } elseif (isset($_FILES['poster']) && $_FILES['poster']['error'] !== UPLOAD_ERR_NO_FILE) {
        error_log('FPW Upload Error: poster upload error code ' . $_FILES['poster']['error']);
    }

    if ($action === 'create') {
        $stmt = $pdo->prepare("INSERT INTO events (event_name, event_date, venue, price_start, price_vip, price_premium, price_standard, price_general, status, total_capacity, poster_path) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$name, $date, $venue, $priceStart, $priceVip, $pricePremium, $priceStandard, $priceGeneral, $status, $capacity, $posterPath]);
        $eventId = $pdo->lastInsertId();
    } else {
        $eventId = $id;
        $sql = "UPDATE events SET event_name=?, event_date=?, venue=?, price_start=?, price_vip=?, price_premium=?, price_standard=?, price_general=?, status=?, total_capacity=?";
        $params = [$name, $date, $venue, $priceStart, $priceVip, $pricePremium, $priceStandard, $priceGeneral, $status, $capacity];
        if ($posterPath) { $sql .= ", poster_path=?"; $params[] = $posterPath; }
        $sql .= " WHERE id=?";
        $params[] = $id;
        $pdo->prepare($sql)->execute($params);
    }

    if ($eventId) {
        // Clear old event matches + their side tables (CASCADE handles blue/red)
        $pdo->prepare("DELETE FROM event_matches WHERE event_id=?")->execute([$eventId]);
        $order = 1;

        $poolIds = $_POST['pool_matches'] ?? [];
        foreach ($poolIds as $pid) {
            $pid = intval($pid);
            $pm = $pdo->prepare("SELECT * FROM matches_pool WHERE id=?");
            $pm->execute([$pid]);
            $poolMatch = $pm->fetch(PDO::FETCH_ASSOC);
            if ($poolMatch) {
                $pdo->prepare("INSERT INTO event_matches (event_id, match_pool_id, match_title, wrestler1_id, wrestler2_id, match_type, match_order) VALUES (?,?,?,?,?,?,?)")
                    ->execute([$eventId, $poolMatch['id'], $poolMatch['match_title'] ?? null, $poolMatch['wrestler1_id'], $poolMatch['wrestler2_id'], $poolMatch['match_type'], $order]);
                $emId = $pdo->lastInsertId();

                // Copy blue side
                $blues = $pdo->prepare("SELECT wrestler_id FROM match_pool_blue WHERE match_id=?");
                $blues->execute([$pid]);
                $insBlue = $pdo->prepare("INSERT INTO event_match_blue (event_match_id, wrestler_id) VALUES (?,?)");
                foreach ($blues->fetchAll(PDO::FETCH_COLUMN) as $wid) { $insBlue->execute([$emId, $wid]); }

                // Copy red side
                $reds = $pdo->prepare("SELECT wrestler_id FROM match_pool_red WHERE match_id=?");
                $reds->execute([$pid]);
                $insRed = $pdo->prepare("INSERT INTO event_match_red (event_match_id, wrestler_id) VALUES (?,?)");
                foreach ($reds->fetchAll(PDO::FETCH_COLUMN) as $wid) { $insRed->execute([$emId, $wid]); }

                $order++;
            }
        }

        $matches = $_POST['matches'] ?? [];
        foreach ($matches as $m) {
            $w1 = intval($m['wrestler1'] ?? 0);
            $w2 = intval($m['wrestler2'] ?? 0);
            $mType = trim($m['match_type'] ?? 'Singles');
            if ($w1 > 0 && $w2 > 0 && $w1 !== $w2) {
                $pdo->prepare("INSERT INTO event_matches (event_id, wrestler1_id, wrestler2_id, match_type, match_order) VALUES (?,?,?,?,?)")
                    ->execute([$eventId, $w1, $w2, $mType, $order]);
                $order++;
            }
        }
    }

    header("Location: ../tickets.php");
    exit;
}

if ($action === 'create_match') {
    $matchTitle = trim($_POST['match_title'] ?? '');
    $mType = trim($_POST['match_type'] ?? 'Singles');
    $blueIds = array_filter(array_map('intval', $_POST['blue_wrestlers'] ?? []));
    $redIds  = array_filter(array_map('intval', $_POST['red_wrestlers'] ?? []));
    $blueCount = count($blueIds);
    $redCount  = count($redIds);

    if ($blueCount > 0 && $redCount > 0) {
        // Use first wrestler from each side as legacy wrestler1/wrestler2
        $w1 = $blueIds[0];
        $w2 = $redIds[0];
        $pdo->prepare("INSERT INTO matches_pool (match_title, wrestler1_id, wrestler2_id, match_type, blue_count, red_count) VALUES (?,?,?,?,?,?)")
            ->execute([$matchTitle ?: null, $w1, $w2, $mType, $blueCount, $redCount]);
        $matchId = $pdo->lastInsertId();

        $stmtBlue = $pdo->prepare("INSERT INTO match_pool_blue (match_id, wrestler_id) VALUES (?,?)");
        foreach ($blueIds as $bid) { $stmtBlue->execute([$matchId, $bid]); }

        $stmtRed = $pdo->prepare("INSERT INTO match_pool_red (match_id, wrestler_id) VALUES (?,?)");
        foreach ($redIds as $rid) { $stmtRed->execute([$matchId, $rid]); }
    }
    header("Location: ../tickets.php");
    exit;
}

if ($action === 'delete_match') {
    $id = intval($_POST['id'] ?? 0);
    if ($id > 0) {
        $pdo->prepare("DELETE FROM matches_pool WHERE id=?")->execute([$id]);
    }
    header("Location: ../tickets.php");
    exit;
}

if ($action === 'delete' || isset($_GET['delete'])) {
    $id = intval($_POST['id'] ?? $_GET['delete'] ?? 0);
    if ($id > 0) {

        $pdo->exec("CREATE TABLE IF NOT EXISTS booking_archives (
            id INT AUTO_INCREMENT PRIMARY KEY,
            original_booking_id INT,
            user_id INT,
            first_name VARCHAR(100),
            last_name VARCHAR(100),
            middle_name VARCHAR(100),
            email VARCHAR(255),
            contact_number VARCHAR(20),
            event_name VARCHAR(255),
            event_date VARCHAR(50),
            seat_section VARCHAR(50),
            seat_label VARCHAR(100),
            ticket_type VARCHAR(20),
            price DECIMAL(10,2),
            receipt_number VARCHAR(30),
            booked_at TIMESTAMP NULL,
            archived_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        $pdo->prepare("INSERT INTO booking_archives (original_booking_id, user_id, first_name, last_name, middle_name, email, contact_number, event_name, event_date, seat_section, seat_label, ticket_type, price, receipt_number, booked_at)
            SELECT id, user_id, first_name, last_name, middle_name, email, contact_number, event_name, event_date, seat_section, seat_label, ticket_type, price, receipt_number, booked_at
            FROM bookings WHERE event_name = (SELECT event_name FROM events WHERE id = ?)")->execute([$id]);
        $pdo->prepare("DELETE FROM bookings WHERE event_name = (SELECT event_name FROM events WHERE id = ?)")->execute([$id]);
        $pdo->prepare("DELETE FROM events WHERE id=?")->execute([$id]);
    }
    header("Location: ../tickets.php");
    exit;
}
