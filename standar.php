<?php
$pageTitle = 'Standar Pelayanan dan Kontak · Laboratorium Perilaku OR TKPEKM'; $currentPage = 'standar';
require __DIR__.'/config.php';
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $v = ['name'=>trim($_POST['name'] ?? ''), 'email'=>trim($_POST['email'] ?? ''), 'subject'=>trim($_POST['subject'] ?? ''), 'message'=>trim($_POST['message'] ?? '')];
    if (!empty($_POST['website'])) redirect('standar.php');                       // kolom jebakan untuk bot
    if (isset($_SESSION['last_report']) && time() - $_SESSION['last_report'] < 30) $err[] = 'Mohon tunggu sebentar sebelum mengirim laporan lagi.';
    if ($v['name'] === '' || $v['subject'] === '' || $v['message'] === '') $err[] = 'Nama, subjek, dan pesan wajib diisi.';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Format email tidak valid.';
    if (!$err) {
        $pdo->prepare('INSERT INTO reports (name,email,subject,message) VALUES (?,?,?,?)')->execute([mb_substr($v['name'],0,120), $v['email'], mb_substr($v['subject'],0,200), mb_substr($v['message'],0,5000)]);
        $_SESSION['last_report'] = time();
        notify_admins('Laporan masalah baru: '.mb_substr($v['subject'], 0, 80));
        flash('ok', 'Laporan terkirim. Terima kasih, tim kami akan menindaklanjuti.');
        redirect('standar.php#lapor');
    }
}
$docs = $pdo->query('SELECT * FROM documents ORDER BY created_at DESC')->fetchAll();
include 'header.php';
?>
<section class="page"><div class="container stack">
  <h1>Standar Pelayanan dan Kontak</h1>

  <h2>Dokumen standar pelayanan</h2>
  <?php if (!$docs): ?><p>Belum ada dokumen.</p><?php endif; ?>
  <div class="grid grid-3">
    <?php foreach ($docs as $d): ?>
      <article class="card service"><h3><?= e($d['title']) ?></h3><p><?= e($d['description']) ?></p>
        <a class="btn btn-outline btn-sm" target="_blank" href="<?= e(photo_url($d['file'])) ?>">Unduh dokumen</a></article>
    <?php endforeach; ?>
  </div>

  <h2>Kontak</h2>
  <div class="card prose">
    <p><strong>Alamat:</strong> <?= e(content('kontak_alamat')) ?></p>
    <p><strong>Email:</strong> <?= e(content('kontak_email')) ?></p>
    <p><strong>Telepon:</strong> <?= e(content('kontak_telepon')) ?></p>
    <p><strong>Jam layanan:</strong> <?= e(content('kontak_jam')) ?></p>
  </div>

  <h2 id="lapor">Laporkan masalah</h2>
  <p>Ada kendala pada layanan, alat, atau website? Sampaikan di sini.</p>
  <?php foreach ($err as $m): ?><div class="alert alert-no"><?= e($m) ?></div><?php endforeach; ?>
  <form method="post" class="form card narrow-left">
    <?= csrf_field() ?>
    <div style="display:none" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div>
    <div class="row"><div><label>Nama</label><input name="name" value="<?= e($_POST['name'] ?? '') ?>" required></div>
      <div><label>Email</label><input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required></div></div>
    <label>Subjek</label><input name="subject" value="<?= e($_POST['subject'] ?? '') ?>" required>
    <label>Pesan</label><textarea name="message" rows="5" required><?= e($_POST['message'] ?? '') ?></textarea>
    <button class="btn btn-primary" type="submit">Kirim laporan</button>
  </form>
</div></section>
<?php include 'footer.php'; ?>
