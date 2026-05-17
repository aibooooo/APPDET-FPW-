<?php require_once 'includes/header.php';

$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="admin-topbar">
    <h1>Users</h1>
    <div class="topbar-right">
        <input type="text" class="topbar-search" placeholder="Search...">
        <div class="topbar-avatar">A</div>
    </div>
</div>

<div class="admin-content">
    <div class="admin-card">
        <div class="admin-card-header">
            <h2>Registered Users</h2>
            <div style="display:flex;gap:12px;align-items:center">
                <input type="text" class="table-search" placeholder="Search users by email..." id="user-search" onkeyup="filterTable(this,'user-table')">
                <button class="btn-add" onclick="openModal('user-modal')">
                    <svg viewBox="0 0 24 24"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                    Add User
                </button>
            </div>
        </div>

        <table class="admin-table" id="user-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Address</th>
                    <th>Join Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:32px">No users yet.</td></tr>
                <?php else: foreach ($users as $u): ?>
                    <tr>
                        <td style="font-weight:600"><?php echo htmlspecialchars($u['first_name'] . ' ' . ($u['middle_name'] ? $u['middle_name'] . ' ' : '') . $u['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                        <td><?php echo htmlspecialchars($u['address'] ?: '—'); ?></td>
                        <td><?php echo date('Y-m-d', strtotime($u['created_at'])); ?></td>
                        <td><span class="badge badge-green">Active</span></td>
                        <td>
                            <div class="action-btns">
                                <button class="btn-icon btn-edit" onclick="editUser(<?php echo htmlspecialchars(json_encode($u)); ?>)">
                                    <svg viewBox="0 0 24 24"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34a.9959.9959 0 00-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                                </button>
                                <button class="btn-icon btn-delete" onclick="deleteItem('api/users.php', <?php echo $u['id']; ?>)">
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

<!-- Add/Edit User Modal -->
<div class="modal-overlay" id="user-modal">
    <div class="modal">
        <button class="modal-close" onclick="closeModal('user-modal')">&times;</button>
        <h3 id="user-modal-title">Add New User</h3>
        <form method="POST" action="api/users.php">
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="id" id="u-id" value="">

            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" id="u-full_name" required>
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" id="u-email" required>
            </div>
            <div class="form-group">
                <label>Shipping Address</label>
                <input type="text" name="address" id="u-address">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone" id="u-phone" placeholder="e.g. 09171234567">
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="u-status">
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeModal('user-modal')">Cancel</button>
                <button type="submit" class="btn-submit">Add User</button>
            </div>
        </form>
    </div>
</div>

<script>
function editUser(u) {
    document.getElementById('user-modal-title').textContent = 'Edit User';
    document.querySelector('#user-modal form [name=action]').value = 'update';
    document.getElementById('u-id').value = u.id;
    document.getElementById('u-full_name').value = (u.first_name || '') + ' ' + (u.last_name || '');
    document.getElementById('u-email').value = u.email;
    document.getElementById('u-address').value = u.address || '';
    document.getElementById('u-phone').value = u.phone || '';
    document.querySelector('#user-modal .btn-submit').textContent = 'Save Changes';
    openModal('user-modal');
}
</script>

<?php require_once 'includes/footer.php'; ?>
