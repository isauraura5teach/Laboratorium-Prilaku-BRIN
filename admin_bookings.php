<?php
$pageTitle = 'Pengajuan masuk · Laboratorium Perilaku OR TKPEKM'; $currentPage = '';
require __DIR__.'/config.php';
$me = require_role(['admin','superadmin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $s = $pdo->prepare("SELECT b.*, r.name room FROM bookings b JOIN rooms r ON r.id=b.room_id WHERE b.id=? AND b.status='menunggu'");
    $s->execute([(int)($_POST['id'] ?? 0)]);
    if ($b = $s->fetch()) {
        $label = $b['room'].' ('.date_label($b).($b['date'] === $b['date_end'] ? ' '.substr($b['start_time'],0,5).'–'.substr($b['end_time'],0,5) : '').')';
        if (($_POST['act'] ?? '') === 'tolak') {
            $reason = trim($_POST['reason'] ?? '');
            if ($reason === '') { flash('no', 'Alasan penolakan wajib diisi.'); redirect('admin_bookings.php'); }
            $pdo->prepare("UPDATE bookings SET status='ditolak', reject_reason=?, decided_by=? WHERE id=?")->execute([$reason, $me['id'], $b['id']]);
            $pdo->prepare('UPDATE booking_items SET approved=0 WHERE booking_id=?')->execute([$b['id']]);
            notify((int)$b['user_id'], "Peminjaman $label ditolak. Alasan: $reason");
            log_act((int)$me['id'], 'booking_reject', $b['code']);
            flash('ok', 'Pengajuan ditolak.');
        } elseif (room_conflict((int)$b['room_id'], $b['date'], $b['start_time'], $b['end_time'], (int)$b['id'], $b['date_end'])) {
            flash('no', 'Tidak bisa disetujui: ruangan sudah terpakai pada jam tersebut.');
        } else {
            $items = $pdo->prepare('SELECT * FROM booking_items WHERE booking_id=?'); $items->execute([$b['id']]);
            $all = true;
            foreach ($items->fetchAll() as $it) {
                $ok = isset($_POST['item'][$it['id']]) && equip_free((int)$it['equipment_id'], $b['date'], $b['start_time'], $b['end_time'], (int)$b['id'], $b['date_end']) >= (int)$it['qty'];
                $pdo->prepare('UPDATE booking_items SET approved=? WHERE id=?')->execute([$ok ? 1 : 0, $it['id']]);
                if (!$ok) $all = false;
            }
            $st = $all ? 'disetujui' : 'disetujui_sebagian';
            $pdo->prepare('UPDATE bookings SET status=?, decided_by=? WHERE id=?')->execute([$st, $me['id'], $b['id']]);
            notify((int)$b['user_id'], $all
                ? "Peminjaman $label disetujui penuh. Tunjukkan kode QR ke admin saat tiba."
                : "Peminjaman $label disetujui untuk ruangan dan perlengkapan bawaan saja. Sebagian alat tambahan tidak disetujui. Cek detail di website.");
            log_act((int)$me['id'], 'booking_'.$st, $b['code']);
            flash('ok', 'Pengajuan diproses: '.($all ? 'disetujui penuh.' : 'disetujui sebagian.'));
        }
    }
    redirect('admin_bookings.php');
}

$pending = $pdo->query("SELECT b.*, r.name room, u.name uname, u.phone, u.role FROM bookings b JOIN rooms r ON r.id=b.room_id JOIN users u ON u.id=b.user_id
    WHERE b.status='menunggu' ORDER BY b.date, b.start_time")->fetchAll();
$itemQ = $pdo->prepare('SELECT bi.*, e.name FROM booking_items bi JOIN equipment e ON e.id=bi.equipment_id WHERE booking_id=?');
$history = $pdo->query("SELECT b.*, r.name room, u.name uname FROM bookings b JOIN rooms r ON r.id=b.room_id JOIN users u ON u.id=b.user_id
    WHERE b.status<>'menunggu' ORDER BY b.id DESC LIMIT 15")->fetchAll();
include 'header.php';
?>
<section class="page"><div class="container stack">
  <h1>Pengajuan masuk</h1>
  <?php if (!$pending): ?><p>Tidak ada pengajuan yang menunggu.</p><?php endif; ?>
  <?php foreach ($pending as $b): $itemQ->execute([$b['id']]); $items = $itemQ->fetchAll(); ?>
    <article class="card">
      <h3><?= e($b['room']) ?> — <?= e($b['uname']) ?> (<?= e($b['phone']) ?>)</h3>
      <p><?= e(date_label($b)) ?>, <?= e(time_label($b)) ?> · <?= (int)$b['people'] ?> orang<?= $b['date'] !== $b['date_end'] ? ' <span class="badge badge-wait">Beberapa hari</span>' : '' ?><br>
         Tujuan: <?= e($b['purpose']) ?>
         <?php if ($b['proposal_file']): ?><br>Proposal: <a class="text-link" target="_blank" href="uploads/<?= e($b['proposal_file']) ?>">buka berkas</a><?php endif; ?>
         <?php if ($b['letter_file']): ?><br>Surat pengantar: <a class="text-link" target="_blank" href="uploads/<?= e($b['letter_file']) ?>">buka berkas</a><?php endif; ?></p>
      <form method="post" class="form">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
        <?php if ($items): ?><p><strong>Alat tambahan (centang yang disetujui):</strong></p>
          <?php foreach ($items as $i): ?>
            <label class="check"><input type="checkbox" name="item[<?= (int)$i['id'] ?>]" value="1" checked> <?= e($i['name']) ?> × <?= (int)$i['qty'] ?></label>
          <?php endforeach; ?>
        <?php endif; ?>
        <label>Alasan (wajib bila menolak)</label><input name="reason">
        <button name="act" value="setuju" class="btn btn-primary btn-sm">Setujui</button>
        <button name="act" value="tolak" class="btn btn-outline btn-sm">Tolak</button>
      </form>
    </article>
  <?php endforeach; ?>

  <h2>Riwayat terbaru</h2>
  <div class="table-wrap"><table>
    <tr><th>Tanggal</th><th>Ruangan</th><th>Peminjam</th><th>Status</th><th>Kode</th></tr>
    <?php foreach ($history as $h): ?>
      <tr><td><?= e(date_label($h)) ?></td><td><?= e($h['room']) ?></td><td><?= e($h['uname']) ?></td><td><?= status_badge($h['status']) ?><?= $h['auto_approved'] ? ' <small>(otomatis)</small>' : '' ?></td><td class="code"><?= e($h['code']) ?></td></tr>
    <?php endforeach; ?>
  </table></div>
</div></section>
<?php include 'footer.php'; ?>
