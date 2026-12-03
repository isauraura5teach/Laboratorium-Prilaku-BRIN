<?php
$pageTitle = 'Akun internal · Laboratorium Perilaku OR TKPEKM'; $currentPage = '';
require __DIR__.'/config.php';
$me = require_role(['superadmin']);
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (isset($_POST['toggle'])) {
        $pdo->prepare("UPDATE users SET is_blocked = 1 - is_blocked WHERE id=? AND id<>?")->execute([(int)$_POST['toggle'], $me['id']]);
        log_act((int)$me['id'], 'user_toggle_block', (string)(int)$_POST['toggle']);
        redirect('admin_users.php');
    }
    $n = trim($_POST['name'] ?? ''); $un = trim($_POST['username'] ?? ''); $em = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? ''; $pw = $_POST['password'] ?? ''; $sec = $_POST['secret'] ?? '';
    if ($n === '' || !preg_match('/^[a-zA-Z0-9_.]{4,30}$/', $un)) $err[] = 'Nama dan username (4–30 karakter) wajib valid.';
    if (!filter_var($em, FILTER_VALIDATE_EMAIL)) $err[] = 'Email tidak valid.';
    if ($role !== 'admin') $err[] = 'Super admin hanya dapat mendaftarkan akun admin.';
    if (strlen($pw) < 8 || strlen($sec) < 6) $err[] = 'Password minimal 8 karakter dan kode rahasia minimal 6 karakter.';
    if (!$err) {
        $c = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username=? OR email=?'); $c->execute([$un, $em]);
        if ($c->fetchColumn() > 0) $err[] = 'Username atau email sudah dipakai.';
    }
    if (!$err) {
        $pdo->prepare('INSERT INTO users (role,username,email,password_hash,secret_hash,name) VALUES (?,?,?,?,?,?)')
            ->execute([$role, $un, $em, password_hash($pw, PASSWORD_DEFAULT), password_hash($sec, PASSWORD_DEFAULT), $n]);
        log_act((int)$me['id'], 'user_create', $un);
        flash('ok', 'Akun internal dibuat.'); redirect('admin_users.php');
    }
}
$users = $pdo->query("SELECT id,name,username,role,is_blocked FROM users ORDER BY role, name")->fetchAll();
include 'header.php';
?>
<section class="page"><div class="container stack">
  <h1>Akun internal</h1>
  <?php foreach ($err as $m): ?><div class="alert alert-no"><?= e($m) ?></div><?php endforeach; ?>
  <form method="post" class="form card" autocomplete="off"><?= csrf_field() ?>
    <div class="row"><div><label>Nama</label><input name="name" required></div><div><label>Username</label><input name="username" required></div></div>
    <div class="row"><div><label>Email</label><input type="email" name="email" required></div>
      <div><label>Peran</label><select name="role"><option value="admin">Admin</option></select></div></div>
    <div class="row"><div><label>Password awal</label><input type="password" name="password" required></div><div><label>Kode rahasia</label><input type="password" name="secret" required></div></div>
    <button class="btn btn-primary">Buat akun</button>
  </form>
  <div class="table-wrap"><table>
    <tr><th>Nama</th><th>Username</th><th>Peran</th><th>Status</th><th></th></tr>
    <?php foreach ($users as $u): ?>
      <tr><td><?= e($u['name']) ?></td><td><?= e($u['username']) ?></td><td><?= e($u['role']) ?></td>
        <td><?= $u['is_blocked'] ? '<span class="badge badge-no">Diblokir</span>' : '<span class="badge badge-ok">Aktif</span>' ?></td>
        <td><?php if ($u['id'] != $me['id']): ?><form method="post" class="inline"><?= csrf_field() ?>
          <button name="toggle" value="<?= (int)$u['id'] ?>" class="btn btn-outline btn-sm"><?= $u['is_blocked'] ? 'Aktifkan' : 'Blokir' ?></button></form><?php endif; ?></td></tr>
    <?php endforeach; ?>
  </table></div>
</div></section>
<?php include 'footer.php'; ?>
