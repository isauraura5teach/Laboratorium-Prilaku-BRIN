<?php
require __DIR__.'/crud.php';
crud_run([
 'title'=>'Laporan masalah dari pengguna','table'=>'reports','order'=>'created_at DESC','no_add'=>true,
 'list'=>['created_at'=>'Masuk','name'=>'Nama','email'=>'Email','subject'=>'Subjek','status'=>'Status'],
 'fields'=>[
  'name'=>['Nama','readonly'],'email'=>['Email','readonly'],'subject'=>['Subjek','readonly'],'message'=>['Pesan','readonly'],
  'status'=>['Status','select',true,['baru'=>'Baru','diproses'=>'Diproses','selesai'=>'Selesai']],
 ]]);
