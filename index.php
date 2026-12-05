<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

try {
    arahkan(sudahMasuk() ? 'dashboard.php' : 'login.php');
} catch (Throwable) {
    layananSementaraTidakTersedia();
}
