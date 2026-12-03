<?php
require __DIR__.'/crud.php';
crud_run([
 'title'=>'Kelola statistik perilaku (dataset)','table'=>'stat_datasets','order'=>'year DESC, created_at DESC','nullable'=>['year'],
 'intro'=>'Unggah berkas CSV agar tabelnya tampil di website. Kolom pertama = label, kolom kedua = angka akan ditampilkan juga sebagai grafik batang.',
 'list'=>['title'=>'Judul','year'=>'Tahun','source'=>'Sumber','file'=>'Berkas'],
 'fields'=>[
  'title'=>['Judul dataset','text',true],'description'=>['Keterangan','textarea'],'year'=>['Tahun','number'],
  'source'=>['Sumber data','text'],'file'=>['Berkas (CSV atau PDF)','file',false,['csv','pdf']],
 ]]);
