<?php
// public/index.php
require_once '../config/db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LocalConnect Ghana – Smart Digital Advertising</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<nav>
    <a href="index.php" class="logo">LocalConnect <span>Ghana</span></a>
    <ul>
        <li><a href="#features">Features</a></li>
        <li><a href="#pricing">Pricing</a></li>
        <li><a href="../advertiser/login.php">Advertiser Login</a></li>
        <li><a href="../advertiser/register.php" class="btn-nav">Get Started</a></li>
    </ul>
</nav>

<!-- HERO -->
<section class="hero">
    <h1>LocalConnect Ghana</h1>
    <p>A smart network of digital display boards in universities, markets, trotro stations, and shopping centers. Reach thousands of customers every day.</p>
    <a href="../advertiser/register.php" class="btn btn-gold" style="margin-right:1rem;">Start Advertising</a>
    <a href="../display/index.php" class="btn btn-outline" style="border-color:#fff;color:#fff;" target="_blank">View Display Board</a>
</section>

<!-- FEATURES -->
<section id="features" style="padding:4rem 2rem;background:#f4faf7;">
    <div class="container">
        <h2 style="text-align:center;color:var(--dark-green);margin-bottom:2rem;font-size:1.8rem;">Why LocalConnect Ghana?</h2>
        <div class="features-grid">
            <div class="feature-card">
                <div class="icon">📺</div>
                <h3>Digital Screens</h3>
                <p>Your ad displayed on screens in high-traffic locations across Takoradi and beyond.</p>
            </div>
            <div class="feature-card">
                <div class="icon">⚡</div>
                <h3>Instant Updates</h3>
                <p>Upload your ad today and it goes live as soon as it is approved — no printing, no waiting.</p>
            </div>
            <div class="feature-card">
                <div class="icon">🎯</div>
                <h3>Location Targeted</h3>
                <p>Choose where your ad appears — TTU campus, Market Circle, lorry stations, and more.</p>
            </div>
            <div class="feature-card">
                <div class="icon">💰</div>
                <h3>Affordable Plans</h3>
                <p>Starting from just GHS 10/day. Plans for every budget with no hidden fees.</p>
            </div>
            <div class="feature-card">
                <div class="icon">📱</div>
                <h3>Easy to Use</h3>
                <p>Upload your image or video, choose a plan, pay online, and you are done.</p>
            </div>
            <div class="feature-card">
                <div class="icon">🌍</div>
                <h3>Wide Reach</h3>
                <p>Reach both smartphone and non-smartphone users — everyone who passes the screen sees your ad.</p>
            </div>
        </div>
    </div>
</section>

<!-- PRICING -->
<section id="pricing" style="padding:4rem 2rem;background:#fff;">
    <div class="container">
        <h2 style="text-align:center;color:var(--dark-green);margin-bottom:0.5rem;font-size:1.8rem;">Simple Pricing</h2>
        <p style="text-align:center;color:var(--muted);margin-bottom:2.5rem;">No contracts. No hidden fees. Pay only for what you need.</p>
        <div class="plan-grid" style="max-width:650px;margin:0 auto;">
            <div class="plan-card">
                <div class="plan-name">Daily</div>
                <div class="plan-price">GHS 10</div>
                <div class="plan-duration">1 day visibility</div>
                <a href="../advertiser/register.php" class="btn btn-outline btn-sm" style="margin-top:1rem;">Get Started</a>
            </div>
            <div class="plan-card selected">
                <div class="plan-name">Weekly</div>
                <div class="plan-price">GHS 50</div>
                <div class="plan-duration">7 days visibility</div>
                <a href="../advertiser/register.php" class="btn btn-primary btn-sm" style="margin-top:1rem;">Most Popular</a>
            </div>
            <div class="plan-card">
                <div class="plan-name">Monthly</div>
                <div class="plan-price">GHS 150</div>
                <div class="plan-duration">30 days visibility</div>
                <a href="../advertiser/register.php" class="btn btn-outline btn-sm" style="margin-top:1rem;">Best Value</a>
            </div>
        </div>
    </div>
</section>

<!-- HOW IT WORKS -->
<section style="padding:4rem 2rem;background:#f4faf7;">
    <div class="container">
        <h2 style="text-align:center;color:var(--dark-green);margin-bottom:2.5rem;font-size:1.8rem;">How It Works</h2>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1.5rem;text-align:center;">
            <?php
            $steps = [
                ['1','Register','Create your free advertiser account in minutes'],
                ['2','Upload Ad','Upload your image or video advertisement'],
                ['3','Choose Plan','Select daily, weekly, or monthly display'],
                ['4','Pay Online','Secure payment via Paystack (GHS)'],
                ['5','Go Live','Your ad appears on screens after approval'],
            ];
            foreach ($steps as $s): ?>
            <div>
                <div style="width:56px;height:56px;background:var(--green);color:#fff;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.4rem;font-weight:700;margin:0 auto 1rem;"><?= $s[0] ?></div>
                <h3 style="color:var(--dark-green);margin-bottom:0.4rem;"><?= $s[1] ?></h3>
                <p style="color:var(--muted);font-size:0.88rem;"><?= $s[2] ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- CTA -->
<section style="background:var(--dark-green);padding:4rem 2rem;text-align:center;">
    <h2 style="color:var(--gold);font-size:2rem;margin-bottom:1rem;">Ready to grow your business?</h2>
    <p style="color:#ccc;margin-bottom:2rem;max-width:500px;margin-left:auto;margin-right:auto;">Join LocalConnect Ghana and reach thousands of customers in your community today.</p>
    <a href="../advertiser/register.php" class="btn btn-gold" style="font-size:1.05rem;padding:0.9rem 2.5rem;">Create Free Account</a>
</section>

<footer style="background:#111;color:#888;text-align:center;padding:1.5rem;font-size:0.85rem;">
    &copy; <?= date('Y') ?> LocalConnect Ghana &nbsp;|&nbsp; Takoradi Technical University &nbsp;|&nbsp;
    <a href="../admin/login.php" style="color:#555;">Admin</a>
</footer>

</body>
</html>