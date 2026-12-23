<?php
require_once 'config.php';

// Already logged in?
if (isset($_SESSION['user_id'])) {
    redirect('dashboard_' . $_SESSION['role'] . '.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!$email || !$password) {
        $error = 'Please fill in both fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } else {
        $safe = mysqli_real_escape_string($conn, $email);
        $res  = mysqli_query($conn, "SELECT * FROM users WHERE email='$safe' LIMIT 1");
        $user = mysqli_fetch_assoc($res);

        // password_verify works with bcrypt hashes in DB
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name']    = $user['name'];
            $_SESSION['email']   = $user['email'];
            $_SESSION['role']    = $user['role'];
            redirect('dashboard_' . $user['role'] . '.php');
        } else {
            $error = 'Invalid email or password. See demo credentials below.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>AchieveTrack — Login</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--bg:#060B18;--bg2:#0D1525;--bg3:#152035;--border:rgba(255,255,255,0.07);--text:#E4EAF4;--muted:#7A8BA8;--primary:#3B82F6;--accent:#F59E0B}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Plus Jakarta Sans',sans-serif;background:var(--bg);min-height:100vh;display:flex;align-items:center;justify-content:center;
background-image:radial-gradient(ellipse at 15% 50%,rgba(59,130,246,0.12) 0%,transparent 50%),radial-gradient(ellipse at 85% 20%,rgba(245,158,11,0.08) 0%,transparent 40%)}
.login-wrap{width:100%;max-width:480px;padding:20px}
.brand{text-align:center;margin-bottom:32px}
.brand-logo{width:60px;height:60px;background:linear-gradient(135deg,var(--primary),var(--accent));border-radius:16px;display:flex;align-items:center;justify-content:center;margin:0 auto 14px;font-size:26px;box-shadow:0 8px 28px rgba(59,130,246,0.35)}
.brand h1{font-size:1.6rem;font-weight:800;color:var(--text);letter-spacing:-0.03em}
.brand p{color:var(--muted);font-size:0.875rem;margin-top:5px}
.card-login{background:var(--bg2);border:1px solid var(--border);border-radius:18px;padding:36px;box-shadow:0 24px 60px rgba(0,0,0,0.45)}
.lbl{color:var(--muted);font-size:0.73rem;text-transform:uppercase;letter-spacing:0.05em;font-weight:600;display:block;margin-bottom:6px}
.inp{background:rgba(255,255,255,0.04)!important;border:1px solid rgba(255,255,255,0.1)!important;color:var(--text)!important;border-radius:10px;padding:12px 14px 12px 40px;font-size:0.9rem;width:100%;transition:border-color 0.2s;font-family:inherit}
.inp:focus{border-color:var(--primary)!important;box-shadow:0 0 0 3px rgba(59,130,246,0.15)!important;outline:none;background:rgba(255,255,255,0.06)!important}
.inp-wrap{position:relative}
.inp-wrap i{position:absolute;left:13px;top:50%;transform:translateY(-50%);color:var(--muted);pointer-events:none}
.btn-login{width:100%;background:linear-gradient(135deg,var(--primary),#6366F1);border:none;color:white;padding:13px;border-radius:10px;font-weight:700;font-size:0.95rem;cursor:pointer;transition:all 0.2s;font-family:inherit;letter-spacing:0.01em}
.btn-login:hover{box-shadow:0 8px 24px rgba(59,130,246,0.45);transform:translateY(-1px)}
.err-box{background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.3);color:#FCA5A5;border-radius:10px;padding:12px 16px;font-size:0.85rem;margin-bottom:20px;display:flex;align-items:center;gap:8px}
.demo-wrap{background:rgba(59,130,246,0.07);border:1px solid rgba(59,130,246,0.2);border-radius:12px;padding:16px;margin-top:24px}
.demo-wrap h6{color:var(--primary);font-size:0.72rem;text-transform:uppercase;letter-spacing:0.08em;margin-bottom:12px}
.demo-row{display:flex;align-items:center;gap:10px;padding:7px 0;border-bottom:1px solid rgba(255,255,255,0.04);cursor:pointer;transition:opacity 0.15s}
.demo-row:last-child{border-bottom:none}
.demo-row:hover{opacity:0.75}
.role-pill{font-size:0.68rem;padding:2px 9px;border-radius:20px;font-weight:700;flex-shrink:0}
.demo-email{color:var(--muted);font-size:0.8rem;font-family:monospace}
.demo-pass{color:var(--muted);font-size:0.75rem;margin-left:auto;font-family:monospace}
.divider{display:flex;align-items:center;gap:12px;margin:20px 0;color:var(--muted);font-size:0.78rem}
.divider::before,.divider::after{content:'';flex:1;height:1px;background:var(--border)}
</style>
</head>
<body>
<div class="login-wrap">
  <div class="brand">
    <div class="brand-logo">🎓</div>
    <h1>AchieveTrack</h1>
    <p>Student Achievement Management Platform</p>
  </div>

  <div class="card-login">
    <?php if ($error): ?>
      <div class="err-box"><i class="bi bi-exclamation-circle-fill"></i><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if (isset($_GET['error'])): ?>
      <div class="err-box"><i class="bi bi-lock-fill"></i><?= htmlspecialchars($_GET['error']) ?></div>
    <?php endif; ?>
    <?php if (isset($_GET['msg'])): ?>
      <div style="background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.3);color:#6EE7B7;border-radius:10px;padding:12px 16px;font-size:0.85rem;margin-bottom:20px;display:flex;align-items:center;gap:8px">
        <i class="bi bi-check-circle-fill"></i><?= htmlspecialchars($_GET['msg']) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="mb-4">
        <label class="lbl">Email Address</label>
        <div class="inp-wrap">
          <i class="bi bi-envelope"></i>
          <input type="email" name="email" class="inp" id="emailInput" placeholder="your@email.edu"
                 value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autocomplete="email">
        </div>
      </div>
      <div class="mb-5">
        <label class="lbl">Password</label>
        <div class="inp-wrap">
          <i class="bi bi-lock"></i>
          <input type="password" name="password" class="inp" id="passInput"
                 placeholder="Enter password" required autocomplete="current-password">
        </div>
      </div>
      <button type="submit" class="btn-login">
        <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
      </button>
    </form>

    <div class="divider">Demo Accounts</div>

    <div class="demo-wrap">
      <h6>⚡ Click any row to auto-fill</h6>
      <div class="demo-row" onclick="fill('admin@college.edu')">
        <span class="role-pill bg-danger text-white">Admin</span>
        <span class="demo-email">admin@college.edu</span>
        <span class="demo-pass">Password@123</span>
      </div>
      <div class="demo-row" onclick="fill('meena@college.edu')">
        <span class="role-pill bg-success text-white">Faculty</span>
        <span class="demo-email">meena@college.edu</span>
        <span class="demo-pass">Password@123</span>
      </div>
      <div class="demo-row" onclick="fill('arjun@student.edu')">
        <span class="role-pill bg-primary text-white">Student</span>
        <span class="demo-email">arjun@student.edu</span>
        <span class="demo-pass">Password@123</span>
      </div>
      <div class="demo-row" onclick="fill('priya@student.edu')">
        <span class="role-pill bg-primary text-white">Student</span>
        <span class="demo-email">priya@student.edu</span>
        <span class="demo-pass">Password@123</span>
      </div>
      <div class="demo-row" onclick="fill('hr@techcorp.com')">
        <span class="role-pill bg-warning text-dark">Recruiter</span>
        <span class="demo-email">hr@techcorp.com</span>
        <span class="demo-pass">Password@123</span>
      </div>
    </div>
  </div>
</div>
<script>
function fill(email) {
  document.getElementById('emailInput').value = email;
  document.getElementById('passInput').value  = 'Password@123';
}
</script>
</body>
</html>