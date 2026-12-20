<?php
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/auth.php';

logout_admin();
header('Location: ' . BASE_URL . '/admin/login.php');
exit;
