<?php require_once 'includes/header.php';

$events = $pdo->query("SELECT * FROM events ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

$bookingCounts = [];
foreach ($events as $ev) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as cnt, COALESCE(SUM(price),0) as revenue FROM bookings WHERE event_name=?");
    $stmt->execute([$ev['event_name']]);
    $bookingCounts[$ev['id']] = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get ALL wrestlers from roster (not just featured) — these are the registered ones
$allWrestlers = $pdo->query("SELECT id, ring_name, weight, division, status, wins, losses, total_matches, image_path FROM wrestlers ORDER BY ring_name")->fetchAll(PDO::FETCH_ASSOC);

$eventMatches = [];
foreach ($events as $ev) {
    $mstmt = $pdo->prepare("SELECT em.*, w1.ring_name AS w1_name, w2.ring_name AS w2_name FROM event_matches em JOIN wrestlers w1 ON em.wrestler1_id=w1.id JOIN wrestlers w2 ON em.wrestler2_id=w2.id WHERE em.event_id=? ORDER BY em.match_order");
    $mstmt->execute([$ev['id']]);
    $matches = $mstmt->fetchAll(PDO::FETCH_ASSOC);
    // Get blue/red side names for each event match
    foreach ($matches as &$m) {
        $bstmt = $pdo->prepare("SELECT w.ring_name FROM event_match_blue eb JOIN wrestlers w ON eb.wrestler_id=w.id WHERE eb.event_match_id=?");
        $bstmt->execute([$m['id']]);
        $m['blue_names'] = $bstmt->fetchAll(PDO::FETCH_COLUMN);
        $rstmt = $pdo->prepare("SELECT w.ring_name FROM event_match_red er JOIN wrestlers w ON er.wrestler_id=w.id WHERE er.event_match_id=?");
        $rstmt->execute([$m['id']]);
        $m['red_names'] = $rstmt->fetchAll(PDO::FETCH_COLUMN);
    }
    unset($m);
    $eventMatches[$ev['id']] = $matches;
}

$poolMatches = $pdo->query("SELECT mp.*, w1.ring_name AS w1_name, w2.ring_name AS w2_name FROM matches_pool mp JOIN wrestlers w1 ON mp.wrestler1_id=w1.id JOIN wrestlers w2 ON mp.wrestler2_id=w2.id ORDER BY mp.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
// Get blue/red side names for pool matches
foreach ($poolMatches as &$pm) {
    $bstmt = $pdo->prepare("SELECT w.ring_name FROM match_pool_blue mb JOIN wrestlers w ON mb.wrestler_id=w.id WHERE mb.match_id=?");
    $bstmt->execute([$pm['id']]);
    $pm['blue_names'] = $bstmt->fetchAll(PDO::FETCH_COLUMN);
    $rstmt = $pdo->prepare("SELECT w.ring_name FROM match_pool_red mr JOIN wrestlers w ON mr.wrestler_id=w.id WHERE mr.match_id=?");
    $rstmt->execute([$pm['id']]);
    $pm['red_names'] = $rstmt->fetchAll(PDO::FETCH_COLUMN);
}
unset($pm);

$detail = null;
$guests = [];
$sectionStats = [];
if (isset($_GET['view'])) {
    $stmt = $pdo->prepare("SELECT * FROM events WHERE id=?");
    $stmt->execute([$_GET['view']]);
    $detail = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($detail) {
        $gstmt = $pdo->prepare("SELECT * FROM bookings WHERE event_name=? ORDER BY booked_at DESC");
        $gstmt->execute([$detail['event_name']]);
        $guests = $gstmt->fetchAll(PDO::FETCH_ASSOC);
        $sstmt = $pdo->prepare("SELECT seat_section, COUNT(*) as cnt FROM bookings WHERE event_name=? GROUP BY seat_section ORDER BY cnt DESC");
        $sstmt->execute([$detail['event_name']]);
        $sectionStats = $sstmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

<div class="admin-topbar">
    <h1>Tickets</h1>
    <div class="topbar-right">
        <input type="text" class="topbar-search" placeholder="Search...">
        <div class="topbar-avatar">A</div>
    </div>
</div>

<div class="admin-content">
    <?php if ($detail): ?>
        <div style="margin-bottom:16px">
            <a href="tickets.php" style="font-size:13px;color:var(--gold);text-decoration:none">&larr; Back to Events</a>
        </div>
        <div class="admin-card">
            <div class="admin-card-header">
                <div>
                    <h2><?php echo htmlspecialchars($detail['event_name']); ?></h2>
                    <p><?php echo htmlspecialchars($detail['event_date']); ?> &bull; <?php echo htmlspecialchars($detail['venue']); ?></p>
                </div>
                <span class="badge <?php
                    echo match($detail['status']) {
                        'On Sale'=>'badge-green','Upcoming'=>'badge-blue','Draft'=>'badge-gray',default=>'badge-yellow'
                    };
                ?>"><?php echo $detail['status']; ?></span>
            </div>

            <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:20px">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo count($guests); ?> / <?php echo $detail['total_capacity']; ?></h3>
                        <p>Tickets Booked / Total Capacity</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>&#8369;<?php echo number_format(array_sum(array_column($guests,'price')),2); ?></h3>
                        <p>Total Revenue</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $detail['total_capacity'] - count($guests); ?></h3>
                        <p>Remaining Seats</p>
                    </div>
                </div>
            </div>

            <?php if (!empty($sectionStats)): ?>
            <h3 style="font-family:var(--font-display);font-size:16px;margin-bottom:12px;letter-spacing:1px">Section Breakdown</h3>
            <table class="admin-table" style="margin-bottom:24px">
                <thead><tr><th>Section</th><th>Booked</th><th>Capacity</th></tr></thead>
                <tbody>
                    <?php foreach ($sectionStats as $ss): ?>
                        <tr>
                            <td style="font-weight:600"><?php echo htmlspecialchars($ss['seat_section']); ?></td>
                            <td><?php echo $ss['cnt']; ?></td>
                            <td>
                                <div class="capacity-bar-wrap">
                                    <div class="capacity-bar"><div class="capacity-fill" style="width:<?php echo min(100, ($ss['cnt']/$detail['total_capacity'])*100*10); ?>%"></div></div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>

            <?php
            $detailMatches = $eventMatches[$detail['id']] ?? [];
            if (!empty($detailMatches)):
            ?>
            <h3 style="font-family:var(--font-display);font-size:16px;margin-bottom:12px;letter-spacing:1px">MATCH CARD (<?php echo count($detailMatches); ?> Matches)</h3>
            <div class="match-card-list" style="margin-bottom:24px">
                <?php foreach ($detailMatches as $m): ?>
                <div class="match-card-row">
                    <span class="match-order-badge">#<?php echo $m['match_order']; ?></span>
                    <?php if (!empty($m['match_title'])): ?>
                        <span class="match-title-label"><?php echo htmlspecialchars($m['match_title']); ?></span>
                    <?php endif; ?>
                    <div class="match-sides-display">
                        <span class="match-side-blue">
                            <?php echo !empty($m['blue_names']) ? htmlspecialchars(implode(' & ', $m['blue_names'])) : htmlspecialchars($m['w1_name']); ?>
                        </span>
                        <span class="match-vs">VS</span>
                        <span class="match-side-red">
                            <?php echo !empty($m['red_names']) ? htmlspecialchars(implode(' & ', $m['red_names'])) : htmlspecialchars($m['w2_name']); ?>
                        </span>
                    </div>
                    <span class="badge badge-blue" style="margin-left:auto"><?php echo htmlspecialchars($m['match_type']); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <h3 style="font-family:var(--font-display);font-size:16px;margin-bottom:12px;letter-spacing:1px">Guest List (<?php echo count($guests); ?>)</h3>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Contact</th>
                        <th>Section</th>
                        <th>Type</th>
                        <th>Price</th>
                        <th>Receipt #</th>
                        <th>Booked</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($guests)): ?>
                        <tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:32px">No bookings yet.</td></tr>
                    <?php else: foreach ($guests as $g): ?>
                        <tr>
                            <td style="font-weight:600"><?php echo htmlspecialchars($g['last_name'] . ', ' . $g['first_name']); ?></td>
                            <td><?php echo htmlspecialchars($g['email'] ?? '—'); ?></td>
                            <td><?php echo htmlspecialchars($g['contact_number'] ?? '—'); ?></td>
                            <td><?php echo htmlspecialchars($g['seat_label']); ?></td>
                            <td><span class="badge <?php echo $g['ticket_type']==='PRIORITY'?'badge-blue':'badge-gray'; ?>"><?php echo $g['ticket_type']; ?></span></td>
                            <td>&#8369;<?php echo number_format($g['price'],2); ?></td>
                            <td style="font-size:11px;letter-spacing:0.5px"><?php echo htmlspecialchars($g['receipt_number']); ?></td>
                            <td style="font-size:12px;color:var(--text-muted)"><?php echo $g['booked_at']; ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

    <?php else: ?>
        <div class="admin-card">
            <div class="admin-card-header">
                <h2>Events &amp; Tickets</h2>
                <div class="btn-dropdown-wrap">
                    <button class="btn-add" onclick="toggleCreateDropdown()">
                        <svg viewBox="0 0 24 24"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                        Create
                        <svg viewBox="0 0 24 24" width="14" height="14" style="margin-left:2px"><path d="M7 10l5 5 5-5z" fill="#000"/></svg>
                    </button>
                    <div class="btn-dropdown-menu" id="create-dropdown">
                        <button type="button" onclick="closeCreateDropdown();openModal('event-modal')">
                            <svg viewBox="0 0 24 24" width="16" height="16"><path d="M19 4h-1V2h-2v2H8V2H6v2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 16H5V10h14v10z" fill="currentColor"/></svg>
                            Create Event
                        </button>
                        <button type="button" onclick="closeCreateDropdown();openModal('match-modal')">
                            <svg viewBox="0 0 24 24" width="16" height="16"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z" fill="currentColor"/></svg>
                            Create Match
                        </button>
                    </div>
                </div>
            </div>

            <?php if (!empty($poolMatches)): ?>
            <div style="margin-bottom:20px">
                <h3 style="font-family:var(--font-display);font-size:14px;font-weight:600;color:var(--gold);letter-spacing:1px;margin-bottom:10px">MATCH POOL (<?php echo count($poolMatches); ?>)</h3>
                <div class="match-card-list">
                    <?php foreach ($poolMatches as $pm): ?>
                    <div class="match-card-row">
                        <?php if (!empty($pm['match_title'])): ?>
                            <span class="match-title-label"><?php echo htmlspecialchars($pm['match_title']); ?></span>
                        <?php endif; ?>
                        <div class="match-sides-display">
                            <span class="match-side-blue">
                                <?php echo !empty($pm['blue_names']) ? htmlspecialchars(implode(' &amp; ', $pm['blue_names'])) : htmlspecialchars($pm['w1_name']); ?>
                            </span>
                            <span class="match-vs">VS</span>
                            <span class="match-side-red">
                                <?php echo !empty($pm['red_names']) ? htmlspecialchars(implode(' &amp; ', $pm['red_names'])) : htmlspecialchars($pm['w2_name']); ?>
                            </span>
                        </div>
                        <span class="badge badge-blue" style="margin-left:auto"><?php echo htmlspecialchars($pm['match_type']); ?></span>
                        <button class="btn-icon btn-delete" onclick="deletePoolMatch(<?php echo $pm['id']; ?>)" style="margin-left:8px">
                            <svg viewBox="0 0 24 24"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                        </button>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Poster</th>
                        <th>Event Name</th>
                        <th>Date</th>
                        <th>Venue</th>
                        <th>Matches</th>
                        <th>Price (Starts at)</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($events)): ?>
                        <tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:32px">No events yet.</td></tr>
                    <?php else: foreach ($events as $ev): ?>
                        <tr>
                            <td>
                                <div class="table-img">
                                    <?php if ($ev['poster_path']): ?>
                                        <img src="../<?php echo htmlspecialchars($ev['poster_path']); ?>" alt="">
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <a href="tickets.php?view=<?php echo $ev['id']; ?>" style="font-weight:600;color:var(--text-white);text-decoration:none">
                                    <?php echo htmlspecialchars($ev['event_name']); ?>
                                </a>
                            </td>
                            <td><?php echo htmlspecialchars($ev['event_date']); ?></td>
                            <td><?php echo htmlspecialchars($ev['venue']); ?></td>
                            <td>
                                <?php $mc = count($eventMatches[$ev['id']] ?? []); ?>
                                <span style="font-weight:600;color:<?php echo $mc > 0 ? 'var(--gold)' : 'var(--text-muted)'; ?>"><?php echo $mc; ?> match<?php echo $mc !== 1 ? 'es' : ''; ?></span>
                            </td>
                            <td>&#8369;<?php echo number_format($ev['price_start'],2); ?></td>
                            <td>
                                <?php
                                $bc = match($ev['status']) {
                                    'On Sale'=>'badge-green','Upcoming'=>'badge-blue','Draft'=>'badge-gray',default=>'badge-yellow'
                                };
                                ?>
                                <span class="badge <?php echo $bc; ?>"><?php echo $ev['status']; ?></span>
                            </td>
                            <td>
                                <div class="action-btns">
                                    <button class="btn-icon btn-edit" onclick="editEvent(<?php echo htmlspecialchars(json_encode($ev)); ?>)">
                                        <svg viewBox="0 0 24 24"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34a.9959.9959 0 00-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                                    </button>
                                    <button class="btn-icon btn-delete" onclick="deleteItem('api/tickets.php', <?php echo $ev['id']; ?>)">
                                        <svg viewBox="0 0 24 24"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="modal-overlay" id="event-modal">
    <div class="modal">
        <button class="modal-close" onclick="closeModal('event-modal')">&times;</button>
        <h3 id="event-modal-title">Create New Event</h3>
        <form method="POST" action="api/tickets.php" enctype="multipart/form-data">
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="id" id="e-id" value="">

            <div class="upload-box" onclick="this.querySelector('input').click()">
                <svg viewBox="0 0 24 24"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z" fill="#94a3b8"/></svg>
                <p>Add Event Poster</p>
                <input type="file" name="poster" accept="image/*" style="display:none" onchange="previewUpload(this)">
            </div>
            <p class="upload-hint">Click the area above to upload poster</p>

            <div class="form-group">
                <label>Event Name</label>
                <input type="text" name="event_name" id="e-event_name" placeholder="e.g. FPW: The Big Rumble" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Date</label>
                    <input type="text" name="event_date" id="e-event_date" placeholder="e.g. August 20, 2026">
                </div>
                <div class="form-group">
                    <label>Venue</label>
                    <select name="venue" id="e-venue" onchange="onVenueChange(this)">
                        <option value="">— Select Venue —</option>
                        <option value="Araneta Coliseum" data-capacity="150">Araneta Coliseum (150 seats)</option>
                        <option value="SMX Convention Center" data-capacity="300">SMX Convention Center (300 seats)</option>
                        <option value="SM Mall of Asia Arena" data-capacity="500">SM Mall of Asia Arena (500 seats)</option>
                    </select>
                </div>
            </div>

            <p style="font-size:12px;font-weight:600;color:var(--gold);letter-spacing:1px;margin:12px 0 8px;font-family:var(--font-display)">SECTION PRICING</p>
            <div class="form-row">
                <div class="form-group">
                    <label>VIP (₱)</label>
                    <input type="number" step="0.01" name="price_vip" id="e-price_vip" placeholder="e.g. 5000" min="0">
                </div>
                <div class="form-group">
                    <label>Premium (₱)</label>
                    <input type="number" step="0.01" name="price_premium" id="e-price_premium" placeholder="e.g. 3500" min="0">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Standard (₱)</label>
                    <input type="number" step="0.01" name="price_standard" id="e-price_standard" placeholder="e.g. 2000" min="0">
                </div>
                <div class="form-group">
                    <label>General (₱)</label>
                    <input type="number" step="0.01" name="price_general" id="e-price_general" placeholder="e.g. 1000" min="0">
                </div>
            </div>

            <div class="form-group">
                <label>Status</label>
                <select name="status" id="e-status">
                    <option value="Upcoming">Upcoming</option>
                    <option value="On Sale">On Sale</option>
                    <option value="Draft">Draft</option>
                    <option value="Completed">Completed</option>
                </select>
            </div>

            <p style="font-size:12px;font-weight:600;color:var(--gold);letter-spacing:1px;margin:16px 0 8px;font-family:var(--font-display)">MATCH CARD</p>

            <?php if (!empty($poolMatches)): ?>
            <p style="font-size:11px;color:var(--text-muted);margin-bottom:8px">Pull from Match Pool:</p>
            <div class="pool-match-picker" id="pool-match-picker">
                <?php foreach ($poolMatches as $pm): ?>
                <label class="pool-match-option">
                    <input type="checkbox" name="pool_matches[]" value="<?php echo $pm['id']; ?>" data-w1="<?php echo $pm['wrestler1_id']; ?>" data-w2="<?php echo $pm['wrestler2_id']; ?>" data-type="<?php echo htmlspecialchars($pm['match_type']); ?>">
                    <span><?php echo htmlspecialchars($pm['w1_name']); ?> <b style="color:var(--red)">VS</b> <?php echo htmlspecialchars($pm['w2_name']); ?></span>
                    <span class="badge badge-blue" style="font-size:10px;padding:2px 8px"><?php echo htmlspecialchars($pm['match_type']); ?></span>
                </label>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <?php if (empty($allWrestlers)): ?>
                <p style="font-size:12px;color:var(--text-muted);margin-bottom:12px">No wrestlers yet. Go to <a href="roster.php" style="color:var(--gold)">Roster</a> and add wrestlers first.</p>
            <?php endif; ?>
            <div id="match-list"></div>
            <button type="button" class="btn-add-match" onclick="addMatchRow()" <?php echo empty($allWrestlers) ? 'disabled style="opacity:0.4;cursor:not-allowed"' : ''; ?>>
                <svg viewBox="0 0 24 24" width="16" height="16"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z" fill="currentColor"/></svg>
                Add Custom Match
            </button>
            <input type="hidden" name="total_capacity" id="e-total_capacity" value="150">

            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeModal('event-modal')">Cancel</button>
                <button type="submit" class="btn-submit">Create Event</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="match-modal">
    <div class="modal match-creator-modal">
        <button class="modal-close" onclick="closeModal('match-modal')">&times;</button>
        <h3>Create Match</h3>
        <form method="POST" action="api/tickets.php" id="match-form">
            <input type="hidden" name="action" value="create_match">

            <?php if (empty($allWrestlers)): ?>
                <p style="font-size:12px;color:var(--text-muted);margin-bottom:12px">No wrestlers in roster. Go to <a href="roster.php" style="color:var(--gold)">Roster Management</a> and add wrestlers first.</p>
            <?php else: ?>

            <div class="form-group">
                <label>Match Title <span style="color:var(--text-muted);font-weight:400">(optional)</span></label>
                <input type="text" name="match_title" placeholder="e.g. FPW Championship Main Event" style="width:100%">
            </div>

            <div class="form-group">
                <label>Match Type</label>
                <select name="match_type" id="cm-match-type">
                    <option value="Singles">Singles</option>
                    <option value="Tag Team">Tag Team</option>
                    <option value="Triple Threat">Triple Threat</option>
                    <option value="Fatal Four-Way">Fatal Four-Way</option>
                    <option value="Battle Royal">Battle Royal</option>
                    <option value="Championship">Championship</option>
                    <option value="Handicap">Handicap</option>
                    <option value="Elimination">Elimination</option>
                </select>
            </div>

            <div class="match-sides-config">
                <div class="side-config">
                    <label>Blue Side</label>
                    <select id="cm-blue-count" onchange="updateSideSlots('blue')">
                        <option value="1">1 Wrestler</option>
                        <option value="2">2 Wrestlers</option>
                        <option value="3">3 Wrestlers</option>
                        <option value="4">4 Wrestlers</option>
                        <option value="5">5 Wrestlers</option>
                    </select>
                </div>
                <div class="side-config-vs">VS</div>
                <div class="side-config">
                    <label>Red Side</label>
                    <select id="cm-red-count" onchange="updateSideSlots('red')">
                        <option value="1">1 Wrestler</option>
                        <option value="2">2 Wrestlers</option>
                        <option value="3">3 Wrestlers</option>
                        <option value="4">4 Wrestlers</option>
                        <option value="5">5 Wrestlers</option>
                    </select>
                </div>
            </div>

            <div class="match-sides-container">
                <!-- BLUE SIDE -->
                <div class="match-side match-side--blue">
                    <div class="side-header side-header--blue">
                        <span class="side-icon">&#9670;</span> BLUE CORNER
                    </div>
                    <div class="side-slots" id="blue-slots">
                        <!-- JS fills these -->
                    </div>
                </div>

                <div class="sides-divider">
                    <div class="sides-divider-line"></div>
                    <span class="sides-divider-vs">VS</span>
                    <div class="sides-divider-line"></div>
                </div>

                <!-- RED SIDE -->
                <div class="match-side match-side--red">
                    <div class="side-header side-header--red">
                        RED CORNER <span class="side-icon">&#9670;</span>
                    </div>
                    <div class="side-slots" id="red-slots">
                        <!-- JS fills these -->
                    </div>
                </div>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeModal('match-modal')">Cancel</button>
                <button type="submit" class="btn-submit">Create Match</button>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<script>
var ALL_WRESTLERS = <?php echo json_encode($allWrestlers); ?>;
var EVENT_MATCHES = <?php echo json_encode($eventMatches); ?>;
var matchCounter = 0;

function toggleCreateDropdown() {
    document.getElementById('create-dropdown').classList.toggle('show');
}
function closeCreateDropdown() {
    document.getElementById('create-dropdown').classList.remove('show');
}
document.addEventListener('click', function(e) {
    if (!e.target.closest('.btn-dropdown-wrap')) closeCreateDropdown();
});

function deletePoolMatch(id) {
    if (!confirm('Delete this match from the pool?')) return;
    var f = document.createElement('form');
    f.method = 'POST';
    f.action = 'api/tickets.php';
    f.innerHTML = '<input name="action" value="delete_match"><input name="id" value="' + id + '">';
    document.body.appendChild(f);
    f.submit();
}

function onVenueChange(sel) {
    var opt = sel.options[sel.selectedIndex];
    document.getElementById('e-total_capacity').value = opt.getAttribute('data-capacity') || '150';
}

// ── Wrestler stat card helper ──
function getWrestlerById(id) {
    return ALL_WRESTLERS.find(function(w) { return w.id == id; });
}

function statusClass(s) {
    if (s === 'Active') return 'ws-active';
    if (s === 'Injured') return 'ws-injured';
    if (s === 'Inactive') return 'ws-inactive';
    return 'ws-retired';
}

function renderWrestlerCard(w) {
    if (!w) return '';
    var winRate = w.total_matches > 0 ? Math.round((w.wins / w.total_matches) * 100) : 0;
    var imgHtml = w.image_path
        ? '<img src="../' + w.image_path.replace(/"/g, '&quot;') + '" alt="">'
        : '<div class="wc-no-img">' + w.ring_name.charAt(0) + '</div>';
    return '<div class="wrestler-stat-card">' +
        '<div class="wc-avatar">' + imgHtml + '</div>' +
        '<div class="wc-info">' +
            '<div class="wc-name">' + w.ring_name + '</div>' +
            '<div class="wc-meta">' +
                '<span class="wc-division">' + w.division + '</span>' +
                '<span class="wc-weight">' + (w.weight || '—') + '</span>' +
                '<span class="wc-status ' + statusClass(w.status) + '">' + w.status + '</span>' +
            '</div>' +
            '<div class="wc-stats">' +
                '<span class="wc-wins">' + w.wins + 'W</span>' +
                '<span class="wc-losses">' + w.losses + 'L</span>' +
                '<span class="wc-total">' + w.total_matches + ' Matches</span>' +
                '<span class="wc-winrate">' + winRate + '% WR</span>' +
            '</div>' +
        '</div>' +
    '</div>';
}

// ── Side slot management (Create Match modal) ──
function updateSideSlots(side) {
    var count = parseInt(document.getElementById('cm-' + side + '-count').value);
    var container = document.getElementById(side + '-slots');
    container.innerHTML = '';
    for (var i = 0; i < count; i++) {
        var slotDiv = document.createElement('div');
        slotDiv.className = 'wrestler-slot';
        slotDiv.innerHTML =
            '<select name="' + side + '_wrestlers[]" class="wrestler-pick wrestler-pick--' + side + '" onchange="onWrestlerPick(this, \'' + side + '\')" required>' +
                '<option value="">— Pick Wrestler —</option>' +
                wrestlerOptionsAll('') +
            '</select>' +
            '<div class="wrestler-card-preview" id="' + side + '-preview-' + i + '"></div>';
        container.appendChild(slotDiv);
    }
}

function wrestlerOptionsAll(selectedId) {
    var html = '';
    ALL_WRESTLERS.forEach(function(w) {
        html += '<option value="' + w.id + '"' + (w.id == selectedId ? ' selected' : '') + '>' + w.ring_name + '</option>';
    });
    return html;
}

function onWrestlerPick(select, side) {
    var previewEl = select.nextElementSibling;
    var wId = select.value;
    if (!wId) { previewEl.innerHTML = ''; return; }
    var w = getWrestlerById(wId);
    previewEl.innerHTML = renderWrestlerCard(w);
}

// Init slots on modal open
var origOpenModal = window.openModal;
window.openModal = function(id) {
    origOpenModal(id);
    if (id === 'match-modal') {
        updateSideSlots('blue');
        updateSideSlots('red');
    }
};

// ── Event modal custom match rows (simplified, uses all wrestlers) ──
function wrestlerOptions(selectedId) {
    var html = '<option value="">— Select Wrestler —</option>';
    ALL_WRESTLERS.forEach(function(w) {
        html += '<option value="' + w.id + '"' + (w.id == selectedId ? ' selected' : '') + '>' + w.ring_name + '</option>';
    });
    return html;
}

function addMatchRow(w1Id, w2Id, mType) {
    matchCounter++;
    var idx = matchCounter;
    var div = document.createElement('div');
    div.className = 'match-row';
    div.id = 'match-row-' + idx;
    div.innerHTML =
        '<span class="match-row-num">#' + (document.querySelectorAll('.match-row').length + 1) + '</span>' +
        '<select name="matches[' + idx + '][wrestler1]" class="match-select" required>' + wrestlerOptions(w1Id || '') + '</select>' +
        '<span class="match-row-vs">VS</span>' +
        '<select name="matches[' + idx + '][wrestler2]" class="match-select" required>' + wrestlerOptions(w2Id || '') + '</select>' +
        '<select name="matches[' + idx + '][match_type]" class="match-type-select">' +
            '<option value="Singles"' + (mType === 'Singles' || !mType ? ' selected' : '') + '>Singles</option>' +
            '<option value="Tag Team"' + (mType === 'Tag Team' ? ' selected' : '') + '>Tag Team</option>' +
            '<option value="Triple Threat"' + (mType === 'Triple Threat' ? ' selected' : '') + '>Triple Threat</option>' +
            '<option value="Fatal Four-Way"' + (mType === 'Fatal Four-Way' ? ' selected' : '') + '>Fatal Four-Way</option>' +
            '<option value="Battle Royal"' + (mType === 'Battle Royal' ? ' selected' : '') + '>Battle Royal</option>' +
            '<option value="Championship"' + (mType === 'Championship' ? ' selected' : '') + '>Championship</option>' +
        '</select>' +
        '<button type="button" class="btn-remove-match" onclick="removeMatchRow(' + idx + ')" title="Remove">&times;</button>';
    document.getElementById('match-list').appendChild(div);
    renumberMatches();
}

function removeMatchRow(idx) {
    var row = document.getElementById('match-row-' + idx);
    if (row) row.remove();
    renumberMatches();
}

function renumberMatches() {
    document.querySelectorAll('.match-row').forEach(function(row, i) {
        var num = row.querySelector('.match-row-num');
        if (num) num.textContent = '#' + (i + 1);
    });
}

function clearMatches() {
    document.getElementById('match-list').innerHTML = '';
    matchCounter = 0;
    var picker = document.getElementById('pool-match-picker');
    if (picker) picker.querySelectorAll('input[type=checkbox]').forEach(function(c) { c.checked = false; });
}

function editEvent(ev) {
    document.getElementById('event-modal-title').textContent = 'Edit Event';
    document.querySelector('#event-modal form [name=action]').value = 'update';
    document.getElementById('e-id').value = ev.id;
    document.getElementById('e-event_name').value = ev.event_name;
    document.getElementById('e-event_date').value = ev.event_date;
    document.getElementById('e-venue').value = ev.venue || '';
    onVenueChange(document.getElementById('e-venue'));
    document.getElementById('e-price_vip').value = ev.price_vip || '';
    document.getElementById('e-price_premium').value = ev.price_premium || '';
    document.getElementById('e-price_standard').value = ev.price_standard || '';
    document.getElementById('e-price_general').value = ev.price_general || '';
    document.getElementById('e-status').value = ev.status;
    document.querySelector('#event-modal .btn-submit').textContent = 'Save Changes';
    clearMatches();
    var matches = EVENT_MATCHES[ev.id] || [];
    matches.forEach(function(m) {
        addMatchRow(m.wrestler1_id, m.wrestler2_id, m.match_type);
    });
    openModal('event-modal');
}
</script>

<?php require_once 'includes/footer.php'; ?>
