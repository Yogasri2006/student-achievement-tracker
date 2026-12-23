<?php
require_once 'config.php';
requireRole('recruiter');
$active_page = 'dashboard';

// Filters
$ftype    = clean($conn, $_GET['type']    ?? '');
$fdate    = clean($conn, $_GET['date']    ?? '');
$fsearch  = clean($conn, $_GET['search']  ?? '');

$where = "a.status='Approved'";
if ($ftype)   $where .= " AND a.type='$ftype'";
if ($fdate)   $where .= " AND a.date >= '$fdate'";
if ($fsearch) $where .= " AND (u.name LIKE '%$fsearch%' OR u.department LIKE '%$fsearch%')";

// Students with at least 1 approved achievement
$res = mysqli_query($conn,
    "SELECT u.id,u.name,u.email,u.department,COUNT(a.id) cnt
     FROM users u JOIN achievements a ON a.student_id=u.id
     WHERE u.role='student' AND $where
     GROUP BY u.id ORDER BY cnt DESC");
$students = mysqli_fetch_all($res, MYSQLI_ASSOC);

foreach ($students as &$s) {
    $s['score'] = getTotalScore($conn, $s['id']);
    $tr = mysqli_query($conn,"SELECT DISTINCT type FROM achievements WHERE student_id={$s['id']} AND status='Approved'");
    $s['types'] = [];
    while ($r = mysqli_fetch_assoc($tr)) $s['types'][] = $r['type'];
}
usort($students, fn($a,$b) => $b['score'] - $a['score']);

$total_v = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM achievements WHERE status='Approved'"))['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Recruiter — AchieveTrack</title>
<?php require_once 'navbar.php'; ?>
</head>
<body>
<div class="page-wrap">
  <div class="page-header">
    <h1 class="page-title">Talent Pool 💼</h1>
    <p class="page-sub">Browse students with verified achievements — filtered and ranked by score</p>
  </div>

  <!-- Stats -->
  <div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="stat-tile text-center">
      <span class="stat-icon">🎓</span>
      <div class="stat-num" style="color:var(--primary)"><?= count($students) ?></div>
      <div class="stat-lbl">Verified Students</div>
    </div></div>
    <div class="col-6 col-md-3"><div class="stat-tile text-center">
      <span class="stat-icon">✅</span>
      <div class="stat-num" style="color:var(--success)"><?= $total_v ?></div>
      <div class="stat-lbl">Total Verified Achievements</div>
    </div></div>
  </div>

  <!-- Filters -->
  <div class="panel mb-4">
    <form method="GET" class="row g-3 align-items-end">
      <div class="col-sm-3">
        <label class="form-label-x">Search Student</label>
        <input type="text" name="search" class="form-ctrl" placeholder="Name or department..."
               value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
      </div>
      <div class="col-sm-3">
        <label class="form-label-x">Has Achievement Type</label>
        <select name="type" class="form-ctrl" onchange="this.form.submit()">
          <option value="">All Types</option>
          <?php foreach(['Project','Internship','Hackathon','Certification','Research','Other'] as $t): ?>
            <option value="<?=$t?>" <?=$ftype===$t?'selected':''?>><?=$t?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-3">
        <label class="form-label-x">Achievements After</label>
        <input type="date" name="date" class="form-ctrl" value="<?= htmlspecialchars($fdate) ?>" onchange="this.form.submit()">
      </div>
      <div class="col-sm-3 d-flex gap-2">
        <button type="submit" class="btn-x btn-primary-x flex-fill">Filter</button>
        <a href="dashboard_recruiter.php" class="btn-x btn-outline-x">Reset</a>
      </div>
    </form>
  </div>

  <!-- Student cards -->
  <?php if (empty($students)): ?>
    <div class="empty-state"><span class="ei">🔍</span>No students match the current filters.</div>
  <?php else: ?>
  <div class="row g-3">
    <?php foreach ($students as $i => $s): ?>
    <div class="col-md-6 col-lg-4">
      <div class="panel h-100" style="position:relative;transition:transform 0.2s;border-color:<?=$i<3?'rgba(245,158,11,0.3)':'var(--border)'?>"
           onmouseover="this.style.transform='translateY(-3px)'" onmouseout="this.style.transform=''">
        <!-- Top badge -->
        <?php if ($i < 3): $medals=['🥇','🥈','🥉']; ?>
          <div style="position:absolute;top:14px;right:14px;background:linear-gradient(135deg,#F59E0B,#EF4444);color:white;border-radius:20px;padding:3px 12px;font-size:0.7rem;font-weight:700">
            <?=$medals[$i]?> TOP <?=$i+1?>
          </div>
        <?php endif; ?>

        <div class="d-flex align-items-center gap-3 mb-3">
          <div style="width:46px;height:46px;background:linear-gradient(135deg,var(--primary),#818CF8);border-radius:12px;display:flex;align-items:center;justify-content:center;font-weight:800;color:white;font-size:1.1rem;flex-shrink:0">
            <?= strtoupper(substr($s['name'],0,1)) ?>
          </div>
          <div>
            <div style="font-weight:700"><?= htmlspecialchars($s['name']) ?></div>
            <div style="font-size:0.78rem;color:var(--muted)"><?= htmlspecialchars($s['department'] ?? 'No department') ?></div>
          </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3">
          <span class="score-pill">🏅 <?= $s['score'] ?> pts</span>
          <span style="color:var(--muted);font-size:0.8rem"><i class="bi bi-patch-check-fill text-success"></i> <?= $s['cnt'] ?> verified</span>
        </div>

        <div class="mb-3 d-flex flex-wrap gap-1">
          <?php foreach ($s['types'] as $t): ?><?= typeBadge($t) ?><?php endforeach; ?>
        </div>

        <div class="d-flex gap-2">
          <a href="profile.php?id=<?=$s['id']?>" class="btn-x btn-outline-x flex-fill" style="justify-content:center;font-size:0.8rem">
            <i class="bi bi-person"></i> Profile
          </a>
          <a href="cv.php?id=<?=$s['id']?>" class="btn-x btn-primary-x flex-fill" style="justify-content:center;font-size:0.8rem">
            <i class="bi bi-file-person"></i> CV
          </a>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body></html>