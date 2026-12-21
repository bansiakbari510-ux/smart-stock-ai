<?php
require_once dirname(__DIR__) . '/config/config.php';

// Public registration has been removed/disabled. Redirect to login.
header("Location: " . BASE_URL . "auth/login.php");
exit();
