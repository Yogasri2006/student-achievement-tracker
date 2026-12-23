<?php
/**
 * navbar.php — Shared navigation bar included on every dashboard page.
 * Set $active_page = 'dashboard' (etc.) before including this file.
 */
$role        = $_SESSION['role'];
$uname       = $_SESSION['name'];
$uid         = $_SESSION['user_id'];

$role_icon   = ['admin'=>'🛡️','faculty'=>'👨‍🏫','student'=>'🎓','recruiter'=>'💼'][$role] ?? '👤';
$role_color  = ['admin'=>'danger','faculty'=>'success','student'=>'primary','recruiter'=>'warning'][$role] ?? 'secondary';
?>
<!-- Bootstrap 5 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- Bootstrap Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
<!-- Google Fonts -->
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">

<style>
/* ===== CSS VARIABLES ===== */
:root {
    --bg:        #060B18;
    --bg2:       #0D1525;
    --bg3:       #152035;
    --border:    rgba(255,255,255,0.07);
    --text:      #E4EAF4;
    --muted:     #7A8BA8;
    --primary:   #3B82F6;
    --primary2:  #60A5FA;
    --accent:    #F59E0B;
    --success:   #10B981;
    --danger:    #EF4444;
    --warning:   #F59E0B;
    --radius:    14px;
    --shadow:    0 8px 32px rgba(0,0,0,0.4);
}
* { box-sizing: border-box; margin: 0; padding: 0; }
body {
    font-family: 'Plus Jakarta Sans', sans-serif;
    background: var(--bg);
    color: var(--text);
    min-height: 100vh;
}

/* ===== NAVBAR ===== */
.app-nav {
    background: var(--bg2);
    border-bottom: 1px solid var(--border);
    padding: 0 28px;
    height: 62px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    position: sticky;
    top: 0;
    z-index: 1000;
}
.nav-brand {
    font-size: 1.05rem;
    font-weight: 800;
    color: var(--text);
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 9px;
    letter-spacing: -0.03em;
}
.nav-brand span.logo {
    width: 34px; height: 34px;
    background: linear-gradient(135deg, var(--primary), var(--accent));
    border-radius: 9px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1rem;
}
.nav-links {
    display: flex;
    align-items: center;
    gap: 2px;
    list-style: none;
}
.nav-links a {
    color: var(--muted);
    font-size: 0.82rem;
    font-weight: 600;
    padding: 6px 12px;
    border-radius: 8px;
    text-decoration: none;
    transition: all 0.15s;
    display: flex;
    align-items: center;
    gap: 6px;
}
.nav-links a:hover,
.nav-links a.active { color: var(--text); background: rgba(255,255,255,0.06); }
.nav-right {
    display: flex;
    align-items: center;
    gap: 12px;
}
.user-chip {
    display: flex;
    align-items: center;
    gap: 8px;
    background: var(--bg3);
    border: 1px solid var(--border);
    border-radius: 30px;
    padding: 5px 14px 5px 7px;
}
.user-avatar {
    width: 28px; height: 28px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--primary), #818CF8);
    display: flex; align-items: center; justify-content: center;
    font-size: 0.75rem;
    font-weight: 700;
    color: white;
}
.user-chip .uname { font-size: 0.8rem; font-weight: 600; color: var(--text); }
.user-chip .urole { font-size: 0.7rem; color: var(--muted); text-transform: capitalize; }
.btn-logout {
    background: rgba(239,68,68,0.1);
    border: 1px solid rgba(239,68,68,0.25);
    color: #FCA5A5;
    border-radius: 8px;
    padding: 6px 14px;
    font-size: 0.78rem;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.15s;
}
.btn-logout:hover { background: rgba(239,68,68,0.2); color: #FCA5A5; }

/* ===== PAGE LAYOUT ===== */
.page-wrap   { max-width: 1280px; margin: 0 auto; padding: 36px 24px 80px; }
.page-header { margin-bottom: 28px; }
.page-title  { font-size: 1.55rem; font-weight: 800; letter-spacing: -0.03em; line-height: 1.2; }
.page-sub    { color: var(--muted); font-size: 0.875rem; margin-top: 5px; }

/* ===== CARDS ===== */
.panel {
    background: var(--bg2);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 26px;
}
.stat-tile {
    background: var(--bg2);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 22px 24px;
    transition: transform 0.2s, border-color 0.2s;
}
.stat-tile:hover { transform: translateY(-3px); border-color: rgba(59,130,246,0.3); }
.stat-num  { font-size: 2.2rem; font-weight: 800; letter-spacing: -0.04em; line-height: 1; }
.stat-lbl  { color: var(--muted); font-size: 0.8rem; margin-top: 5px; font-weight: 500; }
.stat-icon { font-size: 1.6rem; margin-bottom: 10px; display: block; }

/* ===== TABLE ===== */
.tbl-wrap { overflow-x: auto; }
.data-tbl { width: 100%; border-collapse: separate; border-spacing: 0 5px; }
.data-tbl thead th {
    color: var(--muted);
    font-size: 0.72rem;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    padding: 10px 16px;
    font-weight: 600;
    background: transparent;
    border: none;
}
.data-tbl tbody tr { background: var(--bg2); }
.data-tbl tbody td {
    padding: 13px 16px;
    border: none;
    vertical-align: middle;
    border-top: 1px solid var(--border);
    border-bottom: 1px solid var(--border);
    font-size: 0.875rem;
}
.data-tbl tbody tr td:first-child {
    border-left: 1px solid var(--border);
    border-radius: 10px 0 0 10px;
}
.data-tbl tbody tr td:last-child {
    border-right: 1px solid var(--border);
    border-radius: 0 10px 10px 0;
}
.data-tbl tbody tr:hover td { background: var(--bg3); }

/* ===== FORMS ===== */
.form-label-x { color: var(--muted); font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; font-weight: 600; margin-bottom: 6px; display: block; }
.form-ctrl {
    background: rgba(255,255,255,0.04) !important;
    border: 1px solid rgba(255,255,255,0.1) !important;
    color: var(--text) !important;
    border-radius: 10px;
    padding: 11px 15px;
    font-size: 0.9rem;
    width: 100%;
    transition: border-color 0.2s;
    font-family: 'Plus Jakarta Sans', sans-serif;
}
.form-ctrl:focus {
    border-color: var(--primary) !important;
    box-shadow: 0 0 0 3px rgba(59,130,246,0.15) !important;
    outline: none;
    background: rgba(255,255,255,0.06) !important;
}
.form-ctrl option { background: #0D1525; }

/* ===== BUTTONS ===== */
.btn-x {
    display: inline-flex; align-items: center; gap: 7px;
    padding: 10px 20px; border-radius: 10px; border: none;
    font-weight: 700; font-size: 0.875rem; cursor: pointer;
    transition: all 0.2s; text-decoration: none;
    font-family: 'Plus Jakarta Sans', sans-serif;
}
.btn-x:hover { transform: translateY(-1px); }
.btn-primary-x   { background: linear-gradient(135deg,var(--primary),#6366F1); color: #fff; box-shadow: 0 4px 15px rgba(59,130,246,0.3); }
.btn-success-x   { background: linear-gradient(135deg,var(--success),#059669); color: #fff; }
.btn-danger-x    { background: linear-gradient(135deg,var(--danger),#DC2626);  color: #fff; }
.btn-outline-x   { background: transparent; border: 1px solid var(--border)!important; color: var(--muted); }
.btn-outline-x:hover { border-color: rgba(255,255,255,0.2)!important; color: var(--text); }

/* ===== MISC ===== */
.score-pill {
    display: inline-flex; align-items: center; gap: 5px;
    background: rgba(245,158,11,0.15);
    border: 1px solid rgba(245,158,11,0.3);
    color: #FCD34D;
    padding: 3px 12px; border-radius: 20px;
    font-weight: 700; font-size: 0.8rem;
}
.empty-state { text-align: center; padding: 52px 24px; color: var(--muted); }
.empty-state .ei { font-size: 3rem; display: block; margin-bottom: 12px; }

.alert-x {
    padding: 13px 18px;
    border-radius: 10px;
    font-size: 0.875rem;
    margin-bottom: 20px;
    display: flex; align-items: center; gap: 10px;
}
.alert-success-x { background: rgba(16,185,129,0.12); border: 1px solid rgba(16,185,129,0.3); color: #6EE7B7; }
.alert-danger-x  { background: rgba(239,68,68,0.12);  border: 1px solid rgba(239,68,68,0.3);  color: #FCA5A5; }
.alert-info-x    { background: rgba(59,130,246,0.12);  border: 1px solid rgba(59,130,246,0.3);  color: #93C5FD; }

.section-hdr {
    display: flex; justify-content: space-between; align-items: center;
    margin-bottom: 20px;
}
.section-hdr h5 {
    font-size: 1rem; font-weight: 700; letter-spacing: -0.02em;
}
</style>

<!-- ===== NAVBAR HTML ===== -->
<nav class="app-nav">
  <a href="dashboard_<?= $role ?>.php" class="nav-brand">
    <span class="logo">🎓</span> AchieveTrack
  </a>

  <ul class="nav-links" id="navLinks">
    <?php if ($role === 'admin'): ?>
      <li><a href="dashboard_admin.php"   class="<?= ($active_page??'')==='dashboard'?'active':'' ?>"><i class="bi bi-speedometer2"></i>Dashboard</a></li>
      <li><a href="admin_users.php"       class="<?= ($active_page??'')==='users'    ?'active':'' ?>"><i class="bi bi-people"></i>Users</a></li>
      <li><a href="verify.php"            class="<?= ($active_page??'')==='verify'   ?'active':'' ?>"><i class="bi bi-patch-check"></i>Achievements</a></li>
      <li><a href="leaderboard.php"       class="<?= ($active_page??'')==='leader'   ?'active':'' ?>"><i class="bi bi-trophy"></i>Leaderboard</a></li>
    <?php elseif ($role === 'faculty'): ?>
      <li><a href="dashboard_faculty.php" class="<?= ($active_page??'')==='dashboard'?'active':'' ?>"><i class="bi bi-speedometer2"></i>Dashboard</a></li>
      <li><a href="verify.php"            class="<?= ($active_page??'')==='verify'   ?'active':'' ?>"><i class="bi bi-patch-check"></i>Verify</a></li>
      <li><a href="leaderboard.php"       class="<?= ($active_page??'')==='leader'   ?'active':'' ?>"><i class="bi bi-trophy"></i>Leaderboard</a></li>
    <?php elseif ($role === 'student'): ?>
      <li><a href="dashboard_student.php" class="<?= ($active_page??'')==='dashboard'?'active':'' ?>"><i class="bi bi-speedometer2"></i>Dashboard</a></li>
      <li><a href="add_achievement.php"   class="<?= ($active_page??'')==='add'      ?'active':'' ?>"><i class="bi bi-plus-circle"></i>Add</a></li>
      <li><a href="profile.php?id=<?= $uid ?>" class="<?= ($active_page??'')==='profile'?'active':'' ?>"><i class="bi bi-person"></i>Profile</a></li>
      <li><a href="cv.php?id=<?= $uid ?>"      class="<?= ($active_page??'')==='cv'     ?'active':'' ?>"><i class="bi bi-file-person"></i>CV</a></li>
      <li><a href="leaderboard.php"       class="<?= ($active_page??'')==='leader'   ?'active':'' ?>"><i class="bi bi-trophy"></i>Leaderboard</a></li>
    <?php elseif ($role === 'recruiter'): ?>
      <li><a href="dashboard_recruiter.php" class="<?= ($active_page??'')==='dashboard'?'active':'' ?>"><i class="bi bi-speedometer2"></i>Talent Pool</a></li>
      <li><a href="leaderboard.php"         class="<?= ($active_page??'')==='leader'   ?'active':'' ?>"><i class="bi bi-trophy"></i>Leaderboard</a></li>
    <?php endif; ?>
  </ul>

  <div class="nav-right">
    <div class="user-chip">
      <div class="user-avatar"><?= strtoupper(substr($uname,0,1)) ?></div>
      <div>
        <div class="uname"><?= htmlspecialchars($uname) ?></div>
        <div class="urole"><?= $role_icon ?> <?= $role ?></div>
      </div>
    </div>
    <a href="logout.php" class="btn-logout"><i class="bi bi-box-arrow-right"></i> Logout</a>
  </div>
</nav>