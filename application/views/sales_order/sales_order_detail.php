<?php defined('BASEPATH') or exit('No direct script access allowed');

$h     = $so['header'];
$items = $so['items'];

$rp     = function ($n) {
  return 'Rp ' . number_format((float) $n, 0, ',', '.');
};
$num    = function ($n, $d = 0) {
  return number_format((float) $n, $d, ',', '.');
};
// Ukuran yang ditampilkan. Rolling door (baja / tahan api): lebar +200 mm & tinggi +600 mm
// (sama dengan penawaran cetak). Kategori lain tampil apa adanya.
$ukuran_tampil = function ($row) {
  $l = (int) $row->lebar_mm;
  $t = (int) $row->tinggi_mm;
  $rumus = (string) ($row->rumus ?? '');
  $is_rd = preg_match('/^ro{1,2}l{1,2}ing_(door_)?(tahan_api|baja|otomatis)$/', $rumus)
    || ($rumus === '' && preg_match('/ro{1,2}l{1,2}ing\s*door/i', (string) ($row->jenis_item ?? '')));
  if ($is_rd) {
    // Rumus ukuran dari penawaran: t500 = lebar tetap, tinggi +500; selain itu lebar +200, tinggi +600
    if ((isset($row->rumus_ukuran) ? $row->rumus_ukuran : '') === 't500') {
      $t += 500;
    } else {
      $l += 200;
      $t += 600;
    }
  }
  return array($l, $t);
};

$isi    = function ($v) {
  $v = trim((string) $v);
  return $v !== '' && $v !== '-';
};
$multi  = function ($v) {
  return nl2br(html_escape(trim((string) $v)));
};

$status_map = array(
  'draft'     => array('secondary', translate('i18n_draft')),
  'confirmed' => array('primary',   translate('i18n_dikonfirmasi')),
  'produksi'  => array('warning',   translate('label_bar')),
  'terkirim'  => array('info',      translate('kirim')),
  'selesai'   => array('success',   translate('selesai')),
  'batal'     => array('danger',    translate('btn_batal')),
);
$st = isset($status_map[$h->status]) ? $status_map[$h->status] : array('secondary', ucfirst($h->status));

// Konsinyasi (titip jual): tagihan = nilai barang yang sudah dilaporkan laku
$konsinyasi = ($h->jenis_penjualan ?? 'biasa') === 'konsinyasi';
$tagihan    = $konsinyasi ? (float) ($h->nilai_laku ?? 0) : (float) $h->grand_total;

// Termin & DP
$dp_persen = (float) $h->dp_persen;
$dp_nilai  = round((float) $h->grand_total * $dp_persen / 100);
$sisa      = (float) $h->grand_total - $dp_nilai;
if ($konsinyasi) {
  $termin_teks = translate('i18n_konsinyasi_titip_jual_ditagih_sesuai');
} elseif ($h->termin === '100' || $dp_persen <= 0) {
  $termin_teks = translate('100%');
} else {
  $termin_teks = 'DP ' . $num($dp_persen, 2) . '% / ' . translate('pelunasan') . $num(100 - $dp_persen, 2) . '%';
}

// Ringkasan pengiriman
$total_qty = 0;
$total_kirim = 0;
foreach ($items as $it) {
  $total_qty += (float) $it->qty;
  $total_kirim += (float) $it->qty_terkirim;
}
$persen_kirim = $total_qty > 0 ? min(100, round($total_kirim / $total_qty * 100)) : 0;

// Pembayaran
$bayar_list  = isset($so['pembayaran']) ? $so['pembayaran'] : array();
$total_bayar = isset($so['total_dibayar']) ? (float) $so['total_dibayar'] : 0;
$kurang_dp   = max(0, $dp_nilai - $total_bayar);
$sisa_tagih  = max(0, $tagihan - $total_bayar);
$bisa_bayar  = !in_array($h->status, array('batal', 'selesai'), true) && $sisa_tagih > 0;

// PPh sudah dipotong di penawaran: grand_total = dasar + PPN - PPh.
// Jadi yang ditagih ke customer = grand_total apa adanya, PPh TIDAK dipotong lagi di SO.
$pph_so       = (float) $h->pph_nominal;
$nominal_awal = $kurang_dp > 0 ? (float) $kurang_dp : (float) $sisa_tagih;
$uang_masuk   = $total_bayar;
$lunas        = $konsinyasi ? ($h->status === 'selesai') : ((float) $h->grand_total > 0 && $sisa_tagih <= 0.005);
$label_jenis = array(
  'dp'        => 'DP',
  'pelunasan' => translate('pelunasan'),
  'pph'       => translate('i18n_pph_data_lama'), // jenis lama, tidak dipakai lagi
  'lainnya'   => translate('lainnya'),
);

// Tombol aksi
$ada_bayar = !empty($bayar_list);
$bisa_batal = in_array($h->status, array('draft', 'confirmed'), true) && $total_kirim <= 0 && !$ada_bayar;
$bisa_ubah  = !in_array($h->status, array('batal', 'selesai'), true);
?>
<style>
  .sod {
    --brand: #2f7a57;
    --brand-dark: #1f5a3f;
    --brand-soft: #eaf4f0;
    --line: #e9edeb;
  }

  .sod .hero {
    background: linear-gradient(135deg, var(--brand), var(--brand-dark));
    color: #fff;
    border-radius: 14px;
    padding: 20px 24px;
  }

  .sod .hero .no-so {
    font-size: 1.5rem;
    font-weight: 700;
    letter-spacing: .01em;
  }

  .sod .hero .meta {
    opacity: .88;
    font-size: .9rem;
  }

  .sod .panel {
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 12px;
  }

  .sod .panel-title {
    font-weight: 600;
    padding: 12px 18px;
    border-bottom: 1px solid var(--line);
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .sod .panel-body {
    padding: 16px 18px;
  }

  .sod .kv {
    display: grid;
    grid-template-columns: 150px 1fr;
    gap: 6px 12px;
    font-size: .9rem;
    margin: 0;
  }

  .sod .kv dt {
    color: #7b857f;
    font-weight: 400;
  }

  .sod .kv dd {
    margin: 0;
    word-break: break-word;
  }

  .sod .item {
    border: 1px solid var(--line);
    border-radius: 12px;
    background: #fff;
    margin-bottom: 14px;
    overflow: hidden;
  }

  .sod .item-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    padding: 14px 18px;
    background: #fafcfb;
    border-bottom: 1px solid var(--line);
  }

  .sod .item-name {
    font-weight: 600;
    font-size: 1.02rem;
  }

  .sod .item-sub {
    color: #7b857f;
    font-size: .85rem;
  }

  .sod .item-total {
    text-align: right;
    white-space: nowrap;
  }

  .sod .item-total .amt {
    font-weight: 700;
    color: var(--brand-dark);
    font-size: 1.05rem;
  }

  .sod .item-body {
    padding: 14px 18px;
  }

  .sod .specs {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
    gap: 12px 18px;
    margin-bottom: 4px;
  }

  .sod .spec .lbl {
    font-size: .78rem;
    color: #7b857f;
  }

  .sod .spec .val {
    font-size: .9rem;
  }

  .sod .block {
    margin-top: 14px;
    padding-top: 12px;
    border-top: 1px dashed var(--line);
  }

  .sod .block-title {
    font-size: .85rem;
    font-weight: 600;
    color: var(--brand-dark);
    margin-bottom: 8px;
  }

  .sod .mini-table {
    width: 100%;
    font-size: .86rem;
  }

  .sod .mini-table th {
    color: #7b857f;
    font-weight: 500;
    padding: 4px 8px 4px 0;
  }

  .sod .mini-table td {
    padding: 4px 8px 4px 0;
  }

  .sod .mini-table .r {
    text-align: right;
  }

  .sod .note {
    background: #f6f8f7;
    border-radius: 8px;
    padding: 8px 12px;
    font-size: .86rem;
    color: #4a5650;
  }

  .sod .sum-row {
    display: flex;
    justify-content: space-between;
    padding: 5px 0;
    font-size: .92rem;
  }

  .sod .sum-grand {
    border-left: 4px solid var(--brand);
    background: #f8faf9;
    border-radius: 8px;
    padding: 12px 16px;
    margin: 12px 0;
  }

  .sod .sum-grand .amt {
    font-size: 1.5rem;
    font-weight: 700;
  }

  .sod .pay-bar {
    display: flex;
    height: 12px;
    border-radius: 6px;
    overflow: hidden;
    background: #e6ebe8;
  }

  .sod .pay-bar .dp {
    background: var(--brand);
  }

  .sod .pay-bar .sisa {
    background: #9fc9b4;
  }

  .sod .pay-legend {
    display: flex;
    justify-content: space-between;
    font-size: .84rem;
    margin-top: 8px;
  }

  .sod .dot {
    display: inline-block;
    width: 9px;
    height: 9px;
    border-radius: 50%;
    margin-right: 6px;
  }

  @media (min-width: 992px) {
    .sod .sticky-side {
      position: sticky;
      top: 16px;
    }
  }

  @media (max-width: 575px) {
    .sod .kv {
      grid-template-columns: 1fr;
      gap: 0;
    }

    .sod .kv dd {
      margin-bottom: 8px;
    }
  }

  .sod .ttd-wrap {
    display: none;
  }

  @media print {

    header,
    .navbar,
    .topbar,
    .main-header,
    .app-header,
    .sidebar,
    #sidebar,
    aside,
    .main-sidebar {
      display: none !important;
    }

    .main-content,
    .content-wrapper,
    #content,
    main {
      margin: 0 !important;
      padding: 0 !important;
      width: 100% !important;
    }

    .sod .no-print,
    .sod .alert {
      display: none !important;
    }

    .sod .hero {
      background: #fff !important;
      color: #000 !important;
      border: 1px solid #000;
    }

    .sod .sticky-side {
      position: static;
    }

    .sod .item,
    .sod .panel {
      break-inside: avoid;
    }

    .sod .ttd-wrap {
      display: block;
      margin-top: 36px;
      break-inside: avoid;
      page-break-inside: avoid;
    }
  }
</style>

<div class="sod container-fluid py-3">

  <?php if ($this->session->flashdata('error')): ?>
    <div class="alert alert-danger"><?= html_escape($this->session->flashdata('error')) ?></div>
  <?php endif; ?>
  <?php if ($this->session->flashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show">
      <i class="bi bi-check-circle me-1"></i><?= html_escape($this->session->flashdata('success')) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="<?= translate('i18n_tutup') ?>"></button>
    </div>
  <?php endif; ?>

  <!-- Judul -->
  <div class="hero mb-3">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
      <div>
        <div class="no-so"><?= html_escape($h->no_so) ?></div>
        <div class="meta mt-1">
          <?= html_escape($h->nama_customer) ?> &nbsp;|&nbsp; <?= translate('tanggal') . ' ' . date('d M Y', strtotime($h->tanggal)) ?>
        </div>
      </div>
      <div class="d-flex align-items-center gap-2 no-print">
        <?php if ($konsinyasi): ?><span class="badge bg-info text-dark fs-6 fw-normal px-3 py-2"><i class="bi bi-box-seam me-1"></i><?= translate('i18n_konsinyasi') ?></span><?php endif; ?>
        <span class="badge bg-<?= $st[0] ?> fs-6 fw-normal px-3 py-2"><?= $st[1] ?></span>
        <a href="<?= site_url('sales_order') ?>" class="btn btn-light btn-sm"><i class="bi bi-arrow-left me-1"></i><?= translate('kembali') ?></a>
        <?php if (in_array($h->status, array('confirmed', 'produksi', 'terkirim', 'selesai'), true)): ?>
          <a href="<?= site_url('pemenuhan/so/' . (int) $h->id) ?>" class="btn btn-warning btn-sm"><i class="bi bi-diagram-3 me-1"></i><?= translate('app_purchasing') ?></a>
        <?php endif; ?>
        <?php if ($konsinyasi && in_array($h->status, array('produksi', 'terkirim', 'selesai'), true)): ?>
          <a href="<?= site_url('konsinyasi/so/' . (int) $h->id) ?>" class="btn btn-info btn-sm"><i class="bi bi-box-seam me-1"></i><?= translate('i18n_barang_titipan') ?></a>
        <?php endif; ?>
        <?php if ($h->status === 'draft'): ?>
          <?= form_open('sales_order/konfirmasi/' . (int) $h->id, array('class' => 'd-inline', 'onsubmit' => "return confirm('" . tj('i18n_konfirmasi_so_ini_setelah_dikonfirmasi') . "')")) ?>
          <button type="submit" class="btn btn-warning btn-sm" <?= $kurang_dp > 0 ? 'disabled title="' . translate('i18n_dp_belum_cukup_catat_pembayaran_dulu') . '"' : '' ?>><i class="bi bi-check2-circle me-1"></i><?= translate('btn_setuju_so') ?></button>
          <?= form_close() ?>
        <?php endif; ?>
        <?php if ($bisa_batal): ?>
          <?= form_open('sales_order/batal/' . (int) $h->id, array('class' => 'd-inline', 'onsubmit' => "return confirm('" . tj('i18n_batalkan_so_ini') . "')")) ?>
          <button type="submit" class="btn btn-outline-light btn-sm"><i class="bi bi-x-circle me-1"></i><?= translate('btn_batal') ?></button>
          <?= form_close() ?>
        <?php endif; ?>
        <?php if (in_array((string) $this->session->userdata('role'), array('super_admin', 'atasan'), true)): ?>
          <?php if ($h->status !== 'batal' && $h->status !== 'draft' && !$konsinyasi && (float) $total_kirim > 0): ?>
            <a href="<?= site_url('so_retur/pilih/' . (int) $h->id) ?>" class="btn btn-outline-light btn-sm"><i class="bi bi-arrow-return-left me-1"></i><?= translate_or('srt_judul', 'Retur barang') ?></a>
          <?php endif; ?>
          <?php if (!$bisa_batal && in_array($h->status, array('confirmed', 'produksi', 'terkirim'), true)): ?>
            <a href="<?= site_url('so_batal/form/' . (int) $h->id) ?>" class="btn btn-outline-light btn-sm"><i class="bi bi-x-octagon me-1"></i><?= translate_or('sob_judul', 'Customer tidak jadi beli') ?></a>
          <?php elseif ($h->status === 'batal'): ?>
            <a href="<?= site_url('so_batal/form/' . (int) $h->id) ?>" class="btn btn-outline-light btn-sm"><i class="bi bi-journal-text me-1"></i><?= translate_or('sob_catatan', 'Catatan pembatalan') ?></a>
          <?php endif; ?>
        <?php endif; ?>
        <?php if ($bisa_ubah): ?>
          <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modal_ubah_info">
            <i class="bi bi-pencil-square me-1"></i><?= translate('update'); ?>
          </button>
        <?php endif; ?>
        <a href="<?= site_url('sales_order/cetak/' . (int) $h->id) ?>" target="_blank" class="btn btn-outline-light btn-sm">
          <i class="bi bi-printer me-1"></i><?= translate('cetak') ?>
        </a>
      </div>
    </div>
  </div>

  <div class="row g-3">

    <!-- Kiri: data order + item -->
    <div class="col-lg-8">

      <div class="panel mb-3">
        <div class="panel-title"><i class="bi bi-info-circle"></i><?= translate('dftr_pesanan_so') ?></div>
        <div class="panel-body">
          <div class="row g-3">
            <div class="col-md-6">
              <dl class="kv">
                <dt><?= translate('pelanggan') ?></dt>
                <dd><?= html_escape($h->nama_customer) ?></dd>
                <dt><?= translate('no_po_pelanggan') ?></dt>
                <dd><?= $isi($h->no_po_customer) ? html_escape($h->no_po_customer) : '<span class="text-muted">' . translate('i18n_tidak_ada') . '</span>' ?></dd>
                <dt><?= translate('dari_penawaran') ?></dt>
                <dd><a href="<?= site_url('penawaran/edit/' . (int) $h->id_penawaran) ?>"><?= translate('a_penawaran') ?></a></dd>
              </dl>
            </div>
            <div class="col-md-6">
              <dl class="kv">
                <dt><?= translate('target_kirim') ?></dt>
                <dd><?= $isi($h->tgl_kirim) ? date('d M Y', strtotime($h->tgl_kirim)) : '<span class="text-muted">' . translate('i18n_belum_ditentukan') . '</span>' ?></dd>
                <dt><?= translate('almt_kirim') ?></dt>
                <dd><?= $isi($h->alamat_kirim) ? $multi($h->alamat_kirim) : '<span class="text-muted">-</span>' ?></dd>
              </dl>
            </div>
            <?php if ($isi($h->catatan)): ?>
              <div class="col-12">
                <div class="note"><i class="bi bi-chat-left-text me-1"></i><?= $multi($h->catatan) ?></div>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Item -->
      <div class="d-flex justify-content-between align-items-center mb-2">
        <h6 class="mb-0"><i class="bi bi-list-ul me-1"></i>(<?= translate('item_list') . ' ' . count($items) ?>)</h6>
        <span class="text-muted small"><?= translate('kirim') . ' ' . $num($total_kirim, 2) ?> <?= translate('dari') . ' ' . $num($total_qty, 2)  . ' ' . translate('satuan') ?> </span>
      </div>

      <?php if (empty($items)): ?>
        <div class="panel">
          <div class="panel-body text-center text-muted py-5">
            <i class="bi bi-inbox fs-2 d-block mb-2"></i><?= translate('d_so') ?>
          </div>
        </div>
      <?php endif; ?>

      <?php $no = 1;
      foreach ($items as $it):
        // var_dump($it);
        $luas_bill  = (float) $it->luas_billing_m2 > 0 ? (float) $it->luas_billing_m2 : (float) $it->luas_m2;
        $ada_books  = $isi($it->books_penutup) || (int) $it->qty_books > 0;
        $ada_instal = (int) $it->qty_instalasi > 0 && (float) $it->harga_m2_instalasi > 0;
        $ada_motor  = $isi($it->tipe_motor) || $isi($it->input_power) || $isi($it->voltage);
        $ada_komp   = $isi($it->komponen) || $isi($it->komponen_kusen) || $isi($it->komponen_daun);
        $aks  = !empty($it->aksesoris) ? $it->aksesoris : array();
        $kaca = !empty($it->kaca) ? $it->kaca : array();

        $total_books  = (float) $it->luas_m2_books * (int) $it->qty_books * (float) $it->harga_m2_books;
        $total_instal = $luas_bill * (float) $it->harga_m2_instalasi * (int) $it->qty_instalasi;
        $total_aks    = 0;
        $total_kaca    = 0;

        // perulangan aksesoris
        foreach ($aks as $a) {
          // var_dump($a);
          $total_aks += (float) $a->total_harga;
        }
        // perulangan kaca
        foreach ($kaca as $k) {
          // var_dump($k);
          $total_kaca += (float) $k->total_harga;
        }

        $qty_it   = (float) $it->qty;
        $kirim_it = (float) $it->qty_terkirim;
        $pct_it   = $qty_it > 0 ? min(100, round($kirim_it / $qty_it * 100)) : 0;
      ?>
        <div class="item">
          <div class="item-head">
            <div>
              <div class="item-name"><?= $no++ ?>. <?= html_escape($it->jenis_item) ?></div>
              <div class="item-sub">
                <?= $num($it->qty, 2)  . ' ' . translate('satuan') ?>
                <?php if ($isi($it->warna)): ?> &middot; <?= html_escape($it->warna) ?><?php endif; ?>
                <?php
                $sumber_lbl = array('produksi' => translate('i18n_produksi_sendiri'), 'beli' => translate('i18n_beli_gudang'), 'dropship' => translate('i18n_dropship'));
                if (!empty($it->sumber) && isset($sumber_lbl[$it->sumber])): ?>
                  &middot; <span class="badge text-bg-light fw-normal"><?= $sumber_lbl[$it->sumber] ?></span>
                <?php endif; ?>
              </div>
            </div>
            <div class="item-total">
              <div class="amt"><?= $rp($it->total_harga) ?></div>
              <!-- <div class="item-sub"><?= translate('i18n_total_item') ?></div> -->
            </div>
          </div>

          <div class="item-body">
            <div class="specs">
              <div class="spec">
                <div class="lbl"><?= translate('l*t') ?></div>
                <?php list($uk_l, $uk_t) = $ukuran_tampil($it); ?>
                <div class="val"><?= $num($uk_l) ?> x <?= $num($uk_t) ?> mm</div>
              </div>


              <?php if ((float) $it->luas_billing_m2 > 0 && (float) $it->luas_billing_m2 != (float) $it->luas_m2): ?>
                <div class="spec">
                  <div class="lbl"><?= translate('t_luas') ?></div>
                  <div class="val"><?= $num($it->luas_billing_m2, 4) ?> m&sup2;</div>
                </div>
              <?php endif; ?>
              <div class="spec">
                <div class="lbl"><?= translate('harga') ?></div>
                <div class="val"><?= $rp($it->harga_unit) ?></div>
              </div>
              <?php if ($isi($it->finishing)): ?>
                <div class="spec">
                  <div class="lbl"><?= translate('finishing') ?></div>
                  <div class="val"><?= html_escape($it->finishing) ?></div>
                </div>
              <?php endif; ?>
              <?php if ($isi($it->komponen)): ?>
                <div class="spec">
                  <div class="lbl"><?= translate('komponen') ?></div>
                  <div class="val"><?= html_escape($it->komponen) ?></div>
                </div>
              <?php endif; ?>
              <?php if ($isi($it->keterangan)): ?>
                <div class="spec">
                  <div class="lbl"><?= translate('deskripsi') ?></div>
                  <div class="val"><?= $multi($it->keterangan) ?></div>
                </div>
              <?php endif; ?>
              <?php if ($isi($it->komponen_kusen)): ?>
                <div class="spec">
                  <div class="lbl"><?= translate('kusen') ?></div>
                  <div class="val"><?= html_escape($it->komponen_kusen) ?></div>
                </div>
              <?php endif; ?>
              <?php if ($isi($it->komponen_daun)): ?>
                <div class="spec">
                  <div class="lbl"><?= translate('daun') ?></div>
                  <div class="val"><?= html_escape($it->komponen_daun) ?></div>
                </div>
              <?php endif; ?>
            </div>



            <?php if ($ada_motor): ?>
              <div class="block">
                <div class="block-title"><i class="bi bi-gear me-1"></i><?= translate('motor') ?></div>
                <div class="specs">
                  <?php if ($isi($it->tipe_motor)): ?><div class="spec">
                      <div class="lbl"><?= translate('tipe') ?></div>
                      <div class="val"><?= html_escape($it->tipe_motor) ?></div>
                    </div><?php endif; ?>
                  <?php if ($isi($it->input_power)): ?><div class="spec">
                      <div class="lbl"><?= translate('daya') ?></div>
                      <div class="val"><?= html_escape($it->input_power) ?></div>
                    </div><?php endif; ?>
                  <?php if ($isi($it->voltage)): ?><div class="spec">
                      <div class="lbl"><?= translate('tegangan') ?></div>
                      <div class="val"><?= html_escape($it->voltage) ?></div>
                    </div><?php endif; ?>
                </div>
              </div>
            <?php endif; ?>

            <?php if ($ada_books): ?>
              <div class="block">
                <div class="block-title"><i class="bi bi-layers me-1"></i><?= translate('books_penutup') ?></div>
                <?php if ($isi($it->books_penutup)): ?><div class="mb-2 small"><?= $multi($it->books_penutup) ?></div><?php endif; ?>
                <?php if ((int) $it->qty_books > 0): ?>
                  <table class="mini-table">
                    <tr>
                      <th><?= translate('ukuran') ?></th>
                      <th class="r"><?= translate('luas') ?></th>
                      <th class="r"><?= translate('qty') ?></th>
                      <th class="r"><?= translate('harga') ?> / m&sup2;</th>
                      <th class="r"><?= translate('subtotal') ?></th>
                    </tr>
                    <tr>
                      <td><?= $num($it->lebar_m2_books) ?> x <?= $num($it->tinggi_m2_books) ?> mm</td>
                      <td class="r"><?= $num($it->luas_m2_books, 4) ?> m&sup2;</td>
                      <td class="r"><?= (int) $it->qty_books ?></td>
                      <td class="r"><?= $rp($it->harga_m2_books) ?></td>
                      <td class="r fw-semibold"><?= $rp($total_books) ?></td>
                    </tr>
                  </table>
                <?php endif; ?>
              </div>
            <?php endif; ?>

            <?php if ($isi($it->kelengkapan)): ?>
              <div class="block">
                <div class="block-title"><i class="bi bi-check2-square me-1"></i><?= translate('kelengkapan') ?></div>
                <div class="small"><?= $multi($it->kelengkapan) ?></div>
              </div>
            <?php endif; ?>

            <?php if ($ada_instal): ?>
              <div class="block">
                <div class="block-title"><i class="bi bi-tools me-1"></i><?= translate('b_instalasi') ?></div>
                <table class="mini-table">
                  <tr>
                    <th><?= translate('luas') ?></th>
                    <th class="r"><?= translate('qty') ?></th>
                    <th class="r"><?= translate('harga') ?> / m&sup2;</th>
                    <th class="r"><?= translate('subtotal') ?></th>
                  </tr>
                  <tr>
                    <td><?= $num($luas_bill, 4) ?> m&sup2;</td>
                    <td class="r"><?= (int) $it->qty_instalasi ?></td>
                    <td class="r"><?= $rp($it->harga_m2_instalasi) ?></td>
                    <td class="r fw-semibold"><?= $rp($total_instal) ?></td>
                  </tr>
                </table>
              </div>
            <?php endif; ?>

            <?php if (!empty($aks)): ?>
              <div class="block">
                <div class="block-title"><i class="bi bi-plus-square me-1"></i><?= translate('aksesoris') ?> (<?= count($aks) ?>)</div>
                <table class="mini-table">
                  <tr>
                    <th><?= translate('nama') ?></th>
                    <th class="r"><?= translate('qty') ?></th>
                    <th class="r"><?= translate('harga') ?></th>
                    <th class="r"><?= translate('subtotal') ?></th>
                  </tr>
                  <?php foreach ($aks as $a): ?>
                    <tr>
                      <td><?= html_escape($a->nama) ?></td>
                      <td class="r"><?= (int) $a->qty ?></td>
                      <td class="r"><?= $rp($a->harga) ?></td>
                      <td class="r fw-semibold"><?= $rp($a->total_harga) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </table>
              </div>
            <?php endif; ?>

            <?php if (!empty($kaca)): ?>
              <div class="block">
                <div class="block-title"><i class="bi bi-plus-square me-1"></i><?= translate('B_detail_kaca') ?> (<?= count($kaca) ?>)</div>
                <table class="mini-table">
                  <tr>
                    <th><?= translate('nama') ?></th>
                    <th class="r"><?= translate('qty') ?></th>
                    <th class="r"><?= translate('harga') ?></th>
                    <th class="r"><?= translate('subtotal') ?></th>
                  </tr>
                  <?php foreach ($kaca as $k): ?>
                    <tr>
                      <td><?= html_escape($k->nama) ?></td>
                      <td class="r"><?= (int) $k->luas ?></td>
                      <td class="r"><?= $rp($k->harga) ?></td>
                      <td class="r fw-semibold"><?= $rp($k->total_harga) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </table>
              </div>
            <?php endif; ?>

            <!-- Progres kirim per item -->
            <div class="block">
              <div class="d-flex justify-content-between small mb-1">

              </div>
              <div class="progress" style="height:6px" role="progressbar" aria-valuenow="<?= $pct_it ?>" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar bg-success" style="width: <?= $pct_it ?>%"></div>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Kanan: ringkasan + pembayaran -->
    <div class="col-lg-4">
      <div class="sticky-side">

        <div class="panel mb-3">
          <div class="panel-title"><i class="bi bi-receipt"></i><?= translate('R_biaya') ?></div>
          <div class="panel-body">
            <div class="sum-row"><span><?= translate('subtotal') ?></span><span><?= $rp($h->subtotal) ?></span></div>
            <?php if ((float) $h->biaya_pasang > 0): ?>
              <div class="sum-row"><span><?= translate('rp_pasang') ?></span><span><?= $rp($h->biaya_pasang) ?></span></div>
            <?php endif; ?>
            <?php if ((float) $h->biaya_ongkir > 0): ?>
              <div class="sum-row"><span></span><span><?= translate('rp_pengiriman') . ' ' . $rp($h->biaya_ongkir) ?></span></div>
            <?php endif; ?>
            <?php if ((float) $h->ppn_persen > 0): ?>
              <div class="sum-row"><span><?= translate('ppn') . ' ' . $num($h->ppn_persen, 2) ?>%</span><span><?= $rp($h->ppn_nominal) ?></span></div>
            <?php endif; ?>
            <?php if ((float) $h->pph_persen > 0): ?>
              <div class="sum-row"><span><?= translate('pph') . ' ' . $num($h->pph_persen, 2) ?>% <small class="text-muted"><?= translate('i18n_dipotong_customer_2') ?></small></span><span>- <?= $rp($h->pph_nominal) ?></span></div>
            <?php endif; ?>
            <div class="sum-grand">
              <div class="small text-muted"><?= translate('grand_total') ?></div>
              <div class="amt"><?= $rp($h->grand_total) ?></div>
            </div>
            <div class="small text-muted"><i class="bi bi-lock me-1"></i><?= translate('lbl_gt_so') ?></div>
          </div>
        </div>

        <div class="panel mb-3">
          <div class="panel-title"><i class="bi bi-wallet2"></i><?= translate('pembayaran') ?>
            <?php if (!empty($h->id_customer) && in_array((string) $this->session->userdata('role'), array('super_admin', 'atasan', 'finance'), true)): ?>
              <a href="<?= site_url('piutang/customer/' . (int) $h->id_customer) ?>" class="ms-auto small fw-normal text-decoration-none"><i class="bi bi-person-vcard me-1"></i><?= translate('i18n_kartu_piutang_2') ?></a>
            <?php endif; ?>
          </div>
          <div class="panel-body">
            <div class="fw-semibold mb-2"><?= $termin_teks ?></div>
            <?php if ($dp_persen > 0): ?>
              <div class="pay-bar" aria-hidden="true">
                <div class="dp" style="width: <?= $dp_persen ?>%"></div>
                <div class="sisa" style="width: <?= 100 - $dp_persen ?>%"></div>
              </div>
              <div class="pay-legend">
                <div><span class="dot" style="background:#2f7a57"></span><?= translate('i18n_dp') ?><br><strong><?= $rp($dp_nilai) ?></strong></div>
                <div class="text-end"><span class="dot" style="background:#9fc9b4"></span><?= translate('pelunasan') ?><br><strong><?= $rp($sisa) ?></strong></div>
              </div>
            <?php endif; ?>

            <div class="block">
              <?php if ($konsinyasi): ?>
                <div class="sum-row"><span><?= translate('i18n_nilai_barang_dititip') ?></span><span><?= $rp($h->grand_total) ?></span></div>
                <div class="sum-row"><span><?= translate('i18n_tagihan_barang_laku') ?></span><strong><?= $rp($tagihan) ?></strong></div>
              <?php endif; ?>
              <div class="sum-row"><span><?= translate('i18n_uang_diterima') ?></span><strong><?= $rp($uang_masuk) ?></strong></div>

              <div class="sum-row"><span><?= translate('lbl_tagihan') ?></span>
                <?php if ($lunas): ?>
                  <span class="badge bg-success"><?= translate('i18n_lunas_2') ?></span>
                <?php elseif ($konsinyasi && $sisa_tagih <= 0.005): ?>
                  <span class="text-muted small"><?= translate('i18n_menunggu_laporan_laku') ?></span>
                <?php else: ?>
                  <strong><?= $rp($sisa_tagih) ?></strong>
                <?php endif; ?>
              </div>

              <?php if ($pph_so > 0): ?>
                <div class="note mt-2"><i class="bi bi-info-circle me-1"></i><?= translate('i18n_grand_total_sudah_dipotong_pph') ?> <?= $num($h->pph_persen, 2) ?>% (<?= $rp($pph_so) ?><?= translate('i18n_dari_penawaran_customer_cukup_membayar') ?></div>
              <?php endif; ?>
              <?php if ($h->status === 'draft'): ?>
                <?php if ($kurang_dp > 0): ?>
                  <div class="note mt-2"><i class="bi bi-exclamation-circle me-1"></i><?= translate('info_dp') ?> <strong><?= $rp($kurang_dp) ?></strong><?= translate('i18n_so_belum_bisa_dikonfirmasi') ?></div>
                <?php else: ?>
                  <div class="note mt-2"><i class="bi bi-check-circle me-1"></i><?= translate('info_pelunasan_so') ?></div>
                <?php endif; ?>
              <?php endif; ?>
            </div>

            <?php if (!empty($bayar_list)): ?>
              <div class="block">
                <div class="block-title"><?= translate('lbl_riwayat_pembayaran') ?></div>
                <table class="mini-table">
                  <?php foreach ($bayar_list as $b): ?>
                    <tr>
                      <td>
                        <?= date('d M Y', strtotime($b->tanggal)) ?>
                        <div class="text-muted small"><?= html_escape(isset($label_jenis[$b->jenis]) ? $label_jenis[$b->jenis] : strtoupper($b->jenis)) ?><?= $isi($b->metode) ? ' · ' . html_escape($b->metode) : '' ?><?= $isi($b->no_referensi) ? ' · ' . html_escape($b->no_referensi) : '' ?></div>
                      </td>
                      <td class="r fw-semibold"><?= $rp($b->nominal) ?></td>
                      <td class="r no-print">
                        <?php if (in_array($h->status, array('draft', 'confirmed'), true)): ?>
                          <?= form_open('sales_order/hapus_bayar/' . (int) $b->id, array('class' => 'd-inline', 'onsubmit' => "return confirm('" . tj('i18n_hapus_pembayaran_ini') . "')")) ?>
                          <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-1" title="<?= translate('hapus') ?>"><i class="bi bi-trash"></i></button>
                          <?= form_close() ?>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </table>
              </div>
            <?php endif; ?>

            <?php if ($bisa_bayar): ?>
              <div class="block no-print">
                <button class="btn btn-sm btn-success w-100" type="button" data-bs-toggle="collapse" data-bs-target="#form_bayar">
                  <i class="bi bi-plus-lg me-1"></i><?= translate('btn_ctat_pembyaran') ?>
                </button>
                <div class="collapse mt-3" id="form_bayar">
                  <?= form_open('sales_order/bayar/' . (int) $h->id) ?>
                  <div class="row g-2">
                    <div class="col-6">
                      <label class="form-label small mb-1"><?= translate('tanggal') ?></label>
                      <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-6">
                      <label class="form-label small mb-1"><?= translate('jenis') ?></label>
                      <select name="jenis" id="bayar_jenis" class="form-select form-select-sm">
                        <?php /* Pilihan jenis pembayaran: DP, Pelunasan, Lainnya (selalu tiga) */ ?>
                        <option value="dp" <?= $kurang_dp > 0 ? 'selected' : '' ?>><?= translate('i18n_dp') ?></option>
                        <option value="pelunasan" <?= $kurang_dp > 0 ? '' : 'selected' ?>><?= translate('pelunasan') ?></option>
                        <option value="lainnya"><?= translate('lainnya') ?></option>
                      </select>
                    </div>
                    <div class="col-12">
                      <label class="form-label small mb-1"><?= translate('nominal(rp)') ?></label>
                      <input type="number" name="nominal" id="bayar_nominal" class="form-control form-control-sm" min="1" step="0.01"
                        max="<?= (float) $sisa_tagih ?>" value="<?= (float) $nominal_awal ?>" required>
                    </div>
                    <div class="col-6">
                      <label class="form-label small mb-1"><?= translate('metode') ?></label>
                      <input type="text" name="metode" class="form-control form-control-sm" maxlength="50" placeholder="<?= translate('i18n_transfer_tunai') ?>">
                    </div>
                    <div class="col-6">
                      <label class="form-label small mb-1"><?= translate('no.referensi') ?></label>
                      <input type="text" name="no_referensi" class="form-control form-control-sm" maxlength="100">
                    </div>
                    <div class="col-12">
                      <input type="text" name="catatan" class="form-control form-control-sm" maxlength="255" placeholder="<?= html_escape(translate('catatan')) ?>">
                    </div>
                    <div class="col-12 d-grid">
                      <button type="submit" class="btn btn-sm btn-success"><?= translate('button_save') ?></button>
                    </div>
                  </div>
                  <?= form_close() ?>
                </div>
              </div>
            <?php endif; ?>
          </div>
        </div>



        <!-- Tanda tangan (hanya tampil saat cetak) -->
        <div class="ttd-wrap">
          <div class="row text-center">
            <div class="col-6">
              <div><?= translate('i18n_keuangan') ?></div>
              <div style="height:80px"></div>
              <div style="border-top:1px solid #000; width:70%; margin:0 auto; padding-top:4px">
                (&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;)
              </div>
              <div class="small"><?= translate('i18n_pihak_keuangan') ?></div>
            </div>
            <div class="col-6">
              <div><?= translate('i18n_menyetujui') ?></div>
              <div style="height:80px"></div>
              <div style="border-top:1px solid #000; width:70%; margin:0 auto; padding-top:4px">
                (&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;)
              </div>
              <div class="small"><?= translate('i18n_atasan') ?></div>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>
</div>
<?php if ($bisa_ubah): ?>
  <!-- Modal: ubah No. PO customer, target kirim & catatan -->
  <div class="modal fade" id="modal_ubah_info" tabindex="-1" aria-labelledby="judul_ubah_info" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <?= form_open('sales_order/ubah_info/' . (int) $h->id) ?>
        <div class="modal-header">
          <h5 class="modal-title" id="judul_ubah_info"><i class="bi bi-pencil-square me-1"></i><?= translate('update') ?> <?= html_escape($h->no_so) ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= translate('i18n_tutup') ?>"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label"><?= translate('i18n_tanggal_so') ?></label>
            <input type="date" name="tanggal" id="ubah_tgl_so" class="form-control" max="<?= date('Y-m-d') ?>"
              value="<?= date('Y-m-d', strtotime($h->tanggal)) ?>"
              data-tgl-lama="<?= date('Y-m-d', strtotime($h->tanggal)) ?>"
              data-no-lama="<?= html_escape($h->no_so) ?>"
              data-no-urut="<?= (int) ($h->no_urut ?? 0) ?>">
            <div class="form-text" id="info_no_so_baru"><?= translate('i18n_nomor_so') ?> <strong><?= html_escape($h->no_so) ?></strong></div>
          </div>
          <div class="mb-3">
            <label class="form-label"><?= translate('no_po_pelanggan') ?></label>
            <input type="text" name="no_po_customer" class="form-control" maxlength="50"
              value="<?= html_escape((string) $h->no_po_customer) ?>">
          </div>
          <div class="mb-3">
            <label class="form-label"><?= translate('target_kirim') ?></label>
            <input type="date" name="tgl_kirim" class="form-control"
              value="<?= $isi($h->tgl_kirim) ? date('Y-m-d', strtotime($h->tgl_kirim)) : '' ?>">
          </div>
          <div class="mb-1">
            <label class="form-label"><?= translate('catatan') ?></label>
            <textarea name="catatan" class="form-control" rows="3"><?= html_escape((string) $h->catatan) ?></textarea>
          </div>
          <div class="form-text"><i class="bi bi-lock me-1"></i><?= translate('i18n_item_harga_termin_dan_grand_total_tidak') ?></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= translate('btn_batal') ?></button>
          <button type="submit" class="btn btn-primary"><?= translate('button_save') ?></button>
        </div>
        <?= form_close() ?>
      </div>
    </div>
  </div>
  <script>
    // Preview nomor SO kalau tanggal SO diubah (urut/SO-OPJI/BULAN/TAHUN)
    (function () {
      var inp = document.getElementById('ubah_tgl_so');
      var info = document.getElementById('info_no_so_baru');
      if (!inp || !info) return;
      function esc(t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; }
      inp.addEventListener('change', function () {
        var lama = inp.dataset.noLama, v = inp.value;
        if (!v || v === inp.dataset.tglLama) { info.innerHTML = '<?= tj('i18n_nomor_so') ?> <strong>' + esc(lama) + '</strong>'; return; }
        var thnBaru = v.substr(0, 4), blnBaru = v.substr(5, 2);
        var thnLama = inp.dataset.tglLama.substr(0, 4);
        var urut = parseInt(inp.dataset.noUrut, 10) || 0;
        if (thnBaru === thnLama && urut > 0) {
          var baru = (urut < 10 ? '0' : '') + urut + '/SO-OPJI/' + blnBaru + '/' + thnBaru;
          info.innerHTML = baru === lama
            ? '<?= tj('i18n_nomor_so_tetap') ?> <strong>' + esc(lama) + '</strong>'
            : '<?= tj('i18n_nomor_so_akan_berubah') ?> ' + esc(lama) + ' &rarr; <strong>' + esc(baru) + '</strong>';
        } else {
          info.innerHTML = '<?= tj('i18n_tahun_berbeda_so_akan_mendapat') ?> <strong><?= tj('i18n_nomor_urut_baru_di_tahun') ?> ' + esc(thnBaru) + '</strong>.';
        }
      });
    })();
  </script>
<?php endif; ?>

<?php if ($bisa_bayar): ?>
  <script>
    // Nominal otomatis: DP -> kekurangan DP, lainnya -> sisa tagihan
    (function () {
      var jenis = document.getElementById('bayar_jenis');
      var nominal = document.getElementById('bayar_nominal');
      if (!jenis || !nominal) { return; }
      var sisaTagih = <?= json_encode((float) $sisa_tagih) ?>;
      var kurangDp = <?= json_encode((float) $kurang_dp) ?>;
      jenis.addEventListener('change', function () {
        nominal.value = this.value === 'dp' && kurangDp > 0 ? kurangDp : sisaTagih;
      });
    })();
  </script>
<?php endif; ?>
