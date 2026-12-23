<?php
require_once 'config.php';
requireRole('admin');
$active_page = 'dashboard';

// Handle add user
$form_error = '';
$form_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    // ---- ADD USER ----
    if ($_POST['action'] === 'add_user') {
        $name  = clean($conn, $_POST['name'] ?? '');
        $email = clean($conn, $_POST['email'] ?? '');
        $role  = clean($conn, $_POST['role'] ?? '');
        $dept  = clean($conn, $_POST['department'] ?? '');
        $pass  = $_POST['password'] ?? '';

        if (!$name || !$email || !$role || !$pass) {
            $form_error = 'All required fields must be filled.';
        } elseif (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
            $form_error = 'Invalid email address.';
        } elseif (strlen($pass) < 6) {
            $form_error = 'Password must be at least 6 characters.';
        } else {
            // Check duplicate email
            $chk = mysqli_query($conn, "SELECT id FROM users WHERE email='$email' LIMIT 1");
            if (mysqli_num_rows($chk) > 0) {
                $form_error = 'Email already exists.';
            } else {
                $hashed = password_hash($pass, PASSWORD_BCRYPT);
                $safe_hash = mysqli_real_escape_string($conn, $hashed);
                mysqli_query($conn, "INSERT INTO users (name,email,password,role,department) VALUES ('$name','$email','$safe_hash','$role','$dept')");
                $form_success = "User '{$name}' added successfully!";
            }
        }
    }

    // ---- DELETE USER ----
    if ($_POST['action'] === 'delete_user') {
        $del_id = (int)($_POST['del_id'] ?? 0);
        if ($del_id && $del_id !== (int)$_SESSION['user_id']) {
            mysqli_query($conn, "DELETE FROM users WHERE id=$del_id");
            $form_success = 'User deleted.';
        }
    }

    // ---- CHANGE ROLE ----
    if ($_POST['action'] === 'change_role') {
        $rid  = (int)($_POST['role_uid'] ?? 0);
        $newrole = clean($conn, $_POST['new_role'] ?? '');
        if ($rid && in_array($newrole, ['admin','faculty','student','recruiter'])) {
            mysqli_query($conn, "UPDATE users SET role='$newrole' WHERE id=$rid");
            $form_success = 'Role updated.';
        }
    }
}

// Stats
$total_users    = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM users"))['c'];
$total_students = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM users WHERE role='student'"))['c'];
$total_faculty  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM users WHERE role='faculty'"))['c'];
$total_ach      = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM achievements"))['c'];
$pending_ach    = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM achievements WHERE status='Pending'"))['c'];
$approved_ach   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM achievements WHERE status='Approved'"))['c'];

// All users
$users = mysqli_fetch_all(mysqli_query($conn,"SELECT * FROM users ORDER BY role,name"), MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Dashboard — AchieveTrack</title>
<?php require_once 'navbar.php'; ?>
<style>
.modal-bg{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.7);z-index:2000;align-items:center;justify-content:center}
.modal-bg.open{display:flex}
.modal-box{background:var(--bg2);border:1px solid var(--border);border-radius:18px;padding:32px;width:100%;max-width:480px;max-height:90vh;overflow-y:auto}
.modal-box h4{font-size:1.1rem;font-weight:700;margin-bottom:20px}
</style>
</head>
<body>
<div class="page-wrap">

  <!-- Header -->
  <div class="page-header d-flex justify-content-between align-items-start">
    <div>
      <h1 class="page-title">Admin Dashboard 🛡️</h1>
      <p class="page-sub">Full system control — users, achievements, roles</p>
    </div>
    <button class="btn-x btn-primary-x" onclick="document.getElementById('addModal').classList.add('open')">
      <i class="bi bi-person-plus-fill"></i> Add User
    </button>
  </div>

  <!-- Alerts -->
  <?php if ($form_success): ?>
    <div class="alert-x alert-success-x"><i class="bi bi-check-circle-fill"></i><?= htmlspecialchars($form_success) ?></div>
  <?php endif; ?>
  <?php if ($form_error): ?>
    <div class="alert-x alert-danger-x"><i class="bi bi-exclamation-circle-fill"></i><?= htmlspecialchars($form_error) ?></div>
  <?php endif; ?>

  <!-- Stats Grid -->
  <div class="row g-3 mb-4">
    <?php
    $stats = [
      ['👥','Total Users',    $total_users,    'text-info'],
      ['🎓','Students',       $total_students, 'text-primary'],
      ['👩‍🏫','Faculty',      $total_faculty,  'text-success'],
      ['📊','Achievements',   $total_ach,      'text-warning'],
      ['⏳','Pending',        $pending_ach,    'text-warning'],
      ['✅','Approved',       $approved_ach,   'text-success'],
    ];
    foreach ($stats as [$icon,$label,$val,$cls]):
    ?>
    <div class="col-6 col-md-4 col-lg-2">
      <div class="stat-tile text-center">
        <span class="stat-icon"><?= $icon ?></span>
        <div class="stat-num <?= $cls ?>"><?= $val ?></div>
        <div class="stat-lbl"><?= $label ?></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Quick links -->
  <div class="row g-3 mb-4">
    <div class="col-sm-4">
      <a href="verify.php" class="panel d-flex align-items-center gap-3 text-decoration-none" style="transition:transform 0.2s" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform=''">
        <span style="font-size:1.8rem">🔍</span>
        <div>
          <div style="font-weight:700">Verify Achievements</div>
          <div style="font-size:0.8rem;color:var(--muted)"><?= $pending_ach ?> pending</div>
        </div>
      </a>
    </div>
    <div class="col-sm-4">
      <a href="leaderboard.php" class="panel d-flex align-items-center gap-3 text-decoration-none" style="transition:transform 0.2s" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform=''">
        <span style="font-size:1.8rem">🏆</span>
        <div>
          <div style="font-weight:700">Leaderboard</div>
          <div style="font-size:0.8rem;color:var(--muted)">Student rankings</div>
        </div>
      </a>
    </div>
    <div class="col-sm-4">
      <a href="admin_users.php" class="panel d-flex align-items-center gap-3 text-decoration-none" style="transition:transform 0.2s" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform=''">
        <span style="font-size:1.8rem">⚙️</span>
        <div>
          <div style="font-weight:700">Manage Users</div>
          <div style="font-size:0.8rem;color:var(--muted)">Full CRUD panel</div>
        </div>
      </a>
    </div>
  </div>

  <!-- Users Table -->
  <div class="panel">
    <div class="section-hdr">
      <h5>👥 All Users</h5>
      <a href="admin_users.php" style="font-size:0.85rem;color:var(--primary)">Manage All →</a>
    </div>
    <div class="tbl-wrap">
      <table class="data-tbl">
        <thead><tr>
          <th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Department</th><th>Actions</th>
        </tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
          <td style="color:var(--muted);font-family:'DM Mono',monospace;font-size:0.78rem"><?= $u['id'] ?></td>
          <td style="font-weight:600"><?= htmlspecialchars($u['name']) ?></td>
          <td style="color:var(--muted);font-size:0.83rem"><?= htmlspecialchars($u['email']) ?></td>
          <td><?= roleBadge($u['role']) ?></td>
          <td style="color:var(--muted);font-size:0.83rem"><?= htmlspecialchars($u['department'] ?? '—') ?></td>
          <td>
            <!-- Change role -->
            <form method="POST" style="display:inline-flex;gap:5px;align-items:center">
              <input type="hidden" name="action"   value="change_role">
              <input type="hidden" name="role_uid" value="<?= $u['id'] ?>">
              <select name="new_role" class="form-ctrl" style="padding:5px 8px;font-size:0.75rem;width:auto">
                <?php foreach(['admin','faculty','student','recruiter'] as $r): ?>
                  <option value="<?=$r?>" <?=$u['role']===$r?'selected':''?>><?= ucfirst($r) ?></option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="btn-x btn-outline-x" style="padding:5px 10px;font-size:0.75rem">Set</button>
            </form>
            <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
            <form method="POST" style="display:inline">
              <input type="hidden" name="action" value="delete_user">
              <input type="hidden" name="del_id" value="<?= $u['id'] ?>">
              <button type="submit" class="btn-x btn-danger-x" style="padding:5px 10px;font-size:0.75rem"
                      onclick="return confirm('Delete user <?= htmlspecialchars($u['name']) ?>?')">
                <i class="bi bi-trash"></i>
              </button>
            </form>
            <?php else: ?>
              <span style="color:var(--muted);font-size:0.75rem">(you)</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Add User Modal -->
<div class="modal-bg" id="addModal" onclick="if(event.target===this)this.classList.remove('open')">
  <div class="modal-box">
    <h4><i class="bi bi-person-plus me-2"></i>Add New User</h4>
    <?php if ($form_error): ?>
      <div class="alert-x alert-danger-x mb-3"><i class="bi bi-exclamation-circle"></i><?= htmlspecialchars($form_error) ?></div>
    <?php endif; ?>
    <form method="POST">
      <input type="hidden" name="action" value="add_user">
      <div class="mb-3">
        <label class="form-label-x">Full Name *</label>
        <input type="text" name="name" class="form-ctrl" placeholder="John Doe" required>
      </div>
      <div class="mb-3">
        <label class="form-label-x">Email *</label>
        <input type="email" name="email" class="form-ctrl" placeholder="user@college.edu" required>
      </div>
      <div class="row g-3 mb-3">
        <div class="col-6">
          <label class="form-label-x">Role *</label>
          <select name="role" class="form-ctrl" required>
            <option value="">— Select —</option>
            <?php foreach(['admin','faculty','student','recruiter'] as $r): ?>
              <option value="<?=$r?>"><?= ucfirst($r) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-6">
          <label class="form-label-x">Department</label>
          <input type="text" name="department" class="form-ctrl" placeholder="CS / IT ...">
        </div>
      </div>
      <div class="mb-4">
        <label class="form-label-x">Password *</label>
        <input type="password" name="password" class="form-ctrl" placeholder="Min 6 chars" required>
      </div>
      <div class="d-flex gap-3">
        <button type="submit" class="btn-x btn-primary-x">
          <i class="bi bi-person-check"></i> Create User
        </button>
        <button type="button" class="btn-x btn-outline-x" onclick="document.getElementById('addModal').classList.remove('open')">Cancel</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body></html>