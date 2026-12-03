<?php
require __DIR__.'/crud.php';
crud_run([
 'title'=>'Kelola model pengukuran perilaku','table'=>'models','order'=>'created_at DESC',
 'list'=>['title'=>'Judul','domain'=>'Bidang','reference'=>'Rujukan','file'=>'Berkas'],
 'fields'=>[
  'title'=>['Nama model','text',true],'domain'=>['Bidang (misal: ekonomi perilaku)','text'],
  'description'=>['Penjelasan model','textarea'],'method'=>['Cara pengukuran / penggunaan','textarea'],
  'reference'=>['Rujukan pustaka','text'],'file'=>['Berkas pendukung (PDF/DOC/DOCX)','file',false,['pdf','doc','docx']],
 ]]);
