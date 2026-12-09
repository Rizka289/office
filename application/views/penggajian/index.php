<?php defined('BASEPATH') or exit('No direct script access allowed');

$rp = function ($n) {
    return 'Rp ' . number_format((float) $n, 0, ',', '.');
};
$usul = date('Y-m'); // bulan yang diusulkan di form
?>
<div class="kms-page container-fluid py-3">
  <?php $this->load->view('penggajian/_umum'); ?>

  <?php if ($boleh_ubah): ?>
    <div class="card-box mb-3">
      <div class="d-flex justify-content-between align-items-end flex-wrap gap-3">
        <?= form_open('penggajian/buat', array('class' => 'd-flex align-items-end gap-2 flex-wrap')); ?>
          <div>
            <label class="form-label small text-muted mb-1"><?= translate_or('pgj_bulan_gaji', 'Bulan penggajian') ?></label>
            <input type="month" name="periode" class="form-control" value="<?= html_escape($usul); ?>" required>
          </div>
          <button type="submit" class="btn btn-success"><i class="bi bi-plus-lg me-1"></i><?= translate_or('pgj_buat', 'Buat penggajian') ?></button>
        <?= form_close(); ?>
        <div class="d-flex gap-2 flex-wrap">
          <a href="<?= site_url('penggajian/absensi'); ?>" class="btn btn-outline-secondary"><i class="bi bi-fingerprint me-1"></i><?= translate_or('pgj_fp_absensi', 'Absensi Fingerprint') ?></a>
          <a href="<?= site_url('penggajian/karyawan'); ?>" class="btn btn-outline-secondary"><i class="bi bi-person-gear me-1"></i><?= translate_or('pgj_data_karyawan', 'Data Karyawan & Gaji') ?></a>
        </div>
      </div>
      <div class="text-muted small mt-2">
        <i class="bi bi-info-circle me-1"></i>
        <?= translate_or('pgj_ket_buat', 'Semua karyawan yang dicentang "Digaji" di Data Karyawan ikut, termasuk yang tidak punya akun (tukang kebun, OB, dll). Sales mendapat tambahan komisi penjualan bulan tersebut. Import absensi finger dulu supaya lembur & potongan absensi ikut dihitung.') ?>
      </div>
    </div>
  <?php endif; ?>

  <div class="table-wrap">
    <div class="table-responsive">
      <table class="table mb-0 align-middle">
        <thead><tr>
          <th><?= translate_or('pgj_bulan', 'Bulan') ?></th>
          <th class="text-center"><?= translate_or('pgj_karyawan', 'Karyawan') ?></th>
          <th class="text-end"><?= translate_or('pgj_gaji_tunjangan', 'Gaji + tunjangan') ?></th>
          <th class="text-end"><?= translate_or('pgj_komisi_sales', 'Komisi sales') ?></th>
          <th class="text-end"><?= translate_or('pgj_bonus_lembur', 'Bonus + lembur') ?></th>
          <th class="text-end"><?= translate_or('pgj_potongan', 'Potongan') ?></th>
          <th class="text-end"><?= translate_or('pgj_total_dibayar', 'Total dibayar') ?></th>
          <th class="text-center"><?= translate('status') ?></th>
          <th class="text-center"><?= translate('aksi') ?></th>
        </tr></thead>
        <tbody>
          <?php if (!$daftar): ?>
            <tr class="empty"><td colspan="9"><i class="bi bi-inbox d-block fs-2 mb-1"></i><?= translate_or('pgj_belum_ada', 'Belum ada penggajian.') ?></td></tr>
          <?php else: foreach ($daftar as $r): ?>
            <tr>
              <td class="fw-semibold"><?= html_escape(Penggajian::nama_periode($r->periode)); ?></td>
              <td class="text-center"><?= (int) $r->jml_karyawan; ?></td>
              <td class="text-end"><?= $rp($r->total_gaji); ?></td>
              <td class="text-end text-success"><?= $rp($r->total_komisi); ?></td>
              <td class="text-end"><?= $rp($r->total_bonus); ?></td>
              <td class="text-end text-danger"><?= $rp($r->total_potongan); ?></td>
              <td class="text-end total-cell"><?= $rp($r->total_bayar); ?></td>
              <td class="text-center">
                <?php if ($r->status === 'final'): ?>
                  <span class="badge bg-success"><i class="bi bi-lock-fill me-1"></i><?= translate_or('pgj_final', 'Final') ?></span>
                <?php else: ?>
                  <span class="badge bg-secondary"><?= translate_or('pgj_draft', 'Draft') ?></span>
                <?php endif; ?>
              </td>
              <td class="text-center">
                <a href="<?= site_url('penggajian/detail/' . (int) $r->id); ?>" class="btn btn-sm btn-outline-secondary" title="<?= translate_or('kms_lihat_rincian', 'Lihat rincian') ?>"><i class="bi bi-eye"></i></a>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
