<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$_SESSION = [];
session_destroy();

session_start();
set_flash('success', 'Anda telah logout.');
redirect(BASE_URL . 'index.php');
