<?php require_once 'includes/header.php';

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

$eventFilter = $_GET['event'] ?? '';
$searchFilter = $_GET['q'] ?? '';

$where = [];
$params = [];
if ($eventFilter) { $where[] = 'event_name = ?'; $params[] = $eventFilter; }
if ($searchFilter) { $where[] = "(first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR receipt_number LIKE ?)"; $s = "%$searchFilter%"; $params = array_merge($params, [$s,$s,$s,$s]); }

$sql = "SELECT * FROM booking_archives";
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY archived_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$archives = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalArchived = count($archives);
$totalRevenue = array_sum(array_column($archives, 'price'));
$allEvents = $pdo->query("SELECT DISTINCT event_name FROM booking_archives ORDER BY event_name")->fetchAll(PDO::FETCH_COLUMN);
?>

<div class="admin-topbar">
    <h1>Booking Archives</h1>
    <div class="topbar-right">
        <div class="booking-stat-mini">
            <svg viewBox="0 0 24 24" style="width:14px;height:14px;fill:var(--gold)"><path d="M20.54 5.23l-1.39-1.68C18.88 3.21 18.47 3 18 3H6c-.47 0-.88.21-1.16.55L3.46 5.23C3.17 5.57 3 6.02 3 6.5V19c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V6.5c0-.48-.17-.93-.46-1.27zM12 17.5L6.5 12H10v-2h4v2h3.5L12 17.5zM5.12 5l.81-1h12l.94 1H5.12z"/></svg>
            <?php echo $totalArchived; ?> Archived
        </div>
        <div class="topbar-avatar">A</div>
    </div>
</div>

<div class="admin-content">
    <div class="stats-grid" style="grid-template-columns:repeat(2,1fr)">
        <div class="stat-card">
            <div class="stat-icon tickets">
                <svg viewBox="0 0 24 24"><path d="M20.54 5.23l-1.39-1.68C18.88 3.21 18.47 3 18 3H6c-.47 0-.88.21-1.16.55L3.46 5.23C3.17 5.57 3 6.02 3 6.5V19c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V6.5c0-.48-.17-.93-.46-1.27z"/></svg>
            </div>
            <div class="stat-info">
                <h3><?php echo $totalArchived; ?></h3>
                <p>Archived Bookings</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon merch">
                <svg viewBox="0 0 24 24"><path d="M11.8 10.9c-2.27-.59-3-1.2-3-2.15 0-1.09 1.01-1.85 2.7-1.85 1.78 0 2.44.85 2.5 2.1h2.21c-.07-1.72-1.12-3.3-3.21-3.81V3h-3v2.16c-1.94.42-3.5 1.68-3.5 3.61 0 2.31 1.91 3.46 4.7 4.13 2.5.6 3 1.48 3 2.41 0 .69-.49 1.79-2.7 1.79-2.06 0-2.87-.92-2.98-2.1h-2.2c.12 2.19 1.76 3.42 3.68 3.83V21h3v-2.15c1.95-.37 3.5-1.5 3.5-3.55 0-2.84-2.43-3.81-4.7-4.4z"/></svg>
            </div>
            <div class="stat-info">
                <h3>&#8369;<?php echo number_format($totalRevenue, 2); ?></h3>
                <p>Historical Revenue</p>
            </div>
        </div>
    </div>

    <div class="admin-card">
        <div class="admin-card-header">
            <h2>Archived Ticket History</h2>
            <form method="GET" class="booking-filters">
                <select name="event" onchange="this.form.submit()">
                    <option value="">All Events</option>
                    <?php foreach ($allEvents as $ev): ?>
                        <option value="<?php echo htmlspecialchars($ev); ?>" <?php echo $eventFilter === $ev ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($ev); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="q" value="<?php echo htmlspecialchars($searchFilter); ?>" placeholder="Search name, email, receipt..." class="table-search">
                <button type="submit" class="btn-add" style="padding:8px 16px">
                    <svg viewBox="0 0 24 24"><path d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
                    Search
                </button>
                <?php if ($eventFilter || $searchFilter): ?>
                    <a href="booking-archives.php" class="btn-cancel" style="padding:8px 16px;font-size:12px">Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <table class="admin-table">
            <thead>
                <tr>
                    <th>Receipt #</th>
                    <th>Guest Name</th>
                    <th>Email</th>
                    <th>Event</th>
                    <th>Section</th>
                    <th>Type</th>
                    <th>Price</th>
                    <th>Originally Booked</th>
                    <th>Archived</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($archives)): ?>
                    <tr><td colspan="9" style="text-align:center;color:var(--text-muted);padding:40px">No archived bookings yet. Bookings are archived when their event is deleted.</td></tr>
                <?php else: foreach ($archives as $a): ?>
                    <tr>
                        <td style="font-family:monospace;font-size:11px;letter-spacing:0.5px;color:var(--gold)"><?php echo htmlspecialchars($a['receipt_number']); ?></td>
                        <td style="font-weight:600"><?php echo htmlspecialchars($a['last_name'] . ', ' . $a['first_name']); ?></td>
                        <td><?php echo htmlspecialchars($a['email'] ?? '—'); ?></td>
                        <td style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?php echo htmlspecialchars($a['event_name']); ?></td>
                        <td><span class="badge badge-blue" style="font-size:10px"><?php echo htmlspecialchars($a['seat_section']); ?></span></td>
                        <td><span class="badge <?php echo $a['ticket_type'] === 'PRIORITY' ? 'badge-yellow' : 'badge-gray'; ?>"><?php echo $a['ticket_type']; ?></span></td>
                        <td style="font-weight:600;color:var(--gold)">&#8369;<?php echo number_format($a['price'], 2); ?></td>
                        <td style="font-size:11px;color:var(--text-muted)"><?php echo $a['booked_at'] ? date('M d, Y h:i A', strtotime($a['booked_at'])) : '—'; ?></td>
                        <td style="font-size:11px;color:var(--text-muted)"><?php echo date('M d, Y h:i A', strtotime($a['archived_at'])); ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
