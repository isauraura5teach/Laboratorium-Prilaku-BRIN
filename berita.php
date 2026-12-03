<?php
$pageTitle = 'Berita dan pengumuman'; $currentPage = 'beranda';
require __DIR__.'/config.php';
$id = (int)($_GET['id'] ?? 0); $item = null;
if ($id) { $s = $pdo->prepare('SELECT * FROM news WHERE id=? AND is_published=1 AND published_at <= NOW()'); $s->execute([$id]); $item = $s->fetch(); }
$list = $item ? [] : $pdo->query('SELECT * FROM news WHERE is_published=1 AND published_at <= NOW() ORDER BY published_at DESC LIMIT 50')->fetchAll();
if ($item) $pageTitle = $item['title'];
include 'header.php';
?>
<section class="page"><div class="container stack prose">
  <?php if ($item): ?>
    <p><a class="text-link" href="berita.php">Semua pengumuman</a></p>
    <span class="tag tag-red"><?= e($item['category']) ?></span> <small><?= e(tanggal_indo($item['published_at'])) ?></small>
    <h1><?= e($item['title']) ?></h1>
    <?php if ($item['image']): ?><img class="cover-lg" src="<?= e(photo_url($item['image'])) ?>" alt=""><?php endif; ?>
    <p><?= nl2br(e($item['body'] ?: $item['summary'])) ?></p>
  <?php else: ?>
    <h1>Berita dan pengumuman</h1>
    <?php if (!$list): ?><p>Belum ada pengumuman.</p><?php endif; ?>
    <div class="grid grid-3">
      <?php foreach ($list as $n): ?>
        <article class="card news">
          <div class="news-meta"><span class="tag tag-red"><?= e($n['category']) ?></span><time><?= e(tanggal_indo($n['published_at'])) ?></time></div>
          <h3><a href="berita.php?id=<?= (int)$n['id'] ?>"><?= e($n['title']) ?></a></h3>
          <p><?= e($n['summary']) ?></p>
          <a class="text-link" href="berita.php?id=<?= (int)$n['id'] ?>">Selengkapnya</a>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div></section>
<?php include 'footer.php'; ?>
