<?php
declare(strict_types=1);
session_start();

// ====== PENGATURAN (sesuaikan) ======
const DB_HOST  = 'localhost';
const DB_NAME  = 'projectbrin';
const DB_USER  = 'root';
const DB_PASS  = '';
const APP_KEY  = 'GANTI_DENGAN_KUNCI_ACAK_64_KARAKTER_SEBELUM_PRODUKSI';   // untuk enkripsi NIK. Jangan diubah setelah ada data!
const MAIL_FROM = 'no-reply@lab.example.go.id';   // bila pakai SMTP Gmail, samakan dengan SMTP_USER

// ====== EMAIL SMTP (opsional) ======
// Kosongkan SMTP_HOST bila belum punya akun: notifikasi di website tetap berjalan.
// Contoh Gmail: host smtp.gmail.com, port 587, secure 'tls', user = alamat Gmail, pass = App Password.
const SMTP_HOST   = '';
const SMTP_PORT   = 587;
const SMTP_SECURE = 'tls';     // 'tls' (587), 'ssl' (465), atau '' (tanpa enkripsi)
const SMTP_USER   = '';
const SMTP_PASS   = '';

// ====== ATURAN BOOKING ======
const MAX_BOOKING_DAYS = 30;    // lama maksimal booking beberapa hari (asumsi, sesuaikan dengan aturan BRIN)

try {
    $pdo = new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Throwable $dbErr) {
    if (defined('CEK_SERVER')) { throw $dbErr; }
    // Pesan jelas (bukan HTTP 500 kosong) bila pengaturan database di atas belum sesuai hosting.
    http_response_code(503);
    exit('<!doctype html><meta charset="utf-8"><body style="font-family:sans-serif;max-width:560px;margin:15vh auto;padding:0 20px;color:#222"><h2>Koneksi database gagal</h2><p>Buka <b>config.php</b> lalu isi <b>DB_HOST, DB_NAME, DB_USER, DB_PASS</b> sesuai MySQL di panel hosting (InfinityFree: menu <i>MySQL Databases</i>; host bukan "localhost" melainkan mis. <code>sqlXXX.infinityfree.com</code>, dan nama database/user berawalan <code>if0_...</code>).</p><p style="color:#888;font-size:.85em">Buka <code>cek_server.php</code> untuk diagnosis.</p></body>');
}

const ACTIVE = "('disetujui','disetujui_sebagian','berlangsung')";

// Compatibility helpers for XAMPP/PHP 7.4 (the original project uses PHP 8 string helpers).
if (!function_exists('str_contains')) { function str_contains(string $haystack, string $needle): bool { return $needle === '' || strpos($haystack, $needle) !== false; } }
if (!function_exists('str_starts_with')) { function str_starts_with(string $haystack, string $needle): bool { return $needle === '' || strpos($haystack, $needle) === 0; } }
if (!function_exists('str_ends_with')) { function str_ends_with(string $haystack, string $needle): bool { return $needle === '' || substr($haystack, -strlen($needle)) === $needle; } }

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// --- CSRF ---
function csrf_field_value(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16)); return $_SESSION['csrf']; }
function csrf_field(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return '<input type="hidden" name="csrf" value="'.$_SESSION['csrf'].'">';
}
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419); exit('Sesi tidak valid. Muat ulang halaman.');
    }
}

// --- Flash message ---
function flash(string $type, string $msg): void { $_SESSION['flash'] = [$type, $msg]; }
function flash_pop(): ?array { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }
function redirect(string $to): void { header('Location: '.$to); exit; }

// --- Auth ---
function user(): ?array {
    global $pdo; static $u = false;
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['uid'])) {
            $s = $pdo->prepare('SELECT * FROM users WHERE id=?'); $s->execute([$_SESSION['uid']]);
            $u = $s->fetch() ?: null;
        }
    }
    return $u;
}
function require_role(array $roles = []): array {
    $u = user();
    if (!$u || $u['is_blocked']) redirect('login.php');
    if ($roles && !in_array($u['role'], $roles, true)) { http_response_code(403); exit('Akses ditolak.'); }
    return $u;
}

// --- Enkripsi NIK ---
function encrypt_nik(string $nik): string {
    $iv = random_bytes(16);
    $c = openssl_encrypt($nik, 'aes-256-cbc', hash('sha256', APP_KEY, true), OPENSSL_RAW_DATA, $iv);
    return base64_encode($iv.$c);
}
function decrypt_nik(string $s): string {
    $raw = base64_decode($s);
    return (string)openssl_decrypt(substr($raw, 16), 'aes-256-cbc', hash('sha256', APP_KEY, true), OPENSSL_RAW_DATA, substr($raw, 0, 16));
}
function nik_hash(string $nik): string { return hash_hmac('sha256', $nik, APP_KEY); }

// --- Notifikasi, log, email ---
function notify(int $uid, string $msg): void {
    global $pdo;
    $pdo->prepare('INSERT INTO notifications (user_id,message) VALUES (?,?)')->execute([$uid, $msg]);
    $s = $pdo->prepare('SELECT email FROM users WHERE id=?'); $s->execute([$uid]);
    if ($mail = $s->fetchColumn()) {
        send_mail($mail, 'Lab Perilaku OR TKPEKM: pembaruan peminjaman', $msg."\n\nCek detail di pusat notifikasi website.");
    }
}
function notify_admins(string $msg): void {
    global $pdo;
    foreach ($pdo->query("SELECT id FROM users WHERE role IN ('admin','superadmin') AND is_blocked=0")->fetchAll() as $a) notify((int)$a['id'], $msg);
}

// --- Pengiriman email (SMTP sederhana, tanpa library) ---
function send_mail(string $to, string $subject, string $body): bool {
    if (SMTP_HOST === '') {
        return @mail($to, '=?UTF-8?B?'.base64_encode($subject).'?=', $body, 'From: '.MAIL_FROM."\r\nContent-Type: text/plain; charset=UTF-8");
    }
    try { return smtp_send($to, $subject, $body); }
    catch (Throwable $ex) { error_log('SMTP gagal: '.$ex->getMessage()); return false; }
}
function smtp_send(string $to, string $subject, string $body): bool {
    $target = (SMTP_SECURE === 'ssl' ? 'ssl://' : 'tcp://').SMTP_HOST.':'.SMTP_PORT;
    $fp = @stream_socket_client($target, $errno, $errstr, 10);
    if (!$fp) throw new RuntimeException("Tidak bisa terhubung: $errstr");
    stream_set_timeout($fp, 10);
    $read = function () use ($fp): string {
        $d = '';
        while (($l = fgets($fp, 515)) !== false) { $d .= $l; if (isset($l[3]) && $l[3] === ' ') break; }
        return $d;
    };
    $cmd = function (string $c, string $expect) use ($fp, $read): string {
        fwrite($fp, $c."\r\n"); $r = $read();
        if (strncmp($r, $expect, 3) !== 0) throw new RuntimeException('SMTP menolak: '.trim($r));
        return $r;
    };
    $r = $read(); if (strncmp($r, '220', 3) !== 0) throw new RuntimeException('Sapaan server tidak valid');
    $cmd('EHLO localhost', '250');
    if (SMTP_SECURE === 'tls') {
        $cmd('STARTTLS', '220');
        if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('STARTTLS gagal');
        $cmd('EHLO localhost', '250');
    }
    if (SMTP_USER !== '') {
        $cmd('AUTH LOGIN', '334'); $cmd(base64_encode(SMTP_USER), '334'); $cmd(base64_encode(SMTP_PASS), '235');
    }
    $cmd('MAIL FROM:<'.MAIL_FROM.'>', '250'); $cmd('RCPT TO:<'.$to.'>', '250'); $cmd('DATA', '354');
    $msg = 'From: Lab Perilaku OR TKPEKM <'.MAIL_FROM.">\r\nTo: <$to>\r\nSubject: =?UTF-8?B?".base64_encode($subject)."?=\r\n"
         ."MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
         .chunk_split(base64_encode($body));
    fwrite($fp, $msg."\r\n.\r\n");
    $r = $read(); if (strncmp($r, '250', 3) !== 0) throw new RuntimeException('Pesan ditolak: '.trim($r));
    @fwrite($fp, "QUIT\r\n"); fclose($fp);
    return true;
}

function log_act(?int $uid, string $action, string $detail = ''): void {
    global $pdo;
    $pdo->prepare('INSERT INTO activity_log (user_id,action,detail) VALUES (?,?,?)')->execute([$uid, $action, $detail]);
}

// --- Aturan bentrok jadwal & stok alat (mendukung booking beberapa hari) ---
// Booking beberapa hari memblokir jam operasional penuh di setiap harinya (start_time=open, end_time=close).
function conflicting_bookings(int $room, string $date, string $s, string $e, int $ignore = 0, ?string $dateEnd = null): array {
    global $pdo;
    $dateEnd ??= $date;
    $q = $pdo->prepare("SELECT date, date_end, start_time, end_time FROM bookings
        WHERE room_id=? AND id<>? AND status IN ".ACTIVE." AND ? <= date_end AND ? >= date AND ? < end_time AND ? > start_time
        ORDER BY date, start_time LIMIT 5");
    $q->execute([$room, $ignore, $date, $dateEnd, $s, $e]);
    return $q->fetchAll();
}
function room_conflict(int $room, string $date, string $s, string $e, int $ignore = 0, ?string $dateEnd = null): bool {
    return count(conflicting_bookings($room, $date, $s, $e, $ignore, $dateEnd)) > 0;
}
function equip_free(int $eq, string $date, string $s, string $e, int $ignore = 0, ?string $dateEnd = null): int {
    global $pdo;
    $dateEnd ??= $date;
    $st = $pdo->prepare('SELECT stock FROM equipment WHERE id=? AND status="tersedia"'); $st->execute([$eq]);
    $stock = (int)$st->fetchColumn();
    $q = $pdo->prepare("SELECT COALESCE(SUM(bi.qty),0) FROM booking_items bi JOIN bookings b ON b.id=bi.booking_id
        WHERE bi.equipment_id=? AND bi.approved=1 AND b.id<>? AND b.status IN ".ACTIVE." AND ? <= b.date_end AND ? >= b.date AND ? < b.end_time AND ? > b.start_time");
    $q->execute([$eq, $ignore, $date, $dateEnd, $s, $e]);
    $used = (int)$q->fetchColumn();
    $l = $pdo->prepare("SELECT COALESCE(SUM(li.qty),0) FROM equipment_loan_items li JOIN equipment_loans l ON l.id=li.loan_id
        WHERE li.equipment_id=? AND l.status IN ('disetujui','diserahkan') AND ? <= l.date_to AND ? >= l.date_from");
    $l->execute([$eq, $date, $dateEnd]);
    return $stock - $used - (int)$l->fetchColumn();
}
// Sisa stok alat untuk peminjaman alat lapangan (rentang tanggal penuh)
function loan_equip_free(int $eq, string $from, string $to, int $ignoreLoan = 0): int {
    global $pdo;
    $st = $pdo->prepare('SELECT stock FROM equipment WHERE id=? AND status="tersedia"'); $st->execute([$eq]);
    $stock = (int)$st->fetchColumn();
    $l = $pdo->prepare("SELECT COALESCE(SUM(li.qty),0) FROM equipment_loan_items li JOIN equipment_loans l ON l.id=li.loan_id
        WHERE li.equipment_id=? AND l.id<>? AND l.status IN ('disetujui','diserahkan') AND ? <= l.date_to AND ? >= l.date_from");
    $l->execute([$eq, $ignoreLoan, $from, $to]);
    $b = $pdo->prepare("SELECT COALESCE(SUM(bi.qty),0) FROM booking_items bi JOIN bookings b ON b.id=bi.booking_id
        WHERE bi.equipment_id=? AND bi.approved=1 AND b.status IN ".ACTIVE." AND ? <= b.date_end AND ? >= b.date");
    $b->execute([$eq, $from, $to]);
    return $stock - (int)$l->fetchColumn() - (int)$b->fetchColumn();
}
function date_label(array $b): string {
    return $b['date'] === $b['date_end'] ? $b['date'] : $b['date'].' s/d '.$b['date_end'];
}
function time_label(array $b): string {
    return $b['date'] === $b['date_end'] ? substr($b['start_time'],0,5).'–'.substr($b['end_time'],0,5) : 'Sepanjang jam operasional';
}
const MIME_MAP = [
    'pdf'=>['application/pdf'], 'doc'=>['application/msword'],
    'docx'=>['application/vnd.openxmlformats-officedocument.wordprocessingml.document','application/zip'],
    'csv'=>['text/plain','text/csv','application/csv','application/vnd.ms-excel'],
    'jpg'=>['image/jpeg'], 'jpeg'=>['image/jpeg'], 'png'=>['image/png'], 'webp'=>['image/webp'],
];
function upload_rules(array $exts): array { return array_intersect_key(MIME_MAP, array_flip($exts)); }
function delete_upload(?string $name): void {
    if ($name && preg_match('/^[0-9a-f]{16}\.[a-z]+$/', $name)) @unlink(__DIR__.'/uploads/'.$name);
}
function save_upload(array $f, array $allowed, int $maxBytes, ?string &$error): ?string {
    // $allowed: ekstensi => daftar mime
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    $mime = $f['error'] === 0 ? mime_content_type($f['tmp_name']) : '';
    if ($f['error'] !== 0 || $f['size'] > $maxBytes || !isset($allowed[$ext]) || !in_array($mime, $allowed[$ext], true)) {
        $error = 'Format atau ukuran berkas tidak sesuai.'; return null;
    }
    $name = bin2hex(random_bytes(8)).'.'.$ext;
    move_uploaded_file($f['tmp_name'], __DIR__.'/uploads/'.$name);
    return $name;
}

function content(string $key, string $default = ''): string {
    global $pdo; static $cache = null;
    if ($cache === null) { $cache = []; foreach ($pdo->query('SELECT k, v FROM site_content')->fetchAll() as $r) $cache[$r['k']] = (string)$r['v']; }
    return $cache[$key] ?? $default;
}
function tanggal_indo(?string $date): string {
    if (!$date) return '';
    $bulan = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $t = strtotime($date);
    return date('j', $t).' '.$bulan[(int)date('n', $t)].' '.date('Y', $t);
}
function photo_url(?string $file): string { return $file ? 'uploads/'.rawurlencode($file) : ''; }

function status_badge(string $st): string {
    $map = ['menunggu'=>['wait','Menunggu'],'disetujui'=>['ok','Disetujui penuh'],'disetujui_sebagian'=>['ok','Disetujui sebagian'],
            'ditolak'=>['no','Ditolak'],'berlangsung'=>['ok','Berlangsung'],'selesai'=>['gray','Selesai'],'dibatalkan'=>['gray','Dibatalkan'],'diserahkan'=>['ok','Diserahkan'],'dikembalikan'=>['gray','Dikembalikan'],
            'baru'=>['wait','Baru'],'diproses'=>['wait','Diproses'],'diterima'=>['ok','Diterima'],'buka'=>['ok','Dibuka'],'tutup'=>['gray','Ditutup']];
    [$c, $l] = $map[$st] ?? ['gray', $st];
    return '<span class="badge badge-'.$c.'">'.$l.'</span>';
}

function photo_tag(?string $f, string $alt, string $class = 'cover'): string {
    return $f ? '<img class="'.$class.'" src="'.e(photo_url($f)).'" alt="'.e($alt).'">'
              : '<div class="ph" aria-hidden="true">'.e(mb_strtoupper(mb_substr($alt, 0, 1))).'</div>';
}
function lines(string $text): array { return array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $text)), fn($l) => $l !== '')); }
function read_csv(string $path, int $max = 100): array {
    if (!is_readable($path)) return [];
    $h = fopen($path, 'r'); $first = (string)fgets($h); rewind($h);
    $delim = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
    $rows = [];
    while (($r = fgetcsv($h, 0, $delim)) !== false && count($rows) < $max + 1) $rows[] = $r;
    fclose($h);
    if ($rows && isset($rows[0][0])) $rows[0][0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$rows[0][0]);
    return $rows;
}
