<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

function ensure_storage(): void {
    if (!is_dir(DATA_DIR)) mkdir(DATA_DIR, 0750, true);
    $defaults = [
        MENU_FILE => [],
        ORDERS_FILE => [],
        SETTINGS_FILE => ['store_name'=>'CoffDes','tagline'=>'by Fida • Since Desember 2026','currency'=>'IDR'],
    ];
    foreach ($defaults as $path=>$value) {
        if (!file_exists($path)) write_json($path, $value);
    }
}
function read_json(string $path, array $fallback=[]): array {
    if (!is_file($path)) return $fallback;
    $raw = file_get_contents($path);
    $data = json_decode($raw ?: '', true);
    return is_array($data) ? $data : $fallback;
}
function write_json(string $path, array $data): void {
    $tmp = $path . '.tmp';
    $json = json_encode($data, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    if (file_put_contents($tmp, $json, LOCK_EX) === false) throw new RuntimeException('Gagal menulis data.');
    chmod($tmp, 0640);
    if (!rename($tmp, $path)) throw new RuntimeException('Gagal menyimpan data.');
}
function h(?string $v): string { return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8'); }
function rupiah(int|float $n): string { return 'Rp' . number_format((float)$n, 0, ',', '.'); }
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419); exit('Sesi formulir kedaluwarsa. Muat ulang halaman.');
    }
}
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function require_login(): array {
    $u = current_user();
    if (!$u) { header('Location: login.php'); exit; }
    return $u;
}
function require_admin(): array {
    $u = require_login();
    if (($u['role'] ?? '') !== 'admin') { http_response_code(403); exit('Akses khusus administrator.'); }
    return $u;
}
function redirect(string $url): never { header('Location: '.$url); exit; }
function new_id(string $prefix): string { return $prefix . '-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3))); }
function money_int(mixed $v): int { return max(0, (int)preg_replace('/\D+/', '', (string)$v)); }

function layout_start(string $title): void {
    $u = current_user();
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>'.h($title).' · CoffDes</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
    echo '<link href="assets/style.css" rel="stylesheet"></head><body><nav class="navbar navbar-expand-lg navbar-dark coff-nav"><div class="container"><a class="navbar-brand fw-bold" href="index.php">☕ CoffDes POS</a>';
    if ($u) {
        echo '<div class="d-flex gap-2 align-items-center text-white small"><span>'.h($u['name']).' · '.h($u['role']).'</span><a class="btn btn-sm btn-outline-light" href="logout.php">Keluar</a></div>';
    }
    echo '</div></nav><main class="container py-4">';
}
function layout_end(): void { echo '</main><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>'; }
ensure_storage();
