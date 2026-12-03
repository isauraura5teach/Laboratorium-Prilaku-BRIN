<?php
require __DIR__.'/crud.php';
crud_run([
 'title'=>'Kelola berita dan pengumuman','table'=>'news','order'=>'published_at DESC',
 'intro'=>'Tiga berita terbaru tampil di Beranda.',
 'list'=>['title'=>'Judul','category'=>'Kategori','published_at'=>'Tanggal terbit','is_published'=>'Terbit'],
 'defaults'=>['category'=>'Pengumuman','published_at'=>date('Y-m-d H:i'),'is_published'=>1],
 'fields'=>[
  'title'=>['Judul','text',true],'category'=>['Kategori (Pengumuman, Jadwal, Panduan, dll)','text',true],
  'summary'=>['Ringkasan singkat','text'],'body'=>['Isi berita','textarea'],'image'=>['Gambar','image'],
  'published_at'=>['Tanggal terbit','datetime',true],'is_published'=>['Terbitkan','checkbox'],
 ]]);
