<?php
declare(strict_types=1);
require __DIR__ . '/../includes/functions.php';

if (!is_post()) {
    redirect(url(admin_logged_in() ? 'admin/dashboard.php' : 'admin/login.php'));
}

csrf_check();
admin_logout_session();
redirect(url('admin/login.php'));
