<?php
$host = 'localhost'; $dbname = 'fpw_db'; $user = 'root'; $pass = '';
try {
    $pdo2 = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo2->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die('DB connection failed: '.$e->getMessage());
}
?><!DOCTYPE html>
<html>
<head><title>Roster Debug</title>
<style>body{background:#111;color:#eee;font-family:monospace;padding:20px} table{border-collapse:collapse;width:100%;margin-bottom:30px} td,th{border:1px solid #444;padding:8px 12px;text-align:left} th{background:#222;color:#d4af37} tr:nth-child(even){background:#1a1a1a} .ok{color:#4ade80} .bad{color:#f87171} img{max-height:60px;border:1px solid #555}</style>
</head>
<body>

<?php
echo '<h2>wrestlers table</h2>';
echo '<table><tr><th>id</th><th>ring_name</th><th>status</th><th>image_path in DB</th><th>File exists?</th></tr>';
$rows = $pdo2->query("SELECT id, ring_name, status, image_path FROM wrestlers ORDER BY ring_name")->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    $path = $r['image_path'];
    $fullPath = __DIR__ . '/../' . $path;
    $exists = $path && file_exists($fullPath);
    echo '<tr>';
    echo '<td>'.$r['id'].'</td>';
    echo '<td><strong>'.$r['ring_name'].'</strong></td>';
    echo '<td>'.$r['status'].'</td>';
    echo '<td>'.($path ?: '<span class="bad">NULL / empty</span>').'</td>';
    echo '<td>'.($path ? ($exists ? '<span class="ok">YES</span>' : '<span class="bad">NO</span>') : '<span class="bad">no path</span>').'</td>';
    echo '</tr>';
}
echo '</table>';

echo '<h2>wrestler_images table</h2>';
try {
    $imgs = $pdo2->query("SELECT wi.*, w.ring_name FROM wrestler_images wi JOIN wrestlers w ON w.id=wi.wrestler_id ORDER BY wi.wrestler_id")->fetchAll(PDO::FETCH_ASSOC);
    if (empty($imgs)) {
        echo '<p class="bad">Table exists but is EMPTY.</p>';
    } else {
        echo '<table><tr><th>wrestler</th><th>image_path</th><th>primary</th><th>File on disk?</th><th>Preview</th></tr>';
        foreach ($imgs as $i) {
            $fullPath = __DIR__ . '/../' . $i['image_path'];
            $exists = file_exists($fullPath);
            echo '<tr><td>'.$i['ring_name'].'</td><td>'.$i['image_path'].'</td><td>'.$i['is_primary'].'</td>';
            echo '<td>'.($exists ? '<span class="ok">YES</span>' : '<span class="bad">NO</span>').'</td>';
            echo '<td>'.($exists ? '<img src="../'.$i['image_path'].'">' : '-').'</td></tr>';
        }
        echo '</table>';
    }
} catch (Exception $e) {
    echo '<span class="bad">wrestler_images table error: '.$e->getMessage().'</span>';
}

echo '<h2>Files on disk in uploads/roster/</h2>';
$dir = __DIR__ . '/uploads/roster/';
$files = glob($dir . '*') ?: [];
if (empty($files)) {
    echo '<p class="bad">No files found in: '.$dir.'</p>';
} else {
    echo '<table><tr><th>File</th><th>Size</th><th>Preview</th></tr>';
    foreach ($files as $f) {
        $rel = 'admin/uploads/roster/' . basename($f);
        echo '<tr><td>'.basename($f).'</td><td>'.round(filesize($f)/1024).' KB</td><td><img src="../'.$rel.'"></td></tr>';
    }
    echo '</table>';
}

echo '<h2>PHP Upload Settings</h2>';
echo '<table>';
echo '<tr><td>upload_max_filesize</td><td>'.ini_get('upload_max_filesize').'</td></tr>';
echo '<tr><td>post_max_size</td><td>'.ini_get('post_max_size').'</td></tr>';
echo '<tr><td>file_uploads</td><td>'.(ini_get('file_uploads') ? '<span class="ok">ON</span>' : '<span class="bad">OFF</span>').'</td></tr>';
echo '</table>';
?>
<p><a href="roster.php" style="color:#d4af37">← Back to Roster</a></p>
</body></html>