<?php
$pageTitle = 'Peserta · Admin'; $currentPage = '';
require __DIR__.'/config.php';
$me = require_role(['admin', 'superadmin']);
$type = ($_GET['type'] ?? '') === 'training' ? 'training' : 'study';
$id = (int)($_GET['id'] ?? 0);
$cfg = $type === 'training'
    ? ['main'=>'trainings','reg'=>'training_registrations','fk'=>'training_id','back'=>'admin_trainings.php','label'=>'Peserta pelatihan']
    : ['main'=>'studies','reg'=>'study_participants','fk'=>'study_id','back'=>'admin_studies.php','label'=>'Peserta studi'];
$st = $pdo->prepare("SELECT * FROM {$cfg['main']} WHERE id=?"); $st->execute([$id]); $item = $st->fetch();
if (!$item) { flash('no', 'Data tidak ditemukan.'); redirect($cfg['back']); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $new = $_POST['status'] ?? '';
    if (in_array($new, ['diterima','ditolak','menunggu'], true)) {
        $q = $pdo->prepare("SELECT * FROM {$cfg['reg']} WHERE id=? AND {$cfg['fk']}=?"); $q->execute([(int)($_POST['rid'] ?? 0), $id]);
        if ($r = $q->fetch()) {
            $pdo->prepare("UPDATE {$cfg['reg']} SET status=? WHERE id=?")->execute([$new, $r['id']]);
            if ($new !== 'menunggu') notify((int)$r['user_id'], "Pendaftaran Anda pada \"{$item['title']}\": ".($new === 'diterima' ? 'diterima.' : 'belum dapat diterima.'));
            log_act((int)$me['id'], $type.'_registration_'.$new, (string)$r['id']);
        }
    }
    redirect("admin_registrations.php?type=$type&id=$id");
}
$rows = $pdo->prepare("SELECT r.*, u.name, u.phone, u.email FROM {$cfg['reg']} r JOIN users u ON u.id=r.user_id WHERE r.{$cfg['fk']}=? ORDER BY r.id");
$rows->execute([$id]); $rows = $rows->fetchAll();
include 'header.php';
?>
<section class="page"><div class="container stack">
  <p><a class="text-link" href="<?= e($cfg['back']) ?>">Kembali</a></p>
  <h1><?= e($cfg['label']) ?>: <?= e($item['title']) ?></h1>
  <div class="table-wrap"><table>
    <tr><th>Nama</th><th>Telepon</th><th>Email</th><?php if ($type === 'study'): ?><th>Persetujuan</th><?php endif; ?><th>Status</th><th>Aksi</th></tr>
    <?php if (!$rows): ?><tr><td colspan="6">Belum ada pendaftar.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): ?>
      <tr><td><?= e($r['name']) ?></td><td><?= e($r['phone']) ?></td><td><?= e($r['email']) ?></td>
        <?php if ($type === 'study'): ?><td><?= $r['consent'] ? 'Setuju' : '-' ?></td><?php endif; ?>
        <td><?= status_badge($r['status']) ?></td>
        <td><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="rid" value="<?= (int)$r['id'] ?>">
          <button name="status" value="diterima" class="btn btn-primary btn-sm">Terima</button>
          <button name="status" value="ditolak" class="btn btn-outline btn-sm">Tolak</button></form></td></tr>
    <?php endforeach; ?>
  </table></div>
</div></section>
<?php include 'footer.php'; ?>
