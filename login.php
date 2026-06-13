<?php
// advertiser/login.php
require_once '../config/db.php';

if (isset($_SESSION['advertiser_id'])) {
    header('Location: dashboard.php'); exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = clean($conn, $_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $error = 'Please enter your email and password.';
    } else {
        $stmt = $conn->prepare("SELECT id, business_name, email, password FROM advertisers WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['advertiser_id']    = $user['id'];
                $_SESSION['advertiser_name']  = $user['business_name'];
                $_SESSION['advertiser_email'] = $user['email'];
                header('Location: dashboard.php'); exit;
            } else {
                $error = 'Incorrect password.';
            }
        } else {
            $error = 'No account found with that email.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login – LocalConnect Ghana</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth-page">

<div class="auth-box">
    <div class="auth-logo">
        <h1>LocalConnect Ghana</h1>
        <p>Advertiser Portal</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" placeholder="you@example.com" required>
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" placeholder="Your password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Log In</button>
    </form>

    <p style="text-align:center;margin-top:1.2rem;font-size:0.9rem;color:var(--muted);">
        No account yet? <a href="register.php" style="color:var(--green);font-weight:600;">Register here</a>
    </p>
    <p style="text-align:center;margin-top:0.5rem;font-size:0.85rem;">
        <a href="../public/index.php" style="color:var(--muted);">← Back to Home</a>
    </p>
</div>

</body>
</html>