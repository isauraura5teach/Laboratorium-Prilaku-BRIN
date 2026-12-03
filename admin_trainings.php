<?php
require __DIR__.'/crud.php';
crud_run([
 'title'=>'Kelola pelatihan','table'=>'trainings','order'=>'start_date DESC',
 'list'=>['title'=>'Judul','start_date'=>'Mulai','end_date'=>'Selesai','quota'=>'Kuota','status'=>'Status'],
 'extra'=>['Peserta'=>'admin_registrations.php?type=training&id={id}'],
 'defaults'=>['status'=>'buka'],
 'fields'=>[
  'title'=>['Judul pelatihan','text',true],'description'=>['Deskripsi','textarea'],'syllabus'=>['Silabus (satu poin per baris)','textarea'],
  'start_date'=>['Tanggal mulai','date'],'end_date'=>['Tanggal selesai','date'],'location'=>['Lokasi','text'],
  'quota'=>['Kuota peserta (0 = tanpa batas)','number'],'status'=>['Status pendaftaran','select',true,['buka'=>'Dibuka','tutup'=>'Ditutup']],
 ]]);
