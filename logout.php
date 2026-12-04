<?php
declare(strict_types=1);

require __DIR__ . '/includes/functions.php';

if (!is_post()) {
    redirect(url(customer_logged_in() ? 'account.php' : 'login.php'));
}

csrf_check();

customer_logout_session();

redirect(url('index.php'));
