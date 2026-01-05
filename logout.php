<?php
require_once __DIR__ . '/components/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: home.php');
    exit;
}

$token = $_POST['csrf_token'] ?? '';
if (!verify_csrf($token)) {
    // invalid request
    flash('Invalid logout request', 'error');
    header('Location: home.php');
    exit;
}

session_unset();
session_destroy();
session_start(); // start a new session so flash can be set
flash('You have been logged out', 'success');
header('Location: login.php');
exit;