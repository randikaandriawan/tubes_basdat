document.addEventListener('DOMContentLoaded', function () {
  const menuBtn = document.getElementById('mobileMenuBtn');
  const drawer = document.getElementById('mobileDrawer');
  if (menuBtn && drawer) {
    menuBtn.addEventListener('click', function () {
      drawer.classList.toggle('open');
    });
  }

  // Toggle panel detail lomba pada form input informasi
  const jenisSelect = document.getElementById('jenis_informasi_select');
  const lombaFields = document.getElementById('detail_lomba_fields');
  if (jenisSelect && lombaFields) {
    const syncLombaFields = function () {
      lombaFields.style.display = jenisSelect.value === 'lomba' ? 'block' : 'none';
    };
    jenisSelect.addEventListener('change', syncLombaFields);
    syncLombaFields();
  }
});
