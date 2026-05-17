<?php require_once 'includes/header.php';

$articles = $pdo->query("SELECT * FROM news ORDER BY published_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="admin-topbar">
    <h1>News</h1>
    <div class="topbar-right">
        <input type="text" class="topbar-search" placeholder="Search...">
        <div class="topbar-avatar">A</div>
    </div>
</div>

<div class="admin-content">
    <div class="admin-card">
        <div class="admin-card-header">
            <div>
                <h2>News &amp; Highlights</h2>
                <p>Manage articles, event recaps, and announcements.</p>
            </div>
            <a href="news-create.php" class="btn-add">
                <svg viewBox="0 0 24 24"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                Write Article
            </a>
        </div>

        <table class="admin-table">
            <thead>
                <tr>
                    <th>Article Title</th>
                    <th>Category</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($articles)): ?>
                    <tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:32px">No articles yet.</td></tr>
                <?php else: foreach ($articles as $a): ?>
                    <tr>
                        <td style="font-weight:600"><?php echo htmlspecialchars($a['title']); ?></td>
                        <td>
                            <?php
                            $catColor = match($a['category']) {
                                'Announcement'=>'badge-blue','Match Promo'=>'badge-yellow',
                                'Interview'=>'badge-green','Recap'=>'badge-gray',default=>'badge-gray'
                            };
                            ?>
                            <span class="badge <?php echo $catColor; ?>"><?php echo $a['category']; ?></span>
                        </td>
                        <td><?php echo date('F j, Y', strtotime($a['published_at'])); ?></td>
                        <td>
                            <span class="badge <?php echo $a['status']==='Published'?'badge-green':'badge-yellow'; ?>">
                                <?php echo $a['status']; ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-btns">
                                <a href="news-create.php?edit=<?php echo $a['id']; ?>" class="btn-icon btn-edit">
                                    <svg viewBox="0 0 24 24"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34a.9959.9959 0 00-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                                </a>
                                <button class="btn-icon btn-delete" onclick="deleteItem('api/news.php', <?php echo $a['id']; ?>)">
                                    <svg viewBox="0 0 24 24"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
