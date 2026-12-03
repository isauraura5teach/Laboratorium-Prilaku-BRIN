<?php
$pageTitle = 'Daftar akun'; $currentPage = '';
require __DIR__.'/config.php';
$err = []; $v = ['name'=>'','username'=>'','email'=>'','phone'=>'','address'=>'','nik'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    $pw = $_POST['password'] ?? '';
    if ($v['name'] === '') $err[] = 'Nama wajib diisi.';
    if (!preg_match('/^[a-zA-Z0-9_.]{4,30}$/', $v['username'])) $err[] = 'Username 4–30 karakter (huruf, angka, titik, garis bawah).';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Format email tidak valid.';
    if (!preg_match('/^[0-9+]{8,16}$/', $v['phone'])) $err[] = 'Nomor telepon tidak valid.';
    if (!preg_match('/^[0-9]{16}$/', $v['nik'])) $err[] = 'NIK harus 16 digit angka.';
    if ($v['address'] === '') $err[] = 'Alamat wajib diisi.';
    if (strlen($pw) < 8) $err[] = 'Password minimal 8 karakter.';
    if ($pw !== ($_POST['password2'] ?? '')) $err[] = 'Konfirmasi password tidak sama.';

    if (!$err) {
        $c = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username=? OR email=? OR nik_hash=?');
        $c->execute([$v['username'], $v['email'], nik_hash($v['nik'])]);
        if ($c->fetchColumn() > 0) $err[] = 'Username, email, atau NIK sudah terdaftar.';
    }
    if (!$err) {
        $pdo->prepare("INSERT INTO users (role,username,email,password_hash,name,phone,address,nik_enc,nik_hash) VALUES ('external',?,?,?,?,?,?,?,?)")
            ->execute([$v['username'], $v['email'], password_hash($pw, PASSWORD_DEFAULT), $v['name'], $v['phone'], $v['address'], encrypt_nik($v['nik']), nik_hash($v['nik'])]);
        log_act((int)$pdo->lastInsertId(), 'register');
        flash('ok', 'Akun berhasil dibuat. Silakan masuk.');
        redirect('login.php');
    }
}
include 'header.php';
?>
<section class="page"><div class="container narrow">
  <h1>Daftar akun</h1>
  <?php foreach ($err as $m): ?><div class="alert alert-no"><?= e($m) ?></div><?php endforeach; ?>
  <form method="post" class="form card" autocomplete="off">
    <?= csrf_field() ?>
    <label>Nama lengkap</label><input name="name" value="<?= e($v['name']) ?>" required>
    <div class="row">
      <div><label>Username</label><input name="username" value="<?= e($v['username']) ?>" required></div>
      <div><label>No. telepon</label><input name="phone" value="<?= e($v['phone']) ?>" required></div>
    </div>
    <label>Email</label><input type="email" name="email" value="<?= e($v['email']) ?>" required>
    <label>NIK</label><input name="nik" inputmode="numeric" maxlength="16" value="<?= e($v['nik']) ?>" required>
    <p class="hint">NIK disimpan terenkripsi dan hanya dipakai untuk verifikasi identitas.</p>
    <label>Alamat</label><textarea name="address" rows="2" required><?= e($v['address']) ?></textarea>
    <div class="row">
      <div><label>Password</label><input type="password" name="password" required></div>
      <div><label>Ulangi password</label><input type="password" name="password2" required></div>
    </div>
    <button class="btn btn-primary">Buat akun</button>
  </form>
</div></section>
<?php include 'footer.php'; ?>
