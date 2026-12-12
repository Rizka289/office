<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>

<?php
$tarif_ppn = isset($tarif_ppn) ? $tarif_ppn : 11;
$tarif_pph = isset($tarif_pph) ? $tarif_pph : 2;
$list_customer = isset($list_customer) ? (array) $list_customer : [];
$list_barang   = isset($list_barang) ? (array) $list_barang : [];
$ada_customer  = !empty($list_customer);
$tanggal_maks  = date('Y-m-d');
$tipe          = (isset($tipe) && $tipe === 'manual') ? 'manual' : 'rumus';
$is_manual     = ($tipe === 'manual');
$folder_foto   = base_url('uploads/penawaran/');

$is_edit     = (isset($mode) && $mode === 'edit' && !empty($penawaran_edit));
$pen         = $is_edit ? $penawaran_edit : null;
$tanggal_val = $is_edit ? substr((string) $pen->tanggal, 0, 10) : $tanggal_maks;
$form_action = $is_edit ? 'penawaran/update/' . (int) $pen->id : 'penawaran/simpan';
$hdr_lock    = ($ada_customer && !$is_edit) ? '' : 'disabled';
$pajak_lock  = $ada_customer ? '' : 'disabled';
$url_batal   = $is_edit ? site_url('penawaran/detail/' . (int) $pen->id) : site_url('penawaran');

$biaya_pasang_db = $is_edit ? ($pen->biaya_pasang ?? null) : null;
$biaya_ongkir_db = $is_edit ? ($pen->biaya_ongkir ?? null) : null;
$pasang_on  = ($biaya_pasang_db !== null);
$ongkir_on  = ($biaya_ongkir_db !== null);
$pasang_val = $pasang_on ? (string) round((float) $biaya_pasang_db) : '';
$ongkir_val = $ongkir_on ? (string) round((float) $biaya_ongkir_db) : '';
// Ongkir ikut dipotong PPh oleh customer (kolom penawaran.pph_ongkir, lihat database/pph_ongkir.sql)
$pph_ongkir_on = $is_edit && $ongkir_on && !empty($pen->pph_ongkir) && (float) $pen->pph_persen > 0;

$items_js = [];
if ($is_edit && !empty($items_edit)) {
  foreach ($items_edit as $it) {
    $it = (array) $it;
    $items_js[] = [
      'id_barang'          => (int) ($it['id_barang'] ?? 0),
      'jenis_item'         => $it['jenis_item'] ?? '',
      'warna'              => $it['warna'] ?? '',
      'komponen'           => $it['komponen'] ?? '',
      'finishing'          => $it['finishing'] ?? '',
      'komponen_kusen'     => $it['komponen_kusen'] ?? '',
      'komponen_daun'      => $it['komponen_daun'] ?? '',
      'tebal'              => $it['tebal'] ?? '',
      'lebar_mm'           => (int) ($it['lebar_mm'] ?? 0),
      'tinggi_mm'          => (int) ($it['tinggi_mm'] ?? 0),
      'rumus_ukuran'       => $it['rumus_ukuran'] ?? '',
      'luas_m2'            => (float) ($it['luas_m2'] ?? 0),
      'qty'                => (int) ($it['qty'] ?? 1),
      'harga_unit'         => (float) ($it['harga_unit'] ?? 0),
      'satuan_harga'       => (($it['satuan_harga'] ?? 'm2') === 'unit') ? 'unit' : 'm2',
      'keterangan'         => $it['keterangan'] ?? '',
      'tipe_motor'         => $it['tipe_motor'] ?? '',
      'input_power'        => $it['input_power'] ?? '',
      'voltage'            => $it['voltage'] ?? '',
      'books_penutup'      => $it['books_penutup'] ?? '',
      'lebar_m2_books'     => $it['lebar_m2_books'] ?? '',
      'tinggi_m2_books'    => $it['tinggi_m2_books'] ?? '',
      'qty_books'          => $it['qty_books'] ?? '',
      'qty_instalasi'          => $it['qty_instalasi'] ?? '',
      'harga_m2_books'     => $it['harga_m2_books'] ?? '',
      'harga_m2_instalasi' => $it['harga_m2_instalasi'] ?? '',
      'kelengkapan'        => $it['kelengkapan'] ?? '',
      'aksesoris'          => $it['aksesoris'] ?? [],
      'kaca'               => $it['kaca'] ?? [],
      'foto'               => $it['foto'] ?? '',
    ];
  }
}
?>

<style>
  .pnw-page {
    --pnw-brand: #2f6f4f;
    --pnw-brand-dark: #234f38;
    --pnw-radius: 14px;
  }

  .pnw-page .page-header {
    background: linear-gradient(135deg, var(--pnw-brand), var(--pnw-brand-dark));
    color: #fff;
    padding: 22px 28px;
    border-radius: var(--pnw-radius);
    margin-bottom: 22px;
    box-shadow: 0 6px 18px rgba(35, 79, 56, .25);
  }

  .pnw-page .page-header h4 {
    margin: 0;
    font-weight: 600;
  }

  .pnw-page .page-header small {
    opacity: .85;
  }

  .pnw-page .card-modern {
    background: #fff;
    border: none;
    border-radius: var(--pnw-radius);
    box-shadow: 0 2px 10px rgba(0, 0, 0, .06);
    margin-bottom: 20px;
  }

  .pnw-page .card-modern .card-header {
    background: #fff;
    border-bottom: 1px solid #eef1ef;
    border-radius: var(--pnw-radius) var(--pnw-radius) 0 0;
    font-weight: 600;
    color: var(--pnw-brand-dark);
    padding: 14px 20px;
  }

  .pnw-page .card-modern .card-body {
    padding: 20px;
  }

  .pnw-page .form-label {
    font-weight: 500;
    font-size: .84rem;
    color: #4a4a4a;
  }

  .pnw-page .form-control[readonly] {
    background: #f3f6f4;
    color: #5a5a5a;
  }

  .pnw-page .form-control:focus,
  .pnw-page .form-select:focus {
    border-color: var(--pnw-brand);
    box-shadow: 0 0 0 .2rem rgba(47, 111, 79, .15);
  }

  .pnw-page .item-card {
    border: 1px solid #eef1ef;
    border-radius: 12px;
    padding: 16px;
    margin-bottom: 14px;
    position: relative;
    background: #fbfdfc;
  }

  .pnw-page .item-card .item-title {
    font-weight: 700;
    color: var(--pnw-brand-dark);
    font-size: .88rem;
  }

  .pnw-page .item-card .item-subtotal {
    font-weight: 700;
    color: var(--pnw-brand-dark);
  }

  .pnw-page .btn-remove-item {
    color: #b3261e;
  }

  .pnw-page .btn-remove-item:hover {
    color: #7a1a15;
  }

  .pnw-page .btn-remove-item:disabled {
    color: #c9c9c9;
  }

  .pnw-page .barang-picker {
    position: relative;
  }

  .pnw-page .it-books-penutup,
  .pnw-page .it-kelengkapan,
  .pnw-page .it-komponen {
    min-height: 130px;
    resize: vertical;
  }

  .pnw-page .it-jenis.is-locked {
    background: #eef6f1;
    color: var(--pnw-brand-dark);
    font-weight: 600;
    cursor: not-allowed;
  }

  .pnw-page .barang-dropdown-list {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    z-index: 20;
    background: #fff;
    border: 1px solid #dfe6e2;
    border-radius: 8px;
    box-shadow: 0 8px 20px rgba(0, 0, 0, .12);
    max-height: 220px;
    overflow-y: auto;
    margin-top: 4px;
  }

  .pnw-page .barang-dropdown-list .barang-opt {
    padding: 8px 12px;
    cursor: pointer;
    font-size: .85rem;
    border-bottom: 1px solid #f2f4f3;
  }

  .pnw-page .barang-dropdown-list .barang-opt:hover {
    background: #eef6f1;
  }

  .pnw-page .barang-dropdown-list .barang-opt .bo-nama {
    font-weight: 600;
    color: #26332c;
    display: block;
  }

  .pnw-page .barang-dropdown-list .barang-opt .bo-meta {
    color: #7a8a80;
    font-size: .76rem;
  }

  .pnw-page .customer-picker {
    position: relative;
  }

  .pnw-page .customer-picker .form-control {
    padding-right: 34px;
  }

  .pnw-page .customer-picker .customer-caret {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #7a8a80;
    font-size: .8rem;
    pointer-events: none;
  }

  .pnw-page .customer-dropdown-list {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    z-index: 30;
    background: #fff;
    border: 1px solid #dfe6e2;
    border-radius: 8px;
    box-shadow: 0 8px 20px rgba(0, 0, 0, .12);
    max-height: 240px;
    overflow-y: auto;
    margin-top: 4px;
  }

  .pnw-page .customer-dropdown-list .customer-opt {
    padding: 8px 12px;
    cursor: pointer;
    font-size: .88rem;
    font-weight: 600;
    color: #26332c;
    border-bottom: 1px solid #f2f4f3;
  }

  .pnw-page .customer-dropdown-list .customer-opt:hover {
    background: #eef6f1;
  }

  .pnw-page .summary-box {
    background: #f8faf9;
    border: 1px dashed #cfe0d6;
    border-radius: 10px;
    padding: 16px 18px;
  }

  .pnw-page .total-box {
    background: #f8faf9;
    border-left: 4px solid var(--pnw-brand);
    border-radius: 10px;
    padding: 16px 18px;
  }

  .pnw-page .footer-actions {
    position: sticky;
    bottom: 0;
    background: #fff;
    padding: 14px 20px;
    border-radius: var(--pnw-radius);
    box-shadow: 0 -4px 14px rgba(0, 0, 0, .06);
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    flex-wrap: wrap;
    z-index: 5;
  }
</style>

<div class="pnw-page">

  <script id="dataCustomer" type="application/json">
    <?= json_encode(array_map(function ($c) {
      return ['id' => (int) $c['id'], 'nama' => (string) $c['nama'], 'sales' => (string) ($c['sales'] ?? '')];
    }, $list_customer), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?>
  </script>

  <script id="dataBarang" type="application/json">
    <?= json_encode($list_barang, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?>
  </script>

  <div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
      <h4><i class="bi bi-file-earmark-text me-2"></i><?= $is_edit ? translate('inf_edit_penawaran') : translate('info_add_penawaran'); ?></h4>
      <small><?= $is_edit ? translate('lbl_kop_edit_penawaran') : translate('lbl_kop_add_penawaran'); ?></small>
    </div>
    <div class="text-end">
      <div class="fw-bold fs-5"> <?= translate('no_penawaran') . ' : ' . ' ' . html_escape($no_surat); ?></div>
    </div>
  </div>

  <?php if ($this->session->flashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
      <i class="bi bi-exclamation-triangle-fill me-2"></i>
      <?= $this->session->flashdata('error'); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="<?= translate('i18n_tutup') ?>"></button>
    </div>
  <?php endif; ?>

  <?= form_open_multipart($form_action, ['id' => 'formPenawaran', 'autocomplete' => 'off']); ?>
  <input type="hidden" name="tipe" value="<?= $tipe; ?>">
  <?php if ($is_manual): ?>
    <div class="alert alert-info py-2 mb-3">
      <i class="bi bi-pencil-square me-1"></i>
      <strong><?= translate('i18n_penawaran_manual') ?></strong> <?= translate('i18n_semua_isian_diketik_langsung_tanpa_rumus') ?>
    </div>
  <?php endif; ?>

  <div class="card-modern">
    <div class="card-header"><i class="bi bi-info-circle me-2"></i><?= translate('informasi_penawaran') ?></div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-3">
          <label class="form-label"><?= translate('no_penawaran')  ?></label>
          <input type="text" name="no_surat" class="form-control" value="<?= html_escape($no_surat); ?>" readonly>
        </div>
        <div class="col-md-3">
          <label for="tanggal" class="form-label"><?= translate('tanggal') ?><span class="text-danger">*</span></label>
          <input type="date" id="tanggal" name="tanggal" class="form-control" value="<?= html_escape($tanggal_val); ?>" required <?= $hdr_lock; ?>>
        </div>
        <div class="col-md-6">
          <label for="customer_search" class="form-label"><?= translate('pelanggan') ?><span class="text-danger">*</span></label>
          <?php
          $cust_id_val   = $is_edit ? (int) $pen->id_customer : 0;
          $cust_nama_val = '';
          $cust_sales_val = '';
          foreach ($list_customer as $c) {
            if ((int) $c['id'] === $cust_id_val) {
              $cust_nama_val = $c['nama'];
              $cust_sales_val = (string) ($c['sales'] ?? '');
              break;
            }
          }
          ?>
          <div class="customer-picker">
            <input type="hidden" name="id_customer" id="id_customer" value="<?= $cust_id_val > 0 ? $cust_id_val : ''; ?>" <?= $hdr_lock; ?>>
            <input type="text" id="customer_search" class="form-control" placeholder="<?= translate('p_s_penawaran') ?>"
              autocomplete="off" value="<?= html_escape($cust_nama_val); ?>" <?= $hdr_lock; ?>>
            <i class="bi bi-chevron-down customer-caret"></i>
            <div class="customer-dropdown-list d-none"></div>
          </div>
        </div>
        <div class="col-md-4">
          <label for="sales_nama" class="form-label">Sales</label>
          <input type="text" id="sales_nama" class="form-control" value="<?= html_escape($cust_sales_val); ?>" placeholder="-" readonly tabindex="-1">
        </div>
        <?php if ($this->db->field_exists('jenis_penjualan', 'penawaran')): ?>
          <?php $jenis_val = $is_edit ? ($pen->jenis_penjualan ?? 'biasa') : 'biasa'; ?>
          <div class="col-md-4">
            <label for="jenis_penjualan" class="form-label"><?= translate('i18n_jenis_penjualan') ?></label>
            <select id="jenis_penjualan" name="jenis_penjualan" class="form-select" <?= $pajak_lock; ?>>
              <option value="biasa" <?= $jenis_val !== 'konsinyasi' ? 'selected' : ''; ?>><?= translate('i18n_penjualan_biasa') ?></option>
              <option value="konsinyasi" <?= $jenis_val === 'konsinyasi' ? 'selected' : ''; ?>><?= translate('i18n_konsinyasi_titip_jual_sample') ?></option>
              <option value="toko" <?= $jenis_val === 'toko' ? 'selected' : ''; ?>>Toko</option>
              <option value="distributor" <?= $jenis_val === 'distributor' ? 'selected' : ''; ?>>Distributor</option>
              <option value="pengecer" <?= $jenis_val === 'pengecer' ? 'selected' : ''; ?>>Pengecer</option>
            </select>
          </div>
          <?php
            $ada_kolom_masa = $this->db->field_exists('masa_konsinyasi', 'penawaran');
            $masa_val = ($is_edit && in_array((int) ($pen->masa_konsinyasi ?? 0), [30, 45, 60], true)) ? (int) $pen->masa_konsinyasi : 60;
          ?>
          <?php if ($ada_kolom_masa): ?>
            <div class="col-md-3" id="wrap_masa_konsinyasi" style="<?= $jenis_val === 'konsinyasi' ? '' : 'display:none'; ?>">
              <label for="masa_konsinyasi" class="form-label"><?= translate('i18n_masa_konsinyasi') ?></label>
              <select id="masa_konsinyasi" name="masa_konsinyasi" class="form-select" <?= $pajak_lock; ?>>
                <option value="30" <?= $masa_val === 30 ? 'selected' : ''; ?>><?= translate('i18n_30_hari') ?></option>
                <option value="45" <?= $masa_val === 45 ? 'selected' : ''; ?>><?= translate('i18n_45_hari') ?></option>
                <option value="60" <?= $masa_val === 60 ? 'selected' : ''; ?>><?= translate('i18n_60_hari') ?></option>
              </select>
            </div>
          <?php endif; ?>
          <div class="<?= $ada_kolom_masa ? 'col-md-5' : 'col-md-8'; ?> d-flex align-items-end">
            <div class="form-text" id="info_konsinyasi" style="<?= $jenis_val === 'konsinyasi' ? '' : 'display:none'; ?>">
              <i class="bi bi-info-circle me-1"></i><?= translate('i18n_barang_dititip_ke_customer_dengan_harga') ?>
            </div>
          </div>
          <script>
            document.getElementById('jenis_penjualan').addEventListener('change', function () {
              var tampil = this.value === 'konsinyasi' ? '' : 'none';
              document.getElementById('info_konsinyasi').style.display = tampil;
              var wm = document.getElementById('wrap_masa_konsinyasi');
              if (wm) wm.style.display = tampil;
            });
          </script>
        <?php endif; ?>
        <div class="col-12">
          <label for="catatan" class="form-label"><?= translate('catatan') ?></label>
          <textarea id="catatan" name="catatan" class="form-control" rows="2" placeholder="<?= translate('p_catatan_pnwrn') ?>" <?= $pajak_lock; ?>><?= $is_edit ? html_escape($pen->catatan) : ''; ?></textarea>
        </div>
      </div>
    </div>
  </div>

  <div class="card-modern">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
      <span><i class="bi bi-list-check me-2"></i><?= translate('item_penawaran') ?></span>
      <button type="button" class="btn btn-sm btn-outline-success" id="btnTambahItem" <?= $ada_customer ? '' : 'disabled'; ?>>
        <i class="bi bi-plus-lg me-1"></i><?= translate('add') ?>
      </button>
    </div>
    <div class="card-body">
      <div id="wrapItem"></div>
      <div class="form-text"><?= translate('ket_item') ?></div>
    </div>
  </div>

  <div class="card-modern">
    <div class="card-header"><i class="bi bi-truck me-2"></i><?= translate('lbl_biaya_pasang') ?></div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-6">
          <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" role="switch" id="pakai_pasang" name="pakai_pasang" value="1" <?= $pasang_on ? 'checked' : ''; ?> <?= $pajak_lock; ?>>
            <label class="form-check-label" for="pakai_pasang"><?= translate('biaya_pasang') ?></label>
          </div>
          <div id="wrapPasang" class="<?= $pasang_on ? '' : 'd-none'; ?>">
            <label for="biaya_pasang" class="form-label"><?= translate('rp_pasang') ?></label>
            <input type="number" min="0" step="1" id="biaya_pasang" name="biaya_pasang" class="form-control" placeholder="Rp" value="<?= html_escape($pasang_val); ?>" <?= $pasang_on ? '' : 'disabled'; ?>>
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" role="switch" id="pakai_ongkir" name="pakai_ongkir" value="1" <?= $ongkir_on ? 'checked' : ''; ?> <?= $pajak_lock; ?>>
            <label class="form-check-label" for="pakai_ongkir"><?= translate('rp_ongkir') ?></label>
          </div>
          <div id="wrapOngkir" class="<?= $ongkir_on ? '' : 'd-none'; ?>">
            <label for="biaya_ongkir" class="form-label"><?= translate('biaya_ongkir') ?></label>
            <input type="number" min="0" step="1" id="biaya_ongkir" name="biaya_ongkir" class="form-control" placeholder="Rp" value="<?= html_escape($ongkir_val); ?>" <?= $ongkir_on ? '' : 'disabled'; ?>>
            <div class="form-check form-switch mt-2 mb-0">
              <input class="form-check-input" type="checkbox" role="switch" id="pph_ongkir" name="pph_ongkir" value="1" <?= $pph_ongkir_on ? 'checked' : ''; ?> <?= ($ongkir_on && $pajak_lock === '') ? '' : 'disabled'; ?>>
              <label class="form-check-label small" for="pph_ongkir"><?= translate('i18n_ongkir_ikut_dipotong_pph_oleh_customer') ?></label>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-lg-6">
      <div class="card-modern h-100 mb-0">
        <div class="card-header"><i class="bi bi-percent me-2"></i><?= translate('pajak') ?></div>
        <div class="card-body">
          <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" role="switch" id="pakai_ppn" name="pakai_ppn" value="1" <?= ($is_edit && (float) $pen->ppn_persen > 0) ? 'checked' : ''; ?> <?= $pajak_lock; ?>>
            <label class="form-check-label" for="pakai_ppn"><?= translate('ppn') . ' ' . html_escape($tarif_ppn); ?>%</label>
          </div>
          <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" role="switch" id="pakai_pph" name="pakai_pph" value="1" <?= ($is_edit && (float) $pen->pph_persen > 0) ? 'checked' : ''; ?> <?= $pajak_lock; ?>>
            <label class="form-check-label" for="pakai_pph"><?= translate('pph') . ' ' . html_escape($tarif_pph); ?><?= translate('i18n_dipotong_customer') ?></label>
          </div>
          <div class="form-text" id="infoPph"><?= translate('pph') ?> <?= html_escape($tarif_pph); ?><?= translate('i18n_hanya_bisa_dipilih_kalau_ada_biaya') ?><span id="infoPphOngkir" class="d-none"> <?= translate('i18n_ongkir') ?></span><?= translate('i18n_dan_mengurangi_grand_total') ?></div>
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="card-modern h-100 mb-0">
        <div class="card-header"><i class="bi bi-receipt me-2"></i><?= translate('rincian') ?></div>
        <div class="card-body">
          <div class="summary-box mb-3">
            <div class="text-muted small"><?= translate('jml_item') ?></div>
            <div class="fw-bold fs-5" id="sumJumlahItem">0</div>
          </div>
          <div class="d-flex justify-content-between small mb-1">
            <span class="text-muted"><?= translate('subtotal') ?></span><span id="sumSubtotal">Rp 0</span>
          </div>
          <div class="d-flex justify-content-between small mb-1">
            <span class="text-muted"><?= translate('ppn') . ' ' . html_escape($tarif_ppn); ?>%</span><span id="sumPpn">Rp 0</span>
          </div>
          <div class="d-flex justify-content-between small mb-1">
            <span class="text-muted"> <?= translate('pph') . ' ' . html_escape($tarif_pph); ?><?= translate('i18n_dipotong') ?><span id="sumDppPph" class="d-block" style="font-size:.75rem"></span></span><span id="sumPph">Rp 0</span>
          </div>
          <div class="total-box mt-3">
            <div class="text-muted small"><?= translate('grand_total') ?></div>
            <div class="h3 fw-bold mb-0" id="sumGrandTotal">Rp 0</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="footer-actions">
    <a href="<?= $url_batal; ?>" class="btn btn-outline-secondary">
      <i class="bi bi-x-lg me-1"></i><?= translate('btn_batal') ?>
    </a>
    <button type="submit" class="btn btn-success fw-bold" id="btnSimpan" <?= $ada_customer ? '' : 'disabled'; ?>>
      <i class="bi bi-check2-circle me-1"></i><?= $is_edit ? translate('update') : translate('button_save'); ?>
    </button>
  </div>

  <?= form_close(); ?>
</div>

<?php if ($is_manual): ?>
  <template id="templateItem">
    <div class="item-card">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="item-title"><?= translate('i18n_item_3') ?> <span class="item-no">1</span></span>
        <button type="button" class="btn btn-sm btn-remove-item" title="<?= translate('i18n_hapus_item') ?>"><i class="bi bi-trash3"></i></button>
      </div>
      <div class="row g-2">
        <!-- Penampung kategori rumus (kosong di mode manual, tidak ikut dikirim) -->
        <input type="hidden" class="it-id-barang" value="">

        <div class="col-md-6">
          <label class="form-label"><?= translate('nama_barang') ?></label>
          <input type="text" name="jenis_item[]" class="form-control it-jenis" autocomplete="off"
            placeholder="<?= translate('i18n_ketik_nama_barang_boleh_kosong_jika') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label"><?= translate('warna') ?></label>
          <input type="text" name="warna[]" class="form-control it-warna" placeholder="<?= translate('i18n_mis_coklat') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label"><?= translate('i18n_finishing') ?></label>
          <input type="text" name="finishing[]" class="form-control it-finishing" placeholder="<?= translate('i18n_mis_powder_coating') ?>">
        </div>

        <div class="col-6 col-md-2">
          <label class="form-label"><?= translate('i18n_lebar_mm') ?></label>
          <input type="number" name="lebar_mm[]" min="0" class="form-control it-lebar" placeholder="0">
        </div>
        <div class="col-6 col-md-2">
          <label class="form-label"><?= translate('i18n_tinggi_mm') ?></label>
          <input type="number" name="tinggi_mm[]" min="0" class="form-control it-tinggi" placeholder="0">
        </div>
        <div class="col-6 col-md-2">
          <label class="form-label"><?= translate('i18n_luas_m2') ?></label>
          <input type="text" inputmode="decimal" name="luas_m2[]" class="form-control it-luas" value="" placeholder="0,000" autocomplete="off">
        </div>
        <div class="col-6 col-md-2">
          <label class="form-label"><?= translate('i18n_qty_2') ?></label>
          <input type="number" name="qty[]" min="1" value="1" class="form-control it-qty">
        </div>
        <div class="col-6 col-md-2">
          <label class="form-label"><?= translate('i18n_satuan_harga') ?></label>
          <select name="satuan_harga[]" class="form-select it-satuan">
            <option value="m2"><?= translate('i18n_per_m2_2') ?></option>
            <option value="unit"><?= translate('i18n_per_unit_2') ?></option>
          </select>
        </div>
        <div class="col-6 col-md-2">
          <label class="form-label"><span class="it-harga-label"><?= translate('i18n_harga_m2') ?></span> (Rp)</label>
          <input type="number" name="harga_unit[]" min="0" step="any" class="form-control it-harga" placeholder="0">
        </div>

        <div class="col-md-3">
          <label class="form-label"><?= translate('i18n_total_barang_otomatis') ?></label>
          <input type="text" class="form-control it-total-barang" value="Rp 0" readonly tabindex="-1">
          <div class="form-text it-rumus-info"></div>
        </div>

        <div class="col-md-3">
          <label class="form-label"><?= translate('komponen') ?></label>
          <textarea name="komponen[]" class="form-control it-komponen" rows="5" placeholder="<?= translate('i18n_opsional_2') ?>"></textarea>
        </div>

        <div class="col-md-3">
          <label class="form-label"><?= translate('i18n_tebal_mm') ?></label>
          <input type="text" name="tebal[]" class="form-control" placeholder="<?= translate('i18n_mis_1_0') ?>">
        </div>

        <div class="col-md-2">
          <label class="form-label"><?= translate('i18n_kusen_mm') ?></label>
          <input type="text" name="komponen_kusen[]" class="form-control" placeholder="<?= translate('i18n_mis_1_0') ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label"><?= translate('i18n_daun_mm') ?></label>
          <input type="text" name="komponen_daun[]" class="form-control" placeholder="<?= translate('i18n_mis_1_0') ?>">
        </div>

        <div class="col-12">
          <div class="form-text mt-0"><?= translate('i18n_luas_terisi_otomatis_dari_lebar_tinggi') ?> <strong><?= translate('i18n_per_m2_2') ?></strong><?= translate('i18n_total_barang_luas_qty_harga_m2_jika') ?> <strong><?= translate('i18n_per_unit_2') ?></strong><?= translate('i18n_total_barang_qty_harga_unit_luas_tidak') ?></div>
        </div>

        <div class="col-md-6">
          <label class="form-label"><?= translate('fb') ?></label>
          <input type="file" name="foto[]" accept="image/jpeg,image/png" class="form-control it-foto">
          <input type="hidden" name="foto_lama[]" class="it-foto-lama" value="">
          <div class="foto-preview mt-2"></div>
          <div class="form-text"><?= translate('i18n_jpg_png_maks_3_mb_kosongkan_untuk_tanpa') ?></div>
        </div>
        <div class="col-md-6">
          <label class="form-label"><?= translate('catatan') ?></label>
          <textarea name="keterangan[]" class="form-control it-keterangan" rows="4" placeholder="<?= translate('i18n_spesifikasi_catatan_khusus_dll') ?>"></textarea>
        </div>

        <!-- Biaya untuk kaca (Luas x Harga per m²) -->
        <div class="col-12 mt-2 wrap-kaca-container">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <label class="form-label fw-bold text-success m-0"><i class="bi bi-plus-circle me-1"></i><?= translate('B_detail_kaca') ?></label>
            <button type="button" class="btn btn-xs btn-outline-success btn-tambah-kaca"><i class="bi bi-plus"></i><?= translate('add') ?></button>
          </div>
          <div class="list-kaca"></div>
        </div>

        <!-- Aksesoris Tambahan -->
        <div class="col-12 mt-2 wrap-aksesoris-container">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <label class="form-label fw-bold text-success m-0"><i class="bi bi-plus-circle me-1"></i><?= translate('aksesoris_tambhn') ?></label>
            <button type="button" class="btn btn-xs btn-outline-success btn-tambah-aksesoris"><i class="bi bi-plus"></i> <?= translate('add') ?></button>
          </div>
          <div class="list-aksesoris"></div>
        </div>

        <div class="col-12 text-end">
          <label class="form-label d-block"><?= translate('subtotal') ?></label>
          <span class="item-subtotal">Rp 0</span>
        </div>
      </div>
    </div>
  </template>
<?php else: ?>
  <template id="templateItem">
    <div class="item-card">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="item-title"><?= translate('i18n_item_3') ?> <span class="item-no">1</span></span>
        <button type="button" class="btn btn-sm btn-remove-item" title="<?= translate('i18n_hapus_item') ?>"><i class="bi bi-trash3"></i></button>
      </div>
      <div class="row g-2">
        <div class="col-md-4">
          <label class="form-label"><?= translate('pilih_barang') ?><span class="text-danger">*</span></label>
          <div class="barang-picker">
            <input type="hidden" name="id_barang[]" class="it-id-barang" value="">
            <input type="text" name="jenis_item[]" class="form-control it-jenis it-barang-search"
              placeholder="<?= translate('cari') ?>" autocomplete="off" required>
            <div class="barang-dropdown-list d-none"></div>
          </div>
          <button type="button" class="btn btn-link btn-ganti-barang p-0 mt-1 d-none">
            <i class="bi bi-arrow-repeat me-1"></i><?= translate('ganti_barang') ?>
          </button>
        </div>
        <div class="col-md-4">
          <label class="form-label"><?= translate('warna') ?></label>
          <input type="text" name="warna[]" class="form-control it-warna" placeholder="<?= translate('i18n_mis_coklat') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label"><?= translate('i18n_finishing') ?></label>
          <input type="text" name="finishing[]" class="form-control it-finishing" placeholder="Powder Coating / 粉末涂料">
        </div>

        <div class="col-6 col-md-2">
          <label class="form-label"><?= translate('i18n_lebar_mm') ?></label>
          <input type="number" name="lebar_mm[]" min="0" class="form-control it-lebar" placeholder="0">
        </div>
        <div class="col-6 col-md-2">
          <label class="form-label"><?= translate('i18n_tinggi_mm') ?></label>
          <input type="number" name="tinggi_mm[]" min="0" class="form-control it-tinggi" placeholder="0">
        </div>
        <div class="col-6 col-md-2">
          <label class="form-label">Total <?= translate('i18n_luas_m2') ?></label>
          <input type="text" class="form-control it-luas" value="0.00" readonly>
          <div class="form-text it-luas-info"></div>
        </div>
        <div class="col-6 col-md-2">
          <label class="form-label"><?= translate('i18n_qty_2') ?> <span class="text-danger">*</span></label>
          <input type="number" name="qty[]" min="1" value="1" class="form-control it-qty" required>
        </div>
        <div class="col-md-4">
          <label class="form-label"><?= translate('i18n_harga_satuan_rp') ?> <span class="text-danger">*</span></label>
          <input type="number" name="harga_unit[]" min="0" step="1" class="form-control it-harga" placeholder="0" required>
        </div>

        <!-- Rumus ukuran (khusus rolling door). Selalu ikut terkirim supaya urutan array item tetap sejajar. -->
        <div class="col-md-4 rumus-ukuran-blok d-none">
          <label class="form-label"><?= translate('i18n_rumus_ukuran_rolling_door') ?></label>
          <select name="rumus_ukuran[]" class="form-select it-rumus-ukuran">
            <option value="l200_t600"><?= translate('i18n_lebar_200_tinggi_600') ?></option>
            <option value="t500"><?= translate('i18n_lebar_tetap_tinggi_500') ?></option>
          </select>
        </div>
        <div class="col-md-8 rumus-ukuran-blok d-none">
          <div class="h-100 d-flex align-items-end">
            <div class="form-text it-ukuran-tagih mb-2"></div>
          </div>
        </div>
        <div class="col-md-3">
          <label class="form-label"><?= translate('komponen') ?></label>
          <textarea name="komponen[]" class="form-control it-komponen" rows="5" placeholder="<?= translate('i18n_otomatis_dari_data_barang') ?>"></textarea>
        </div>

        <div class="col-md-2">
          <label class="form-label"><?= translate('i18n_tebal_mm_2') ?></label>
          <input type="text" name="tebal[]" class="form-control" placeholder="<?= translate('i18n_mis_1_0') ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label"><?= translate('i18n_kusen_mm') ?></label>
          <input type="text" name="komponen_kusen[]" class="form-control" placeholder="<?= translate('i18n_mis_1_0') ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label"><?= translate('i18n_daun_mm') ?></label>
          <input type="text" name="komponen_daun[]" class="form-control" placeholder="<?= translate('i18n_mis_1_0') ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label"><?= translate('i18n_tipe_motor') ?></label>
          <input type="text" name="tipe_motor[]" class="form-control it-tipe-motor" placeholder="<?= translate('i18n_mis_electra_600') ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label"><?= translate('i18n_input_power') ?></label>
          <input type="text" name="input_power[]" class="form-control it-input-power" placeholder="<?= translate('i18n_mis_250_w') ?>">
        </div>

        <div class="col-md-2">
          <label class="form-label"><?= translate('i18n_voltage') ?></label>
          <input type="text" name="voltage[]" class="form-control it-voltage" placeholder="<?= translate('i18n_mis_220_v_50_hz') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label"><?= translate('i18n_books_penutup') ?></label>
          <textarea name="books_penutup[]" class="form-control it-books-penutup" rows="5" placeholder="<?= translate('i18n_tulis_spesifikasi_books_penutup') ?>"></textarea>
        </div>
        <div class="col-md-3">
          <label class="form-label"><?= translate('kelengkapan') ?></label>
          <textarea name="kelengkapan[]" class="form-control it-kelengkapan" rows="5" placeholder="<?= translate('i18n_tulis_kelengkapan') ?>"></textarea>
        </div>
        <div class="col-3">
          <label class="form-label"><?= translate('catatan') ?></label>
          <textarea name="keterangan[]" class="form-control it-keterangan" rows="5" placeholder="<?= translate('i18n_aksesoris_spesifikasi_kaca_catatan') ?>"></textarea>
        </div>

        <!-- Books Penutup (khusus rolling door) -->
        <div class="col-12 books-blok d-none">
          <div class="fw-bold text-success small"><?= translate('i18n_ukuran_harga_books_penutup') ?></div>
        </div>
        <div class="col-md-3 books-blok d-none">
          <label class="form-label"><?= translate('i18n_lebar_mm') ?></label>
          <input type="number" min="0" step="1" name="lebar_m2_books[]" class="form-control it-books-lebar" placeholder="<?= translate('i18n_mis_2000') ?>">
        </div>
        <div class="col-md-3 books-blok d-none">
          <label class="form-label"><?= translate('i18n_tinggi_mm') ?></label>
          <input type="number" min="0" step="1" name="tinggi_m2_books[]" class="form-control it-books-tinggi" placeholder="<?= translate('i18n_mis_600') ?>">
        </div>
        <div class="col-md-3 books-blok d-none">
          <label class="form-label">Total <?= translate('i18n_luas_m2') ?></label>
          <input type="text" class="form-control it-books-luas" value="0.00" readonly tabindex="-1">
        </div>
        <div class="col-md-3 books-blok d-none">
          <label class="form-label"><?= translate('i18n_qty_2') ?></label>
          <input type="number" min="0" step="1" name="qty_books[]" class="form-control it-books-qty" placeholder="<?= translate('i18n_mis_1') ?>">
        </div>
        <div class="col-md-3 books-blok d-none">
          <label class="form-label"><?= translate('i18n_harga_rp_m2') ?></label>
          <input type="number" min="0" step="any" name="harga_m2_books[]" class="form-control it-books-harga" placeholder="<?= translate('i18n_mis_500000') ?>">
        </div>
        <div class="col-md-3 books-blok d-none">
          <label class="form-label"><?= translate('i18n_total_books') ?></label>
          <input type="text" class="form-control it-books-total" value="Rp 0" readonly tabindex="-1">
        </div>

        <!-- Biaya Instalasi Rolling Door (Luas x Qty x Harga Pasang per m²) -->
        <div class="col-12 instalasi-blok d-none">
          <div class="fw-bold text-success small"><?= translate('i18n_biaya_instalasi_pemasangan_rolling_door') ?></div>
        </div>
        <div class="col-md-4 instalasi-blok d-none">
          <label class="form-label"><?= translate('i18n_qty_instalasi') ?></label>
          <input type="number" min="0" step="1" name="qty_instalasi[]" class="form-control it-instalasi-qty" placeholder="<?= translate('i18n_mis_1') ?>">
        </div>
        <div class="col-md-4 instalasi-blok d-none">
          <label class="form-label"><?= translate('i18n_tarif_pasang_rp_m2') ?></label>
          <input type="number" min="0" step="any" name="harga_m2_instalasi[]" class="form-control it-instalasi-harga" placeholder="<?= translate('i18n_mis_50000') ?>">
        </div>
        <div class="col-md-4 instalasi-blok d-none">
          <label class="form-label"><?= translate('i18n_total_biaya_instalasi') ?></label>
          <input type="text" class="form-control it-instalasi-total" value="Rp 0" readonly tabindex="-1">
        </div>

        <!-- Biaya untuk kaca (Luas x Harga Pasang per m²) -->
        <div class="col-12 mt-2 wrap-kaca-container">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <label class="form-label fw-bold text-success m-0"><i class="bi bi-plus-circle me-1"></i><?= translate('B_detail_kaca') ?></label>
            <button type="button" class="btn btn-xs btn-outline-success btn-tambah-kaca"><i class="bi bi-plus"></i><?= translate('add') ?></button>
          </div>
          <div class="list-kaca"></div>
        </div>

        <!-- Aksesoris Tambahan -->
        <div class="col-12 mt-2 wrap-aksesoris-container">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <label class="form-label fw-bold text-success m-0"><i class="bi bi-plus-circle me-1"></i><?= translate('aksesoris_tambhn') ?></label>
            <button type="button" class="btn btn-xs btn-outline-success btn-tambah-aksesoris"><i class="bi bi-plus"></i> <?= translate('add') ?></button>
          </div>
          <div class="list-aksesoris"></div>
        </div>



        <div class="col-12 text-end">
          <label class="form-label d-block"><?= translate('subtotal') ?></label>
          <span class="item-subtotal">Rp 0</span>
        </div>
      </div>
    </div>
  </template>
<?php endif; ?>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    var wrap = document.getElementById('wrapItem');
    var tpl = document.getElementById('templateItem');
    var btnTambah = document.getElementById('btnTambahItem');
    var form = document.getElementById('formPenawaran');
    var chkPpn = document.getElementById('pakai_ppn');
    var chkPph = document.getElementById('pakai_pph');
    var chkPasang = document.getElementById('pakai_pasang');
    var chkOngkir = document.getElementById('pakai_ongkir');
    var inpPasang = document.getElementById('biaya_pasang');
    var inpOngkir = document.getElementById('biaya_ongkir');
    var wrapPasang = document.getElementById('wrapPasang');
    var wrapOngkir = document.getElementById('wrapOngkir');
    var chkPphOngkir = document.getElementById('pph_ongkir');
    var TARIF_PPN = <?= (float) $tarif_ppn; ?>;
    var TARIF_PPH = <?= (float) $tarif_pph; ?>;
    var IS_MANUAL = <?= $is_manual ? 'true' : 'false'; ?>;
    var FOLDER_FOTO = <?= json_encode($folder_foto); ?>;
    // Kalau form terkunci (belum ada customer), switch PPh jangan dibuka oleh segarkan()
    if (chkPph.disabled) chkPph.dataset.kunci = '1';

    var ITEMS_EDIT = <?= json_encode($items_js, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?>;
    var DATA_BARANG = [];
    try {
      DATA_BARANG = JSON.parse(document.getElementById('dataBarang').textContent || '[]') || [];
    } catch (e) {
      DATA_BARANG = [];
    }

    function rupiah(n) {
      return 'Rp ' + Math.round(n || 0).toLocaleString('id-ID');
    }

    function nominalBiaya(chk, inp) {
      if (!chk.checked) return 0;
      return Math.max(0, parseFloat(inp.value) || 0);
    }

    function toggleBiaya(chk, wrapEl, inp) {
      wrapEl.classList.toggle('d-none', !chk.checked);
      inp.disabled = !chk.checked;
    }

    function baris() {
      return Array.prototype.slice.call(wrap.querySelectorAll('.item-card'));
    }

    function templateBarisAksoris(itemIndex) {
      // Mode manual: setiap aksesoris boleh diberi foto (JPG/PNG, maks. 3 MB)
      var kolFoto = IS_MANUAL ? `
        <div class="col-md-4">
          <label class="form-label small text-muted mb-0"><?= tj('foto') ?></label>
          <input type="file" name="aks_foto[${itemIndex}][]" accept="image/jpeg,image/png" class="form-control form-control-sm aks-foto">
          <input type="hidden" name="aks_foto_lama[${itemIndex}][]" class="aks-foto-lama" value="">
          <div class="aks-foto-preview mt-1"></div>
        </div>` : '';
      var cNama = IS_MANUAL ? 'col-md-3' : 'col-md-5';
      var cQty = 'col-md-2';
      var cHarga = IS_MANUAL ? 'col-md-2' : 'col-md-4';
      var cHapus = 'col-md-1';
      return `
      <div class="row g-2 align-items-start mb-1 baris-aksesoris">
        <div class="${cNama}">
          <label class="form-label small text-muted mb-0"><?= tj('nama') ?></label>
          <input type="text" name="aks_nama[${itemIndex}][]" class="form-control form-control-sm aks-nama" placeholder="<?= tj('i18n_nama_aksesoris') ?>">
        </div>
        <div class="${cQty}">
          <label class="form-label small text-muted mb-0"><?= tj('i18n_qty_2') ?></label>
          <input type="number" name="aks_qty[${itemIndex}][]" min="1" value="1" class="form-control form-control-sm aks-qty" placeholder="<?= tj('i18n_qty_2') ?>">
        </div>
        <div class="${cHarga}">
          <label class="form-label small text-muted mb-0"><?= tj('i18n_harga_rp') ?></label>
          <input type="number" name="aks_harga[${itemIndex}][]" min="0" step="1" value="0" class="form-control form-control-sm aks-harga" placeholder="<?= tj('harga') ?>">
        </div>${kolFoto}
        <div class="${cHapus} text-end pt-4">
          <button type="button" class="btn btn-sm btn-link text-danger btn-hapus-aksesoris"><i class="bi bi-x-circle"></i></button>
        </div>
      </div>`;
    }

    // Tampilkan thumbnail foto di elemen preview (dipakai foto item & foto aksesoris)
    function tampilThumb(pv, src, tinggi) {
      if (!pv) return;
      pv.innerHTML = '';
      var im = document.createElement('img');
      im.src = src;
      im.className = 'img-thumbnail';
      im.style.maxHeight = (tinggi || 90) + 'px';
      pv.appendChild(im);
    }

    function templateBarisKaca(itemIndex) {
      return `
      <div class="row g-2 align-items-start mb-1 baris-kaca">
        <div class="col-md-4">
          <label class="form-label small text-muted mb-0"><?= tj('nama') ?></label>
          <input type="text" name="kaca_nama[${itemIndex}][]" class="form-control form-control-sm kaca-nama" placeholder="<?= tj('i18n_nama_detail_kaca') ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label small text-muted mb-0"><?= tj('i18n_luas_m2') ?></label>
          <input type="text" inputmode="decimal" name="kaca_luas[${itemIndex}][]" value="1" class="form-control form-control-sm kaca-luas" placeholder="<?= tj('i18n_luas_m2_mis_1_25') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label small text-muted mb-0"><?= tj('i18n_harga_m2_rp') ?></label>
          <input type="number" name="kaca_harga[${itemIndex}][]" min="0" step="any" value="0" class="form-control form-control-sm kaca-harga" placeholder="<?= tj('i18n_harga_m2') ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label small text-muted mb-0"><?= tj('total') ?></label>
          <input type="text" class="form-control form-control-sm kaca-total" value="Rp 0" readonly tabindex="-1">
        </div>
        <div class="col-md-1 text-end pt-4">
          <button type="button" class="btn btn-sm btn-link text-danger btn-hapus-kaca"><i class="bi bi-x-circle"></i></button>
        </div>
      </div>`;
    }

    // Parser angka: menerima "1,25" maupun "1.25" (juga "1.234,56")
    function toNum(v) {
      v = String(v === null || v === undefined ? '' : v).trim().replace(/\s/g, '');
      if (v.indexOf(',') !== -1) v = v.replace(/\./g, '').replace(',', '.');
      return parseFloat(v) || 0;
    }

    function isiItem(card, d, index) {
      function set(sel, v) {
        var el = card.querySelector(sel);
        if (el) el.value = (v === null || v === undefined) ? '' : v;
      }
      set('.it-jenis', d.jenis_item);
      set('.it-id-barang', d.id_barang > 0 ? d.id_barang : '');
      set('.it-warna', d.warna);
      set('.it-komponen', d.komponen);
      set('[name="tebal[]"]', d.tebal);
      set('[name="komponen_kusen[]"]', d.komponen_kusen);
      set('[name="komponen_daun[]"]', d.komponen_daun);
      set('.it-lebar', d.lebar_mm);
      set('.it-tinggi', d.tinggi_mm);
      set('.it-rumus-ukuran', d.rumus_ukuran === 't500' ? 't500' : 'l200_t600');
      if (IS_MANUAL) {
        var luasSimpan = parseFloat(d.luas_m2) || 0;
        var mm2Simpan = (parseInt(d.lebar_mm, 10) || 0) * (parseInt(d.tinggi_mm, 10) || 0);
        var luasHitung = luasDariMm(parseInt(d.lebar_mm, 10) || 0, parseInt(d.tinggi_mm, 10) || 0);
        // Data lama tersimpan dengan pembulatan (0,876 -> 0,88): tetap dianggap otomatis,
        // jadi saat disimpan ulang luasnya ikut terkoreksi ke 0,87.
        var luasLama = Math.round(mm2Simpan / 10000) / 100;      // data lama: dibulatkan
        var luasPotong = Math.floor(mm2Simpan / 10000) / 100;    // data lama: dipotong
        if (luasSimpan > 0 && Math.abs(luasSimpan - luasHitung) > 0.000001 &&
          Math.abs(luasSimpan - luasLama) > 0.000001 && Math.abs(luasSimpan - luasPotong) > 0.000001) {
          card.dataset.luasManual = '1';
          set('.it-luas', fmtLuasUnit(luasSimpan));
        }
      }
      set('.it-qty', d.qty > 0 ? d.qty : 1);
      set('.it-harga', d.harga_unit);
      set('.it-satuan', d.satuan_harga === 'unit' ? 'unit' : 'm2');
      set('[name="keterangan[]"]', d.keterangan);
      set('[name="tipe_motor[]"]', d.tipe_motor);
      set('[name="input_power[]"]', d.input_power);
      set('[name="voltage[]"]', d.voltage);
      set('[name="books_penutup[]"]', d.books_penutup);
      set('.it-books-lebar', (parseInt(d.lebar_m2_books, 10) || ''));
      set('.it-books-tinggi', (parseInt(d.tinggi_m2_books, 10) || ''));
      set('.it-books-qty', (parseInt(d.qty_books, 10) || ''));
      set('.it-books-harga', (parseFloat(d.harga_m2_books) || ''));
      set('.it-instalasi-qty', (parseFloat(d.qty_instalasi) || ''));
      set('.it-instalasi-harga', (parseFloat(d.harga_m2_instalasi) || ''));
      set('[name="kelengkapan[]"]', d.kelengkapan);
      set('.it-foto-lama', d.foto);
      if (d.foto) {
        var pv = card.querySelector('.foto-preview');
        if (pv) {
          pv.innerHTML = '';
          var im = document.createElement('img');
          im.src = FOLDER_FOTO + encodeURIComponent(d.foto);
          im.className = 'img-thumbnail';
          im.style.maxHeight = '90px';
          pv.appendChild(im);
        }
      }

      var finValue = (d && d.finishing && d.finishing.trim() !== '') ? d.finishing : (IS_MANUAL ? '' : 'Powder Coating / 粉末涂料');
      set('.it-finishing', finValue);

      if (d.id_barang > 0) {
        var cari = card.querySelector('.it-barang-search');
        cari.readOnly = true;
        cari.classList.add('is-locked');
        card.querySelector('.btn-ganti-barang').classList.remove('d-none');
      }

      if (d.aksesoris && Array.isArray(d.aksesoris)) {
        var listAks = card.querySelector('.list-aksesoris');
        d.aksesoris.forEach(function(ak) {
          listAks.insertAdjacentHTML('beforeend', templateBarisAksoris(index));
          var lastRow = listAks.lastElementChild;
          lastRow.querySelector('.aks-nama').value = ak.nama || '';
          lastRow.querySelector('.aks-qty').value = ak.qty || 1;
          lastRow.querySelector('.aks-harga').value = ak.harga || 0;
          if (IS_MANUAL && ak.foto) {
            lastRow.querySelector('.aks-foto-lama').value = ak.foto;
            tampilThumb(lastRow.querySelector('.aks-foto-preview'), FOLDER_FOTO + encodeURIComponent(ak.foto), 60);
          }
        });
      }

      if (d.kaca && Array.isArray(d.kaca)) {
        var listKc = card.querySelector('.list-kaca');
        d.kaca.forEach(function(kc) {
          listKc.insertAdjacentHTML('beforeend', templateBarisKaca(index));
          var lastRow = listKc.lastElementChild;
          lastRow.querySelector('.kaca-nama').value = kc.nama || '';
          lastRow.querySelector('.kaca-luas').value = String(parseFloat(kc.luas) || 1).replace('.', ',');
          lastRow.querySelector('.kaca-harga').value = parseFloat(kc.harga) || 0;
        });
      }
    }

    function reindexAksesoris() {
      baris().forEach(function(card, idx) {
        card.querySelectorAll('.baris-aksesoris').forEach(function(row) {
          row.querySelector('.aks-nama').name = `aks_nama[${idx}][]`;
          row.querySelector('.aks-qty').name = `aks_qty[${idx}][]`;
          row.querySelector('.aks-harga').name = `aks_harga[${idx}][]`;
          var inpFoto = row.querySelector('.aks-foto');
          if (inpFoto) inpFoto.name = `aks_foto[${idx}][]`;
          var inpFotoLama = row.querySelector('.aks-foto-lama');
          if (inpFotoLama) inpFotoLama.name = `aks_foto_lama[${idx}][]`;
        });
      });
    }

    function reindexKaca() {
      baris().forEach(function(card, idx) {
        card.querySelectorAll('.baris-kaca').forEach(function(row) {
          row.querySelector('.kaca-nama').name = `kaca_nama[${idx}][]`;
          row.querySelector('.kaca-luas').name = `kaca_luas[${idx}][]`;
          row.querySelector('.kaca-harga').name = `kaca_harga[${idx}][]`;
        });
      });
    }

    function tambahItem(data) {
      var idx = baris().length;
      var node = tpl.content.cloneNode(true);
      wrap.appendChild(node);
      var newCard = wrap.lastElementChild;
      if (data) isiItem(newCard, data, idx);
      reindexAksesoris();
      reindexKaca();
      segarkan();
    }

    function formatHargaBarang(n) {
      return Math.round(n || 0).toLocaleString('id-ID');
    }

    function cariBarang(kata) {
      kata = (kata || '').trim().toLowerCase();
      if (kata === '') return [];
      return DATA_BARANG.filter(function(b) {
        return (b.nama || '').toLowerCase().indexOf(kata) !== -1 ||
          (b.kode_barang || '').toLowerCase().indexOf(kata) !== -1;
      }).slice(0, 15);
    }

    function tutupSemuaDropdown() {
      wrap.querySelectorAll('.barang-dropdown-list').forEach(function(el) {
        el.classList.add('d-none');
        el.innerHTML = '';
      });
    }

    function tampilkanDropdown(card, hasil) {
      var list = card.querySelector('.barang-dropdown-list');
      if (!hasil.length) {
        list.innerHTML = '<div class="barang-empty"><?= tj('i18n_barang_tidak_ditemukan') ?></div>';
        list.classList.remove('d-none');
        return;
      }
      list.innerHTML = hasil.map(function(b) {
        return '<div class="barang-opt" data-id="' + b.id + '">' +
          '<span class="bo-nama"></span><span class="bo-meta"></span></div>';
      }).join('');
      var opts = list.querySelectorAll('.barang-opt');
      opts.forEach(function(el, i) {
        var b = hasil[i];
        el.querySelector('.bo-nama').textContent = b.nama;
        el.querySelector('.bo-meta').textContent = (b.kode_barang || '') + ' <?= tj('i18n_rp') ?> ' + formatHargaBarang(b.harga_satuan) + (b.warna ? ' • ' + b.warna : '');
      });
      list.classList.remove('d-none');
    }

    function pilihBarang(card, idBarang) {
      var b = DATA_BARANG.find(function(x) {
        return String(x.id) === String(idBarang);
      });
      if (!b) return;

      var inputCari = card.querySelector('.it-barang-search');
      var inputId = card.querySelector('.it-id-barang');

      var elWarna = card.querySelector('.it-warna');
      if (elWarna) elWarna.value = b.warna || '';
      var elHarga = card.querySelector('.it-harga');
      if (elHarga) elHarga.value = parseFloat(b.harga_satuan) || 0;
      var elKomponen = card.querySelector('.it-komponen');
      if (elKomponen) elKomponen.value = b.komponen || '';
      var elKet = card.querySelector('.it-keterangan');
      if (elKet && !elKet.value.trim()) elKet.value = b.keterangan || '';

      if (inputCari) {
        inputCari.value = b.nama;
        inputCari.readOnly = true;
        inputCari.classList.add('is-locked');
      }
      if (inputId) inputId.value = b.id;

      var btnGanti = card.querySelector('.btn-ganti-barang');
      if (btnGanti) btnGanti.classList.remove('d-none');

      tutupSemuaDropdown();
      segarkan();
    }

    function gantiBarang(card) {
      var inputCari = card.querySelector('.it-barang-search');
      card.querySelector('.it-id-barang').value = '';
      card.querySelector('.it-komponen').value = '';
      inputCari.readOnly = false;
      inputCari.classList.remove('is-locked');
      inputCari.value = '';
      card.querySelector('.btn-ganti-barang').classList.add('d-none');
      inputCari.focus();
    }

    function kategoriBaris(card) {
      var id = card.querySelector('.it-id-barang').value;
      var b = DATA_BARANG.find(function(x) {
        return String(x.id) === String(id);
      });
      return (b && b.kategori_rumus) ? b.kategori_rumus : 'unit_fix';
    }

    // Rolling door: tahan api, baja, otomatis
    function isRollingDoor(kategori) {
      return /^ro{1,2}l{1,2}ing_(door_)?(tahan_api|baja|otomatis)$/.test(String(kategori || ''));
    }

    // Ukuran tagih rolling door [lebar, tinggi] sesuai rumus ukuran (sama dengan server)
    function ukuranRolling(lebarMm, tinggiMm, rumusUkuran) {
      if (rumusUkuran === 't500') return [lebarMm, tinggiMm + 500];
      return [lebarMm + 200, tinggiMm + 600];
    }

    // Potong (BUKAN bulatkan) luas ke 2 angka di belakang koma: 0,876 -> 0,87 ; 1,649 -> 1,64.
    // +1e-6 menahan galat float (1,65 yang tersimpan 1,6499999 tetap 1,65). Sama dengan server.
    // Pembulatan biasa ke 2 angka (angka ke-3 >= 5 naik), sama dengan server & Excel ROUND.
    // 0,4767 -> 0,48 ; 1,752 -> 1,75
    function bulat2(n) {
      n = Number(n) || 0;
      if (n <= 0) return 0;
      var m = Math.round(n * 1000000);
      return Math.round(m / 10000) / 100;
    }

    // Luas per unit (m²) dari lebar x tinggi (mm), TIDAK dibulatkan: 1095 x 800 -> 0,876
    function luasDariMm(lebarMm, tinggiMm) {
      var mm2 = Math.max(0, Math.round(lebarMm || 0)) * Math.max(0, Math.round(tinggiMm || 0));
      return Math.round(mm2) / 1000000;
    }

    // TOTAL luas = luas per unit x qty, BARU dibulatkan 2 angka: 1095 x 800 x 2 = 1,752 -> 1,75
    function totalLuas(luasUnit, qty) {
      return bulat2((Number(luasUnit) || 0) * (Number(qty) || 0));
    }

    // Tampilan luas per unit tanpa pembulatan berlebih: 0.876 -> "0.876", 1.5 -> "1.50"
    function fmtLuasUnit(n) {
      n = Math.round((Number(n) || 0) * 1000000) / 1000000;
      var t = String(n);
      var des = (t.split('.')[1] || '').length;
      return des < 2 ? n.toFixed(2) : t;
    }

    // HARUS sama dengan Penawaran::_luas_billing() di controller
    function luasBilling(kategori, luasRiil, lebarMm, tinggiMm, rumusUkuran) {
      var luas = luasRiil;
      if (isRollingDoor(kategori)) {
        var uk = ukuranRolling(lebarMm, tinggiMm, rumusUkuran);
        luas = Math.max(luasDariMm(uk[0], uk[1]), 10);
      } else {
        switch (kategori) {
          case 'jendela_sliding':
            luas = Math.max(luasRiil, 1.3);
            break;
          case 'jendela_swing_b1':
          case 'jendela_jungkit':
            luas = Math.max(luasRiil, 1.4);
            break;
          case 'jendela_swing_b2':
            luas = Math.max(luasRiil, 1.4);
            if (luasRiil > 3 && luasRiil < 5) luas = luasRiil + 1.3;
            break;
          case 'jendela_jalusi':
          case 'jendela_mati':
            luas = Math.max(luasRiil, 1.0);
            break;
          case 'pintu_baja':
          case 'pintu_kayu':
          case 'pintu_alumunium':
          case 'pintu_tahan_api':
            luas = Math.max(luasRiil, 2.0);
            break;
          case 'pintu_baja_double':
          case 'pintu_alumunium_double':
          case 'pintu_tahan_api_double':
            luas = Math.max(luasRiil, 3.9);
            break;
        }
      }
      // Luas billing PER UNIT, tidak dibulatkan (yang dipotong hanya total luas x qty)
      return Math.round(luas * 1000000) / 1000000;
    }

    function hitungBaris(card) {
      var lebar = parseFloat(card.querySelector('.it-lebar').value) || 0;
      var tinggi = parseFloat(card.querySelector('.it-tinggi').value) || 0;
      var qty = parseFloat(card.querySelector('.it-qty').value) || 0;
      var harga = parseFloat(card.querySelector('.it-harga').value) || 0;

      var kategori = kategoriBaris(card);
      var elRumusUk = card.querySelector('.it-rumus-ukuran');
      var rumusUk = elRumusUk ? elRumusUk.value : 'l200_t600';
      // Luas per unit tidak dibulatkan; TOTAL luas (luas x qty) dibulatkan 2 angka (sama dengan server)
      var luasRiil = luasDariMm(lebar, tinggi);
      var luas = luasBilling(kategori, luasRiil, lebar, tinggi, rumusUk); // per unit
      var inpLuas = card.querySelector('.it-luas');
      if (IS_MANUAL) {
        // Mode manual: tanpa luas minimum / aturan kategori.
        // Luas (per unit) diketik sendiri -> pakai ketikan; kalau tidak -> Lebar x Tinggi.
        if (card.dataset.luasManual === '1') {
          luas = Math.round(toNum(inpLuas.value) * 1000000) / 1000000;
        } else {
          luas = luasRiil;
          // Jangan timpa isian yang sedang diketik
          if (inpLuas && document.activeElement !== inpLuas) inpLuas.value = luas > 0 ? fmtLuasUnit(luas) : '';
        }
      }
      var luasTotal = totalLuas(luas, qty);
      if (!IS_MANUAL && inpLuas) {
        // Mode rumus: kolom Luas menampilkan TOTAL luas (lebar x tinggi x qty, dibulatkan 2 angka)
        inpLuas.value = luasTotal.toFixed(2);
        var elLuasInfo = card.querySelector('.it-luas-info');
        if (elLuasInfo) {
          elLuasInfo.textContent = (luas > 0 && kategori !== 'unit_fix')
            ? fmtLuasUnit(luas).replace('.', ',') + ' m² × ' + qty
            : '';
        }
      }

      var totalAksesoris = 0;
      card.querySelectorAll('.baris-aksesoris').forEach(function(row) {
        var qAks = parseFloat(row.querySelector('.aks-qty').value) || 0;
        var hAks = parseFloat(row.querySelector('.aks-harga').value) || 0;
        totalAksesoris += (qAks * hAks);
      });

      // Detail Kaca: Luas (boleh koma) x Harga per m²
      var totalKaca = 0;
      card.querySelectorAll('.baris-kaca').forEach(function(row) {
        var lKaca = toNum(row.querySelector('.kaca-luas').value);
        var hKaca = parseFloat(row.querySelector('.kaca-harga').value) || 0;
        var tKaca = lKaca * hKaca;
        var elKTotal = row.querySelector('.kaca-total');
        if (elKTotal) elKTotal.value = rupiah(tKaca);
        totalKaca += tKaca;
      });

      var rolling = isRollingDoor(kategori);

      // Pilihan rumus ukuran hanya untuk rolling door
      card.querySelectorAll('.rumus-ukuran-blok').forEach(function(el) {
        el.classList.toggle('d-none', !rolling);
      });
      var elUkTagih = card.querySelector('.it-ukuran-tagih');
      if (elUkTagih && rolling) {
        var ukT = ukuranRolling(lebar, tinggi, rumusUk);
        elUkTagih.textContent = '<?= tj('i18n_ukuran_tagih') ?> ' + ukT[0] + ' × ' + ukT[1] + ' <?= tj('i18n_mm_luas') ?> ' + fmtLuasUnit(luas).replace('.', ',') + ' <?= tj('i18n_m2_minimal_10_m2') ?>';
      }

      // Toggle Books Penutup
      card.querySelectorAll('.books-blok').forEach(function(el) {
        el.classList.toggle('d-none', !rolling);
      });
      var totalBooks = 0;
      if (rolling) {
        var bLebar = parseFloat(card.querySelector('.it-books-lebar').value) || 0;
        var bTinggi = parseFloat(card.querySelector('.it-books-tinggi').value) || 0;
        var bQty = parseFloat(card.querySelector('.it-books-qty').value) || 0;
        var bHarga = parseFloat(card.querySelector('.it-books-harga').value) || 0;
        var bLuas = totalLuas(luasDariMm(bLebar, bTinggi), bQty); // total luas books (x qty)
        totalBooks = bLuas * bHarga;
        var elBLuas = card.querySelector('.it-books-luas');
        if (elBLuas) elBLuas.value = bLuas.toFixed(2);
        var elBTotal = card.querySelector('.it-books-total');
        if (elBTotal) elBTotal.value = rupiah(totalBooks);
      }

      // Toggle Biaya Instalasi Rolling Door
      card.querySelectorAll('.instalasi-blok').forEach(function(el) {
        el.classList.toggle('d-none', !rolling);
      });
      var totalInstalasi = 0;
      if (rolling) {
        var hInstalasi = parseFloat(card.querySelector('.it-instalasi-harga').value) || 0;
        var qInstalasi = parseFloat(card.querySelector('.it-instalasi-qty').value) || 0;
        // Rumus: Luas Billing x Qty x Harga Pasang per m²
        totalInstalasi = totalLuas(luas, qInstalasi) * hInstalasi;
        var elInstTotal = card.querySelector('.it-instalasi-total');
        if (elInstTotal) elInstTotal.value = rupiah(totalInstalasi);
      }
      card.dataset.instalasi = totalInstalasi;

      var totalBarang;
      if (IS_MANUAL) {
        // Per unit: Qty x Harga. Per m²: Luas x Qty x Harga/m² (luas 0 -> Qty x Harga)
        var elSatuan = card.querySelector('.it-satuan');
        var perUnit = elSatuan && elSatuan.value === 'unit';
        var elHargaLbl = card.querySelector('.it-harga-label');
        if (elHargaLbl) elHargaLbl.textContent = perUnit ? '<?= tj('i18n_harga_unit') ?>' : '<?= tj('i18n_harga_m2') ?>';
        totalBarang = (perUnit || luas <= 0) ? (qty * harga) : (luasTotal * harga);
        var elTB = card.querySelector('.it-total-barang');
        if (elTB) elTB.value = rupiah(totalBarang);
        var elInfo = card.querySelector('.it-rumus-info');
        if (elInfo) {
          elInfo.textContent = (perUnit || luas <= 0)
            ? qty + ' × ' + rupiah(harga)
            : fmtLuasUnit(luas).replace('.', ',') + ' m² × ' + qty + ' = ' +
              luasTotal.toFixed(2).replace('.', ',') + ' m² × ' + rupiah(harga);
        }
      } else {
        totalBarang = (kategori === 'unit_fix') ? (qty * harga) : (luasTotal * harga);
      }
      var total = totalBarang + totalAksesoris + totalKaca + totalBooks + totalInstalasi;
      card.querySelector('.item-subtotal').textContent = rupiah(total);

      return total;
    }

    function segarkan() {
      var rows = baris();
      var subtotal = 0;
      var totalQty = 0;

      rows.forEach(function(card, i) {
        card.querySelector('.item-no').textContent = i + 1;
        card.querySelector('.btn-remove-item').disabled = (rows.length === 1);
        subtotal += hitungBaris(card);

        // 1. Tambah qty utama item
        totalQty += Math.max(0, parseInt(card.querySelector('.it-qty').value, 10) || 0);

        // 2. Tambah qty dari masing-masing aksesoris di dalam item ini
        card.querySelectorAll('.baris-aksesoris').forEach(function(rowAks) {
          totalQty += Math.max(0, parseInt(rowAks.querySelector('.aks-qty').value, 10) || 0);
        });

        // (Detail kaca sengaja dilewati / tidak ditambahkan ke totalQty)
      });

      var pasang = nominalBiaya(chkPasang, inpPasang);
      var ongkir = nominalBiaya(chkOngkir, inpOngkir);
      var dasar = subtotal + pasang + ongkir;

      // PPh hanya boleh kalau ada pemasangan (biaya pasang header atau instalasi rolling door)
      var totalInstalasiSemua = rows.reduce(function(s, card) {
        return s + (parseFloat(card.dataset.instalasi) || 0);
      }, 0);
      // Ongkir ikut dipotong PPh? (switch hanya aktif kalau ongkir dipakai)
      if (chkPph.dataset.kunci !== '1') {
        chkPphOngkir.disabled = !chkOngkir.checked;
      }
      if (!chkOngkir.checked) chkPphOngkir.checked = false;
      var ongkirKenaPph = chkPphOngkir.checked ? ongkir : 0;

      var adaPasang = pasang > 0 || totalInstalasiSemua > 0 || ongkirKenaPph > 0;
      if (chkPph.dataset.kunci !== '1') {
        chkPph.disabled = !adaPasang;
      }
      if (!adaPasang) chkPph.checked = false;

      var ppn = chkPpn.checked ? Math.round(dasar * TARIF_PPN / 100) : 0;
      // PPh 23 dari nilai jasa pemasangan (biaya pasang + instalasi) + ongkir kalau dicentang,
      // bukan dari seluruh subtotal barang
      var dasarJasa = pasang + totalInstalasiSemua + ongkirKenaPph;
      var pph = chkPph.checked ? Math.round(dasarJasa * TARIF_PPH / 100) : 0;
      document.getElementById('infoPphOngkir').classList.toggle('d-none', !(ongkirKenaPph > 0));
      document.getElementById('sumDppPph').textContent = pph > 0
        ? '<?= tj('i18n_dari_lc') ?> ' + rupiah(dasarJasa) + (ongkirKenaPph > 0 ? ' <?= tj('i18n_jasa_ongkir') ?>' : ' <?= tj('i18n_jasa') ?>')
        : '';
      // PPh dipotong customer -> mengurangi grand total
      var grand = dasar + ppn - pph;

      document.getElementById('sumJumlahItem').textContent = totalQty;
      document.getElementById('sumSubtotal').textContent = rupiah(subtotal);
      document.getElementById('sumPpn').textContent = rupiah(ppn);
      document.getElementById('sumPph').textContent = pph > 0 ? '- ' + rupiah(pph) : rupiah(0);
      document.getElementById('sumGrandTotal').textContent = rupiah(grand);
    }

    btnTambah.addEventListener('click', function() {
      tambahItem();
    });
    chkPpn.addEventListener('change', segarkan);
    chkPph.addEventListener('change', segarkan);
    chkPasang.addEventListener('change', function() {
      toggleBiaya(chkPasang, wrapPasang, inpPasang);
      segarkan();
    });
    chkOngkir.addEventListener('change', function() {
      toggleBiaya(chkOngkir, wrapOngkir, inpOngkir);
      segarkan();
    });
    inpPasang.addEventListener('input', segarkan);
    inpOngkir.addEventListener('input', segarkan);
    chkPphOngkir.addEventListener('change', function() {
      // Centang "ongkir kena PPh" -> otomatis nyalakan PPh juga
      if (chkPphOngkir.checked && !chkPph.checked) {
        segarkan();
        if (!chkPph.disabled) chkPph.checked = true;
      }
      segarkan();
    });

    wrap.addEventListener('input', function(e) {
      if (e.target.classList.contains('it-barang-search')) {
        tampilkanDropdown(e.target.closest('.item-card'), cariBarang(e.target.value));
        return;
      }
      var cardInp = e.target.closest('.item-card');
      if (IS_MANUAL && cardInp) {
        if (e.target.classList.contains('it-luas')) {
          // Luas diketik sendiri; dikosongkan -> kembali otomatis dari Lebar x Tinggi
          cardInp.dataset.luasManual = e.target.value.trim() !== '' ? '1' : '';
        } else if (e.target.classList.contains('it-lebar') || e.target.classList.contains('it-tinggi')) {
          // Ukuran diubah -> luas dihitung ulang otomatis
          cardInp.dataset.luasManual = '';
        }
      }
      if (cardInp) segarkan();
    });

    // Mode manual: setelah selesai mengetik luas per unit, rapikan tampilannya (tidak dibulatkan)
    wrap.addEventListener('focusout', function(e) {
      if (!IS_MANUAL || !e.target.classList.contains('it-luas')) return;
      var card = e.target.closest('.item-card');
      if (card.dataset.luasManual === '1') {
        var v = Math.round(toNum(e.target.value) * 1000000) / 1000000;
        e.target.value = v > 0 ? fmtLuasUnit(v) : '';
        if (v <= 0) card.dataset.luasManual = '';
      }
      segarkan();
    });

    wrap.addEventListener('focusin', function(e) {
      if (e.target.classList.contains('it-barang-search') && !e.target.readOnly) {
        tampilkanDropdown(e.target.closest('.item-card'), cariBarang(e.target.value));
      }
    });

    wrap.addEventListener('click', function(e) {
      var card = e.target.closest('.item-card');
      if (e.target.closest('.btn-tambah-aksesoris')) {
        var idx = baris().indexOf(card);
        card.querySelector('.list-aksesoris').insertAdjacentHTML('beforeend', templateBarisAksoris(idx));
        segarkan();
        return;
      }
      if (e.target.closest('.btn-tambah-kaca')) {
        var idxK = baris().indexOf(card);
        card.querySelector('.list-kaca').insertAdjacentHTML('beforeend', templateBarisKaca(idxK));
        segarkan();
        return;
      }
      if (e.target.closest('.btn-hapus-kaca')) {
        e.target.closest('.baris-kaca').remove();
        segarkan();
        return;
      }
      if (e.target.closest('.btn-hapus-aksesoris')) {
        e.target.closest('.baris-aksesoris').remove();
        segarkan();
        return;
      }
      var opt = e.target.closest('.barang-opt');
      if (opt) {
        pilihBarang(card, opt.getAttribute('data-id'));
        return;
      }
      var btnGanti = e.target.closest('.btn-ganti-barang');
      if (btnGanti) {
        gantiBarang(card);
        return;
      }
      var btnHapus = e.target.closest('.btn-remove-item');
      if (btnHapus && !btnHapus.disabled) {
        card.remove();
        reindexAksesoris();
        reindexKaca();
        segarkan();
        return;
      }
    });

    // Preview foto saat memilih file (penawaran manual): foto barang & foto aksesoris
    wrap.addEventListener('change', function(e) {
      if (e.target.classList.contains('it-satuan')) {
        segarkan();
        return;
      }
      var isItem = e.target.classList.contains('it-foto');
      var isAks = e.target.classList.contains('aks-foto');
      if (!isItem && !isAks) return;
      var pv = isItem ?
        e.target.closest('.item-card').querySelector('.foto-preview') :
        e.target.closest('.baris-aksesoris').querySelector('.aks-foto-preview');
      var f = e.target.files && e.target.files[0];
      if (!pv || !f) return;
      if (f.size > 3 * 1024 * 1024) {
        alert('<?= tj('i18n_ukuran_foto_maksimal_3_mb') ?>');
        e.target.value = '';
        return;
      }
      var rd = new FileReader();
      rd.onload = function(ev) {
        tampilThumb(pv, ev.target.result, isItem ? 90 : 60);
      };
      rd.readAsDataURL(f);
    });

    // Customer Auto-complete
    var DATA_CUSTOMER = [];
    try {
      DATA_CUSTOMER = JSON.parse(document.getElementById('dataCustomer').textContent || '[]') || [];
    } catch (e) {
      DATA_CUSTOMER = [];
    }

    var custInput = document.getElementById('customer_search');
    var custId = document.getElementById('id_customer');
    var custList = custInput ? custInput.parentNode.querySelector('.customer-dropdown-list') : null;
    var salesInput = document.getElementById('sales_nama');

    function cariCustomer(kata) {
      kata = (kata || '').trim().toLowerCase();
      if (kata === '') return DATA_CUSTOMER;
      return DATA_CUSTOMER.filter(function(c) {
        return c.nama.toLowerCase().indexOf(kata) !== -1;
      });
    }

    function tutupDropdownCustomer() {
      if (!custList) return;
      custList.classList.add('d-none');
      custList.innerHTML = '';
    }

    function tampilkanCustomer(hasil) {
      custList.innerHTML = '';
      if (!hasil.length) {
        var kosong = document.createElement('div');
        kosong.className = 'customer-empty';
        kosong.textContent = '<?= tj('i18n_customer_tidak_ditemukan') ?>';
        custList.appendChild(kosong);
      } else {
        hasil.forEach(function(c) {
          var el = document.createElement('div');
          el.className = 'customer-opt';
          el.setAttribute('data-id', c.id);
          el.textContent = c.nama;
          custList.appendChild(el);
        });
      }
      custList.classList.remove('d-none');
    }

    function pilihCustomer(id) {
      var c = DATA_CUSTOMER.find(function(x) {
        return String(x.id) === String(id);
      });
      if (!c) return;
      custId.value = c.id;
      custInput.value = c.nama;
      if (salesInput) salesInput.value = c.sales || '';
      tutupDropdownCustomer();
    }

    if (custInput && !custInput.disabled) {
      custInput.addEventListener('focus', function() {
        tampilkanCustomer(cariCustomer(custId.value ? '' : custInput.value));
      });
      custInput.addEventListener('input', function() {
        custId.value = '';
        if (salesInput) salesInput.value = '';
        tampilkanCustomer(cariCustomer(custInput.value));
      });
      custList.addEventListener('click', function(e) {
        var opt = e.target.closest('.customer-opt');
        if (opt) pilihCustomer(opt.getAttribute('data-id'));
      });
      document.addEventListener('click', function(e) {
        if (!e.target.closest('.customer-picker')) tutupDropdownCustomer();
        if (!e.target.closest('.barang-picker')) tutupSemuaDropdown();
      });
    }

    form.addEventListener('submit', function(e) {
      if (custInput && !custInput.disabled && !custId.value) {
        e.preventDefault();
        alert('<?= tj('i18n_customer_harus_dipilih_dari_daftar') ?>');
        custInput.focus();
        return;
      }
      var jenisTerisi = baris().some(function(card) {
        if (card.querySelector('.it-jenis').value.trim() !== '') return true;
        if (!IS_MANUAL) return false;
        // Mode manual: item tanpa nama barang tetap sah kalau ada aksesoris / detail kaca
        return Array.prototype.some.call(card.querySelectorAll('.aks-nama, .kaca-nama'), function(el) {
          return el.value.trim() !== '';
        });
      });
      if (!jenisTerisi) {
        e.preventDefault();
        alert(IS_MANUAL ? '<?= tj('i18n_minimal_isi_1_nama_barang_atau_1') ?>' : '<?= tj('i18n_minimal_harus_ada_1_item_dengan_jenis') ?>');
        return;
      }
      if (IS_MANUAL) {
        var hargaTanpaNama = baris().some(function(card) {
          return card.querySelector('.it-jenis').value.trim() === '' &&
            (parseFloat(card.querySelector('.it-harga').value) || 0) > 0;
        });
        if (hargaTanpaNama) {
          e.preventDefault();
          alert('<?= tj('i18n_nama_barang_wajib_diisi_kalau_harga') ?>');
          return;
        }
      }
      if (!confirm(<?= json_encode($is_edit ? translate('i18n_simpan_perubahan_penawaran_ini') : translate('i18n_simpan_penawaran_ini'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)) {
        e.preventDefault();
      }
    });

    if (ITEMS_EDIT.length) {
      ITEMS_EDIT.forEach(function(d) {
        tambahItem(d);
      });
    } else {
      tambahItem();
    }
  });
</script>