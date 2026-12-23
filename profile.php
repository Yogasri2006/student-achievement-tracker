<?php
require_once 'config.php';
requireLogin();

$view_id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : (int)$_SESSION['user_id'];

// Recruiter sees only approved
$status_filter = ($_SESSION['role']==='recruiter') ? "AND status='Approved'" : '';

$user = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM users WHERE id=$view_id AND role='student' LIMIT 1"));
if (!$user) redirect('index.php?error=Student+not+found');

$ach = mysqli_fetch_all(mysqli_query($conn,
    "SELECT * FROM achievements WHERE student_id=$view_id $status_filter ORDER BY date DESC"), MYSQLI_ASSOC);

$score = getTotalScore($conn, $view_id);
$suggs = ($_SESSION['user_id']==$view_id) ? getSkillSuggestions($conn,$view_id) : [];

$type_counts = [];
foreach ($ach as $a) if ($a['status']==='Approved') $type_counts[$a['type']] = ($type_counts[$a['type']]??0)+1;
$type_icons = ['Project'=>'🛠️','Internship'=>'💼','Hackathon'=>'🏆','Certification'=>'📜','Research'=>'🔬','Other'=>'🎯'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($user['name']) ?> — Profile</title>
<?php require_once 'navbar.php'; ?>
</head>
<body>
<div class="page-wrap">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <a href="javascript:history.back()" class="btn-x btn-outline-x"><i class="bi bi-arrow-left"></i> Back</a>
    <a href="cv.php?id=<?=$view_id?>" class="btn-x btn-primary-x"><i class="bi bi-file-person"></i> Generate CV</a>
  </div>

  <div class="row g-4">
    <!-- Profile card -->
    <div class="col-lg-4">
      <div class="panel text-center mb-3">
        <div style="width:80px;height:80px;background:linear-gradient(135deg,var(--primary),#818CF8);border-radius:20px;display:flex;align-items:center;justify-content:center;font-weight:800;color:white;font-size:2rem;margin:0 auto 14px">
          <?= strtoupper(substr($user['name'],0,1)) ?>
        </div>
        <h4 style="font-weight:800;letter-spacing:-0.03em"><?= htmlspecialchars($user['name']) ?></h4>
        <p style="color:var(--muted);font-size:0.85rem"><?= htmlspecialchars($user['email']) ?></p>
        <?php if ($user['department']): ?>
          <p style="color:var(--muted);font-size:0.82rem"><i class="bi bi-building me-1"></i><?= htmlspecialchars($user['department']) ?></p>
        <?php endif; ?>
        <div class="score-pill mx-auto mt-3" style="width:fit-content;font-size:0.9rem;padding:6px 18px">🏅 <?= $score ?> pts</div>
      </div>

      <!-- Breakdown -->
      <div class="panel mb-3">
        <h6 style="font-weight:700;margin-bottom:14px">📊 Achievement Breakdown</h6>
        <?php foreach (['Project','Internship','Hackathon','Certification','Research','Other'] as $t): ?>
          <?php $c = $type_counts[$t]??0; if(!$c) continue; ?>
          <div style="display:flex;justify-content:space-between;align-items:center;padding:7px 0;border-bottom:1px solid var(--border)">
            <span><?= $type_icons[$t] ?> <?= typeBadge($t) ?></span>
            <span style="font-weight:700"><?= $c ?></span>
          </div>
        <?php endforeach; ?>
        <?php if (empty($type_counts)): ?>
          <p style="color:var(--muted);font-size:0.85rem">No approved achievements yet.</p>
        <?php endif; ?>
      </div>

      <?php if (!empty($suggs)): ?>
      <div class="panel">
        <h6 style="font-weight:700;margin-bottom:14px">🤖 Suggestions</h6>
        <?php foreach($suggs as [$icon,$text]): ?>
          <div style="background:rgba(59,130,246,0.07);border:1px solid rgba(59,130,246,0.15);border-radius:10px;padding:10px 13px;display:flex;gap:9px;margin-bottom:7px">
            <span><?=$icon?></span>
            <span style="color:var(--muted);font-size:0.82rem"><?=$text?></span>
          </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <!-- Achievements -->
    <div class="col-lg-8">
      <div class="panel">
        <h5 style="font-weight:700;margin-bottom:20px">
          All Achievements
          <?php if ($_SESSION['role']==='recruiter'): ?>
            <span class="badge bg-success ms-2" style="font-size:0.68rem">Verified Only</span>
          <?php endif; ?>
        </h5>
        <?php if (empty($ach)): ?>
          <div class="empty-state"><span class="ei">📂</span>No achievements to display.</div>
        <?php else: ?>
          <div class="d-flex flex-column gap-3">
            <?php foreach ($ach as $a): ?>
            <div style="background:rgba(255,255,255,0.03);border:1px solid var(--border);border-radius:12px;padding:18px;display:flex;gap:15px">
              <div style="font-size:1.6rem;line-height:1;margin-top:2px"><?= $type_icons[$a['type']] ?? '🎓' ?></div>
              <div style="flex:1">
                <div style="font-weight:700"><?= htmlspecialchars($a['title']) ?></div>
                <?php if($a['description']): ?>
                  <div style="color:var(--muted);font-size:0.85rem;margin-top:4px"><?= htmlspecialchars($a['description']) ?></div>
                <?php endif; ?>
                <div style="display:flex;gap:7px;flex-wrap:wrap;margin-top:9px;align-items:center">
                  <?= typeBadge($a['type']) ?>
                  <?= statusBadge($a['status']) ?>
                  <span style="color:var(--muted);font-size:0.78rem"><i class="bi bi-calendar3 me-1"></i><?= date('d M Y',strtotime($a['date'])) ?></span>
                  <span class="score-pill" style="font-size:0.72rem;padding:2px 9px">+<?= getScore($a['type']) ?> pts</span>
                  <?php if($a['proof_file']): ?>
                    <a href="uploads/<?= htmlspecialchars($a['proof_file']) ?>" target="_blank"
                       style="font-size:0.78rem;color:var(--primary)"><i class="bi bi-paperclip me-1"></i>Proof</a>
                  <?php endif; ?>
                </div>
                <?php if($a['remarks']): ?>
                  <div style="margin-top:7px;font-size:0.78rem;color:var(--muted)">
                    <i class="bi bi-chat-left-text me-1"></i><?= htmlspecialchars($a['remarks']) ?>
                  </div>
                <?php endif; ?>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body></html>