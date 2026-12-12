<?php defined('BASEPATH') or exit('No direct script access allowed');

$rp = function ($n) {
    return 'Rp ' . number_format((float) $n, 0, ',', '.');
};
$pct = function ($n) {
    return rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',') . '%';
};
$nama_bln = function ($ym) use ($nama_bulan) {
    return $nama_bulan[(int) substr($ym, 5, 2)] . ' ' . substr($ym, 0, 4);
};
$tgl = function ($d) {
    $t = strtotime((string) $d);
    return $t ? date('d/m/Y', $t) : '-';
};
$status_badge = array(
    'draft'     => array('bg-secondary',         translate('i18n_draft')),
    'confirmed' => array('bg-primary',           translate('i18n_dikonfirmasi')),
    'produksi'  => array('bg-warning text-dark', translate('label_bar')),
    'terkirim'  => array('bg-info text-dark',    translate('kirim')),
    'selesai'   => array('bg-success',           translate('selesai')),
);

$h        = $hasil;
$tingkat  = $h['aturan']['tingkat'];
$tg       = $h['target'];
$dasar    = $h['dasar'];
$persen_list = array();
foreach ($h['bulan'] as $b) {
    $persen_list[] = $b['persen'];
}
$persen_list = array_unique($persen_list);
$teks_dasar = $dasar === 'omzet'
    ? translate_or('kms_dasar_omzet_dpp', 'nilai penjualan SO (tanpa PPN)')
    : translate_or('kms_dasar_dibayar_dpp', 'uang yang sudah dibayar customer (bagian tanpa PPN)');
?>
<?php $this->load->view('komisi/_style'); ?>

<div class="kms-page container-fluid py-3">
  <?php $this->load->view('komisi/_flash', array('ada_pemilik' => $ada_pemilik)); ?>

  <?php if (!$is_sales): ?>
    <div class="mb-2">
      <a href="<?= site_url('komisi/rekap') . '?' . http_build_query(array('periode' => $p['periode'], 'dari' => $p['form_dari'], 'sampai' => $p['form_sampai'])); ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i><?= translate_or('kms_kembali_rekap', 'Kembali ke rekap semua sales') ?>
      </a>
    </div>
  <?php endif; ?>

  <?php $this->load->view('komisi/_periode', array(
      'p'           => $p,
      'url_dasar'   => 'komisi',
      'qs_tambahan' => $is_sales ? array() : array('sales' => $sales->id),
  )); ?>

  <!-- ====== TARGET: posisi sekarang & berapa lagi untuk naik tingkat ====== -->
  <?php if (!$tingkat): ?>
    <div class="alert alert-info">
      <i class="bi bi-info-circle me-1"></i>
      <?= translate_or('kms_aturan_belum_ada', 'Aturan komisi belum diatur oleh admin, jadi komisi masih Rp 0. Data penjualan tetap ditampilkan di bawah.') ?>
    </div>
  <?php elseif ($tg['masuk_periode']): ?>
    <?php
      $berikut = $tg['berikut'];
      $min_skr = 0;
      foreach ($tingkat as $t) {
          if ($tg['omzet'] + 0.005 >= $t['min']) { $min_skr = $t['min']; }
      }
      $progres = $berikut ? max(0, min(100, ($tg['omzet'] - $min_skr) / max(1, $berikut['min'] - $min_skr) * 100)) : 100;
      $komisi_bln = isset($h['bulan'][$tg['bulan']]) ? $h['bulan'][$tg['bulan']]['komisi'] : 0;
      // Tarif tetap (1 tingkat mulai Rp 0, mis. 1% dari penjualan): tanpa target / progress bar
      $tarif_tetap = count($tingkat) === 1 && $tingkat[0]['min'] <= 0;
    ?>
    <div class="target-card mb-3">
      <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
        <div>
          <div class="text-muted small"><?= translate_or('kms_penjualan_bulan_dpp', 'Penjualan (tanpa PPN) bulan') ?> <?= html_escape($nama_bln($tg['bulan'])); ?></div>
          <div class="fs-4 fw-bold"><?= $rp($tg['omzet']); ?></div>
        </div>
        <div class="text-end">
          <div class="text-muted small"><?= $tarif_tetap ? translate_or('kms_tarif_komisi', 'Tarif komisi') : translate_or('kms_tingkat_komisi_sekarang', 'Tingkat komisi sekarang') ?></div>
          <div class="fs-4 fw-bold text-success"><?= $pct($tg['persen']); ?></div>
          <div class="small text-muted"><?= translate_or('kms_komisi_bulan_ini', 'Komisi bulan ini') ?>: <b class="text-dark"><?= $rp($komisi_bln); ?></b></div>
        </div>
      </div>
      <?php if (!$tarif_tetap): ?>
      <div class="progress mb-2" role="progressbar" aria-valuenow="<?= (int) $progres; ?>" aria-valuemin="0" aria-valuemax="100">
        <div class="progress-bar bg-success" style="width:<?= round($progres, 1); ?>%"></div>
      </div>
      <div class="small">
        <?php if ($berikut): ?>
          <i class="bi bi-rocket-takeoff me-1 text-success"></i>
          <?= translate_or('kms_jual_lagi', 'Jual') ?> <b><?= $rp($tg['kurang']); ?></b> <?= translate_or('kms_lagi_bulan_ini', 'lagi di bulan ini untuk naik ke komisi') ?>
          <b><?= $pct($berikut['persen']); ?></b>
          (<?= translate_or('kms_target', 'target') ?> <?= $rp($berikut['min']); ?>).
        <?php else: ?>
          <i class="bi bi-trophy me-1 text-warning"></i>
          <?= translate_or('kms_tingkat_tertinggi', 'Selamat! Anda sudah di tingkat komisi tertinggi bulan ini.') ?>
        <?php endif; ?>
      </div>
      <div class="mt-2">
        <?php foreach ($tingkat as $t): ?>
          <span class="tier <?= abs($t['persen'] - $tg['persen']) < 0.0001 && $tg['omzet'] + 0.005 >= $t['min'] ? 'on' : ''; ?>">
            ≥ <?= $rp($t['min']); ?> → <b><?= $pct($t['persen']); ?></b>
          </span>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <div class="text-muted mt-2" style="font-size:.76rem">
        <i class="bi bi-info-circle me-1"></i>
        <?php if ($tarif_tetap): ?>
          <?= translate_or('kms_cara_hitung_tetap', 'Komisi =') ?> <?= $pct($tingkat[0]['persen']); ?> × <?= html_escape($teks_dasar); ?>.
        <?php else: ?>
        <?= translate_or('kms_cara_hitung_1_dpp', 'Tingkat ditentukan dari total penjualan SO per bulan (tanpa PPN). Komisi = persen tingkat ×') ?> <?= html_escape($teks_dasar); ?>
        <?= translate_or('kms_cara_hitung_2', 'pada bulan tersebut.') ?>
        <?php endif; ?>
        <?php if ($h['aturan']['khusus']): ?><span class="badge bg-light text-dark border ms-1"><?= translate_or('kms_aturan_khusus', 'aturan khusus') ?></span><?php endif; ?>
      </div>
    </div>
  <?php endif; ?>

  <!-- ====== KPI periode ====== -->
  <div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
      <div class="kpi-card">
        <div class="kpi-icon bg-a"><i class="bi bi-cart-check"></i></div>
        <div>
          <div class="fw-bold fs-5"><?= $rp($h['total']['omzet']); ?></div>
          <div class="text-muted small"><?= translate_or('kms_total_penjualan_dpp', 'Total penjualan (tanpa PPN)') ?></div>
          <div class="text-muted small"><?= (int) $h['total']['jml_so']; ?> SO</div>
        </div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="kpi-card">
        <div class="kpi-icon bg-b"><i class="bi bi-cash-stack"></i></div>
        <div>
          <div class="fw-bold fs-5"><?= $rp($h['total']['diterima']); ?></div>
          <div class="text-muted small"><?= translate_or('kms_sudah_dibayar', 'Sudah dibayar customer') ?></div>
          <div class="text-muted small"><?= translate_or('kms_menurut_tgl_bayar', 'menurut tanggal bayar') ?></div>
        </div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="kpi-card">
        <div class="kpi-icon bg-c"><i class="bi bi-percent"></i></div>
        <div>
          <div class="fw-bold fs-5">
            <?php if (count($persen_list) <= 1): ?>
              <?= $pct($persen_list ? reset($persen_list) : 0); ?>
            <?php else: ?>
              <?= $pct(min($persen_list)); ?> – <?= $pct(max($persen_list)); ?>
            <?php endif; ?>
          </div>
          <div class="text-muted small"><?= translate_or('kms_persen_komisi', 'Persen komisi') ?></div>
          <div class="text-muted small"><?= translate_or('kms_dari', 'dari') ?> <?= html_escape($teks_dasar); ?></div>
        </div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="kpi-card">
        <div class="kpi-icon bg-d"><i class="bi bi-wallet2"></i></div>
        <div>
          <div class="fw-bold fs-5 text-success"><?= $rp($h['total']['komisi']); ?></div>
          <div class="text-muted small"><?= translate_or('kms_total_komisi', 'Total komisi') ?></div>
          <div class="text-muted small"><?= html_escape($p['label']); ?></div>
        </div>
      </div>
    </div>
  </div>

  <!-- ====== Per bulan (kalau periode lebih dari 1 bulan) ====== -->
  <?php if (count($h['bulan']) > 1): ?>
    <div class="table-wrap mb-3">
      <h6><i class="bi bi-calendar-month me-1"></i><?= translate_or('kms_rincian_per_bulan', 'Rincian per bulan') ?></h6>
      <div class="table-responsive">
        <table class="table mb-0 align-middle">
          <thead><tr>
            <th><?= translate_or('kms_bulan', 'Bulan') ?></th>
            <th class="text-center">SO</th>
            <th class="text-end"><?= translate_or('kms_penjualan_dpp', 'Penjualan (tanpa PPN)') ?></th>
            <th class="text-end"><?= translate_or('kms_sudah_dibayar', 'Sudah dibayar') ?></th>
            <th class="text-center"><?= translate_or('kms_persen', 'Persen') ?></th>
            <th class="text-end"><?= translate_or('kms_komisi', 'Komisi') ?></th>
          </tr></thead>
          <tbody>
            <?php foreach ($h['bulan'] as $b): ?>
              <tr>
                <td><?= html_escape($nama_bln($b['bulan'])); ?></td>
                <td class="text-center"><?= (int) $b['jml_so']; ?></td>
                <td class="text-end"><?= $rp($b['omzet']); ?></td>
                <td class="text-end"><?= $rp($b['diterima']); ?></td>
                <td class="text-center"><?= $pct($b['persen']); ?></td>
                <td class="text-end fw-semibold"><?= $rp($b['komisi']); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot><tr>
            <td><?= translate_or('kms_total', 'Total') ?></td>
            <td class="text-center"><?= (int) $h['total']['jml_so']; ?></td>
            <td class="text-end"><?= $rp($h['total']['omzet']); ?></td>
            <td class="text-end"><?= $rp($h['total']['diterima']); ?></td>
            <td></td>
            <td class="text-end text-success"><?= $rp($h['total']['komisi']); ?></td>
          </tr></tfoot>
        </table>
      </div>
    </div>
  <?php endif; ?>

  <!-- ====== Daftar penjualan (SO) ====== -->
  <div class="table-wrap mb-3">
    <h6><i class="bi bi-receipt me-1"></i><?= translate_or('kms_daftar_penjualan', 'Daftar penjualan (SO)') ?></h6>
    <div class="table-responsive">
      <table class="table mb-0 align-middle">
        <thead><tr>
          <th style="width:3%"><?= translate('no') ?></th>
          <th><?= translate('no_so') ?></th>
          <th><?= translate('tanggal') ?></th>
          <th><?= translate('pelanggan') ?></th>
          <th class="text-end"><?= translate_or('kms_penjualan_dpp', 'Penjualan (tanpa PPN)') ?></th>
          <th class="text-end"><?= translate_or('kms_nilai_so_ppn', 'Total tagihan (+PPN)') ?></th>
          <th class="text-end"><?= translate_or('kms_sudah_dibayar', 'Sudah dibayar') ?></th>
          <th class="text-end"><?= translate_or('kms_sisa', 'Sisa') ?></th>
          <th class="text-center"><?= translate('status') ?></th>
          <?php if ($dasar === 'omzet'): ?>
            <th class="text-end"><?= translate_or('kms_komisi', 'Komisi') ?></th>
          <?php endif; ?>
        </tr></thead>
        <tbody>
          <?php if (!$h['so']): ?>
            <tr class="empty"><td colspan="10"><i class="bi bi-inbox d-block fs-2 mb-1"></i><?= translate_or('kms_belum_ada_penjualan', 'Belum ada penjualan pada periode ini.') ?></td></tr>
          <?php else: $no = 1; foreach ($h['so'] as $r):
              $st    = $r->status ? $r->status : 'draft';
              $badge = isset($status_badge[$st]) ? $status_badge[$st] : array('bg-secondary', ucfirst($st));
              $sisa  = max(0, (float) $r->tagihan - (float) $r->dibayar);
          ?>
            <tr>
              <td><?= $no++; ?></td>
              <td class="fw-semibold">
                <?php if (!$is_sales): ?>
                  <a href="<?= site_url('sales_order/detail/' . (int) $r->id); ?>"><?= html_escape($r->no_so); ?></a>
                <?php else: ?>
                  <?= html_escape($r->no_so); ?>
                <?php endif; ?>
              </td>
              <td><?= $tgl($r->tanggal); ?></td>
              <td><?= html_escape($r->nama_customer); ?></td>
              <td class="text-end fw-semibold"><?= $rp($r->penjualan); ?></td>
              <td class="text-end text-muted"><?= $rp($r->tagihan); ?></td>
              <td class="text-end"><?= $rp($r->dibayar); ?></td>
              <td class="text-end <?= $sisa > 0.5 ? 'text-warning' : 'text-success'; ?>"><?= $sisa > 0.5 ? $rp($sisa) : translate_or('kms_lunas', 'Lunas'); ?></td>
              <td class="text-center"><span class="badge <?= $badge[0]; ?>"><?= html_escape($badge[1]); ?></span></td>
              <?php if ($dasar === 'omzet'): ?>
                <td class="text-end fw-semibold"><?= $rp($r->komisi); ?> <span class="text-muted small">(<?= $pct($r->persen); ?>)</span></td>
              <?php endif; ?>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- ====== Pembayaran diterima (dasar komisi = dibayar) ====== -->
  <?php if ($dasar === 'dibayar'): ?>
    <div class="table-wrap mb-3">
      <h6><i class="bi bi-cash-coin me-1"></i><?= translate_or('kms_pembayaran_masuk', 'Pembayaran masuk (dasar komisi)') ?></h6>
      <div class="px-3 pt-1 text-muted small"><?= translate_or('kms_ket_pembayaran_dpp', 'Komisi dihitung dari uang yang sudah diterima, hanya bagian penjualannya (PPN tidak dihitung), termasuk pelunasan SO dari bulan-bulan sebelumnya.') ?></div>
      <div class="table-responsive">
        <table class="table mb-0 align-middle">
          <thead><tr>
            <th style="width:3%"><?= translate('no') ?></th>
            <th><?= translate_or('kms_tgl_bayar', 'Tgl bayar') ?></th>
            <th><?= translate('no_so') ?></th>
            <th><?= translate('pelanggan') ?></th>
            <th><?= translate_or('kms_jenis', 'Jenis') ?></th>
            <th class="text-end"><?= translate_or('kms_nominal', 'Nominal') ?></th>
            <th class="text-end"><?= translate_or('kms_nominal_dpp', 'Dasar komisi (tanpa PPN)') ?></th>
            <th class="text-center"><?= translate_or('kms_persen', 'Persen') ?></th>
            <th class="text-end"><?= translate_or('kms_komisi', 'Komisi') ?></th>
          </tr></thead>
          <tbody>
            <?php if (!$h['bayar']): ?>
              <tr class="empty"><td colspan="9"><i class="bi bi-inbox d-block fs-2 mb-1"></i><?= translate_or('kms_belum_ada_bayar', 'Belum ada pembayaran masuk pada periode ini.') ?></td></tr>
            <?php else: $no = 1; foreach ($h['bayar'] as $r): ?>
              <tr>
                <td><?= $no++; ?></td>
                <td><?= $tgl($r->tanggal); ?></td>
                <td class="fw-semibold"><?= html_escape($r->no_so); ?></td>
                <td><?= html_escape($r->nama_customer); ?></td>
                <td><span class="badge bg-light text-dark border"><?= html_escape(strtoupper((string) $r->jenis)); ?></span></td>
                <td class="text-end text-muted"><?= $rp($r->nominal); ?></td>
                <td class="text-end"><?= $rp($r->nominal_dpp); ?></td>
                <td class="text-center"><?= $pct($r->persen); ?></td>
                <td class="text-end fw-semibold"><?= $rp($r->komisi); ?></td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
          <?php if ($h['bayar']): ?>
            <tfoot><tr>
              <td colspan="5"><?= translate_or('kms_total', 'Total') ?></td>
              <td class="text-end"><?= $rp($h['total']['diterima']); ?></td>
              <td class="text-end"><?= $rp($h['total']['diterima_dpp']); ?></td>
              <td></td>
              <td class="text-end text-success"><?= $rp($h['total']['komisi']); ?></td>
            </tr></tfoot>
          <?php endif; ?>
        </table>
      </div>
    </div>
  <?php endif; ?>
</div>