<?php
// Handle POST actions BEFORE any HTML output
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'cancel' && !empty($_POST['booking_id'])) {
        // Fetch booking details before deleting (for notification)
        $bookingStmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ?");
        $bookingStmt->execute([(int)$_POST['booking_id']]);
        $booking = $bookingStmt->fetch(PDO::FETCH_ASSOC);

        if ($booking) {
            // Send refund notification to the user
            if ($booking['user_id']) {
                $notifMsg = 'Your booking for "' . $booking['event_name'] . '" (Receipt: ' . $booking['receipt_number'] . ') has been cancelled. Ticket amount of ₱' . number_format($booking['price'], 2) . ' will be refunded.';
                $nStmt = $pdo->prepare("INSERT INTO notifications (user_id, type, message) VALUES (?, 'booking_refund', ?)");
                $nStmt->execute([$booking['user_id'], $notifMsg]);
            }

            $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
            $stmt->execute([(int)$_POST['booking_id']]);
        }

        header('Location: bookings.php?msg=cancelled');
        exit;
    }
}

require_once 'includes/header.php';

$eventFilter = $_GET['event'] ?? '';
$sectionFilter = $_GET['section'] ?? '';
$searchFilter = $_GET['q'] ?? '';
$dateFilter = $_GET['date'] ?? '';

$where = [];
$params = [];
if ($eventFilter) { $where[] = 'b.event_name = ?'; $params[] = $eventFilter; }
if ($sectionFilter) { $where[] = 'b.seat_section = ?'; $params[] = $sectionFilter; }
if ($dateFilter) { $where[] = 'DATE(b.booked_at) = ?'; $params[] = $dateFilter; }
if ($searchFilter) { $where[] = "(b.first_name LIKE ? OR b.last_name LIKE ? OR b.email LIKE ? OR b.receipt_number LIKE ?)"; $s = "%$searchFilter%"; $params = array_merge($params, [$s,$s,$s,$s]); }

$sql = "SELECT b.*, e.venue FROM bookings b LEFT JOIN events e ON b.event_name = e.event_name";
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY b.booked_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalBookings = count($bookings);
$totalRevenue = array_sum(array_column($bookings, 'price'));
$uniqueEvents = count(array_unique(array_column($bookings, 'event_name')));

$allEvents = $pdo->query("SELECT DISTINCT event_name FROM bookings ORDER BY event_name")->fetchAll(PDO::FETCH_COLUMN);
$allSections = $pdo->query("SELECT DISTINCT seat_section FROM bookings WHERE seat_section != '' ORDER BY seat_section")->fetchAll(PDO::FETCH_COLUMN);
?>

<div class="admin-topbar">
    <h1>Ticket Bookings</h1>
    <div class="topbar-right">
        <div class="booking-stat-mini">
            <svg viewBox="0 0 24 24" style="width:14px;height:14px;fill:var(--gold)"><path d="M20 12c0-1.1.9-2 2-2V6c0-1.1-.9-2-2-2H4c-1.1 0-1.99.9-1.99 2v4c1.1 0 1.99.9 1.99 2s-.89 2-2 2v4c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2v-4c-1.1 0-2-.9-2-2z"/></svg>
            <?php echo $totalBookings; ?> Bookings
        </div>
        <div class="topbar-avatar">A</div>
    </div>
</div>

<div class="admin-content">
    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'cancelled'): ?>
        <div style="padding:12px 20px;background:var(--red-bg);color:#ef4444;border:1px solid rgba(239,68,68,0.2);border-radius:10px;margin-bottom:20px;font-size:13px;font-weight:600">
            Booking has been cancelled and removed. The user has been notified about the refund.
        </div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats-grid" style="grid-template-columns:repeat(3,1fr)">
        <div class="stat-card">
            <div class="stat-icon tickets">
                <svg viewBox="0 0 24 24"><path d="M20 12c0-1.1.9-2 2-2V6c0-1.1-.9-2-2-2H4c-1.1 0-1.99.9-1.99 2v4c1.1 0 1.99.9 1.99 2s-.89 2-2 2v4c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2v-4c-1.1 0-2-.9-2-2z"/></svg>
            </div>
            <div class="stat-info">
                <h3><?php echo $totalBookings; ?></h3>
                <p>Total Bookings</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon merch">
                <svg viewBox="0 0 24 24"><path d="M11.8 10.9c-2.27-.59-3-1.2-3-2.15 0-1.09 1.01-1.85 2.7-1.85 1.78 0 2.44.85 2.5 2.1h2.21c-.07-1.72-1.12-3.3-3.21-3.81V3h-3v2.16c-1.94.42-3.5 1.68-3.5 3.61 0 2.31 1.91 3.46 4.7 4.13 2.5.6 3 1.48 3 2.41 0 .69-.49 1.79-2.7 1.79-2.06 0-2.87-.92-2.98-2.1h-2.2c.12 2.19 1.76 3.42 3.68 3.83V21h3v-2.15c1.95-.37 3.5-1.5 3.5-3.55 0-2.84-2.43-3.81-4.7-4.4z"/></svg>
            </div>
            <div class="stat-info">
                <h3>&#8369;<?php echo number_format($totalRevenue, 2); ?></h3>
                <p>Total Revenue</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:linear-gradient(135deg,#6366f1,#818cf8)">
                <svg viewBox="0 0 24 24"><path d="M19 3h-1V1h-2v2H8V1H6v2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V8h14v11z"/></svg>
            </div>
            <div class="stat-info">
                <h3><?php echo $uniqueEvents; ?></h3>
                <p>Events with Bookings</p>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="admin-card">
        <div class="admin-card-header">
            <h2>All Bookings</h2>
            <form method="GET" class="booking-filters">
                <select name="event" onchange="this.form.submit()">
                    <option value="">All Events</option>
                    <?php foreach ($allEvents as $ev): ?>
                        <option value="<?php echo htmlspecialchars($ev); ?>" <?php echo $eventFilter === $ev ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($ev); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select name="section" onchange="this.form.submit()">
                    <option value="">All Sections</option>
                    <?php foreach ($allSections as $sec): ?>
                        <option value="<?php echo htmlspecialchars($sec); ?>" <?php echo $sectionFilter === $sec ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($sec); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="date" name="date" value="<?php echo htmlspecialchars($dateFilter); ?>" onchange="this.form.submit()" style="color-scheme:dark">
                <input type="text" name="q" value="<?php echo htmlspecialchars($searchFilter); ?>" placeholder="Search name, email, receipt..." class="table-search">
                <button type="submit" class="btn-add" style="padding:8px 16px">
                    <svg viewBox="0 0 24 24"><path d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
                    Search
                </button>
                <?php if ($eventFilter || $sectionFilter || $searchFilter || $dateFilter): ?>
                    <a href="bookings.php" class="btn-cancel" style="padding:8px 16px;font-size:12px">Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <table class="admin-table" id="bookings-table">
            <thead>
                <tr>
                    <th>Receipt #</th>
                    <th>Guest Name</th>
                    <th>Email</th>
                    <th>Contact</th>
                    <th>Event</th>
                    <th>Section</th>
                    <th>Type</th>
                    <th>Price</th>
                    <th>Booked</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($bookings)): ?>
                    <tr><td colspan="10" style="text-align:center;color:var(--text-muted);padding:40px">No bookings found.</td></tr>
                <?php else: foreach ($bookings as $b): ?>
                    <tr>
                        <td style="font-family:monospace;font-size:11px;letter-spacing:0.5px;color:var(--gold)"><?php echo htmlspecialchars($b['receipt_number']); ?></td>
                        <td style="font-weight:600"><?php echo htmlspecialchars($b['last_name'] . ', ' . $b['first_name']); ?></td>
                        <td><?php echo htmlspecialchars($b['email'] ?? '—'); ?></td>
                        <td><?php echo htmlspecialchars($b['contact_number'] ?? '—'); ?></td>
                        <td style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?php echo htmlspecialchars($b['event_name']); ?></td>
                        <td>
                            <span class="badge badge-blue" style="font-size:10px"><?php echo htmlspecialchars($b['seat_section']); ?></span>
                        </td>
                        <td>
                            <span class="badge <?php echo $b['ticket_type'] === 'PRIORITY' ? 'badge-yellow' : 'badge-gray'; ?>">
                                <?php echo $b['ticket_type']; ?>
                            </span>
                        </td>
                        <td style="font-weight:600;color:var(--gold)">&#8369;<?php echo number_format($b['price'], 2); ?></td>
                        <td style="font-size:11px;color:var(--text-muted)"><?php echo date('M d, Y h:i A', strtotime($b['booked_at'])); ?></td>
                        <td>
                            <div class="action-btns">
                                <button class="btn-icon btn-edit" onclick="viewBooking(<?php echo htmlspecialchars(json_encode($b)); ?>)" title="View Details">
                                    <svg viewBox="0 0 24 24"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg>
                                </button>
                                <form method="POST" style="display:inline" onsubmit="return confirm('Cancel this booking? This will permanently remove it.')">
                                    <input type="hidden" name="action" value="cancel">
                                    <input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>">
                                    <button type="submit" class="btn-icon btn-delete" title="Cancel Booking">
                                        <svg viewBox="0 0 24 24"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Booking Detail Modal -->
<div class="modal-overlay" id="booking-modal">
    <div class="modal" style="width:520px">
        <button class="modal-close" onclick="closeModal('booking-modal')">&times;</button>
        <h3>Booking Details</h3>
        <div id="booking-detail-content">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
                <div class="form-group">
                    <label>Receipt Number</label>
                    <div id="bd-receipt" style="font-family:monospace;font-size:14px;color:var(--gold);padding:8px 0"></div>
                </div>
                <div class="form-group">
                    <label>Booked At</label>
                    <div id="bd-date" style="font-size:13px;color:var(--text-light);padding:8px 0"></div>
                </div>
            </div>
            <div style="height:1px;background:var(--border);margin:8px 0 16px"></div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
                <div class="form-group">
                    <label>Guest Name</label>
                    <div id="bd-name" style="font-size:14px;font-weight:600;padding:8px 0"></div>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <div id="bd-email" style="font-size:13px;padding:8px 0"></div>
                </div>
                <div class="form-group">
                    <label>Contact Number</label>
                    <div id="bd-contact" style="font-size:13px;padding:8px 0"></div>
                </div>
                <div class="form-group">
                    <label>Event</label>
                    <div id="bd-event" style="font-size:13px;font-weight:600;padding:8px 0"></div>
                </div>
            </div>
            <div style="height:1px;background:var(--border);margin:8px 0 16px"></div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px">
                <div class="form-group">
                    <label>Section</label>
                    <div id="bd-section" style="padding:8px 0"></div>
                </div>
                <div class="form-group">
                    <label>Ticket Type</label>
                    <div id="bd-type" style="padding:8px 0"></div>
                </div>
                <div class="form-group">
                    <label>Price</label>
                    <div id="bd-price" style="font-size:18px;font-weight:700;color:var(--gold);padding:8px 0"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function viewBooking(b) {
    document.getElementById('bd-receipt').textContent = b.receipt_number;
    document.getElementById('bd-date').textContent = b.booked_at;
    document.getElementById('bd-name').textContent = b.last_name + ', ' + b.first_name + (b.middle_name ? ' ' + b.middle_name : '');
    document.getElementById('bd-email').textContent = b.email || '—';
    document.getElementById('bd-contact').textContent = b.contact_number || '—';
    document.getElementById('bd-event').textContent = b.event_name;
    document.getElementById('bd-section').innerHTML = '<span class="badge badge-blue">' + b.seat_label + '</span>';
    document.getElementById('bd-type').innerHTML = '<span class="badge ' + (b.ticket_type === 'PRIORITY' ? 'badge-yellow' : 'badge-gray') + '">' + b.ticket_type + '</span>';
    document.getElementById('bd-price').textContent = '₱' + parseFloat(b.price).toLocaleString('en-PH', {minimumFractionDigits:2});
    openModal('booking-modal');
}
</script>

<?php require_once 'includes/footer.php'; ?>
