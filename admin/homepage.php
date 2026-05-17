<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['section_key'])) {
    $key = $_POST['section_key'];
    $title = trim($_POST['title'] ?? '');
    $subtitle = trim($_POST['subtitle'] ?? '');

    $imagePath = null;
    if (!empty($_FILES['image']['tmp_name'])) {
        $uploadDir = __DIR__ . '/uploads/homepage/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $fname = $key . '_' . time() . '.' . $ext;
        $allowed = ['jpg','jpeg','png','gif','webp'];
        if (in_array(strtolower($ext), $allowed)) {
            move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $fname);
            $imagePath = 'admin/uploads/homepage/' . $fname;
        }
    }

    $stmt = $pdo->prepare("UPDATE homepage_content SET title=?, subtitle=?" . ($imagePath ? ", image_path=?" : "") . " WHERE section_key=?");
    $params = [$title, $subtitle];
    if ($imagePath) $params[] = $imagePath;
    $params[] = $key;
    $stmt->execute($params);
    header('Location: homepage.php?saved=1');
    exit;
}

require_once 'includes/header.php';

$sections = $pdo->query("SELECT * FROM homepage_content ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$hero     = array_filter($sections, fn($s)=>$s['section_key']==='hero_banner');
$hero     = reset($hero) ?: ['section_key'=>'hero_banner','title'=>'','subtitle'=>'','image_path'=>''];
$featured = array_filter($sections, fn($s)=>$s['section_key']==='featured_wrestler');
$featured = reset($featured) ?: ['section_key'=>'featured_wrestler','title'=>'','subtitle'=>'','image_path'=>''];
$promo    = array_filter($sections, fn($s)=>$s['section_key']==='merch_promo');
$promo    = reset($promo) ?: ['section_key'=>'merch_promo','title'=>'','subtitle'=>'','image_path'=>''];
?>

<div class="admin-topbar">
    <h1>Site Content</h1>
    <div class="topbar-right">
        <input type="text" class="topbar-search" placeholder="Search...">
        <div class="topbar-avatar">A</div>
    </div>
</div>

<div class="admin-content">
    <div class="admin-card">
        <div class="admin-card-header">
            <div>
                <h2>User Dashboard Elements</h2>
                <p>Update the banners and highlighted images seen by users on the main website.</p>
            </div>
        </div>

        <?php if (isset($_GET['saved'])): ?>
            <div style="background:var(--green-bg);color:#16a34a;padding:10px 16px;border-radius:8px;font-size:13px;font-weight:600;margin-bottom:20px">Changes saved successfully!</div>
        <?php endif; ?>

        <!-- Hero Banner -->
        <div class="banner-section">
            <h3>Main Event Hero Banner (e.g. WATCH ON APRIL 1)</h3>
            <p class="hint">Recommended size: 1200x400px. Appears at the very top of the homepage.</p>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="section_key" value="hero_banner">
                <div class="banner-preview wide" onclick="this.querySelector('input[type=file]').click()">
                    <?php if ($hero['image_path']): ?>
                        <img src="../<?php echo htmlspecialchars($hero['image_path']); ?>" alt="Hero">
                    <?php else: ?>
                        <?php echo htmlspecialchars($hero['title'] ?: 'FPW MAIN EVENT BANNER'); ?>
                    <?php endif; ?>
                    <input type="file" name="image" accept="image/*" style="display:none" onchange="previewBanner(this)">
                </div>
                <div class="form-row" style="margin-top:12px">
                    <div class="form-group">
                        <label>Banner Title</label>
                        <input type="text" name="title" value="<?php echo htmlspecialchars($hero['title']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Subtitle</label>
                        <input type="text" name="subtitle" value="<?php echo htmlspecialchars($hero['subtitle']); ?>">
                    </div>
                </div>
                <button type="submit" class="btn-publish">Publish Changes</button>
            </form>
        </div>

        <!-- Featured Wrestler -->
        <div class="banner-section">
            <h3>Featured Highlight Image</h3>
            <p class="hint">Recommended size: 400x400px. Used for the featured wrestler or specific highlights.</p>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="section_key" value="featured_wrestler">
                <div class="banner-preview square" onclick="this.querySelector('input[type=file]').click()">
                    <?php if ($featured['image_path']): ?>
                        <img src="../<?php echo htmlspecialchars($featured['image_path']); ?>" alt="Featured">
                    <?php else: ?>
                        <?php echo htmlspecialchars($featured['title'] ?: 'Featured Wrestler'); ?>
                    <?php endif; ?>
                    <input type="file" name="image" accept="image/*" style="display:none" onchange="previewBanner(this)">
                </div>
                <div class="form-group" style="margin-top:12px">
                    <label>Title</label>
                    <input type="text" name="title" value="<?php echo htmlspecialchars($featured['title']); ?>">
                    <input type="hidden" name="subtitle" value="<?php echo htmlspecialchars($featured['subtitle']); ?>">
                </div>
                <button type="submit" class="btn-publish">Publish Changes</button>
            </form>
        </div>

        <!-- Merch Promo -->
        <div class="banner-section">
            <h3>Merch / Promo Banner</h3>
            <p class="hint">Recommended size: 800x300px. Appears above the merchandise section.</p>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="section_key" value="merch_promo">
                <div class="banner-preview wide" onclick="this.querySelector('input[type=file]').click()">
                    <?php if ($promo['image_path']): ?>
                        <img src="../<?php echo htmlspecialchars($promo['image_path']); ?>" alt="Promo">
                    <?php else: ?>
                        <?php echo htmlspecialchars($promo['title'] ?: 'Merch Promo Banner'); ?>
                    <?php endif; ?>
                    <input type="file" name="image" accept="image/*" style="display:none" onchange="previewBanner(this)">
                </div>
                <div class="form-group" style="margin-top:12px">
                    <label>Banner Title</label>
                    <input type="text" name="title" value="<?php echo htmlspecialchars($promo['title']); ?>">
                    <input type="hidden" name="subtitle" value="">
                </div>
                <button type="submit" class="btn-publish">Publish Changes</button>
            </form>
        </div>
    </div>
</div>

<script>
function previewBanner(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        var preview = input.closest('.banner-preview');
        reader.onload = function(e) {
            // Remove existing preview image
            var existingImg = preview.querySelector('img');
            if (existingImg) existingImg.remove();
            // Remove placeholder text node
            var textNodes = Array.from(preview.childNodes).filter(function(n) { return n.nodeType === 3 && n.textContent.trim(); });
            textNodes.forEach(function(n) { n.remove(); });
            // Add preview before the input
            var img = document.createElement('img');
            img.src = e.target.result;
            img.alt = 'Preview';
            preview.insertBefore(img, input);
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>
