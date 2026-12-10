<?php defined('BASEPATH') or exit('No direct script access allowed');

$rp = function ($n) {
    return 'Rp ' . number_format((float) $n, 0, ',', '.');
};
$angka = function ($n) {
    return ((float) $n) == 0 ? '' : number_format((float) $n, 0, ',', '.');
};
$a     = $aturan;
$libur = array_values(array_filter(explode(',', (string) $a->hari_libur), 'strlen'));
$singkat = array(1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 0 => 'Min');
$teks_libur = function ($h) use ($singkat) {
    if ($h === null) {
        return '';
    }
    $l = array_filter(explode(',', $h), 'strlen');
    $n = array();
    foreach ($singkat as $no => $nm) {
        if (in_array((string) $no, $l, true)) {
            $n[] = $nm;
        }
    }
    return $n ? implode(', ', $n) : translate_or('pgj_fp_tanpa_libur', 'tidak libur');
};
$hari  = array(1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 0 => 'Minggu');
$q     = '?periode=' . $periode;
$tot   = array('upah_lembur' => 0, 'potongan_absen' => 0);
foreach ($baris as $b) {
    $tot['upah_lembur']    += $b['a']['upah_lembur'];
    $tot['potongan_absen'] += $b['a']['potongan_absen'];
}
$nama_pin = array();
$libur_pin = $libur; // hari libur karyawan yang sedang dilihat rinciannya
foreach ($karyawan as $k) {
    if ((string) $k->pin_fp !== '') {
        $nama_pin[$k->pin_fp] = $k->nama_akun ?: $k->nama;
        if ((string) $k->pin_fp === $pin_detail && $k->hari_libur !== null) {
            $libur_pin = array_values(array_filter(explode(',', $k->hari_libur), 'strlen'));
        }
    }
}
?>
<div class="kms-page container-fluid py-3">
  <?php $this->load->view('penggajian/_umum'); ?>

  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <a href="<?= site_url('penggajian'); ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i><?= translate_or('pgj_ke_penggajian', 'Ke Penggajian') ?></a>
    <a href="<?= site_url('penggajian/karyawan'); ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-person-gear me-1"></i><?= translate_or('pgj_data_karyawan', 'Data Karyawan & Gaji') ?></a>
  </div>

  <div class="row g-3 mb-3">
    <!-- ====== Import file ====== -->
    <div class="col-lg-6">
      <div class="card-box h-100">
        <h6 class="fw-bold mb-1"><i class="bi bi-fingerprint me-1"></i><?= translate_or('pgj_fp_import', 'Import data mesin finger') ?></h6>
        <div class="text-muted small mb-3">
          <?= translate_or('pgj_fp_ket_import', 'Pilih file dari flash disk: attlog .dat / .txt, .csv, atau .xls/.xlsx hasil ekspor mesin. Boleh import file yang sama berulang kali, scan yang sudah ada tidak akan dobel.') ?>
          <?php if (!$excel_ok): ?><br><i class="bi bi-info-circle me-1"></i><?= translate_or('pgj_fp_ket_excel', 'Kalau file .xls/.xlsx ditolak, buka di Excel lalu Save As CSV.') ?><?php endif; ?>
        </div>
        <?= form_open_multipart('penggajian/import_absensi', array('class' => 'd-flex gap-2 flex-wrap')); ?>
          <input type="file" name="file" class="form-control" style="max-width:340px" accept=".dat,.txt,.csv,.xls,.xlsx" required>
          <button type="submit" class="btn btn-success"><i class="bi bi-upload me-1"></i><?= translate_or('pgj_fp_import_btn', 'Import') ?></button>
        <?= form_close(); ?>
      </div>
    </div>

    <!-- ====== Aturan ====== -->
    <div class="col-lg-6">
      <div class="card-box h-100">
        <h6 class="fw-bold mb-2"><i class="bi bi-clock me-1"></i><?= translate_or('pgj_fp_aturan', 'Aturan jam kerja') ?></h6>
        <?= form_open('penggajian/simpan_aturan_absensi', array('class' => 'row g-2')); ?>
          <input type="hidden" name="periode" value="<?= html_escape($periode); ?>">
          <div class="col-4"><label class="form-label small text-muted mb-1"><?= translate_or('pgj_fp_jam_masuk', 'Jam masuk') ?></label>
            <input type="time" name="jam_masuk" class="form-control form-control-sm" value="<?= substr($a->jam_masuk, 0, 5); ?>"></div>
          <div class="col-4"><label class="form-label small text-muted mb-1"><?= translate_or('pgj_fp_jam_pulang', 'Jam pulang') ?></label>
            <input type="time" name="jam_pulang" class="form-control form-control-sm" value="<?= substr($a->jam_pulang, 0, 5); ?>"></div>
          <div class="col-4"><label class="form-label small text-muted mb-1"><?= translate_or('pgj_fp_toleransi', 'Toleransi telat (menit)') ?></label>
            <input type="number" min="0" name="toleransi_menit" class="form-control form-control-sm" value="<?= (int) $a->toleransi_menit; ?>"></div>
          <div class="col-4"><label class="form-label small text-muted mb-1"><?= translate_or('pgj_fp_pot_menit', 'Potongan / menit telat') ?></label>
            <input type="text" inputmode="numeric" name="potongan_per_menit" class="form-control form-control-sm inp-rp" value="<?= $angka($a->potongan_per_menit); ?>" placeholder="0"></div>
          <div class="col-4"><label class="form-label small text-muted mb-1"><?= translate_or('pgj_fp_pot_alpa', 'Potongan / hari alpa') ?></label>
            <input type="text" inputmode="numeric" name="potongan_per_hari_alpa" class="form-control form-control-sm inp-rp" value="<?= $angka($a->potongan_per_hari_alpa); ?>" placeholder="0"></div>
          <div class="col-4"><label class="form-label small text-muted mb-1"><?= translate_or('pgj_fp_lembur_jam', 'Upah lembur / jam') ?></label>
            <input type="text" inputmode="numeric" name="lembur_per_jam" class="form-control form-control-sm inp-rp" value="<?= $angka($a->lembur_per_jam); ?>" placeholder="0"></div>
          <div class="col-12">
            <label class="small"><input type="checkbox" class="form-check-input" name="lembur_wajib_setuju" value="1" <?= (int) $a->lembur_wajib_setuju ? 'checked' : ''; ?>>
              <b><?= translate_or('pgj_fp_wajib_setuju', 'Lembur harus disetujui') ?></b>
              <span class="text-muted">— <?= translate_or('pgj_fp_ket_wajib', 'hanya jam yang disetujui yang dibayar, walau scan pulang telat') ?></span></label>
          </div>
          <div class="col-6"><label class="form-label small text-muted mb-1"><?= translate_or('pgj_fp_maks_jam', 'Maks. lembur / hari (jam, 0 = bebas)') ?></label>
            <input type="number" min="0" max="24" name="lembur_maks_jam" class="form-control form-control-sm" value="<?= (int) $a->lembur_maks_jam; ?>"></div>
          <div class="col-6"><label class="form-label small text-muted mb-1"><?= translate_or('pgj_fp_peringatan', 'Tandai jika lembur ≥ ... hari / bulan') ?></label>
            <input type="number" min="0" name="peringatan_hari_lembur" class="form-control form-control-sm" value="<?= (int) $a->peringatan_hari_lembur; ?>"></div>
          <div class="col-12 small">
            <span class="text-muted me-2"><?= translate_or('pgj_fp_hari_libur_umum', 'Hari libur umum:') ?></span>
            <?php foreach ($hari as $no => $nm): ?>
              <label class="me-2"><input type="checkbox" class="form-check-input" name="hari_libur[]" value="<?= $no; ?>" <?= in_array((string) $no, $libur, true) ? 'checked' : ''; ?>> <?= $nm; ?></label>
            <?php endforeach; ?>
          </div>
          <div class="col-12 d-flex align-items-center gap-2">
            <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-save me-1"></i><?= translate_or('pgj_simpan', 'Simpan aturan') ?></button>
            <span class="text-muted small"><?= translate_or('pgj_fp_ket_libur_khusus', 'Isi 0 kalau tidak ada potongan / lembur. Libur yang beda per karyawan diatur di Data Karyawan.') ?></span>
          </div>
        <?= form_close(); ?>
      </div>
    </div>
  </div>

  <!-- ====== Pilih bulan ====== -->
  <div class="d-flex align-items-end gap-2 flex-wrap mb-3">
    <form method="get" class="d-flex align-items-end gap-2">
      <div>
        <label class="form-label small text-muted mb-1"><?= translate_or('pgj_bulan', 'Bulan') ?></label>
        <input type="month" name="periode" value="<?= html_escape($periode); ?>" class="form-control form-control-sm" onchange="this.form.submit()">
      </div>
    </form>
    <?php foreach (array_slice($bulan, 0, 8) as $b): ?>
      <a href="<?= site_url('penggajian/absensi?periode=' . $b->periode); ?>" class="btn btn-sm <?= $b->periode === $periode ? 'btn-dark' : 'btn-outline-secondary'; ?>">
        <?= html_escape(Penggajian::nama_periode($b->periode)); ?> <span class="opacity-75">(<?= (int) $b->jml; ?>)</span>
      </a>
    <?php endforeach; ?>
  </div>

  <?php if (!$ada_data): ?>
    <div class="alert alert-secondary small"><i class="bi bi-inbox me-1"></i><?= translate_or('pgj_fp_kosong', 'Belum ada data finger untuk bulan ini. Penggajian bulan ini tidak memakai absensi (tanpa lembur & potongan absensi).') ?></div>
  <?php else: ?>

    <!-- ====== PIN belum dikaitkan ====== -->
    <?php if ($pin_belum): ?>
      <div class="card-box mb-3 border-warning">
        <h6 class="fw-bold mb-1 text-warning"><i class="bi bi-exclamation-triangle me-1"></i><?= translate_or('pgj_fp_pin_belum', 'PIN di mesin yang belum dikaitkan ke karyawan') ?></h6>
        <div class="text-muted small mb-2"><?= translate_or('pgj_fp_ket_pin_belum', 'Absensi PIN ini belum dihitung ke gaji siapa pun. Pilih karyawannya lalu simpan.') ?></div>
        <?= form_open('penggajian/kaitkan_pin'); ?>
          <input type="hidden" name="periode" value="<?= html_escape($periode); ?>">
          <div class="table-responsive"><table class="table table-sm mb-2 align-middle">
            <tr><th>PIN</th><th><?= translate_or('pgj_fp_nama_mesin', 'Nama di mesin') ?></th><th class="text-center"><?= translate_or('pgj_fp_scan', 'Scan') ?></th><th><?= translate_or('pgj_fp_karyawan', 'Karyawan') ?></th></tr>
            <?php foreach ($pin_belum as $pb): ?>
              <tr><td class="fw-semibold"><?= html_escape($pb->pin); ?></td><td><?= html_escape((string) $pb->nama_fp); ?></td><td class="text-center"><?= (int) $pb->jml; ?></td>
                <td><select name="karyawan_pin[<?= html_escape($pb->pin); ?>]" class="form-select form-select-sm" style="min-width:200px">
                  <option value="0">—</option>
                  <?php foreach ($karyawan as $k): if ((string) $k->pin_fp !== '') { continue; } ?>
                    <option value="<?= (int) $k->id; ?>"><?= html_escape($k->nama_akun ?: $k->nama); ?><?= $k->jabatan ? ' · ' . html_escape($k->jabatan) : ''; ?></option>
                  <?php endforeach; ?>
                </select></td></tr>
            <?php endforeach; ?>
          </table></div>
          <button type="submit" class="btn btn-sm btn-warning"><i class="bi bi-link-45deg me-1"></i><?= translate_or('pgj_fp_kaitkan', 'Kaitkan PIN') ?></button>
        <?= form_close(); ?>
      </div>
    <?php endif; ?>

    <!-- ====== Rekap per karyawan ====== -->
    <div class="small text-muted mb-2">
      <?= translate_or('pgj_fp_hari_kerja_umum', 'Hari kerja (libur umum)') ?>: <b class="text-dark"><?= (int) $hari_kerja; ?></b>
      <?php if ($data_sampai): ?>(<?= translate_or('pgj_fp_sd_data', 'dihitung s/d data finger terakhir') ?> <?= date('d/m/Y', strtotime($data_sampai)); ?>)<?php endif; ?>
      · <?= translate_or('pgj_fp_ket_rumus', 'scan pertama = masuk, scan terakhir = pulang') ?>
    </div>
    <div class="table-wrap mb-3">
      <div class="table-responsive">
        <table class="table mb-0 align-middle">
          <thead><tr>
            <th>PIN</th><th><?= translate_or('pgj_nama', 'Nama') ?></th>
            <th class="text-center"><?= translate_or('pgj_fp_hadir', 'Hadir') ?></th>
            <th class="text-center"><?= translate_or('pgj_fp_alpa', 'Alpa') ?></th>
            <th class="text-end"><?= translate_or('pgj_fp_telat', 'Telat') ?></th>
            <th class="text-end"><?= translate_or('pgj_fp_lembur', 'Lembur') ?></th>
            <th class="text-end"><?= translate_or('pgj_fp_upah_lembur', 'Upah lembur') ?></th>
            <th class="text-end"><?= translate_or('pgj_fp_pot_absen', 'Potongan absensi') ?></th>
            <th class="text-center"></th>
          </tr></thead>
          <tbody>
            <?php if (!$baris): ?>
              <tr class="empty"><td colspan="9"><?= translate_or('pgj_fp_belum_ada_pin', 'Belum ada karyawan digaji yang PIN finger-nya diisi. Isi kolom PIN di Data Karyawan, atau kaitkan PIN di atas.') ?></td></tr>
            <?php else: foreach ($baris as $b): $k = $b['k']; $x = $b['a']; ?>
              <tr class="<?= $pin_detail === (string) $k->pin_fp ? 'table-active' : ''; ?>">
                <td class="fw-semibold"><?= html_escape($k->pin_fp); ?></td>
                <td><?= html_escape($k->nama_akun ?: $k->nama); ?>
                  <?php if ($k->hari_libur !== null): ?><div class="text-muted" style="font-size:.72rem"><i class="bi bi-calendar-x me-1"></i><?= translate_or('pgj_fp_libur', 'Libur') ?>: <?= html_escape($teks_libur($k->hari_libur)); ?></div><?php endif; ?>
                  <?php if ($x['scan_1x']): ?><div class="text-warning" style="font-size:.72rem"><i class="bi bi-exclamation-circle me-1"></i><?= (int) $x['scan_1x']; ?> <?= translate_or('pgj_fp_hari_scan1', 'hari hanya scan 1x') ?></div><?php endif; ?>
                </td>
                <td class="text-center"><?= (int) $x['hadir']; ?></td>
                <td class="text-center <?= $x['alpa'] ? 'text-danger fw-semibold' : ''; ?>"><?= (int) $x['alpa']; ?>
                  <div class="text-muted fw-normal" style="font-size:.72rem"><?= translate_or('pgj_fp_dari', 'dari') ?> <?= (int) $x['hari_kerja']; ?></div></td>
                <td class="text-end <?= $x['telat_menit'] ? 'text-danger' : ''; ?>"><?= (int) $x['telat_menit']; ?> <?= translate_or('pgj_fp_mnt', 'mnt') ?></td>
                <td class="text-end">
                  <?= (int) $x['lembur_jam']; ?> <?= translate_or('pgj_fp_jam', 'jam') ?>
                  <?php if ((int) $x['lembur_finger'] !== (int) $x['lembur_jam']): ?><div class="text-muted" style="font-size:.72rem"><?= translate_or('pgj_fp_menurut_finger', 'menurut finger') ?> <?= (int) $x['lembur_finger']; ?> <?= translate_or('pgj_fp_jam', 'jam') ?></div><?php endif; ?>
                  <?php if ((int) $x['belum'] > 0): ?><a href="<?= site_url('penggajian/absensi' . $q . '&pin=' . urlencode($k->pin_fp)); ?>#harian" class="badge bg-warning text-dark text-decoration-none"><?= (int) $x['belum']; ?> <?= translate_or('pgj_fp_belum_diputuskan', 'hari belum diputuskan') ?></a><?php endif; ?>
                  <?php if ((int) $a->peringatan_hari_lembur > 0 && (int) $x['hari_lembur'] >= (int) $a->peringatan_hari_lembur): ?><div class="text-danger" style="font-size:.72rem"><i class="bi bi-exclamation-triangle me-1"></i><?= translate_or('pgj_fp_sering_lembur', 'lembur') ?> <?= (int) $x['hari_lembur']; ?> <?= translate_or('pgj_fp_hari', 'hari') ?></div><?php endif; ?>
                </td>
                <td class="text-end text-success"><?= $rp($x['upah_lembur']); ?></td>
                <td class="text-end text-danger"><?= $x['potongan_absen'] > 0 ? '- ' . $rp($x['potongan_absen']) : $rp(0); ?></td>
                <td class="text-center"><a href="<?= site_url('penggajian/absensi' . $q . '&pin=' . urlencode($k->pin_fp)); ?>#harian" class="btn btn-sm btn-outline-secondary" title="<?= translate_or('kms_lihat_rincian', 'Lihat rincian') ?>"><i class="bi bi-calendar3"></i></a></td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
          <?php if ($baris): ?>
            <tfoot><tr><td colspan="6"><?= translate_or('kms_total', 'Total') ?></td>
              <td class="text-end text-success"><?= $rp($tot['upah_lembur']); ?></td>
              <td class="text-end text-danger"><?= $rp($tot['potongan_absen']); ?></td><td></td></tr></tfoot>
          <?php endif; ?>
        </table>
      </div>
    </div>

    <!-- ====== Rincian harian ====== -->
    <?php if ($pin_detail !== ''): ?>
      <div class="card-box mb-3" id="harian">
        <h6 class="fw-bold mb-2"><i class="bi bi-calendar3 me-1"></i><?= translate_or('pgj_fp_rincian', 'Rincian harian') ?>:
          PIN <?= html_escape($pin_detail); ?><?= isset($nama_pin[$pin_detail]) ? ' · ' . html_escape($nama_pin[$pin_detail]) : ''; ?></h6>
        <?php $wajib = (int) $a->lembur_wajib_setuju === 1; ?>
        <?php if ($wajib): ?>
          <div class="text-muted small mb-2"><?= translate_or('pgj_fp_ket_setuju', 'Isi jam lembur yang disetujui (0 = tidak disetujui, kosong = belum diputuskan) dan keterangan pekerjaannya. Upah lembur hanya dihitung dari jam yang disetujui.') ?></div>
          <?= form_open('penggajian/simpan_lembur'); ?>
          <input type="hidden" name="periode" value="<?= html_escape($periode); ?>">
          <input type="hidden" name="pin" value="<?= html_escape($pin_detail); ?>">
        <?php endif; ?>
        <div class="table-responsive"><table class="table table-sm mb-0 align-middle">
          <tr><th><?= translate_or('pgj_fp_tanggal', 'Tanggal') ?></th><th><?= translate_or('pgj_fp_masuk', 'Masuk') ?></th><th><?= translate_or('pgj_fp_pulang', 'Pulang') ?></th><th class="text-center"><?= translate_or('pgj_fp_scan', 'Scan') ?></th><th class="text-end"><?= translate_or('pgj_fp_telat', 'Telat') ?></th><th class="text-end"><?= translate_or('pgj_fp_lembur', 'Lembur') ?></th><?php if ($wajib): ?><th style="width:110px"><?= translate_or('pgj_fp_jam_setuju', 'Disetujui (jam)') ?></th><th><?= translate_or('pgj_fp_keterangan', 'Keterangan kerja') ?></th><?php endif; ?></tr>
          <?php foreach ($harian as $h): $w = date('w', strtotime($h->tanggal)); ?>
            <tr class="<?= in_array((string) $w, $libur_pin, true) ? 'table-light' : ''; ?>">
              <td><?= $hari[$w] . ', ' . date('d/m/Y', strtotime($h->tanggal)); ?></td>
              <?php $tdk = '<span class="text-warning">' . translate_or('pgj_fp_tidak_scan', 'tidak scan') . '</span>'; ?>
              <td class="<?= $h->telat ? 'text-danger' : ''; ?>"><?= $h->hanya_pulang ? $tdk : substr($h->masuk, 0, 5); ?></td>
              <td><?= ((int) $h->n >= 2 || $h->hanya_pulang) ? substr($h->pulang, 0, 5) : $tdk; ?></td>
              <td class="text-center"><?= (int) $h->n; ?></td>
              <td class="text-end"><?= $h->telat ? (int) $h->telat . ' ' . translate_or('pgj_fp_mnt', 'mnt') : '-'; ?></td>
              <td class="text-end"><?= $h->lembur ? (int) $h->lembur . ' ' . translate_or('pgj_fp_jam', 'jam') : '-'; ?></td>
              <?php if ($wajib): $sj = isset($setuju[$pin_detail . '|' . $h->tanggal]) ? $setuju[$pin_detail . '|' . $h->tanggal] : null; ?>
                <?php if ($h->lembur > 0 || $sj): ?>
                  <td><input type="number" min="0" max="24" name="jam[<?= $h->tanggal; ?>]" class="form-control form-control-sm jam-setuju" data-finger="<?= (int) $h->lembur; ?>" value="<?= $sj ? (int) $sj->jam_setuju : ''; ?>" placeholder="?"></td>
                  <td><input type="text" maxlength="255" name="ket[<?= $h->tanggal; ?>]" class="form-control form-control-sm" style="min-width:180px" value="<?= html_escape($sj ? (string) $sj->keterangan : ''); ?>" placeholder="<?= translate_or('pgj_fp_contoh_ket', 'mis. kejar order pintu PT Maju') ?>"></td>
                <?php else: ?><td></td><td></td><?php endif; ?>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
          <?php if (!$harian): ?><tr><td colspan="8" class="text-muted"><?= translate_or('pgj_fp_tidak_ada_scan', 'Tidak ada scan di bulan ini.') ?></td></tr><?php endif; ?>
        </table></div>
        <?php if ($wajib): ?>
          <div class="d-flex gap-2 mt-3">
            <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check2-square me-1"></i><?= translate_or('pgj_fp_simpan_setuju', 'Simpan persetujuan') ?></button>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.querySelectorAll('.jam-setuju').forEach(function (i) { if (i.value === '') { i.value = i.dataset.finger; } });"><?= translate_or('pgj_fp_setujui_semua', 'Setujui yang kosong sesuai finger') ?></button>
          </div>
          <?= form_close(); ?>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?= form_open('penggajian/hapus_absensi', array('onsubmit' => "return confirm('" . js_esc(translate_or('pgj_fp_yakin_hapus', 'Hapus semua data scan bulan ini? Bisa diimport lagi dari file.')) . "')")); ?>
      <input type="hidden" name="periode" value="<?= html_escape($periode); ?>">
      <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i><?= translate_or('pgj_fp_hapus_bulan', 'Hapus data scan bulan ini') ?></button>
    <?= form_close(); ?>
  <?php endif; ?>
</div>
