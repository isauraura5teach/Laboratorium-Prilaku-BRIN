<?php
$pageTitle = 'Peminjaman saya · Laboratorium Perilaku OR TKPEKM'; $currentPage = '';
require __DIR__.'/config.php';
$me = require_role(['external']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (isset($_POST['cancel'])) {
        $s = $pdo->prepare("SELECT * FROM bookings WHERE id=? AND user_id=? AND status IN ('menunggu','disetujui','disetujui_sebagian') AND date > CURDATE()");
        $s->execute([(int)$_POST['cancel'], $me['id']]);
        if ($b = $s->fetch()) {
            $pdo->prepare("UPDATE bookings SET status='dibatalkan' WHERE id=?")->execute([$b['id']]);
            log_act((int)$me['id'], 'booking_cancel', $b['code']);
            flash('ok', 'Peminjaman dibatalkan.');
        } else flash('no', 'Peminjaman hanya bisa dibatalkan paling lambat H-1.');
    }
    if (isset($_POST['cancel_loan'])) {
        $q = $pdo->prepare("SELECT * FROM equipment_loans WHERE id=? AND user_id=? AND status IN ('menunggu','disetujui') AND date_from > CURDATE()");
        $q->execute([(int)$_POST['cancel_loan'], $me['id']]);
        if ($ln = $q->fetch()) { $pdo->prepare("UPDATE equipment_loans SET status='dibatalkan' WHERE id=?")->execute([$ln['id']]); log_act((int)$me['id'], 'loan_cancel', $ln['code']); flash('ok', 'Peminjaman alat dibatalkan.'); }
        else flash('no', 'Peminjaman alat hanya bisa dibatalkan paling lambat H-1.');
    }
    if (isset($_POST['readall'])) $pdo->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([$me['id']]);
    redirect('saya.php');
}
$notes = $pdo->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 10'); $notes->execute([$me['id']]); $notes = $notes->fetchAll();
$bk = $pdo->prepare('SELECT b.*, r.name room FROM bookings b JOIN rooms r ON r.id=b.room_id WHERE b.user_id=? ORDER BY b.date DESC, b.start_time DESC');
$bk->execute([$me['id']]); $bk = $bk->fetchAll();
$itemQ = $pdo->prepare('SELECT bi.*, e.name FROM booking_items bi JOIN equipment e ON e.id=bi.equipment_id WHERE booking_id=?');
$loans = $pdo->prepare('SELECT * FROM equipment_loans WHERE user_id=? ORDER BY date_from DESC'); $loans->execute([$me['id']]); $loans = $loans->fetchAll();
$loanItemQ = $pdo->prepare('SELECT li.qty, e.name FROM equipment_loan_items li JOIN equipment e ON e.id=li.equipment_id WHERE loan_id=?');
include 'header.php';
?>
<section class="page"><div class="container stack">
  <div class="page-head"><div><div class="eyebrow">PORTAL PENGGUNA</div><h1>Halo, <em><?= e(explode(' ', trim($me['name']))[0]) ?>.</em></h1><p>Pantau pengajuan ruangan dan alat lapangan Anda di satu tempat.</p></div>
    <a class="btn btn-primary btn-small" href="fasilitas.php">Ajukan peminjaman</a></div>
  <?php
    $stWait = 0; $stOk = 0; $stDone = 0;
    foreach (array_merge($bk, $loans) as $x) { if ($x['status'] === 'menunggu') $stWait++; elseif (in_array($x['status'], ['disetujui','disetujui_sebagian','berlangsung','diserahkan'], true)) $stOk++; elseif (in_array($x['status'], ['selesai','dikembalikan'], true)) $stDone++; }
    $stNew = 0; foreach ($notes as $nn) if (!$nn['is_read']) $stNew++;
  ?>
  <div class="stat-cards">
    <div class="stat-card"><span class="stat-ic"><?= dash_icon('clip') ?></span><small>Menunggu persetujuan</small><b><?= $stWait ?></b></div>
    <div class="stat-card"><span class="stat-ic"><?= dash_icon('booking') ?></span><small>Disetujui / berjalan</small><b><?= $stOk ?></b></div>
    <div class="stat-card"><span class="stat-ic"><?= dash_icon('shield') ?></span><small>Selesai</small><b><?= $stDone ?></b></div>
    <div class="stat-card"><span class="stat-ic"><?= dash_icon('alert') ?></span><small>Notifikasi baru</small><b><?= $stNew ?></b></div>
  </div>

  <div class="card">
    <h3>Notifikasi</h3>
    <?php if (!$notes): ?><p>Belum ada notifikasi.</p><?php endif; ?>
    <?php foreach ($notes as $n): ?>
      <p><?= $n['is_read'] ? '' : '<span class="badge badge-wait">Baru</span> ' ?><?= e($n['message']) ?>
         <small>(<?= e($n['created_at']) ?>)</small></p>
    <?php endforeach; ?>
    <?php if ($notes): ?><form method="post" class="inline"><?= csrf_field() ?><button name="readall" value="1" class="btn btn-outline btn-sm">Tandai sudah dibaca</button></form><?php endif; ?>
  </div>

  <?php if (!$bk): ?><p>Anda belum punya peminjaman. <a class="text-link" href="fasilitas.php">Lihat fasilitas</a>.</p><?php endif; ?>
  <?php foreach ($bk as $b): $itemQ->execute([$b['id']]); $items = $itemQ->fetchAll(); ?>
    <article class="card booking-detail">
      <div>
        <h3><?= e($b['room']) ?> <?= status_badge($b['status']) ?></h3>
        <p><?= e(date_label($b)) ?>, <?= e(time_label($b)) ?><br>
           Tujuan: <?= e($b['purpose']) ?> (<?= (int)$b['people'] ?> orang)</p>
        <?php if ($items): ?><p><strong>Alat tambahan:</strong><br>
          <?php foreach ($items as $i): ?>
            <?= e($i['name']) ?> × <?= (int)$i['qty'] ?> —
            <?= $i['approved'] === null ? 'menunggu' : ($i['approved'] ? 'disetujui' : 'tidak disetujui') ?><br>
          <?php endforeach; ?></p><?php endif; ?>
        <?php if ($b['status'] === 'ditolak'): ?><p><strong>Alasan:</strong> <?= e($b['reject_reason']) ?></p><?php endif; ?>
        <?php if (in_array($b['status'], ['menunggu','disetujui','disetujui_sebagian']) && $b['date'] > date('Y-m-d')): ?>
          <form method="post" onsubmit="return confirm('Batalkan peminjaman ini?')"><?= csrf_field() ?>
            <button name="cancel" value="<?= (int)$b['id'] ?>" class="btn btn-danger btn-sm">Batalkan</button></form>
        <?php endif; ?>
      </div>
      <?php if (in_array($b['status'], ['disetujui','disetujui_sebagian','berlangsung'])): ?>
        <div><p>Tunjukkan kode ini ke admin:</p>
          <div class="qr-box" data-qr="<?= e($b['code']) ?>"></div>
          <p class="code"><?= e($b['code']) ?></p></div>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>

  <h2>Peminjaman alat lapangan</h2>
  <p><a class="btn btn-outline btn-sm" href="pinjam_alat.php">Pinjam alat</a></p>
  <?php if (!$loans): ?><p>Belum ada peminjaman alat.</p><?php endif; ?>
  <?php foreach ($loans as $ln): $loanItemQ->execute([$ln['id']]); $li = $loanItemQ->fetchAll(); ?>
    <article class="card booking-detail">
      <div>
        <h3>Alat lapangan <?= status_badge($ln['status']) ?></h3>
        <p><?= e($ln['date_from']) ?> s/d <?= e($ln['date_to']) ?><br>Tujuan: <?= e($ln['purpose']) ?></p>
        <p><?php foreach ($li as $i): ?><?= e($i['name']) ?> × <?= (int)$i['qty'] ?><br><?php endforeach; ?></p>
        <?php if ($ln['status'] === 'ditolak'): ?><p><strong>Alasan:</strong> <?= e($ln['reject_reason']) ?></p><?php endif; ?>
        <?php if ($ln['condition_note']): ?><p>Catatan pengembalian: <?= e($ln['condition_note']) ?></p><?php endif; ?>
        <?php if (in_array($ln['status'], ['menunggu','disetujui']) && $ln['date_from'] > date('Y-m-d')): ?>
          <form method="post" onsubmit="return confirm('Batalkan peminjaman alat ini?')"><?= csrf_field() ?>
            <button name="cancel_loan" value="<?= (int)$ln['id'] ?>" class="btn btn-danger btn-sm">Batalkan</button></form>
        <?php endif; ?>
      </div>
      <?php if (in_array($ln['status'], ['disetujui','diserahkan'])): ?>
        <div><p>Tunjukkan kode ini ke admin:</p><div class="qr-box" data-qr="<?= e($ln['code']) ?>"></div><p class="code"><?= e($ln['code']) ?></p></div>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
</div></section>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>document.querySelectorAll('[data-qr]').forEach(function(el){new QRCode(el,{text:el.dataset.qr,width:150,height:150});});</script>
<?php include 'footer.php'; ?>
