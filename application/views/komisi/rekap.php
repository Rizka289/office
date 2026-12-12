<?php defined('BASEPATH') or exit('No direct script access allowed');

$rp = function ($n) {
    return 'Rp ' . number_format((float) $n, 0, ',', '.');
};
$pct = function ($n) {
    return rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',') . '%';
};
$qs_periode = array('periode' => $p['periode'], 'dari' => $p['form_dari'], 'sampai' => $p['form_sampai']);
?>
<?php $this->load->view('komisi/_style'); ?>

<div class="kms-page container-fluid py-3">
  <?php $this->load->view('komisi/_flash', array('ada_pemilik' => $ada_pemilik)); ?>

  <?php $this->load->view('komisi/_periode', array('p' => $p, 'url_dasar' => 'komisi/rekap')); ?>

  <div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
      <div class="kpi-card"><div class="kpi-icon bg-a"><i class="bi bi-cart-check"></i></div>
        <div><div class="fw-bold fs-5"><?= $rp($total['omzet']); ?></div>
          <div class="text-muted small"><?= translate_or('kms_total_penjualan_sales_dpp', 'Total penjualan semua sales (tanpa PPN)') ?></div>
          <div class="text-muted small"><?= (int) $total['jml_so']; ?> SO</div></div></div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="kpi-card"><div class="kpi-icon bg-b"><i class="bi bi-cash-stack"></i></div>
        <div><div class="fw-bold fs-5"><?= $rp($total['diterima']); ?></div>
          <div class="text-muted small"><?= translate_or('kms_sudah_dibayar', 'Sudah dibayar customer') ?></div></div></div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="kpi-card"><div class="kpi-icon bg-d"><i class="bi bi-wallet2"></i></div>
        <div><div class="fw-bold fs-5 text-success"><?= $rp($total['komisi']); ?></div>
          <div class="text-muted small"><?= translate_or('kms_total_komisi_dibayarkan', 'Total komisi yang harus dibayarkan') ?></div></div></div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="kpi-card"><div class="kpi-icon bg-c"><i class="bi bi-sliders"></i></div>
        <div>
          <div class="small"><?= translate_or('kms_dasar_hitung', 'Dasar komisi') ?>:
            <b><?= $dasar === 'omzet' ? translate_or('kms_dasar_omzet_dpp', 'nilai penjualan SO (tanpa PPN)') : translate_or('kms_dasar_dibayar_dpp', 'uang yang sudah dibayar customer (bagian tanpa PPN)'); ?></b></div>
          <?php if ($boleh_aturan): ?>
            <a href="<?= site_url('komisi/aturan'); ?>" class="btn btn-sm btn-outline-success mt-1"><i class="bi bi-gear me-1"></i><?= translate_or('kms_aturan_komisi', 'Aturan Komisi') ?></a>
          <?php endif; ?>
        </div></div>
    </div>
  </div>

  <div class="table-wrap">
    <div class="table-responsive">
      <table class="table mb-0 align-middle">
        <thead><tr>
          <th style="width:3%"><?= translate('no') ?></th>
          <th><?= translate_or('kms_nama_sales', 'Sales') ?></th>
          <th class="text-center">SO</th>
          <th class="text-end"><?= translate_or('kms_penjualan', 'Penjualan') ?> <small class="text-muted fw-normal">(<?= translate_or('kms_tanpa_ppn', 'tanpa PPN') ?>)</small></th>
          <th class="text-end"><?= translate_or('kms_sudah_dibayar', 'Sudah dibayar') ?></th>
          <th class="text-center"><?= translate_or('kms_persen', 'Persen') ?></th>
          <th class="text-end"><?= translate_or('kms_komisi_didapat', 'Komisi didapat') ?></th>
          <th class="text-center"><?= translate('aksi') ?></th>
        </tr></thead>
        <tbody>
          <?php if (!$rekap): ?>
            <tr class="empty"><td colspan="8"><?= translate_or('kms_belum_ada_sales', 'Belum ada user dengan role sales.') ?></td></tr>
          <?php else: $no = 1; foreach ($rekap as $r):
              $h  = $r['hasil'];
              $ps = array();
              foreach ($h['bulan'] as $b) { $ps[] = $b['persen']; }
              $ps = array_unique($ps);
          ?>
            <tr>
              <td><?= $no++; ?></td>
              <td class="fw-semibold">
                <?= html_escape($r['sales']->nama); ?>
                <?php if ($h['aturan']['khusus']): ?><span class="badge bg-light text-dark border ms-1"><?= translate_or('kms_aturan_khusus', 'aturan khusus') ?></span><?php endif; ?>
              </td>
              <td class="text-center"><?= (int) $h['total']['jml_so']; ?></td>
              <td class="text-end"><?= $rp($h['total']['omzet']); ?></td>
              <td class="text-end"><?= $rp($h['total']['diterima']); ?></td>
              <td class="text-center">
                <?php if (!$ps): ?>-
                <?php elseif (count($ps) === 1): ?><?= $pct(reset($ps)); ?>
                <?php else: ?><?= $pct(min($ps)); ?> – <?= $pct(max($ps)); ?><?php endif; ?>
              </td>
              <td class="text-end fw-semibold text-success"><?= $rp($h['total']['komisi']); ?></td>
              <td class="text-center">
                <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('komisi') . '?' . http_build_query(array_merge(array('sales' => $r['sales']->id), $qs_periode)); ?>" title="<?= translate_or('kms_lihat_rincian', 'Lihat rincian') ?>">
                  <i class="bi bi-eye"></i>
                </a>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
        <?php if ($rekap): ?>
          <tfoot><tr>
            <td colspan="2"><?= translate_or('kms_total', 'Total') ?></td>
            <td class="text-center"><?= (int) $total['jml_so']; ?></td>
            <td class="text-end"><?= $rp($total['omzet']); ?></td>
            <td class="text-end"><?= $rp($total['diterima']); ?></td>
            <td></td>
            <td class="text-end text-success"><?= $rp($total['komisi']); ?></td>
            <td></td>
          </tr></tfoot>
        <?php endif; ?>
      </table>
    </div>
  </div>
  <div class="text-muted small mt-2">
    <i class="bi bi-info-circle me-1"></i>
    <?= translate_or('kms_ket_rekap_dpp', 'Penjualan sales = nilai barang SO (bukan batal, tanpa PPN) dari customer yang diinput sales tersebut. Komisi dihitung dari nilai ini, bukan dari total tagihan. Customer tanpa pemilik tidak masuk ke sales mana pun — atur pemiliknya di menu Data Customer.') ?>
  </div>
</div>