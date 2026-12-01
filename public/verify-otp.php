<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/db.php';
start_secure_session();
if(current_user_id()!==null){header('Location: dashboard.php');exit;}
$pending=$_SESSION['pending_registration']??null;if(!$pending){header('Location: register.php');exit;}
$errors=[];$success=null;
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!verify_csrf($_POST['csrf_token']??null)){$errors[]='Invalid request. Please try again.';}
 else{$otp=trim((string)($_POST['otp']??''));$stmt=db()->prepare('SELECT * FROM otp_verifications WHERE id=? AND email=? AND verified_at IS NULL AND expires_at>=NOW() LIMIT 1');$stmt->execute([$pending['otp_id'],$pending['email']]);$row=$stmt->fetch();
  if(!$row||!password_verify($otp,$row['otp_hash'])){$errors[]='Enter a valid OTP.';if($row)db()->prepare('UPDATE otp_verifications SET attempts=attempts+1 WHERE id=?')->execute([$row['id']]);}
  else{db()->prepare('UPDATE otp_verifications SET verified_at=NOW() WHERE id=?')->execute([$row['id']]);$stmt=db()->prepare('INSERT INTO users(email,phone,password_hash,trial_started_at,trial_ends_at) VALUES(?,?,?,NOW(),DATE_ADD(NOW(),INTERVAL 14 DAY))');$stmt->execute([$pending['email'],$pending['phone'],$pending['password_hash']]);$uid=(int)db()->lastInsertId();db()->prepare('INSERT INTO notification_settings(user_id) VALUES(?)')->execute([$uid]);db()->prepare("INSERT INTO subscriptions(user_id,plan,start_date,end_date) VALUES(?, 'free_trial', NOW(), DATE_ADD(NOW(), INTERVAL 14 DAY))")->execute([$uid]);unset($_SESSION['pending_registration']);login_user($uid);header('Location: role-selection.php');exit;}
 }
}
function e(string $v):string{return htmlspecialchars($v,ENT_QUOTES,'UTF-8');}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Verify OTP — HireSwipe</title><link rel="stylesheet" href="assets/css/app.css"></head><body><main class="auth-shell"><section class="auth-card"><div class="brand">Hire<span>Swipe</span></div><h1>Verify phone number</h1><p class="muted">Enter the 6-digit OTP sent to <?=e($pending['phone'])?>.</p><?php foreach($errors as $error):?><div class="alert error"><?=e($error)?></div><?php endforeach;?><div class="alert success"><strong>Phase 1 test OTP:</strong> <?=e($pending['dev_otp'])?><br><small>For production, connect this verification step to the client's chosen SMS provider.</small></div><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><label>OTP<input name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus></label><button class="btn primary" type="submit">Verify & Create Account</button></form><p class="muted center"><a href="register.php">Start again</a></p></section></main></body></html>