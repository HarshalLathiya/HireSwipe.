<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/db.php';
require_once __DIR__ . '/../app/helpers/interviews.php';

$userId = require_auth(); $pdo = db();
$stmt=$pdo->prepare('SELECT * FROM employer_profiles WHERE user_id=? AND deleted_at IS NULL LIMIT 1');$stmt->execute([$userId]);$employer=$stmt->fetch();
if(!$employer){header('Location: role-selection.php');exit;}
$jobs=$pdo->prepare('SELECT id,title,employment_type,job_type,workplace_type,experience_required,salary,address,is_deleted FROM jobs WHERE employer_id=? ORDER BY created_at DESC');$jobs->execute([$employer['id']]);$allJobs=$jobs->fetchAll();
$activeJobId=(int)($_GET['job_id'] ?? ($allJobs[0]['id'] ?? 0));
if($activeJobId){$valid=false;foreach($allJobs as $j){if((int)$j['id']===$activeJobId&&!$j['is_deleted']){$valid=true;break;}}if(!$valid){$activeJobId=0;}}
$candidate=null;
if($activeJobId){$stmt=$pdo->prepare("SELECT s.*, GROUP_CONCAT(i.name ORDER BY i.name SEPARATOR ', ') industries FROM job_seeker_profiles s LEFT JOIN job_seeker_industries si ON si.job_seeker_id=s.id LEFT JOIN industries i ON i.id=si.industry_id WHERE s.deleted_at IS NULL AND s.user_id<>? AND NOT EXISTS (SELECT 1 FROM candidate_rejections cr WHERE cr.employer_id=? AND cr.job_seeker_id=s.id) AND NOT EXISTS (SELECT 1 FROM interests ix WHERE ix.job_id=? AND ix.employer_id=? AND ix.job_seeker_id=s.id AND ix.employer_interested=1) GROUP BY s.id ORDER BY s.created_at ASC LIMIT 1");$stmt->execute([$userId,$employer['id'],$activeJobId,$employer['id']]);$candidate=$stmt->fetch();}
function e(string $v):string{return htmlspecialchars($v,ENT_QUOTES,'UTF-8');}
$flash=$_SESSION['flash_success']??null;unset($_SESSION['flash_success']);$error=$_SESSION['flash_error']??null;unset($_SESSION['flash_error']);
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!verify_csrf($_POST['csrf_token']??null)){$_SESSION['flash_error']='Invalid request. Please try again.';header('Location: employer-home.php');exit;}
 $action=$_POST['action']??'';$candidateId=(int)($_POST['candidate_id']??0);$jobId=(int)($_POST['job_id']??0);
 if($action==='reject_candidate'&&$candidateId){$stmt=$pdo->prepare('INSERT IGNORE INTO candidate_rejections (employer_id,job_seeker_id) VALUES (?,?)');$stmt->execute([$employer['id'],$candidateId]);$_SESSION['flash_success']='Candidate rejected and will not be shown again.';}
 elseif($action==='accept_candidate'&&$candidateId&&$jobId){$stmt=$pdo->prepare('SELECT id FROM jobs WHERE id=? AND employer_id=? AND is_deleted=0');$stmt->execute([$jobId,$employer['id']]);if($stmt->fetch()){$stmt=$pdo->prepare('INSERT INTO interests (job_id,employer_id,job_seeker_id,employer_interested) VALUES (?,?,?,1) ON DUPLICATE KEY UPDATE employer_interested=1');$stmt->execute([$jobId,$employer['id'],$candidateId]);$interview=create_interview_if_ready($pdo,$jobId,$employer['id'],$candidateId,'mutual_interest');$_SESSION['flash_success']=$interview?'Mutual interest found. Interview scheduled!':'Candidate interest recorded.';}else{$_SESSION['flash_error']='Select a valid active job.';}}
 header('Location: employer-home.php?job_id='.$jobId);exit;
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Employer Home — HireSwipe</title><link rel="stylesheet" href="assets/css/app.css"></head><body>
<header class="topbar"><a class="brand" href="employer-home.php">Hire<span>Swipe</span></a><nav class="main-nav"><a class="active" href="employer-home.php">Home</a><a href="post-job.php">Post Job</a><a href="employer-search.php">Search</a><a href="interview.php">Interview</a><a href="profile.php">Profile</a><a href="notifications.php">🔔</a><a href="logout.php">Sign out</a></nav></header>
<main class="page-shell">
<?php if($flash):?><div class="alert success"><?=e($flash)?></div><?php endif;?><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?>
<section class="hero"><div><p class="eyebrow">Employer Home</p><h1><?=e($employer['company_name'])?></h1><p class="muted">Discover candidates one at a time. Accept or reject each candidate.</p></div><a class="btn primary" href="post-job.php">+ Post Job</a></section>
<?php if(!$allJobs):?><div class="empty-state"><h2>No active jobs yet</h2><p>Create your first job before reviewing candidates.</p><a class="btn primary" href="post-job.php">Post your first job</a></div>
<?php else:?>
<section class="job-context"><form method="get"><label>Review candidates for job<select name="job_id" onchange="this.form.submit()"><?php foreach($allJobs as $job): if($job['is_deleted'])continue;?><option value="<?=e((string)$job['id'])?>" <?=((int)$job['id']===$activeJobId)?'selected':''?>><?=e($job['title'])?></option><?php endforeach;?></select></label></form></section>
<?php if(!$candidate):?><div class="empty-state"><h2>No data found</h2><p>No more candidates are available for this employer.</p></div>
<?php else:?><article class="candidate-card"><div class="candidate-media"><?php if(!empty($candidate['profile_picture_path'])):?><img src="<?=e($candidate['profile_picture_path'])?>" alt="Profile picture"><?php else:?><div class="avatar-placeholder">👤</div><?php endif;?></div><div class="candidate-body"><span class="eyebrow">Candidate</span><h2><?=e($candidate['name'])?></h2><div class="detail-grid"><div><strong>Age</strong><span><?=e((string)$candidate['age'])?></span></div><div><strong>Industry</strong><span><?=e((string)($candidate['industries']??'Not specified'))?></span></div><div><strong>Employment</strong><span><?=e($candidate['employment_type'])?></span></div><div><strong>Experience</strong><span><?=e((string)$candidate['experience_years'])?> years</span></div><div><strong>Expected salary</strong><span><?=number_format((float)$candidate['expected_salary'],2)?></span></div><div><strong>Location</strong><span><?=e($candidate['address'])?></span></div></div><div class="swipe-actions"><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="candidate_id" value="<?=e((string)$candidate['id'])?>"><input type="hidden" name="job_id" value="<?=e((string)$activeJobId)?>"><button class="btn danger" name="action" value="reject_candidate">Reject</button><button class="btn primary" name="action" value="accept_candidate">Accept</button></form></div></div></article><?php endif;?>
<?php endif;?>
<section class="job-list"><h2>Your jobs</h2><?php foreach($allJobs as $job):?><div class="job-row"><div><strong><?=e($job['title'])?></strong><span><?=e($job['employment_type'])?> · <?=e($job['workplace_type'])?> · <?=number_format((float)$job['salary'],2)?></span></div><div class="row-actions"><a class="text-link" href="edit-job.php?id=<?=e((string)$job['id'])?>">Edit</a><?php if(!$job['is_deleted']):?><a class="text-link danger-text" href="delete-job.php?id=<?=e((string)$job['id'])?>">Delete</a><?php endif;?></div></div><?php endforeach;?></section>
</main></body></html>
