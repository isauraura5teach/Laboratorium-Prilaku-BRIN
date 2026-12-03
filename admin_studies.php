<?php
require __DIR__.'/crud.php';
crud_run([
 'title'=>'Kelola studi partisipasi','table'=>'studies','order'=>'created_at DESC',
 'list'=>['title'=>'Judul','start_date'=>'Mulai','end_date'=>'Selesai','quota'=>'Kuota','status'=>'Status'],
 'extra'=>['Peserta'=>'admin_registrations.php?type=study&id={id}'],
 'defaults'=>['status'=>'buka'],
 'fields'=>[
  'title'=>['Judul studi','text',true],'description'=>['Deskripsi studi','textarea'],'requirements'=>['Syarat peserta','textarea'],
  'mode'=>['Bentuk (daring/luring)','text'],'location'=>['Lokasi','text'],'reward'=>['Imbalan (jika ada)','text'],
  'start_date'=>['Tanggal mulai','date'],'end_date'=>['Tanggal selesai','date'],'quota'=>['Kuota peserta (0 = tanpa batas)','number'],
  'status'=>['Status pendaftaran','select',true,['buka'=>'Dibuka','tutup'=>'Ditutup']],
 ]]);
