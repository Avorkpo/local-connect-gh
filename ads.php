<?php
// admin/ads.php
require_once '../config/db.php';
requireAdminLogin();

$message = '';
$msg_type = 'success';

// Approve ad
if (isset($_GET['approve'])) {
    $aid = intval($_GET['approve']);
    $start = date('Y-m-d');
    $ad_r = $conn->query("SELECT plan FROM ads WHERE id=$aid")->fetch_assoc();
    if ($ad_r) {
        $end = date('Y-m-d', strtotime('+' . getPlanDays($ad_r['plan']) . ' days'));
        $conn->query("UPDATE ads SET status='approved', start_date='$start', end_date='$end' WHERE id=$aid");
        $message = 'Ad approved and is now live on the display board.';
    }
}

// Reject ad
if (isset($_GET['reject'])) {
    $aid = intval($_GET['reject']);
    $conn->query("UPDATE ads SET status='rejected' WHERE id=$aid");
    $message = 'Ad rejected.';
    $msg_type = 'warning';
}

// Delete ad
if (isset($_GET['delete'])) {
    $aid = intval($_GET['delete']);
    $file_r = $conn->query("SELECT media_file FROM ads WHERE id=$aid")->fetch_assoc();
    if ($file_r) {
        $filepath = UPLOAD_PATH . $file_r['media_file'];
        if (file_exists($filepath)) unlink($filepath);
        $conn->query("DELETE FROM ads WHERE id=$aid");
        $message = 'Ad deleted.';
        $msg_type = 'danger';
    }
}

// Filter
$filter = $_GET['filter'] ?? 'all';
$where = '';
if ($filter === 'pending')  $where = "WHERE a.status='pending'";
if ($filter === 'approved') $where = "WHERE a.status='approved'";
if ($filter === 'rejected') $where = "WHERE a.status='rejected'";
if ($filter === 'unpaid')   $where = "WHERE a.payment_status='unpaid'";

$ads = $conn->query("
    SELECT a.*, adv.business_name, adv.email, adv.phone
    FROM ads a
    JOIN advertisers adv ON a.advertiser_id = adv.id
    $where
    ORDER BY a.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Ads – LocalConnect Ghana Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .filter-tabs { display:flex; gap:0.5rem; flex-wrap:wrap; margin-bottom:1.5rem; }
        .filter-tabs a {
            padding:0.45rem 1rem; border-radius:20px; font-size:0.85rem;
            font-weight:600; text-decoration:none; border:1.5px solid var(--border);
            color:var(--muted); transition:all 0.2s;
        }
        .filter-tabs a:hover, .filter-tabs a.active {
            background:var(--green); color:#fff; border-color:var(--green);
        }
        .ad-detail-modal {
            display:none; position:fixed; top:0;left:0;width:100%;height:100%;
            background:rgba(0,0,0,0.7); z-index:999; align-items:center; justify-content:center;
        }
        .ad-detail-modal.open { display:flex; }
        .modal-box {
            background:#fff; border-radius:14px; max-width:620px; width:90%;
            max-height:90vh; overflow-y:auto; padding:2rem;
        }
    </style>
</head>
<body>

<nav>
    <a href="../public/index.php" class="logo">LocalConnect <span>Ghana</span></a>
    <ul>
        <li><a href="index.php">Dashboard</a></li>
        <li><a href="ads.php" class="active">Manage Ads</a></li>
        <li><a href="advertisers.php">Advertisers</a></li>
        <li><a href="revenue.php">Revenue</a></li>
        <li><a href="logout.php" style="color:#e77;">Logout</a></li>
    </ul>
</nav>

<div class="container" style="padding-top:2rem;">
    <div class="page-header">
        <div>
            <h1>Manage Advertisements</h1>
            <p>Review, approve, reject, and manage all submitted ads.</p>
        </div>
        <a href="../display/index.php" class="btn btn-gold" target="_blank">📺 View Display Board</a>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?= $msg_type ?>"><?= $message ?></div>
    <?php endif; ?>

    <!-- Filter Tabs -->
    <div class="filter-tabs">
        <a href="ads.php" class="<?= $filter==='all'?'active':'' ?>">All Ads</a>
        <a href="ads.php?filter=pending" class="<?= $filter==='pending'?'active':'' ?>">⏳ Pending</a>
        <a href="ads.php?filter=approved" class="<?= $filter==='approved'?'active':'' ?>">✅ Approved</a>
        <a href="ads.php?filter=rejected" class="<?= $filter==='rejected'?'active':'' ?>">❌ Rejected</a>
        <a href="ads.php?filter=unpaid" class="<?= $filter==='unpaid'?'active':'' ?>">💳 Unpaid</a>
    </div>

    <div class="card">
        <?php if ($ads->num_rows === 0): ?>
            <div style="text-align:center;padding:3rem;color:var(--muted);">
                <div style="font-size:3rem;margin-bottom:1rem;">📭</div>
                <h3>No ads found</h3>
                <p>No advertisements match this filter.</p>
            </div>
        <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Preview</th>
                        <th>Ad Details</th>
                        <th>Advertiser</th>
                        <th>Plan & Amount</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th>Dates</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($ad = $ads->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <?php if ($ad['media_type'] === 'image'): ?>
                                <img src="../uploads/<?= htmlspecialchars($ad['media_file']) ?>"
                                     class="ad-thumb" style="cursor:pointer;"
                                     onclick="previewAd('image','../uploads/<?= htmlspecialchars($ad['media_file']) ?>','<?= htmlspecialchars(addslashes($ad['title'])) ?>','<?= htmlspecialchars(addslashes($ad['description'])) ?>')">
                            <?php else: ?>
                                <span style="font-size:1.5rem;cursor:pointer;"
                                      onclick="previewAd('video','../uploads/<?= htmlspecialchars($ad['media_file']) ?>','<?= htmlspecialchars(addslashes($ad['title'])) ?>','<?= htmlspecialchars(addslashes($ad['description'])) ?>')">🎬</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?= htmlspecialchars($ad['title']) ?></strong><br>
                            <small style="color:var(--muted);"><?= htmlspecialchars(substr($ad['description'], 0, 60)) ?><?= strlen($ad['description']) > 60 ? '...' : '' ?></small><br>
                            <small style="color:var(--muted);"><?= strtoupper($ad['media_type']) ?></small>
                        </td>
                        <td>
                            <strong><?= htmlspecialchars($ad['business_name']) ?></strong><br>
                            <small style="color:var(--muted);"><?= htmlspecialchars($ad['email']) ?></small><br>
                            <small style="color:var(--muted);"><?= htmlspecialchars($ad['phone']) ?></small>
                        </td>
                        <td>
                            <span style="text-transform:capitalize;"><?= $ad['plan'] ?></span><br>
                            <strong>GHS <?= number_format($ad['amount'], 2) ?></strong>
                        </td>
                        <td><span class="badge badge-<?= $ad['payment_status'] ?>"><?= ucfirst($ad['payment_status']) ?></span></td>
                        <td><span class="badge badge-<?= $ad['status'] ?>"><?= ucfirst($ad['status']) ?></span></td>
                        <td style="font-size:0.8rem;">
                            <?php if ($ad['start_date']): ?>
                                <?= $ad['start_date'] ?><br>→ <?= $ad['end_date'] ?>
                            <?php else: ?>
                                <span style="color:var(--muted);">Not set</span>
                            <?php endif; ?>
                            <br><small style="color:var(--muted);">Submitted <?= date('d M', strtotime($ad['created_at'])) ?></small>
                        </td>
                        <td>
                            <div style="display:flex;flex-direction:column;gap:0.4rem;">
                                <?php if ($ad['status'] === 'pending' && $ad['payment_status'] === 'paid'): ?>
                                    <a href="ads.php?approve=<?= $ad['id'] ?>" class="btn btn-success btn-sm"
                                       onclick="return confirm('Approve this ad?')">✅ Approve</a>
                                    <a href="ads.php?reject=<?= $ad['id'] ?>" class="btn btn-danger btn-sm"
                                       onclick="return confirm('Reject this ad?')">❌ Reject</a>
                                <?php elseif ($ad['status'] === 'rejected'): ?>
                                    <a href="ads.php?approve=<?= $ad['id'] ?>" class="btn btn-success btn-sm"
                                       onclick="return confirm('Approve this ad?')">✅ Approve</a>
                                <?php elseif ($ad['status'] === 'approved'): ?>
                                    <a href="ads.php?reject=<?= $ad['id'] ?>" class="btn btn-danger btn-sm"
                                       onclick="return confirm('Reject and remove from display?')">❌ Remove</a>
                                <?php endif; ?>
                                <a href="ads.php?delete=<?= $ad['id'] ?>" class="btn btn-outline btn-sm"
                                   onclick="return confirm('Permanently delete this ad?')" style="border-color:var(--danger);color:var(--danger);">🗑 Delete</a>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Preview Modal -->
<div class="ad-detail-modal" id="preview-modal" onclick="closePreview(event)">
    <div class="modal-box">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
            <h2 id="modal-title" style="color:var(--green);"></h2>
            <button onclick="document.getElementById('preview-modal').classList.remove('open')"
                    style="background:none;border:none;font-size:1.5rem;cursor:pointer;">✕</button>
        </div>
        <div id="modal-media" style="margin-bottom:1rem;"></div>
        <p id="modal-desc" style="color:var(--muted);font-size:0.92rem;"></p>
    </div>
</div>

<script>
function previewAd(type, src, title, desc) {
    document.getElementById('modal-title').textContent = title;
    document.getElementById('modal-desc').textContent = desc || 'No description provided.';
    const media = document.getElementById('modal-media');
    if (type === 'image') {
        media.innerHTML = `<img src="${src}" style="width:100%;border-radius:10px;">`;
    } else {
        media.innerHTML = `<video src="${src}" controls style="width:100%;border-radius:10px;"></video>`;
    }
    document.getElementById('preview-modal').classList.add('open');
}
function closePreview(e) {
    if (e.target.id === 'preview-modal') {
        document.getElementById('preview-modal').classList.remove('open');
    }
}
</script>
</body>
</html>