<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Helpers\Session;
use App\Helpers\ViewHelper;

$base = ViewHelper::getBasePath();
$user = Session::getUser();

if ($user === null) {
    header("Location: {$base}/login.php");
    exit;
}

header("Location: {$base}/dashboard.php");
exit;
