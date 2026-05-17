<?php require_once 'includes/header.php';

$editing = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM news WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $editing = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<div class="admin-topbar">
    <h1>News</h1>
    <div class="topbar-right">
        <input type="text" class="topbar-search" placeholder="Search...">
        <div class="topbar-avatar">A</div>
    </div>
</div>

<div class="admin-content">
    <div class="create-card">
        <h2><?php echo $editing ? 'Edit Post' : 'Create New Post'; ?></h2>
        <form method="POST" action="api/news.php" enctype="multipart/form-data">
            <input type="hidden" name="action" value="<?php echo $editing ? 'update' : 'create'; ?>">
            <?php if ($editing): ?>
                <input type="hidden" name="id" value="<?php echo $editing['id']; ?>">
            <?php endif; ?>

            <div class="upload-box" onclick="this.querySelector('input').click()">
                <?php if ($editing && $editing['cover_image']): ?>
                    <img src="../<?php echo htmlspecialchars($editing['cover_image']); ?>" alt="Cover">
                <?php else: ?>
                    <svg viewBox="0 0 24 24"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z" fill="#94a3b8"/></svg>
                    <p>Add Cover Image</p>
                <?php endif; ?>
                <input type="file" name="cover_image" accept="image/*" style="display:none" onchange="previewUpload(this)">
            </div>
            <p class="upload-hint">Click the area above to upload a cover image for your article</p>

            <div class="form-group">
                <label>Headline / Title</label>
                <input type="text" name="title" placeholder="Enter article headline..." value="<?php echo htmlspecialchars($editing['title'] ?? ''); ?>" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Category</label>
                    <select name="category">
                        <?php foreach (['Announcement','Match Promo','Interview','Recap','General'] as $c): ?>
                            <option value="<?php echo $c; ?>" <?php echo ($editing['category'] ?? '')===$c?'selected':''; ?>><?php echo $c; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="Published" <?php echo ($editing['status'] ?? '')==='Published'?'selected':''; ?>>Publish Immediately</option>
                        <option value="Draft" <?php echo ($editing['status'] ?? '')==='Draft'?'selected':''; ?>>Save as Draft</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Article Content</label>
                <textarea name="content" rows="10" placeholder="Write your article body here..."><?php echo htmlspecialchars($editing['content'] ?? ''); ?></textarea>
            </div>

            <div class="modal-actions">
                <a href="news.php" class="btn-cancel">Cancel</a>
                <button type="submit" class="btn-submit"><?php echo $editing ? 'Save Changes' : 'Publish Article'; ?></button>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
