<?php
require_once 'config.php';
requireRole('admin');
$active_page = 'users';

$msg = ''; $err = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id && $id !== (int)$_SESSION['user_id']) {
            mysqli_query($conn, "DELETE FROM users WHERE id=$id");
            $msg = 'User deleted.';
        }
    }

    if ($action === 'update') {
        $id   = (int)($_POST['id'] ?? 0);
        $name = clean($conn, $_POST['name'] ?? '');
        $role = clean($conn, $_POST['role'] ?? '');
        $dept = clean($conn, $_POST['department'] ?? '');
        if ($id && $name && $role) {
            mysqli_query($conn, "UPDATE users SET name='$name',role='$role',department='$dept' WHERE id=$id");
            $msg = 'User updated.';
        }
    }

    if ($action === 'reset_pass') {
        $id   = (int)($_POST['id'] ?? 0);
        $pass = $_POST['new_pass'] ?? '';
        if ($id && strlen($pass) >= 6) {
            $hashed = password_hash($pass, PASSWORD_BCRYPT);
            $safe   = mysqli_real_escape_string($conn, $hashed);
            mysqli_query($conn, "UPDATE users SET password='$safe' WHERE id=$id");
            $msg = 'Password reset successfully.';
        } else {
            $err = 'Password must be at least 6 characters.';
        }
    }
}

// Search
$search = clean($conn, $_GET['search'] ?? '');
$filter_role = clean($conn, $_GET['role'] ?? '');
$where = '1=1';
if ($search) $where .= " AND (name LIKE '%$search%' OR email LIKE '%$search%')";
if ($filter_role) $where .= " AND role='$filter_role'";

$users = mysqli_fetch_all(mysqli_query($conn,"SELECT * FROM users WHERE $where ORDER BY role,name"), MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Manage Users — AchieveTrack</title>
<?php require_once 'navbar.php'; ?>
<style>
.edit-row{display:none;background:var(--bg3)!important}
.edit-row.open{display:table-row}
.edit-row td{padding:16px!important;border-radius:0!important}
</style>
</head>
<body>
<div class="page-wrap">
  <div class="page-header d-flex justify-content-between align-items-start">
    <div>
      <h1 class="page-title">User Management ⚙️</h1>
      <p class="page-sub">Add, edit, delete, and manage all system users</p>
    </div>
    <a href="dashboard_admin.php" class="btn-x btn-outline-x"><i class="bi bi-arrow-left"></i> Back</a>
  </div>

  <?php if ($msg): ?>
    <div class="alert-x alert-success-x"><i class="bi bi-check-circle-fill"></i><?= htmlspecialchars($msg) ?></div>
  <?php endif; ?>
  <?php if ($err): ?>
    <div class="alert-x alert-danger-x"><i class="bi bi-exclamation-circle-fill"></i><?= htmlspecialchars($err) ?></div>
  <?php endif; ?>

  <!-- Search/Filter -->
  <div class="panel mb-4">
    <form method="GET" class="row g-3 align-items-end">
      <div class="col-sm-5">
        <label class="form-label-x">Search</label>
        <input type="text" name="search" class="form-ctrl" placeholder="Name or email..."
               value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
      </div>
      <div class="col-sm-4">
        <label class="form-label-x">Filter by Role</label>
        <select name="role" class="form-ctrl" onchange="this.form.submit()">
          <option value="">All Roles</option>
          <?php foreach(['admin','faculty','student','recruiter'] as $r): ?>
            <option value="<?=$r?>" <?=($_GET['role']??'')===$r?'selected':''?>><?= ucfirst($r) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-3 d-flex gap-2">
        <button type="submit" class="btn-x btn-primary-x flex-fill">Search</button>
        <a href="admin_users.php" class="btn-x btn-outline-x">Reset</a>
      </div>
    </form>
  </div>

  <div class="panel">
    <div class="section-hdr">
      <h5>👥 <?= count($users) ?> User<?= count($users)!==1?'s':'' ?></h5>
    </div>
    <div class="tbl-wrap">
      <table class="data-tbl" id="userTable">
        <thead><tr>
          <th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Department</th><th>Joined</th><th>Actions</th>
        </tr></thead>
        <tbody>
        <?php foreach ($users as $u): $uid2 = $u['id']; ?>
        <!-- Main row -->
        <tr>
          <td style="color:var(--muted);font-family:'DM Mono',monospace;font-size:0.78rem"><?= $uid2 ?></td>
          <td style="font-weight:600"><?= htmlspecialchars($u['name']) ?></td>
          <td style="color:var(--muted);font-size:0.83rem"><?= htmlspecialchars($u['email']) ?></td>
          <td><?= roleBadge($u['role']) ?></td>
          <td style="color:var(--muted);font-size:0.83rem"><?= htmlspecialchars($u['department'] ?? '—') ?></td>
          <td style="color:var(--muted);font-size:0.8rem"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
          <td>
            <button onclick="toggleEdit(<?= $uid2 ?>)" class="btn-x btn-outline-x" style="padding:5px 10px;font-size:0.75rem">
              <i class="bi bi-pencil"></i> Edit
            </button>
            <?php if ($uid2 !== (int)$_SESSION['user_id']): ?>
            <form method="POST" style="display:inline">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= $uid2 ?>">
              <button type="submit" class="btn-x btn-danger-x" style="padding:5px 10px;font-size:0.75rem"
                      onclick="return confirm('Delete <?= htmlspecialchars($u['name']) ?>?')">
                <i class="bi bi-trash"></i>
              </button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
        <!-- Inline edit row -->
        <tr class="edit-row" id="edit-<?= $uid2 ?>">
          <td colspan="7">
            <div class="row g-3">
              <!-- Update form -->
              <div class="col-lg-7">
                <form method="POST" class="row g-2">
                  <input type="hidden" name="action" value="update">
                  <input type="hidden" name="id"     value="<?= $uid2 ?>">
                  <div class="col-sm-4">
                    <label class="form-label-x">Name</label>
                    <input type="text" name="name" class="form-ctrl" value="<?= htmlspecialchars($u['name']) ?>" required>
                  </div>
                  <div class="col-sm-4">
                    <label class="form-label-x">Role</label>
                    <select name="role" class="form-ctrl">
                      <?php foreach(['admin','faculty','student','recruiter'] as $r): ?>
                        <option value="<?=$r?>" <?=$u['role']===$r?'selected':''?>><?= ucfirst($r) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-sm-4">
                    <label class="form-label-x">Department</label>
                    <input type="text" name="department" class="form-ctrl" value="<?= htmlspecialchars($u['department'] ?? '') ?>">
                  </div>
                  <div class="col-12">
                    <button type="submit" class="btn-x btn-success-x" style="font-size:0.8rem;padding:7px 14px">
                      <i class="bi bi-check2"></i> Save Changes
                    </button>
                  </div>
                </form>
              </div>
              <!-- Reset password form -->
              <div class="col-lg-5">
                <form method="POST" class="row g-2">
                  <input type="hidden" name="action" value="reset_pass">
                  <input type="hidden" name="id"     value="<?= $uid2 ?>">
                  <div class="col-8">
                    <label class="form-label-x">New Password</label>
                    <input type="password" name="new_pass" class="form-ctrl" placeholder="Min 6 chars" required>
                  </div>
                  <div class="col-4 d-flex align-items-end">
                    <button type="submit" class="btn-x btn-outline-x w-100" style="font-size:0.8rem;padding:11px 10px"
                            onclick="return confirm('Reset password?')">
                      <i class="bi bi-key"></i> Reset
                    </button>
                  </div>
                </form>
              </div>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleEdit(id) {
  const row = document.getElementById('edit-' + id);
  row.classList.toggle('open');
}
</script>
</body></html>