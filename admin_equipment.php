<?php
require __DIR__.'/crud.php';
crud_run([
 'title'=>'Kelola alat dan software','table'=>'equipment','order'=>'category, name',
 'intro'=>'Tambahan = alat yang bisa ditambahkan saat booking ruangan. Lapangan = alat eksperimen lapangan (peminjaman sendiri). Software = katalog software (informasi).',
 'list'=>['photo'=>'Foto','name'=>'Nama','category'=>'Kategori','stock'=>'Jumlah','status'=>'Status'],
 'defaults'=>['stock'=>1,'status'=>'tersedia','category'=>'tambahan'],
 'fields'=>[
  'name'=>['Nama','text',true],
  'category'=>['Kategori','select',true,['tambahan'=>'Alat tambahan (saat booking ruangan)','lapangan'=>'Alat eksperimen lapangan','software'=>'Software']],
  'stock'=>['Jumlah / lisensi','number',true],
  'status'=>['Status','select',true,['tersedia'=>'Tersedia','maintenance'=>'Maintenance','rusak'=>'Rusak']],
  'description'=>['Detail alat (spesifikasi, kegunaan)','textarea'],'photo'=>['Foto alat','image'],
 ]]);
