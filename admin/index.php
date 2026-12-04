<?php
declare(strict_types=1);
require __DIR__ . '/../includes/functions.php';

if (admin_logged_in()) {
    redirect(url('admin/dashboard.php'));
}
redirect(url('admin/login.php'));
