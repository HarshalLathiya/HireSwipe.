<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/db.php';
require_once __DIR__ . '/../app/helpers/validation.php';
start_secure_session();
if (current_user_id() !== null) { header('Location: dashboard.php'); exit; }
$errors=[];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!verify_csrf($_POST['csrf_token']??null)) $errors[]='Invalid request. Please try again.';
    else {
        $email=trim((string)($_POST['email']??'')); $phone=trim((string)($_POST['phone']??''));
        $password=(string)($_POST['password']??''); $confirm=(string)($_POST['confirm_password']??'');
        if(!valid_email($email)) $errors[]='Enter a valid email.';
        if(!valid_phone($phone)) $errors[]='Enter a valid phone number.';
        if($password==='') $errors[]='Enter a valid password.';
        if($password!==$confirm) $errors[]='Passwords do not match.';
        if(!$errors){
            $check=db()->prepare('SELECT id FROM users WHERE email=? LIMIT 1');$check->execute([$email]);
            if($check->fetch()) $errors[]='An account with this email already exists.';
            else {
                $otp=(string)random_int(100000,999999);
                $stmt=db()->prepare('INSERT INTO otp_verifications(email,phone,otp_hash,expires_at) VALUES(?,?,?,DATE_ADD(NOW(),INTERVAL 10 MINUTE))');
                $stmt->execute([$email,$phone,password_hash($otp,PASSWORD_DEFAULT)]);
                $_SESSION['pending_registration']=['email'=>$email,'phone'=>$phone,'password_hash'=>password_hash($password,PASSWORD_DEFAULT),'otp_id'=>(int)db()->lastInsertId(),'dev_otp'=>$otp];
                header('Location: verify-otp.php'); exit;
            }
        }
    }
}
function e(string $v):string{return htmlspecialchars($v,ENT_QUOTES,'UTF-8');}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Create account — HireSwipe</title><link rel="stylesheet" href="assets/css/app.css"></head><body><main class="auth-shell"><section class="auth-card"><div class="brand">Hire<span>Swipe</span></div><h1>Create your account</h1><p class="muted">Verify your phone with a one-time code before your account is created.</p><?php foreach($errors as $error):?><div class="alert error"><?=e($error)?></div><?php endforeach;?><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><label>Email<input type="email" name="email" required></label><label>Phone<input type="tel" name="phone" required></label><label>Password<input type="password" name="password" required></label><label>Confirm password<input type="password" name="confirm_password" required></label><button class="btn primary" type="submit">Send OTP</button></form><p class="muted center">Already have an account? <a href="login.php">Sign in</a></p></section></main></body></html>