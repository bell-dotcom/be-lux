<?php
// Start session if not started yet
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function esc($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function flash(string $message, string $type = 'info') {
    if (!isset($_SESSION['_flash_messages'])) $_SESSION['_flash_messages'] = [];
    $_SESSION['_flash_messages'][] = ['msg' => $message, 'type' => $type];
}

function get_flash(): array {
    $msgs = $_SESSION['_flash_messages'] ?? [];
    unset($_SESSION['_flash_messages']);
    return $msgs;
}

function csrf_token(): string {
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function verify_csrf($token = null): bool {
    if (!$token) return false;
    if (!isset($_SESSION['_csrf_token'])) return false;
    return hash_equals($_SESSION['_csrf_token'], (string)$token);
}