<?php require_once 'includes/header.php';

$wrestlers = $pdo->query("
    SELECT w.*,
           COALESCE(wi.image_path, w.image_path) AS display_image
    FROM wrestlers w
    LEFT JOIN wrestler_images wi ON wi.wrestler_id = w.id AND wi.is_primary = 1
    ORDER BY w.ring_name
")->fetchAll(PDO::FETCH_ASSOC);

// Migrate existing image_paths into wrestler_images if not yet there
foreach ($wrestlers as $wr) {
    if (!empty($wr['image_path'])) {
        $exists = $pdo->prepare("SELECT COUNT(*) FROM wrestler_images WHERE wrestler_id=?");
        $exists->execute([$wr['id']]);
        if ($exists->fetchColumn() == 0) {
            $pdo->prepare("INSERT INTO wrestler_images (wrestler_id, image_path, is_primary) VALUES (?,?,1)")
                ->execute([$wr['id'], $wr['image_path']]);
        }
    }
}
?>

<div class="admin-topbar">
    <h1>Roster</h1>
    <div class="topbar-right">
        <input type="text" class="topbar-search" placeholder="Search...">
        <div class="topbar-avatar">A</div>
    </div>
</div>

<?php if (!empty($_GET['upload_error'])): ?>
    <div style="background:#7f1d1d;color:#fca5a5;padding:12px 24px;border-radius:8px;margin:16px 24px;font-size:13px">
        <strong>Upload failed:</strong> <?php echo htmlspecialchars($_GET['upload_error']); ?>
    </div>
<?php endif; ?>

<div class="admin-content">
    <div class="admin-card">
        <div class="admin-card-header">
            <h2>Roster Management</h2>
            <button class="btn-add" onclick="resetWrestlerModal(); openModal('wrestler-modal')">
                <svg viewBox="0 0 24 24"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                Add Wrestler
            </button>
        </div>

        <table class="admin-table">
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Ring Name</th>
                    <th>W - L</th>
                    <th>Total Matches</th>
                    <th>Featured</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($wrestlers)): ?>
                    <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:32px">No wrestlers added yet.</td></tr>
                <?php else: foreach ($wrestlers as $w): ?>
                    <tr>
                        <td>
                            <div class="table-img" title="Click to upload image" style="cursor:pointer;position:relative" onclick="document.getElementById('img-upload-<?php echo $w['id']; ?>').click()">
                                <?php if (!empty($w['display_image'])): ?>
                                    <img src="../<?php echo htmlspecialchars($w['display_image']); ?>" alt="<?php echo htmlspecialchars($w['ring_name']); ?>">
                                <?php else: ?>
                                    <svg viewBox="0 0 24 24" width="24" height="24"><path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z" fill="#555"/></svg>
                                <?php endif; ?>
                                <input type="file" id="img-upload-<?php echo $w['id']; ?>" accept="image/*" style="display:none"
                                    onchange="uploadWrestlerImage(this, <?php echo $w['id']; ?>)">
                            </div>
                        </td>
                        <td style="font-weight:600"><?php echo htmlspecialchars($w['ring_name']); ?></td>
                        <td>
                            <span style="color:#22c55e;font-weight:700"><?php echo $w['wins']; ?>W</span>
                            <span style="color:var(--text-muted)"> - </span>
                            <span style="color:#ef4444;font-weight:700"><?php echo $w['losses']; ?>L</span>
                        </td>
                        <td><?php echo $w['total_matches']; ?></td>
                        <td>
                            <form method="POST" action="api/roster.php" style="display:inline">
                                <input type="hidden" name="action" value="toggle_featured">
                                <input type="hidden" name="id" value="<?php echo $w['id']; ?>">
                                <button type="submit" class="btn-featured-toggle <?php echo !empty($w['featured']) ? 'featured-active' : ''; ?>" title="<?php echo !empty($w['featured']) ? 'Remove from Featured' : 'Mark as Featured'; ?>">
                                    <svg viewBox="0 0 24 24" width="18" height="18"><path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z" fill="<?php echo !empty($w['featured']) ? '#d4af37' : '#555'; ?>"/></svg>
                                </button>
                            </form>
                        </td>
                        <td>
                            <?php
                            $bc = match($w['status']) {
                                'Active'=>'badge-green','Injured'=>'badge-red','Inactive'=>'badge-yellow',default=>'badge-gray'
                            };
                            ?>
                            <span class="badge <?php echo $bc; ?>"><?php echo $w['status']; ?></span>
                        </td>
                        <td>
                            <div class="action-btns">
                                <button class="btn-icon btn-edit" onclick="editWrestler(<?php echo htmlspecialchars(json_encode($w)); ?>)">
                                    <svg viewBox="0 0 24 24"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34a.9959.9959 0 00-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                                </button>
                                <button class="btn-icon btn-delete" onclick="deleteItem('api/roster.php', <?php echo $w['id']; ?>)">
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

<!-- Add/Edit Wrestler Modal -->
<div class="modal-overlay" id="wrestler-modal">
    <div class="modal">
        <button class="modal-close" onclick="closeModal('wrestler-modal')">&times;</button>
        <h3 id="wrestler-modal-title">Add New Wrestler</h3>
        <form method="POST" action="api/roster.php" enctype="multipart/form-data">
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="id" id="w-id" value="">

            <div class="upload-box" onclick="this.querySelector('input').click()">
                <svg viewBox="0 0 24 24"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z" fill="#94a3b8"/></svg>
                <p>Click picture to upload</p>
                <input type="file" name="image" accept="image/*" style="display:none" onchange="previewUpload(this)">
            </div>

            <div class="form-group">
                <label>Ring Name</label>
                <input type="text" name="ring_name" id="w-ring_name" placeholder="e.g. The Marc" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Weight</label>
                    <input type="text" name="weight" id="w-weight" placeholder="e.g. 220 lbs">
                </div>
                <div class="form-group">
                    <label>Total Matches</label>
                    <input type="number" name="total_matches" id="w-total_matches" value="0" min="0">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Wins</label>
                    <input type="number" name="wins" id="w-wins" value="0" min="0">
                </div>
                <div class="form-group">
                    <label>Losses</label>
                    <input type="number" name="losses" id="w-losses" value="0" min="0">
                </div>
            </div>
            <div class="form-row">
                <input type="hidden" name="division" id="w-division" value="Men's">
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="w-status">
                        <option value="Active">Active</option>
                        <option value="Injured">Injured</option>
                        <option value="Inactive">Inactive</option>
                        <option value="Retired">Retired</option>
                    </select>
                </div>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeModal('wrestler-modal')">Cancel</button>
                <button type="submit" class="btn-submit">Add Wrestler</button>
            </div>
        </form>
    </div>
</div>

<script>
function uploadWrestlerImage(input, wrestlerId) {
    if (!input.files || !input.files[0]) return;
    var file = input.files[0];
    var cell = input.closest('.table-img');
    cell.style.opacity = '0.5';

    var fd = new FormData();
    fd.append('action', 'upload_image');
    fd.append('id', wrestlerId);
    fd.append('image', file);

    fetch('api/roster.php', { method: 'POST', body: fd })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.success) {
            var img = cell.querySelector('img');
            if (!img) {
                img = document.createElement('img');
                img.style.cssText = 'width:100%;height:100%;object-fit:cover';
                cell.querySelector('svg') && cell.querySelector('svg').remove();
                cell.appendChild(img);
            }
            img.src = '../' + data.image_path + '?t=' + Date.now();
            cell.style.opacity = '1';
        } else {
            alert('Upload failed: ' + (data.error || 'unknown error'));
            cell.style.opacity = '1';
        }
    })
    .catch(function() {
        alert('Upload request failed. Check file size and try again.');
        cell.style.opacity = '1';
    });
}

function resetWrestlerModal() {
    document.getElementById('wrestler-modal-title').textContent = 'Add New Wrestler';
    document.querySelector('#wrestler-modal form [name=action]').value = 'create';
    document.getElementById('w-id').value = '';
    document.getElementById('w-ring_name').value = '';
    document.getElementById('w-weight').value = '';
    document.getElementById('w-total_matches').value = '0';
    document.getElementById('w-wins').value = '0';
    document.getElementById('w-losses').value = '0';
    document.getElementById('w-status').value = 'Active';
    document.querySelector('#wrestler-modal .btn-submit').textContent = 'Add Wrestler';
    var box = document.querySelector('#wrestler-modal .upload-box');
    var old = box.querySelector('.edit-current-img');
    if (old) old.remove();
    box.querySelector('svg') && (box.querySelector('svg').style.display = '');
    box.querySelector('p') && (box.querySelector('p').style.display = '');
}

function editWrestler(w) {
    document.getElementById('wrestler-modal-title').textContent = 'Edit Wrestler';
    document.querySelector('#wrestler-modal form [name=action]').value = 'update';
    document.getElementById('w-id').value = w.id;
    document.getElementById('w-ring_name').value = w.ring_name;
    document.getElementById('w-weight').value = w.weight || '';
    document.getElementById('w-total_matches').value = w.total_matches;
    document.getElementById('w-wins').value = w.wins || 0;
    document.getElementById('w-losses').value = w.losses || 0;
    document.getElementById('w-status').value = w.status;
    document.querySelector('#wrestler-modal .btn-submit').textContent = 'Save Changes';

    // Show current image in upload box
    var box = document.querySelector('#wrestler-modal .upload-box');
    box.querySelector('svg') && (box.querySelector('svg').style.display = 'none');
    box.querySelector('p') && (box.querySelector('p').style.display = 'none');
    var oldPreview = box.querySelector('.edit-current-img');
    if (oldPreview) oldPreview.remove();
    if (w.display_image) {
        var img = document.createElement('img');
        img.src = '../' + w.display_image;
        img.alt = 'Current image';
        img.className = 'edit-current-img';
        img.style.cssText = 'max-width:100%;max-height:180px;border-radius:8px;object-fit:cover;display:block;margin:auto';
        box.insertBefore(img, box.querySelector('input'));
    } else {
        box.querySelector('svg') && (box.querySelector('svg').style.display = '');
        box.querySelector('p') && (box.querySelector('p').style.display = '');
    }

    openModal('wrestler-modal');
}
</script>

<?php require_once 'includes/footer.php'; ?>
