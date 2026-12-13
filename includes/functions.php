<?php
require_once __DIR__ . '/../config/db.php';

ini_set('display_errors', '1');
error_reporting(E_ALL);
set_exception_handler(function ($ex) {
    http_response_code(500);
    echo '<div style="font-family:Arial;max-width:800px;margin:40px auto;padding:20px;border:2px solid #dc2626;border-radius:10px;background:#fef2f2">'
       . '<h2 style="color:#dc2626;margin-top:0">Error found</h2>'
       . '<p><strong>' . htmlspecialchars($ex->getMessage()) . '</strong></p>'
       . '<p>File: ' . htmlspecialchars(basename($ex->getFile())) . ' &nbsp; Line: ' . (int)$ex->getLine() . '</p></div>';
    exit;
});

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $ex) {
            http_response_code(500);
            die('<h3>Database connection failed.</h3><p>' . htmlspecialchars($ex->getMessage()) . '</p>');
        }
    }
    return $pdo;
}

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function redirect(string $url): void { header('Location: ' . $url); exit; }
function is_logged_in(): bool { return !empty($_SESSION['user_id']); }
function require_login(): void { if (!is_logged_in()) redirect('login.php'); }
function uid(): int { return (int)($_SESSION['user_id'] ?? 0); }

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        die('Invalid request (CSRF). Go back and try again.');
    }
}

function flash(?string $msg = null, string $type = 'success')
{
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function money($n): string { return 'Rs ' . number_format((float)$n, 2); }

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function valid_date(?string $d): ?string
{
    if ($d === null || $d === '') return null;
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return ($dt && $dt->format('Y-m-d') === $d) ? $d : null;
}