<?php
// advertiser/upload.php
require_once '../config/db.php';
requireAdvertiserLogin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = clean($conn, $_POST['title'] ?? '');
    $description = clean($conn, $_POST['description'] ?? '');
    $plan        = clean($conn, $_POST['plan'] ?? '');

    $allowed_plans = ['daily', 'weekly', 'monthly'];

    if (!$title || !$plan || !in_array($plan, $allowed_plans)) {
        $error = 'Please fill in all required fields and select a valid plan.';
    } elseif (empty($_FILES['media_file']['name'])) {
        $error = 'Please upload an image or video file.';
    } else {
        $file      = $_FILES['media_file'];
        $ext       = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $img_exts  = ['jpg','jpeg','png','gif','webp'];
        $vid_exts  = ['mp4','mov','avi','webm'];

        if (!in_array($ext, array_merge($img_exts, $vid_exts))) {
            $error = 'Unsupported file type. Use JPG, PNG, GIF, WEBP, MP4, MOV, AVI, or WEBM.';
        } elseif ($file['size'] > MAX_FILE_SIZE) {
            $error = 'File is too large. Maximum size is 50MB.';
        } else {
            $media_type = in_array($ext, $img_exts) ? 'image' : 'video';
            $filename   = uniqid('ad_') . '_' . time() . '.' . $ext;
            $dest       = UPLOAD_PATH . $filename;

            if (!is_dir(UPLOAD_PATH)) mkdir(UPLOAD_PATH, 0755, true);

            if (move_uploaded_file($file['tmp_name'], $dest)) {
                $amount      = getPlanPrice($plan);
                $advertiser  = $_SESSION['advertiser_id'];

                $stmt = $conn->prepare("INSERT INTO ads (advertiser_id, title, description, media_type, media_file, plan, amount) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("isssssd", $advertiser, $title, $description, $media_type, $filename, $plan, $amount);

                if ($stmt->execute()) {
                    $ad_id = $stmt->insert_id;
                    header("Location: payment.php?ad_id=$ad_id");
                    exit;
                } else {
                    $error = 'Failed to save your ad. Please try again.';
                }
            } else {
                $error = 'Failed to upload file. Please try again.';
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
    <title>Upload Ad – LocalConnect Ghana</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .upload-zone {
            border: 2.5px dashed var(--border);
            border-radius: 10px;
            padding: 2.5rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
            background: #fafafa;
        }
        .upload-zone:hover, .upload-zone.dragover {
            border-color: var(--green);
            background: var(--light-green);
        }
        .upload-zone .icon { font-size: 2.5rem; margin-bottom: 0.5rem; }
        .upload-zone p { color: var(--muted); font-size: 0.9rem; }
        #preview-wrap { margin-top: 1rem; display: none; }
        #preview-wrap img, #preview-wrap video { max-width: 100%; max-height: 250px; border-radius: 8px; border: 1px solid var(--border); }
    </style>
</head>
<body>

<nav>
    <a href="../public/index.php" class="logo">LocalConnect <span>Ghana</span></a>
    <ul>
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="upload.php" class="active">+ New Ad</a></li>
        <li><a href="logout.php" style="color:#e77;">Logout</a></li>
    </ul>
</nav>

<div class="container" style="max-width:700px;padding-top:2rem;">
    <div class="page-header">
        <div>
            <h1>Upload New Advertisement</h1>
            <p>Fill in your ad details, upload your media, and choose a plan.</p>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <div class="card">
        <form method="POST" enctype="multipart/form-data">

            <div class="form-group">
                <label>Ad Title <span style="color:red">*</span></label>
                <input type="text" name="title" placeholder="e.g. 20% Off All Electronics This Weekend" maxlength="200" value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label>Description (optional)</label>
                <textarea name="description" rows="3" placeholder="Brief description of your ad or business..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
            </div>

            <!-- File Upload -->
            <div class="form-group">
                <label>Upload Image or Video <span style="color:red">*</span></label>
                <div class="upload-zone" id="upload-zone" onclick="document.getElementById('media_file').click()">
                    <div class="icon">📁</div>
                    <p><strong>Click to upload</strong> or drag and drop here</p>
                    <p>Images: JPG, PNG, GIF, WEBP &nbsp;|&nbsp; Videos: MP4, MOV, AVI, WEBM</p>
                    <p>Max size: 50MB &nbsp;|&nbsp; Videos play for up to 30 seconds</p>
                </div>
                <input type="file" name="media_file" id="media_file" accept="image/*,video/*" style="display:none" required>
                <div id="preview-wrap">
                    <img id="img-preview" style="display:none">
                    <video id="vid-preview" controls style="display:none"></video>
                    <p id="file-name" style="color:var(--green);font-weight:600;margin-top:0.5rem;"></p>
                </div>
            </div>

            <!-- Plan Selection -->
            <div class="form-group">
                <label>Choose Advertising Plan <span style="color:red">*</span></label>
                <div class="plan-grid">
                    <div class="plan-card <?= (($_POST['plan'] ?? '') === 'daily') ? 'selected' : '' ?>" onclick="selectPlan('daily')">
                        <div class="plan-name">Daily</div>
                        <div class="plan-price">GHS 10</div>
                        <div class="plan-duration">1 day on screen</div>
                    </div>
                    <div class="plan-card <?= (($_POST['plan'] ?? '') === 'weekly') ? 'selected' : '' ?>" onclick="selectPlan('weekly')">
                        <div class="plan-name">Weekly</div>
                        <div class="plan-price">GHS 50</div>
                        <div class="plan-duration">7 days on screen</div>
                    </div>
                    <div class="plan-card <?= (($_POST['plan'] ?? '') === 'monthly') ? 'selected' : '' ?>" onclick="selectPlan('monthly')">
                        <div class="plan-name">Monthly</div>
                        <div class="plan-price">GHS 150</div>
                        <div class="plan-duration">30 days on screen</div>
                    </div>
                </div>
                <input type="hidden" name="plan" id="plan-input" value="<?= htmlspecialchars($_POST['plan'] ?? '') ?>" required>
                <div id="plan-error" style="color:red;font-size:0.85rem;display:none;margin-top:0.5rem;">Please select a plan.</div>
            </div>

            <div style="background:var(--light-green);border-radius:8px;padding:1rem 1.2rem;margin-bottom:1.5rem;font-size:0.9rem;">
                ℹ️ <strong>What happens next:</strong> After uploading, you will be redirected to make payment. Your ad will appear on screens once payment is confirmed and the admin approves it.
            </div>

            <button type="submit" class="btn btn-primary btn-block" id="submit-btn">Continue to Payment →</button>
        </form>
    </div>
</div>

<script>
function selectPlan(plan) {
    document.querySelectorAll('.plan-card').forEach(c => c.classList.remove('selected'));
    event.currentTarget.classList.add('selected');
    document.getElementById('plan-input').value = plan;
    document.getElementById('plan-error').style.display = 'none';
}

document.getElementById('media_file').addEventListener('change', function() {
    const file = this.files[0];
    if (!file) return;

    const wrap = document.getElementById('preview-wrap');
    const img  = document.getElementById('img-preview');
    const vid  = document.getElementById('vid-preview');
    const name = document.getElementById('file-name');

    wrap.style.display = 'block';
    name.textContent = file.name + ' (' + (file.size / 1024 / 1024).toFixed(2) + ' MB)';

    if (file.type.startsWith('image/')) {
        img.src = URL.createObjectURL(file);
        img.style.display = 'block';
        vid.style.display = 'none';
    } else {
        vid.src = URL.createObjectURL(file);
        vid.style.display = 'block';
        img.style.display = 'none';
    }
});

// Drag and drop
const zone = document.getElementById('upload-zone');
zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('dragover'); });
zone.addEventListener('dragleave', () => zone.classList.remove('dragover'));
zone.addEventListener('drop', e => {
    e.preventDefault();
    zone.classList.remove('dragover');
    const input = document.getElementById('media_file');
    input.files = e.dataTransfer.files;
    input.dispatchEvent(new Event('change'));
});

document.querySelector('form').addEventListener('submit', function(e) {
    if (!document.getElementById('plan-input').value) {
        e.preventDefault();
        document.getElementById('plan-error').style.display = 'block';
    }
});
</script>
</body>
</html>