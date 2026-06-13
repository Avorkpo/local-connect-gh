<?php
// admin/revenue.php
require_once '../config/db.php';
requireAdminLogin();

// Overall stats
$total_revenue  = $conn->query("SELECT COALESCE(SUM(amount),0) as s FROM ads WHERE payment_status='paid'")->fetch_assoc()['s'];
$monthly_rev    = $conn->query("SELECT COALESCE(SUM(amount),0) as s FROM ads WHERE payment_status='paid' AND MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())")->fetch_assoc()['s'];
$daily_count    = $conn->query("SELECT COUNT(*) as c FROM ads WHERE payment_status='paid' AND plan='daily'")->fetch_assoc()['c'];
$weekly_count   = $conn->query("SELECT COUNT(*) as c FROM ads WHERE payment_status='paid' AND plan='weekly'")->fetch_assoc()['c'];
$monthly_count  = $conn->query("SELECT COUNT(*) as c FROM ads WHERE payment_status='paid' AND plan='monthly'")->fetch_assoc()['c'];

// Revenue by plan
$by_plan = $conn->query("
    SELECT plan,
        COUNT(*) as count,
        SUM(amount) as total
    FROM ads WHERE payment_status='paid'
    GROUP BY plan
");

// Recent transactions
$transactions = $conn->query("
    SELECT a.*, adv.business_name
    FROM ads a
    JOIN advertisers adv ON a.advertiser_id = adv.id
    WHERE a.payment_status='paid'
    ORDER BY a.created_at DESC
    LIMIT 20
");

// Monthly breakdown (last 6 months)
$monthly = $conn->query("
    SELECT DATE_FORMAT(created_at,'%b %Y') as month,
           COUNT(*) as ads,
           SUM(amount) as revenue
    FROM ads
    WHERE payment_status='paid'
    AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at,'%Y-%m')
    ORDER BY MIN(created_at) ASC
");
$months = []; $revenues = [];
while ($m = $monthly->fetch_assoc()) {
    $months[]   = $m['month'];
    $revenues[] = $m['revenue'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Revenue – LocalConnect Ghana Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<nav>
    <a href="../public/index.php" class="logo">LocalConnect <span>Ghana</span></a>
    <ul>
        <li><a href="index.php">Dashboard</a></li>
        <li><a href="ads.php">Manage Ads</a></li>
        <li><a href="advertisers.php">Advertisers</a></li>
        <li><a href="revenue.php" class="active">Revenue</a></li>
        <li><a href="logout.php" style="color:#e77;">Logout</a></li>
    </ul>
</nav>

<div class="container" style="padding-top:2rem;">
    <div class="page-header">
        <div>
            <h1>Revenue Overview</h1>
            <p>Track earnings and plan performance.</p>
        </div>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card" style="border-left-color:var(--gold);">
            <div class="stat-num">GHS <?= number_format($total_revenue, 2) ?></div>
            <div class="stat-label">Total Revenue (All Time)</div>
        </div>
        <div class="stat-card">
            <div class="stat-num">GHS <?= number_format($monthly_rev, 2) ?></div>
            <div class="stat-label">This Month's Revenue</div>
        </div>
        <div class="stat-card">
            <div class="stat-num"><?= $daily_count + $weekly_count + $monthly_count ?></div>
            <div class="stat-label">Total Paid Ads</div>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:1.5rem;">

        <!-- Plan Breakdown -->
        <div class="card">
            <div class="card-header"><h2>Revenue by Plan</h2></div>
            <table>
                <thead>
                    <tr>
                        <th>Plan</th>
                        <th>Ads Sold</th>
                        <th>Revenue (GHS)</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $by_plan->data_seek(0);
                while ($p = $by_plan->fetch_assoc()): ?>
                    <tr>
                        <td style="text-transform:capitalize;font-weight:600;"><?= $p['plan'] ?></td>
                        <td><?= $p['count'] ?></td>
                        <td><strong>GHS <?= number_format($p['total'], 2) ?></strong></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Chart -->
        <div class="card">
            <div class="card-header"><h2>Monthly Revenue (Last 6 Months)</h2></div>
            <?php if (count($months) > 0): ?>
            <canvas id="revenueChart" height="180"></canvas>
            <script>
            new Chart(document.getElementById('revenueChart'), {
                type: 'bar',
                data: {
                    labels: <?= json_encode($months) ?>,
                    datasets: [{
                        label: 'Revenue (GHS)',
                        data: <?= json_encode($revenues) ?>,
                        backgroundColor: '#006B3C',
                        borderRadius: 6,
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, grid: { color: '#E8F5EE' } },
                        x: { grid: { display: false } }
                    }
                }
            });
            </script>
            <?php else: ?>
                <p style="color:var(--muted);text-align:center;padding:2rem;">No revenue data yet.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Transactions -->
    <div class="card">
        <div class="card-header">
            <h2>Recent Transactions</h2>
            <p>Latest 20 paid ad transactions</p>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Business</th>
                        <th>Ad Title</th>
                        <th>Plan</th>
                        <th>Amount</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($t = $transactions->fetch_assoc()): ?>
                    <tr>
                        <td style="font-size:0.8rem;font-family:monospace;"><?= htmlspecialchars($t['paystack_reference'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($t['business_name']) ?></td>
                        <td><?= htmlspecialchars(substr($t['title'], 0, 40)) ?><?= strlen($t['title']) > 40 ? '...' : '' ?></td>
                        <td style="text-transform:capitalize;"><?= $t['plan'] ?></td>
                        <td><strong>GHS <?= number_format($t['amount'], 2) ?></strong></td>
                        <td><?= date('d M Y', strtotime($t['created_at'])) ?></td>
                        <td><span class="badge badge-<?= $t['status'] ?>"><?= ucfirst($t['status']) ?></span></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>