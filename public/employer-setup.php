<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/db.php';
require_once __DIR__ . '/../app/helpers/validation.php';
require_once __DIR__ . '/../app/helpers/upload.php';

$userId = require_auth();
start_secure_session();

$config = require __DIR__ . '/../config/app.php';
$pdo = db();

$stmt = $pdo->prepare('SELECT id FROM employer_profiles WHERE user_id = ? AND deleted_at IS NULL LIMIT 1');
$stmt->execute([$userId]);
if ($stmt->fetch()) {
    $_SESSION['active_role'] = 'employer';
    header('Location: dashboard.php');
    exit;
}

$stmt = $pdo->query('SELECT id, name FROM industries ORDER BY name');
$industries = $stmt->fetchAll();

$steps = [
    1 => ['title' => 'Company Name', 'key' => 'company_name'],
    2 => ['title' => 'Location', 'key' => 'location'],
    3 => ['title' => 'Industry', 'key' => 'industry_id'],
    4 => ['title' => 'Position', 'key' => 'position'],
    5 => ['title' => 'Employment Type', 'key' => 'employment_type'],
    6 => ['title' => 'Salary', 'key' => 'salary'],
    7 => ['title' => 'Job Detail', 'key' => 'job_detail'],
    8 => ['title' => 'Company Logo', 'key' => 'logo'],
];

$step = max(1, min(8, (int)($_GET['step'] ?? $_POST['step'] ?? 1)));
$errors = [];

if (!isset($_SESSION['employer_setup'])) {
    $_SESSION['employer_setup'] = [];
}
$draft = &$_SESSION['employer_setup'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $action = $_POST['action'] ?? 'next';

        if ($action === 'back') {
            $previous = max(1, $step - 1);
            header('Location: employer-setup.php?step=' . $previous);
            exit;
        }

        if ($step === 1) {
            $value = clean_text((string)($_POST['company_name'] ?? ''), 255);
            if ($value === '') $errors[] = 'Company name is required.';
            else $draft['company_name'] = $value;
        } elseif ($step === 2) {
            $address = clean_text((string)($_POST['address'] ?? ''), 500);
            $lat = trim((string)($_POST['latitude'] ?? ''));
            $lng = trim((string)($_POST['longitude'] ?? ''));

            if ($address === '') $errors[] = 'Address is required.';
            if (!valid_coordinate($lat, -90, 90)) $errors[] = 'Latitude must be between -90 and 90.';
            if (!valid_coordinate($lng, -180, 180)) $errors[] = 'Longitude must be between -180 and 180.';

            if (!$errors) {
                $draft['address'] = $address;
                $draft['latitude'] = $lat;
                $draft['longitude'] = $lng;
            }
        } elseif ($step === 3) {
            $industryId = (int)($_POST['industry_id'] ?? 0);
            $validIndustry = false;
            foreach ($industries as $industry) {
                if ((int)$industry['id'] === $industryId) {
                    $validIndustry = true;
                    break;
                }
            }
            if (!$validIndustry) $errors[] = 'Please select an industry.';
            else $draft['industry_id'] = $industryId;
        } elseif ($step === 4) {
            $value = clean_text((string)($_POST['position'] ?? ''), 255);
            if ($value === '') $errors[] = 'Position is required.';
            else $draft['position'] = $value;
        } elseif ($step === 5) {
            $allowed = ['Full time', 'Part time', 'Internship'];
            $value = (string)($_POST['employment_type'] ?? '');
            if (!in_array($value, $allowed, true)) $errors[] = 'Please select an employment type.';
            else $draft['employment_type'] = $value;
        } elseif ($step === 6) {
            $value = trim((string)($_POST['salary'] ?? ''));
            if (!valid_decimal($value)) $errors[] = 'Enter a valid salary amount.';
            else $draft['salary'] = number_format((float)$value, 2, '.', '');
        } elseif ($step === 7) {
            $value = trim((string)($_POST['job_detail'] ?? ''));
            if ($value === '') $errors[] = 'Job detail is required.';
            elseif (mb_strlen($value) > 5000) $errors[] = 'Job detail must be 5000 characters or fewer.';
            else $draft['job_detail'] = $value;
        } elseif ($step === 8) {
            if (!isset($_FILES['logo'])) {
                $errors[] = 'Company logo is required.';
            } else {
                $uploadError = validate_image_upload($_FILES['logo'], (int)$config['upload_max_image_bytes']);
                if ($uploadError !== null) {
                    $errors[] = $uploadError;
                }
            }

            if (!$errors) {
                try {
                    $logoPath = save_company_logo($_FILES['logo'], (int)$config['upload_max_image_bytes']);

                    $pdo->beginTransaction();
                    $stmt = $pdo->prepare(
                        'INSERT INTO employer_profiles
                        (user_id, company_name, address, latitude, longitude, industry_id, position,
                         employment_type, salary, job_detail, logo_path)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );
                    $stmt->execute([
                        $userId,
                        $draft['company_name'],
                        $draft['address'],
                        $draft['latitude'],
                        $draft['longitude'],
                        $draft['industry_id'],
                        $draft['position'],
                        $draft['employment_type'],
                        $draft['salary'],
                        $draft['job_detail'],
                        $logoPath,
                    ]);
                    $pdo->commit();

                    unset($_SESSION['employer_setup']);
                    $_SESSION['active_role'] = 'employer';
                    $_SESSION['flash_success'] = 'Employer profile created successfully!';
                    header('Location: dashboard.php');
                    exit;
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $errors[] = 'Unable to save the employer profile. Please try again.';
                }
            }
        }

        if (!$errors && $step < 8) {
            header('Location: employer-setup.php?step=' . ($step + 1));
            exit;
        }
    }
}

$current = $draft[$steps[$step]['key']] ?? '';

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($steps[$step]['title']) ?> — HireSwipe</title>
<link rel="stylesheet" href="assets/css/app.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="dashboard.php">Hire<span>Swipe</span></a>
    <span class="step-label">Employer setup · Step <?= $step ?> of 8</span>
</header>

<main class="setup-shell">
<section class="setup-card">
    <div class="progress"><span style="width: <?= ($step / 8) * 100 ?>%"></span></div>
    <p class="eyebrow">Employer profile</p>
    <h1><?= e($steps[$step]['title']) ?></h1>
    <p class="muted">Complete one step at a time. You can go back and edit previous answers.</p>

    <?php foreach ($errors as $error): ?>
        <div class="alert error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post" enctype="multipart/form-data" class="setup-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="step" value="<?= $step ?>">

        <?php if ($step === 1): ?>
            <label>Company name
                <input type="text" name="company_name" maxlength="255" value="<?= e((string)$current) ?>" required autofocus>
            </label>
            <p class="field-help">Enter the company or organisation name that candidates will see.</p>

        <?php elseif ($step === 2): ?>
            <label>Address
                <textarea name="address" rows="3" maxlength="500" required><?= e((string)($draft['address'] ?? '')) ?></textarea>
            </label>
            <div class="map-actions">
                <button type="button" class="btn secondary" id="useLocation">Use my current location</button>
                <span id="locationStatus" class="field-help"></span>
            </div>
            <div id="map" class="map-box"></div>
            <div class="grid-2">
                <label>Latitude
                    <input id="latitude" type="number" name="latitude" step="any" min="-90" max="90"
                           value="<?= e((string)($draft['latitude'] ?? '')) ?>" required>
                </label>
                <label>Longitude
                    <input id="longitude" type="number" name="longitude" step="any" min="-180" max="180"
                           value="<?= e((string)($draft['longitude'] ?? '')) ?>" required>
                </label>
            </div>
            <p class="field-help">Click the map to place the company marker, or use your browser location if appropriate.</p>

        <?php elseif ($step === 3): ?>
            <label>Industry
                <select name="industry_id" required>
                    <option value="">Select industry</option>
                    <?php foreach ($industries as $industry): ?>
                        <option value="<?= (int)$industry['id'] ?>" <?= ((int)($draft['industry_id'] ?? 0) === (int)$industry['id']) ? 'selected' : '' ?>>
                            <?= e($industry['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

        <?php elseif ($step === 4): ?>
            <label>Position
                <input type="text" name="position" maxlength="255" value="<?= e((string)$current) ?>" placeholder="e.g. Software Developer" required autofocus>
            </label>

        <?php elseif ($step === 5): ?>
            <fieldset class="choice-list">
                <legend>Employment type</legend>
                <?php foreach (['Full time', 'Part time', 'Internship'] as $option): ?>
                    <label class="choice">
                        <input type="radio" name="employment_type" value="<?= e($option) ?>"
                            <?= (($draft['employment_type'] ?? '') === $option) ? 'checked' : '' ?> required>
                        <span><?= e($option) ?></span>
                    </label>
                <?php endforeach; ?>
            </fieldset>

        <?php elseif ($step === 6): ?>
            <label>Salary
                <input type="number" name="salary" min="0" step="0.01" inputmode="decimal"
                       value="<?= e((string)($draft['salary'] ?? '')) ?>" placeholder="e.g. 75000" required autofocus>
            </label>
            <p class="field-help">Enter the numeric salary amount. The value will be stored as a decimal.</p>

        <?php elseif ($step === 7): ?>
            <label>Job detail
                <textarea name="job_detail" rows="8" maxlength="5000" required autofocus><?= e((string)$current) ?></textarea>
            </label>
            <p class="field-help">Describe the company/job context that should be visible in the employer profile.</p>

        <?php elseif ($step === 8): ?>
            <label>Company logo
                <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
            </label>
            <div class="upload-note">
                <strong>Upload rules</strong>
                <span>JPG, PNG or WebP · maximum 1 MB</span>
            </div>
        <?php endif; ?>

        <div class="form-actions">
            <?php if ($step > 1): ?>
                <button class="btn secondary" type="submit" name="action" value="back">Back</button>
            <?php else: ?>
                <a class="btn secondary" href="role-selection.php">Cancel</a>
            <?php endif; ?>

            <button class="btn primary" type="submit" name="action" value="next">
                <?= $step === 8 ? 'Create Employer Profile' : 'Next' ?>
            </button>
        </div>
    </form>
</section>
</main>

<?php if ($step === 2): ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const status = document.getElementById('locationStatus');
    const initialLat = parseFloat(latInput.value);
    const initialLng = parseFloat(lngInput.value);
    const defaultCenter = [20.5937, 78.9629];

    const map = L.map('map').setView(
        Number.isFinite(initialLat) && Number.isFinite(initialLng) ? [initialLat, initialLng] : defaultCenter,
        Number.isFinite(initialLat) && Number.isFinite(initialLng) ? 13 : 5
    );

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    let marker = null;

    function setMarker(lat, lng, zoom) {
        latInput.value = lat.toFixed(7);
        lngInput.value = lng.toFixed(7);

        if (marker) {
            marker.setLatLng([lat, lng]);
        } else {
            marker = L.marker([lat, lng], {draggable: true}).addTo(map);
            marker.on('dragend', function (event) {
                const pos = event.target.getLatLng();
                latInput.value = pos.lat.toFixed(7);
                lngInput.value = pos.lng.toFixed(7);
            });
        }

        if (zoom) map.setView([lat, lng], zoom);
    }

    if (Number.isFinite(initialLat) && Number.isFinite(initialLng)) {
        setMarker(initialLat, initialLng, 13);
    }

    map.on('click', function (event) {
        setMarker(event.latlng.lat, event.latlng.lng, 14);
        status.textContent = 'Map location selected.';
    });

    document.getElementById('useLocation').addEventListener('click', function () {
        if (!navigator.geolocation) {
            status.textContent = 'Geolocation is not supported by this browser.';
            return;
        }

        status.textContent = 'Requesting location…';

        navigator.geolocation.getCurrentPosition(
            function (position) {
                setMarker(position.coords.latitude, position.coords.longitude, 15);
                status.textContent = 'Current location selected.';
            },
            function () {
                status.textContent = 'Unable to read your current location. Select the point on the map instead.';
            },
            {enableHighAccuracy: true, timeout: 10000}
        );
    });

    [latInput, lngInput].forEach(function (input) {
        input.addEventListener('change', function () {
            const lat = parseFloat(latInput.value);
            const lng = parseFloat(lngInput.value);
            if (Number.isFinite(lat) && Number.isFinite(lng)) {
                setMarker(lat, lng, 13);
            }
        });
    });
})();
</script>
<?php endif; ?>
</body>
</html>
