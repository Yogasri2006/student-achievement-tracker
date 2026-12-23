<?php
require_once 'config.php';
requireLogin();

$view_id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : (int)$_SESSION['user_id'];

$user = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM users WHERE id=$view_id AND role='student' LIMIT 1"));
if (!$user) redirect('index.php?error=Student+not+found');

$ach = mysqli_fetch_all(mysqli_query($conn,
    "SELECT * FROM achievements WHERE student_id=$view_id AND status='Approved' ORDER BY date DESC"),
    MYSQLI_ASSOC);

$score = getTotalScore($conn,$view_id);
$by_type = [];
foreach ($ach as $a) $by_type[$a['type']][] = $a;

$section_labels = ['Internship'=>'Work Experience & Internships','Project'=>'Projects',
    'Hackathon'=>'Competitions & Hackathons','Certification'=>'Certifications & Courses',
    'Research'=>'Research & Publications','Other'=>'Other Achievements'];
$type_icons = ['Project'=>'🛠️','Internship'=>'💼','Hackathon'=>'🏆',
               'Certification'=>'📜','Research'=>'🔬','Other'=>'🎯'];
$gen_date = date('d F Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($user['name']) ?> — CV</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;800&family=Source+Sans+3:wght@300;400;600;700&display=swap" rel="stylesheet">
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }

body {
  background: #0F172A;
  font-family: 'Source Sans 3', sans-serif;
  min-height: 100vh;
}

/* Screen toolbar */
.cv-toolbar {
  background: #1E293B;
  border-bottom: 1px solid rgba(255,255,255,0.08);
  padding: 12px 28px;
  display: flex;
  justify-content: space-between;
  align-items: center;
}
.cv-toolbar .title { color: #E2E8F0; font-size: 0.95rem; font-weight: 600; font-family:'Source Sans 3',sans-serif; }
.btn-print {
  background: linear-gradient(135deg,#3B82F6,#6366F1);
  color: white; border: none; border-radius: 8px;
  padding: 9px 22px; font-weight: 700; cursor: pointer;
  font-size: 0.875rem; font-family: inherit;
}
.btn-back {
  background: rgba(255,255,255,0.07);
  color: #94A3B8; border: 1px solid rgba(255,255,255,0.1);
  border-radius: 8px; padding: 9px 16px; font-size:0.875rem;
  text-decoration: none; margin-right: 8px; font-family: inherit;
}

/* CV Document wrapper */
.cv-wrap { max-width: 900px; margin: 36px auto; padding: 0 20px 60px; }

/* CV paper */
.cv-paper {
  background: #fff;
  box-shadow: 0 32px 80px rgba(0,0,0,0.5);
  border-radius: 3px;
  overflow: hidden;
}

/* Header */
.cv-head {
  display: grid;
  grid-template-columns: 1fr auto;
  gap: 20px;
  align-items: end;
  background: #0B1121;
  padding: 44px 52px 36px;
  position: relative;
}
.cv-head::after {
  content: '';
  position: absolute;
  bottom: 0; left: 0; right: 0; height: 3px;
  background: linear-gradient(90deg, #3B82F6 0%, #F59E0B 50%, #10B981 100%);
}
.cv-name {
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 3rem; font-weight: 800;
  color: #fff; letter-spacing: -0.03em; line-height: 1;
}
.cv-dept { color: rgba(255,255,255,0.5); font-size: 1rem; margin-top: 6px; }
.cv-email { color: rgba(255,255,255,0.55); font-size: 0.88rem; margin-top: 3px; }
.cv-score {
  text-align: right;
}
.score-big {
  font-family: 'Playfair Display', serif;
  font-size: 3rem; font-weight: 800;
  color: #F59E0B; line-height: 1;
}
.score-lbl { color: rgba(255,255,255,0.4); font-size: 0.78rem; margin-top: 4px; }
.cv-gen { color: rgba(255,255,255,0.25); font-size: 0.72rem; margin-top: 8px; }

/* Body */
.cv-body { padding: 44px 52px; }

/* Summary */
.cv-summary {
  background: #F8FAFC;
  border-left: 4px solid #3B82F6;
  padding: 18px 22px;
  border-radius: 0 8px 8px 0;
  margin-bottom: 36px;
}
.cv-summary p { color: #334155; font-size: 0.95rem; line-height: 1.75; }

/* Sections */
.cv-section { margin-bottom: 36px; }
.cv-section-head {
  display: flex; align-items: center; gap: 10px;
  padding-bottom: 12px;
  border-bottom: 2px solid #E2E8F0;
  margin-bottom: 20px;
}
.cv-section-head .icon { font-size: 1.2rem; }
.cv-section-head h3 {
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 1.15rem; font-weight: 700;
  color: #0F172A; letter-spacing: -0.01em;
}

/* Achievement item */
.cv-item {
  display: flex; gap: 18px;
  padding: 16px;
  border: 1px solid #F1F5F9;
  border-radius: 10px;
  background: #FAFAFA;
  margin-bottom: 12px;
}
.cv-item-icon { font-size: 1.5rem; line-height: 1; margin-top: 2px; flex-shrink: 0; }
.cv-item-title { font-weight: 700; color: #0F172A; font-size: 0.95rem; }
.cv-item-desc { color: #64748B; font-size: 0.875rem; margin-top: 4px; line-height: 1.5; }
.cv-item-meta { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; align-items: center; }
.pill { font-size: 0.72rem; padding: 3px 10px; border-radius: 20px; font-weight: 700; }
.pill-blue   { background: #EFF6FF; color: #2563EB; }
.pill-green  { background: #F0FDF4; color: #15803D; }
.pill-amber  { background: #FFFBEB; color: #D97706; border: 1px solid #FDE68A; }
.pill-verified { background: #F0FDF4; color: #15803D; border: 1px solid #BBF7D0; }

/* Footer */
.cv-footer {
  background: #F8FAFC;
  border-top: 1px solid #E2E8F0;
  padding: 18px 52px;
  display: flex; justify-content: space-between; align-items: center;
}
.cv-footer-txt { color: #94A3B8; font-size: 0.78rem; }
.cv-footer-brand { color: #3B82F6; font-weight: 800; font-size: 0.88rem; }

/* Print */
@media print {
  body { background: white; }
  .cv-toolbar { display: none; }
  .cv-wrap { margin: 0; padding: 0; max-width: 100%; }
  .cv-paper { box-shadow: none; border-radius: 0; }
  @page { margin: 0; size: A4; }
}
</style>
</head>
<body>

<div class="cv-toolbar" id="toolbar">
  <div style="display:flex;align-items:center;gap:8px">
    <a href="javascript:history.back()" class="btn-back">← Back</a>
    <span class="title">📄 CV — <?= htmlspecialchars($user['name']) ?></span>
  </div>
  <button class="btn-print" onclick="window.print()">🖨️ Print to PDF</button>
</div>

<div class="cv-wrap">
<div class="cv-paper">

  <!-- Header -->
  <div class="cv-head">
    <div>
      <div class="cv-name"><?= htmlspecialchars($user['name']) ?></div>
      <?php if ($user['department']): ?>
        <div class="cv-dept"><?= htmlspecialchars($user['department']) ?></div>
      <?php endif; ?>
      <div class="cv-email">📧 <?= htmlspecialchars($user['email']) ?></div>
      <div class="cv-gen">Generated <?= $gen_date ?> · AchieveTrack · Faculty-Verified</div>
    </div>
    <div class="cv-score">
      <div class="score-big"><?= $score ?></div>
      <div class="score-lbl">Achievement Score</div>
    </div>
  </div>

  <!-- Body -->
  <div class="cv-body">

    <!-- Summary -->
    <div class="cv-summary">
      <p>
        <?= htmlspecialchars($user['name']) ?> is a verified student with
        <strong><?= count($ach) ?> faculty-approved achievement<?= count($ach)!==1?'s':'' ?></strong>
        and a total achievement score of <strong><?= $score ?> points</strong>.
        <?php if (!empty($by_type)): ?>
          Areas include: <strong><?= implode(', ', array_keys($by_type)) ?></strong>.
        <?php endif; ?>
        All entries below have been officially reviewed and approved by faculty.
      </p>
    </div>

    <!-- Sections -->
    <?php foreach ($section_labels as $type => $label):
      if (empty($by_type[$type])) continue;
    ?>
    <div class="cv-section">
      <div class="cv-section-head">
        <span class="icon"><?= $type_icons[$type] ?></span>
        <h3><?= $label ?></h3>
      </div>
      <?php foreach ($by_type[$type] as $a): ?>
      <div class="cv-item">
        <div class="cv-item-icon"><?= $type_icons[$type] ?></div>
        <div style="flex:1">
          <div class="cv-item-title"><?= htmlspecialchars($a['title']) ?></div>
          <?php if ($a['description']): ?>
            <div class="cv-item-desc"><?= htmlspecialchars($a['description']) ?></div>
          <?php endif; ?>
          <div class="cv-item-meta">
            <span class="pill pill-blue">📅 <?= date('M Y',strtotime($a['date'])) ?></span>
            <span class="pill pill-amber">+<?= getScore($a['type']) ?> pts</span>
            <span class="pill pill-verified">✓ Faculty Verified</span>
            <?php if ($a['proof_file']): ?>
              <span class="pill" style="background:#F0F9FF;color:#0369A1">📎 Proof Attached</span>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endforeach; ?>

    <?php if (empty($ach)): ?>
      <div style="text-align:center;padding:40px;color:#94A3B8">
        <p>No verified achievements to display yet.</p>
      </div>
    <?php endif; ?>

  </div><!-- /cv-body -->

  <!-- Footer -->
  <div class="cv-footer">
    <span class="cv-footer-txt">This CV contains only faculty-verified achievements generated by AchieveTrack.</span>
    <span class="cv-footer-brand">🎓 AchieveTrack</span>
  </div>

</div><!-- /cv-paper -->
</div><!-- /cv-wrap -->

</body></html>