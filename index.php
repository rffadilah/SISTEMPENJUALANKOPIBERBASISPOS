<?php
// Redirect to dashboard or login
session_start();
if (isset($_SESSION['user'])) {
    header('Location: dashboard.php');
} else {
    header('Location: login.php');
}
exit;
