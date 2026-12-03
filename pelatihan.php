<?php
require __DIR__.'/join_lib.php';
join_page(['table'=>'trainings','reg'=>'training_registrations','fk'=>'training_id','consent'=>false,'title'=>'Pelatihan','current'=>'pelatihan',
  'intro'=>'Jadwal pelatihan, silabus, dan pendaftaran peserta.']);
