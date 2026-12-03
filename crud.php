<?php
// crud.php — pembuat halaman "kelola data" generik untuk admin.
// Admin menambah/mengubah/menghapus data lewat website, tanpa menyentuh SQL atau source code.
require_once __DIR__.'/config.php';

function crud_fmt(array $f, $v): string {
    $type = $f[1];
    if ($type === 'checkbox') return $v ? 'Ya' : 'Tidak';
    if ($type === 'select') return (string)(($f[3] ?? [])[$v] ?? $v);
    if ($type === 'image') return $v ? '<img class="thumb" src="'.e(photo_url($v)).'" alt="">' : '-';
    if ($type === 'file') return $v ? '<a class="text-link" target="_blank" href="'.e(photo_url($v)).'">berkas</a>' : '-';
    $v = (string)$v;
    return e(mb_strlen($v) > 70 ? mb_substr($v, 0, 70).'…' : $v);
}

function crud_run(array $cfg): void {
    global $pdo;
    $me = require_role(['admin', 'superadmin']);
    $table = $cfg['table']; $fields = $cfg['fields']; $pk = $cfg['pk'] ?? 'id';
    $self = basename($_SERVER['SCRIPT_NAME']);
    $isInt = $pk === 'id';
    $clean = fn($x) => $isInt ? (int)$x : (preg_match('/^[a-z_]+$/', (string)$x) ? (string)$x : '');
    $fileFields = array_keys(array_filter($fields, fn($f) => in_array($f[1], ['image', 'file'], true)));
    $err = []; $values = [];

    $fetch = function ($id) use ($pdo, $table, $pk) {
        $s = $pdo->prepare("SELECT * FROM `$table` WHERE `$pk`=?"); $s->execute([$id]); return $s->fetch() ?: null;
    };
    $editId = $clean($_GET['edit'] ?? ''); $mode = null; $row = null;
    if ($editId !== '' && $editId !== 0) { $row = $fetch($editId); if ($row) { $mode = 'edit'; $values = $row; } }
    elseif (isset($_GET['new']) && empty($cfg['no_add'])) { $mode = 'new'; $values = $cfg['defaults'] ?? []; }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        if (isset($_POST['delete']) && empty($cfg['no_delete'])) {
            $old = $fetch($clean($_POST['delete']));
            if ($old) {
                try {
                    $pdo->prepare("DELETE FROM `$table` WHERE `$pk`=?")->execute([$old[$pk]]);
                    foreach ($fileFields as $ff) delete_upload($old[$ff] ?? null);
                    log_act((int)$me['id'], "delete_$table", (string)$old[$pk]);
                    flash('ok', 'Data dihapus.');
                } catch (PDOException $ex) {
                    flash('no', 'Data tidak bisa dihapus karena masih dipakai data lain. Ubah statusnya saja.');
                }
            }
            redirect($self);
        }
        $rid = $clean($_POST['id'] ?? '');
        $old = ($rid !== '' && $rid !== 0) ? $fetch($rid) : null;
        $cols = []; $newFiles = []; $oldFiles = [];
        foreach ($fields as $name => $f) {
            [$label, $type] = $f; $required = !empty($f[2]); $opt = $f[3] ?? [];
            if ($type === 'readonly') continue;
            if ($type === 'image' || $type === 'file') {
                $exts = $type === 'image' ? ['jpg','jpeg','png','webp'] : ($opt ?: ['pdf']);
                $max = $type === 'image' ? 2*1024*1024 : 5*1024*1024;
                if (!empty($_FILES[$name]['name'])) {
                    $up = null; $fn = save_upload($_FILES[$name], upload_rules($exts), $max, $up);
                    if ($fn) { $cols[$name] = $fn; $newFiles[] = $fn; if ($old && !empty($old[$name])) $oldFiles[] = $old[$name]; }
                    else $err[] = "$label: format atau ukuran tidak sesuai (".implode(', ', $exts).').';
                } elseif ($required && !($old && !empty($old[$name]))) $err[] = "$label wajib diunggah.";
                continue;
            }
            if ($type === 'checkbox') { $cols[$name] = isset($_POST[$name]) ? 1 : 0; continue; }
            $raw = trim((string)($_POST[$name] ?? ''));
            if ($required && $raw === '') { $err[] = "$label wajib diisi."; continue; }
            switch ($type) {
                case 'number':
                    if ($raw === '') { $cols[$name] = in_array($name, $cfg['nullable'] ?? [], true) ? null : 0; }
                    elseif (!preg_match('/^-?\d+$/', $raw)) $err[] = "$label harus berupa angka.";
                    else $cols[$name] = (int)$raw;
                    break;
                case 'date':
                    if ($raw === '') $cols[$name] = null;
                    elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) || !checkdate((int)substr($raw,5,2), (int)substr($raw,8,2), (int)substr($raw,0,4))) $err[] = "$label tidak valid.";
                    else $cols[$name] = $raw;
                    break;
                case 'datetime':
                    $raw = str_replace('T', ' ', $raw);
                    if ($raw === '') $cols[$name] = null;
                    elseif (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}(:\d{2})?$/', $raw)) $err[] = "$label tidak valid.";
                    else $cols[$name] = strlen($raw) === 16 ? $raw.':00' : $raw;
                    break;
                case 'select':
                    if (!array_key_exists($raw, $opt)) $err[] = "$label tidak valid."; else $cols[$name] = $raw;
                    break;
                default:
                    $cols[$name] = mb_substr($raw, 0, 60000);
            }
        }
        if ($err) {
            foreach ($newFiles as $nf) delete_upload($nf);
            $mode = $old ? 'edit' : 'new'; $row = $old; $values = array_merge($old ?? [], $_POST);
        } else {
            if ($old) {
                if ($cols) {
                    $set = implode(',', array_map(fn($c) => "`$c`=?", array_keys($cols)));
                    $pdo->prepare("UPDATE `$table` SET $set WHERE `$pk`=?")->execute([...array_values($cols), $old[$pk]]);
                }
            } elseif (empty($cfg['no_add'])) {
                $names = implode(',', array_map(fn($c) => "`$c`", array_keys($cols)));
                $marks = implode(',', array_fill(0, count($cols), '?'));
                $pdo->prepare("INSERT INTO `$table` ($names) VALUES ($marks)")->execute(array_values($cols));
            }
            foreach ($oldFiles as $of) delete_upload($of);
            log_act((int)$me['id'], ($old ? 'update_' : 'create_').$table, $old ? (string)$old[$pk] : '');
            flash('ok', 'Data tersimpan.');
            redirect($self);
        }
    }

    $pageTitle = ($cfg['title'] ?? 'Kelola data').' · Admin'; $currentPage = '';
    $rows = $mode ? [] : $pdo->query("SELECT * FROM `$table` ORDER BY ".($cfg['order'] ?? "`$pk` DESC").' LIMIT 300')->fetchAll();
    include 'header.php';
    ?>
<section class="page"><div class="container stack">
  <p><a class="text-link" href="admin.php">Dashboard</a></p>
  <h1><?= e($cfg['title']) ?></h1>
  <?php if (!empty($cfg['intro'])): ?><p><?= e($cfg['intro']) ?></p><?php endif; ?>
  <?php foreach ($err as $m): ?><div class="alert alert-no"><?= e($m) ?></div><?php endforeach; ?>

  <?php if ($mode): ?>
    <form method="post" enctype="multipart/form-data" class="form card">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $mode === 'edit' ? e($row[$pk]) : '' ?>">
      <?php foreach ($fields as $name => $f): [$label, $type] = $f; $opt = $f[3] ?? []; $val = $values[$name] ?? ''; $req = !empty($f[2]) ? ' required' : ''; ?>
        <?php if ($type === 'checkbox'): ?>
          <label class="check"><input type="checkbox" name="<?= e($name) ?>" value="1" <?= !empty($val) ? 'checked' : '' ?>> <?= e($label) ?></label>
        <?php else: ?>
          <label for="f_<?= e($name) ?>"><?= e($label) ?></label>
          <?php if ($type === 'textarea'): ?><textarea id="f_<?= e($name) ?>" name="<?= e($name) ?>" rows="5"<?= $req ?>><?= e($val) ?></textarea>
          <?php elseif ($type === 'select'): ?><select id="f_<?= e($name) ?>" name="<?= e($name) ?>"><?php foreach ($opt as $k => $l): ?><option value="<?= e($k) ?>" <?= (string)$val === (string)$k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
          <?php elseif ($type === 'readonly'): ?><div class="readonly"><?= nl2br(e($val)) ?></div>
          <?php elseif ($type === 'image' || $type === 'file'): ?>
            <?php if (!empty($values[$name])): ?><p class="hint">Berkas saat ini: <a class="text-link" target="_blank" href="<?= e(photo_url($values[$name])) ?>">lihat</a> (unggah baru untuk mengganti)</p><?php endif; ?>
            <input id="f_<?= e($name) ?>" type="file" name="<?= e($name) ?>" accept="<?= $type === 'image' ? '.jpg,.jpeg,.png,.webp' : '.'.implode(',.', $opt ?: ['pdf']) ?>">
          <?php else:
            $itype = ['number'=>'number','date'=>'date','time'=>'time','datetime'=>'datetime-local'][$type] ?? 'text';
            if ($type === 'datetime' && $val) $val = str_replace(' ', 'T', substr((string)$val, 0, 16)); ?>
            <input id="f_<?= e($name) ?>" type="<?= $itype ?>" name="<?= e($name) ?>" value="<?= e($val) ?>"<?= $req ?>>
          <?php endif; ?>
        <?php endif; ?>
      <?php endforeach; ?>
      <button class="btn btn-primary" type="submit">Simpan</button>
      <a class="btn btn-outline" href="<?= e($self) ?>">Batal</a>
    </form>
  <?php else: ?>
    <?php if (empty($cfg['no_add'])): ?><p><a class="btn btn-primary btn-sm" href="?new=1">Tambah baru</a></p><?php endif; ?>
    <div class="table-wrap"><table>
      <tr><?php foreach ($cfg['list'] as $name => $label): ?><th><?= e($label) ?></th><?php endforeach; ?><th>Aksi</th></tr>
      <?php if (!$rows): ?><tr><td colspan="<?= count($cfg['list']) + 1 ?>">Belum ada data.</td></tr><?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <?php foreach ($cfg['list'] as $name => $label): ?><td><?= crud_fmt($fields[$name] ?? [$label, 'text'], $r[$name] ?? '') ?></td><?php endforeach; ?>
          <td>
            <a class="btn btn-outline btn-sm" href="?edit=<?= e($r[$pk]) ?>">Ubah</a>
            <?php foreach (($cfg['extra'] ?? []) as $lbl => $tpl): ?>
              <a class="btn btn-outline btn-sm" href="<?= e(str_replace('{id}', (string)$r[$pk], $tpl)) ?>"><?= e($lbl) ?></a>
            <?php endforeach; ?>
            <?php if (empty($cfg['no_delete'])): ?>
              <form method="post" class="inline" onsubmit="return confirm('Hapus data ini?')"><?= csrf_field() ?>
                <button class="btn btn-danger btn-sm" name="delete" value="<?= e($r[$pk]) ?>">Hapus</button></form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </table></div>
  <?php endif; ?>
</div></section>
<?php include 'footer.php';
}
