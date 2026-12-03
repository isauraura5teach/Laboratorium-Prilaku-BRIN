<?php
$pageTitle = 'Kalender ketersediaan · Laboratorium Perilaku OR TKPEKM'; $currentPage = 'kalender';
require __DIR__.'/config.php';
$rooms = $pdo->query("SELECT * FROM rooms WHERE status='tersedia' ORDER BY name")->fetchAll();
$roomId = (int)($_GET['room'] ?? ($rooms[0]['id'] ?? 0));
$room = null; foreach ($rooms as $r) if ((int)$r['id'] === $roomId) $room = $r;
if (!$room && $rooms) { $room = $rooms[0]; $roomId = (int)$room['id']; }

$month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $_GET['month'] ?? '') ? $_GET['month'] : date('Y-m');
$first = new DateTime($month.'-01');
$daysIn = (int)$first->format('t');
$startDow = (int)$first->format('N');                 // 1 = Senin
$prev = (clone $first)->modify('-1 month')->format('Y-m');
$next = (clone $first)->modify('+1 month')->format('Y-m');
$bulan = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$selected = preg_match('/^'.$month.'-\d{2}$/', $_GET['date'] ?? '') ? $_GET['date'] : '';

$byDay = [];        // 'Y-m-d' => list interval [mulai, selesai] dalam menit
if ($room) {
    $from = $month.'-01'; $to = $month.'-'.sprintf('%02d', $daysIn);
    $q = $pdo->prepare("SELECT date, date_end, start_time, end_time FROM bookings WHERE room_id=? AND status IN ".ACTIVE." AND date <= ? AND date_end >= ?");
    $q->execute([$room['id'], $to, $from]);
    foreach ($q->fetchAll() as $b) {
        $d = new DateTime(max($b['date'], $from)); $end = new DateTime(min($b['date_end'], $to));
        for (; $d <= $end; $d->modify('+1 day')) {
            $byDay[$d->format('Y-m-d')][] = [substr($b['start_time'],0,5), substr($b['end_time'],0,5)];
        }
    }
}
function mins(string $t): int { return (int)substr($t,0,2) * 60 + (int)substr($t,3,2); }
function day_state(array $iv, array $room): string {
    if (!$iv) return 'kosong';
    $o = mins($room['open_time']); $c = mins($room['close_time']);
    usort($iv, fn($a, $b) => mins($a[0]) <=> mins($b[0]));
    $cursor = $o;
    foreach ($iv as [$s, $e]) {
        if (mins($s) > $cursor) return 'sebagian';
        $cursor = max($cursor, mins($e));
    }
    return $cursor >= $c ? 'penuh' : 'sebagian';
}
$today = date('Y-m-d');
include 'header.php';
?>
<section class="page"><div class="container stack">
  <h1>Kalender ketersediaan</h1>
  <?php if (!$room): ?><p>Belum ada ruangan yang tersedia.</p><?php else: ?>
  <form method="get" class="form cal-filter">
    <input type="hidden" name="month" value="<?= e($month) ?>">
    <label for="room">Ruangan</label>
    <select name="room" id="room" onchange="this.form.submit()">
      <?php foreach ($rooms as $r): ?><option value="<?= (int)$r['id'] ?>" <?= (int)$r['id']===$roomId ? 'selected' : '' ?>><?= e($r['name']) ?></option><?php endforeach; ?>
    </select>
    <noscript><button class="btn btn-primary btn-sm">Tampilkan</button></noscript>
  </form>

  <div class="cal-head">
    <a class="btn btn-outline btn-sm" href="?room=<?= $roomId ?>&month=<?= $prev ?>">Bulan sebelumnya</a>
    <h2><?= $bulan[(int)$first->format('n')] ?> <?= $first->format('Y') ?></h2>
    <a class="btn btn-outline btn-sm" href="?room=<?= $roomId ?>&month=<?= $next ?>">Bulan berikutnya</a>
  </div>

  <div class="cal" role="grid" aria-label="Kalender <?= e($room['name']) ?>">
    <?php foreach (['Sen','Sel','Rab','Kam','Jum','Sab','Min'] as $h): ?><div class="cal-dow"><?= $h ?></div><?php endforeach; ?>
    <?php for ($i = 1; $i < $startDow; $i++): ?><div class="cal-cell cal-empty"></div><?php endfor; ?>
    <?php for ($d = 1; $d <= $daysIn; $d++):
        $date = sprintf('%s-%02d', $month, $d);
        $state = $date < $today ? 'lalu' : day_state($byDay[$date] ?? [], $room);
        $label = ['kosong'=>'Kosong','sebagian'=>'Sebagian terisi','penuh'=>'Penuh','lalu'=>'Sudah lewat'][$state]; ?>
      <a class="cal-cell cal-<?= $state ?> <?= $date === $selected ? 'cal-sel' : '' ?>" href="?room=<?= $roomId ?>&month=<?= $month ?>&date=<?= $date ?>#detail"
         aria-label="<?= $d ?> <?= $bulan[(int)$first->format('n')] ?>: <?= $label ?>">
        <span class="cal-num"><?= $d ?></span><span class="cal-state"><?= $label ?></span>
      </a>
    <?php endfor; ?>
  </div>
  <p class="cal-legend"><span class="dot dot-kosong"></span>Kosong <span class="dot dot-sebagian"></span>Sebagian terisi <span class="dot dot-penuh"></span>Penuh <span class="dot dot-lalu"></span>Sudah lewat</p>

  <?php if ($selected): $iv = $byDay[$selected] ?? []; usort($iv, fn($a,$b)=>mins($a[0])<=>mins($b[0])); ?>
  <div class="card" id="detail">
    <h3><?= e($selected) ?> · <?= e($room['name']) ?></h3>
    <p>Jam operasional <?= substr($room['open_time'],0,5) ?>–<?= substr($room['close_time'],0,5) ?>.</p>
    <?php if (!$iv): ?><p>Belum ada pemesanan pada hari ini.</p>
    <?php else: ?><p>Sudah dipesan:</p><ul><?php foreach ($iv as [$s,$e]): ?><li><?= e($s) ?>–<?= e($e) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <?php $u = user(); if ($selected >= $today && (!$u || $u['role'] === 'external')): ?>
      <a class="btn btn-primary btn-sm" href="book.php?room=<?= $roomId ?>&date=<?= e($selected) ?>">Booking tanggal ini</a>
    <?php endif; ?>
  </div>
  <?php endif; ?>
  <?php endif; ?>
</div></section>
<?php include 'footer.php'; ?>
