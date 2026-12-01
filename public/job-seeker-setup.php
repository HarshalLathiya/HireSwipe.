<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/db.php';
require_once __DIR__ . '/../app/helpers/validation.php';
require_once __DIR__ . '/../app/helpers/seeker_upload.php';

$userId = require_auth();
start_secure_session();
$config = require __DIR__ . '/../config/app.php';
$pdo = db();

$stmt = $pdo->prepare('SELECT id FROM job_seeker_profiles WHERE user_id = ? AND deleted_at IS NULL LIMIT 1');
$stmt->execute([$userId]);
if ($stmt->fetch()) {
    $_SESSION['active_role'] = 'job_seeker';
    header('Location: dashboard.php');
    exit;
}

$industries = $pdo->query('SELECT id, name FROM industries ORDER BY name')->fetchAll();
$steps = [
    1 => 'Name', 2 => 'Age', 3 => 'Location', 4 => 'Nationality', 5 => 'Qualification',
    6 => 'Tickets', 7 => 'Experience', 8 => 'Expected Salary', 9 => 'Employment Type',
    10 => 'Industries', 11 => 'Profile Picture', 12 => 'CV'
];
$step = max(1, min(12, (int)($_GET['step'] ?? $_POST['step'] ?? 1)));
$errors = [];

if (!isset($_SESSION['job_seeker_setup'])) $_SESSION['job_seeker_setup'] = [];
$draft = &$_SESSION['job_seeker_setup'];

function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }

function save_ticket_files(array &$draft): void {
    $ticketFiles = $_FILES['ticket_pdf'] ?? null;
    if (!$ticketFiles || !isset($ticketFiles['name']) || !is_array($ticketFiles['name'])) return;
    $existing = $draft['ticket_uploads'] ?? [];
    foreach ($ticketFiles['name'] as $i => $name) {
        if (($ticketFiles['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
        $file = [
            'name' => $ticketFiles['name'][$i], 'type' => $ticketFiles['type'][$i] ?? '',
            'tmp_name' => $ticketFiles['tmp_name'][$i], 'error' => $ticketFiles['error'][$i],
            'size' => $ticketFiles['size'][$i] ?? 0,
        ];
        $existing[$i] = save_pdf_upload($file, 5 * 1024 * 1024, 'tickets');
    }
    $draft['ticket_uploads'] = $existing;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $action = $_POST['action'] ?? 'next';
        if ($action === 'back') {
            header('Location: job-seeker-setup.php?step=' . max(1, $step - 1));
            exit;
        }

        try {
            switch ($step) {
                case 1:
                    $value = clean_text((string)($_POST['name'] ?? ''), 255);
                    if ($value === '') $errors[] = 'Enter a valid name.'; else $draft['name'] = $value;
                    break;
                case 2:
                    $age = (int)($_POST['age'] ?? 0);
                    if ($age < 1 || $age > 120) $errors[] = 'Enter a valid age.'; else $draft['age'] = $age;
                    break;
                case 3:
                    $address = clean_text((string)($_POST['address'] ?? ''), 500);
                    $lat = trim((string)($_POST['latitude'] ?? ''));
                    $lng = trim((string)($_POST['longitude'] ?? ''));
                    if ($address === '') $errors[] = 'Enter a valid address.';
                    if (!valid_coordinate($lat, -90, 90)) $errors[] = 'Enter a valid latitude.';
                    if (!valid_coordinate($lng, -180, 180)) $errors[] = 'Enter a valid longitude.';
                    if (!$errors) { $draft['address']=$address; $draft['latitude']=$lat; $draft['longitude']=$lng; }
                    break;
                case 4:
                    $value = clean_text((string)($_POST['nationality'] ?? ''), 150);
                    if ($value === '') $errors[] = 'Enter a valid nationality.'; else $draft['nationality'] = $value;
                    break;
                case 5:
                    $value = clean_text((string)($_POST['qualification'] ?? ''), 255);
                    if ($value === '') $errors[] = 'Enter a valid qualification.'; else $draft['qualification'] = $value;
                    break;
                case 6:
                    $tickets = $_POST['ticket'] ?? [];
                    $cleanTickets = [];
                    foreach ((array)$tickets as $i => $ticket) {
                        $ticket = clean_text((string)$ticket, 255);
                        if ($ticket !== '') $cleanTickets[$i] = $ticket;
                    }
                    if (count($cleanTickets) < 1) {
                        $errors[] = 'Please enter at least one ticket value.';
                    } elseif (count($cleanTickets) > 5) {
                        $errors[] = 'You can enter up to five tickets.';
                    } else {
                        $draft['tickets'] = $cleanTickets;
                        save_ticket_files($draft);
                    }
                    break;
                case 7:
                    $experience = (int)($_POST['experience_years'] ?? -1);
                    $age = (int)($draft['age'] ?? 0);
                    if ($experience < 0) $errors[] = 'Enter a valid experience.';
                    elseif ($experience >= $age) $errors[] = 'Experience should be less than age';
                    else $draft['experience_years'] = $experience;
                    break;
                case 8:
                    $salary = trim((string)($_POST['expected_salary'] ?? ''));
                    if (!valid_decimal($salary)) $errors[] = 'Enter a valid expected salary.'; else $draft['expected_salary'] = number_format((float)$salary, 2, '.', '');
                    break;
                case 9:
                    $allowed = ['Full time','Half time','Casual'];
                    $value = (string)($_POST['employment_type'] ?? '');
                    if (!in_array($value, $allowed, true)) $errors[] = 'Please select an employment type.'; else $draft['employment_type'] = $value;
                    break;
                case 10:
                    $selected = array_values(array_unique(array_map('intval', (array)($_POST['industry_ids'] ?? []))));
                    $validIds = array_map(fn($row) => (int)$row['id'], $industries);
                    $selected = array_values(array_intersect($selected, $validIds));
                    if (!$selected) $errors[] = 'Please select at least one industry.'; else $draft['industry_ids'] = $selected;
                    break;
                case 11:
                    $draft['profile_picture_path'] = save_square_profile_picture($_FILES['profile_picture'] ?? [], (int)$config['upload_max_image_bytes']);
                    break;
                case 12:
                    $cv = save_pdf_upload($_FILES['cv'] ?? [], (int)$config['upload_max_cv_bytes'], 'cvs');
                    $draft['cv_path'] = $cv['path'];
                    $draft['cv_original_name'] = $cv['original_name'];
                    $draft['cv_size'] = $cv['size'];

                    $required = ['name','age','address','latitude','longitude','nationality','qualification','tickets','experience_years','expected_salary','employment_type','industry_ids','profile_picture_path','cv_path'];
                    foreach ($required as $key) if (!isset($draft[$key]) || $draft[$key] === '' || $draft[$key] === []) $errors[] = 'Please complete all required setup steps before finishing.';

                    if (!$errors) {
                        $pdo->beginTransaction();
                        $stmt = $pdo->prepare('INSERT INTO job_seeker_profiles (user_id,name,age,address,latitude,longitude,nationality,qualification,experience_years,expected_salary,employment_type,profile_picture_path,cv_path,cv_original_name) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
                        $stmt->execute([$userId,$draft['name'],$draft['age'],$draft['address'],$draft['latitude'],$draft['longitude'],$draft['nationality'],$draft['qualification'],$draft['experience_years'],$draft['expected_salary'],$draft['employment_type'],$draft['profile_picture_path'],$draft['cv_path'],$draft['cv_original_name']]);
                        $profileId = (int)$pdo->lastInsertId();

                        $industryStmt = $pdo->prepare('INSERT INTO job_seeker_industries (job_seeker_id, industry_id) VALUES (?, ?)');
                        foreach ($draft['industry_ids'] as $industryId) $industryStmt->execute([$profileId, $industryId]);

                        $ticketStmt = $pdo->prepare('INSERT INTO tickets (job_seeker_id,ticket_value,pdf_path) VALUES (?,?,?)');
                        foreach ($draft['tickets'] as $index => $ticketValue) {
                            $pdfPath = $draft['ticket_uploads'][$index]['path'] ?? null;
                            $ticketStmt->execute([$profileId, $ticketValue, $pdfPath]);
                        }
                        $pdo->commit();
                        unset($_SESSION['job_seeker_setup']);
                        $_SESSION['active_role'] = 'job_seeker';
                        $_SESSION['flash_success'] = 'Job seeker profile created successfully!';
                        header('Location: dashboard.php');
                        exit;
                    }
                    break;
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $e instanceof RuntimeException ? $e->getMessage() : 'Something went wrong please try again later.';
        }

        if (!$errors && $step < 12) {
            header('Location: job-seeker-setup.php?step=' . ($step + 1));
            exit;
        }
    }
}

$current = $draft[$step === 1 ? 'name' : ''] ?? '';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($steps[$step]) ?> — HireSwipe</title>
<link rel="stylesheet" href="assets/css/app.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
</head>
<body>
<header class="topbar"><a class="brand" href="dashboard.php">Hire<span>Swipe</span></a><span class="step-label">Job seeker setup · Step <?= $step ?> of 12</span></header>
<main class="setup-shell"><section class="setup-card">
<div class="progress"><span style="width: <?= ($step/12)*100 ?>%"></span></div>
<p class="eyebrow">Job seeker profile</p><h1><?= e($steps[$step]) ?></h1>
<p class="muted">Complete one step at a time. You can go back and edit previous answers.</p>
<?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
<form method="post" enctype="multipart/form-data" class="setup-form">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="step" value="<?= $step ?>">

<?php if ($step === 1): ?>
<label>Name<input type="text" name="name" maxlength="255" value="<?= e((string)($draft['name'] ?? '')) ?>" required autofocus></label>
<?php elseif ($step === 2): ?>
<label>Age<input type="number" name="age" min="1" max="120" step="1" value="<?= e((string)($draft['age'] ?? '')) ?>" required autofocus></label>
<?php elseif ($step === 3): ?>
<label>Address<textarea name="address" rows="3" maxlength="500" required><?= e((string)($draft['address'] ?? '')) ?></textarea></label>
<div class="map-actions"><button type="button" class="btn secondary" id="useLocation">Use my current location</button><span id="locationStatus" class="field-help"></span></div>
<div id="map" class="map-box"></div><div class="grid-2">
<label>Latitude<input id="latitude" type="number" name="latitude" step="any" min="-90" max="90" value="<?= e((string)($draft['latitude'] ?? '')) ?>" required></label>
<label>Longitude<input id="longitude" type="number" name="longitude" step="any" min="-180" max="180" value="<?= e((string)($draft['longitude'] ?? '')) ?>" required></label></div>
<?php elseif ($step === 4): ?>
<label>Nationality<input type="text" name="nationality" maxlength="150" value="<?= e((string)($draft['nationality'] ?? '')) ?>" required autofocus></label>
<?php elseif ($step === 5): ?>
<label>Qualification<input type="text" name="qualification" maxlength="255" value="<?= e((string)($draft['qualification'] ?? '')) ?>" required autofocus></label>
<?php elseif ($step === 6): ?>
<div class="ticket-grid">
<?php for ($i=0;$i<5;$i++): ?><div class="ticket-row">
<label>Ticket <?= $i+1 ?><input type="text" name="ticket[<?= $i ?>]" maxlength="255" value="<?= e((string)($draft['tickets'][$i] ?? '')) ?>" <?= $i===0?'required':'' ?>></label>
<label>Optional PDF<input type="file" name="ticket_pdf[<?= $i ?>]" accept="application/pdf,.pdf"></label>
<?php if (!empty($draft['ticket_uploads'][$i]['original_name'])): ?><span class="field-help">Current file: <?= e($draft['ticket_uploads'][$i]['original_name']) ?></span><?php endif; ?>
</div><?php endfor; ?></div>
<p class="field-help">Enter at least one ticket and up to five. Each ticket may have one PDF attachment.</p>
<?php elseif ($step === 7): ?>
<label>Experience (whole years)<input type="number" name="experience_years" min="0" step="1" value="<?= e((string)($draft['experience_years'] ?? '')) ?>" required autofocus></label>
<p class="field-help">Experience must be less than your age.</p>
<?php elseif ($step === 8): ?>
<label>Expected salary<input type="number" name="expected_salary" min="0" step="0.01" inputmode="decimal" value="<?= e((string)($draft['expected_salary'] ?? '')) ?>" required autofocus></label>
<?php elseif ($step === 9): ?>
<fieldset class="choice-list"><legend>Employment type</legend>
<?php foreach (['Full time','Half time','Casual'] as $option): ?><label class="choice"><input type="radio" name="employment_type" value="<?= e($option) ?>" <?= (($draft['employment_type'] ?? '')===$option?'checked':'') ?> required><span><?= e($option) ?></span></label><?php endforeach; ?>
</fieldset>
<?php elseif ($step === 10): ?>
<fieldset class="choice-list"><legend>Industries you want to work in</legend>
<?php foreach ($industries as $industry): ?><label class="choice"><input type="checkbox" name="industry_ids[]" value="<?= (int)$industry['id'] ?>" <?= in_array((int)$industry['id'], $draft['industry_ids'] ?? [], true)?'checked':'' ?>><span><?= e($industry['name']) ?></span></label><?php endforeach; ?>
</fieldset><p class="field-help">Select at least one industry.</p>
<?php elseif ($step === 11): ?>
<label>Profile picture<input type="file" name="profile_picture" accept="image/jpeg,image/png,.jpg,.jpeg,.png" required></label>
<div class="upload-note"><strong>Picture rules</strong><span>JPG or PNG · maximum 1 MB · processed into a square image.</span></div>
<?php elseif ($step === 12): ?>
<label>CV<input type="file" name="cv" accept="application/pdf,.pdf" required></label>
<div class="upload-note"><strong>CV rules</strong><span>PDF only · maximum 5 MB.</span></div>
<?php endif; ?>

<div class="form-actions">
<?php if ($step > 1): ?><button class="btn secondary" type="submit" name="action" value="back">Back</button><?php else: ?><a class="btn secondary" href="role-selection.php">Cancel</a><?php endif; ?>
<button class="btn primary" type="submit" name="action" value="next"><?= $step===12?'Create Job Seeker Profile':'Next' ?></button>
</div>
</form>
</section></main>

<?php if ($step === 3): ?><script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script><script>
(function(){const lat=document.getElementById('latitude'),lng=document.getElementById('longitude'),status=document.getElementById('locationStatus');const il=parseFloat(lat.value),ig=parseFloat(lng.value);const map=L.map('map').setView(Number.isFinite(il)&&Number.isFinite(ig)?[il,ig]:[20.5937,78.9629],Number.isFinite(il)&&Number.isFinite(ig)?13:5);L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'&copy; OpenStreetMap contributors'}).addTo(map);let marker=null;function setMarker(a,b,z){lat.value=a.toFixed(7);lng.value=b.toFixed(7);if(marker)marker.setLatLng([a,b]);else{marker=L.marker([a,b],{draggable:true}).addTo(map);marker.on('dragend',e=>{const p=e.target.getLatLng();lat.value=p.lat.toFixed(7);lng.value=p.lng.toFixed(7);});}if(z)map.setView([a,b],z);}if(Number.isFinite(il)&&Number.isFinite(ig))setMarker(il,ig,13);map.on('click',e=>{setMarker(e.latlng.lat,e.latlng.lng,14);status.textContent='Map location selected.';});document.getElementById('useLocation').addEventListener('click',()=>{if(!navigator.geolocation){status.textContent='Geolocation is not supported by this browser.';return;}status.textContent='Requesting location…';navigator.geolocation.getCurrentPosition(p=>{setMarker(p.coords.latitude,p.coords.longitude,15);status.textContent='Current location selected.';},()=>status.textContent='Unable to read your current location. Select the point on the map instead.',{enableHighAccuracy:true,timeout:10000});});})();
</script><?php endif; ?>
</body></html>
