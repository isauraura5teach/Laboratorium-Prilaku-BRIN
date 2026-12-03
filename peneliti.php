<?php
$pageTitle = 'Struktur & Peneliti'; $currentPage = 'peneliti';

$centres = [
    'Pusat Riset Pemerintahan Dalam Negeri',
    'Pusat Riset Kebijakan Publik',
    'Pusat Riset Kesejahteraan Sosial, Desa, dan Konektivitas',
    'Pusat Riset Ekonomi Makro dan Keuangan',
    'Pusat Riset Koperasi, Korporasi, dan Ekonomi Kerakyatan',
    'Pusat Riset Ekonomi Perilaku dan Sirkuler',
    'Pusat Riset Ekonomi Industri, Jasa, dan Perdagangan',
];

require_once __DIR__.'/config.php';
$researchers = $pdo->query('SELECT * FROM researchers ORDER BY sort_order, name')->fetchAll();

include 'header.php';
?>
<section class="page">
  <div class="container">
    <h1>Struktur & Peneliti</h1>

    <div class="section-head">
      <h2>Susunan organisasi</h2>
    </div>

    <!-- Tampilan laptop: bagan bercabang -->
    <div class="otree-wrap" aria-label="Bagan susunan organisasi">
      <ul class="otree">
        <li>
          <div class="onode onode-top">Kepala BRIN</div>
          <ul>
            <li>
              <div class="onode onode-main">OR TKPEKM<small>Kepala OR</small></div>
              <ul>
                <?php foreach ($centres as $centre): ?>
                  <li><div class="onode onode-leaf"><?= htmlspecialchars($centre) ?></div></li>
                <?php endforeach; ?>
              </ul>
            </li>
          </ul>
        </li>
      </ul>
    </div>

    <!-- Tampilan HP: bagan turun ke bawah -->
    <div class="ostack">
      <div class="onode onode-top">Kepala BRIN</div>
      <div class="ostack-branch">
        <div class="onode onode-main">OR TKPEKM<small>Kepala OR</small></div>
        <ul class="ostack-list">
          <?php foreach ($centres as $centre): ?>
            <li><div class="onode onode-leaf"><?= htmlspecialchars($centre) ?></div></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
    <p class="ochart-note">Setiap Pusat Riset dipimpin oleh Kepala Pusat Riset dan memiliki Kelompok Kegiatan.</p>

    <div class="section-head">
      <h2 id="peneliti">Peneliti</h2>
    </div>

    <?php if (empty($researchers)): ?>
      <div class="placeholder-box">
        <p>(data peneliti akan diisi oleh pihak BRIN)</p>
      </div>
    <?php else: ?>
      <div class="research-grid">
        <?php foreach ($researchers as $person): ?>
          <article class="org-card compact-card">
            <?= photo_tag($person['photo'], $person['name']) ?>
            <h3><?= e($person['name']) ?></h3>
            <p><?= e($person['position']) ?></p>
            <p><?= e($person['center']) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php include 'footer.php'; ?>
