<?php defined('BASEPATH') or exit('No direct script access allowed');
$this->load->view('komisi/_style');
$this->load->view('komisi/_flash');
$rp = function ($n) { return 'Rp ' . number_format((float) $n, 0, ',', '.'); };
$num = function ($n) { return rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ','); };
?>
<div class="kms-page container-fluid py-3" style="max-width:900px">
  <a href="<?= site_url('so_retur/pilih/' . (int) $so->id); ?>" class="btn btn-sm btn-outline-secondary mb-3"><i class="bi bi-arrow-left me-1"></i><?= translate_or('kembali', 'Kembali') ?></a>
  <?= form_open('so_retur/proses/' . (int) $sj->id, array('id' => 'fRetur', 'onsubmit' => "return confirm('" . js_esc(translate_or('srt_yakin', 'Simpan retur? Tagihan SO akan dikurangi dan stok disesuaikan.')) . "')")); ?>
  <div class="card-box mb-3">
    <h6 class="fw-bold mb-1"><i class="bi bi-arrow-return-left me-1"></i><?= translate_or('srt_judul', 'Retur barang') ?> · SJ <?= html_escape($sj->no_sj); ?> · <?= html_escape($so->no_so); ?></h6>
    <div class="text-muted small mb-3"><?= translate_or('srt_ket', 'Isi qty barang yang ditolak customer. Kosongkan item yang tetap dibeli.') ?></div>
    <div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <tr><th><?= translate_or('barang', 'Barang') ?></th><th class="text-end"><?= translate_or('srt_dikirim', 'Dikirim') ?></th><th class="text-end"><?= translate_or('srt_nilai_unit', 'Nilai / unit') ?></th><th style="width:110px"><?= translate_or('srt_qty', 'Qty retur') ?></th><th style="width:110px"><?= translate_or('srt_kondisi', 'Kondisi') ?></th></tr>
      <?php foreach ($items as $it): ?>
        <tr>
          <td><?= html_escape($it->nama); ?><?= $it->sumber ? ' <span class="badge text-bg-light fw-normal">' . html_escape($it->sumber) . '</span>' : ''; ?></td>
          <td class="text-end"><?= $num($it->qty_sj); ?></td>
          <td class="text-end"><?= $rp($it->nilai_unit); ?></td>
          <td><input type="number" step="<?= $it->sumber === 'stok' ? '1' : '0.01'; ?>" min="0" max="<?= (float) $it->qty_sj; ?>" name="qty[<?= (int) $it->id_so_detail; ?>]" class="form-control form-control-sm rt-qty" data-unit="<?= (float) $it->nilai_unit; ?>" placeholder="0"></td>
          <td><select name="kondisi[<?= (int) $it->id_so_detail; ?>]" class="form-select form-select-sm"><option value="baik"><?= translate_or('srt_baik', 'Baik') ?></option><option value="rusak"><?= translate_or('srt_rusak', 'Rusak') ?></option></select></td>
        </tr>
      <?php endforeach; ?>
    </table></div>
  </div>

  <div class="card-box mb-3">
    <div class="row small mb-2">
      <div class="col-6 col-md-3"><div class="text-muted"><?= translate_or('srt_tagihan', 'Tagihan sekarang') ?></div><b><?= $rp($so->grand_total); ?></b></div>
      <div class="col-6 col-md-3"><div class="text-muted"><?= translate_or('srt_turun', 'Turun (termasuk PPN/PPh)') ?></div><b class="text-danger" id="rtTurun">- Rp 0</b></div>
      <div class="col-6 col-md-3"><div class="text-muted"><?= translate_or('srt_baru', 'Tagihan baru') ?></div><b id="rtBaru"><?= $rp($so->grand_total); ?></b></div>
      <div class="col-6 col-md-3"><div class="text-muted"><?= translate_or('srt_dibayar', 'Sudah dibayar') ?></div><b><?= $rp($dibayar); ?></b></div>
    </div>
    <div id="rtLebih" class="alert alert-warning small d-none">
      <?= translate_or('srt_lebih_info', 'Pembayaran customer jadi melebihi tagihan baru sebesar') ?> <b id="rtLebihNom"></b>. <?= translate_or('srt_pilih_tangani', 'Pilih penanganannya:') ?>
      <label class="ms-2"><input type="radio" class="form-check-input" name="penanganan" value="refund"> Refund</label>
      <label class="ms-2"><input type="radio" class="form-check-input" name="penanganan" value="kredit"> <?= translate_or('srt_kredit', 'Kredit (untuk pesanan berikutnya)') ?></label>
    </div>
    <div class="mb-2"><label class="form-label fw-semibold small"><?= translate_or('srt_alasan', 'Alasan retur') ?> *</label>
      <textarea name="alasan" class="form-control" rows="2" maxlength="500" required placeholder="<?= translate_or('srt_contoh', 'mis. Ukuran tidak sesuai, customer menolak 2 daun pintu') ?>"></textarea></div>
    <input type="text" name="catatan" class="form-control form-control-sm mb-3" maxlength="255" placeholder="<?= translate_or('srt_catatan', 'Catatan tambahan (opsional)') ?>">
    <button type="submit" class="btn btn-warning"><i class="bi bi-check2-circle me-1"></i><?= translate_or('srt_simpan', 'Simpan retur') ?></button>
  </div>
  <?= form_close(); ?>
</div>
<script>
(function () {
  var gt = <?= (float) $so->grand_total; ?>, dibayar = <?= (float) $dibayar; ?>,
      ppn = <?= (float) $so->ppn_persen; ?> / 100, pph = <?= (float) $so->pph_persen; ?> / 100;
  var rp = function (n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); };
  function hitung() {
    var nilai = 0;
    document.querySelectorAll('.rt-qty').forEach(function (i) { nilai += (parseFloat(i.value) || 0) * parseFloat(i.dataset.unit); });
    var turun = nilai * (1 + ppn - pph), baru = Math.max(0, gt - turun), lebih = Math.max(0, dibayar - baru);
    document.getElementById('rtTurun').textContent = '- ' + rp(turun);
    document.getElementById('rtBaru').textContent = rp(baru);
    document.getElementById('rtLebih').classList.toggle('d-none', lebih <= 0.5);
    document.getElementById('rtLebihNom').textContent = rp(lebih);
  }
  document.querySelectorAll('.rt-qty').forEach(function (i) { i.addEventListener('input', hitung); });
})();
</script>
