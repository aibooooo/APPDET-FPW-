<?php require_once 'includes/header.php'; ?>

<div class="admin-topbar">
    <h1>Settings</h1>
    <div class="topbar-right">
        <input type="text" class="topbar-search" placeholder="Search...">
        <div class="topbar-avatar">A</div>
    </div>
</div>

<div class="admin-content">
    <div class="admin-card">
        <div class="admin-card-header">
            <h2>General Settings</h2>
        </div>
        <form>
            <div class="form-group">
                <label>Site Name</label>
                <input type="text" value="Filipino Pro-Wrestling (FPW)" style="max-width:400px">
            </div>
            <div class="form-group">
                <label>Admin Email</label>
                <input type="email" value="admin@fpw.ph" style="max-width:400px">
            </div>
            <div class="form-group">
                <label>Default Currency</label>
                <select style="max-width:200px">
                    <option selected>PHP (&#8369;)</option>
                    <option>USD ($)</option>
                </select>
            </div>
            <button type="button" class="btn-submit" style="margin-top:12px">Save Settings</button>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
