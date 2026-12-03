<?php
$pageTitle = 'Statistik Perilaku · Laboratorium Perilaku OR TKPEKM'; $currentPage = 'statistik';
require __DIR__.'/config.php';
$id = (int)($_GET['id'] ?? 0); $item = null; $rows = [];
if ($id) {
    $s = $pdo->prepare('SELECT * FROM stat_datasets WHERE id=?'); $s->execute([$id]); $item = $s->fetch();
    if ($item && $item['file'] && str_ends_with(strtolower($item['file']), '.csv')) $rows = read_csv(__DIR__.'/uploads/'.$item['file']);
}
$list = $item ? [] : $pdo->query('SELECT * FROM stat_datasets ORDER BY year DESC, created_at DESC')->fetchAll();
include 'header.php';
?>
<section class="page"><div class="container stack prose">
  <?php if ($item): ?>
    <p><a class="text-link" href="statistik.php">Semua dataset</a></p>
    <h1><?= e($item['title']) ?></h1>
    <p><?= $item['year'] ? 'Tahun '.(int)$item['year'].' · ' : '' ?><?= $item['source'] ? 'Sumber: '.e($item['source']) : '' ?></p>
    <p><?= nl2br(e($item['description'])) ?></p>
    <?php if ($rows):
        $head = array_shift($rows);
        $numeric = count($head) >= 2 && $rows;
        foreach ($rows as $r) if (!isset($r[1]) || !is_numeric(str_replace(',', '.', (string)$r[1]))) $numeric = false;
        if ($numeric): $vals = array_map(fn($r) => (float)str_replace(',', '.', $r[1]), $rows); $max = max($vals) ?: 1; ?>
          <div class="bars" aria-label="Grafik <?= e($head[1]) ?>">
            <?php foreach (array_slice($rows, 0, 15) as $i => $r): ?>
              <div class="bar-row"><span><?= e($r[0]) ?></span><div class="bar"><span style="width:<?= max(2, round($vals[$i] / $max * 100)) ?>%"></span></div><strong><?= e($r[1]) ?></strong></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <div class="table-wrap"><table>
          <tr><?php foreach ($head as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr>
          <?php foreach ($rows as $r): ?><tr><?php foreach ($r as $c): ?><td><?= e($c) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
        </table></div>
    <?php endif; ?>
    <?php if ($item['file']): ?><p><a class="btn btn-outline btn-sm" target="_blank" href="<?= e(photo_url($item['file'])) ?>">Unduh dataset</a></p><?php endif; ?>
  <?php else: ?>
    <h1>Statistik Perilaku</h1>
    <p>Data dan hasil pengukuran perilaku yang dipublikasikan oleh laboratorium.</p>
    <?php if (!$list): ?><p>Belum ada dataset. Admin dapat menambahkannya dari dashboard.</p><?php endif; ?>
    <div class="grid grid-3">
      <?php foreach ($list as $d): ?>
        <article class="card service">
          <?php if ($d['year']): ?><span class="tag"><?= (int)$d['year'] ?></span><?php endif; ?>
          <h3><a href="statistik.php?id=<?= (int)$d['id'] ?>"><?= e($d['title']) ?></a></h3>
          <p><?= e(mb_strimwidth((string)$d['description'], 0, 140, '…')) ?></p>
          <a class="text-link" href="statistik.php?id=<?= (int)$d['id'] ?>">Lihat data</a>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div></section>
<?php include 'footer.php'; ?>
