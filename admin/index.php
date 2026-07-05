<?php
require_once __DIR__ . '/../includes/functions.php';

// Redirect to dashboard
header('Location: ' . getBaseUrl() . '/admin/dashboard.php');
exit();
