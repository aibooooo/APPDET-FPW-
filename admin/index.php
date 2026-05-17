<?php require_once 'includes/header.php';

$totalUsers   = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalTickets = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$merchSales   = $pdo->query("SELECT COALESCE(SUM(price*quantity),0) FROM orders")->fetchColumn();
$activeRoster = $pdo->query("SELECT COUNT(*) FROM wrestlers WHERE status='Active'")->fetchColumn();
$recentSales  = $pdo->query("SELECT event_name, ticket_type, price, booked_at FROM bookings ORDER BY booked_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
$lowStock     = $pdo->query("SELECT item_name, stock FROM merchandise WHERE stock <= 10 AND stock > 0 ORDER BY stock ASC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
$newUsers     = $pdo->query("SELECT COUNT(*) FROM users WHERE DATE(created_at) = CURDATE()")->fetchColumn();
?>

<div class="admin-topbar">
    <h1>Dashboard</h1>
    <div class="topbar-right">
        <input type="text" class="topbar-search" placeholder="Search...">
        <div class="topbar-avatar">A</div>
    </div>
</div>

<div class="admin-content">
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon users">
                <svg viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
            </div>
            <div class="stat-info">
                <h3><?php echo number_format($totalUsers); ?></h3>
                <p>Total Users</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon tickets">
                <svg viewBox="0 0 24 24"><path d="M20 12c0-1.1.9-2 2-2V6c0-1.1-.9-2-2-2H4c-1.1 0-2 .9-2 2v4c1.1 0 2 .9 2 2s-.9 2-2 2v4c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2v-4c-1.1 0-2-.9-2-2z"/></svg>
            </div>
            <div class="stat-info">
                <h3><?php echo number_format($totalTickets); ?></h3>
                <p>Tickets Sold</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon merch">
                <svg viewBox="0 0 24 24"><path d="M11.8 10.9c-2.27-.59-3-1.2-3-2.15 0-1.09 1.01-1.85 2.7-1.85 1.78 0 2.44.85 2.5 2.1h2.21c-.07-1.72-1.12-3.3-3.21-3.81V3h-3v2.16c-1.94.42-3.5 1.68-3.5 3.61 0 2.31 1.91 3.46 4.7 4.13 2.5.6 3 1.48 3 2.41 0 .69-.49 1.79-2.7 1.79-2.06 0-2.87-.92-2.98-2.1h-2.2c.12 2.19 1.76 3.42 3.68 3.83V21h3v-2.15c1.95-.37 3.5-1.5 3.5-3.55 0-2.84-2.43-3.81-4.7-4.4z"/></svg>
            </div>
            <div class="stat-info">
                <h3>&#8369;<?php echo number_format($merchSales); ?></h3>
                <p>Merch Sales (&#8369;)</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon roster">
                <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
            </div>
            <div class="stat-info">
                <h3><?php echo $activeRoster; ?></h3>
                <p>Active Roster</p>
            </div>
        </div>
    </div>

    <div class="dash-grid">
        <div class="dash-panel">
            <h3>Recent Ticket Sales</h3>
            <p class="sub">Live feed of ticket purchases...</p>
            <?php if (empty($recentSales)): ?>
                <p style="font-size:13px;color:var(--text-muted);padding:16px 0">No ticket sales yet.</p>
            <?php else: foreach ($recentSales as $s): ?>
                <div class="sale-item">
                    <div>
                        <div class="sale-title"><?php echo htmlspecialchars($s['event_name']); ?></div>
                        <div class="sale-sub"><?php echo htmlspecialchars($s['ticket_type']); ?> Ticket</div>
                    </div>
                    <div class="sale-amount">+&#8369;<?php echo number_format($s['price'],2); ?></div>
                </div>
            <?php endforeach; endif; ?>
        </div>
        <div class="dash-panel">
            <h3>System Alerts</h3>
            <p class="sub">Issues that need attention</p>
            <?php foreach ($lowStock as $ls): ?>
                <div class="alert-item">
                    <div class="alert-dot warn"></div>
                    Inventory low on "<?php echo htmlspecialchars($ls['item_name']); ?>" (<?php echo $ls['stock']; ?> left)
                </div>
            <?php endforeach; ?>
            <?php if ($newUsers > 0): ?>
                <div class="alert-item">
                    <div class="alert-dot info"></div>
                    <?php echo $newUsers; ?> new user registration<?php echo $newUsers > 1 ? 's' : ''; ?> today.
                </div>
            <?php endif; ?>
            <?php if (empty($lowStock) && $newUsers == 0): ?>
                <p style="font-size:13px;color:var(--text-muted);padding:16px 0">No alerts at this time.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
