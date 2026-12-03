<?php
$pageTitle = 'Peminjaman alat · Admin'; $currentPage = '';
require __DIR__.'/config.php';
$me = require_role(['admin', 'superadmin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $s = $pdo->prepare("SELECT * FROM equipment_loans WHERE id=? AND status='menunggu'"); $s->execute([(int)($_POST['id'] ?? 0)]);
    if ($l = $s->fetch()) {
        $label = "alat ({$l['date_from']} s/d {$l['date_to']})";
        if (($_POST['act'] ?? '') === 'tolak') {
            $reason = trim($_POST['reason'] ?? '');
            if ($reason === '') { flash('no', 'Alasan penolakan wajib diisi.'); redirect('admin_loans.php'); }
            $pdo->prepare("UPDATE equipment_loans SET status='ditolak', reject_reason=?, decided_by=? WHERE id=?")->execute([$reason, $me['id'], $l['id']]);
            notify((int)$l['user_id'], "Peminjaman $label ditolak. Alasan: $reason");
            log_act((int)$me['id'], 'loan_reject', $l['code']); flash('ok', 'Pengajuan ditolak.');
        } else {
            $its = $pdo->prepare('SELECT * FROM equipment_loan_items WHERE loan_id=?'); $its->execute([$l['id']]);
            $short = false;
            foreach ($its->fetchAll() as $it) if (loan_equip_free((int)$it['equipment_id'], $l['date_from'], $l['date_to'], (int)$l['id']) < (int)$it['qty']) $short = true;
            if ($short) flash('no', 'Tidak bisa disetujui: stok alat tidak mencukupi pada tanggal tersebut.');
            else {
                $pdo->prepare("UPDATE equipment_loans SET status='disetujui', decided_by=? WHERE id=?")->execute([$me['id'], $l['id']]);
                notify((int)$l['user_id'], "Peminjaman $label disetujui. Tunjukkan kode QR ke admin saat mengambil alat.");
                log_act((int)$me['id'], 'loan_approve', $l['code']); flash('ok', 'Pengajuan disetujui.');
            }
        }
    }
    redirect('admin_loans.php');
}
$pending = $pdo->query("SELECT l.*, u.name uname, u.phone FROM equipment_loans l JOIN users u ON u.id=l.user_id WHERE l.status='menunggu' ORDER BY l.date_from")->fetchAll();
$itemQ = $pdo->prepare('SELECT li.qty, e.name FROM equipment_loan_items li JOIN equipment e ON e.id=li.equipment_id WHERE li.loan_id=?');
$history = $pdo->query("SELECT l.*, u.name uname FROM equipment_loans l JOIN users u ON u.id=l.user_id WHERE l.status<>'menunggu' ORDER BY l.id DESC LIMIT 20")->fetchAll();
include 'header.php';
?>
<section class="page"><div class="container stack">
  <p><a class="text-link" href="admin.php">Dashboard</a></p>
  <h1>Peminjaman alat lapangan</h1>
  <?php if (!$pending): ?><p>Tidak ada pengajuan yang menunggu verifikasi.</p><?php endif; ?>
  <?php foreach ($pending as $l): $itemQ->execute([$l['id']]); $its = $itemQ->fetchAll(); ?>
    <article class="card">
      <h3><?= e($l['uname']) ?> (<?= e($l['phone']) ?>)</h3>
      <p><?= e($l['date_from']) ?> s/d <?= e($l['date_to']) ?> · Tujuan: <?= e($l['purpose']) ?><br>
         Surat pengantar: <a class="text-link" target="_blank" href="<?= e(photo_url($l['letter_file'])) ?>">buka berkas</a></p>
      <p><strong>Alat:</strong> <?php foreach ($its as $i): ?><?= e($i['name']) ?> × <?= (int)$i['qty'] ?>; <?php endforeach; ?></p>
      <form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
        <label>Alasan (wajib bila menolak)</label><input name="reason">
        <button name="act" value="setuju" class="btn btn-primary btn-sm">Setujui</button>
        <button name="act" value="tolak" class="btn btn-outline btn-sm">Tolak</button>
      </form>
    </article>
  <?php endforeach; ?>
  <h2>Riwayat terbaru</h2>
  <div class="table-wrap"><table>
    <tr><th>Tanggal</th><th>Peminjam</th><th>Status</th><th>Kode</th></tr>
    <?php foreach ($history as $h): ?>
      <tr><td><?= e($h['date_from']) ?> s/d <?= e($h['date_to']) ?></td><td><?= e($h['uname']) ?></td><td><?= status_badge($h['status']) ?></td><td class="code"><?= e($h['code']) ?></td></tr>
    <?php endforeach; ?>
  </table></div>
</div></section>
<?php include 'footer.php'; ?>
