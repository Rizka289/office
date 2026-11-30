<?php defined('BASEPATH') or exit('No direct script access allowed');
include APPPATH . 'views/pemenuhan/_status.php';
$this->load->view('pemenuhan/_style');
include APPPATH . 'views/pemenuhan/_aksesoris.php';
?>
<div class="pm container-fluid py-3">

  <div class="hero mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
      <div class="judul"><i class="bi bi-box-seam me-2"></i><?= translate('i18n_buat_surat_jalan') ?></div>
      <div class="meta"><?= translate('i18n_untuk') ?> <?= html_escape($h->no_so) ?> &middot; <?= html_escape($h->nama_customer) ?></div>
    </div>
    <a href="<?= site_url('pemenuhan/so/' . (int) $h->id) ?>" class="btn btn-light btn-sm"><i class="bi bi-arrow-left me-1"></i><?= translate('kembali') ?></a>
  </div>

  <?php $this->load->view('pemenuhan/_flash'); ?>

  <?= form_open('pemenuhan/sj_simpan/' . (int) $h->id, array('id' => 'form_sj', 'autocomplete' => 'off')) ?>
  <div class="card mb-3">
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-3">
          <label class="form-label"><?= translate('i18n_tanggal_kirim') ?></label>
          <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="col-md-3">
          <label class="form-label"><?= translate('i18n_ekspedisi_sopir') ?></label>
          <input type="text" name="ekspedisi" class="form-control" maxlength="100" placeholder="<?= translate('i18n_armada_sendiri_nama_ekspedisi') ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label"><?= translate('i18n_no_kendaraan') ?></label>
          <input type="text" name="no_kendaraan" class="form-control" maxlength="30">
        </div>
        <div class="col-md-4">
          <label class="form-label"><?= translate('i18n_alamat_kirim') ?></label>
          <textarea name="alamat_kirim" class="form-control" rows="2"><?= html_escape((string) ($h->alamat_kirim ?: $h->alamat_customer)) ?></textarea>
        </div>
        <div class="col-12">
          <label class="form-label"><?= translate('i18n_catatan') ?></label>
          <input type="text" name="catatan" class="form-control">
        </div>
      </div>
    </div>
  </div>

  <div class="card mb-3">
    <input type="hidden" name="mode_pilih" value="1">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
      <div>
        <i class="bi bi-check2-square me-1"></i><b>Pilih item yang dikirim sekarang</b>
        <div class="small muted">Untuk kiriman urgent, centang hanya item yang dibutuhkan customer. Item lain tetap tersimpan sebagai "siap kirim" dan bisa dikirim di surat jalan berikutnya. Qty juga bisa dikirim sebagian.</div>
      </div>
      <div class="btn-group btn-group-sm">
        <button type="button" class="btn btn-outline-success" id="sj_pilih_semua"><i class="bi bi-check-all me-1"></i>Pilih semua</button>
        <button type="button" class="btn btn-outline-secondary" id="sj_kosongkan"><i class="bi bi-x-lg me-1"></i>Kosongkan</button>
      </div>
    </div>
    <div class="table-responsive">
      <table class="table table-sm align-middle mb-0">
        <thead class="table-light">
          <tr><th style="width:40px" class="text-center"><input type="checkbox" class="form-check-input" id="sj_cek_semua" checked title="Pilih semua"></th><th><?= translate('i18n_item_3') ?></th><th><?= translate('i18n_sumber') ?></th><th class="text-end"><?= translate('i18n_qty_so') ?></th><th class="text-end"><?= translate('kirim') ?></th><th class="text-end"><?= translate('i18n_siap_di_gudang') ?></th><th class="text-end" style="width:140px"><?= translate('i18n_qty_dikirim') ?></th></tr>
        </thead>
        <tbody id="sj_body">
          <?php foreach ($items as $it):
            $id_it = (int) $it->id;
            $siap  = (float) $it->p_siap_kirim;
            $bisa  = $siap > 0;   // barangnya bisa dikirim; kalau tidak, hanya aksesorisnya
          ?>
            <tr class="sj-item<?= $bisa ? '' : ' sj-aks-saja' ?>" data-id="<?= $id_it ?>" data-siap="<?= $siap ?>">
              <td class="text-center">
                <?php if ($bisa): ?>
                  <input type="checkbox" class="form-check-input sj-cek" name="pilih[<?= $id_it ?>]" value="1" checked>
                <?php else: ?>
                  <i class="bi bi-dash text-muted"></i>
                <?php endif; ?>
              </td>
              <td class="fw-semibold"><?= html_escape($it->p_nama) ?>
                <?php $sisa_so = max(0, (float) $it->qty - (float) $it->qty_terkirim); ?>
                <?php if (!$bisa && $sisa_so <= 0.0001): ?>
                  <div class="small text-success fw-normal"><i class="bi bi-check2-circle me-1"></i>Barang sudah terkirim semua, tinggal aksesoris di bawah.</div>
                <?php elseif (!$bisa): ?>
                  <div class="small muted fw-normal">Barang belum siap di gudang. Aksesorisnya bisa dikirim lebih dulu.</div>
                <?php elseif ($sisa_so - $siap > 0.0001): ?>
                  <div class="small muted fw-normal">Belum siap di gudang: <?= $num($sisa_so - $siap) ?> (bisa dikirim menyusul)</div>
                <?php endif; ?>
              </td>
              <td><?= $badge('sumber', $it->sumber) ?></td>
              <td class="text-end"><?= $num($it->qty) ?></td>
              <td class="text-end"><?= $num($it->qty_terkirim) ?></td>
              <td class="text-end"><?= $num($siap) ?></td>
              <td>
                <?php if ($bisa): ?>
                  <input type="number" name="qty[<?= $id_it ?>]" class="form-control form-control-sm text-end sj-qty" min="0" max="<?= $siap ?>" step="<?= $it->sumber === 'stok' ? '1' : '0.01' ?>" value="<?= $siap ?>">
                <?php else: ?>
                  <input type="hidden" name="qty[<?= $id_it ?>]" value="0">
                  <div class="text-end muted">-</div>
                <?php endif; ?>
              </td>
            </tr>
            <?php $aks_baris($it->id, 'qty[' . $id_it . ']', 5); ?>
            <?php
              // Cadangan kalau pencatatan aksesoris belum aktif (tabel pm_sj_aksesoris belum dibuat):
              // aksesoris SO hanya ditampilkan, qty proporsional (sama seperti cetak SJ).
              foreach ($aks_so[$id_it] ?? array() as $a):
                $q_so = (float) $a->qty;
                $q_it = (float) $it->qty;
            ?>
              <tr class="sj-aks-so table-light small" data-item="<?= $id_it ?>" data-qty-so="<?= $q_so ?>" data-qty-item="<?= $q_it ?>">
                <td></td>
                <td colspan="5" class="ps-4">
                  <i class="bi bi-arrow-return-right me-1"></i><?= html_escape($a->nama) ?>
                  <span class="muted">(aksesoris SO · total di SO <?= $num($q_so) ?>)</span>
                </td>
                <td class="text-end"><span class="sj-aks-so-qty"><?= $num($q_it > 0 ? round($q_so * min(1, $siap / $q_it), 2) : $q_so) ?></span></td>
              </tr>
            <?php endforeach; ?>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="card-body border-top py-2 small" id="sj_ringkasan"></div>
    <?php if ($aks_map): ?>
      <div class="card-body border-top py-2 small">
        <i class="bi bi-arrow-return-right me-1"></i>Baris abu-abu = <b>aksesoris</b> dari SO. <b>Centang</b> aksesoris yang ikut dikirim di surat jalan ini, isi qty-nya, dan pilih stok gudang kalau aksesoris diambil dari gudang (stok berkurang otomatis).
        Qty awal mengikuti jumlah barang yang dikirim. Sisa aksesoris yang belum dikirim bisa dikirim di surat jalan berikutnya, juga tanpa barangnya.
      </div>
    <?php elseif (!$aks_aktif): ?>
      <div class="card-body border-top py-2 small text-warning"><i class="bi bi-exclamation-triangle me-1"></i>Pencatatan aksesoris per surat jalan belum aktif: jalankan <b>pm_sj_aksesoris.sql</b> di database. Sementara aksesoris hanya ditampilkan.</div>
    <?php endif; ?>
    <div class="card-body border-top muted"><?= translate('i18n_hanya_barang_yang_sudah_selesai_produksi') ?> <b><?= translate('i18n_stok') ?></b> <?= translate('i18n_otomatis_dikurangi_dari_stok_gudang') ?></div>
  </div>

  <div class="d-flex justify-content-end gap-2">
    <a href="<?= site_url('pemenuhan/so/' . (int) $h->id) ?>" class="btn btn-outline-secondary"><?= translate('btn_batal') ?></a>
    <button type="submit" class="btn btn-success" id="btn_simpan"><i class="bi bi-check2-square me-1"></i><?= translate('i18n_simpan_surat_jalan') ?></button>
  </div>
  <?= form_close() ?>
</div>
<?= $aks_script ?>
<script>
  (function () {
    var form    = document.getElementById('form_sj');
    var body    = document.getElementById('sj_body');
    var cekAll  = document.getElementById('sj_cek_semua');
    // hanya item yang barangnya bisa dikirim (bukan baris "aksesoris saja")
    var items   = Array.prototype.slice.call(body.querySelectorAll('tr.sj-item:not(.sj-aks-saja)'));
    var kirim   = false;

    function picu(el) {
      el.dispatchEvent(new Event('input', { bubbles: true }));
      el.dispatchEvent(new Event('change', { bubbles: true }));
    }

    // Centang barang. Aksesoris ikut menyesuaikan qty barang (kalau belum dipilih manual),
    // tapi tetap bisa dicentang sendiri walau barangnya tidak ikut dikirim.
    function atur(tr, aktif) {
      var qty = tr.querySelector('.sj-qty');
      tr.querySelector('.sj-cek').checked = aktif;
      if (aktif) {
        if (!(parseFloat(qty.value) > 0)) qty.value = tr.dataset.siap;
        qty.readOnly = false;
        tr.classList.remove('opacity-50');
      } else {
        qty.value = 0;
        qty.readOnly = true;
        tr.classList.add('opacity-50');
      }
      picu(qty);
      ringkas();
    }

    // Aksesoris dari SO (mode cadangan, hanya tampilan)
    function updateAksSo(tr) {
      var el = tr.querySelector('.sj-qty');
      var q = el ? (parseFloat(el.value) || 0) : 0;
      body.querySelectorAll('tr.sj-aks-so[data-item="' + tr.dataset.id + '"]').forEach(function (r) {
        var qSo = parseFloat(r.dataset.qtySo) || 0, qIt = parseFloat(r.dataset.qtyItem) || 0;
        var v = qIt > 0 ? Math.round(qSo * Math.min(1, q / qIt) * 100) / 100 : qSo;
        r.querySelector('.sj-aks-so-qty').textContent = v.toLocaleString('id-ID');
      });
    }

    function ringkas() {
      items.forEach(updateAksSo);
      var dipilih = 0, total = 0, aks = 0;
      items.forEach(function (tr) {
        var q = parseFloat(tr.querySelector('.sj-qty').value) || 0;
        if (tr.querySelector('.sj-cek').checked && q > 0) { dipilih++; total += q; }
      });
      body.querySelectorAll('.aks-cek:checked').forEach(function (c) {
        var inp = c.closest('tr').querySelector('.in-aks');
        if (inp && (parseFloat(inp.value) || 0) > 0) { aks++; }
      });
      if (cekAll) {
        cekAll.checked = items.length > 0 && dipilih === items.length;
        cekAll.indeterminate = dipilih > 0 && dipilih < items.length;
      }
      var el = document.getElementById('sj_ringkasan');
      var teksAks = aks ? ' + <b>' + aks + '</b> aksesoris' : '';
      if (!dipilih && !aks) {
        el.innerHTML = '<span class="text-danger"><i class="bi bi-exclamation-circle me-1"></i>Belum ada barang atau aksesoris yang dipilih.</span>';
      } else if (!dipilih) {
        el.innerHTML = '<i class="bi bi-truck me-1"></i>Hanya aksesoris yang dikirim: <b>' + aks + '</b> aksesoris.';
      } else if (dipilih < items.length) {
        el.innerHTML = '<i class="bi bi-truck me-1"></i>Kirim sebagian: <b>' + dipilih + '</b> dari ' + items.length +
          ' barang (total qty ' + total.toLocaleString('id-ID') + ')' + teksAks + '. Sisanya tetap bisa dikirim di SJ berikutnya.';
      } else {
        el.innerHTML = '<i class="bi bi-truck me-1"></i>Semua <b>' + dipilih + '</b> barang siap kirim akan dikirim (total qty ' + total.toLocaleString('id-ID') + ')' + teksAks + '.';
      }
      return { barang: dipilih, aks: aks };
    }

    items.forEach(function (tr) {
      tr.querySelector('.sj-cek').addEventListener('change', function () { atur(tr, this.checked); });
      tr.querySelector('.sj-qty').addEventListener('input', function () {
        var max = parseFloat(tr.dataset.siap) || 0, v = parseFloat(this.value) || 0;
        if (v > max) { this.value = max; }
        ringkas();
      });
    });
    body.addEventListener('aks-ubah', ringkas);
    if (cekAll) { cekAll.addEventListener('change', function () { var a = this.checked; items.forEach(function (tr) { atur(tr, a); }); }); }
    document.getElementById('sj_pilih_semua').addEventListener('click', function () { items.forEach(function (tr) { atur(tr, true); }); });
    document.getElementById('sj_kosongkan').addEventListener('click', function () { items.forEach(function (tr) { atur(tr, false); }); });

    form.addEventListener('submit', function (e) {
      if (kirim) { e.preventDefault(); return; }
      var r = ringkas();
      if (!r.barang && !r.aks) {
        e.preventDefault();
        alert('Pilih minimal satu barang atau aksesoris dengan qty lebih dari 0.');
        return;
      }
      if (r.barang < items.length && !confirm('Kirim sebagian: ' + r.barang + ' dari ' + items.length + ' barang' + (r.aks ? ' + ' + r.aks + ' aksesoris' : '') + '.\nBarang / aksesoris yang tidak dipilih tetap bisa dikirim di surat jalan berikutnya.\n\nLanjutkan?')) {
        e.preventDefault();
        return;
      }
      kirim = true;
      document.getElementById('btn_simpan').disabled = true;
    });

    ringkas();
  })();
</script>
