<?php
require __DIR__.'/crud.php';
crud_run([
 'title'=>'Kelola ruangan','table'=>'rooms','order'=>'name',
 'intro'=>'Ruang yang dapat dibooking pengguna. Status "maintenance" menyembunyikan tombol booking.',
 'list'=>['photo'=>'Foto','name'=>'Nama','type'=>'Jenis','capacity'=>'Kapasitas','status'=>'Status'],
 'defaults'=>['capacity'=>10,'open_time'=>'08:00','close_time'=>'16:00','status'=>'tersedia'],
 'fields'=>[
  'name'=>['Nama ruangan','text',true],'type'=>['Jenis ruangan','text',true],
  'description'=>['Deskripsi','textarea'],'includes'=>['Perlengkapan bawaan ruangan','textarea'],
  'capacity'=>['Kapasitas (orang)','number',true],'open_time'=>['Jam buka','time',true],'close_time'=>['Jam tutup','time',true],
  'status'=>['Status','select',true,['tersedia'=>'Tersedia','maintenance'=>'Maintenance']],
  'photo'=>['Foto ruangan','image'],
 ]]);
