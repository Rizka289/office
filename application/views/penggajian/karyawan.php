<?php defined('BASEPATH') or exit('No direct script access allowed');

$nama_role = array(
    'super_admin' => 'Super Admin', 'atasan' => 'Atasan', 'finance' => 'Finance',
    'staff_purchasing' => 'Purchasing', 'staff_gudang' => 'Gudang', 'sales' => 'Sales', 'hrd' => 'HRD',
);
$angka = function ($n) {
    return ((float) $n) == 0 ? '' : number_format((float) $n, 0, ',', '.');
};
$rp = function ($n) {
    return 'Rp ' . number_format((float) $n, 0, ',', '.');
};
$singkat = array(1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 0 => 'Min');
$this->load->model('Absensi_fp_model');
$libur_umum = $this->Absensi_fp_model->daftar_libur();
$teks_umum = array();
foreach ($singkat as $no => $nm) {
    if (in_array((string) $no, $libur_umum, true)) {
        $teks_umum[] = $nm;
    }
}
$teks_umum = $teks_umum ? implode('+', $teks_umum) : '-';
$jml_aktif = 0;
$total_tetap = 0;
foreach ($karyawan as $k) {
    if ((int) $k->ikut_gaji === 1) {
        $jml_aktif++;
        $total_tetap += (float) $k->gaji_pokok + (float) $k->tunjangan - (float) $k->potongan;
    }
}
?>
<div class="kms-page container-fluid py-3">
  <?php $this->load->view('penggajian/_umum'); ?>

  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div class="small text-muted">
      <i class="bi bi-people me-1"></i><b class="text-dark"><?= $jml_aktif; ?></b> <?= translate_or('pgj_karyawan_digaji', 'karyawan digaji') ?>
      · <?= translate_or('pgj_gaji_tetap_bulan', 'gaji tetap / bulan') ?> <b class="text-dark"><?= $rp($total_tetap); ?></b>
      <span class="ms-1">(<?= translate_or('pgj_belum_komisi', 'belum termasuk komisi & bonus') ?>)</span>
    </div>
    <div class="d-flex gap-2">
      <button class="btn btn-sm btn-success" type="button" data-bs-toggle="collapse" data-bs-target="#formTambah" aria-expanded="<?= $karyawan ? 'false' : 'true'; ?>">
        <i class="bi bi-person-plus me-1"></i><?= translate_or('pgj_tambah_karyawan', 'Tambah karyawan') ?>
      </button>
      <a href="<?= site_url('penggajian'); ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i><?= translate_or('pgj_ke_penggajian', 'Ke Penggajian') ?></a>
    </div>
  </div>

  <!-- ====== Form tambah karyawan ====== -->
  <div class="collapse <?= $karyawan ? '' : 'show'; ?>" id="formTambah">
    <div class="card-box mb-3">
      <h6 class="fw-bold mb-1"><i class="bi bi-person-plus me-1"></i><?= translate_or('pgj_tambah_karyawan', 'Tambah karyawan') ?></h6>
      <div class="text-muted small mb-3"><?= translate_or('pgj_ket_tambah', 'Karyawan tidak harus punya akun sistem — tukang kebun, OB, satpam, sopir, dll cukup diisi nama & gajinya. Pilih akun sistem hanya kalau karyawan itu juga login ke aplikasi (wajib untuk sales supaya komisinya ikut).') ?></div>
      <?= form_open('penggajian/tambah_karyawan', array('class' => 'row g-2')); ?>
        <div class="col-md-4">
          <label class="form-label small text-muted mb-1"><?= translate_or('pgj_nama', 'Nama') ?> *</label>
          <input type="text" name="nama" id="tbNama" class="form-control" maxlength="150" placeholder="<?= translate_or('pgj_contoh_nama', 'mis. Pak Slamet') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label small text-muted mb-1"><?= translate_or('pgj_jabatan', 'Jabatan') ?></label>
          <input type="text" name="jabatan" class="form-control" maxlength="100" list="daftarJabatan" placeholder="<?= translate_or('pgj_contoh_jabatan', 'mis. Tukang kebun, OB, Satpam') ?>">
          <datalist id="daftarJabatan">
            <option value="Tukang kebun"><option value="Office boy (OB)"><option value="Satpam"><option value="Sopir">
            <option value="Cleaning service"><option value="Tukang"><option value="Helper gudang"><option value="Admin">
          </datalist>
        </div>
        <div class="col-md-4">
          <label class="form-label small text-muted mb-1"><?= translate_or('pgj_akun_sistem', 'Akun sistem (opsional)') ?></label>
          <select name="id_user" id="tbAkun" class="form-select">
            <option value="0"><?= translate_or('pgj_tanpa_akun', '— Tanpa akun (tidak login) —') ?></option>
            <?php foreach ($user_belum as $u): ?>
              <option value="<?= (int) $u->id; ?>" data-nama="<?= html_escape($u->nama); ?>">
                <?= html_escape($u->nama); ?> (<?= html_escape(isset($nama_role[$u->role]) ? $nama_role[$u->role] : $u->role); ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label small text-muted mb-1"><?= translate_or('pgj_gaji_pokok', 'Gaji pokok') ?></label>
          <input type="text" inputmode="numeric" name="gaji_pokok" class="form-control inp-rp" placeholder="0">
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label small text-muted mb-1"><?= translate_or('pgj_tunjangan', 'Tunjangan') ?></label>
          <input type="text" inputmode="numeric" name="tunjangan" class="form-control inp-rp" placeholder="0">
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label small text-muted mb-1"><?= translate_or('pgj_potongan_tetap', 'Potongan tetap') ?></label>
          <input type="text" inputmode="numeric" name="potongan" class="form-control inp-rp" placeholder="0">
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label small text-muted mb-1"><?= translate_or('pgj_no_hp', 'No. HP') ?></label>
          <input type="text" name="no_hp" class="form-control" maxlength="30">
        </div>
        <div class="col-md-3">
          <label class="form-label small text-muted mb-1"><i class="bi bi-fingerprint me-1"></i><?= translate_or('pgj_fp_pin', 'PIN finger') ?></label>
          <input type="text" inputmode="numeric" name="pin_fp" class="form-control" maxlength="20" placeholder="<?= translate_or('pgj_fp_contoh_pin', 'ID di mesin, mis. 12') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label small text-muted mb-1"><?= translate_or('pgj_no_rekening', 'No. rekening / bank') ?></label>
          <input type="text" name="no_rekening" class="form-control" maxlength="100" placeholder="<?= translate_or('pgj_contoh_rek', 'mis. BCA 1234567890 a.n. Slamet (kosongkan kalau tunai)') ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label small text-muted mb-1"><?= translate_or('pgj_keterangan', 'Keterangan') ?></label>
          <input type="text" name="keterangan" class="form-control" maxlength="255">
        </div>
        <div class="col-12">
          <button type="submit" class="btn btn-success"><i class="bi bi-plus-lg me-1"></i><?= translate_or('pgj_simpan_karyawan', 'Simpan karyawan') ?></button>
        </div>
      <?= form_close(); ?>
    </div>
  </div>

  <!-- ====== Daftar karyawan (ubah langsung di tabel) ====== -->
  <?php if ($karyawan): ?>
    <div class="mb-2" style="max-width:320px">
      <input type="search" id="cariKaryawan" class="form-control form-control-sm" placeholder="<?= translate_or('pgj_cari_karyawan', 'Cari nama / jabatan...') ?>">
    </div>
  <?php endif; ?>
  <?= form_open('penggajian/simpan_karyawan', array('id' => 'formKaryawan')); ?>
  <div class="table-wrap mb-3">
    <div class="table-responsive">
      <table class="table mb-0 align-middle">
        <thead><tr>
          <th class="text-center" style="width:5%"><?= translate_or('pgj_digaji', 'Digaji') ?></th>
          <th style="min-width:200px"><?= translate_or('pgj_nama', 'Nama') ?></th>
          <th style="width:90px"><?= translate_or('pgj_fp_pin', 'PIN finger') ?></th>
          <th><?= translate_or('pgj_fp_libur', 'Libur') ?></th>
          <th><?= translate_or('pgj_jabatan', 'Jabatan') ?></th>
          <th><?= translate_or('pgj_no_rekening', 'No. rekening') ?></th>
          <th class="text-end"><?= translate_or('pgj_gaji_pokok', 'Gaji pokok') ?></th>
          <th class="text-end"><?= translate_or('pgj_tunjangan', 'Tunjangan') ?></th>
          <th class="text-end"><?= translate_or('pgj_potongan_tetap', 'Potongan tetap') ?></th>
          <th class="text-center"><?= translate_or('pgj_komisi', 'Komisi') ?></th>
          <th class="text-center"></th>
        </tr></thead>
        <tbody>
          <?php if (!$karyawan): ?>
            <tr class="empty"><td colspan="11"><i class="bi bi-people d-block fs-2 mb-1"></i><?= translate_or('pgj_belum_ada_karyawan_data', 'Belum ada karyawan. Klik "Tambah karyawan".') ?></td></tr>
          <?php else: foreach ($karyawan as $k): $id = (int) $k->id; $akun = !empty($k->id_user); ?>
            <tr class="baris-karyawan <?= (int) $k->ikut_gaji === 1 ? '' : 'opacity-50'; ?>">
              <td class="text-center">
                <input class="form-check-input" type="checkbox" name="ikut_gaji[<?= $id; ?>]" value="1" <?= (int) $k->ikut_gaji === 1 ? 'checked' : ''; ?>>
              </td>
              <td>
                <?php if ($akun): ?>
                  <div class="fw-semibold"><?= html_escape($k->nama_akun ?: $k->nama); ?></div>
                  <input type="hidden" name="nama[<?= $id; ?>]" value="">
                  <span class="badge bg-light text-dark border"><i class="bi bi-person-check me-1"></i><?= html_escape(isset($nama_role[$k->role]) ? $nama_role[$k->role] : (string) $k->role); ?></span>
                <?php else: ?>
                  <input type="text" name="nama[<?= $id; ?>]" class="form-control form-control-sm fw-semibold" maxlength="150" value="<?= html_escape($k->nama); ?>" required>
                  <span class="badge bg-light text-muted border mt-1"><?= translate_or('pgj_tanpa_akun_singkat', 'tanpa akun') ?></span>
                <?php endif; ?>
                <?php if ($k->no_hp || $k->keterangan): ?>
                  <div class="text-muted" style="font-size:.72rem"><?= html_escape(trim($k->no_hp . ' ' . ($k->keterangan ? '· ' . $k->keterangan : ''))); ?></div>
                <?php endif; ?>
              </td>
              <td><input type="text" inputmode="numeric" name="pin_fp[<?= $id; ?>]" class="form-control form-control-sm" maxlength="20" value="<?= html_escape((string) $k->pin_fp); ?>" placeholder="-" style="min-width:70px"></td>
              <td class="libur-cell" style="min-width:150px">
                <?php $khusus = $k->hari_libur !== null; $lk = $khusus ? array_filter(explode(',', $k->hari_libur), 'strlen') : array(); ?>
                <select name="libur_mode[<?= $id; ?>]" class="form-select form-select-sm libur-mode">
                  <option value="umum" <?= $khusus ? '' : 'selected'; ?>><?= translate_or('pgj_fp_ikut_umum', 'Umum') ?> (<?= $teks_umum; ?>)</option>
                  <option value="khusus" <?= $khusus ? 'selected' : ''; ?>><?= translate_or('pgj_fp_khusus', 'Khusus...') ?></option>
                </select>
                <div class="libur-hari mt-1 <?= $khusus ? '' : 'd-none'; ?>" style="font-size:.75rem;white-space:nowrap">
                  <?php foreach ($singkat as $no => $nm): ?>
                    <label class="me-1"><input type="checkbox" class="form-check-input" name="libur[<?= $id; ?>][]" value="<?= $no; ?>" <?= in_array((string) $no, $lk, true) ? 'checked' : ''; ?>> <?= $nm; ?></label><?= $no === 3 ? '<br>' : ''; ?>
                  <?php endforeach; ?>
                </div>
              </td>
              <td><input type="text" name="jabatan[<?= $id; ?>]" class="form-control form-control-sm" maxlength="100" list="daftarJabatan" value="<?= html_escape((string) $k->jabatan); ?>"></td>
              <td><input type="text" name="no_rekening[<?= $id; ?>]" class="form-control form-control-sm" maxlength="100" value="<?= html_escape((string) $k->no_rekening); ?>" placeholder="<?= translate_or('pgj_tunai', 'tunai') ?>"></td>
              <td><input type="text" inputmode="numeric" name="gaji_pokok[<?= $id; ?>]" class="form-control form-control-sm inp-rp" value="<?= $angka($k->gaji_pokok); ?>" placeholder="0"></td>
              <td><input type="text" inputmode="numeric" name="tunjangan[<?= $id; ?>]" class="form-control form-control-sm inp-rp" value="<?= $angka($k->tunjangan); ?>" placeholder="0"></td>
              <td><input type="text" inputmode="numeric" name="potongan[<?= $id; ?>]" class="form-control form-control-sm inp-rp" value="<?= $angka($k->potongan); ?>" placeholder="0"></td>
              <td class="text-center">
                <?php if ($akun && $k->role === 'sales'): ?>
                  <span class="badge badge-komisi"><i class="bi bi-plus-lg"></i> <?= translate_or('pgj_komisi', 'Komisi') ?></span>
                <?php else: ?>
                  <span class="text-muted">-</span>
                <?php endif; ?>
              </td>
              <td class="text-center">
                <button type="submit" form="hapus<?= $id; ?>" class="btn btn-sm btn-outline-danger" title="<?= translate('hapus') ?>"><i class="bi bi-trash"></i></button>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php if ($karyawan): ?>
    <button type="submit" class="btn btn-success"><i class="bi bi-save me-1"></i><?= translate_or('pgj_simpan_perubahan_data', 'Simpan perubahan') ?></button>
    <span class="text-muted small ms-2"><?= translate_or('pgj_ket_digaji', 'Hapus centang "Digaji" untuk karyawan yang berhenti / tidak digaji bulan ini.') ?></span>
  <?php endif; ?>
  <?= form_close(); ?>

  <!-- Form hapus (di luar form utama; dipanggil lewat atribut form="hapusID") -->
  <?php foreach ($karyawan as $k): ?>
    <?= form_open('penggajian/hapus_karyawan/' . (int) $k->id, array('id' => 'hapus' . (int) $k->id, 'class' => 'd-none',
        'onsubmit' => "return confirm('" . js_esc(translate_or('pgj_yakin_hapus_karyawan', 'Hapus karyawan ini? Kalau sudah pernah digaji, karyawan hanya dinonaktifkan.')) . "')")); ?>
    <?= form_close(); ?>
  <?php endforeach; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  // Pilih akun sistem -> nama otomatis terisi
  var akun = document.getElementById('tbAkun'), nama = document.getElementById('tbNama');
  if (akun && nama) {
    akun.addEventListener('change', function () {
      var opt = akun.options[akun.selectedIndex];
      if (opt && opt.dataset.nama && !nama.value.trim()) { nama.value = opt.dataset.nama; }
    });
  }
  // Libur: tampilkan pilihan hari kalau "Khusus"
  document.querySelectorAll('.libur-mode').forEach(function (s) {
    s.addEventListener('change', function () {
      s.closest('.libur-cell').querySelector('.libur-hari').classList.toggle('d-none', s.value !== 'khusus');
    });
  });
  // Cari di tabel
  var cari = document.getElementById('cariKaryawan');
  if (cari) {
    cari.addEventListener('input', function () {
      var q = cari.value.toLowerCase();
      document.querySelectorAll('.baris-karyawan').forEach(function (tr) {
        var teks = tr.textContent.toLowerCase();
        tr.querySelectorAll('input[type=text]').forEach(function (i) { teks += ' ' + i.value.toLowerCase(); });
        tr.style.display = teks.indexOf(q) >= 0 ? '' : 'none';
      });
    });
  }
});
</script>
