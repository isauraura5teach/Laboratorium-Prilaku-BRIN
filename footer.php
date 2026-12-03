<?php if (defined('DASH_KIND')) { dash_close(); return; } ?>
</main>
<footer class="footer"><div class="container footer-grid">
<div><div class="brand footer-brand"><div class="brandmark">BRIN</div><div><b>LABORATORIUM PERILAKU</b><small>Riset untuk memahami perilaku.</small></div></div><p>Laboratorium Perilaku · TPK-EKM<br>Badan Riset dan Inovasi Nasional</p></div>
<div><b>Jelajahi</b><a href="tentang.php">Tentang Lab</a><a href="fasilitas.php">Fasilitas</a><a href="model.php">Model Pengukuran</a></div>
<div><b>Layanan</b><a href="fasilitas.php">Pemesanan</a><a href="studi.php">Partisipasi Studi</a><a href="pelatihan.php">Pelatihan</a></div>
<div><b>Informasi</b><a href="standar.php">Standar Pelayanan</a><a href="standar.php#kontak">Kontak &amp; Pengaduan</a><?php if (!$me): ?><a href="login.php">Login Pengguna</a><a href="daftar.php">Buat Akun</a><?php endif; ?></div>
</div><div class="container copyright">© <?= date('Y') ?> Laboratorium Perilaku · Prototype website untuk pengembangan lokal.</div></footer>
</body></html>
