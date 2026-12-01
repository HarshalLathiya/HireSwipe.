<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/db.php';

$userId = require_auth();
$pdo = db();
$stmt = $pdo->prepare('SELECT id FROM employer_profiles WHERE user_id = ? AND deleted_at IS NULL');
$stmt->execute([$userId]);
$hasEmployer = (bool)$stmt->fetch();
$stmt = $pdo->prepare('SELECT id FROM job_seeker_profiles WHERE user_id = ? AND deleted_at IS NULL');
$stmt->execute([$userId]);
$hasSeeker = (bool)$stmt->fetch();

$active = $_SESSION['active_role'] ?? ($hasEmployer ? 'employer' : 'job_seeker');
if ($active === 'employer' && $hasEmployer) { header('Location: employer-home.php'); exit; }
if ($active === 'job_seeker' && $hasSeeker) { header('Location: seeker-home.php'); exit; }
if ($hasEmployer) { $_SESSION['active_role']='employer'; header('Location: employer-home.php'); exit; }
if ($hasSeeker) { $_SESSION['active_role']='job_seeker'; header('Location: seeker-home.php'); exit; }
header('Location: role-selection.php'); exit;
