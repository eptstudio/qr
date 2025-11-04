<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

// Çıkış işlemi
logoutUser();

// Giriş sayfasına yönlendir
header('Location: index.php?success=logout');
exit();
?>