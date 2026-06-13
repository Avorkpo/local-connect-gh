<?php
// admin/advertisers.php
require_once '../config/db.php';
requireAdminLogin();

$message = '';

// Delete advertiser
if (isset($_GET['delete'])) {
    $aid = intval($_GET['delete']);
    // Delete their uploaded files first
    $files = $conn->query("SELECT media_file FROM ads WHERE advertiser_id=$aid");
    while ($f = $files->fetch_assoc()) {
        $path = UPLOAD_PATH . $f['media_file'];
        if (file_exists($path)) unlink($path);
    }
    $conn->query("DELETE FROM advertisers WHERE id=$aid");
    $message = 'Advertiser and all their ads have been deleted.';
}

$advertisers = $conn->query("
    SELECT adv.*,
        COUNT(a.id) as total_ads,
        SUM(CASE WHEN a.status='approved' THEN 1 ELSE 0 END) as active_ads,
        COALESCE(SUM(CASE WHEN a.payment_status='paid' THEN a.amount ELSE 0 END),0) as total_spent
    FROM advertisers adv
    LEFT JOIN ads a ON a.advertiser_id = adv.id
    GROUP BY adv.id
    ORDER BY adv.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advertisers – LocalConnect Ghana Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<nav>
    <a href="../public/index.php" class="logo">LocalConnect <span>Ghana</span></a>
    <ul>
        <li><a href="index.php">Dashboard</a></li>
        <li><a href="ads.php">Manage Ads</a></li>
        <li><a href="advertisers.php" class="active">Advertisers</a></li>
        <li><a href="revenue.php">Revenue</a></li>
        <li><a href="logout.php" style="color:#e77;">Logout</a></li>
    </ul>
</nav>

<div class="container" style="padding-top:2rem;">
    <div class="page-header">
        <div>
            <h1>Advertisers</h1>
            <p>All registered business advertisers on the platform.</p>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-danger"><?= $message ?></div>
    <?php endif; ?>

    <div class="card">
        <?php if ($advertisers->num_rows === 0): ?>
            <div style="text-align:center;padding:3rem;color:var(--muted);">
                <div style="font-size:3rem;margin-bottom:1rem;">👥</div>
                <h3>No advertisers yet</h3>
                <p>No businesses have registered on the platform yet.</p>
            </div>
        <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Business Name</th>
                        <th>Contact Person</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Total Ads</th>
                        <th>Active Ads</th>
                        <th>Total Spent</th>
                        <th>Registered</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php $i = 1; while ($adv = $advertisers->fetch_assoc()): ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td><strong><?= htmlspecialchars($adv['business_name']) ?></strong></td>
                        <td><?= htmlspecialchars($adv['contact_name']) ?></td>
                        <td><?= htmlspecialchars($adv['email']) ?></td>
                        <td><?= htmlspecialchars($adv['phone']) ?></td>
                        <td><?= $adv['total_ads'] ?></td>
                        <td><?= $adv['active_ads'] ?></td>
                        <td>GHS <?= number_format($adv['total_spent'], 2) ?></td>
                        <td style="font-size:0.82rem;"><?= date('d M Y', strtotime($adv['created_at'])) ?></td>
                        <td>
                            <a href="advertisers.php?delete=<?= $adv['id'] ?>" class="btn btn-danger btn-sm"
                               onclick="return confirm('Delete this advertiser and all their ads? This cannot be undone.')">Delete</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>