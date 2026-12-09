<?php defined('BASEPATH') or exit('No direct script access allowed');
/**
 * Pilihan periode (dipakai halaman rincian & rekap).
 * Variabel: $p (dari controller), $url_dasar (mis. 'komisi' / 'komisi/rekap'), $qs_tambahan (array)
 */
$qs_tambahan = isset($qs_tambahan) ? $qs_tambahan : array();
$link_p = function ($kode) use ($url_dasar, $qs_tambahan) {
    return site_url($url_dasar) . '?' . http_build_query(array_merge($qs_tambahan, array('periode' => $kode)));
};
$tombol = array(
    'bulan_ini'  => translate('i18n_bulan_ini'),
    'bulan_lalu' => translate('i18n_bulan_lalu'),
    'tahun_ini'  => translate('i18n_tahun_ini'),
);
?>
<div class="card-box mb-3">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div class="small text-muted">
      <i class="bi bi-calendar3 me-1"></i><?= translate('i18n_ringkasan_periode') ?>
      <span class="fw-semibold text-dark"><?= html_escape($p['label']); ?></span>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
      <div class="btn-group btn-group-sm" role="group">
        <?php foreach ($tombol as $kode => $teks): ?>
          <a href="<?= $link_p($kode); ?>" class="btn <?= $p['periode'] === $kode ? 'btn-success' : 'btn-outline-secondary'; ?>"><?= $teks; ?></a>
        <?php endforeach; ?>
      </div>
      <form method="get" action="<?= site_url($url_dasar); ?>" class="d-flex gap-1 align-items-center">
        <?php foreach ($qs_tambahan as $k => $v): ?>
          <input type="hidden" name="<?= html_escape($k); ?>" value="<?= html_escape($v); ?>">
        <?php endforeach; ?>
        <input type="date" name="dari" class="form-control form-control-sm" value="<?= html_escape($p['form_dari']); ?>" title="<?= translate('filter_tanggal1') ?>">
        <span class="text-muted small">–</span>
        <input type="date" name="sampai" class="form-control form-control-sm" value="<?= html_escape($p['form_sampai']); ?>" title="<?= translate('filter_tanggal2') ?>">
        <button type="submit" class="btn btn-sm <?= $p['periode'] === 'custom' ? 'btn-success' : 'btn-outline-secondary'; ?>" title="<?= translate('i18n_filter') ?>"><i class="bi bi-funnel"></i></button>
      </form>
    </div>
  </div>
</div>
