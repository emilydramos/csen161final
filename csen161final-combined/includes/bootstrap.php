<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
}
require_once __DIR__ . '/db.php';
function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$configPath = dirname(__DIR__) . '/sqlite-config.php';
$config = is_file($configPath) ? require $configPath : ['preview' => false];
$preview = !empty($config['preview']);
$types = ['Library', 'Café', 'Campus Lounge', 'Garden', 'Other'];
$noiseLevels = ['Quiet', 'Moderate', 'Lively'];
function imageForType(string $type): string {
    if ($type === 'Garden') return 'assets/garden.svg';
    if ($type === 'Café') return 'assets/cafe.svg';
    return 'assets/library.svg';
}
function universities(bool $preview): array {
    if ($preview) return [['id' => 1, 'name' => 'Santa Clara University']];
    return db()->query('SELECT id, name FROM universities ORDER BY name')->fetchAll();
}
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
