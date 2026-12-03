<?php
$pageTitle = 'Jadwal peminjaman · Laboratorium Perilaku OR TKPEKM'; $currentPage = '';
require __DIR__.'/config.php';
$me = require_role(['admin','superadmin']);
$date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date'] ?? '') ? $_GET['date'] : date('Y-m-d');
$q = $pdo->prepare("SELECT b.*, r.name room, u.name uname, u.phone FROM bookings b JOIN rooms r ON r.id=b.room_id JOIN users u ON u.id=b.user_id
    WHERE ? BETWEEN b.date AND b.date_end AND b.status NOT IN ('ditolak','dibatalkan') ORDER BY r.name, b.start_time");
$q->execute([$date]); $rows = $q->fetchAll();
include 'header.php';
?>
<section class="page"><div class="container stack">
  <h1>Jadwal ruangan</h1>
  <form method="get" class="form"><div class="row">
    <input type="date" name="date" value="<?= e($date) ?>">
    <div><button class="btn btn-primary btn-sm">Tampilkan</button></div></div></form>
  <div class="table-wrap"><table>
    <tr><th>Ruangan</th><th>Jam</th><th>Peminjam</th><th>Telepon</th><th>Status</th><th>Kode</th></tr>
    <?php if (!$rows): ?><tr><td colspan="6">Tidak ada peminjaman pada tanggal ini.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): ?>
      <tr><td><?= e($r['room']) ?></td><td><?= e(time_label($r)) ?><?= $r['date'] !== $r['date_end'] ? '<br><small>'.e(date_label($r)).'</small>' : '' ?></td>
          <td><?= e($r['uname']) ?></td><td><?= e($r['phone']) ?></td><td><?= status_badge($r['status']) ?></td><td class="code"><?= e($r['code']) ?></td></tr>
    <?php endforeach; ?>
  </table></div>
</div></section>
<?php include 'footer.php'; ?>
