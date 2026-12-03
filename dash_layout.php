<?php
// dash_layout.php — kerangka dashboard bersama (sidebar tetap) untuk Admin dan Pengguna.
// Dipakai otomatis oleh header.php / footer.php sehingga setiap menu di sidebar
// tetap berada di dalam dashboard dan tidak kembali ke tampilan dashboard awal / header publik.

/** Jenis dashboard untuk halaman yang sedang dibuka: 'admin', 'user', atau '' (halaman publik). */
function dash_kind(?array $me): string {
    if (!$me) return '';
    $file = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if ($me['role'] !== 'external' && (strpos($file, 'admin') === 0)) return 'admin';
    if ($me['role'] === 'external' && in_array($file, ['saya.php', 'pinjam_alat.php', 'book.php', 'fasilitas.php', 'kalender.php'], true)) return 'user';
    return '';
}

function dash_icon(string $name): string {
    static $p = [
        'grid'     => '<rect x="3" y="3" width="7" height="7" rx="1.6"/><rect x="14" y="3" width="7" height="7" rx="1.6"/><rect x="3" y="14" width="7" height="7" rx="1.6"/><rect x="14" y="14" width="7" height="7" rx="1.6"/>',
        'booking'  => '<rect x="3" y="4" width="18" height="17" rx="2.4"/><path d="M3 9.5h18M8 2.5v4M16 2.5v4M9 15.5l2 2 4-4"/>',
        'box'      => '<path d="M21 8l-9-5-9 5 9 5 9-5zM3 8v8l9 5 9-5V8M12 13v8"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="17" rx="2.4"/><path d="M3 9.5h18M8 2.5v4M16 2.5v4"/>',
        'qr'       => '<rect x="3" y="3" width="7" height="7" rx="1.4"/><rect x="14" y="3" width="7" height="7" rx="1.4"/><rect x="3" y="14" width="7" height="7" rx="1.4"/><path d="M14 14h3v3h-3zM20 14v.01M14 20.5h7M20.5 17v3"/>',
        'building' => '<path d="M4 21V5a2 2 0 012-2h8a2 2 0 012 2v16M16 9h2a2 2 0 012 2v10M3 21h18M8 7h4M8 11h4M8 15h4"/>',
        'tool'     => '<path d="M14.5 6.5a4 4 0 005 5L21 13l-8 8-3-3 8-8M3 21l6-6M9 9L4.5 4.5 3 3l3 .5L10.5 8"/>',
        'news'     => '<path d="M5 4h11a2 2 0 012 2v14H7a2 2 0 01-2-2V4zM18 9h2a1 1 0 011 1v8a2 2 0 01-2 2M8 8h6M8 12h6M8 16h4"/>',
        'info'     => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
        'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0113 0M16 4.5a3.5 3.5 0 010 7M18 14.5a6.5 6.5 0 013.5 5.5"/>',
        'file'     => '<path d="M14 3H7a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V8l-5-5zM14 3v5h5M9 13h6M9 17h6"/>',
        'image'    => '<rect x="3" y="4" width="18" height="16" rx="2.4"/><circle cx="9" cy="10" r="1.7"/><path d="M21 16l-5-5-9 9"/>',
        'alert'    => '<path d="M12 3.5l9.5 16.5h-19L12 3.5zM12 10v4M12 17h.01"/>',
        'chart'    => '<path d="M4 20V4M4 20h16M8 16v-5M13 16V8M18 16v-3"/>',
        'layers'   => '<path d="M12 3l9 5-9 5-9-5 9-5zM3 13l9 5 9-5"/>',
        'cap'      => '<path d="M2 9l10-5 10 5-10 5L2 9zM6 11.5V16c0 1.5 3 3 6 3s6-1.5 6-3v-4.5"/>',
        'clip'     => '<rect x="6" y="4" width="12" height="17" rx="2.2"/><path d="M9 4V3h6v1M9 11h6M9 15h6"/>',
        'globe'    => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3.5 3 14.5 0 18M12 3c-3 3.5-3 14.5 0 18"/>',
        'logout'   => '<path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/>',
        'shield'   => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3z"/>',
        'pencil'   => '<path d="M4 20h4L19 9a2.8 2.8 0 00-4-4L4 16v4z"/>',
        'menu'     => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
    ];
    return '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($p[$name] ?? $p['grid']).'</svg>';
}

/** Menu sidebar. Setiap item: [label, url, ikon, badge|null]. */
function dash_menu(string $kind, array $me): array {
    global $pdo;
    $cnt = function (string $sql) use ($pdo): ?int {
        try { return (int)$pdo->query($sql)->fetchColumn() ?: null; } catch (Throwable $t) { return null; }
    };
    if ($kind === 'user') {
        return [
            'Akun saya' => [['Ringkasan', 'saya.php', 'grid', null]],
            'Layanan'   => [['Pesan ruangan', 'fasilitas.php', 'booking', null],
                            ['Kalender ketersediaan', 'kalender.php', 'calendar', null],
                            ['Pinjam alat lapangan', 'pinjam_alat.php', 'box', null]],
        ];
    }
    $g = [
        'Pengelolaan' => [['Ringkasan', 'admin.php', 'grid', null]],
        'Pemesanan dan peminjaman' => [
            ['Pengajuan ruangan', 'admin_bookings.php', 'booking', $cnt("SELECT COUNT(*) FROM bookings WHERE status='menunggu'")],
            ['Peminjaman alat lapangan', 'admin_loans.php', 'box', $cnt("SELECT COUNT(*) FROM equipment_loans WHERE status='menunggu'")],
            ['Jadwal ruangan', 'admin_schedule.php', 'calendar', null],
            ['Scan QR · check-in/out', 'admin_scan.php', 'qr', null]],
        'Fasilitas' => [
            ['Kelola ruangan', 'admin_rooms.php', 'building', null],
            ['Kelola alat dan software', 'admin_equipment.php', 'tool', null]],
        'Konten website' => [
            ['Berita dan pengumuman', 'admin_news.php', 'news', null],
            ['Tentang Lab dan kontak', 'admin_content.php', 'info', null],
            ['Tim peneliti', 'admin_team.php', 'users', null],
            ['Dokumen standar pelayanan', 'admin_documents.php', 'file', null],
            ['Galeri foto dan poster popup', 'admin_media.php', 'image', null],
            ['Laporan masalah', 'admin_reports.php', 'alert', $cnt("SELECT COUNT(*) FROM reports WHERE status='baru'")]],
        'Riset dan pelatihan' => [
            ['Model pengukuran perilaku', 'admin_models.php', 'layers', null],
            ['Statistik perilaku', 'admin_stats.php', 'chart', null],
            ['Studi partisipasi', 'admin_studies.php', 'clip', null],
            ['Pelatihan', 'admin_trainings.php', 'cap', null]],
    ];
    if ($me['role'] === 'superadmin') $g['Pengguna'] = [['Akun admin', 'admin_users.php', 'shield', null]];
    return $g;
}

/** Cari item menu yang cocok dengan halaman aktif (mengembalikan [grup, label]). */
function dash_current(array $menu): array {
    $file = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $alias = ['admin_registrations.php' => 'admin_studies.php', 'book.php' => 'fasilitas.php'];
    $file = $alias[$file] ?? $file;
    foreach ($menu as $group => $items) foreach ($items as $it) if ($it[1] === $file) return [$group, $it[0], $it[1]];
    return ['', '', ''];
}

/** Buka kerangka dashboard: top bar, sidebar, dan pembuka area konten. */
function dash_open(string $kind, array $me, string $pageTitle, ?array $flash): void {
    $menu = dash_menu($kind, $me);
    [$curGroup, $curLabel, $curUrl] = dash_current($menu);
    $isAdmin = $kind === 'admin';
    $roleLabel = $me['role'] === 'superadmin' ? 'Super admin' : ($isAdmin ? 'Administrator' : 'Pengguna');
    $nm = trim((string)($me['name'] ?? '?'));
    $initial = function_exists('mb_substr') ? mb_strtoupper(mb_substr($nm, 0, 1)) : strtoupper(substr($nm, 0, 1));
    $home = $isAdmin ? 'admin.php' : 'saya.php';
    ?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css">
<?= lang_head() ?>
</head>
<body class="dash-body dash-for-<?= e($kind) ?>">
<input type="checkbox" id="dash-toggle" class="dash-toggle" aria-label="Buka menu dashboard">
<label for="dash-toggle" class="dash-scrim" aria-hidden="true"></label>
<div class="dash-shell">
  <aside class="dash-side" id="dash-side" aria-label="Menu dashboard">
    <a class="dash-brand" href="<?= $home ?>">
      <span class="dash-mark">BRIN</span>
      <span class="dash-brand-text"><b>Laboratorium Perilaku</b><small><?= $isAdmin ? 'Panel pengelola' : 'Portal pengguna' ?></small></span>
    </a>
    <nav class="dash-nav">
      <?php foreach ($menu as $group => $items): ?>
        <div class="dash-group"><?= e($group) ?></div>
        <?php foreach ($items as $it): $on = ($it[1] === $curUrl); ?>
          <a href="<?= e($it[1]) ?>" class="dash-link<?= $on ? ' is-active' : '' ?>"<?= $on ? ' aria-current="page"' : '' ?>>
            <?= dash_icon($it[2]) ?><span><?= e($it[0]) ?></span><?php if (!empty($it[3])): ?><em class="dash-badge"><?= (int)$it[3] ?></em><?php endif; ?>
          </a>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </nav>
    <div class="dash-side-foot">
      <a class="dash-link" href="index.php"><?= dash_icon('globe') ?><span>Website publik</span></a>
      <a class="dash-link dash-link-out" href="logout.php"><?= dash_icon('logout') ?><span>Keluar</span></a>
    </div>
  </aside>

  <div class="dash-stage">
    <header class="dash-bar">
      <label for="dash-toggle" class="dash-burger" aria-label="Menu"><?= dash_icon('menu') ?></label>
      <div class="dash-crumb">
        <span><?= $isAdmin ? 'Admin' : 'Pengguna' ?></span>
        <?php if ($curLabel && $curUrl !== $home): ?><i>/</i><span class="dash-crumb-now"><?= e($curLabel) ?></span><?php else: ?><i>/</i><span class="dash-crumb-now">Ringkasan</span><?php endif; ?>
      </div>
      <div class="dash-bar-right">
        <?= lang_switch() ?>
        <div class="dash-user">
          <span class="dash-avatar"><?= e($initial) ?></span>
          <span class="dash-user-text"><b><?= e($me['name']) ?></b><small><?= e($roleLabel) ?></small></span>
        </div>
      </div>
    </header>
    <main class="dash-main">
      <?php if ($flash): ?><div class="alert alert-<?= e($flash[0]) ?>"><?= e($flash[1]) ?></div><?php endif; ?>
<?php
}

/** Tutup kerangka dashboard. */
function dash_close(): void {
    ?>
    </main>
    <footer class="dash-foot">© <?= date('Y') ?> Laboratorium Perilaku OR TKPEKM · BRIN</footer>
  </div>
</div>
<script>
(function(){
  // Sidebar mempertahankan posisi scroll antar halaman, jadi tidak "melompat" ke atas saat berpindah menu.
  var nav=document.querySelector('.dash-side');if(!nav)return;var K='brin_dash_side_scroll';
  try{var y=sessionStorage.getItem(K);if(y!==null)nav.scrollTop=parseInt(y,10)||0;}catch(e){}
  var a=nav.querySelector('.is-active');
  if(a){var r=a.getBoundingClientRect(),n=nav.getBoundingClientRect();if(r.top<n.top+60||r.bottom>n.bottom-60){nav.scrollTop+=r.top-n.top-n.height/2;}}
  nav.addEventListener('scroll',function(){try{sessionStorage.setItem(K,nav.scrollTop);}catch(e){}},{passive:true});
  document.querySelectorAll('.dash-link').forEach(function(l){l.addEventListener('click',function(){try{sessionStorage.setItem(K,nav.scrollTop);}catch(e){}});});
})();
</script>
</body></html>
<?php
}
