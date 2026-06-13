<?php
// advertiser/payment.php
require_once '../config/db.php';
requireAdvertiserLogin();

$ad_id = intval($_GET['ad_id'] ?? 0);
if (!$ad_id) { header('Location: dashboard.php'); exit; }

// Fetch ad belonging to this advertiser
$stmt = $conn->prepare("SELECT * FROM ads WHERE id = ? AND advertiser_id = ?");
$stmt->bind_param("ii", $ad_id, $_SESSION['advertiser_id']);
$stmt->execute();
$ad = $stmt->get_result()->fetch_assoc();

if (!$ad) { header('Location: dashboard.php'); exit; }
if ($ad['payment_status'] === 'paid') { header('Location: dashboard.php'); exit; }

// Handle Paystack callback verification
if (isset($_GET['reference'])) {
    $reference   = clean($conn, $_GET['reference']);
    $verify_error = '';

    if (!function_exists('curl_init')) {
        $verify_error = 'cURL is not enabled. Enable extension=curl in php.ini and restart Apache.';
    } elseif (strpos(PAYSTACK_SECRET_KEY, 'REPLACE') !== false) {
        $verify_error = 'Paystack secret key is not set in config/db.php.';
    } else {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, PAYSTACK_BASE_URL . '/transaction/verify/' . rawurlencode($reference));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // required on localhost XAMPP
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
            'Content-Type: application/json',
            'Cache-Control: no-cache',
        ]);
        $response  = curl_exec($ch);
        $curl_err  = curl_error($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($curl_err) {
            $verify_error = 'cURL error: ' . $curl_err;
        } elseif ($http_code !== 200) {
            $verify_error = 'Paystack returned HTTP ' . $http_code . '. Response: ' . htmlspecialchars(substr($response, 0, 300));
        } else {
            $result = json_decode($response, true);
            if ($result && $result['status'] && isset($result['data']['status']) && $result['data']['status'] === 'success') {
                $paid_amount = $result['data']['amount'] / 100;
                if ($paid_amount >= $ad['amount']) {
                    $start = date('Y-m-d');
                    $end   = date('Y-m-d', strtotime('+' . getPlanDays($ad['plan']) . ' days'));
                    $ref   = $conn->real_escape_string($reference);
                    $conn->query("UPDATE ads SET payment_status='paid', paystack_reference='$ref', start_date='$start', end_date='$end' WHERE id=$ad_id");
                    $success = true;
                } else {
                    $verify_error = 'Amount mismatch. Expected GHS ' . $ad['amount'] . ', received GHS ' . $paid_amount . '.';
                }
            } else {
                $pstatus = $result['data']['status'] ?? 'unknown';
                $pmsg    = $result['message'] ?? 'No message from Paystack.';
                $verify_error = 'Paystack transaction status: <strong>' . htmlspecialchars($pstatus) . '</strong>. ' . htmlspecialchars($pmsg);
            }
        }
    }

    if (!isset($success)) {
        $pay_error = 'Payment verification failed.<br>
            Reference: <code>' . htmlspecialchars($reference) . '</code><br>
            Reason: ' . $verify_error . '<br><br>
            <strong>Quick fix:</strong> Run this SQL in phpMyAdmin to manually mark as paid:<br>
            <code>UPDATE ads SET payment_status=\'paid\', paystack_reference=\'' . htmlspecialchars($reference) . '\',
            start_date=CURDATE(), end_date=DATE_ADD(CURDATE(), INTERVAL ' . getPlanDays($ad['plan']) . ' DAY)
            WHERE id=' . $ad_id . ';</code>';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment – LocalConnect Ghana</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://js.paystack.co/v1/inline.js"></script>
</head>
<body>

<nav>
    <a href="../public/index.php" class="logo">LocalConnect <span>Ghana</span></a>
    <ul>
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="logout.php" style="color:#e77;">Logout</a></li>
    </ul>
</nav>

<div class="container" style="max-width:620px;padding-top:2.5rem;">

<?php if (isset($success)): ?>
    <!-- PAYMENT SUCCESS -->
    <div style="text-align:center;padding:3rem 2rem;">
        <div style="font-size:4rem;margin-bottom:1rem;">🎉</div>
        <h1 style="color:var(--green);margin-bottom:0.5rem;">Payment Successful!</h1>
        <p style="color:var(--muted);margin-bottom:2rem;">Your ad has been submitted for review. It will go live on the display screens once approved by the admin.</p>

        <div class="card" style="text-align:left;margin-bottom:2rem;">
            <div class="card-header"><h2>Payment Summary</h2></div>
            <table style="font-size:0.95rem;">
                <tr><td style="padding:0.5rem 1rem;color:var(--muted);">Ad Title</td><td style="padding:0.5rem 1rem;"><strong><?= htmlspecialchars($ad['title']) ?></strong></td></tr>
                <tr><td style="padding:0.5rem 1rem;color:var(--muted);">Plan</td><td style="padding:0.5rem 1rem;text-transform:capitalize;"><?= $ad['plan'] ?></td></tr>
                <tr><td style="padding:0.5rem 1rem;color:var(--muted);">Amount Paid</td><td style="padding:0.5rem 1rem;"><strong>GHS <?= number_format($ad['amount'], 2) ?></strong></td></tr>
                <tr><td style="padding:0.5rem 1rem;color:var(--muted);">Status</td><td style="padding:0.5rem 1rem;"><span class="badge badge-approved">Paid</span></td></tr>
            </table>
        </div>

        <a href="dashboard.php" class="btn btn-primary">View My Ads →</a>
    </div>

<?php elseif (isset($pay_error)): ?>
    <div class="alert alert-danger" style="font-size:0.88rem;line-height:1.8;"><?= $pay_error ?></div>
    <a href="dashboard.php" class="btn btn-outline">Back to Dashboard</a>

<?php else: ?>
    <!-- PAYMENT FORM -->
    <div class="page-header">
        <div>
            <h1>Complete Payment</h1>
            <p>Secure payment via Paystack</p>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2>Order Summary</h2></div>

        <div style="display:flex;align-items:flex-start;gap:1rem;margin-bottom:1.5rem;">
            <?php if ($ad['media_type'] === 'image'): ?>
                <img src="../uploads/<?= htmlspecialchars($ad['media_file']) ?>" style="width:100px;height:65px;object-fit:cover;border-radius:8px;border:1px solid var(--border);">
            <?php else: ?>
                <div style="width:100px;height:65px;background:#111;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:2rem;">🎬</div>
            <?php endif; ?>
            <div>
                <strong style="font-size:1.05rem;"><?= htmlspecialchars($ad['title']) ?></strong>
                <p style="color:var(--muted);font-size:0.88rem;margin-top:0.2rem;text-transform:capitalize;"><?= $ad['plan'] ?> plan &nbsp;·&nbsp; <?= getPlanDays($ad['plan']) ?> day(s) on screen</p>
            </div>
        </div>

        <div style="background:var(--light-green);border-radius:8px;padding:1.2rem;margin-bottom:1.5rem;">
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <span style="color:var(--muted);">Amount to Pay</span>
                <span style="font-size:1.8rem;font-weight:700;color:var(--green);">GHS <?= number_format($ad['amount'], 2) ?></span>
            </div>
        </div>

        <div style="font-size:0.85rem;color:var(--muted);margin-bottom:1.5rem;">
            🔒 Your payment is secured by <strong>Paystack</strong>. Pay with Mobile Money, Visa, Mastercard, or bank transfer.
        </div>

        <button onclick="payWithPaystack()" class="btn btn-gold btn-block" style="font-size:1.05rem;padding:1rem;">
            💳 Pay GHS <?= number_format($ad['amount'], 2) ?> with Paystack
        </button>
    </div>

    <p style="text-align:center;margin-top:1rem;font-size:0.9rem;">
        <a href="dashboard.php" style="color:var(--muted);">← Cancel and go back</a>
    </p>

<script>
function payWithPaystack() {
    var handler = PaystackPop.setup({
        key: '<?= PAYSTACK_PUBLIC_KEY ?>',
        email: '<?= $_SESSION['advertiser_email'] ?>',
        amount: <?= $ad['amount'] * 100 ?>,
        currency: 'GHS',
        ref: 'LC_<?= $ad_id ?>_' + Math.floor((Math.random() * 1000000000) + 1),
        metadata: {
            ad_id: <?= $ad_id ?>,
            ad_title: '<?= addslashes($ad['title']) ?>'
        },
        callback: function(response) {
            window.location.href = 'payment.php?ad_id=<?= $ad_id ?>&reference=' + response.reference;
        },
        onClose: function() {}
    });
    handler.openIframe();
}
</script>

<?php endif; ?>

</div>
</body>
</html>