<?php
$pageTitle = 'Ajukan peminjaman · Laboratorium Perilaku OR TKPEKM'; $currentPage = 'fasilitas';
require __DIR__.'/config.php';
$me = require_role(['external']);
$s = $pdo->prepare("SELECT * FROM rooms WHERE id=? AND status='tersedia'"); $s->execute([(int)($_GET['room'] ?? 0)]);
$room = $s->fetch();
if (!$room) { flash('no', 'Ruangan tidak tersedia.'); redirect('fasilitas.php'); }
$equip = $pdo->query("SELECT * FROM equipment WHERE status='tersedia' AND category='tambahan' ORDER BY name")->fetchAll();
$open = substr($room['open_time'], 0, 5); $close = substr($room['close_time'], 0, 5);

function ok_date(?string $d): bool {
    return $d && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && checkdate((int)substr($d,5,2), (int)substr($d,8,2), (int)substr($d,0,4));
}
$err = [];
$v = ['mode'=>'single','date'=>ok_date($_GET['date'] ?? null) ? $_GET['date'] : '','date_end'=>'','start'=>'','end'=>'','purpose'=>'','people'=>'1'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    $multi = $v['mode'] === 'multi';
    $people = (int)$v['people'];
    $today = date('Y-m-d');

    if (!ok_date($v['date']) || $v['date'] < $today) $err[] = 'Tanggal mulai tidak valid atau sudah lewat.';
    if ($multi) {
        if (!ok_date($v['date_end']) || $v['date_end'] <= $v['date']) $err[] = 'Tanggal selesai harus setelah tanggal mulai.';
        elseif (!$err) {
            $days = (new DateTime($v['date']))->diff(new DateTime($v['date_end']))->days + 1;
            if ($days > MAX_BOOKING_DAYS) $err[] = 'Booking beberapa hari maksimal '.MAX_BOOKING_DAYS.' hari.';
        }
        $v['start'] = $open; $v['end'] = $close; $dateEnd = $v['date_end'];
        if (empty($_FILES['proposal']['name'])) $err[] = 'Proposal wajib diunggah untuk booking lebih dari satu hari.';
    } else {
        $dateEnd = $v['date'];
        if (!preg_match('/^\d{2}:\d{2}$/', $v['start']) || !preg_match('/^\d{2}:\d{2}$/', $v['end']) || $v['start'] >= $v['end']) $err[] = 'Jam mulai harus sebelum jam selesai.';
        elseif ($v['start'] < $open || $v['end'] > $close) $err[] = "Di luar jam operasional ruangan ({$open}–{$close}).";
    }
    if ($v['purpose'] === '') $err[] = 'Tujuan penggunaan wajib diisi.';
    if ($people < 1 || $people > $room['capacity']) $err[] = 'Jumlah orang maksimal '.$room['capacity'].'.';
    if (empty($_POST['sop'])) $err[] = 'Anda harus menyetujui SOP.';

    $req = [];
    foreach (($_POST['eq'] ?? []) as $eid => $qty) { if ((int)$qty > 0) $req[(int)$eid] = (int)$qty; }

    $proposal = $letter = null; $upErr = null;
    if (!$err) {
        if ($multi) {
            $proposal = save_upload($_FILES['proposal'], ['pdf'=>['application/pdf'], 'docx'=>['application/vnd.openxmlformats-officedocument.wordprocessingml.document','application/zip'], 'doc'=>['application/msword']], 5*1024*1024, $upErr);
            if (!$proposal) $err[] = 'Proposal harus PDF/DOC/DOCX maksimal 5 MB.';
        }
        if (!empty($_FILES['letter']['name'])) {
            $letter = save_upload($_FILES['letter'], ['pdf'=>['application/pdf'], 'jpg'=>['image/jpeg'], 'jpeg'=>['image/jpeg'], 'png'=>['image/png']], 2*1024*1024, $upErr);
            if (!$letter) $err[] = 'Surat pengantar harus PDF/JPG/PNG maksimal 2 MB.';
        }
    }
    if (!$err) {
        $pdo->beginTransaction();
        $pdo->prepare('SELECT id FROM rooms WHERE id=? FOR UPDATE')->execute([$room['id']]);   // cegah dua orang memesan bersamaan
        if (room_conflict((int)$room['id'], $v['date'], $v['start'], $v['end'], 0, $dateEnd)) {
            $err[] = 'Ruangan ini sudah dipesan pada jadwal tersebut. Silakan pilih jadwal lain.';
        }
        foreach ($req as $eid => $qty) {
            if (equip_free($eid, $v['date'], $v['start'], $v['end'], 0, $dateEnd) < $qty) $err[] = 'Stok salah satu alat tambahan tidak mencukupi pada jadwal ini.';
        }
        if ($err) {
            $pdo->rollBack();
            foreach ([$proposal, $letter] as $f) if ($f) @unlink(__DIR__.'/uploads/'.$f);
        } else {
            $auto = !$multi;                         // 1 hari + jadwal kosong => disetujui otomatis
            $code = bin2hex(random_bytes(6));
            $pdo->prepare('INSERT INTO bookings (code,user_id,room_id,date,date_end,start_time,end_time,purpose,people,letter_file,proposal_file,status,auto_approved) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$code, $me['id'], $room['id'], $v['date'], $dateEnd, $v['start'], $v['end'], $v['purpose'], $people, $letter, $proposal, $auto ? 'disetujui' : 'menunggu', $auto ? 1 : 0]);
            $bid = (int)$pdo->lastInsertId();
            foreach ($req as $eid => $qty) {
                $pdo->prepare('INSERT INTO booking_items (booking_id,equipment_id,qty,approved) VALUES (?,?,?,?)')->execute([$bid, $eid, $qty, $auto ? 1 : null]);
            }
            $pdo->commit();
            log_act((int)$me['id'], $auto ? 'booking_auto_approved' : 'booking_create', $code);
            $label = $room['name'].' ('.($multi ? $v['date'].' s/d '.$dateEnd : $v['date'].' '.$v['start'].'–'.$v['end']).')';
            if ($auto) {
                notify((int)$me['id'], "Peminjaman $label disetujui otomatis. Tunjukkan kode QR ke admin saat tiba.");
                flash('ok', 'Jadwal tersedia, peminjaman langsung disetujui. Kode QR ada di bawah.');
            } else {
                notify((int)$me['id'], "Pengajuan $label diterima dan menunggu penilaian pengelola.");
                notify_admins("Pengajuan baru beberapa hari dari {$me['name']}: $label. Perlu dinilai.");
                flash('ok', 'Pengajuan terkirim. Pengelola akan menilai proposal Anda.');
            }
            redirect('saya.php');
        }
    }
}
include 'header.php';
?>
<section class="page"><div class="container narrow">
  <h1>Pinjam <?= e($room['name']) ?></h1>
  <p>Sudah termasuk: <?= e($room['includes']) ?>. Kapasitas <?= (int)$room['capacity'] ?> orang, jam operasional <?= $open ?>–<?= $close ?>.
     <a class="text-link" href="kalender.php?room=<?= (int)$room['id'] ?>">Lihat kalender ketersediaan</a></p>
  <?php foreach ($err as $m): ?><div class="alert alert-no"><?= e($m) ?></div><?php endforeach; ?>

  <form method="post" enctype="multipart/form-data" class="form card" id="bookform">
    <?= csrf_field() ?>
    <label>Jenis peminjaman</label>
    <div class="choice">
      <label class="check"><input type="radio" name="mode" value="single" <?= $v['mode']!=='multi' ? 'checked' : '' ?>> Satu hari (disetujui otomatis bila jadwal kosong)</label>
      <label class="check"><input type="radio" name="mode" value="multi" <?= $v['mode']==='multi' ? 'checked' : '' ?>> Beberapa hari (perlu proposal dan penilaian pengelola)</label>
    </div>

    <div class="row">
      <div><label>Tanggal mulai</label><input type="date" name="date" min="<?= date('Y-m-d') ?>" value="<?= e($v['date']) ?>" required></div>
      <div class="multi-only" hidden><label>Tanggal selesai</label><input type="date" name="date_end" min="<?= date('Y-m-d') ?>" value="<?= e($v['date_end']) ?>"></div>
    </div>
    <div class="row single-only">
      <div><label>Jam mulai</label><input type="time" name="start" value="<?= e($v['start']) ?>" min="<?= $open ?>" max="<?= $close ?>"></div>
      <div><label>Jam selesai</label><input type="time" name="end" value="<?= e($v['end']) ?>" min="<?= $open ?>" max="<?= $close ?>"></div>
    </div>
    <p class="hint multi-only" hidden>Booking beberapa hari memakai seluruh jam operasional (<?= $open ?>–<?= $close ?>) setiap harinya, maksimal <?= MAX_BOOKING_DAYS ?> hari.</p>

    <div id="avail" class="alert alert-no" role="alert" hidden></div>
    <div id="slots" class="hint"></div>

    <label>Tujuan penggunaan</label><input name="purpose" value="<?= e($v['purpose']) ?>" placeholder="Eksperimen perilaku, FGD, wawancara, analisis data" required>
    <label>Jumlah orang</label><input type="number" name="people" min="1" max="<?= (int)$room['capacity'] ?>" value="<?= e($v['people']) ?>" required>

    <div class="multi-only" hidden><label>Proposal (wajib, PDF/DOC/DOCX maks. 5 MB)</label><input type="file" name="proposal" accept=".pdf,.doc,.docx"></div>
    <label>Surat pengantar (opsional, PDF/JPG/PNG maks. 2 MB)</label><input type="file" name="letter" accept=".pdf,.jpg,.jpeg,.png">

    <label>Peralatan tambahan (isi jumlah)</label>
    <?php foreach ($equip as $q): ?>
      <div class="row"><span><?= e($q['name']) ?> (stok <?= (int)$q['stock'] ?>)</span>
        <input type="number" name="eq[<?= (int)$q['id'] ?>]" min="0" max="<?= (int)$q['stock'] ?>" value="<?= e($_POST['eq'][$q['id']] ?? 0) ?>"></div>
    <?php endforeach; ?>

    <label class="check"><input type="checkbox" name="sop" value="1"> Saya telah membaca dan menyetujui SOP laboratorium.</label>
    <button class="btn btn-primary" type="submit" id="submitbtn">Kirim pengajuan</button>
  </form>
</div></section>

<script>
(function () {
  var f = document.getElementById('bookform'), room = <?= (int)$room['id'] ?>;
  var box = document.getElementById('avail'), slots = document.getElementById('slots'), btn = document.getElementById('submitbtn');
  var timer, seq = 0;
  function mode() { return f.querySelector('[name=mode]:checked').value; }
  function toggle() {
    var m = mode() === 'multi';
    f.querySelectorAll('.multi-only').forEach(function (el) { el.hidden = !m; });
    f.querySelectorAll('.single-only').forEach(function (el) { el.hidden = m; });
    f.proposal.required = m; f.date_end.required = m; f.start.required = !m; f.end.required = !m;
    check();
  }
  function check() { clearTimeout(timer); timer = setTimeout(run, 300); }
  function run() {
    var p = new URLSearchParams({room: room, date: f.date.value});
    if (mode() === 'multi') { if (f.date_end.value) p.set('date_end', f.date_end.value); }
    else { p.set('start', f.start.value); p.set('end', f.end.value); }
    f.querySelectorAll('input[name^="eq["]').forEach(function (i) { if (+i.value > 0) p.set(i.name, i.value); });
    if (!f.date.value) { box.hidden = true; slots.textContent = ''; btn.disabled = false; return; }
    var my = ++seq;
    fetch('availability.php?' + p.toString()).then(function (r) { return r.json(); }).then(function (d) {
      if (my !== seq) return;
      var msgs = (d.conflict ? [d.message] : []).concat(d.issues || []);
      box.hidden = msgs.length === 0; box.textContent = msgs.join(' ');
      btn.disabled = msgs.length > 0;
      slots.textContent = d.slots.length ? 'Sudah dipesan: ' + d.slots.join('; ') : (f.date.value ? 'Belum ada pemesanan pada tanggal ini.' : '');
    }).catch(function () {});
  }
  f.querySelectorAll('input').forEach(function (i) { i.addEventListener('change', check); i.addEventListener('input', check); });
  f.querySelectorAll('[name=mode]').forEach(function (i) { i.addEventListener('change', toggle); });
  toggle();
})();
</script>
<?php include 'footer.php'; ?>
