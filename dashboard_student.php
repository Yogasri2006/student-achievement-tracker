<?php
require_once 'config.php';
requireRole('student');
$active_page = 'dashboard';
$sid = (int)$_SESSION['user_id'];

// Delete own pending achievement
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM achievements WHERE id=$did AND student_id=$sid AND status='Pending'");
    redirect('dashboard_student.php?msg=deleted');
}

// Fetch
$res = mysqli_query($conn, "SELECT * FROM achievements WHERE student_id=$sid ORDER BY created_at DESC");
$achievements = mysqli_fetch_all($res, MYSQLI_ASSOC);

$total    = count($achievements);
$approved = count(array_filter($achievements, fn($a) => $a['status']==='Approved'));
$pending  = count(array_filter($achievements, fn($a) => $a['status']==='Pending'));
$rejected = count(array_filter($achievements, fn($a) => $a['status']==='Rejected'));
$score    = getTotalScore($conn, $sid);
$suggs    = getSkillSuggestions($conn, $sid);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Student Dashboard — AchieveTrack</title>
<?php require_once 'navbar.php'; ?>
</head>
<body>
<div class="page-wrap">

  <div class="page-header d-flex justify-content-between align-items-start">
    <div>
      <h1 class="page-title">Welcome back, <?= htmlspecialchars($_SESSION['name']) ?> 👋</h1>
      <p class="page-sub">Track and manage your verified achievements</p>
    </div>
    <a href="add_achievement.php" class="btn-x btn-primary-x">
      <i class="bi bi-plus-circle-fill"></i> Add Achievement
    </a>
  </div>

  <!-- Flash messages -->
  <?php
  $msgs = ['deleted'=>['danger','Achievement deleted.'],'added'=>['success','Achievement submitted for review!'],'updated'=>['success','Achievement updated.']];
  if (isset($_GET['msg']) && isset($msgs[$_GET['msg']])):
    [$c,$t] = $msgs[$_GET['msg']];
  ?>
    <div class="alert-x alert-<?= $c==='success'?'success':'danger' ?>-x">
      <i class="bi bi-<?= $c==='success'?'check-circle-fill':'trash' ?>"></i><?= $t ?>
    </div>
  <?php endif; ?>

  <!-- Stats -->
  <div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="stat-tile text-center">
      <span class="stat-icon">📊</span>
      <div class="stat-num" style="color:var(--primary)"><?= $total ?></div>
      <div class="stat-lbl">Total</div>
    </div></div>
    <div class="col-6 col-md-3"><div class="stat-tile text-center">
      <span class="stat-icon">✅</span>
      <div class="stat-num" style="color:var(--success)"><?= $approved ?></div>
      <div class="stat-lbl">Approved</div>
    </div></div>
    <div class="col-6 col-md-3"><div class="stat-tile text-center">
      <span class="stat-icon">⏳</span>
      <div class="stat-num" style="color:var(--accent)"><?= $pending ?></div>
      <div class="stat-lbl">Pending</div>
    </div></div>
    <div class="col-6 col-md-3"><div class="stat-tile text-center">
      <span class="stat-icon">🏅</span>
      <div class="stat-num" style="color:var(--accent)"><?= $score ?></div>
      <div class="stat-lbl">Score</div>
    </div></div>
  </div>

  <div class="row g-4">
    <!-- Achievements table -->
    <div class="col-lg-8">
      <div class="panel">
        <div class="section-hdr">
          <h5>📁 My Achievements</h5>
          <a href="add_achievement.php" style="font-size:0.82rem;color:var(--primary)">+ Add New</a>
        </div>
        <?php if (empty($achievements)): ?>
          <div class="empty-state">
            <span class="ei">📂</span>
            No achievements yet.<br>
            <a href="add_achievement.php" style="color:var(--primary)">Add your first one!</a>
          </div>
        <?php else: ?>
        <div class="tbl-wrap">
          <table class="data-tbl">
            <thead><tr><th>Title</th><th>Type</th><th>Date</th><th>Status</th><th>Proof</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($achievements as $a): ?>
            <tr>
              <td>
                <div style="font-weight:600"><?= htmlspecialchars($a['title']) ?></div>
                <?php if ($a['remarks']): ?>
                  <small style="color:var(--muted)"><i class="bi bi-chat-left-text me-1"></i><?= htmlspecialchars($a['remarks']) ?></small>
                <?php endif; ?>
              </td>
              <td><?= typeBadge($a['type']) ?></td>
              <td style="color:var(--muted);font-size:0.82rem"><?= date('d M Y', strtotime($a['date'])) ?></td>
              <td><?= statusBadge($a['status']) ?></td>
              <td>
                <?php if ($a['proof_file']): ?>
                  <a href="uploads/<?= htmlspecialchars($a['proof_file']) ?>" target="_blank"
                     class="btn-x btn-outline-x" style="padding:4px 9px;font-size:0.72rem">
                    <i class="bi bi-paperclip"></i> View
                  </a>
                <?php else: ?>
                  <span style="color:var(--muted);font-size:0.78rem">None</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($a['status'] === 'Pending'): ?>
                  <a href="add_achievement.php?edit=<?= $a['id'] ?>"
                     class="btn-x btn-outline-x" style="padding:4px 9px;font-size:0.72rem">
                    <i class="bi bi-pencil"></i>
                  </a>
                  <a href="?delete=<?= $a['id'] ?>"
                     onclick="return confirm('Delete this achievement?')"
                     class="btn-x btn-danger-x" style="padding:4px 9px;font-size:0.72rem">
                    <i class="bi bi-trash"></i>
                  </a>
                <?php else: ?>
                  <span style="color:var(--muted);font-size:0.78rem">Locked</span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Sidebar -->
    <div class="col-lg-4 d-flex flex-column gap-3">

      <!-- Suggestions -->
      <div class="panel">
        <h6 style="font-weight:700;margin-bottom:14px">🤖 AI Suggestions</h6>
        <?php if (empty($suggs)): ?>
          <p style="color:var(--muted);font-size:0.85rem">🎉 Great profile! Keep adding achievements.</p>
        <?php else: ?>
          <?php foreach ($suggs as [$icon,$text]): ?>
            <div style="background:rgba(59,130,246,0.07);border:1px solid rgba(59,130,246,0.15);border-radius:10px;padding:12px 14px;display:flex;gap:10px;margin-bottom:8px">
              <span style="font-size:1.2rem"><?= $icon ?></span>
              <span style="color:var(--muted);font-size:0.83rem"><?= $text ?></span>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- Quick links -->
      <div class="panel">
        <h6 style="font-weight:700;margin-bottom:14px">⚡ Quick Actions</h6>
        <?php $quick = [
          ['profile.php?id='.$sid,  'bi-person-circle',  'My Profile'],
          ['cv.php?id='.$sid,        'bi-file-person',    'Generate CV'],
          ['leaderboard.php',        'bi-trophy',         'Leaderboard'],
        ]; ?>
        <?php foreach ($quick as [$href,$icon,$label]): ?>
          <a href="<?=$href?>" class="d-flex align-items-center gap-3 text-decoration-none mb-2"
             style="background:rgba(255,255,255,0.03);border:1px solid var(--border);border-radius:10px;padding:11px 14px;color:var(--muted);transition:all 0.15s"
             onmouseover="this.style.color='var(--text)';this.style.borderColor='rgba(255,255,255,0.15)'"
             onmouseout="this.style.color='var(--muted)';this.style.borderColor='var(--border)'">
            <i class="bi <?=$icon?>" style="font-size:1rem"></i>
            <span style="font-size:0.875rem;font-weight:600"><?=$label?></span>
          </a>
        <?php endforeach; ?>
      </div>

      <!-- Score breakdown -->
      <div class="panel">
        <h6 style="font-weight:700;margin-bottom:14px">🏅 Score Guide</h6>
        <?php foreach(['Internship'=>20,'Hackathon'=>15,'Project'=>10,'Research'=>12,'Certification'=>5,'Other'=>3] as $t=>$pts): ?>
          <div style="display:flex;justify-content:space-between;align-items:center;padding:5px 0;border-bottom:1px solid var(--border)">
            <?= typeBadge($t) ?>
            <span class="score-pill"><?= $pts ?> pts</span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body></html>