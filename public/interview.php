<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/db.php';

$userId = require_auth();
$pdo = db();
$role = $_SESSION['active_role'] ?? 'job_seeker';
if (!in_array($role, ['employer', 'job_seeker'], true)) $role = 'job_seeker';

function e(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

if ($role === 'employer') {
    $stmt = $pdo->prepare('SELECT id,company_name FROM employer_profiles WHERE user_id=? AND deleted_at IS NULL LIMIT 1');
    $stmt->execute([$userId]);
    $profile = $stmt->fetch();
    if (!$profile) { header('Location: role-selection.php'); exit; }

    $stmt = $pdo->prepare('SELECT i.id,i.meeting_url,i.status,i.source,i.created_at,j.title,s.name,s.profile_picture_path FROM interviews i JOIN jobs j ON j.id=i.job_id JOIN job_seeker_profiles s ON s.id=i.job_seeker_id WHERE i.employer_id=? ORDER BY i.created_at DESC');
    $stmt->execute([$profile['id']]);
    $rows = $stmt->fetchAll();
} else {
    $stmt = $pdo->prepare('SELECT id,name FROM job_seeker_profiles WHERE user_id=? AND deleted_at IS NULL LIMIT 1');
    $stmt->execute([$userId]);
    $profile = $stmt->fetch();
    if (!$profile) { header('Location: role-selection.php'); exit; }

    $stmt = $pdo->prepare('SELECT i.id,i.meeting_url,i.status,i.source,i.created_at,j.title,e.company_name,e.logo_path FROM interviews i JOIN jobs j ON j.id=i.job_id JOIN employer_profiles e ON e.id=i.employer_id WHERE i.job_seeker_id=? ORDER BY i.created_at DESC');
    $stmt->execute([$profile['id']]);
    $rows = $stmt->fetchAll();
}

$flash = $_SESSION['flash_success'] ?? null; unset($_SESSION['flash_success']);
$error = $_SESSION['flash_error'] ?? null; unset($_SESSION['flash_error']);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Interviews — HireSwipe</title><link rel="stylesheet" href="assets/css/app.css"></head><body>
<header class="topbar"><a class="brand" href="<?=e($role==='employer'?'employer-home.php':'seeker-home.php')?>">Hire<span>Swipe</span></a><nav class="main-nav">
<a href="<?=e($role==='employer'?'employer-home.php':'seeker-home.php')?>">Home</a>
<?php if($role==='job_seeker'):?><a href="apply.php">Apply</a><?php else:?><a href="post-job.php">Post Job</a><a href="employer-search.php">Search</a><?php endif;?>
<a class="active" href="interview.php">Interview</a><a href="profile.php">Profile</a><a href="notifications.php">🔔</a><a href="logout.php">Sign out</a></nav></header>
<main class="page-shell"><section class="hero"><div><p class="eyebrow">Interview</p><h1>Scheduled interviews</h1><p class="muted">Open the external video meeting when it is time to talk.</p></div></section>
<?php if($flash):?><div class="alert success"><?=e($flash)?></div><?php endif;?><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?>
<?php if(!$rows):?><div class="empty-state"><h2>No data found</h2><p>Interviews will appear here after a mutual interest or accepted invitation.</p></div><?php else:?><div class="list-stack"><?php foreach($rows as $row):?><article class="list-card"><div class="list-card-media"><?php if($role==='employer' && !empty($row['profile_picture_path'])):?><img src="<?=e($row['profile_picture_path'])?>" alt="Candidate photo"><?php elseif($role==='job_seeker' && !empty($row['logo_path'])):?><img src="<?=e($row['logo_path'])?>" alt="Company logo"><?php else:?><div class="avatar-placeholder small">👥</div><?php endif;?></div><div class="list-card-body"><div class="card-top"><div><span class="eyebrow">Schedule</span><h2><?=e($role==='employer'?$row['name']:$row['company_name'])?></h2><p class="company-name"><?=e($row['title'])?></p></div><span class="status-badge <?=e($row['status'])?>"><?=e(ucfirst($row['status']))?></span></div><div class="detail-grid compact"><div><strong>Source</strong><span><?=e($row['source']==='mutual_interest'?'Mutual interest':'Accepted invitation')?></span></div><div><strong>Created</strong><span><?=e(date('d M Y, h:i A', strtotime($row['created_at'])))?></span></div></div><div class="row-actions"><a class="btn primary" href="<?=e($row['meeting_url'])?>" target="_blank" rel="noopener noreferrer">Join / Open video call</a></div></div></article><?php endforeach;?></div><?php endif;?></main></body></html>
