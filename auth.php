<?php
require_once 'database.php';

// Redirect jika belum login
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}
?>

