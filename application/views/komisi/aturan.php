<?php defined('BASEPATH') or exit('No direct script access allowed');

$rp = function ($n) {
    return 'Rp ' . number_format((float) $n, 0, ',', '.');
};
$pct = function ($n) {
    return rtrim(rtrim(number_format((float) $n, 3, ',', '.'), '0'), ',') . '%';
};
// Kelompokkan: aturan umum (id_sales NULL) lalu per sales
$grup = array();
foreach ($aturan as $a) {
    $k = $a->id_sales === null ? 0 : (int) $a->id_sales;
    if (!isset($grup[$k])) {
        $grup[$k] = array('nama' => $k === 0 ? translate_or('kms_semua_sales', 'Aturan umum (semua sales)') : $a->nama_sales, 'baris' => array());
    }
    $grup[$k]['baris'][] = $a;
}
if (!isset($grup[0])) {
    $grup = array(0 => array('nama' => translate_or('kms_semua_sales', 'Aturan umum (semua sales)'), 'baris' => array())) + $grup;
}
?>
<?php $this->load->view('komisi/_style'); ?>

<div class="kms-page container-fluid py-3">
  <?php $this->load->view('komisi/_flash'); ?>

  <div class="mb-2">
    <a href="<?= site_url('komisi/rekap'); ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i><?= translate_or('kms_kembali_rekap', 'Kembali ke rekap semua sales') ?></a>
  </div>

  <div class="row g-3">
    <div class="col-lg-5">
      <!-- Dasar perhitungan -->
      <div class="card-box mb-3">
        <h6 class="fw-bold mb-2"><i class="bi bi-sliders me-1"></i><?= translate_or('kms_dasar_hitung', 'Dasar komisi') ?></h6>
        <?= form_open('komisi/simpan_dasar'); ?>
          <div class="form-check mb-2">
            <input class="form-check-input" type="radio" name="dasar_komisi" id="dsr1" value="dibayar" <?= $dasar === 'dibayar' ? 'checked' : ''; ?>>
            <label class="form-check-label" for="dsr1">
              <b><?= translate_or('kms_opsi_dibayar', 'Dari uang yang sudah dibayar') ?></b>
              <div class="text-muted small"><?= translate_or('kms_opsi_dibayar_ket_dpp', 'Komisi baru dihitung saat customer membayar (DP / pelunasan), hanya bagian penjualannya (tanpa PPN). Lebih aman dari piutang macet.') ?></div>
            </label>
          </div>
          <div class="form-check mb-2">
            <input class="form-check-input" type="radio" name="dasar_komisi" id="dsr2" value="omzet" <?= $dasar === 'omzet' ? 'checked' : ''; ?>>
            <label class="form-check-label" for="dsr2">
              <b><?= translate_or('kms_opsi_omzet_dpp', 'Dari nilai penjualan SO (tanpa PPN)') ?></b>
              <div class="text-muted small"><?= translate_or('kms_opsi_omzet_ket_dpp', 'Komisi dihitung dari nilai penjualan SO yang dibuat (tanpa PPN), walaupun belum dibayar.') ?></div>
            </label>
          </div>
          <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-save me-1"></i><?= translate_or('kms_simpan', 'Simpan') ?></button>
        <?= form_close(); ?>
      </div>

      <!-- Tambah tingkat -->
      <div class="card-box">
        <h6 class="fw-bold mb-2"><i class="bi bi-plus-circle me-1"></i><?= translate_or('kms_tambah_tingkat', 'Tambah tingkat komisi') ?></h6>
        <?= form_open('komisi/simpan_aturan'); ?>
          <div class="mb-2">
            <label class="form-label small text-muted mb-1"><?= translate_or('kms_berlaku_untuk', 'Berlaku untuk') ?></label>
            <select name="id_sales" class="form-select">
              <option value="0"><?= translate_or('kms_semua_sales', 'Aturan umum (semua sales)') ?></option>
              <?php foreach ($sales_list as $s): ?>
                <option value="<?= (int) $s->id; ?>"><?= translate_or('kms_khusus', 'Khusus') ?>: <?= html_escape($s->nama); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="row g-2 mb-2">
            <div class="col-7">
              <label class="form-label small text-muted mb-1"><?= translate_or('kms_min_penjualan_dpp', 'Penjualan minimal / bulan (Rp, tanpa PPN)') ?></label>
              <input type="text" inputmode="numeric" name="min_penjualan" class="form-control" placeholder="0" required>
            </div>
            <div class="col-5">
              <label class="form-label small text-muted mb-1"><?= translate_or('kms_komisi_persen', 'Komisi (%)') ?></label>
              <input type="number" step="0.01" min="0" max="100" name="persen" class="form-control" placeholder="1" required>
            </div>
          </div>
          <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-plus-lg me-1"></i><?= translate('add') ?></button>
        <?= form_close(); ?>
        <div class="text-muted small mt-3">
          <i class="bi bi-lightbulb me-1"></i>
          <?= translate_or('kms_contoh_dpp', 'Penjualan = nilai barang tanpa PPN. Contoh: ≥ Rp 0 → 1%, ≥ Rp 50.000.000 → 2%, ≥ Rp 100.000.000 → 3%. Kalau penjualan bulan itu Rp 70 jt, berlaku 2% untuk seluruh dasar komisi bulan itu. Kalau tingkat terendah bukan Rp 0, sales di bawah target tidak dapat komisi. Aturan khusus menggantikan aturan umum untuk sales tersebut.') ?>
        </div>
      </div>
    </div>

    <div class="col-lg-7">
      <?php foreach ($grup as $g): ?>
        <div class="table-wrap mb-3">
          <h6><?= html_escape($g['nama']); ?></h6>
          <div class="table-responsive">
            <table class="table mb-0 align-middle">
              <thead><tr>
                <th><?= translate_or('kms_min_penjualan_tbl_dpp', 'Penjualan minimal / bulan (tanpa PPN)') ?></th>
                <th class="text-center"><?= translate_or('kms_komisi_persen', 'Komisi (%)') ?></th>
                <th class="text-center" style="width:10%"><?= translate('aksi') ?></th>
              </tr></thead>
              <tbody>
                <?php if (!$g['baris']): ?>
                  <tr class="empty"><td colspan="3"><?= translate_or('kms_belum_ada_tingkat', 'Belum ada tingkat. Tambahkan di form sebelah kiri.') ?></td></tr>
                <?php else: foreach ($g['baris'] as $a): ?>
                  <tr>
                    <td>≥ <?= $rp($a->min_penjualan); ?></td>
                    <td class="text-center fw-semibold"><?= $pct($a->persen); ?></td>
                    <td class="text-center">
                      <?= form_open('komisi/hapus_aturan/' . (int) $a->id, array('class' => 'd-inline', 'onsubmit' => "return confirm('" . js_esc(translate_or('kms_yakin_hapus', 'Hapus tingkat komisi ini?')) . "')")); ?>
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="<?= translate('hapus') ?>"><i class="bi bi-trash"></i></button>
                      <?= form_close(); ?>
                    </td>
                  </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>