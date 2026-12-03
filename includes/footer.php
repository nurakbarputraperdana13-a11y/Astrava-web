      </main>
    </div>
  </div>

  <!-- MODAL: CATAT / UBAH KEBIASAAN -->
  <div class="modal-backdrop hidden" id="modalHabit">
    <div class="modal-card">
      <div class="modal-header">
        <h3 id="modalHabitTitle">Catat Kebiasaan Sehat</h3>
        <button type="button" class="modal-close" data-close="modalHabit">&times;</button>
      </div>
      <form method="POST" action="actions/kebiasaan_action.php" class="modal-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" id="habitAction" value="create" />
        <input type="hidden" name="id" id="habitEditId" value="" />
        <?php if (isset($selectedDate)): ?>
          <input type="hidden" name="log_date" value="<?= e($selectedDate) ?>" />
          <input type="hidden" name="return_date" value="<?= e($selectedDate) ?>" />
        <?php endif; ?>
        <label>
          <span>Kategori</span>
          <select name="category" id="habitCategory" required>
            <option value="Aktivitas Fisik">Aktivitas Fisik</option>
            <option value="Tidur">Tidur</option>
            <option value="Nutrisi">Nutrisi</option>
          </select>
        </label>
        <label>
          <span>Nama Aktivitas / Makanan</span>
          <input type="text" name="title" id="habitTitle" placeholder="Contoh: Jogging sore / Makan malam sehat" required />
        </label>
        <div class="modal-row-2">
          <label>
            <span>Waktu</span>
            <input type="time" name="log_time" id="habitTime" value="17:00" required />
          </label>
          <label>
            <span id="habitValueLabel">Durasi (menit)</span>
            <input type="number" name="value_num" id="habitValue" min="1" step="0.5" placeholder="30" required />
          </label>
        </div>
        <button type="submit" class="btn-dark full" id="btnSubmitHabit">Simpan Catatan</button>
      </form>
    </div>
  </div>

  <!-- MODAL: TAMBAH / UBAH OBAT -->
  <div class="modal-backdrop hidden" id="modalMed">
    <div class="modal-card">
      <div class="modal-header">
        <h3 id="modalMedTitle">Tambah Jadwal Obat</h3>
        <button type="button" class="modal-close" data-close="modalMed">&times;</button>
      </div>
      <form method="POST" action="actions/obat_action.php" class="modal-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" id="medAction" value="create" />
        <input type="hidden" name="id" id="medEditId" value="" />
        <?php if (isset($selectedDate)): ?><input type="hidden" name="return_date" value="<?= e($selectedDate) ?>" /><?php endif; ?>
        <label>
          <span>Nama Obat / Suplemen</span>
          <input type="text" name="name" id="medName" placeholder="Contoh: Zinc 20 mg" required />
        </label>
        <div class="modal-row-2">
          <label>
            <span>Jam Minum</span>
            <input type="time" name="med_time" id="medTime" value="13:00" required />
          </label>
          <label>
            <span>Dosis &amp; Aturan</span>
            <input type="text" name="dosage" id="medDosage" placeholder="1 tablet • Sesudah makan" required />
          </label>
        </div>
        <button type="submit" class="btn-dark full" id="btnSubmitMed">Simpan Jadwal</button>
      </form>
    </div>
  </div>

  <!-- MODAL: KONFIRMASI MINUM OBAT -->
  <div class="modal-backdrop hidden" id="modalConfirmMed">
    <div class="modal-card">
      <div class="modal-header">
        <h3>Konfirmasi Minum Obat</h3>
        <button type="button" class="modal-close" data-close="modalConfirmMed">&times;</button>
      </div>
      <p class="confirm-text" id="confirmMedText"></p>
      <form method="POST" action="actions/obat_action.php" class="modal-actions-row">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="mark_taken" />
        <input type="hidden" name="id" id="confirmMedId" value="" />
        <?php if (isset($selectedDate)): ?><input type="hidden" name="return_date" value="<?= e($selectedDate) ?>" /><?php endif; ?>
        <button type="button" class="btn-outline-md" data-close="modalConfirmMed">Batal</button>
        <button type="submit" class="btn-dark">Ya, Sudah Diminum</button>
      </form>
    </div>
  </div>

  <!-- MODAL: UBAH PROFIL KESEHATAN -->
  <div class="modal-backdrop hidden" id="modalProfile">
    <div class="modal-card">
      <div class="modal-header">
        <h3>Profil Kesehatan Pribadi</h3>
        <button type="button" class="modal-close" data-close="modalProfile">&times;</button>
      </div>
      <form method="POST" action="actions/profil_action.php" class="modal-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_profile" />
        <div class="modal-row-2">
          <label>
            <span>Nama Lengkap</span>
            <input type="text" name="full_name" value="<?= e($currentUser['full_name']) ?>" required />
          </label>
          <label>
            <span>Usia (Tahun)</span>
            <input type="number" name="age" min="10" max="120" value="<?= (int)$currentUser['age'] ?>" required />
          </label>
        </div>
        <div class="modal-row-2">
          <label>
            <span>Golongan Darah</span>
            <select name="blood_type">
              <?php foreach (['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'] as $b): ?>
                <option value="<?= $b ?>" <?= ($currentUser['blood_type'] === $b) ? 'selected' : '' ?>><?= $b ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>
            <span>Tekanan Darah</span>
            <input type="text" name="blood_pressure" value="<?= e($currentUser['blood_pressure']) ?>" required />
          </label>
        </div>
        <label>
          <span>Riwayat Alergi</span>
          <input type="text" name="allergy" value="<?= e($currentUser['allergy']) ?>" required />
        </label>
        <button type="submit" class="btn-dark full">Simpan Profil</button>
      </form>
    </div>
  </div>

  <?php if (!empty($_SESSION['flash_toast'])): ?>
    <!-- Pesan sementara ditampilkan sekali lalu dihapus agar tidak muncul kembali saat halaman dimuat ulang. -->
    <div class="toast" id="toast"><?= e($_SESSION['flash_toast']) ?></div>
    <?php unset($_SESSION['flash_toast']); ?>
  <?php endif; ?>

  <script src="assets/js/app.js"></script>
</body>
</html>
