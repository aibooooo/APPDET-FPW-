<?php require_once 'includes/header.php';

$items = $pdo->query("SELECT * FROM merchandise ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Get sizes for each item that has sizes
$itemSizes = [];
foreach ($items as $it) {
    if ($it['has_sizes'] ?? 0) {
        $sStmt = $pdo->prepare("SELECT id, size_label, stock FROM merch_sizes WHERE merch_id=? ORDER BY id");
        $sStmt->execute([$it['id']]);
        $itemSizes[$it['id']] = $sStmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

<div class="admin-topbar">
    <h1>Merch</h1>
    <div class="topbar-right">
        <input type="text" class="topbar-search" placeholder="Search...">
        <div class="topbar-avatar">A</div>
    </div>
</div>

<div class="admin-content">
    <div class="admin-card">
        <div class="admin-card-header">
            <h2>Merchandise Inventory</h2>
            <button class="btn-add" onclick="openModal('merch-modal')">
                <svg viewBox="0 0 24 24"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                Add Product
            </button>
        </div>

        <table class="admin-table">
            <thead>
                <tr>
                    <th>Product Image</th>
                    <th>Item Name</th>
                    <th>Price (&#8369;)</th>
                    <th>Stock Level</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($items)): ?>
                    <tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:32px">No merchandise yet.</td></tr>
                <?php else: foreach ($items as $it):
                    $sizes = $itemSizes[$it['id']] ?? [];
                    $hasSizes = !empty($sizes);
                ?>
                    <tr id="merch-row-<?php echo $it['id']; ?>">
                        <td>
                            <div class="table-img">
                                <?php if ($it['image_path']): ?>
                                    <img src="../<?php echo htmlspecialchars($it['image_path']); ?>" alt="">
                                <?php endif; ?>
                                <?php
                                    $imgCount = 1;
                                    if (!empty($it['extra_images'])) {
                                        $extras = json_decode($it['extra_images'], true);
                                        if (is_array($extras)) $imgCount += count($extras);
                                    }
                                    if ($imgCount > 1): ?>
                                    <span class="img-count-badge"><?php echo $imgCount; ?> photos</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td style="font-weight:600">
                            <input type="text" data-field="item_name" class="inline-input" value="<?php echo htmlspecialchars($it['item_name']); ?>" style="width:100%;margin-bottom:4px">
                            <?php if ($hasSizes): ?>
                                <div class="size-tags">
                                    <?php foreach ($sizes as $s): ?>
                                        <span class="size-tag"><?php echo htmlspecialchars($s['size_label']); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            &#8369; <input type="number" step="0.01" data-field="price" class="inline-input" value="<?php echo $it['price']; ?>">
                        </td>
                        <td>
                            <?php if ($hasSizes): ?>
                                <div class="size-stock-list">
                                    <?php foreach ($sizes as $s): ?>
                                        <div class="size-stock-row">
                                            <span class="size-stock-label"><?php echo htmlspecialchars($s['size_label']); ?></span>
                                            <input type="number" data-field="size_stocks" data-size-id="<?php echo $s['id']; ?>" class="inline-input inline-input-sm" value="<?php echo $s['stock']; ?>" min="0">
                                        </div>
                                    <?php endforeach; ?>
                                    <div class="size-stock-total" id="size-total-<?php echo $it['id']; ?>">Total: <?php echo $it['stock']; ?></div>
                                </div>
                            <?php else: ?>
                                <input type="number" data-field="stock" class="inline-input" value="<?php echo $it['stock']; ?>" min="0">
                                <?php if ($it['stock'] <= 10 && $it['stock'] > 0): ?>
                                    <span class="low-stock">Low Stock!</span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn-save-row" onclick="saveRow(<?php echo $it['id']; ?>, this)">Save</button>
                            <button class="btn-icon btn-delete" onclick="deleteItem('api/merchandise.php', <?php echo $it['id']; ?>)" style="display:inline-flex;margin-left:4px">
                                <svg viewBox="0 0 24 24"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Product Modal -->
<div class="modal-overlay" id="merch-modal">
    <div class="modal" style="width:560px">
        <button class="modal-close" onclick="closeModal('merch-modal')">&times;</button>
        <h3>Add New Product</h3>
        <form method="POST" action="api/merchandise.php" enctype="multipart/form-data">
            <input type="hidden" name="action" value="create">

            <div class="upload-box" id="merch-upload-box" onclick="document.getElementById('merch-images').click()">
                <svg viewBox="0 0 24 24"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z" fill="#94a3b8"/></svg>
                <p>Click to upload product photos (multiple allowed)</p>
                <input type="file" name="images[]" id="merch-images" accept="image/*" multiple style="display:none" onchange="previewMultiUpload(this)">
            </div>
            <div class="merch-preview-grid" id="merch-preview-grid"></div>

            <div class="form-group">
                <label>Product Name</label>
                <input type="text" name="item_name" placeholder="e.g. Logo T-Shirt" required>
            </div>
            <div class="form-group">
                <label>Category</label>
                <select name="category">
                    <option value="Apparel">Apparel</option>
                    <option value="Collectibles">Collectibles</option>
                    <option value="Accessories">Accessories</option>
                </select>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" placeholder="Product description..." rows="3"></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Color</label>
                    <input type="text" name="color" placeholder="e.g. Black, Red">
                </div>
                <div class="form-group">
                    <label>Price (&#8369;)</label>
                    <input type="number" step="0.01" name="price" required>
                </div>
            </div>
            <div class="form-group">
                <label>Unisex</label>
                <select name="unisex">
                    <option value="Yes">Yes - Unisex</option>
                    <option value="No">No</option>
                </select>
            </div>

            <!-- Size Toggle -->
            <div class="size-toggle-section">
                <p style="font-size:12px;font-weight:600;color:var(--gold);letter-spacing:1px;margin:16px 0 8px;font-family:var(--font-display)">SIZE &amp; STOCK</p>
                <div class="size-toggle">
                    <label class="toggle-option">
                        <input type="radio" name="has_sizes" value="0" checked onchange="toggleSizeMode(false)">
                        <span class="toggle-label">No Size</span>
                        <span class="toggle-desc">Single stock quantity</span>
                    </label>
                    <label class="toggle-option">
                        <input type="radio" name="has_sizes" value="1" onchange="toggleSizeMode(true)">
                        <span class="toggle-label">Has Sizes</span>
                        <span class="toggle-desc">Per-size stock tracking</span>
                    </label>
                </div>

                <!-- No Size: single stock input -->
                <div class="no-size-stock" id="no-size-stock">
                    <div class="form-group">
                        <label>Stock Quantity</label>
                        <input type="number" name="stock" id="single-stock" min="0" value="0">
                    </div>
                </div>

                <!-- Has Sizes: dynamic size rows -->
                <div class="size-rows-section" id="size-rows-section" style="display:none">
                    <div class="size-rows" id="size-rows">
                        <!-- JS fills these -->
                    </div>
                    <button type="button" class="btn-add-size" onclick="addSizeRow()">
                        <svg viewBox="0 0 24 24" width="14" height="14"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z" fill="currentColor"/></svg>
                        Add Size
                    </button>
                    <div class="size-presets">
                        <span class="size-preset-label">Quick add:</span>
                        <button type="button" class="size-preset-btn" onclick="addPresetSizes(['XS','S','M','L','XL','XXL'])">Clothing</button>
                        <button type="button" class="size-preset-btn" onclick="addPresetSizes(['7','8','9','10','11','12'])">Shoes</button>
                        <button type="button" class="size-preset-btn" onclick="addPresetSizes(['One Size'])">One Size</button>
                    </div>
                </div>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeModal('merch-modal')">Cancel</button>
                <button type="submit" class="btn-submit">Add Item</button>
            </div>
        </form>
    </div>
</div>

<script>
function previewMultiUpload(input) {
    var grid = document.getElementById('merch-preview-grid');
    grid.innerHTML = '';
    if (input.files) {
        for (var i = 0; i < input.files.length; i++) {
            (function(file, idx) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    var div = document.createElement('div');
                    div.className = 'merch-preview-item';
                    div.innerHTML = '<img src="' + e.target.result + '" alt="Preview">' +
                        (idx === 0 ? '<span class="merch-preview-badge">Main</span>' : '');
                    grid.appendChild(div);
                };
                reader.readAsDataURL(file);
            })(input.files[i], i);
        }
    }
    var box = document.getElementById('merch-upload-box');
    var p = box.querySelector('p');
    if (p) p.textContent = input.files.length + ' image(s) selected';
}

// Size toggle
function toggleSizeMode(hasSizes) {
    document.getElementById('no-size-stock').style.display = hasSizes ? 'none' : 'block';
    document.getElementById('size-rows-section').style.display = hasSizes ? 'block' : 'none';
    if (hasSizes && document.querySelectorAll('.size-row').length === 0) {
        addSizeRow();
    }
    // Disable/enable stock input so the right one gets submitted
    document.getElementById('single-stock').disabled = hasSizes;
}

var sizeCounter = 0;
function addSizeRow(labelVal, stockVal) {
    sizeCounter++;
    var row = document.createElement('div');
    row.className = 'size-row';
    row.id = 'size-row-' + sizeCounter;
    var idx = sizeCounter;
    row.innerHTML =
        '<input type="text" name="size_labels[]" class="size-label-input" placeholder="e.g. M, L, XL" value="' + (labelVal || '') + '" required>' +
        '<input type="number" name="size_stocks[]" class="size-stock-input" placeholder="Stock" min="0" value="' + (stockVal || 0) + '">' +
        '<button type="button" class="btn-remove-size" onclick="removeSizeRow(' + idx + ')" title="Remove">&times;</button>';
    document.getElementById('size-rows').appendChild(row);
}

function removeSizeRow(idx) {
    var row = document.getElementById('size-row-' + idx);
    if (row) row.remove();
}

function addPresetSizes(labels) {
    // Clear existing rows
    document.getElementById('size-rows').innerHTML = '';
    sizeCounter = 0;
    labels.forEach(function(label) {
        addSizeRow(label, 0);
    });
}

function saveRow(id, btn) {
    var row = document.getElementById('merch-row-' + id);
    if (!row) return;

    var body = new URLSearchParams();
    body.append('action', 'inline_update');
    body.append('id', id);

    var nameInput = row.querySelector('[data-field="item_name"]');
    if (nameInput) body.append('item_name', nameInput.value);

    var priceInput = row.querySelector('[data-field="price"]');
    if (priceInput) body.append('price', priceInput.value);

    var stockInput = row.querySelector('[data-field="stock"]');
    if (stockInput) {
        body.append('stock', stockInput.value);
    } else {
        // Has sizes
        row.querySelectorAll('[data-field="size_stocks"]').forEach(function(inp) {
            body.append('size_ids[]', inp.dataset.sizeId);
            body.append('size_stocks[]', inp.value);
        });
    }

    btn.textContent = 'Saving...';
    btn.disabled = true;

    fetch('api/merchandise.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: body.toString()
    })
    .then(function(res) {
        if (!res.ok) throw new Error('Server error ' + res.status);
        btn.textContent = 'Saved!';
        btn.style.color = '#4ade80';
        // Update size total display if present
        var totalEl = document.getElementById('size-total-' + id);
        if (totalEl) {
            var total = 0;
            row.querySelectorAll('[data-field="size_stocks"]').forEach(function(inp) { total += parseInt(inp.value) || 0; });
            totalEl.textContent = 'Total: ' + total;
        }
        setTimeout(function() {
            btn.textContent = 'Save';
            btn.style.color = '';
            btn.disabled = false;
        }, 2000);
    })
    .catch(function(err) {
        btn.textContent = 'Error!';
        btn.style.color = '#f87171';
        setTimeout(function() {
            btn.textContent = 'Save';
            btn.style.color = '';
            btn.disabled = false;
        }, 2000);
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>
