<?php
require __DIR__.'/crud.php';
crud_run([
 'title'=>'Kelola dokumen standar pelayanan','table'=>'documents','order'=>'created_at DESC',
 'list'=>['title'=>'Judul','description'=>'Keterangan','file'=>'Berkas'],
 'fields'=>['title'=>['Judul dokumen','text',true],'description'=>['Keterangan','text'],'file'=>['Berkas (PDF/DOC/DOCX)','file',true,['pdf','doc','docx']]]]);
