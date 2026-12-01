<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/db.php';
$userId=require_auth();$pdo=db();
$stmt=$pdo->prepare('SELECT id FROM job_seeker_profiles WHERE user_id=? AND deleted_at IS NULL LIMIT 1');$stmt->execute([$userId]);$seeker=$stmt->fetch();if(!$seeker){header('Location: role-selection.php');exit;}
if($_SERVER['REQUEST_METHOD']!=='POST'||!verify_csrf($_POST['csrf_token']??null)){$_SESSION['flash_error']='Invalid request. Please try again.';header('Location: apply.php?tab=more');exit;}
$jobId=(int)($_POST['job_id']??0);
$stmt=$pdo->prepare('SELECT id FROM jobs WHERE id=? AND is_deleted=0');$stmt->execute([$jobId]);if(!$stmt->fetch()){$_SESSION['flash_error']='Job not found.';header('Location: apply.php?tab=more');exit;}
$stmt=$pdo->prepare('INSERT INTO applications(job_id,job_seeker_id,status) VALUES(?,?,\'applied\') ON DUPLICATE KEY UPDATE job_id=job_id');$stmt->execute([$jobId,$seeker['id']]);
$_SESSION['flash_success']=$stmt->rowCount()>0?'Application submitted successfully!':'You have already applied to this job.';
header('Location: apply.php?tab=applied');exit;
