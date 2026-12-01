<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/db.php';
require_once __DIR__ . '/../app/helpers/interviews.php';

$userId = require_auth();
$pdo = db();
$stmt = $pdo->prepare('SELECT id, name FROM job_seeker_profiles WHERE user_id=? AND deleted_at IS NULL LIMIT 1');
$stmt->execute([$userId]);
$seeker = $stmt->fetch();
if (!$seeker) { header('Location: role-selection.php'); exit; }

function e(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
$tab = $_GET['tab'] ?? 'invited';
if (!in_array($tab, ['invited','applied','more'], true)) $tab = 'invited';
$q = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$flash = $_SESSION['flash_success'] ?? null; unset($_SESSION['flash_success']);
$error = $_SESSION['flash_error'] ?? null; unset($_SESSION['flash_error']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $_SESSION['flash_error'] = 'Invalid request. Please try again.';
        header('Location: apply.php?tab=' . urlencode($tab)); exit;
    }
    $action = $_POST['action'] ?? '';
    $invitationId = (int)($_POST['invitation_id'] ?? 0);
    if (in_array($action, ['accept_invitation','decline_invitation'], true) && $invitationId) {
        $status = $action === 'accept_invitation' ? 'accepted' : 'declined';
        $stmt = $pdo->prepare('UPDATE invitations SET status=? WHERE id=? AND job_seeker_id=? AND status=?');
        $stmt->execute([$status, $invitationId, $seeker['id'], 'pending']);
        if ($stmt->rowCount() > 0) {
            if ($status === 'accepted') {
                $stmt2 = $pdo->prepare('SELECT employer_id, job_id FROM invitations WHERE id=? AND job_seeker_id=? LIMIT 1');
                $stmt2->execute([$invitationId, $seeker['id']]);
                $inv = $stmt2->fetch();
                if ($inv) {
                    create_interview_if_ready($pdo, (int)$inv['job_id'], (int)$inv['employer_id'], (int)$seeker['id'], 'accepted_invitation');
                }
            }
            $_SESSION['flash_success'] = $status === 'accepted' ? 'Congratulations! Job accepted!' : 'Application rejected';
        } else {
            $_SESSION['flash_error'] = 'This invitation is no longer pending.';
        }
        header('Location: apply.php?tab=invited'); exit;
    }
}

$rows = [];
$total = 0;
if ($tab === 'invited') {
    $stmt = $pdo->prepare('SELECT i.id,i.status,i.created_at,j.id job_id,j.title,j.employment_type,j.address,j.workplace_type,e.company_name,e.logo_path FROM invitations i JOIN jobs j ON j.id=i.job_id JOIN employer_profiles e ON e.id=i.employer_id WHERE i.job_seeker_id=? AND e.deleted_at IS NULL ORDER BY i.created_at DESC LIMIT ? OFFSET ?');
    $stmt->bindValue(1, $seeker['id'], PDO::PARAM_INT); $stmt->bindValue(2, $perPage, PDO::PARAM_INT); $stmt->bindValue(3, $offset, PDO::PARAM_INT); $stmt->execute(); $rows = $stmt->fetchAll();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM invitations WHERE job_seeker_id=?'); $stmt->execute([$seeker['id']]); $total = (int)$stmt->fetchColumn();
} elseif ($tab === 'applied') {
    $sql = 'SELECT a.id,a.status,a.created_at,j.id job_id,j.title,j.employment_type,j.address,j.workplace_type,e.company_name,e.logo_path FROM applications a JOIN jobs j ON j.id=a.job_id JOIN employer_profiles e ON e.id=j.employer_id WHERE a.job_seeker_id=? AND e.deleted_at IS NULL';
    $params = [$seeker['id']];
    if ($q !== '') { $sql .= ' AND (j.title LIKE ? OR e.company_name LIKE ?)'; $params[] = '%' . $q . '%'; $params[] = '%' . $q . '%'; }
    $sql .= ' ORDER BY a.created_at DESC LIMIT ? OFFSET ?';
    $stmt = $pdo->prepare($sql); foreach ($params as $i => $v) $stmt->bindValue($i+1, $v); $stmt->bindValue(count($params)+1, $perPage, PDO::PARAM_INT); $stmt->bindValue(count($params)+2, $offset, PDO::PARAM_INT); $stmt->execute(); $rows=$stmt->fetchAll();
    $countSql='SELECT COUNT(*) FROM applications a JOIN jobs j ON j.id=a.job_id JOIN employer_profiles e ON e.id=j.employer_id WHERE a.job_seeker_id=? AND e.deleted_at IS NULL'; $countParams=[$seeker['id']];
    if($q!==''){ $countSql.=' AND (j.title LIKE ? OR e.company_name LIKE ?)'; $countParams[]='%'.$q.'%';$countParams[]='%'.$q.'%'; }
    $stmt=$pdo->prepare($countSql);$stmt->execute($countParams);$total=(int)$stmt->fetchColumn();
} else {
    $sql = 'SELECT j.id,j.title,j.employment_type,j.job_type,j.workplace_type,j.experience_required,j.salary,j.address,j.description,e.company_name,e.logo_path FROM jobs j JOIN employer_profiles e ON e.id=j.employer_id WHERE j.is_deleted=0 AND e.deleted_at IS NULL AND NOT EXISTS (SELECT 1 FROM job_rejections r WHERE r.job_id=j.id AND r.job_seeker_id=?) AND NOT EXISTS (SELECT 1 FROM applications a WHERE a.job_id=j.id AND a.job_seeker_id=?)';
    $params=[$seeker['id']];
    if($q!==''){ $sql.=' AND (j.title LIKE ? OR e.company_name LIKE ? OR j.description LIKE ?)';$like='%'.$q.'%';$params[]=$like;$params[]=$like;$params[]=$like; }
    $sql.=' ORDER BY j.created_at DESC LIMIT ? OFFSET ?';
    $stmt=$pdo->prepare($sql);foreach($params as $i=>$v)$stmt->bindValue($i+1,$v);$stmt->bindValue(count($params)+1,$perPage,PDO::PARAM_INT);$stmt->bindValue(count($params)+2,$offset,PDO::PARAM_INT);$stmt->execute();$rows=$stmt->fetchAll();
    $countSql='SELECT COUNT(*) FROM jobs j JOIN employer_profiles e ON e.id=j.employer_id WHERE j.is_deleted=0 AND e.deleted_at IS NULL AND NOT EXISTS (SELECT 1 FROM job_rejections r WHERE r.job_id=j.id AND r.job_seeker_id=?) AND NOT EXISTS (SELECT 1 FROM applications a WHERE a.job_id=j.id AND a.job_seeker_id=?)';$countParams=[$seeker['id']];
    if($q!==''){ $countSql.=' AND (j.title LIKE ? OR e.company_name LIKE ? OR j.description LIKE ?)';$like='%'.$q.'%';$countParams[]=$like;$countParams[]=$like;$countParams[]=$like; }
    $stmt=$pdo->prepare($countSql);$stmt->execute($countParams);$total=(int)$stmt->fetchColumn();
}
$totalPages=max(1,(int)ceil($total/$perPage));
function page_url(string $tab,string $q,int $page):string{return 'apply.php?tab='.urlencode($tab).'&q='.urlencode($q).'&page='.$page;}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Apply — HireSwipe</title><link rel="stylesheet" href="assets/css/app.css"></head><body>
<header class="topbar"><a class="brand" href="seeker-home.php">Hire<span>Swipe</span></a><nav class="main-nav"><a href="seeker-home.php">Home</a><a class="active" href="apply.php">Apply</a><a href="interview.php">Interview</a><a href="profile.php">Profile</a><a href="notifications.php">🔔</a><a href="logout.php">Sign out</a></nav></header>
<main class="page-shell"><section class="hero"><div><p class="eyebrow">Job Seeker</p><h1>Apply</h1><p class="muted">Manage invitations, applications and discover more jobs.</p></div></section>
<?php if($flash):?><div class="alert success"><?=e($flash)?></div><?php endif;?><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?>
<div class="tabs"><a class="tab <?= $tab==='invited'?'active':'' ?>" href="<?=e(page_url('invited','',1))?>">Invited</a><a class="tab <?= $tab==='applied'?'active':'' ?>" href="<?=e(page_url('applied',$q,1))?>">Applied</a><a class="tab <?= $tab==='more'?'active':'' ?>" href="<?=e(page_url('more',$q,1))?>">More jobs for you</a></div>
<?php if($tab!=='invited'):?><form class="search-bar" method="get" id="jobSearch"><input type="hidden" name="tab" value="<?=e($tab)?>"><input type="search" name="q" id="jobKeyword" value="<?=e($q)?>" placeholder="Search jobs by keyword..."><button class="btn secondary" type="submit">Search</button></form><?php endif;?>
<?php if(!$rows):?><div class="empty-state"><h2>No data found</h2><p><?= $tab==='invited'?'You have no invitations.':($tab==='applied'?'You have not applied to any jobs yet.':'No jobs match your search.') ?></p></div><?php else:?>
<div class="list-stack"><?php foreach($rows as $row):?><article class="list-card"><div class="list-card-media"><?php if(!empty($row['logo_path'])):?><img src="<?=e($row['logo_path'])?>" alt="Company logo"><?php else:?><div class="avatar-placeholder small">🏢</div><?php endif;?></div><div class="list-card-body"><div class="card-top"><div><span class="eyebrow"><?=e($tab==='invited'?'Invitation':($tab==='applied'?'Applied job':'Job'))?></span><h2><?=e($row['title'])?></h2><p class="company-name"><?=e($row['company_name'])?></p></div><span class="status-badge <?=e((string)($row['status']??'available'))?>"><?=e(ucfirst((string)($row['status']??'Available')))?></span></div><div class="detail-grid compact"><div><strong>Employment</strong><span><?=e($row['employment_type'])?></span></div><div><strong>Location</strong><span><?=e($row['address'])?></span></div><div><strong>Workplace</strong><span><?=e($row['workplace_type']??'—')?></span></div></div><?php if($tab==='invited' && $row['status']==='pending'):?><div class="row-actions"><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="invitation_id" value="<?=e((string)$row['id'])?>"><button class="btn danger" name="action" value="decline_invitation">Decline</button><button class="btn primary" name="action" value="accept_invitation">Accept</button></form></div><?php elseif($tab==='more'):?><div class="row-actions"><form method="post" action="apply-job.php"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="job_id" value="<?=e((string)$row['id'])?>"><button class="btn primary">Apply</button></form></div><?php endif;?></div></article><?php endforeach;?></div>
<?php if($totalPages>1):?><nav class="pagination" aria-label="Pagination"><?php if($page>1):?><a href="<?=e(page_url($tab,$q,$page-1))?>">← Previous</a><?php endif;?><span>Page <?=e((string)$page)?> of <?=e((string)$totalPages)?></span><?php if($page<$totalPages):?><a href="<?=e(page_url($tab,$q,$page+1))?>">Next →</a><?php endif;?></nav><?php endif;?>
<?php endif;?></main><script>
const search=document.getElementById('jobKeyword');if(search){let timer;search.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(()=>document.getElementById('jobSearch').requestSubmit(),450);});}
</script></body></html>
