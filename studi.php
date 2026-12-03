<?php
require __DIR__.'/join_lib.php';
join_page(['table'=>'studies','reg'=>'study_participants','fk'=>'study_id','consent'=>true,'title'=>'Gabung Partisipasi Studi','current'=>'studi',
  'intro'=>'Jadilah partisipan dalam studi perilaku dan sosial-ekonomi. Keikutsertaan bersifat sukarela.']);
