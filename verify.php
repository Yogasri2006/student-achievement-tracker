<?php
require_once 'config.php';
requireRole(['faculty','admin']);
$active_page = 'verify';
$fid = (int)$_SESSION['user_id'];

// Quick approve/reject via GET
if (isset($_GET['approve']) && is_numeric($_GET['approve'])) {
    $id = (int)$_GET['approve'];
    mysqli_query($conn,"UPDATE achievements SET status='Approved',verified_by=$fid,remarks='Verified' WHERE id=$id");
    redirect('verify.php?msg=approved');
}
if (isset($_GET['reject']) && is_numeric($_GET['reject'])) {
    $id = (int)$_GET['reject'];
    mysqli_query($conn,"UPDATE achievements SET status='Rejected',verified_by=$fid,remarks='Rejected by faculty' WHERE id=$id");
    redirect('verify.php?msg=rejected');
}

// Form submission (with remarks)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['achievement_id'])) {
    $id     = (int)$_POST['achievement_id'];
    $action = clean($conn, $_POST['action'] ?? '');
    $remark = clean($conn, $_POST['remarks'] ?? '');
    $status = ($action==='approve') ? 'Approved' : 'Rejected';
    mysqli_query($conn,"UPDATE achievements SET status='$status',verified_by=$fid,remarks='$remark' WHERE id=$id");
    redirect('verify.php?msg='.$status);
}

// Filters
$fs  = $_GET['status'] ?? 'Pending';
$ft  = $_GET['type']   ?? '';
$fsearch = clean($conn, $_GET['search'] ?? '');
$where = '1=1';
if ($fs)      $where .= " AND a.status='"  .clean($conn,$fs)."'";
if ($ft)      $where .= " AND a.type='"    .clean($conn,$ft)."'";
if ($fsearch) $where .= " AND (a.title LIKE '%$fsearch%' OR u.name LIKE '%$fsearch%')";

$ach = mysqli_fetch_all(mysqli_query($conn,
    "SELECT a.*,u.name sname,u.email semail FROM achievements a
     JOIN users u ON a.student_id=u.id WHERE $where ORDER BY a.created_at DESC"),
    MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Verify Achievements — AchieveTrack</title>
<?php require_once 'navbar.php'; ?>
<style>
.remark-panel{display:none;background:var(--bg3);border-top:1px solid var(--border);padding:16px}
.remark-panel.open{display:block}
</style>
</head>
<body>
<div class="page-wrap">
  <div class="page-header">
    <h1 class="page-title">Verify Achievements 🔍</h1>
    <p class="page-sub">Review student submissions and approve or reject with optional remarks</p>
  </div>

  <?php
  $fmsg=['approved'=>['success','✅ Achievement approved!'],'rejected'=>['danger','❌ Achievement rejected.'],
         'Approved'=>['success','✅ Approved.'],'Rejected'=>['danger','❌ Rejected.']];
  if(isset($_GET['msg']) && isset($fmsg[$_GET['msg']])):[$c,$t]=$fmsg[$_GET['msg']];?>
    <div class="alert-x alert-<?= $c ?>-x"><i class="bi bi-<?=$c==='success'?'check-circle':'x-circle'?>-fill"></i><?=$t?></div>
  <?php endif; ?>

  <!-- Filters -->
  <div class="panel mb-4">
    <form method="GET" class="row g-3 align-items-end">
      <div class="col-sm-3">
        <label class="form-label-x">Status</label>
        <select name="status" class="form-ctrl" onchange="this.form.submit()">
          <option value="">All</option>
          <?php foreach(['Pending','Approved','Rejected'] as $s): ?>
            <option value="<?=$s?>" <?=$fs===$s?'selected':''?>><?=$s?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-3">
        <label class="form-label-x">Type</label>
        <select name="type" class="form-ctrl" onchange="this.form.submit()">
          <option value="">All Types</option>
          <?php foreach(['Project','Internship','Hackathon','Certification','Research','Other'] as $t2): ?>
            <option value="<?=$t2?>" <?=$ft===$t2?'selected':''?>><?=$t2?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-4">
        <label class="form-label-x">Search</label>
        <input type="text" name="search" class="form-ctrl" placeholder="Student name or title..."
               value="<?= htmlspecialchars($_GET['search']??'') ?>">
      </div>
      <div class="col-sm-2 d-flex gap-2">
        <button type="submit" class="btn-x btn-primary-x flex-fill" style="padding:11px 10px">Go</button>
        <a href="verify.php" class="btn-x btn-outline-x" style="padding:11px 10px">Reset</a>
      </div>
    </form>
  </div>

  <!-- Table -->
  <div class="panel">
    <div class="section-hdr">
      <h5><?= count($ach) ?> Submission<?= count($ach)!==1?'s':'' ?></h5>
      <?php if ($fs==='Pending' && count($ach)>0): ?>
        <span style="font-size:0.8rem;color:var(--muted)"><?= count($ach) ?> awaiting review</span>
      <?php endif; ?>
    </div>

    <?php if (empty($ach)): ?>
      <div class="empty-state"><span class="ei">🎉</span>Nothing found with these filters.</div>
    <?php else: ?>
    <div class="tbl-wrap">
      <table class="data-tbl">
        <thead><tr><th>Student</th><th>Title</th><th>Type</th><th>Date</th><th>Status</th><th>Proof</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach($ach as $a): ?>
        <!-- Main row -->
        <tr>
          <td>
            <div style="font-weight:600"><?= htmlspecialchars($a['sname']) ?></div>
            <small style="color:var(--muted)"><?= htmlspecialchars($a['semail']) ?></small>
          </td>
          <td>
            <div style="font-weight:500"><?= htmlspecialchars($a['title']) ?></div>
            <?php if($a['description']): ?>
              <small style="color:var(--muted)"><?= htmlspecialchars(substr($a['description'],0,60)) ?>…</small>
            <?php endif; ?>
          </td>
          <td><?= typeBadge($a['type']) ?></td>
          <td style="color:var(--muted);font-size:0.82rem"><?= date('d M Y',strtotime($a['date'])) ?></td>
          <td>
            <?= statusBadge($a['status']) ?>
            <?php if($a['remarks']): ?><br>
              <small style="color:var(--muted)"><?= htmlspecialchars($a['remarks']) ?></small>
            <?php endif; ?>
          </td>
          <td>
            <?php if($a['proof_file']): ?>
              <a href="uploads/<?= htmlspecialchars($a['proof_file']) ?>" target="_blank"
                 class="btn-x btn-outline-x" style="padding:4px 9px;font-size:0.72rem">
                <i class="bi bi-paperclip"></i> View
              </a>
            <?php else: ?>
              <span style="color:var(--muted);font-size:0.78rem">None</span>
            <?php endif; ?>
          </td>
          <td style="min-width:200px">
            <?php if($a['status']==='Pending'): ?>
              <div class="d-flex gap-1 mb-1">
                <a href="?approve=<?=$a['id']?>&status=<?=$fs?>&type=<?=$ft?>" onclick="return confirm('Approve?')"
                   class="btn-x btn-success-x" style="padding:5px 10px;font-size:0.75rem">✓ Approve</a>
                <a href="?reject=<?=$a['id']?>&status=<?=$fs?>&type=<?=$ft?>"  onclick="return confirm('Reject?')"
                   class="btn-x btn-danger-x"  style="padding:5px 10px;font-size:0.75rem">✗ Reject</a>
              </div>
              <button onclick="toggleRemark(<?=$a['id']?>)"
                      class="btn-x btn-outline-x" style="padding:4px 10px;font-size:0.72rem">
                <i class="bi bi-chat-left-text"></i> Add Remark
              </button>
            <?php else: ?>
              <a href="profile.php?id=<?=$a['student_id']?>"
                 class="btn-x btn-outline-x" style="padding:5px 10px;font-size:0.75rem">
                <i class="bi bi-person"></i> Profile
              </a>
            <?php endif; ?>
          </td>
        </tr>
        <!-- Remark panel row -->
        <?php if($a['status']==='Pending'): ?>
        <tr><td colspan="7" style="padding:0!important;border:none!important;background:transparent!important">
          <div class="remark-panel" id="remark-<?=$a['id']?>">
            <form method="POST">
              <input type="hidden" name="achievement_id" value="<?=$a['id']?>">
              <div class="row g-2 align-items-end">
                <div class="col-sm-7">
                  <label class="form-label-x">Remark / Feedback</label>
                  <input type="text" name="remarks" class="form-ctrl" placeholder="e.g., Great project! or Certificate missing">
                </div>
                <div class="col-sm-5 d-flex gap-2">
                  <button type="submit" name="action" value="approve" class="btn-x btn-success-x flex-fill" style="font-size:0.8rem">✓ Approve with Remark</button>
                  <button type="submit" name="action" value="reject"  class="btn-x btn-danger-x"  style="font-size:0.8rem;padding:10px 12px">✗</button>
                </div>
              </div>
            </form>
          </div>
        </td></tr>
        <?php endif; ?>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleRemark(id) {
  document.getElementById('remark-' + id).classList.toggle('open');
}
</script>
</body></html>