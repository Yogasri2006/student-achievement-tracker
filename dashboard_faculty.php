<?php
require_once 'config.php';
requireRole('faculty');
$active_page = 'dashboard';
$fid = (int)$_SESSION['user_id'];

$total   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM achievements"))['c'];
$pending = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM achievements WHERE status='Pending'"))['c'];
$approved= mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM achievements WHERE status='Approved'"))['c'];
$rejected= mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM achievements WHERE status='Rejected'"))['c'];
$mine_v  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM achievements WHERE verified_by=$fid"))['c'];
$students= mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM users WHERE role='student'"))['c'];

// Recent 6 pending
$recent = mysqli_fetch_all(mysqli_query($conn,
    "SELECT a.*,u.name sname,u.email semail FROM achievements a
     JOIN users u ON a.student_id=u.id WHERE a.status='Pending'
     ORDER BY a.created_at DESC LIMIT 6"), MYSQLI_ASSOC);

// Type breakdown approved
$type_res = mysqli_query($conn,"SELECT type,COUNT(*) c FROM achievements WHERE status='Approved' GROUP BY type");
$type_counts = []; while($r=mysqli_fetch_assoc($type_res)) $type_counts[$r['type']]=$r['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Faculty Dashboard — AchieveTrack</title>
<?php require_once 'navbar.php'; ?>
</head>
<body>
<div class="page-wrap">
  <div class="page-header d-flex justify-content-between align-items-start">
    <div>
      <h1 class="page-title">Faculty Dashboard 👨‍🏫</h1>
      <p class="page-sub">Review and verify student achievements</p>
    </div>
    <a href="verify.php" class="btn-x btn-primary-x">
      <i class="bi bi-patch-check-fill"></i> Verify Achievements
      <?php if ($pending>0): ?><span class="badge bg-warning text-dark ms-1"><?=$pending?></span><?php endif; ?>
    </a>
  </div>

  <!-- Stats -->
  <div class="row g-3 mb-4">
    <?php
    $stats=[['⏳','Pending',$pending,'var(--accent)'],['✅','Approved',$approved,'var(--success)'],
            ['❌','Rejected',$rejected,'var(--danger)'],['👥','Students',$students,'var(--primary)'],
            ['🔍','My Verifications',$mine_v,'#A78BFA'],['📊','Total',$total,'var(--muted)']];
    foreach($stats as [$i,$l,$v,$c]):
    ?>
    <div class="col-6 col-md-4 col-lg-2">
      <div class="stat-tile text-center">
        <span class="stat-icon"><?=$i?></span>
        <div class="stat-num" style="color:<?=$c?>"><?=$v?></div>
        <div class="stat-lbl"><?=$l?></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="row g-4">
    <!-- Pending queue -->
    <div class="col-lg-8">
      <div class="panel">
        <div class="section-hdr">
          <h5>⏳ Pending Queue</h5>
          <a href="verify.php" style="font-size:0.85rem;color:var(--primary)">View All →</a>
        </div>
        <?php if (empty($recent)): ?>
          <div class="empty-state"><span class="ei">🎉</span>All caught up! No pending reviews.</div>
        <?php else: ?>
        <div class="tbl-wrap">
          <table class="data-tbl">
            <thead><tr><th>Student</th><th>Achievement</th><th>Type</th><th>Date</th><th>Quick Action</th></tr></thead>
            <tbody>
            <?php foreach($recent as $a): ?>
            <tr>
              <td>
                <div style="font-weight:600"><?= htmlspecialchars($a['sname']) ?></div>
                <small style="color:var(--muted)"><?= htmlspecialchars($a['semail']) ?></small>
              </td>
              <td style="font-weight:500"><?= htmlspecialchars($a['title']) ?></td>
              <td><?= typeBadge($a['type']) ?></td>
              <td style="color:var(--muted);font-size:0.82rem"><?= date('d M Y',strtotime($a['date'])) ?></td>
              <td>
                <a href="verify.php?approve=<?=$a['id']?>" onclick="return confirm('Approve?')"
                   class="btn-x btn-success-x" style="padding:5px 10px;font-size:0.75rem">✓</a>
                <a href="verify.php?reject=<?=$a['id']?>"  onclick="return confirm('Reject?')"
                   class="btn-x btn-danger-x"  style="padding:5px 10px;font-size:0.75rem">✗</a>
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
      <div class="panel">
        <h6 style="font-weight:700;margin-bottom:16px">⚡ Quick Actions</h6>
        <?php $links=[
          ['verify.php','bi-patch-check','Review All Pending',$pending.' awaiting'],
          ['leaderboard.php','bi-trophy','Leaderboard','Student rankings'],
        ];
        foreach($links as [$href,$icon,$label,$sub]):?>
          <a href="<?=$href?>" class="d-flex align-items-center gap-3 text-decoration-none mb-2"
             style="background:rgba(255,255,255,0.03);border:1px solid var(--border);border-radius:10px;padding:12px 14px;color:var(--text);transition:all 0.15s"
             onmouseover="this.style.borderColor='rgba(255,255,255,0.15)'"
             onmouseout="this.style.borderColor='var(--border)'">
            <i class="bi <?=$icon?>" style="font-size:1.2rem;color:var(--primary)"></i>
            <div><div style="font-weight:600;font-size:0.875rem"><?=$label?></div>
            <div style="font-size:0.75rem;color:var(--muted)"><?=$sub?></div></div>
          </a>
        <?php endforeach; ?>
      </div>

      <!-- Type chart -->
      <div class="panel">
        <h6 style="font-weight:700;margin-bottom:14px">📊 Approved by Type</h6>
        <?php
        $tmax = max(array_values($type_counts) ?: [1]);
        foreach(['Project','Internship','Hackathon','Certification','Research','Other'] as $t):
          $c = $type_counts[$t] ?? 0;
          $pct = $tmax > 0 ? round($c/$tmax*100) : 0;
        ?>
          <div class="mb-2">
            <div style="display:flex;justify-content:space-between;font-size:0.78rem;margin-bottom:4px">
              <span style="color:var(--muted)"><?=$t?></span>
              <span style="color:var(--text);font-weight:600"><?=$c?></span>
            </div>
            <div style="background:rgba(255,255,255,0.06);border-radius:4px;height:5px">
              <div style="background:var(--primary);border-radius:4px;height:5px;width:<?=$pct?>%;transition:width 0.5s"></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body></html>