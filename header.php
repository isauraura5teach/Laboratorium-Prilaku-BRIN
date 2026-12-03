<?php
// header.php — dipanggil di awal setiap halaman
require_once __DIR__.'/config.php';
$me = user();
$flash = flash_pop();
$pageTitle  = $pageTitle  ?? 'Laboratorium Perilaku OR TKPEKM';
$pageDesc   = $pageDesc   ?? 'Laboratorium Perilaku OR TKPEKM dalam rangka mendukung riset sosial-ekonomi, perilaku, dan kebijakan publik di BRIN.';
$currentPage = $currentPage ?? 'beranda';

// Halaman admin & pengguna memakai kerangka dashboard (sidebar tetap), bukan header publik.
require_once __DIR__.'/dash_layout.php';
require_once __DIR__.'/lang_widget.php';
$dashKind = dash_kind($me);
if ($dashKind) {
    if (!defined('DASH_KIND')) define('DASH_KIND', $dashKind);
    dash_open($dashKind, $me, $pageTitle, $flash);
    return;
}

$menu = [
    ['label' => 'Beranda', 'url' => 'index.php', 'key' => 'beranda'],
    ['label' => 'Tentang Lab', 'children' => [
        ['Profil & Sejarah', 'tentang.php', 'tentang'], ['Layanan', 'layanan.php', 'layanan'], ['Struktur & Peneliti', 'peneliti.php', 'peneliti']]],
    ['label' => 'Fasilitas', 'children' => [
        ['Ruangan', 'fasilitas.php', 'fasilitas'], ['Alat Lapangan', 'alat.php', 'alat'], ['Katalog Software', 'software.php', 'software'], ['Kalender Ketersediaan', 'kalender.php', 'kalender']]],
    ['label' => 'Riset', 'children' => [
        ['Model Pengukuran Perilaku', 'model.php', 'model'], ['Statistik Perilaku', 'statistik.php', 'statistik'], ['Gabung Partisipasi Studi', 'studi.php', 'studi']]],
    ['label' => 'Pelatihan', 'url' => 'pelatihan.php', 'key' => 'pelatihan'],
    ['label' => 'Standar & Kontak', 'url' => 'standar.php', 'key' => 'standar'],
];
if ($me && $me['role'] !== 'external') {
    $adminKids = [['Dashboard', 'admin.php', 'a1'], ['Pengajuan ruangan', 'admin_bookings.php', 'a2'], ['Galeri & poster', 'admin_media.php', 'a7'], ['Peminjaman alat', 'admin_loans.php', 'a3'],
                  ['Jadwal ruangan', 'admin_schedule.php', 'a4'], ['Scan QR', 'admin_scan.php', 'a5']];
    if ($me['role'] === 'superadmin') $adminKids[] = ['Akun admin', 'admin_users.php', 'a6'];
    $menu[] = ['label' => 'Admin', 'children' => $adminKids];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <meta name="description" content="<?= htmlspecialchars($pageDesc) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
    <?= lang_head() ?>
</head>
<body>

<div class="topbar">
    <div class="container topbar-inner">
        <span>Badan Riset dan Inovasi Nasional · Laboratorium Perilaku OR TKPEKM</span>
        <span class="topbar-links"><?= lang_switch() ?>
            <?php if ($me): ?>
                <span><?= e($me['name']) ?> (<?= e($me['role']) ?>)</span>
                <a href="logout.php">Keluar</a>
            <?php else: ?>
                <a href="login.php">Masuk</a>
                <a href="daftar.php">Daftar</a>
            <?php endif; ?>
        </span>
    </div>
</div>

<header class="site-header">
    <div class="container nav-inner">
        <a class="brand" href="index.php" aria-label="Beranda">
            <span class="brand-mark" aria-hidden="true">B</span>
            <span class="brand-text">
                <strong>Laboratorium Perilaku</strong>
                <small>OR TKPEKM · BRIN</small>
            </span>
        </a>

        <input type="checkbox" id="nav-toggle" class="nav-toggle" aria-label="Buka menu">
        <label for="nav-toggle" class="nav-burger" aria-hidden="true"><span></span></label>

        <nav class="nav" aria-label="Menu utama">
            <?php foreach ($menu as $navItem): ?>
                <?php if (empty($navItem['children'])): $navOn = ($navItem['key'] === $currentPage); ?>
                    <a href="<?= $navItem['url'] ?>" class="<?= $navOn ? 'active' : '' ?>" <?= $navOn ? 'aria-current="page"' : '' ?>><?= e($navItem['label']) ?></a>
                <?php else: $navOn = in_array($currentPage, array_column($navItem['children'], 2), true); ?>
                    <div class="nav-group">
                        <a href="<?= e($navItem['children'][0][1]) ?>" class="<?= $navOn ? 'active' : '' ?>" aria-haspopup="true"><?= e($navItem['label']) ?></a>
                        <div class="nav-sub">
                            <?php foreach ($navItem['children'] as $navKid): ?><a href="<?= e($navKid[1]) ?>" class="<?= $navKid[2] === $currentPage ? 'active' : '' ?>"><?= e($navKid[0]) ?></a><?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if (!$me): ?>
                <a href="login.php" class="btn btn-primary btn-small nav-cta">Masuk</a>
            <?php elseif ($me['role'] === 'external'): ?>
                <a href="saya.php" class="btn btn-primary btn-small nav-cta">Peminjaman saya</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main>
<?php if ($flash): ?><div class="container"><div class="alert alert-<?= e($flash[0]) ?>"><?= e($flash[1]) ?></div></div><?php endif; ?>
