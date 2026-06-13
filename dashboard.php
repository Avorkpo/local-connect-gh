<?php
// advertiser/dashboard.php
require_once '../config/db.php';
requireAdvertiserLogin();

$id = $_SESSION['advertiser_id'];

// Fetch advertiser's ads
$ads = $conn->query("
    SELECT * FROM ads WHERE advertiser_id = $id ORDER BY created_at DESC
");

// Stats
$total    = $conn->query("SELECT COUNT(*) as c FROM ads WHERE advertiser_id=$id")->fetch_assoc()['c'];
$approved = $conn->query("SELECT COUNT(*) as c FROM ads WHERE advertiser_id=$id AND status='approved'")->fetch_assoc()['c'];
$pending  = $conn->query("SELECT COUNT(*) as c FROM ads WHERE advertiser_id=$id AND status='pending'")->fetch_assoc()['c'];
$spent    = $conn->query("SELECT COALESCE(SUM(amount),0) as s FROM ads WHERE advertiser_id=$id AND payment_status='paid'")->fetch_assoc()['s'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard – LocalConnect Ghana</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<nav>
    <a href="../public/index.php" class="logo">LocalConnect <span>Ghana</span></a>
    <ul>
        <li><a href="dashboard.php" class="active">Dashboard</a></li>
        <li><a href="upload.php">+ New Ad</a></li>
        <li><a href="logout.php" style="color:#e77;">Logout</a></li>
    </ul>
</nav>

<div class="container" style="padding-top:2rem;">
    <div class="page-header">
        <div>
            <h1>Welcome, <?= htmlspecialchars($_SESSION['advertiser_name']) ?> 👋</h1>
            <p>Manage your advertisements and track their performance.</p>
        </div>
        <a href="upload.php" class="btn btn-primary">+ Upload New Ad</a>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-num"><?= $total ?></div>
            <div class="stat-label">Total Ads</div>
        </div>
        <div class="stat-card">
            <div class="stat-num"><?= $approved ?></div>
            <div class="stat-label">Active Ads</div>
        </div>
        <div class="stat-card">
            <div class="stat-num"><?= $pending ?></div>
            <div class="stat-label">Pending Approval</div>
        </div>
        <div class="stat-card">
            <div class="stat-num">GHS <?= number_format($spent, 2) ?></div>
            <div class="stat-label">Total Spent</div>
        </div>
    </div>

    <!-- Ads Table -->
    <div class="card">
        <div class="card-header">
            <h2>My Advertisements</h2>
            <p>All your submitted ads and their current status</p>
        </div>

        <?php if ($ads->num_rows === 0): ?>
            <div style="text-align:center;padding:3rem;color:var(--muted);">
                <div style="font-size:3rem;margin-bottom:1rem;">📢</div>
                <h3>No ads yet</h3>
                <p style="margin:0.5rem 0 1.5rem;">Upload your first advertisement to get started.</p>
                <a href="upload.php" class="btn btn-primary">Upload Ad</a>
            </div>
        <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Preview</th>
                        <th>Title</th>
                        <th>Plan</th>
                        <th>Amount</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th>Dates</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($ad = $ads->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <?php if ($ad['media_type'] === 'image'): ?>
                                <img src="../uploads/<?= htmlspecialchars($ad['media_file']) ?>" class="ad-thumb" alt="Ad">
                            <?php else: ?>
                                <span style="font-size:1.5rem;">🎬</span>
                            <?php endif; ?>
                        </td>
                        <td><strong><?= htmlspecialchars($ad['title']) ?></strong></td>
                        <td style="text-transform:capitalize;"><?= $ad['plan'] ?></td>
                        <td>GHS <?= number_format($ad['amount'], 2) ?></td>
                        <td><span class="badge badge-<?= $ad['payment_status'] ?>"><?= ucfirst($ad['payment_status']) ?></span></td>
                        <td><span class="badge badge-<?= $ad['status'] ?>"><?= ucfirst($ad['status']) ?></span></td>
                        <td style="font-size:0.82rem;">
                            <?php if ($ad['start_date']): ?>
                                <?= $ad['start_date'] ?> → <?= $ad['end_date'] ?>
                            <?php else: ?>
                                <span style="color:var(--muted);">Not started</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($ad['payment_status'] === 'unpaid'): ?>
                                <a href="payment.php?ad_id=<?= $ad['id'] ?>" class="btn btn-gold btn-sm">Pay Now</a>
                            <?php else: ?>
                                <span style="color:var(--muted);font-size:0.82rem;">Paid</span>
                            <?php endif; ?>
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