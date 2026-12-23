<?php
// ================================================================
// config.php — Database Connection & Global Helper Functions
// ================================================================

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ----------------------------------------------------------------
// DATABASE CONNECTION
// Change port from 3307 to 3306 if your XAMPP uses default port
// --------------------------------------------------------------

$conn = mysqli_connect("127.0.0.1", "root", "1234", "student_tracker_v2", 3307);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (!$conn) {
    die("
    <div style='font-family:monospace;background:#1a1a2e;color:#e94560;padding:30px;border-radius:8px;margin:40px auto;max-width:600px'>
        <h2>❌ Database Connection Failed</h2>
        <p>" . mysqli_connect_error() . "</p>
        <hr style='border-color:#333'>
        <p style='color:#aaa;font-size:0.9em'>
        ✅ Make sure MySQL is running in XAMPP<br>
        ✅ Import <strong>database.sql</strong> in phpMyAdmin<br>
        ✅ Check port: this config uses <strong>3307</strong> — change to 3306 if needed
        </p>
    </div>");
}

// ----------------------------------------------------------------
// SCORE SYSTEM
// ----------------------------------------------------------------
function getScore($type) {
    return [
        'Project'       => 10,
        'Internship'    => 20,
        'Hackathon'     => 15,
        'Certification' => 5,
        'Research'      => 12,
        'Other'         => 3,
    ][$type] ?? 0;
}

function getTotalScore($conn, $student_id) {
    $sid = (int)$student_id;
    $res = mysqli_query($conn,
        "SELECT type FROM achievements WHERE student_id=$sid AND status='Approved'");
    $total = 0;
    while ($r = mysqli_fetch_assoc($res)) $total += getScore($r['type']);
    return $total;
}

// ----------------------------------------------------------------
// BADGE HELPERS
// ----------------------------------------------------------------
function statusBadge($status) {
    $map = ['Pending' => 'warning', 'Approved' => 'success', 'Rejected' => 'danger'];
    $c = $map[$status] ?? 'secondary';
    return "<span class='badge bg-{$c}'>{$status}</span>";
}

function typeBadge($type) {
    $map = [
        'Project'       => 'primary',
        'Internship'    => 'info',
        'Hackathon'     => 'warning',
        'Certification' => 'success',
        'Research'      => 'secondary',
        'Other'         => 'dark',
    ];
    $c = $map[$type] ?? 'secondary';
    return "<span class='badge bg-{$c}'>{$type}</span>";
}

function roleBadge($role) {
    $map = ['admin'=>'danger','faculty'=>'success','student'=>'primary','recruiter'=>'warning'];
    $c = $map[$role] ?? 'secondary';
    return "<span class='badge bg-{$c} text-capitalize'>{$role}</span>";
}

// ----------------------------------------------------------------
// AUTH HELPERS
// ----------------------------------------------------------------
function redirect($url) {
    header("Location: $url");
    exit;
}

// Require login; redirect to login page if not
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        redirect('index.php?error=Please+login+first');
    }
}

// Require specific role(s) — pass string or array
function requireRole($roles) {
    requireLogin();
    if (is_string($roles)) $roles = [$roles];
    if (!in_array($_SESSION['role'], $roles)) {
        redirect('index.php?error=Access+denied');
    }
}

// ----------------------------------------------------------------
// INPUT SANITIZER
// ----------------------------------------------------------------
function clean($conn, $val) {
    return mysqli_real_escape_string($conn, htmlspecialchars(trim($val)));
}

// ----------------------------------------------------------------
// SKILL SUGGESTIONS
// ----------------------------------------------------------------
function getSkillSuggestions($conn, $student_id) {
    $sid = (int)$student_id;
    $res = mysqli_query($conn,
        "SELECT type, COUNT(*) as c FROM achievements
         WHERE student_id=$sid AND status='Approved' GROUP BY type");
    $counts = [];
    while ($r = mysqli_fetch_assoc($res)) $counts[$r['type']] = $r['c'];
    $s = [];
    if (empty($counts['Internship']))                      $s[] = ['💼', 'Add an internship to earn 20 pts and impress recruiters'];
    if (empty($counts['Project']) || $counts['Project']<2) $s[] = ['🛠️', 'Add more projects — aim for at least 2 (10 pts each)'];
    if (empty($counts['Hackathon']))                       $s[] = ['🏆', 'Participate in a hackathon for 15 pts'];
    if (empty($counts['Certification']))                   $s[] = ['📜', 'Earn a certification to show continuous learning (5 pts)'];
    if (empty($counts['Research']))                        $s[] = ['🔬', 'Research papers and publications earn 12 pts'];
    return $s;
}

// ----------------------------------------------------------------
// FILE UPLOAD HELPER
// ----------------------------------------------------------------
function handleFileUpload($file_input, $upload_dir = 'uploads/') {
    if (empty($_FILES[$file_input]['name'])) return ['ok' => true, 'filename' => null];

    $allowed = ['pdf','jpg','jpeg','png','doc','docx'];
    $max_size = 5 * 1024 * 1024; // 5MB

    $original  = basename($_FILES[$file_input]['name']);
    $ext       = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    $tmp       = $_FILES[$file_input]['tmp_name'];
    $size      = $_FILES[$file_input]['size'];

    if (!in_array($ext, $allowed)) {
        return ['ok' => false, 'error' => 'Invalid file type. Allowed: PDF, JPG, PNG, DOC, DOCX'];
    }
    if ($size > $max_size) {
        return ['ok' => false, 'error' => 'File too large. Maximum size is 5MB'];
    }

    // Create unique filename to avoid collisions
    $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $original);
    $dest = rtrim($upload_dir, '/') . '/' . $filename;

    if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

    if (!move_uploaded_file($tmp, $dest)) {
        return ['ok' => false, 'error' => 'Failed to save file. Check folder permissions.'];
    }
    return ['ok' => true, 'filename' => $filename];
}
?>