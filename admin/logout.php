<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

session_unset();
session_destroy();
redirect(admin_url('index.php'));
