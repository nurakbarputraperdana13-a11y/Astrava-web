<?php
// BMI dihitung dari tinggi dan berat yang tersimpan pada profil user saat ini.
$bmiInfo = get_bmi_info($conn, (float)$currentUser['height_cm'], (float)$currentUser['weight_kg']);
?>
<section class="view-section active">
  <div class="two-col-grid">
    <div class="col-left">
      <div class="bmi-calculator-card bg-pink">
        <span class="pill-tag">KALKULATOR &amp; INDIKATOR BMI</span>
        <div class="bmi-calc-score"><?= $bmiInfo['bmi'] ?> — <?= e($bmiInfo['label']) ?></div>
        <p class="bmi-calc-desc">Dihitung otomatis dari tinggi <?= (float)$currentUser['height_cm'] ?> cm dan berat badan <?= (float)$currentUser['weight_kg'] ?> kg.</p>

        <form method="POST" action="actions/profil_action.php" class="bmi-inputs-grid">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update_bmi" />
          <label class="input-group">
            <span>Tinggi (cm)</span>
            <input type="number" name="height_cm" min="100" max="240" step="0.5" value="<?= (float)$currentUser['height_cm'] ?>" required />
          </label>
          <label class="input-group">
            <span>Berat (kg)</span>
            <input type="number" name="weight_kg" min="25" max="250" step="0.1" value="<?= (float)$currentUser['weight_kg'] ?>" required />
          </label>
          <label class="input-group">
            <span>Lingkar Pinggang (cm)</span>
            <input type="number" name="waist_cm" min="40" max="180" step="0.5" value="<?= (float)$currentUser['waist_cm'] ?>" required />
          </label>
          <button type="submit" class="btn-dark">Hitung &amp; Simpan</button>
        </form>

        <div class="bmi-scale-wrapper">
          <div class="bmi-scale-bar">
            <span class="scale-seg seg-cyan <?= $bmiInfo['cat'] === 'under' ? 'active' : '' ?>">&lt; 18.5 Kurus</span>
            <span class="scale-seg seg-mint <?= $bmiInfo['cat'] === 'ideal' ? 'active' : '' ?>">18.5–24.9 Ideal</span>
            <span class="scale-seg seg-yellow <?= $bmiInfo['cat'] === 'over' ? 'active' : '' ?>">25–29.9 Berlebih</span>
            <span class="scale-seg seg-red <?= $bmiInfo['cat'] === 'obese' ? 'active' : '' ?>">≥ 30 Obesitas</span>
          </div>
        </div>
      </div>

      <h2 class="section-heading mt-20">Pengukuran Tubuh Tercatat</h2>
      <div class="measure-cards-row">
        <div class="white-card measure-card">
          <span class="top-bar bg-lavender"></span>
          <small>Tinggi Badan</small>
          <strong><?= (float)$currentUser['height_cm'] ?> cm</strong>
          <span class="muted">Terakhir diperbarui</span>
        </div>
        <div class="white-card measure-card">
          <span class="top-bar bg-cyan"></span>
          <small>Berat Badan</small>
          <strong><?= (float)$currentUser['weight_kg'] ?> kg</strong>
          <span class="muted">Tersimpan di database</span>
        </div>
        <div class="white-card measure-card">
          <span class="top-bar bg-yellow"></span>
          <small>Lingkar Pinggang</small>
          <strong><?= (float)$currentUser['waist_cm'] ?> cm</strong>
          <span class="muted"><?= ((float)$currentUser['waist_cm'] <= 80) ? 'Rentang sehat' : 'Perlu diperhatikan' ?></span>
        </div>
      </div>

      <div class="section-row-between mt-20">
        <h2 class="section-heading">Profil Kesehatan Terpusat</h2>
        <button type="button" class="btn-outline-sm" data-open-modal="modalProfile">Ubah Profil</button>
      </div>
      <div class="white-card profile-grid-card">
        <div><small>Nama &amp; Usia</small><strong><?= e($currentUser['full_name']) ?> • <?= (int)$currentUser['age'] ?> Thn</strong></div>
        <div><small>Golongan Darah</small><strong><?= e($currentUser['blood_type']) ?></strong></div>
        <div><small>Tekanan Darah</small><strong><?= e($currentUser['blood_pressure']) ?></strong></div>
        <div><small>Riwayat Alergi</small><strong><?= e($currentUser['allergy']) ?></strong></div>
        <div class="span-2"><small>Tujuan Penggunaan</small><strong>Pelacakan kesejahteraan pribadi &amp; tujuan edukatif</strong></div>
      </div>
    </div>

    <div class="col-right">
      <h2 class="section-heading">Kategori Indikator BMI</h2>
      <div class="bmi-category-list">
        <?php
        $cats = [
            ['under', 'bg-cyan', 'Berat Badan Kurang', '&lt; 18.5'],
            ['ideal', 'bg-mint', 'Berat Badan Ideal', '18.5 – 24.9'],
            ['over', 'bg-yellow', 'Berat Badan Berlebih', '25.0 – 29.9'],
            ['obese', 'bg-red', 'Obesitas', '≥ 30.0'],
        ];
        foreach ($cats as [$key, $dot, $label, $range]):
        ?>
          <div class="bmi-cat-row <?= $bmiInfo['cat'] === $key ? 'active' : '' ?>">
            <span class="cat-dot <?= $dot ?>"></span>
            <span><?= $label ?></span>
            <strong><?= $range ?></strong>
          </div>
        <?php endforeach; ?>
      </div>

      <h2 class="section-heading mt-20">Panduan Edukatif</h2>
      <div class="edu-card bg-lavender">
        <strong>Memahami Angka BMI Secara Bijak</strong>
        <p>BMI adalah indikator skrining awal berdasarkan tinggi dan berat badan. Pertahankan pola tidur 7–8 jam dan aktivitas fisik rutin.</p>
      </div>
      <div class="edu-card bg-cyan mt-14">
        <strong>Keseimbangan Energi &amp; Hidrasi</strong>
        <p>Asupan air cukup (8 gelas/hari) dan nutrisi seimbang membantu menjaga metabolisme tubuh tetap optimal setiap hari.</p>
      </div>
    </div>
  </div>
</section>
