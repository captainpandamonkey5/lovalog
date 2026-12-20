<?php
require_once 'check_auth.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}
requireValidCsrfToken();
session_destroy();
header('Location: index.php');
exit();
