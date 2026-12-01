<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/db.php';
require_once __DIR__ . '/../app/helpers/validation.php';

$userId = require_auth();
$pdo = db();

$stmt = $pdo->prepare('SELECT id, company_name, position FROM employer_profiles WHERE user_id = ? AND deleted_at IS NULL LIMIT 1');
$stmt->execute([$userId]);
$employer = $stmt->fetch();
if (!$employer) {
    header('Location: role-selection.php'); exit;
}

$employmentTypes = ['Full time','Part time','Casual','Contract','Temporary','Internship','Volunteer','Other'];
$jobTypes = $employmentTypes;
$workplaceTypes = ['On-site','Hybrid','Remote'];
$errors = [];

function e(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $title = clean_text((string)($_POST['title'] ?? ''), 255);
        $employment = (string)($_POST['employment_type'] ?? '');
        $experience = trim((string)($_POST['experience_required'] ?? ''));
        $salary = trim((string)($_POST['salary'] ?? ''));
        $address = clean_text((string)($_POST['address'] ?? ''), 500);
        $lat = trim((string)($_POST['latitude'] ?? ''));
        $lng = trim((string)($_POST['longitude'] ?? ''));
        $jobType = (string)($_POST['job_type'] ?? '');
        $workplace = (string)($_POST['workplace_type'] ?? '');
        $description = trim((string)($_POST['description'] ?? ''));

        if ($title === '') $errors[] = 'Enter a valid job title.';
        if (!in_array($employment, $employmentTypes, true)) $errors[] = 'Select a valid employment type.';
        if (!valid_decimal($experience) || (float)$experience < 0) $errors[] = 'Enter a valid experience requirement.';
        if (!valid_decimal($salary)) $errors[] = 'Enter a valid expected salary.';
        if ($address === '') $errors[] = 'Job location is required.';
        if (!valid_coordinate($lat, -90, 90)) $errors[] = 'Latitude must be between -90 and 90.';
        if (!valid_coordinate($lng, -180, 180)) $errors[] = 'Longitude must be between -180 and 180.';
        if (!in_array($jobType, $jobTypes, true)) $errors[] = 'Select a valid job type.';
        if (!in_array($workplace, $workplaceTypes, true)) $errors[] = 'Select a valid workplace type.';
        if (mb_strlen($description) > 5000) $errors[] = 'Description must be 5000 characters or fewer.';

        if (!$errors) {
            $stmt = $pdo->prepare('INSERT INTO jobs (employer_id,title,description,position,employment_type,job_type,workplace_type,experience_required,salary,address,latitude,longitude) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
            $stmt->execute([
                $employer['id'], $title, $description, $employer['position'], $employment, $jobType,
                $workplace, $experience, $salary, $address, $lat, $lng
            ]);
            $_SESSION['flash_success'] = 'Job created successfully!';
            header('Location: employer-home.php'); exit;
        }
    }
}
?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Post Job — HireSwipe</title><link rel="stylesheet" href="assets/css/app.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
</head><body>
<header class="topbar"><a class="brand" href="employer-home.php">Hire<span>Swipe</span></a><a class="text-link" href="employer-home.php">Back to Home</a></header>
<main class="page-shell narrow">
<section class="form-card"><p class="eyebrow">Employer</p><h1>Post Job</h1><p class="muted">Create a job candidates can discover and apply to.</p>
<?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
<form method="post" class="setup-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<label>Company name<input type="text" value="<?= e($employer['company_name']) ?>" disabled></label>
<label>Job title<input name="title" maxlength="255" value="<?= e((string)($_POST['title'] ?? '')) ?>" required autofocus></label>
<div class="grid-2">
<label>Employment type<select name="employment_type" required><option value="">Select</option><?php foreach($employmentTypes as $v): ?><option <?= (($_POST['employment_type'] ?? '') === $v) ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
<label>Experience required (years)<input type="number" name="experience_required" min="0" step="1" value="<?= e((string)($_POST['experience_required'] ?? '')) ?>" required></label>
</div>
<div class="grid-2">
<label>Expected salary<input type="number" name="salary" min="0" step="0.01" value="<?= e((string)($_POST['salary'] ?? '')) ?>" required></label>
<label>Job type<select name="job_type" required><option value="">Select</option><?php foreach($jobTypes as $v): ?><option <?= (($_POST['job_type'] ?? '') === $v) ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
</div>
<label>Workplace type<select name="workplace_type" required><option value="">Select</option><?php foreach($workplaceTypes as $v): ?><option <?= (($_POST['workplace_type'] ?? '') === $v) ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
<label>Job location / address<textarea name="address" rows="3" maxlength="500" required><?= e((string)($_POST['address'] ?? '')) ?></textarea></label>
<div id="job-map" class="map-box"></div>
<div class="grid-2"><label>Latitude<input id="latitude" type="number" name="latitude" step="any" min="-90" max="90" value="<?= e((string)($_POST['latitude'] ?? '')) ?>" required></label><label>Longitude<input id="longitude" type="number" name="longitude" step="any" min="-180" max="180" value="<?= e((string)($_POST['longitude'] ?? '')) ?>" required></label></div>
<p class="field-help">Click the map to set the job pin, or enter coordinates directly.</p>
<label>Description<textarea name="description" rows="7" maxlength="5000" placeholder="Describe the role, responsibilities and requirements."><?= e((string)($_POST['description'] ?? '')) ?></textarea></label>
<div class="form-actions"><a class="btn secondary" href="employer-home.php">Cancel</a><button class="btn primary" type="submit">Create Job</button></div>
</form></section></main>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script><script>
(function(){const la=document.getElementById('latitude'),lo=document.getElementById('longitude');const a=parseFloat(la.value),b=parseFloat(lo.value);const map=L.map('job-map').setView(Number.isFinite(a)&&Number.isFinite(b)?[a,b]:[20.5937,78.9629],Number.isFinite(a)&&Number.isFinite(b)?13:5);L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'&copy; OpenStreetMap contributors'}).addTo(map);let m=null;function set(lat,lng,z){la.value=lat.toFixed(7);lo.value=lng.toFixed(7);if(m)m.setLatLng([lat,lng]);else{m=L.marker([lat,lng],{draggable:true}).addTo(map);m.on('dragend',e=>{la.value=e.target.getLatLng().lat.toFixed(7);lo.value=e.target.getLatLng().lng.toFixed(7);});}if(z)map.setView([lat,lng],z);}if(Number.isFinite(a)&&Number.isFinite(b))set(a,b,13);map.on('click',e=>set(e.latlng.lat,e.latlng.lng,14));})();
</script></body></html>
