<?php
declare(strict_types=1);

if (is_logged_in()) {
    redirect('?page=dashboard');
}
?>
<section class="section">
  <div class="container">
    <div class="grid grid-2" style="align-items:start;">
      <div class="card card-highlight">
        <span class="badge badge-upi mb-1">Autentikasi Terpadu SIPRO-INFO</span>
        <h1 style="margin:0.35rem 0 0.5rem; font-size:1.5rem;">Masuk ke Portal Akademik Prodi</h1>
        <p class="muted" style="font-size:0.9rem; margin-bottom:1.25rem;">
          Gunakan akun Mahasiswa, Pengurus HIMA, Dosen, atau Tenaga Kependidikan (Tendik).
        </p>

        <form method="POST" action="<?= e(base_url('?page=login')) ?>">
          <?= csrf_field() ?>
          <div class="form-grid">
            <div class="form-group">
              <label for="identity">Username atau Email UPI</label>
              <input id="identity" type="text" name="identity" class="form-control" required placeholder="Contoh: mhs.rafi atau rafi.pratama@upi.edu">
            </div>
            <div class="form-group">
              <label for="password">Kata Sandi</label>
              <input id="password" type="password" name="password" class="form-control" required placeholder="Masukkan kata sandi">
            </div>
            <button type="submit" class="btn btn-primary">Masuk Sekarang</button>
          </div>
        </form>
      </div>

      <div class="card card-soft-upi">
        <h2 style="margin:0 0 0.6rem; font-size:1.1rem; color:var(--upi-primary);">Akun Demo Multi-Peran (RBAC)</h2>
        <p class="muted" style="font-size:0.86rem; margin-bottom:0.9rem;">
          Kata sandi seluruh akun demo: <code>Sipro123!</code> (di-hash dengan <code>BCRYPT</code>).
        </p>
        <div class="table-wrap">
          <table class="sipro-table">
            <thead>
              <tr>
                <th>Username</th>
                <th>Peran Aktif</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><code>mhs.rafi</code></td>
                <td>Mahasiswa</td>
              </tr>
              <tr>
                <td><code>mhs.nadia</code></td>
                <td>Mahasiswa</td>
              </tr>
              <tr>
                <td><code>hima.kominfo</code></td>
                <td>Mahasiswa + Pengurus HIMA (Kominfo)</td>
              </tr>
              <tr>
                <td><code>hima.advo</code></td>
                <td>Mahasiswa + Pengurus HIMA (Advokasi)</td>
              </tr>
              <tr>
                <td><code>dosen.rasyid</code></td>
                <td>Dosen &amp; Dosen Pembimbing</td>
              </tr>
              <tr>
                <td><code>tendik.hendra</code></td>
                <td>Tenaga Kependidikan (Tendik)</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</section>
