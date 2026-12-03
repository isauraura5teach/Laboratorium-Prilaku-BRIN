<?php
$pageTitle   = 'Laboratorium Perilaku OR TKPEKM';
$currentPage = 'beranda';

$focusAreas = [
    'Knowledge-Based Economy',
    'Green & Blue Economy',
    'Inclusive & Sustainable Development',
    'Good & Proper Governance',
    'Sistem perlindungan dan jaminan sosial yang efektif',
];

$commitments = [
    'Sumber daya manusia yang kompeten',
    'Multi/interdisiplin untuk mendapatkan perspektif baru',
    'Kolaborasi multi-pihak (bisnis, pemerintah, akademisi, masyarakat)',
    'Sebagai rujukan akademik global dan rujukan kebijakan nasional',
];

$services = [
    [
        'icon'  => '🧪',
        'title' => 'Ruang Eksperimen',
        'desc'  => 'Ruang kerja riset untuk eksperimen perilaku, survei, observasi, dan pengumpulan data lapangan.',
        'tag'   => 'Tersedia',
    ],
    [
        'icon'  => '💻',
        'title' => 'Peralatan Digital',
        'desc'  => 'Laptop, perangkat audio-visual, dan pendukung digital untuk simulasi dan analisis data.',
        'tag'   => 'Opsional saat booking',
    ],
    [
        'icon'  => '🧭',
        'title' => 'Diskusi dan FGD',
        'desc'  => 'Ruang diskusi dan focus group discussion untuk mengetahui persepsi, perilaku, dan kebutuhan sosial.',
        'tag'   => 'Dapat diajukan',
    ],
    [
        'icon'  => '🤝',
        'title' => 'Pendampingan Peneliti',
        'desc'  => 'Konsultasi kebutuhan riset dan pemanfaatan ruang kerja bersama tim laboratorium.',
        'tag'   => 'Atas permintaan',
    ],
];

$steps = [
    ['title' => 'Buat akun',           'desc' => 'Daftar dengan data diri Anda agar peminjaman tercatat dengan baik.'],
    ['title' => 'Pilih ruang dan jadwal', 'desc' => 'Lihat ketersediaan, lalu pilih ruangan, tanggal, dan waktu yang sesuai.'],
    ['title' => 'Tunggu persetujuan',   'desc' => 'Tim menyetujui penuh, sebagian, atau menolak pengajuan dengan alasan yang jelas.'],
    ['title' => 'Tunjukkan kode QR',    'desc' => 'Tunjukkan QR booking saat check-in di laboratorium.'],
];

require_once __DIR__.'/config.php';
$news = $pdo->query('SELECT * FROM news WHERE is_published=1 AND published_at <= NOW() ORDER BY published_at DESC LIMIT 3')->fetchAll();
$slides = $pdo->query('SELECT * FROM homepage_slides WHERE is_active=1 ORDER BY sort_order,id DESC')->fetchAll();
$activePoster = $pdo->query('SELECT * FROM popup_posters WHERE is_active=1 AND (start_at IS NULL OR start_at<=NOW()) AND (end_at IS NULL OR end_at>=NOW()) ORDER BY id DESC LIMIT 1')->fetch();

function tanggalIndo(string $date): string {
    $bulan = ['', 'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $t = strtotime($date);
    return date('j', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
}

include 'header.php';
?>

<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <h1>Laboratorium Perilaku OR TKPEKM</h1>
            <p class="lead">
                Ruang riset perilaku dan sosial-ekonomi yang dapat dipinjam oleh peneliti, mahasiswa,
                dosen, dan masyarakat untuk kegiatan pengumpulan data, observasi, diskusi kelompok,
                serta analisis kebijakan dan kesejahteraan masyarakat.
            </p>
            <div class="cta-row">
                <a href="fasilitas.php" class="btn btn-primary">Lihat fasilitas</a>
                <a href="daftar.php" class="btn btn-outline">Buat akun</a>
            </div>
        </div>

        <aside class="hero-art slideshow" aria-label="Galeri Laboratorium BRIN">
            <?php if ($slides): foreach ($slides as $i=>$slide): ?>
                <img src="<?= e(photo_url($slide['image'])) ?>" alt="<?= e($slide['caption'] ?: 'Foto Laboratorium BRIN') ?>" class="<?= $i===0?'active':'' ?>">
            <?php endforeach; else: ?>
                <div class="slide-placeholder"><strong>BRIN</strong><span>Laboratorium Perilaku OR TKPEKM</span></div>
            <?php endif; ?>
            <div class="slide-caption"><?= $slides ? e($slides[0]['caption'] ?: 'Laboratorium Perilaku BRIN') : 'Foto kegiatan dan fasilitas laboratorium dapat ditambahkan oleh admin' ?></div>
            <?php if (count($slides)>1): ?><div class="slide-dots"><?php foreach($slides as $i=>$slide): ?><i class="<?= $i===0?'active':'' ?>"></i><?php endforeach; ?></div><?php endif; ?>
        </aside>
    </div>
</section>
<section class="container status-strip" aria-label="Informasi layanan laboratorium">
 <div class="status-strip-heading"><span class="status-kicker">LAYANAN LABORATORIUM</span><strong>Mulai kegiatan riset Anda bersama kami</strong><span>Ajukan peminjaman ruang dan peralatan melalui sistem layanan Laboratorium Perilaku.</span></div>
 <div class="status-strip-actions"><a href="fasilitas.php" class="btn btn-primary">Jelajahi fasilitas <span aria-hidden="true">→</span></a><a href="login.php" class="status-secondary">Ajukan peminjaman</a></div>
 <div class="booking-status-preview booking-sample-panel" aria-label="Contoh status peminjaman">
   <div class="booking-status-title"><span class="status-kicker">INFORMASI PEMINJAMAN</span><span>Contoh status peminjaman</span></div>
   <div class="booking-sample-grid">
     <article class="booking-sample-card">
       <div class="booking-sample-main"><strong>Ruang Eksperimen Perilaku</strong><small>Rabu, 12 Nov · 09.00–12.00</small></div>
       <span class="booking-sample-badge approved">Disetujui</span>
     </article>
     <article class="booking-sample-card">
       <div class="booking-sample-main"><strong>Laptop</strong><small>2 unit</small></div>
       <span class="booking-sample-badge waiting">Menunggu</span>
     </article>
     <article class="booking-sample-card">
       <div class="booking-sample-main"><strong>Ruang Diskusi dan FGD</strong><small>Jumat, 14 Nov · 13.00–16.00</small></div>
       <span class="booking-sample-badge rejected">Ditolak</span>
     </article>
   </div>
   <p class="booking-sample-note">Kode QR akan muncul setelah peminjaman disetujui.</p>
 </div>
</section>

<section class="section" id="tentang">
    <div class="container">
        <div class="section-head">
            <h2>Profil organisasi</h2>
        </div>
        <div class="about-text">
            <div class="info-grid">
                <article class="org-card">
                    <h3>BRIN</h3>
                    <p>
                        Badan Riset dan Inovasi Nasional (BRIN) merupakan lembaga pemerintah yang berperan
                        dalam mendorong penguatan riset, inovasi, dan pengembangan kebijakan berbasis ilmu pengetahuan.
                    </p>
                </article>

                <article class="org-card">
                    <h3>OR TKPEKM</h3>
                    <p>
                        OR TKPEKM adalah salah satu Organisasi Riset yang berada di bawah Kepala BRIN.
                        Fokus pengembangan organisasi mencakup beberapa bidang strategis berikut:
                    </p>
                    <ul class="focus-list">
                        <?php foreach ($focusAreas as $area): ?>
                            <li><?= htmlspecialchars($area) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <p>
                        Komitmen OR TKPEKM adalah menjadi Center of Excellence berstandar global melalui
                        sumber daya manusia yang kompeten, pendekatan multi/interdisiplin, kolaborasi multi-pihak,
                        serta menjadi rujukan akademik global dan rujukan kebijakan nasional.
                    </p>
                </article>

                <article class="org-card">
                    <h3>Laboratorium Perilaku</h3>
                    <p>(deskripsi Laboratorium Perilaku akan diisi oleh pihak BRIN)</p>
                    <ul class="bullet-list">
                        <?php foreach ($commitments as $item): ?>
                            <li><?= htmlspecialchars($item) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </article>
            </div>
        </div>
    </div>
</section>

<section class="section section-alt" id="layanan">
    <div class="container">
        <div class="section-head">
            <h2>Fasilitas dan layanan riset</h2>
            <p>Ruang dan alat pendukung untuk kegiatan riset perilaku, kebijakan, dan kesejahteraan masyarakat.</p>
        </div>

        <div class="grid grid-4">
            <?php foreach ($services as $s): ?>
                <article class="card service">
                    <div class="service-icon" aria-hidden="true"><?= $s['icon'] ?></div>
                    <h3><?= htmlspecialchars($s['title']) ?></h3>
                    <p><?= htmlspecialchars($s['desc']) ?></p>
                    <span class="tag"><?= htmlspecialchars($s['tag']) ?></span>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section" id="alur">
    <div class="container">
        <div class="section-head">
            <h2>Cara meminjam laboratorium</h2>
        </div>
        <ol class="steps">
            <?php foreach ($steps as $i => $st): ?>
                <li>
                    <span class="step-no"><?= $i + 1 ?></span>
                    <h3><?= htmlspecialchars($st['title']) ?></h3>
                    <p><?= htmlspecialchars($st['desc']) ?></p>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>

<section class="section section-alt" id="berita">
    <div class="container">
        <div class="section-head section-head-row">
            <h2>Pengumuman terbaru</h2>
            <a class="text-link" href="berita.php">Semua pengumuman</a>
        </div>

        <div class="grid grid-3">
            <?php if (!$news): ?><p>Belum ada pengumuman.</p><?php endif; ?>
            <?php foreach ($news as $n): $link = 'berita.php?id='.(int)$n['id']; ?>
                <article class="card news">
                    <div class="news-meta">
                        <span class="tag tag-red"><?= e($n['category']) ?></span>
                        <time datetime="<?= e(substr($n['published_at'], 0, 10)) ?>"><?= e(tanggal_indo($n['published_at'])) ?></time>
                    </div>
                    <h3><a href="<?= e($link) ?>"><?= e($n['title']) ?></a></h3>
                    <a class="text-link" href="<?= e($link) ?>">Selengkapnya</a>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if ($activePoster): ?>
<div class="poster-modal" id="brinPosterModal" role="dialog" aria-modal="true" aria-label="Informasi terbaru BRIN"><div class="poster-box"><div class="poster-modal-head"><span>INFORMASI TERBARU BRIN</span><button class="poster-close" type="button" aria-label="Tutup" onclick="document.getElementById('brinPosterModal').classList.remove('show')">×</button></div><img src="<?= e(photo_url($activePoster['image'])) ?>" alt="<?= e($activePoster['title']) ?>"><div class="poster-modal-foot"><strong><?= e($activePoster['title']) ?></strong><button type="button" class="btn btn-primary" onclick="document.getElementById('brinPosterModal').classList.remove('show')">Mengerti</button></div></div></div>
<script>document.addEventListener('DOMContentLoaded',function(){var m=document.getElementById('brinPosterModal');if(m){m.classList.add('show');}if(m)m.addEventListener('click',function(e){if(e.target===m)m.classList.remove('show');});});</script>
<?php endif; ?>
<?php if (count($slides)>1): ?><script>(function(){var imgs=[].slice.call(document.querySelectorAll('.hero-art.slideshow img')),dots=[].slice.call(document.querySelectorAll('.slide-dots i')),caption=document.querySelector('.slide-caption'),captions=<?= json_encode(array_map(function($x){return $x['caption'] ?: 'Laboratorium Perilaku BRIN';},$slides),JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>;var n=0;setInterval(function(){imgs[n].classList.remove('active');if(dots[n])dots[n].classList.remove('active');n=(n+1)%imgs.length;imgs[n].classList.add('active');if(dots[n])dots[n].classList.add('active');if(caption)caption.textContent=captions[n];},5000);})();</script><?php endif; ?>
<?php include 'footer.php'; ?>
