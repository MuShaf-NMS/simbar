<?php
session_start();

if (isset($_SESSION['admin_login']) && $_SESSION['admin_login'] === true) {
    header('Location: dashboard.php');
} else {
    header('Location: login.php');
}
exit;
