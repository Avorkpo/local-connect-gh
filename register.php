<?php
// advertiser/register.php
require_once '../config/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $business_name = clean($conn, $_POST['business_name'] ?? '');
    $contact_name  = clean($conn, $_POST['contact_name'] ?? '');
    $email         = clean($conn, $_POST['email'] ?? '');
    $phone         = clean($conn, $_POST['phone'] ?? '');
    $password      = $_POST['password'] ?? '';
    $confirm       = $_POST['confirm_password'] ?? '';

    if (!$business_name || !$contact_name || !$email || !$phone || !$password) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        // Check if email exists
        $check = $conn->query("SELECT id FROM advertisers WHERE email = '$email'");
        if ($check->num_rows > 0) {
            $error = 'An account with this email already exists.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO advertisers (business_name, contact_name, email, phone, password) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $business_name, $contact_name, $email, $phone, $hashed);

            if ($stmt->execute()) {
                $_SESSION['advertiser_id']      = $stmt->insert_id;
                $_SESSION['advertiser_name']    = $business_name;
                $_SESSION['advertiser_email']   = $email;
                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register – LocalConnect Ghana</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth-page">

<div class="auth-box">
    <div class="auth-logo">
        <h1>LocalConnect Ghana</h1>
        <p>Create your advertiser account</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Business Name</label>
            <input type="text" name="business_name" placeholder="e.g. Kofi's Electronics" value="<?= htmlspecialchars($_POST['business_name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label>Contact Person Name</label>
            <input type="text" name="contact_name" placeholder="Your full name" value="<?= htmlspecialchars($_POST['contact_name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" placeholder="you@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label>Phone Number</label>
            <input type="tel" name="phone" placeholder="0244 000 000" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" placeholder="Minimum 6 characters" required>
        </div>
        <div class="form-group">
            <label>Confirm Password</label>
            <input type="password" name="confirm_password" placeholder="Repeat your password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Create Account</button>
    </form>

    <p style="text-align:center;margin-top:1.2rem;font-size:0.9rem;color:var(--muted);">
        Already have an account? <a href="login.php" style="color:var(--green);font-weight:600;">Log In</a>
    </p>
    <p style="text-align:center;margin-top:0.5rem;font-size:0.85rem;">
        <a href="../public/index.php" style="color:var(--muted);">← Back to Home</a>
    </p>
</div>

</body>
</html>