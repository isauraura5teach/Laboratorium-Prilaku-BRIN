# Laboratorium-Prilaku-BRIN
Repository ini berisi source code pengembangan website Laboratorium Perilaku, Badan Riset dan Inovasi Nasional (BRIN). Website ini dikembangkan sebagai bagian dari kegiatan magang dengan tujuan mendukung penyediaan informasi dan kebutuhan digital laboratorium melalui platform berbasis web.

INSTALASI LOCALHOST:
- Salin folder ini ke C:\xampp\htdocs\BRIN_Lab
- Buat database bernama brin_lab di phpMyAdmin.
- Import install_database_infinityfree.sql (meskipun nama file historisnya demikian, SQL ini dapat dipakai di MySQL/MariaDB lokal).
- Buka config.php dan sesuaikan DB_HOST, DB_NAME, DB_USER, DB_PASS. Default disetel localhost / brin_lab / root / password kosong.
- APP_KEY harus diganti dengan string acak unik sebelum dipakai dengan data NIK sungguhan. Jangan mengganti APP_KEY setelah data NIK terenkripsi tersimpan.
- Pastikan ekstensi PHP PDO MySQL, fileinfo, openssl, dan GD (jika diperlukan) aktif.
- Folder uploads harus dapat ditulisi PHP.
- Buka http://localhost/BRIN_Lab/

AKUN SUPERADMIN AWAL :
- Username: superadmin
- Password: Admin12345
- Kode rahasia internal: 123456

Link Website : https://laboratoriumprilaku.kesug.com/ 
