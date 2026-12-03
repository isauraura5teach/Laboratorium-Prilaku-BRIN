<?php
// cek.php — halaman pemeriksa instalasi. Buka sekali di http://localhost/brin-lab/cek.php lalu HAPUS file ini.
header('Content-Type: text/html; charset=utf-8');
$rows = [];
function row(string $name, bool $ok, string $note = ''): void { global $rows; $rows[] = [$name, $ok, $note]; }

row('Versi PHP (butuh 8.0 atau lebih baru)', version_compare(PHP_VERSION, '8.0.0', '>='), PHP_VERSION);
foreach (['pdo_mysql','mbstring','openssl','fileinfo'] as $ext) row("Ekstensi PHP: $ext", extension_loaded($ext), extension_loaded($ext) ? 'aktif' : 'MATI: aktifkan di php.ini (hapus tanda ; di depan extension='.$ext.') lalu restart Apache');
$up = __DIR__.'/uploads';
row('Folder uploads bisa ditulis', is_dir($up) && is_writable($up), $up);

$pdo = null;
try { require __DIR__.'/config.php'; row('Koneksi database (config.php)', true, DB_NAME.' @ '.DB_HOST); }
catch (Throwable $ex) { row('Koneksi database (config.php)', false, $ex->getMessage().'  -> cek DB_HOST, DB_NAME, DB_USER, DB_PASS di config.php, dan pastikan MySQL menyala'); }

if ($pdo) {
    $tables = ['users','rooms','equipment','bookings','booking_items','notifications','activity_log','equipment_loans','equipment_loan_items','news','site_content','researchers','documents','reports','models','stat_datasets','studies','study_participants','trainings','training_registrations'];
    $have = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $missing = array_diff($tables, $have);
    row('Semua 20 tabel ada', !$missing, $missing ? 'TIDAK ADA: '.implode(', ', $missing).' -> jalankan install_database.sql di Workbench' : 'lengkap');
    $cols = fn($t) => in_array($t, $have) ? $pdo->query("SHOW COLUMNS FROM `$t`")->fetchAll(PDO::FETCH_COLUMN) : [];
    row('Kolom booking multi-hari (bookings.date_end)', in_array('date_end', $cols('bookings')), 'dibuat oleh migrate_A.sql atau install_database.sql');
    row('Kolom kategori alat (equipment.category)', in_array('category', $cols('equipment')), 'dibuat oleh migrate_BCD.sql atau install_database.sql');
    if (in_array('users', $have)) {
        $type = (string)$pdo->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch()['Type'];
        row('Peran petugas sudah digabung ke admin', !str_contains($type, 'petugas'), $type);
        $n = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='superadmin'")->fetchColumn();
        row('Akun super admin ada', $n > 0, $n > 0 ? "$n akun" : 'belum ada -> jalankan install_database.sql');
    }
    if (in_array('rooms', $have)) row('Ada ruangan', (int)$pdo->query('SELECT COUNT(*) FROM rooms')->fetchColumn() > 0, 'tambahkan lewat Dashboard Admin');
}
$allOk = !in_array(false, array_column($rows, 1), true);
?>
<!doctype html><meta charset="utf-8"><title>Pemeriksa instalasi</title>
<style>body{font:16px system-ui,sans-serif;max-width:860px;margin:2rem auto;padding:0 1rem;color:#1E293B}
td,th{padding:.5rem .7rem;border-bottom:1px solid #E3E7ED;text-align:left;vertical-align:top}.ok{color:#1B7F4B;font-weight:700}.no{color:#A61B1B;font-weight:700}
.box{padding:1rem;border-radius:8px;margin:1rem 0;font-weight:600}</style>
<h1>Pemeriksa instalasi</h1>
<div class="box" style="background:<?= $allOk ? '#E6F4EC' : '#FDE8E8' ?>"><?= $allOk ? 'Semua pemeriksaan lulus. Hapus file cek.php, lalu buka halaman utama.' : 'Ada yang belum beres. Perbaiki baris yang bertanda GAGAL, lalu muat ulang halaman ini.' ?></div>
<table><tr><th>Pemeriksaan</th><th>Hasil</th><th>Keterangan</th></tr>
<?php foreach ($rows as [$n, $ok, $note]): ?>
<tr><td><?= htmlspecialchars($n) ?></td><td class="<?= $ok ? 'ok' : 'no' ?>"><?= $ok ? 'LULUS' : 'GAGAL' ?></td><td><?= htmlspecialchars($note) ?></td></tr>
<?php endforeach; ?></table>
