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

if ($hasEmployer && $hasSeeker) {
    header('Location: dashboard.php');
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Choose role — HireSwipe</title>
<link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<main class="page-shell">
<section class="role-page">
<div class="brand">Hire<span>Swipe</span></div>
<h1>What are you looking for?</h1>
<p class="muted">Choose a role to start your profile setup.</p>
<div class="role-grid">
<?php if (!$hasEmployer): ?>
<a class="role-card" href="employer-setup.php">
<div class="role-icon">🏢</div>
<h2>Looking for an Employee</h2>
<p>Create an employer profile, post jobs and discover candidates.</p>
</a>
<?php endif; ?>
<?php if (!$hasSeeker): ?>
<a class="role-card" href="job-seeker-setup.php">
<div class="role-icon">👤</div>
<h2>Looking for Work</h2>
<p>Create a job seeker profile, discover jobs and apply.</p>
</a>
<?php endif; ?>
</div>
</section>
</main>
</body>
</html>
