BRIN LABORATORIUM PERILAKU — HASIL REVISI GABUNGAN

BASIS SISTEM: project BRIN Radit. Fitur booking ruangan, peminjaman alat lapangan, QR, check-in/check-out, role external/admin/superadmin, konten, peneliti, dokumen, riset, statistik, studi, dan pelatihan dipertahankan.

PENYESUAIAN SESUAI PERMINTAAN:
1. Warna utama merah mengikuti project Radit (#D32F2F); warna dan susunan footer mengikuti Aura.
2. Footer mengikuti susunan, warna, dan isi footer Aura.
3. Halaman login menggunakan komposisi visual Aura; autentikasi dua tahap dan role Radit tetap dipakai.
4. Dashboard admin memakai layout Aura dan tautan ke seluruh modul pengelolaan Radit.
5. Galeri foto slideshow pada hero beranda (interval 5 detik) dikelola melalui admin_media.php.
6. Poster popup dapat ditambah, diedit, diaktif/nonaktifkan, dan diatur periode tayangnya melalui admin_media.php.
7. Google Translate widget disediakan untuk pilihan Indonesia/English pada halaman dengan header publik.

INSTALASI LOCALHOST:
- Salin folder ini ke C:\xampp\htdocs\BRIN_Lab_Revisi
- Buat database bernama brin_lab di phpMyAdmin.
- Import install_database_infinityfree.sql (meskipun nama file historisnya demikian, SQL ini dapat dipakai di MySQL/MariaDB lokal).
- Buka config.php dan sesuaikan DB_HOST, DB_NAME, DB_USER, DB_PASS. Default disetel localhost / brin_lab / root / password kosong.
- APP_KEY harus diganti dengan string acak unik sebelum dipakai dengan data NIK sungguhan. Jangan mengganti APP_KEY setelah data NIK terenkripsi tersimpan.
- Pastikan ekstensi PHP PDO MySQL, fileinfo, openssl, dan GD (jika diperlukan) aktif.
- Folder uploads harus dapat ditulisi PHP.
- Buka http://localhost/BRIN_Lab_Revisi/

AKUN SUPERADMIN AWAL (dari SQL Radit):
- Username: superadmin
- Password: Admin12345
- Kode rahasia internal: 123456
Segera ubah kredensial setelah login pertama dan jangan gunakan akun contoh pada server publik.

PENGELOLAAN FOTO DAN POSTER:
Login sebagai admin, buka Dashboard Admin > Galeri foto halaman utama & poster popup. Upload JPG/PNG/WEBP maksimal 5 MB.

CATATAN TRANSLATE:
Widget Google Translate memerlukan koneksi internet dan memuat layanan Google Translate. Penerjemahan otomatis dilakukan oleh layanan Google; konten dinamis/istilah khusus sebaiknya diperiksa kembali.

KEAMANAN:
Konfigurasi hosting lama yang tersimpan di file asli tidak disalin ke hasil ini. Isi kredensial database sendiri. Jangan gunakan kredensial demo pada server publik.

REVISI MEDIA & TAMPILAN (3 DESEMBER 2026)
- Tiga foto BRIN yang diberikan pengguna sudah disertakan di folder uploads/ dan menjadi slideshow beranda.
- Poster pemagangan Batch 3 TA 2026 sudah disertakan sebagai contoh popup informasi.
- Setelah mengimpor database utama, jalankan database_revisi_tambahan.sql melalui phpMyAdmin > database project > Import atau tab SQL. File ini membuat tabel galeri/popup bila belum ada dan mengisi data contoh hanya jika tabel masih kosong.
- Untuk mengelola foto dan poster setelah login admin, buka menu Galeri & poster atau admin_media.php. Foto/poster baru dapat ditambahkan, diedit, dinonaktifkan, dan dihapus.
- Status contoh pada beranda dirapikan menjadi satu banner horizontal menuju layanan, bukan data status peminjaman palsu.

REVISI DASHBOARD & TAMPILAN (3 DESEMBER 2026, tahap 2)
- Dashboard admin dan pengguna kini memakai kerangka sendiri (dash_layout.php) dengan sidebar tetap. Klik menu apa pun
  (admin_*.php, saya.php, fasilitas.php, kalender.php, pinjam_alat.php, book.php) tetap di dalam dashboard, tidak kembali ke
  tampilan awal/header publik. Dipasang otomatis lewat header.php dan footer.php; logika tiap halaman tidak diubah.
- Posisi scroll sidebar diingat antar halaman; di HP sidebar menjadi laci geser.
- Seluruh assets/style.css ditata ulang (minimalis, font Manrope + DM Sans). Warna merah utama tetap #D32F2F.

GOOGLE TRANSLATE TANPA POPUP (tahap 3)
- lang_widget.php: widget bawaan Google disembunyikan total (tanpa banner/popup/tooltip di atas halaman). Pengunjung memakai
  tombol ID | EN yang menyatu dengan desain (topbar publik, bar dashboard, dan halaman login). Tetap memakai layanan Google Translate
  dan perlu koneksi internet. Pilihan bahasa diingat lewat cookie googtrans.
