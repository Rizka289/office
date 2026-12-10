<?php defined('BASEPATH') or exit('No direct script access allowed');
$this->load->view('komisi/_style');
$this->load->view('komisi/_flash');
$rp = function ($n) { return 'Rp ' . number_format((float) $n, 0, ',', '.'); };
$num = function ($n) { return rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ','); };
?>
<div class="kms-page container-fluid py-3" style="max-width:900px">
  <a href="<?= site_url('sales_order/detail/' . (int) $so->id); ?>" class="btn btn-sm btn-outline-secondary mb-3"><i class="bi bi-arrow-left me-1"></i><?= html_escape($so->no_so); ?></a>

  <div class="card-box mb-3">
    <h6 class="fw-bold mb-1"><i class="bi bi-arrow-return-left me-1"></i><?= translate_or('srt_pilih', 'Pilih surat jalan yang barangnya diretur') ?></h6>
    <div class="text-muted small mb-3"><?= translate_or('srt_tagihan', 'Tagihan SO sekarang') ?>: <b><?= $rp($so->grand_total); ?></b></div>
    <?php if (!$sj_list): ?>
      <div class="text-muted small"><?= translate_or('srt_kosong', 'Tidak ada surat jalan gudang yang aktif untuk SO ini.') ?></div>
    <?php endif; ?>
    <?php foreach ($sj_list as $s): ?>
      <div class="border rounded p-2 mb-2 d-flex justify-content-between align-items-start gap-2 flex-wrap">
        <div class="small">
          <b><?= html_escape($s->no_sj); ?></b> · <?= date('d/m/Y', strtotime($s->tanggal)); ?>
          <ul class="mb-0 mt-1">
            <?php foreach ($s->items as $it): ?><li><?= html_escape($it->nama); ?> — <?= $num($it->qty_sj); ?> <?= translate_or('satuan', 'unit') ?></li><?php endforeach; ?>
          </ul>
        </div>
        <a href="<?= site_url('so_retur/form/' . (int) $s->id); ?>" class="btn btn-sm btn-warning"><?= translate_or('srt_retur_btn', 'Retur dari SJ ini') ?></a>
      </div>
    <?php endforeach; ?>
  </div>

  <?php if ($riwayat): ?>
    <div class="card-box">
      <h6 class="fw-bold mb-2"><i class="bi bi-clock-history me-1"></i><?= translate_or('srt_riwayat', 'Riwayat retur') ?></h6>
      <?php foreach ($riwayat as $r): ?>
        <div class="small border-bottom pb-2 mb-2">
          <b><?= date('d/m/Y H:i', strtotime($r->dibuat_at)); ?></b> · SJ <?= html_escape((string) $r->no_sj); ?> · <?= html_escape($r->alasan); ?><br>
          <?php foreach ($r->items as $i): ?><span class="me-2">• <?= html_escape($i->nama); ?> × <?= $num($i->qty); ?> (<?= $i->kondisi; ?>, <?= $rp($i->nilai); ?>)</span><?php endforeach; ?><br>
          <?= translate_or('srt_tagihan_turun', 'Tagihan') ?> <?= $rp($r->grand_total_sebelum); ?> → <b><?= $rp($r->grand_total_sesudah); ?></b>
          <?php if ((float) $r->kelebihan_bayar > 0): ?> · <?= translate_or('srt_lebih', 'kelebihan bayar') ?> <?= $rp($r->kelebihan_bayar); ?> → <b class="text-uppercase"><?= html_escape((string) $r->penanganan); ?></b><?php endif; ?>
          <?php if ($r->peringatan): ?><div class="text-danger"><i class="bi bi-exclamation-triangle me-1"></i><?= nl2br(html_escape($r->peringatan)); ?></div><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
