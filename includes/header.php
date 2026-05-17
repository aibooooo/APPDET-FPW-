<?php if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';

// Ensure notifications table exists
$pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type VARCHAR(50) NOT NULL DEFAULT 'general',
    message TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)");

// Fetch unread notifications for logged-in user
$userNotifications = [];
$unreadNotifCount = 0;
if (isset($_SESSION['user_id'])) {
    // Handle mark-as-read
    if (isset($_GET['mark_notif_read']) && is_numeric($_GET['mark_notif_read'])) {
        $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?")->execute([(int)$_GET['mark_notif_read'], $_SESSION['user_id']]);
        $redirectUrl = strtok($_SERVER['REQUEST_URI'], '?');
        $params = $_GET;
        unset($params['mark_notif_read']);
        if ($params) $redirectUrl .= '?' . http_build_query($params);
        header('Location: ' . $redirectUrl);
        exit;
    }
    if (isset($_GET['mark_all_notif_read'])) {
        $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$_SESSION['user_id']]);
        $redirectUrl = strtok($_SERVER['REQUEST_URI'], '?');
        $params = $_GET;
        unset($params['mark_all_notif_read']);
        if ($params) $redirectUrl .= '?' . http_build_query($params);
        header('Location: ' . $redirectUrl);
        exit;
    }
    $nStmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 20");
    $nStmt->execute([$_SESSION['user_id']]);
    $userNotifications = $nStmt->fetchAll(PDO::FETCH_ASSOC);
    $unreadNotifCount = count(array_filter($userNotifications, fn($n) => !$n['is_read']));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>FPW &mdash; Filipino Pro-Wrestling</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>" />
</head>
<body>
<nav class="navbar">
    <a href="index.php" class="nav-logo">
        <span class="logo-letter logo-f">F</span>
        <span class="logo-letter logo-p">P</span>
        <span class="logo-letter logo-w">W</span>
    </a>
    <div class="nav-links">
        <a href="index.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF'])==='index.php'?'active':''; ?>">HOME</a>
        <a href="rosters.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF'])==='rosters.php'?'active':''; ?>">ROSTERS</a>
        <a href="merch.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF'])==='merch.php'?'active':''; ?>">MERCH</a>
        <a href="tickets.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF'])==='tickets.php'?'active':''; ?>">TICKETS</a>
        <?php if (isset($_SESSION['user_id'])): ?>
            <div class="nav-notif-wrap">
                <button class="nav-notif-btn" onclick="toggleNotifDropdown()" title="Notifications">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.89 2 2 2zm6-6v-5c0-3.07-1.64-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.63 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/></svg>
                    <?php if ($unreadNotifCount > 0): ?>
                        <span class="nav-notif-badge"><?php echo $unreadNotifCount; ?></span>
                    <?php endif; ?>
                </button>
                <div class="nav-notif-dropdown" id="notif-dropdown">
                    <div class="notif-dropdown-header">
                        <h4>Notifications</h4>
                        <?php if ($unreadNotifCount > 0): ?>
                            <a href="?mark_all_notif_read=1" class="notif-mark-all">Mark all read</a>
                        <?php endif; ?>
                    </div>
                    <div class="notif-dropdown-list">
                        <?php if (empty($userNotifications)): ?>
                            <div class="notif-empty">No notifications</div>
                        <?php else: foreach ($userNotifications as $notif): ?>
                            <div class="notif-item <?php echo $notif['is_read'] ? '' : 'unread'; ?>">
                                <div class="notif-icon">
                                    <?php if ($notif['type'] === 'booking_refund'): ?>
                                        <svg viewBox="0 0 24 24" width="18" height="18" fill="var(--gold)"><path d="M20 12c0-1.1.9-2 2-2V6c0-1.1-.9-2-2-2H4c-1.1 0-1.99.9-1.99 2v4c1.1 0 1.99.9 1.99 2s-.89 2-2 2v4c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2v-4c-1.1 0-2-.9-2-2z"/></svg>
                                    <?php elseif ($notif['type'] === 'order_refund'): ?>
                                        <svg viewBox="0 0 24 24" width="18" height="18" fill="var(--gold)"><path d="M18 6h-2c0-2.21-1.79-4-4-4S8 3.79 8 6H6c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zm-6-2c1.1 0 2 .9 2 2h-4c0-1.1.9-2 2-2zm6 16H6V8h12v12z"/></svg>
                                    <?php else: ?>
                                        <svg viewBox="0 0 24 24" width="18" height="18" fill="var(--gold)"><path d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.89 2 2 2zm6-6v-5c0-3.07-1.64-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.63 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/></svg>
                                    <?php endif; ?>
                                </div>
                                <div class="notif-content">
                                    <p class="notif-msg"><?php echo htmlspecialchars($notif['message']); ?></p>
                                    <span class="notif-time"><?php echo date('M j, g:i A', strtotime($notif['created_at'])); ?></span>
                                </div>
                                <?php if (!$notif['is_read']): ?>
                                    <a href="?mark_notif_read=<?php echo $notif['id']; ?>" class="notif-read-btn" title="Mark as read">
                                        <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; endif; ?>
                    </div>
                </div>
            </div>
            <a href="profile.php" class="nav-link nav-profile-link <?php echo basename($_SERVER['PHP_SELF'])==='profile.php'?'active':''; ?>">
                <span class="nav-profile-avatar">
                    <?php if (!empty($_SESSION['profile_picture'])): ?>
                        <img src="<?php echo htmlspecialchars($_SESSION['profile_picture']); ?>" alt="">
                    <?php else: ?>
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
                    <?php endif; ?>
                </span>
                <?php echo htmlspecialchars($_SESSION['username']); ?>
            </a>
            <a href="logout.php" class="nav-link">LOGOUT</a>
        <?php else: ?>
            <a href="login.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF'])==='login.php'?'active':''; ?>">LOGIN</a>
            <a href="signup.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF'])==='signup.php'?'active':''; ?>">REGISTER</a>
        <?php endif; ?>
    </div>
</nav>
