<?php
$pageTitle='Masuk'; $currentPage=''; require __DIR__.'/config.php';
$err=''; $step=isset($_SESSION['pending_id'])?2:1;
if ($_SERVER['REQUEST_METHOD']==='POST') {
 csrf_check();
 if (($_POST['step']??'1')==='1') { unset($_SESSION['pending_id']);
  $s=$pdo->prepare('SELECT * FROM users WHERE username=?'); $s->execute([trim($_POST['username']??'')]); $u=$s->fetch();
  $_SESSION['tries']=($_SESSION['tries']??0)+1;
  if ($_SESSION['tries']>8) $err='Terlalu banyak percobaan. Coba lagi nanti.';
  elseif (!$u || !password_verify($_POST['password']??'', $u['password_hash'])) $err='Username atau password tidak sesuai.';
  elseif ($u['is_blocked']) $err='Akun Anda diblokir. Hubungi administrator.';
  elseif ($u['role']==='external') { session_regenerate_id(true); $_SESSION['uid']=(int)$u['id']; $_SESSION['tries']=0; log_act((int)$u['id'],'login'); redirect('saya.php'); }
  else { $_SESSION['pending_id']=(int)$u['id']; $step=2; }
 } elseif (($_POST['step']??'')==='2' && isset($_SESSION['pending_id'])) {
  $s=$pdo->prepare('SELECT * FROM users WHERE id=?'); $s->execute([$_SESSION['pending_id']]); $u=$s->fetch(); $_SESSION['tries']=($_SESSION['tries']??0)+1;
  if ($_SESSION['tries']>8) { $err='Terlalu banyak percobaan.'; unset($_SESSION['pending_id']); $step=1; }
  elseif ($u && $u['secret_hash'] && password_verify($_POST['secret']??'', $u['secret_hash'])) { session_regenerate_id(true); unset($_SESSION['pending_id']); $_SESSION['uid']=(int)$u['id']; $_SESSION['tries']=0; log_act((int)$u['id'],'login_internal'); redirect('admin.php'); }
  else { $err='Kode rahasia salah.'; $step=2; }
 }
}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login | Laboratorium Perilaku</title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="assets/style.css"><?php require_once __DIR__.'/lang_widget.php'; echo lang_head(); ?></head><body class="login-body">
<a class="login-back" href="index.php">← Kembali ke beranda</a><div class="lang-fixed"><?= lang_switch() ?></div><div class="login-shell"><div class="login-visual"><div class="brandmark">BRIN</div><div class="eyebrow">LABORATORIUM PERILAKU</div><h1>Ruang kolaborasi<br><em>untuk riset.</em></h1><p>Masuk untuk mengakses pemesanan fasilitas dan layanan laboratorium.</p><div class="login-orbit">BR</div><small>TPK — EKM / BEHAVIORAL RESEARCH</small></div>
<form class="login-form" method="post"><div class="eyebrow">PORTAL PENGGUNA</div><h2>Selamat datang.</h2><p>Silakan masuk menggunakan akun yang telah terdaftar.</p><?php if($err):?><div class="alert error"><?=e($err)?></div><?php endif;?><?=csrf_field()?>
<?php if($step===1):?><input type="hidden" name="step" value="1"><label>Username<input name="username" required autofocus autocomplete="username" placeholder="Masukkan username" value="<?=e($_POST['username']??'')?>"></label><label>Password<span class="pw-wrap"><input type="password" name="password" required autocomplete="current-password" placeholder="Masukkan password"><button type="button" class="pw-toggle" aria-label="Tampilkan password" onclick="var i=this.parentNode.querySelector('input');i.type=i.type==='password'?'text':'password'">◉</button></span></label><button class="btn primary full">Masuk ke portal →</button><div class="auth-switch">Belum memiliki akun? <a href="daftar.php">Daftar sekarang</a></div><?php else:?><input type="hidden" name="step" value="2"><label>Kode rahasia internal<input type="password" name="secret" required autofocus placeholder="Masukkan kode rahasia"></label><button class="btn primary full">Verifikasi dan masuk →</button><?php endif;?></form></div>
</body></html>