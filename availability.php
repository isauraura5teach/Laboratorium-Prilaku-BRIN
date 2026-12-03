<?php
// Endpoint JSON untuk cek ketersediaan secara langsung (dipakai form booking dan kalender).
// Tidak membuka data pribadi: hanya jam yang sudah terpakai.
require __DIR__.'/config.php';
header('Content-Type: application/json; charset=utf-8');

function valid_date(?string $d): bool {
    return $d && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && checkdate((int)substr($d,5,2), (int)substr($d,8,2), (int)substr($d,0,4));
}
$out = ['conflict' => false, 'message' => '', 'slots' => [], 'issues' => []];
$st = $pdo->prepare('SELECT * FROM rooms WHERE id=?'); $st->execute([(int)($_GET['room'] ?? 0)]);
$room = $st->fetch();
$date = $_GET['date'] ?? '';
if (!$room || !valid_date($date)) { echo json_encode($out); exit; }
$dateEnd = valid_date($_GET['date_end'] ?? null) ? $_GET['date_end'] : $date;
if ($dateEnd < $date) $dateEnd = $date;
$multi = $dateEnd > $date;
$s = $multi ? substr($room['open_time'],0,5) : ($_GET['start'] ?? '');
$e = $multi ? substr($room['close_time'],0,5) : ($_GET['end'] ?? '');

// Jam yang sudah terpakai pada rentang tanggal tersebut
$q = $pdo->prepare("SELECT date, date_end, start_time, end_time FROM bookings WHERE room_id=? AND status IN ".ACTIVE." AND ? <= date_end AND ? >= date ORDER BY date, start_time LIMIT 12");
$q->execute([$room['id'], $date, $dateEnd]);
foreach ($q->fetchAll() as $b) {
    $out['slots'][] = ($b['date'] === $b['date_end'] ? $b['date'].' ' : $b['date'].' s/d '.$b['date_end'].' ')
                    .($b['date'] === $b['date_end'] ? substr($b['start_time'],0,5).'–'.substr($b['end_time'],0,5) : 'sepanjang hari');
}

if (preg_match('/^\d{2}:\d{2}$/', $s) && preg_match('/^\d{2}:\d{2}$/', $e) && $s < $e) {
    $c = conflicting_bookings((int)$room['id'], $date, $s, $e, 0, $dateEnd);
    if ($c) {
        $out['conflict'] = true;
        $first = $c[0];
        $out['message'] = 'Ruangan ini sudah dipesan pada '.($first['date'] === $first['date_end']
            ? $first['date'].' pukul '.substr($first['start_time'],0,5).'–'.substr($first['end_time'],0,5)
            : $first['date'].' s/d '.$first['date_end']).'. Silakan pilih jadwal lain.';
    }
    foreach (($_GET['eq'] ?? []) as $eid => $qty) {
        $qty = (int)$qty; $eid = (int)$eid;
        if ($qty < 1) continue;
        $free = equip_free($eid, $date, $s, $e, 0, $dateEnd);
        if ($free < $qty) {
            $n = $pdo->prepare('SELECT name FROM equipment WHERE id=?'); $n->execute([$eid]);
            $out['issues'][] = ($n->fetchColumn() ?: 'Alat').' tidak mencukupi pada jadwal ini (tersisa '.max(0, $free).').';
        }
    }
}
echo json_encode($out, JSON_UNESCAPED_UNICODE);
