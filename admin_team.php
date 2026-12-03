<?php
require __DIR__.'/crud.php';
crud_run([
 'title'=>'Kelola tim peneliti','table'=>'researchers','order'=>'sort_order, name',
 'list'=>['photo'=>'Foto','name'=>'Nama','position'=>'Jabatan','center'=>'Pusat Riset','sort_order'=>'Urutan'],
 'fields'=>[
  'name'=>['Nama','text',true],'position'=>['Jabatan','text'],'center'=>['Pusat Riset','text'],
  'photo'=>['Foto','image'],'bio'=>['Profil singkat','textarea'],'sort_order'=>['Urutan tampil (angka kecil dulu)','number'],
 ]]);
