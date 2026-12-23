<?php
require_once 'config.php';
requireRole('student');
$active_page = 'add';
$sid = (int)$_SESSION['user_id'];

// Load for editing
$editing = false;
$data = ['id'=>0,'title'=>'','type'=>'','date'=>'','description'=>'','proof_file'=>''];

if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $r = mysqli_query($conn, "SELECT * FROM achievements WHERE id=$eid AND student_id=$sid AND status='Pending' LIMIT 1");
    if ($row = mysqli_fetch_assoc($r)) {
        $editing = true;
        $data = $row;
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = clean($conn, $_POST['title'] ?? '');
    $type  = clean($conn, $_POST['type']  ?? '');
    $date  = clean($conn, $_POST['date']  ?? '');
    $desc  = clean($conn, $_POST['description'] ?? '');
    $eid   = (int)($_POST['edit_id'] ?? 0);

    if (!$title || !$type || !$date) {
        $error = 'Title, Type, and Date are required.';
    } else {
        // Handle file upload
        $upload = handleFileUpload('proof_file');
        if (!$upload['ok']) {
            $error = $upload['error'];
        } else {
            $filename = $upload['filename']; // null if no file

            if ($eid > 0) {
                // Keep old file if no new one uploaded
                if (!$filename) {
                    $old = mysqli_fetch_assoc(mysqli_query($conn,"SELECT proof_file FROM achievements WHERE id=$eid"))['proof_file'] ?? '';
                    $filename = $old;
                }
                $safe_file = mysqli_real_escape_string($conn, $filename ?? '');
                mysqli_query($conn, "UPDATE achievements SET title='$title',type='$type',date='$date',description='$desc',proof_file='$safe_file' WHERE id=$eid AND student_id=$sid");
                redirect('dashboard_student.php?msg=updated');
            } else {
                $safe_file = mysqli_real_escape_string($conn, $filename ?? '');
                mysqli_query($conn, "INSERT INTO achievements (student_id,title,type,date,description,proof_file,status) VALUES ($sid,'$title','$type','$date','$desc','$safe_file','Pending')");
                redirect('dashboard_student.php?msg=added');
            }
        }
    }
}

$types = ['Project','Internship','Hackathon','Certification','Research','Other'];
$score_map = ['Project'=>10,'Internship'=>20,'Hackathon'=>15,'Certification'=>5,'Research'=>12,'Other'=>3];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $editing?'Edit':'Add' ?> Achievement — AchieveTrack</title>
<?php require_once 'navbar.php'; ?>
</head>
<body>
<div class="page-wrap" style="max-width:720px">

  <div class="d-flex align-items-center gap-3 mb-4">
    <a href="dashboard_student.php" class="btn-x btn-outline-x" style="padding:8px 12px"><i class="bi bi-arrow-left"></i></a>
    <div>
      <h1 class="page-title"><?= $editing?'Edit':'Add' ?> Achievement</h1>
      <p class="page-sub">All submissions go through faculty verification</p>
    </div>
  </div>

  <!-- Score guide strip -->
  <div class="panel mb-4" style="background:rgba(59,130,246,0.07);border-color:rgba(59,130,246,0.2)">
    <p style="font-size:0.72rem;color:var(--muted);text-transform:uppercase;letter-spacing:0.06em;margin-bottom:10px">Achievement Score Reference</p>
    <div class="d-flex flex-wrap gap-2">
      <?php foreach ($score_map as $t=>$pts): ?>
        <span><?= typeBadge($t) ?> <span class="score-pill ms-1"><?=$pts?> pts</span></span>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="panel">
    <?php if ($error): ?>
      <div class="alert-x alert-danger-x"><i class="bi bi-exclamation-circle-fill"></i><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" action="">
      <?php if ($editing): ?><input type="hidden" name="edit_id" value="<?= $data['id'] ?>"><?php endif; ?>

      <div class="mb-4">
        <label class="form-label-x">Achievement Title *</label>
        <input type="text" name="title" class="form-ctrl"
               placeholder="e.g., Built an E-Commerce Platform with React"
               value="<?= htmlspecialchars($data['title']) ?>" required maxlength="200">
      </div>

      <div class="row g-3 mb-4">
        <div class="col-sm-6">
          <label class="form-label-x">Type *</label>
          <select name="type" class="form-ctrl" required id="typeSelect" onchange="updateScore()">
            <option value="">— Select Type —</option>
            <?php foreach ($types as $t): ?>
              <option value="<?=$t?>" <?=$data['type']===$t?'selected':''?>><?=$t?></option>
            <?php endforeach; ?>
          </select>
          <div id="scorePreview" style="margin-top:6px;font-size:0.8rem;color:var(--accent);display:none">
            🏅 This earns <strong id="scoreVal"></strong> points
          </div>
        </div>
        <div class="col-sm-6">
          <label class="form-label-x">Date *</label>
          <input type="date" name="date" class="form-ctrl"
                 value="<?= htmlspecialchars($data['date']) ?>"
                 max="<?= date('Y-m-d') ?>" required>
        </div>
      </div>

      <div class="mb-4">
        <label class="form-label-x">Description</label>
        <textarea name="description" class="form-ctrl" rows="3"
                  placeholder="Brief description of what you accomplished..."><?= htmlspecialchars($data['description']) ?></textarea>
      </div>

      <div class="mb-4">
        <label class="form-label-x">Proof / Certificate File
          <span style="text-transform:none;font-weight:400;color:var(--muted)">(PDF, JPG, PNG, DOC — max 5MB)</span>
        </label>
        <input type="file" name="proof_file" class="form-ctrl" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
               style="padding:10px 14px">
        <?php if ($editing && $data['proof_file']): ?>
          <div style="margin-top:6px;font-size:0.8rem;color:var(--muted)">
            Current: <a href="uploads/<?= htmlspecialchars($data['proof_file']) ?>" target="_blank" style="color:var(--primary)"><?= htmlspecialchars($data['proof_file']) ?></a>
            (leave blank to keep)
          </div>
        <?php endif; ?>
      </div>

      <div class="d-flex gap-3">
        <button type="submit" class="btn-x btn-primary-x">
          <i class="bi bi-<?= $editing?'check2-circle':'send' ?>"></i>
          <?= $editing?'Update Achievement':'Submit for Verification' ?>
        </button>
        <a href="dashboard_student.php" class="btn-x btn-outline-x">Cancel</a>
      </div>
    </form>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const scores = <?= json_encode($score_map) ?>;
function updateScore() {
  const t = document.getElementById('typeSelect').value;
  const preview = document.getElementById('scorePreview');
  const val = document.getElementById('scoreVal');
  if (t && scores[t] !== undefined) {
    preview.style.display = 'block';
    val.textContent = scores[t];
  } else {
    preview.style.display = 'none';
  }
}
// Run on load for edit mode
updateScore();
</script>
</body></html>