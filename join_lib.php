<?php
// join_lib.php — halaman daftar + detail + pendaftaran, dipakai studi.php dan pelatihan.php
require_once __DIR__.'/config.php';
function join_page(array $J): void {
    global $pdo;
    $id = (int)($_GET['id'] ?? 0);
    $self = basename($_SERVER['SCRIPT_NAME']);
    $item = null;
    if ($id) { $s = $pdo->prepare("SELECT * FROM {$J['table']} WHERE id=?"); $s->execute([$id]); $item = $s->fetch(); }

    if ($item && $_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $u = require_role(['external']);
        $cnt = $pdo->prepare("SELECT COUNT(*) FROM {$J['reg']} WHERE {$J['fk']}=? AND status<>'ditolak'"); $cnt->execute([$id]);
        $dup = $pdo->prepare("SELECT COUNT(*) FROM {$J['reg']} WHERE {$J['fk']}=? AND user_id=?"); $dup->execute([$id, $u['id']]);
        if ($item['status'] !== 'buka' || ($item['end_date'] && $item['end_date'] < date('Y-m-d'))) flash('no', 'Pendaftaran sudah ditutup.');
        elseif ($J['consent'] && empty($_POST['consent'])) flash('no', 'Anda harus menyetujui pernyataan persetujuan (informed consent).');
        elseif ((int)$item['quota'] > 0 && (int)$cnt->fetchColumn() >= (int)$item['quota']) flash('no', 'Kuota sudah penuh.');
        elseif ((int)$dup->fetchColumn() > 0) flash('no', 'Anda sudah mendaftar.');
        else {
            $cols = $J['consent'] ? '(`'.$J['fk'].'`,user_id,consent)' : '(`'.$J['fk'].'`,user_id)';
            $vals = $J['consent'] ? '(?,?,1)' : '(?,?)';
            $pdo->prepare("INSERT INTO {$J['reg']} $cols VALUES $vals")->execute([$id, $u['id']]);
            notify((int)$u['id'], "Pendaftaran Anda pada \"{$item['title']}\" diterima dan menunggu konfirmasi pengelola.");
            notify_admins("Pendaftar baru pada \"{$item['title']}\": {$u['name']}.");
            flash('ok', 'Pendaftaran terkirim. Pengelola akan mengonfirmasi.');
        }
        redirect("$self?id=$id");
    }
    $list = $item ? [] : $pdo->query("SELECT * FROM {$J['table']} ORDER BY (status='buka') DESC, start_date DESC, created_at DESC")->fetchAll();
    $pageTitle = $J['title'].' · Laboratorium Perilaku OR TKPEKM'; $currentPage = $J['current'];
    include 'header.php';
    $me = user();
    ?>
<section class="page"><div class="container stack prose">
  <?php if ($item): ?>
    <p><a class="text-link" href="<?= e($self) ?>">Semua <?= e(strtolower($J['title'])) ?></a></p>
    <?= status_badge($item['status']) ?>
    <h1><?= e($item['title']) ?></h1>
    <p><?= $item['start_date'] ? e(tanggal_indo($item['start_date'])).($item['end_date'] ? ' s/d '.e(tanggal_indo($item['end_date'])) : '') : '' ?>
       <?= !empty($item['location']) ? ' · '.e($item['location']) : '' ?><?= !empty($item['mode']) ? ' · '.e($item['mode']) : '' ?></p>
    <p><?= nl2br(e($item['description'])) ?></p>
    <?php if (!empty($item['requirements'])): ?><h2>Syarat peserta</h2><p><?= nl2br(e($item['requirements'])) ?></p><?php endif; ?>
    <?php if (!empty($item['syllabus'])): ?><h2>Silabus</h2><ul><?php foreach (lines($item['syllabus']) as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <?php if (!empty($item['reward'])): ?><p><strong>Imbalan:</strong> <?= e($item['reward']) ?></p><?php endif; ?>
    <?php if ((int)$item['quota'] > 0): ?><p><strong>Kuota:</strong> <?= (int)$item['quota'] ?> peserta</p><?php endif; ?>
    <?php if ($item['status'] === 'buka' && (!$item['end_date'] || $item['end_date'] >= date('Y-m-d'))): ?>
      <?php if (!$me): ?><p><a class="btn btn-primary" href="login.php">Masuk untuk mendaftar</a></p>
      <?php elseif ($me['role'] === 'external'): ?>
        <form method="post" class="form card"><?= csrf_field() ?>
          <?php if ($J['consent']): ?><label class="check"><input type="checkbox" name="consent" value="1"> Saya memahami tujuan studi ini, bersedia berpartisipasi secara sukarela, dan menyetujui data saya digunakan untuk keperluan riset.</label><?php endif; ?>
          <button class="btn btn-primary" type="submit">Daftar</button>
        </form>
      <?php endif; ?>
    <?php endif; ?>
  <?php else: ?>
    <h1><?= e($J['title']) ?></h1>
    <p><?= e($J['intro']) ?></p>
    <?php if (!$list): ?><p>Belum ada data. Admin dapat menambahkannya dari dashboard.</p><?php endif; ?>
    <div class="grid grid-3">
      <?php foreach ($list as $r): ?>
        <article class="card service">
          <p><?= status_badge($r['status']) ?></p>
          <h3><a href="?id=<?= (int)$r['id'] ?>"><?= e($r['title']) ?></a></h3>
          <p><?= e(mb_strimwidth((string)$r['description'], 0, 130, '…')) ?></p>
          <?php if ($r['start_date']): ?><p><small><?= e(tanggal_indo($r['start_date'])) ?></small></p><?php endif; ?>
          <a class="text-link" href="?id=<?= (int)$r['id'] ?>">Lihat detail</a>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div></section>
<?php include 'footer.php';
}
