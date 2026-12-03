<?php
$pageTitle = 'Tentang Lab · Laboratorium Perilaku OR TKPEKM'; $currentPage = 'tentang';
require __DIR__.'/config.php';
$team = $pdo->query('SELECT * FROM researchers ORDER BY sort_order, name LIMIT 6')->fetchAll();
include 'header.php';
?>
<section class="page"><div class="container stack prose">
  <h1>Tentang Laboratorium</h1>
  <p>Laboratorium Perilaku OR TKPEKM berada di bawah Organisasi Riset Tata Kelola Pemerintahan, Ekonomi dan Kesejahteraan Masyarakat, Badan Riset dan Inovasi Nasional (BRIN). Lihat juga <a class="text-link" href="index.php#tentang">profil organisasi</a> di Beranda.</p>

  <h2>Sejarah BRIN</h2><p><?= nl2br(e(content('sejarah_brin'))) ?></p>
  <h2>Sejarah Laboratorium OR TKPEKM</h2><p><?= nl2br(e(content('sejarah_lab'))) ?></p>

  <div class="grid grid-2">
    <div class="card"><h2>Visi</h2><p><?= nl2br(e(content('visi'))) ?></p></div>
    <div class="card"><h2>Misi</h2><ul><?php foreach (lines(content('misi')) as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div>
  </div>

  <h2>Layanan</h2>
  <ul>
    <li>Peminjaman ruang riset (eksperimen perilaku, diskusi dan FGD, ruang komputer)</li>
    <li>Peminjaman alat eksperimen lapangan</li>
    <li>Pelatihan, model pengukuran perilaku, dan statistik perilaku</li>
    <li>Studi partisipasi untuk relawan dan peserta riset</li>
  </ul>
  <p><a class="text-link" href="layanan.php">Selengkapnya tentang layanan</a> · <a class="text-link" href="peneliti.php">Struktur organisasi</a></p>

  <h2>Tim peneliti</h2>
  <?php if (!$team): ?><p>(data tim peneliti akan diisi oleh pihak BRIN)</p><?php endif; ?>
  <div class="grid grid-3">
    <?php foreach ($team as $p): ?>
      <article class="card"><?= photo_tag($p['photo'], $p['name']) ?><h3><?= e($p['name']) ?></h3><p><?= e($p['position']) ?><br><small><?= e($p['center']) ?></small></p></article>
    <?php endforeach; ?>
  </div>
  <?php if ($team): ?><p><a class="text-link" href="peneliti.php#peneliti">Lihat semua peneliti</a></p><?php endif; ?>
</div></section>
<?php include 'footer.php'; ?>
