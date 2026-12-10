<?php defined('BASEPATH') or exit('No direct script access allowed');
$this->load->view('komisi/_style');
$this->load->view('komisi/_flash');
$so = $r['so'];
$rp = function ($n) { return 'Rp ' . number_format((float) $n, 0, ',', '.'); };
$blokir = !empty($r['sj_dropship']);
$sudah_batal = $so->status === 'batal';
?>
<div class="kms-page container-fluid py-3" style="max-width:860px">
  <a href="<?= site_url('sales_order/detail/' . (int) $so->id); ?>" class="btn btn-sm btn-outline-secondary mb-3"><i class="bi bi-arrow-left me-1"></i><?= translate_or('sob_kembali', 'Kembali ke SO') ?> <?= html_escape($so->no_so); ?></a>

  <?php if ($info): ?>
    <div class="card-box mb-3">
      <h6 class="fw-bold"><i class="bi bi-x-octagon me-1"></i><?= translate_or('sob_catatan', 'Catatan pembatalan') ?></h6>
      <div class="small mb-2"><?= date('d/m/Y H:i', strtotime($info->dibatalkan_at)); ?> · <?= translate_or('sob_alasan', 'Alasan') ?>: <b><?= html_escape($info->alasan); ?></b></div>
      <?php if ((float) $info->nominal_dibayar > 0): ?>
        <div class="small mb-2"><?= translate_or('sob_dp', 'Pembayaran customer') ?> <b><?= $rp($info->nominal_dibayar); ?></b> →
          <b class="text-uppercase"><?= html_escape((string) $info->penanganan_dp); ?></b><?= $info->catatan_dp ? ' · ' . html_escape($info->catatan_dp) : ''; ?></div>
      <?php endif; ?>
      <?php if ($info->langkah): ?><div class="small text-muted mb-1"><?= translate_or('sob_langkah', 'Dibatalkan otomatis') ?>:<br><?= nl2br(html_escape($info->langkah)); ?></div><?php endif; ?>
      <?php if ($info->peringatan): ?><div class="small text-danger"><i class="bi bi-exclamation-triangle me-1"></i><?= nl2br(html_escape($info->peringatan)); ?></div><?php endif; ?>
    </div>
  <?php elseif (!$r['boleh']): ?>
    <div class="alert alert-secondary"><?= translate_or('sob_tidak_bisa', 'SO berstatus') ?> "<?= html_escape($so->status); ?>" <?= translate_or('sob_tidak_bisa2', 'tidak bisa dibatalkan dari halaman ini.') ?></div>
  <?php else: ?>

  <div class="card-box mb-3">
    <h6 class="fw-bold mb-1"><i class="bi bi-list-check me-1"></i><?= translate_or('sob_akan', 'Yang akan terjadi jika SO dibatalkan') ?></h6>
    <div class="text-muted small mb-3"><?= html_escape($so->no_so); ?> · <?= html_escape((string) ($so->nama_customer ?? '')); ?></div>

    <?php if ($blokir): ?>
      <div class="alert alert-danger small"><i class="bi bi-slash-circle me-1"></i><?= translate_or('sob_dropship', 'Ada surat jalan dropship (supplier mengirim langsung ke customer). Tidak bisa dibalik otomatis. Selesaikan dulu dengan supplier.') ?>
        (<?= html_escape(implode(', ', array_map(function ($s) { return $s->no_sj; }, $r['sj_dropship']))); ?>)</div>
    <?php endif; ?>

    <ul class="small mb-3">
      <?php foreach ($r['sj_gudang'] as $s): ?><li><b>SJ <?= html_escape($s->no_sj); ?></b> <?= translate_or('sob_sj', 'dibatalkan: barang kembali ke stok / siap kirim, qty terkirim berkurang') ?></li><?php endforeach; ?>
      <?php if ($r['alokasi']): ?><li><?= count($r['alokasi']); ?> <?= translate_or('sob_alokasi', 'alokasi stok dilepas (kembali tersedia)') ?></li><?php endif; ?>
      <?php foreach ($r['spk_batal'] as $s): ?><li><b>SPK <?= html_escape($s->no_spk); ?></b> (<?= html_escape($s->status); ?>) <?= translate_or('sob_spk', 'dibatalkan') ?></li><?php endforeach; ?>
      <?php foreach ($r['po_batal'] as $p): ?><li><b>PO <?= html_escape($p->no_po); ?></b> (<?= html_escape($p->status); ?>) <?= translate_or('sob_po', 'dibatalkan') ?><?= $p->status === 'dipesan' ? ' — <span class="text-danger">' . translate_or('sob_po_dipesan', 'sudah dipesan, beri tahu supplier') . '</span>' : ''; ?></li><?php endforeach; ?>
      <?php if (!$r['sj_gudang'] && !$r['alokasi'] && !$r['spk_batal'] && !$r['po_batal']): ?><li class="text-muted"><?= translate_or('sob_kosong', 'Belum ada surat jalan, alokasi, SPK, atau PO yang aktif.') ?></li><?php endif; ?>
      <li><?= translate_or('sob_so_batal', 'Status SO menjadi "batal"; penawarannya bisa dipakai lagi.') ?></li>
    </ul>

    <?php if ($r['spk_jadi'] || $r['po_tahan']): ?>
      <div class="alert alert-warning small mb-0">
        <b><i class="bi bi-exclamation-triangle me-1"></i><?= translate_or('sob_tidak_otomatis', 'Tidak dibatalkan otomatis, perlu diputuskan manual:') ?></b>
        <ul class="mb-0 mt-1">
          <?php foreach ($r['spk_jadi'] as $s): ?><li>SPK <?= html_escape($s->no_spk); ?> <?= translate_or('sob_spk_jadi', 'sudah selesai (barang jadi): simpan jadi stok atau jual ke customer lain') ?></li><?php endforeach; ?>
          <?php foreach ($r['po_tahan'] as $p): ?><li>PO <?= html_escape($p->no_po); ?> (<?= html_escape($p->status); ?><?= $p->diterima > 0 ? ', ' . translate_or('sob_po_terima', 'barang sudah diterima') : ''; ?><?= (float) $p->total_bayar > 0 ? ', ' . translate_or('sob_po_bayar', 'sudah dibayar ke supplier') : ''; ?>)</li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>
  </div>

  <?= form_open('so_batal/proses/' . (int) $so->id, array('onsubmit' => "return confirm('" . js_esc(translate_or('sob_yakin', 'Batalkan SO ini? Surat jalan, SPK dan PO terkait ikut dibatalkan.')) . "')")); ?>
  <div class="card-box mb-3">
    <div class="mb-3">
      <label class="form-label fw-semibold"><?= translate_or('sob_alasan', 'Alasan pembatalan') ?> *</label>
      <textarea name="alasan" class="form-control" rows="2" maxlength="500" required placeholder="<?= translate_or('sob_contoh', 'mis. Customer membatalkan pembelian karena proyeknya ditunda') ?>"></textarea>
    </div>

    <?php if ((float) $r['dibayar'] > 0): ?>
      <div class="mb-3">
        <label class="form-label fw-semibold"><?= translate_or('sob_dp_judul', 'Customer sudah membayar') ?> <?= $rp($r['dibayar']); ?> — <?= translate_or('sob_dp_tanya', 'bagaimana penanganannya?') ?> *</label>
        <div class="small">
          <label class="d-block"><input type="radio" class="form-check-input" name="penanganan" value="refund" required> <b>Refund</b> — <?= translate_or('sob_refund', 'dikembalikan ke customer (Finance memproses pengembalian dana)') ?></label>
          <label class="d-block"><input type="radio" class="form-check-input" name="penanganan" value="hangus"> <b><?= translate_or('sob_hangus', 'Hangus') ?></b> — <?= translate_or('sob_hangus2', 'tidak dikembalikan (sesuai kesepakatan, mis. biaya produksi sudah berjalan)') ?></label>
          <label class="d-block"><input type="radio" class="form-check-input" name="penanganan" value="kredit"> <b><?= translate_or('sob_kredit', 'Kredit') ?></b> — <?= translate_or('sob_kredit2', 'disimpan untuk pesanan berikutnya') ?></label>
        </div>
        <input type="text" name="catatan_dp" class="form-control form-control-sm mt-2" maxlength="255" placeholder="<?= translate_or('sob_catatan_dp', 'Catatan (mis. nominal refund, no. rekening, kesepakatan)') ?>">
        <div class="text-muted small mt-1"><i class="bi bi-info-circle me-1"></i><?= translate_or('sob_ket_bayar', 'Catatan pembayaran customer tidak dihapus (jejak keuangan tetap). Pengembalian dana dilakukan Finance.') ?></div>
      </div>
    <?php endif; ?>

    <label class="small d-block mb-3"><input type="checkbox" class="form-check-input" name="paham" value="1" required>
      <?= translate_or('sob_paham', 'Saya paham pembatalan ini tidak bisa dibatalkan lagi, dan barang fisik sudah/akan dikembalikan ke gudang.') ?></label>
    <button type="submit" class="btn btn-danger" <?= $blokir ? 'disabled' : ''; ?>><i class="bi bi-x-octagon me-1"></i><?= translate_or('sob_btn', 'Batalkan SO') ?></button>
  </div>
  <?= form_close(); ?>
  <?php endif; ?>
</div>
