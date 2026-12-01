<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/helpers/auth.php';

start_secure_session();

if (current_user_id() !== null) {
    header('Location: dashboard.php');
} else {
    header('Location: login.php');
}
exit;
