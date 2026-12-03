<?php
$pageTitle = 'Fasilitas & Ruang Riset'; $currentPage = 'fasilitas';
require __DIR__.'/config.php';
$rooms = $pdo->query('SELECT * FROM rooms ORDER BY name')->fetchAll();
$equip = $pdo->query("SELECT * FROM equipment WHERE category='tambahan' ORDER BY name")->fetchAll();
include 'header.php';
?>
<section class="page"><div class="container stack">
  <h1>Fasilitas & Ruang Riset</h1>
  <p class="lead">
    Laboratorium Perilaku OR TKPEKM menyediakan ruang kerja pendukung riset sosial-ekonomi, perilaku, kebijakan publik,
    observasi, dan diskusi kelompok. Semua fasilitas dirancang untuk menunjang kebutuhan pengumpulan data dan proses analisis.
  </p>
  <div class="grid grid-3">
    <?php foreach ($rooms as $r): ?>
      <article class="card service">
        <?php if ($r['photo']): ?><img class="cover" src="<?= e(photo_url($r['photo'])) ?>" alt="<?= e($r['name']) ?>"><?php endif; ?>
        <h3><?= e($r['name']) ?></h3>
        <p><?= e($r['description']) ?></p>
        <p><strong>Perlengkapan:</strong> <?= e($r['includes']) ?><br>
           <strong>Kapasitas:</strong> <?= (int)$r['capacity'] ?> orang<br>
           <strong>Jam:</strong> <?= substr($r['open_time'],0,5) ?>–<?= substr($r['close_time'],0,5) ?></p>
        <?php if ($r['status'] === 'tersedia'): ?>
          <a class="btn btn-primary btn-sm" href="book.php?room=<?= (int)$r['id'] ?>">Ajukan peminjaman</a>
          <a class="btn btn-outline btn-sm" href="kalender.php?room=<?= (int)$r['id'] ?>">Lihat kalender</a>
        <?php else: ?><span class="badge badge-gray">Sedang maintenance</span><?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
  <h2>Peralatan tambahan</h2>
  <div class="table-wrap"><table>
    <tr><th>Alat</th><th>Jumlah</th><th>Status</th></tr>
    <?php foreach ($equip as $q): ?>
      <tr><td><?= e($q['name']) ?></td><td><?= (int)$q['stock'] ?></td>
          <td><?= $q['status']==='tersedia' ? '<span class="badge badge-ok">Tersedia</span>' : '<span class="badge badge-gray">'.e(ucfirst($q['status'])).'</span>' ?></td></tr>
    <?php endforeach; ?>
  </table></div>
</div></section>
<?php include 'footer.php'; ?>
