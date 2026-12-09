<?php defined('BASEPATH') or exit('No direct script access allowed');

$rp = function ($n) {
    return 'Rp ' . number_format((float) $n, 0, ',', '.');
};
$angka = function ($n) {
    return number_format((float) $n, 0, ',', '.');
};
$pct = function ($n) {
    return rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',') . '%';
};
$nama_role = array(
    'super_admin' => 'Super Admin', 'atasan' => 'Atasan', 'finance' => 'Finance',
    'staff_purchasing' => 'Purchasing', 'staff_gudang' => 'Gudang', 'sales' => 'Sales', 'hrd' => 'HRD',
);
$draft   = $p->status === 'draft';
$edit    = $draft && $boleh_ubah;
$dari    = $p->periode . '-01';
$sampai  = date('Y-m-t', strtotime($dari));

$tot = array('gaji_pokok' => 0, 'tunjangan' => 0, 'komisi' => 0, 'upah_lembur' => 0, 'potongan_absen' => 0, 'bonus' => 0, 'potongan' => 0, 'total' => 0, 'penjualan' => 0);
$pakai_fp = false;
foreach ($detail as $d) {
    if ((int) $d->hadir > 0 || (float) $d->upah_lembur != 0 || (float) $d->potongan_absen != 0) {
        $pakai_fp = true;
    }
}
foreach ($detail as $d) {
    foreach ($tot as $k => $v) {
        $tot[$k] += (float) $d->$k;
    }
}
?>
<div class="kms-page container-fluid py-3">
  <?php $this->load->view('penggajian/_umum'); ?>

  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <a href="<?= site_url('penggajian'); ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i><?= translate_or('pgj_kembali', 'Kembali ke daftar') ?></a>
    <div class="d-flex flex-wrap gap-2">
      <?php if ($edit): ?>
        <?= form_open('penggajian/hitung_ulang/' . (int) $p->id, array('class' => 'd-inline')); ?>
          <button type="submit" class="btn btn-sm btn-outline-primary" title="<?= translate_or('pgj_ket_hitung_ulang', 'Ambil lagi gaji dari Data Karyawan & komisi sales terbaru (termasuk karyawan baru). Bonus, potongan & catatan tidak berubah.') ?>">
            <i class="bi bi-arrow-repeat me-1"></i><?= translate_or('pgj_hitung_ulang', 'Hitung ulang gaji & komisi') ?>
          </button>
        <?= form_close(); ?>
        <?= form_open('penggajian/finalkan/' . (int) $p->id, array('class' => 'd-inline', 'onsubmit' => "return confirm('" . js_esc(translate_or('pgj_yakin_final', 'Finalkan penggajian? Angka akan dikunci. Simpan dulu perubahan bonus / potongan.')) . "')")); ?>
          <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-lock me-1"></i><?= translate_or('pgj_finalkan', 'Finalkan') ?></button>
        <?= form_close(); ?>
        <?= form_open('penggajian/hapus/' . (int) $p->id, array('class' => 'd-inline', 'onsubmit' => "return confirm('" . js_esc(translate_or('pgj_yakin_hapus', 'Hapus penggajian bulan ini?')) . "')")); ?>
          <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
        <?= form_close(); ?>
      <?php elseif (!$draft && $this->session->userdata('role') === 'super_admin'): ?>
        <?= form_open('penggajian/buka/' . (int) $p->id, array('class' => 'd-inline', 'onsubmit' => "return confirm('" . js_esc(translate_or('pgj_yakin_buka', 'Buka kembali penggajian ini supaya bisa diubah?')) . "')")); ?>
          <button type="submit" class="btn btn-sm btn-outline-warning"><i class="bi bi-unlock me-1"></i><?= translate_or('pgj_buka_kembali', 'Buka kembali') ?></button>
        <?= form_close(); ?>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($draft): ?>
    <div class="alert alert-secondary py-2 small">
      <i class="bi bi-pencil-square me-1"></i>
      <?= translate_or('pgj_ket_draft', 'Masih draft: komisi sales mengikuti penjualan terbaru setiap kali "Hitung ulang" ditekan. Setelah final, angka dikunci.') ?>
    </div>
  <?php else: ?>
    <div class="alert alert-success py-2 small">
      <i class="bi bi-lock-fill me-1"></i><?= translate_or('pgj_ket_final', 'Final — angka sudah dikunci.') ?>
      <?php if ($p->final_at): ?>(<?= date('d/m/Y H:i', strtotime($p->final_at)); ?>)<?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if ($draft && !$pakai_fp && $boleh_ubah): ?>
    <div class="alert alert-light border py-2 small">
      <i class="bi bi-fingerprint me-1"></i><?= translate_or('pgj_fp_ket_detail', 'Absensi finger belum ikut di penggajian ini.') ?>
      <a href="<?= site_url('penggajian/absensi?periode=' . $p->periode); ?>"><?= translate_or('pgj_fp_import_dulu', 'Import data finger bulan ini') ?></a>,
      <?= translate_or('pgj_fp_lalu_hitung', 'lalu tekan "Hitung ulang".') ?>
    </div>
  <?php elseif ($pakai_fp): ?>
    <div class="mb-2 small"><a href="<?= site_url('penggajian/absensi?periode=' . $p->periode); ?>"><i class="bi bi-fingerprint me-1"></i><?= translate_or('pgj_fp_lihat_absensi', 'Lihat absensi finger bulan ini') ?></a></div>
  <?php endif; ?>

  <!-- Ringkasan -->
  <div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><div class="kpi-card"><div class="kpi-icon bg-a"><i class="bi bi-people"></i></div>
      <div><div class="fw-bold fs-5"><?= count($detail); ?></div><div class="text-muted small"><?= translate_or('pgj_karyawan', 'Karyawan') ?></div></div></div></div>
    <div class="col-6 col-lg-3"><div class="kpi-card"><div class="kpi-icon bg-b"><i class="bi bi-briefcase"></i></div>
      <div><div class="fw-bold fs-5"><?= $rp($tot['gaji_pokok'] + $tot['tunjangan']); ?></div><div class="text-muted small"><?= translate_or('pgj_gaji_tunjangan', 'Gaji + tunjangan') ?></div></div></div></div>
    <div class="col-6 col-lg-3"><div class="kpi-card"><div class="kpi-icon bg-d"><i class="bi bi-graph-up-arrow"></i></div>
      <div><div class="fw-bold fs-5 text-success"><?= $rp($tot['komisi']); ?></div><div class="text-muted small"><?= translate_or('pgj_komisi_sales', 'Komisi sales') ?></div>
      <div class="text-muted small"><?= translate_or('pgj_dari_penjualan', 'dari penjualan') ?> <?= $rp($tot['penjualan']); ?></div></div></div></div>
    <div class="col-6 col-lg-3"><div class="kpi-card"><div class="kpi-icon bg-c"><i class="bi bi-wallet2"></i></div>
      <div><div class="fw-bold fs-5" id="pgjGrand"><?= $rp($tot['total']); ?></div><div class="text-muted small"><?= translate_or('pgj_total_dibayar', 'Total dibayar') ?></div></div></div></div>
  </div>

  <?php if ($edit): ?><?= form_open('penggajian/simpan/' . (int) $p->id); ?><?php endif; ?>
  <div class="table-wrap mb-3">
    <div class="table-responsive">
      <table class="table mb-0 align-middle">
        <thead><tr>
          <th><?= translate_or('pgj_nama', 'Nama') ?></th>
          <th class="text-end"><?= translate_or('pgj_gaji_pokok', 'Gaji pokok') ?></th>
          <th class="text-end"><?= translate_or('pgj_tunjangan', 'Tunjangan') ?></th>
          <th class="text-end"><?= translate_or('pgj_komisi', 'Komisi') ?></th>
          <th class="text-end"><?= translate_or('pgj_fp_absensi_kolom', 'Absensi finger') ?></th>
          <th class="text-end"><?= translate_or('pgj_bonus', 'Bonus') ?></th>
          <th class="text-end"><?= translate_or('pgj_potongan', 'Potongan') ?></th>
          <th><?= translate_or('pgj_catatan', 'Catatan') ?></th>
          <th class="text-end"><?= translate_or('pgj_total_diterima', 'Diterima') ?></th>
          <th class="text-center"><?= translate_or('pgj_slip', 'Slip') ?></th>
        </tr></thead>
        <tbody>
          <?php if (!$detail): ?>
            <tr class="empty"><td colspan="10"><?= translate_or('pgj_belum_ada_karyawan', 'Belum ada karyawan yang ikut digaji. Tambahkan dulu di menu Data Karyawan.') ?></td></tr>
          <?php else: foreach ($detail as $d): $id = (int) $d->id; ?>
            <tr class="pgj-baris" data-tetap="<?= (float) $d->gaji_pokok + (float) $d->tunjangan + (float) $d->komisi + (float) $d->upah_lembur - (float) $d->potongan_absen; ?>">
              <td>
                <div class="fw-semibold"><?= html_escape($d->nama); ?></div>
                <span class="text-muted small"><?= html_escape($d->jabatan ?: (isset($nama_role[(string) $d->role]) ? $nama_role[(string) $d->role] : translate_or('pgj_karyawan_1', 'Karyawan'))); ?></span>
                <?php if ($d->no_rekening ?? ''): ?><div class="text-muted" style="font-size:.72rem"><i class="bi bi-bank me-1"></i><?= html_escape($d->no_rekening); ?></div><?php endif; ?>
              </td>
              <td class="text-end"><?= $angka($d->gaji_pokok); ?></td>
              <td class="text-end"><?= $angka($d->tunjangan); ?></td>
              <td class="text-end">
                <?php if ($d->role === 'sales' && $d->id_user): ?>
                  <a href="<?= site_url('komisi') . '?' . http_build_query(array('sales' => (int) $d->id_user, 'dari' => $dari, 'sampai' => $sampai)); ?>" class="text-success fw-semibold text-decoration-none" title="<?= translate_or('kms_lihat_rincian', 'Lihat rincian') ?>">
                    + <?= $angka($d->komisi); ?>
                  </a>
                  <div class="text-muted" style="font-size:.72rem"><?= $pct($d->persen_komisi); ?> × <?= $angka($d->penjualan); ?></div>
                <?php else: ?>
                  <span class="text-muted">-</span>
                <?php endif; ?>
              </td>
              <?php
                // tarif harian: gaji pokok / hari kerja sebulan (libur karyawan), per jam = per hari / jam kerja
                $kar      = !empty($d->id_karyawan) ? $this->Penggajian_model->get_karyawan_by_id((int) $d->id_karyawan) : null;
                $hk       = $this->Penggajian_model->hari_kerja_penuh($p->periode, $kar ? $kar->hari_libur : null);
                $per_hari = $hk > 0 ? (float) $d->gaji_pokok / $hk : 0;
                $aturan_a = $this->Absensi_fp_model->aturan();
                $jam_krj  = (strtotime((string) $aturan_a->jam_pulang) - strtotime((string) $aturan_a->jam_masuk)) / 3600;
                $per_jam  = ($per_hari > 0 && $jam_krj > 0) ? $per_hari / $jam_krj : 0;
              ?>
              <td class="text-end">
                <?php if ($per_hari > 0): ?>
                  <div class="text-muted" style="font-size:.72rem;white-space:nowrap">
                    <?= $rp($per_hari); ?> / <?= translate_or('pgj_hari', 'hari') ?> × <?= (int) $hk; ?> <?= translate_or('pgj_fp_hari', 'hari') ?>
                    <?php if ($per_jam > 0): ?><br><?= $rp($per_jam); ?> / <?= translate_or('pgj_fp_jam', 'jam') ?><?php endif; ?>
                  </div>
                <?php endif; ?>
                <?php if ((int) $d->hadir > 0 || (int) $d->alpa > 0): ?>
                  <?php if ((float) $d->upah_lembur > 0): ?><div class="text-success fw-semibold">+ <?= $angka($d->upah_lembur); ?></div><?php endif; ?>
                  <?php if ((float) $d->potongan_absen > 0): ?><div class="text-danger fw-semibold">- <?= $angka($d->potongan_absen); ?></div><?php endif; ?>
                  <div class="text-muted" style="font-size:.72rem;white-space:nowrap">
                    <?= (int) $d->hadir; ?> <?= translate_or('pgj_fp_hadir_kecil', 'hadir') ?><?= (int) $d->alpa ? ', ' . (int) $d->alpa . ' ' . translate_or('pgj_fp_alpa_kecil', 'alpa') : ''; ?>
                    <?= (int) $d->telat_menit ? '<br>' . translate_or('pgj_fp_telat_kecil', 'telat') . ' ' . (int) $d->telat_menit . ' ' . translate_or('pgj_fp_mnt', 'mnt') : ''; ?>
                    <?= (isset($d->pulang_cepat_menit) ? (int) $d->pulang_cepat_menit : 0) ? '<br>' . translate_or('pgj_fp_pulcep_kecil', 'pulang cepat') . ' ' . (isset($d->pulang_cepat_menit) ? (int) $d->pulang_cepat_menit : 0) . ' ' . translate_or('pgj_fp_mnt', 'mnt') : ''; ?>
                    <?= (int) $d->lembur_jam ? '<br>' . translate_or('pgj_fp_lembur_kecil', 'lembur') . ' ' . (int) $d->lembur_jam . ' ' . translate_or('pgj_fp_jam', 'jam') : ''; ?>
                  </div>
                <?php elseif ($per_hari <= 0): ?>
                  <span class="text-muted">-</span>
                <?php endif; ?>
              </td>
              <?php if ($edit): ?>
                <td><input type="text" inputmode="numeric" name="bonus[<?= $id; ?>]" class="form-control form-control-sm inp-rp pgj-bonus" value="<?= $angka($d->bonus); ?>"></td>
                <td><input type="text" inputmode="numeric" name="potongan[<?= $id; ?>]" class="form-control form-control-sm inp-rp pgj-potongan" value="<?= $angka($d->potongan); ?>"></td>
                <td><input type="text" name="catatan[<?= $id; ?>]" class="form-control form-control-sm" maxlength="255" value="<?= html_escape((string) $d->catatan); ?>" style="min-width:140px"></td>
              <?php else: ?>
                <td class="text-end"><?= $angka($d->bonus); ?></td>
                <td class="text-end text-danger"><?= (float) $d->potongan > 0 ? '- ' . $angka($d->potongan) : '0'; ?></td>
                <td class="small"><?= html_escape((string) $d->catatan); ?></td>
              <?php endif; ?>
              <td class="text-end total-cell pgj-total"><?= $rp($d->total); ?></td>
              <td class="text-center">
                <a href="<?= site_url('penggajian/slip/' . $id); ?>" target="_blank" class="btn btn-sm btn-outline-secondary" title="<?= translate_or('pgj_cetak_slip', 'Cetak slip gaji') ?>"><i class="bi bi-printer"></i></a>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
        <?php if ($detail): ?>
          <tfoot><tr>
            <td><?= translate_or('kms_total', 'Total') ?></td>
            <td class="text-end"><?= $angka($tot['gaji_pokok']); ?></td>
            <td class="text-end"><?= $angka($tot['tunjangan']); ?></td>
            <td class="text-end text-success"><?= $angka($tot['komisi']); ?></td>
            <td class="text-end small"><span class="text-success">+ <?= $angka($tot['upah_lembur']); ?></span><br><span class="text-danger">- <?= $angka($tot['potongan_absen']); ?></span></td>
            <td class="text-end"><?= $angka($tot['bonus']); ?></td>
            <td class="text-end text-danger"><?= $angka($tot['potongan']); ?></td>
            <td></td>
            <td class="text-end" id="pgjGrandFoot"><?= $rp($tot['total']); ?></td>
            <td></td>
          </tr></tfoot>
        <?php endif; ?>
      </table>
    </div>
  </div>
  <?php if ($edit && $detail): ?>
    <button type="submit" class="btn btn-success"><i class="bi bi-save me-1"></i><?= translate_or('pgj_simpan_perubahan', 'Simpan bonus / potongan') ?></button>
  <?php endif; ?>
  <?php if ($edit): ?><?= form_close(); ?><?php endif; ?>
</div>

<?php if ($edit): ?>
<script>
// Total per baris & total keseluruhan ikut berubah saat bonus / potongan diketik (belum tersimpan)
window.pgjHitung = function () {
  var angka = function (v) { return Number(String(v || '').replace(/[^\d]/g, '')) || 0; };
  var rp = function (n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); };
  var grand = 0;
  document.querySelectorAll('.pgj-baris').forEach(function (tr) {
    var t = Number(tr.dataset.tetap) + angka(tr.querySelector('.pgj-bonus').value) - angka(tr.querySelector('.pgj-potongan').value);
    tr.querySelector('.pgj-total').textContent = rp(t);
    grand += t;
  });
  ['pgjGrand', 'pgjGrandFoot'].forEach(function (id) { var el = document.getElementById(id); if (el) { el.textContent = rp(grand); } });
};
</script>
<?php endif; ?>