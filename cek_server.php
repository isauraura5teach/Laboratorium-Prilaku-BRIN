<?php
// cek_server.php — diagnosis cepat hosting. HAPUS file ini setelah situs berjalan normal.
header('Content-Type: text/html; charset=utf-8');
error_reporting(E_ALL); ini_set('display_errors', '1');
echo '<!doctype html><meta charset="utf-8"><body style="font-family:sans-serif;max-width:640px;margin:6vh auto;padding:0 20px"><h2>Cek server</h2>';
function row($k, $ok, $v = '') { echo '<p>'.($ok ? '✅' : '❌').' <b>'.htmlspecialchars($k).'</b> '.htmlspecialchars($v).'</p>'; }
row('Versi PHP', version_compare(PHP_VERSION, '7.4', '>='), PHP_VERSION);
foreach (['pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'gd'] as $x) row("Ekstensi $x", extension_loaded($x), extension_loaded($x) ? '' : '(tidak aktif)');
$cfg = __DIR__.'/config.php';
if (!is_file($cfg)) { row('config.php', false, 'tidak ditemukan'); exit; }
$src = file_get_contents($cfg);
foreach (['DB_HOST', 'DB_NAME', 'DB_USER'] as $c) { preg_match("/const $c\s*=\s*'([^']*)'/", $src, $m); echo '<p>• '.$c.' = <code>'.htmlspecialchars($m[1] ?? '?').'</code></p>'; }
try {
    define('CEK_SERVER', 1);
    require $cfg;
    row('Koneksi database', true, 'berhasil');
    foreach (['users','rooms','bookings','equipment_loans','news','reports','notifications'] as $t) {
        try { $pdo->query("SELECT 1 FROM $t LIMIT 1"); row("Tabel $t", true); } catch (Throwable $e) { row("Tabel $t", false, 'belum ada → impor install_database_infinityfree.sql lalu database_revisi_tambahan.sql'); }
    }
} catch (Throwable $e) { row('Koneksi database', false, $e->getMessage()); }
echo '<p style="color:#888">Hapus cek_server.php setelah selesai.</p>';
