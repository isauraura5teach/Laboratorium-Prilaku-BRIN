<?php
$pageTitle = 'Pinjam alat lapangan · Laboratorium Perilaku OR TKPEKM'; $currentPage = 'alat';
require __DIR__.'/config.php';
$me = require_role(['external']);
$items = $pdo->query("SELECT * FROM equipment WHERE category='lapangan' AND status='tersedia' ORDER BY name")->fetchAll();
$err = []; $v = ['date_from'=>'', 'date_to'=>'', 'purpose'=>''];
function ok_d(?string $d): bool { return $d && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && checkdate((int)substr($d,5,2), (int)substr($d,8,2), (int)substr($d,0,4)); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    if (!ok_d($v['date_from']) || $v['date_from'] < date('Y-m-d')) $err[] = 'Tanggal pinjam tidak valid atau sudah lewat.';
    if (!ok_d($v['date_to']) || $v['date_to'] < $v['date_from']) $err[] = 'Tanggal kembali harus sama dengan atau setelah tanggal pinjam.';
    elseif (!$err && (new DateTime($v['date_from']))->diff(new DateTime($v['date_to']))->days + 1 > MAX_BOOKING_DAYS) $err[] = 'Peminjaman alat maksimal '.MAX_BOOKING_DAYS.' hari.';
    if ($v['purpose'] === '') $err[] = 'Tujuan penggunaan wajib diisi.';
    if (empty($_POST['sop'])) $err[] = 'Anda harus menyetujui ketentuan peminjaman alat.';
    $req = [];
    foreach (($_POST['eq'] ?? []) as $eid => $qty) { if ((int)$qty > 0) $req[(int)$eid] = (int)$qty; }
    $valid = array_column($items, 'id');
    foreach ($req as $eid => $q) if (!in_array($eid, array_map('intval', $valid), true)) unset($req[$eid]);
    if (!$req) $err[] = 'Pilih minimal satu alat.';
    $letter = null;
    if (empty($_FILES['letter']['name'])) $err[] = 'Surat pengantar dari kepala pusat wajib diunggah.';
    elseif (!$err) {
        $up = null; $letter = save_upload($_FILES['letter'], upload_rules(['pdf','jpg','jpeg','png']), 2*1024*1024, $up);
        if (!$letter) $err[] = 'Surat pengantar harus PDF/JPG/PNG maksimal 2 MB.';
    }
    if (!$err) {
        $pdo->beginTransaction();
        $ids = implode(',', array_map('intval', array_keys($req)));
        $pdo->query("SELECT id FROM equipment WHERE id IN ($ids) FOR UPDATE")->fetchAll();   // cegah pesanan bersamaan
        foreach ($req as $eid => $qty) {
            if (loan_equip_free($eid, $v['date_from'], $v['date_to']) < $qty) $err[] = 'Stok salah satu alat tidak mencukupi pada tanggal tersebut.';
        }
        if ($err) { $pdo->rollBack(); delete_upload($letter); }
        else {
            $code = bin2hex(random_bytes(6));
            $pdo->prepare('INSERT INTO equipment_loans (code,user_id,date_from,date_to,purpose,letter_file) VALUES (?,?,?,?,?,?)')
                ->execute([$code, $me['id'], $v['date_from'], $v['date_to'], $v['purpose'], $letter]);
            $lid = (int)$pdo->lastInsertId();
            foreach ($req as $eid => $qty) $pdo->prepare('INSERT INTO equipment_loan_items (loan_id,equipment_id,qty) VALUES (?,?,?)')->execute([$lid, $eid, $qty]);
            $pdo->commit();
            log_act((int)$me['id'], 'loan_create', $code);
            notify((int)$me['id'], "Pengajuan peminjaman alat ({$v['date_from']} s/d {$v['date_to']}) diterima dan menunggu verifikasi pengelola.");
            notify_admins("Pengajuan peminjaman alat lapangan baru dari {$me['name']} ({$v['date_from']} s/d {$v['date_to']}).");
            flash('ok', 'Pengajuan alat terkirim. Pengelola akan memverifikasi surat pengantar Anda.');
            redirect('saya.php');
        }
    }
}
include 'header.php';
?>
<section class="page"><div class="container narrow">
  <h1>Pinjam alat lapangan</h1>
  <p>Alat dipinjam tersendiri (tidak harus bersama ruangan). Surat pengantar dari kepala pusat wajib dilampirkan, lalu pengelola akan memverifikasi.</p>
  <?php foreach ($err as $m): ?><div class="alert alert-no"><?= e($m) ?></div><?php endforeach; ?>
  <?php if (!$items): ?><div class="alert alert-no">Belum ada alat lapangan yang tersedia untuk dipinjam.</div><?php else: ?>
  <form method="post" enctype="multipart/form-data" class="form card">
    <?= csrf_field() ?>
    <div class="row">
      <div><label>Tanggal pinjam</label><input type="date" name="date_from" min="<?= date('Y-m-d') ?>" value="<?= e($v['date_from']) ?>" required></div>
      <div><label>Tanggal kembali</label><input type="date" name="date_to" min="<?= date('Y-m-d') ?>" value="<?= e($v['date_to']) ?>" required></div>
    </div>
    <label>Alat yang dipinjam (isi jumlah)</label>
    <?php foreach ($items as $q): ?>
      <div class="row"><span><?= e($q['name']) ?> (stok <?= (int)$q['stock'] ?>)</span>
        <input type="number" name="eq[<?= (int)$q['id'] ?>]" min="0" max="<?= (int)$q['stock'] ?>" value="<?= e($_POST['eq'][$q['id']] ?? 0) ?>"></div>
    <?php endforeach; ?>
    <label>Tujuan penggunaan</label><input name="purpose" value="<?= e($v['purpose']) ?>" placeholder="Survei lapangan, pengumpulan data, dll" required>
    <label>Surat pengantar kepala pusat (wajib, PDF/JPG/PNG maks. 2 MB)</label><input type="file" name="letter" accept=".pdf,.jpg,.jpeg,.png" required>
    <label class="check"><input type="checkbox" name="sop" value="1"> Saya bertanggung jawab atas alat yang dipinjam dan akan mengembalikannya dalam kondisi baik.</label>
    <button class="btn btn-primary" type="submit">Kirim pengajuan</button>
  </form>
  <?php endif; ?>
</div></section>
<?php include 'footer.php'; ?>
