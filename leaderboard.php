<?php
require_once 'config.php';
requireLogin();
$active_page = 'leader';

$students_res = mysqli_query($conn,"SELECT id,name,email,department FROM users WHERE role='student'");
$students = mysqli_fetch_all($students_res, MYSQLI_ASSOC);
foreach ($students as &$s) {
    $s['score'] = getTotalScore($conn,$s['id']);
    $tr = mysqli_query($conn,"SELECT type,COUNT(*) c FROM achievements WHERE student_id={$s['id']} AND status='Approved' GROUP BY type");
    $s['types'] = [];
    while ($r=mysqli_fetch_assoc($tr)) $s['types'][$r['type']]=(int)$r['c'];
    $s['total'] = array_sum($s['types']);
}
usort($students,fn($a,$b)=>$b['score']-$a['score']);
$max_score = !empty($students) ? max(array_column($students,'score')) : 1;
if ($max_score===0) $max_score=1;
$medals=['🥇','🥈','🥉'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Leaderboard — AchieveTrack</title>
<?php require_once 'navbar.php'; ?>
<style>
.podium-card{border-radius:18px;padding:28px 24px;text-align:center;border:1px solid var(--border);position:relative;transition:transform 0.25s}
.podium-card:hover{transform:translateY(-4px)}
.podium-first{background:linear-gradient(160deg,rgba(245,158,11,0.15),rgba(245,158,11,0.04));border-color:rgba(245,158,11,0.4)}
.podium-num{font-size:2.8rem;line-height:1;margin-bottom:12px}
.podium-name{font-weight:800;font-size:1.05rem;letter-spacing:-0.02em}
.podium-score{font-size:2rem;font-weight:800;letter-spacing:-0.04em;margin-top:6px}
.lb-row{background:var(--bg2);border:1px solid var(--border);border-radius:12px;padding:15px 20px;display:flex;align-items:center;gap:16px;margin-bottom:7px;transition:background 0.2s}
.lb-row:hover{background:var(--bg3)}
.lb-row.me{border-color:rgba(59,130,246,0.4);background:rgba(59,130,246,0.06)}
.lb-bar-bg{flex:1;background:rgba(255,255,255,0.05);border-radius:4px;height:7px;overflow:hidden}
.lb-bar{height:100%;border-radius:4px;background:linear-gradient(90deg,var(--primary),#818CF8);width:0%;transition:width 1.2s cubic-bezier(0.4,0,0.2,1)}
</style>
</head>
<body>
<div class="page-wrap">
  <div class="text-center mb-5">
    <h1 class="page-title" style="font-size:2.2rem">🏆 Leaderboard</h1>
    <p class="page-sub">Ranked by verified achievement score</p>
  </div>

  <!-- Podium (top 3) -->
  <?php if (count($students) >= 3): ?>
  <div class="row g-4 justify-content-center align-items-end mb-5">
    <!-- 2nd -->
    <div class="col-md-3">
      <div class="podium-card" style="margin-bottom:20px">
        <div class="podium-num">🥈</div>
        <div class="podium-name"><?= htmlspecialchars($students[1]['name']) ?></div>
        <div style="color:var(--muted);font-size:0.78rem"><?= htmlspecialchars($students[1]['department']??'') ?></div>
        <div class="podium-score" style="color:#94A3B8"><?= $students[1]['score'] ?><span style="font-size:1rem;font-weight:400"> pts</span></div>
        <a href="profile.php?id=<?=$students[1]['id']?>" class="btn-x btn-outline-x mt-3 w-100" style="justify-content:center;font-size:0.8rem">View Profile</a>
      </div>
    </div>
    <!-- 1st -->
    <div class="col-md-3">
      <div class="podium-card podium-first" style="transform:scale(1.06)">
        <div style="position:absolute;top:-14px;left:50%;transform:translateX(-50%);background:linear-gradient(135deg,#F59E0B,#EF4444);color:#fff;padding:4px 18px;border-radius:20px;font-size:0.7rem;font-weight:800;white-space:nowrap">⭐ TOP STUDENT</div>
        <div class="podium-num">🥇</div>
        <div class="podium-name"><?= htmlspecialchars($students[0]['name']) ?></div>
        <div style="color:rgba(245,158,11,0.6);font-size:0.78rem"><?= htmlspecialchars($students[0]['department']??'') ?></div>
        <div class="podium-score" style="color:#F59E0B"><?= $students[0]['score'] ?><span style="font-size:1rem;font-weight:400"> pts</span></div>
        <a href="profile.php?id=<?=$students[0]['id']?>" class="btn-x mt-3 w-100" style="justify-content:center;font-size:0.8rem;background:linear-gradient(135deg,#F59E0B,#EF4444);color:#fff;border-radius:10px;padding:10px">View Profile</a>
      </div>
    </div>
    <!-- 3rd -->
    <div class="col-md-3">
      <div class="podium-card" style="margin-bottom:20px">
        <div class="podium-num">🥉</div>
        <div class="podium-name"><?= htmlspecialchars($students[2]['name']) ?></div>
        <div style="color:var(--muted);font-size:0.78rem"><?= htmlspecialchars($students[2]['department']??'') ?></div>
        <div class="podium-score" style="color:#B45309"><?= $students[2]['score'] ?><span style="font-size:1rem;font-weight:400"> pts</span></div>
        <a href="profile.php?id=<?=$students[2]['id']?>" class="btn-x btn-outline-x mt-3 w-100" style="justify-content:center;font-size:0.8rem">View Profile</a>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Full ranking -->
  <div class="panel">
    <h5 style="font-weight:700;margin-bottom:20px">Full Rankings</h5>
    <?php if (empty($students)): ?>
      <div class="empty-state"><span class="ei">🏆</span>No students yet.</div>
    <?php endif; ?>
    <?php foreach ($students as $i => $s):
      $rank = $i+1;
      $pct  = round($s['score']/$max_score*100);
      $is_me= ($s['id']===(int)$_SESSION['user_id']);
    ?>
    <div class="lb-row <?= $is_me?'me':'' ?>">
      <!-- Rank -->
      <div style="width:38px;text-align:center;font-size:1.1rem;flex-shrink:0">
        <?= $medals[$i] ?? "<span style='color:var(--muted);font-weight:700;font-size:0.9rem'>#{$rank}</span>" ?>
      </div>
      <!-- Avatar -->
      <div style="width:42px;height:42px;border-radius:11px;background:linear-gradient(135deg,var(--primary),#818CF8);display:flex;align-items:center;justify-content:center;font-weight:800;color:white;font-size:1rem;flex-shrink:0">
        <?= strtoupper(substr($s['name'],0,1)) ?>
      </div>
      <!-- Info + bar -->
      <div style="flex:1;min-width:0">
        <div style="font-weight:700;font-size:0.9rem">
          <?= htmlspecialchars($s['name']) ?>
          <?= $is_me ? '<span style="color:var(--primary);font-size:0.7rem;font-weight:600"> (You)</span>' : '' ?>
        </div>
        <div style="color:var(--muted);font-size:0.75rem;margin-top:2px">
          <?= htmlspecialchars($s['department']??'') ?>
          <?php foreach($s['types'] as $t=>$c): ?>
            · <?= ['Project'=>'🛠️','Internship'=>'💼','Hackathon'=>'🏆','Certification'=>'📜','Research'=>'🔬','Other'=>'🎯'][$t]??'' ?> <?=$c?>
          <?php endforeach; ?>
        </div>
        <div class="lb-bar-bg mt-2">
          <div class="lb-bar" data-pct="<?=$pct?>"></div>
        </div>
      </div>
      <!-- Score -->
      <div style="text-align:right;flex-shrink:0">
        <div style="font-weight:800;font-size:1.15rem"><?=$s['score']?></div>
        <div style="font-size:0.72rem;color:var(--muted)"><?=$s['total']?> verified</div>
      </div>
      <!-- View -->
      <a href="profile.php?id=<?=$s['id']?>" class="btn-x btn-outline-x ms-2" style="padding:6px 12px;font-size:0.75rem;flex-shrink:0">View</a>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Score guide -->
  <div class="panel mt-4" style="background:rgba(59,130,246,0.06);border-color:rgba(59,130,246,0.2)">
    <p style="font-size:0.72rem;color:var(--muted);text-transform:uppercase;letter-spacing:0.05em;margin-bottom:10px">Score Calculation</p>
    <div class="d-flex flex-wrap gap-3" style="font-size:0.875rem">
      <?php foreach(['Internship'=>20,'Hackathon'=>15,'Research'=>12,'Project'=>10,'Certification'=>5,'Other'=>3] as $t=>$p): ?>
        <span><?= ['Project'=>'🛠️','Internship'=>'💼','Hackathon'=>'🏆','Certification'=>'📜','Research'=>'🔬','Other'=>'🎯'][$t] ?> <?=$t?> = <strong style="color:var(--accent)"><?=$p?> pts</strong></span>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
setTimeout(()=>{
  document.querySelectorAll('.lb-bar').forEach(b=>b.style.width=b.dataset.pct+'%');
},300);
</script>
</body></html>