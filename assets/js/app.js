document.addEventListener("click", (e) => {
  const openBtn = e.target.closest("[data-open-modal]");
  if (openBtn) {
    const modalId = openBtn.dataset.openModal;
    if (modalId === "modalHabit") {
      document.getElementById("habitAction").value = "create";
      document.getElementById("habitEditId").value = "";
      document.getElementById("modalHabitTitle").textContent = "Catat Kebiasaan Sehat";
      document.getElementById("btnSubmitHabit").textContent = "Simpan Catatan";
      document.getElementById("habitTitle").value = "";
      document.getElementById("habitValue").value = "";
    }
    if (modalId === "modalMed") {
      document.getElementById("medAction").value = "create";
      document.getElementById("medEditId").value = "";
      document.getElementById("modalMedTitle").textContent = "Tambah Jadwal Obat";
      document.getElementById("btnSubmitMed").textContent = "Simpan Jadwal";
      document.getElementById("medName").value = "";
      document.getElementById("medDosage").value = "";
    }
    document.getElementById(modalId)?.classList.remove("hidden");
    return;
  }

  const editHabitBtn = e.target.closest("[data-edit-habit]");
  if (editHabitBtn) {
    document.getElementById("habitAction").value = "update";
    document.getElementById("habitEditId").value = editHabitBtn.dataset.editHabit;
    document.getElementById("modalHabitTitle").textContent = "Update Kebiasaan Sehat";
    document.getElementById("btnSubmitHabit").textContent = "Update Catatan";
    document.getElementById("habitCategory").value = editHabitBtn.dataset.category;
    document.getElementById("habitCategory").dispatchEvent(new Event("change"));
    document.getElementById("habitTitle").value = editHabitBtn.dataset.title;
    document.getElementById("habitTime").value = editHabitBtn.dataset.time;
    document.getElementById("habitValue").value = editHabitBtn.dataset.value;
    document.getElementById("modalHabit").classList.remove("hidden");
    return;
  }

  const editMedBtn = e.target.closest("[data-edit-med]");
  if (editMedBtn) {
    document.getElementById("medAction").value = "update";
    document.getElementById("medEditId").value = editMedBtn.dataset.editMed;
    document.getElementById("modalMedTitle").textContent = "Edit Jadwal Obat";
    document.getElementById("btnSubmitMed").textContent = "Update Jadwal";
    document.getElementById("medName").value = editMedBtn.dataset.name;
    document.getElementById("medTime").value = editMedBtn.dataset.time;
    document.getElementById("medDosage").value = editMedBtn.dataset.dosage;
    document.getElementById("modalMed").classList.remove("hidden");
    return;
  }

  const confirmMedBtn = e.target.closest("[data-confirm-med]");
  if (confirmMedBtn) {
    document.getElementById("confirmMedId").value = confirmMedBtn.dataset.confirmMed;
    document.getElementById("confirmMedText").innerHTML =
      `Konfirmasi: Tandai <strong>${escapeHtml(confirmMedBtn.dataset.medName)}</strong> (${escapeHtml(confirmMedBtn.dataset.medDosage)}) sebagai <strong>Sudah Diminum</strong>? Catatan ini akan otomatis masuk ke <strong>Riwayat Obat</strong>.`;
    document.getElementById("modalConfirmMed").classList.remove("hidden");
    return;
  }

  const closeBtn = e.target.closest("[data-close]");
  if (closeBtn) {
    document.getElementById(closeBtn.dataset.close)?.classList.add("hidden");
    return;
  }

  if (e.target.classList.contains("modal-backdrop")) {
    e.target.classList.add("hidden");
  }
});

const habitCat = document.getElementById("habitCategory");
if (habitCat) {
  habitCat.addEventListener("change", (e) => {
    const lbl = document.getElementById("habitValueLabel");
    if (e.target.value === "Aktivitas Fisik") lbl.textContent = "Durasi (menit)";
    else if (e.target.value === "Tidur") lbl.textContent = "Durasi (jam)";
    else lbl.textContent = "Kalori (kkal)";
  });
}

const toast = document.getElementById("toast");
if (toast) {
  setTimeout(() => toast.classList.add("hidden"), 3000);
}

function escapeHtml(str) {
  return String(str)
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;");
}
