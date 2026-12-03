<?php
// catalog.php — halaman katalog alat/software dengan foto dan detail (dipakai alat.php dan software.php)
require_once __DIR__.'/config.php';
function catalog_page(string $category, string $title, string $current, string $intro, bool $loan): void {
    global $pdo;
    $pageTitle = $title.' · Laboratorium Perilaku OR TKPEKM'; $currentPage = $current;
    $id = (int)($_GET['id'] ?? 0);
    $item = null;
    if ($id) { $s = $pdo->prepare('SELECT * FROM equipment WHERE id=? AND category=?'); $s->execute([$id, $category]); $item = $s->fetch(); }
    $list = $item ? [] : $pdo->prepare('SELECT * FROM equipment WHERE category=? ORDER BY name');
    if (!$item) { $list->execute([$category]); $list = $list->fetchAll(); }
    include 'header.php';
    $self = basename($_SERVER['SCRIPT_NAME']);
    ?>
<section class="page"><div class="container stack">
  <?php if ($item): ?>
    <p><a class="text-link" href="<?= e($self) ?>">Kembali ke <?= e($title) ?></a></p>
    <div class="booking-detail">
      <div><?= photo_tag($item['photo'], $item['name'], 'cover-lg') ?></div>
      <div class="prose">
        <h1><?= e($item['name']) ?></h1>
        <p><?= $item['status'] === 'tersedia' ? '<span class="badge badge-ok">Tersedia</span>' : '<span class="badge badge-gray">'.e(ucfirst($item['status'])).'</span>' ?>
           · Jumlah: <?= (int)$item['stock'] ?></p>
        <p><?= nl2br(e($item['description'] ?: '(detail akan diisi oleh pihak BRIN)')) ?></p>
        <?php if ($loan && $item['status'] === 'tersedia'): ?><a class="btn btn-primary" href="pinjam_alat.php">Ajukan peminjaman alat</a><?php endif; ?>
      </div>
    </div>
  <?php else: ?>
    <h1><?= e($title) ?></h1>
    <p><?= e($intro) ?></p>
    <?php if ($loan): ?><p><a class="btn btn-primary btn-sm" href="pinjam_alat.php">Ajukan peminjaman alat</a></p><?php endif; ?>
    <?php if (!$list): ?><p>Belum ada data. Admin dapat menambahkannya dari dashboard.</p><?php endif; ?>
    <div class="grid grid-3">
      <?php foreach ($list as $r): ?>
        <article class="card service">
          <?= photo_tag($r['photo'], $r['name']) ?>
          <h3><a href="?id=<?= (int)$r['id'] ?>"><?= e($r['name']) ?></a></h3>
          <p><?= e(mb_strimwidth((string)$r['description'], 0, 110, '…')) ?></p>
          <p><?= $r['status'] === 'tersedia' ? '<span class="badge badge-ok">Tersedia</span>' : '<span class="badge badge-gray">'.e(ucfirst($r['status'])).'</span>' ?> · Jumlah: <?= (int)$r['stock'] ?></p>
          <a class="text-link" href="?id=<?= (int)$r['id'] ?>">Lihat detail</a>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div></section>
<?php include 'footer.php';
}
