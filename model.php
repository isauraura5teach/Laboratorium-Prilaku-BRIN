<?php
$pageTitle = 'Model Pengukuran Perilaku · Laboratorium Perilaku OR TKPEKM'; $currentPage = 'model';
require __DIR__.'/config.php';
$id = (int)($_GET['id'] ?? 0); $item = null;
if ($id) { $s = $pdo->prepare('SELECT * FROM models WHERE id=?'); $s->execute([$id]); $item = $s->fetch(); }
$list = $item ? [] : $pdo->query('SELECT * FROM models ORDER BY created_at DESC')->fetchAll();
include 'header.php';
?>
<section class="page"><div class="container stack prose">
  <?php if ($item): ?>
    <p><a class="text-link" href="model.php">Semua model</a></p>
    <?php if ($item['domain']): ?><span class="tag tag-red"><?= e($item['domain']) ?></span><?php endif; ?>
    <h1><?= e($item['title']) ?></h1>
    <h2>Penjelasan</h2><p><?= nl2br(e($item['description'] ?: '-')) ?></p>
    <h2>Cara pengukuran</h2><p><?= nl2br(e($item['method'] ?: '-')) ?></p>
    <?php if ($item['reference']): ?><p><strong>Rujukan:</strong> <?= e($item['reference']) ?></p><?php endif; ?>
    <?php if ($item['file']): ?><p><a class="btn btn-outline btn-sm" target="_blank" href="<?= e(photo_url($item['file'])) ?>">Unduh berkas pendukung</a></p><?php endif; ?>
  <?php else: ?>
    <h1>Model Pengukuran Perilaku</h1>
    <p>Kumpulan model dan instrumen pengukuran perilaku yang dikembangkan dan digunakan di laboratorium.</p>
    <?php if (!$list): ?><p>Belum ada model. Admin dapat menambahkannya dari dashboard.</p><?php endif; ?>
    <div class="grid grid-3">
      <?php foreach ($list as $m): ?>
        <article class="card service">
          <?php if ($m['domain']): ?><span class="tag"><?= e($m['domain']) ?></span><?php endif; ?>
          <h3><a href="model.php?id=<?= (int)$m['id'] ?>"><?= e($m['title']) ?></a></h3>
          <p><?= e(mb_strimwidth((string)$m['description'], 0, 140, '…')) ?></p>
          <a class="text-link" href="model.php?id=<?= (int)$m['id'] ?>">Lihat model</a>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div></section>
<?php include 'footer.php'; ?>
