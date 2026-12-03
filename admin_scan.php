<?php
$pageTitle = 'Scan QR'; $currentPage = 'a5';
require __DIR__.'/config.php';
$me = require_role(['admin', 'superadmin']);
$code = strtolower(trim($_REQUEST['code'] ?? ''));

// Satu kode QR bisa milik booking ruangan (check-in/check-out) atau peminjaman alat (diserahkan/dikembalikan)
function find_booking(PDO $pdo, string $code) {
    $s = $pdo->prepare('SELECT b.*, r.name room, u.name uname, u.phone FROM bookings b JOIN rooms r ON r.id=b.room_id JOIN users u ON u.id=b.user_id WHERE b.code=?');
    $s->execute([$code]); return $s->fetch();
}
function find_loan(PDO $pdo, string $code) {
    $s = $pdo->prepare('SELECT l.*, u.name uname, u.phone FROM equipment_loans l JOIN users u ON u.id=l.user_id WHERE l.code=?');
    $s->execute([$code]); return $s->fetch();
}
$b = $code !== '' ? find_booking($pdo, $code) : null;
$l = ($code !== '' && !$b) ? find_loan($pdo, $code) : null;
$today = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($b || $l)) {
    csrf_check();
    $act = $_POST['act'] ?? '';
    if ($b) {
        if ($act === 'checkin') {
            if (!in_array($b['status'], ['disetujui','disetujui_sebagian'])) flash('no', 'Booking belum/tidak disetujui atau sudah dipakai.');
            elseif ($today < $b['date'] || $today > $b['date_end']) flash('no', 'Hari ini di luar jadwal booking ('.date_label($b).').');
            else { $pdo->prepare("UPDATE bookings SET status='berlangsung', checkin_at=NOW() WHERE id=?")->execute([$b['id']]); log_act((int)$me['id'], 'checkin', $b['code']); flash('ok', 'Check-in berhasil.'); }
        } elseif ($act === 'checkout' && $b['status'] === 'berlangsung') {
            $pdo->prepare("UPDATE bookings SET status='selesai', checkout_at=NOW(), condition_note=? WHERE id=?")->execute([trim($_POST['note'] ?? '') ?: 'Baik', $b['id']]);
            log_act((int)$me['id'], 'checkout', $b['code']); flash('ok', 'Check-out tercatat.');
        }
    } else {
        if ($act === 'give') {
            if ($l['status'] !== 'disetujui') flash('no', 'Peminjaman belum disetujui atau alat sudah diserahkan.');
            elseif ($today < $l['date_from'] || $today > $l['date_to']) flash('no', 'Hari ini di luar jadwal peminjaman ('.$l['date_from'].' s/d '.$l['date_to'].').');
            else { $pdo->prepare("UPDATE equipment_loans SET status='diserahkan', given_at=NOW() WHERE id=?")->execute([$l['id']]); log_act((int)$me['id'], 'loan_given', $l['code']); flash('ok', 'Alat tercatat diserahkan.'); }
        } elseif ($act === 'return' && $l['status'] === 'diserahkan') {
            $pdo->prepare("UPDATE equipment_loans SET status='dikembalikan', returned_at=NOW(), condition_note=? WHERE id=?")->execute([trim($_POST['note'] ?? '') ?: 'Baik', $l['id']]);
            notify((int)$l['user_id'], 'Alat yang Anda pinjam telah tercatat dikembalikan. Terima kasih.');
            log_act((int)$me['id'], 'loan_returned', $l['code']); flash('ok', 'Pengembalian alat tercatat.');
        }
    }
    redirect('admin_scan.php?code='.urlencode($code));
}
$items = [];
if ($b) { $q = $pdo->prepare('SELECT bi.*, e.name FROM booking_items bi JOIN equipment e ON e.id=bi.equipment_id WHERE booking_id=?'); $q->execute([$b['id']]); $items = $q->fetchAll(); }
if ($l) { $q = $pdo->prepare('SELECT li.*, e.name FROM equipment_loan_items li JOIN equipment e ON e.id=li.equipment_id WHERE loan_id=?'); $q->execute([$l['id']]); $items = $q->fetchAll(); }
include 'header.php';
?>
<section class="page"><div class="container stack">
  <h1>Scan QR</h1>
  <div class="card">
    <div id="reader" style="max-width:380px"></div>
    <form method="get" class="form"><label>Atau ketik kode</label>
      <input name="code" id="code" value="<?= e($code) ?>" autocomplete="off">
      <button class="btn btn-primary btn-sm">Cari</button></form>
  </div>

  <?php if ($code !== '' && !$b && !$l): ?><div class="alert alert-no">Kode tidak ditemukan.</div><?php endif; ?>

  <?php if ($b): ?>
    <article class="card">
      <h3>Booking ruangan: <?= e($b['room']) ?> <?= status_badge($b['status']) ?></h3>
      <p>Peminjam: <?= e($b['uname']) ?> (<?= e($b['phone']) ?>)<br>
         <?= e(date_label($b)) ?>, <?= e(time_label($b)) ?> · <?= (int)$b['people'] ?> orang<br>Tujuan: <?= e($b['purpose']) ?></p>
      <p><strong>Alat tambahan yang disetujui:</strong>
        <?php $ok = array_filter($items, fn($i) => $i['approved'] == 1); echo $ok ? '' : 'tidak ada'; ?></p>
      <?php foreach ($ok as $i): ?><div><?= e($i['name']) ?> × <?= (int)$i['qty'] ?></div><?php endforeach; ?>
      <form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="code" value="<?= e($b['code']) ?>">
        <?php if (in_array($b['status'], ['disetujui','disetujui_sebagian'])): ?>
          <button name="act" value="checkin" class="btn btn-primary">Check-in</button>
        <?php elseif ($b['status'] === 'berlangsung'): ?>
          <label>Catatan kondisi alat/ruangan</label><input name="note" placeholder="Baik / ada yang rusak">
          <button name="act" value="checkout" class="btn btn-primary">Check-out</button>
        <?php endif; ?>
      </form>
    </article>
  <?php endif; ?>

  <?php if ($l): ?>
    <article class="card">
      <h3>Peminjaman alat <?= status_badge($l['status']) ?></h3>
      <p>Peminjam: <?= e($l['uname']) ?> (<?= e($l['phone']) ?>)<br>
         <?= e($l['date_from']) ?> s/d <?= e($l['date_to']) ?><br>Tujuan: <?= e($l['purpose']) ?></p>
      <p><strong>Alat:</strong></p>
      <?php foreach ($items as $i): ?><div><?= e($i['name']) ?> × <?= (int)$i['qty'] ?></div><?php endforeach; ?>
      <form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="code" value="<?= e($l['code']) ?>">
        <?php if ($l['status'] === 'disetujui'): ?>
          <button name="act" value="give" class="btn btn-primary">Diserahkan</button>
        <?php elseif ($l['status'] === 'diserahkan'): ?>
          <label>Catatan kondisi alat saat kembali</label><input name="note" placeholder="Baik / ada yang rusak atau hilang">
          <button name="act" value="return" class="btn btn-primary">Dikembalikan</button>
        <?php endif; ?>
      </form>
    </article>
  <?php endif; ?>
</div></section>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"></script>
<script>
(function(){
  if (!window.Html5Qrcode) return;
  var r = new Html5Qrcode('reader');
  r.start({facingMode:'environment'}, {fps:10, qrbox:220}, function(t){
    r.stop().then(function(){ location.href='admin_scan.php?code='+encodeURIComponent(t); });
  }).catch(function(){ document.getElementById('reader').textContent='Kamera tidak tersedia. Gunakan input manual (butuh HTTPS).'; });
})();
</script>
<?php include 'footer.php'; ?>
