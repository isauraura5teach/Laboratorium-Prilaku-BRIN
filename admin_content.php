<?php
require __DIR__.'/crud.php';
crud_run([
 'title'=>'Isi halaman Tentang Lab dan kontak','table'=>'site_content','pk'=>'k','order'=>'k','no_add'=>true,'no_delete'=>true,
 'intro'=>'Ubah sejarah, visi, misi, dan kontak yang tampil di website.',
 'list'=>['label'=>'Bagian','v'=>'Isi saat ini'],
 'fields'=>['label'=>['Bagian','readonly'],'v'=>['Isi','textarea']]]);
