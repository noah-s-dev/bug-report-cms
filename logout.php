<?php
require_once 'config/config.php';

$user = new User();

// Perform logout
$result = $user->logout();

// Set flash message and redirect
setFlashMessage('success', 'You have been logged out successfully.');
redirect('login.php');
?>

