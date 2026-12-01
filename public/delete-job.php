<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/helpers/auth.php';require_once __DIR__ . '/../app/helpers/db.php';
$userId=require_auth();$pdo=db();$id=(int)($_GET['id']??0);
$stmt=$pdo->prepare('SELECT j.id FROM jobs j JOIN employer_profiles e ON e.id=j.employer_id WHERE j.id=? AND e.user_id=? AND j.is_deleted=0');$stmt->execute([$id,$userId]);if(!$stmt->fetch()){http_response_code(404);exit('Job not found.');}
if($_SERVER['REQUEST_METHOD']==='POST'){if(!verify_csrf($_POST['csrf_token']??null)){$_SESSION['flash_error']='Invalid request. Please try again.';}else{$stmt=$pdo->prepare('UPDATE jobs SET is_deleted=1,deleted_at=NOW() WHERE id=?');$stmt->execute([$id]);$_SESSION['flash_success']='Job deleted successfully.';}header('Location: employer-home.php');exit;}
function e(string $v):string{return htmlspecialchars($v,ENT_QUOTES,'UTF-8');}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Delete Job — HireSwipe</title><link rel="stylesheet" href="assets/css/app.css"></head><body><main class="page-shell narrow"><section class="form-card"><p class="eyebrow">Confirmation</p><h1>Delete Job</h1><p class="muted">Are you sure you want to delete this job?</p><form method="post" class="form-actions"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><a class="btn secondary" href="employer-home.php">Cancel</a><button class="btn danger" type="submit">Delete Job</button></form></section></main></body></html>
