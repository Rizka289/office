<?php defined('BASEPATH') or exit('No direct script access allowed');
// Slip gaji 1 karyawan (dibuka di tab baru, langsung bisa dicetak). Kop sama dengan invoice SO.
$perusahaan = array(
    'nama'   => 'PT OUPAI PINTU JENDELA INDONESIA',
    'alamat' => 'Jl. Prof. Dr. Hamka No.45, Tambakaji, 50185, Kec. Ngaliyan Kota Semarang, Jawa Tengah, Indonesia',
);
$logo_file = FCPATH . 'uploads/logo/Logo.jpeg';
$ada_logo  = file_exists($logo_file);
$rp = function ($n) {
    return 'Rp ' . number_format((float) $n, 0, ',', '.');
};
$pct = function ($n) {
    return rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',') . '%';
};
$pendapatan = (float) $d->gaji_pokok + (float) $d->tunjangan + (float) $d->komisi + (float) $d->bonus + (float) $d->upah_lembur;
$fp = (int) $d->hadir > 0 || (int) $d->alpa > 0;
?><!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title><?= html_escape(translate_or('pgj_slip_gaji', 'Slip Gaji') . ' ' . $d->nama . ' ' . $nama_periode); ?></title>
  <style>
    * { box-sizing:border-box; }
    body { font-family: Arial, Helvetica, sans-serif; font-size:13px; color:#222; margin:0; background:#f3f4f4; }
    .kertas { width:190mm; margin:12px auto; background:#fff; padding:14mm 14mm 16mm; box-shadow:0 2px 12px rgba(0,0,0,.08); }
    .kop { display:flex; align-items:center; gap:14px; border-bottom:2px solid #2f7a57; padding-bottom:10px; margin-bottom:14px; }
    .kop img { height:56px; }
    .kop .nm { font-size:16px; font-weight:700; }
    .kop .al { font-size:11px; color:#555; }
    h2 { text-align:center; margin:4px 0 2px; font-size:17px; letter-spacing:.06em; }
    .sub { text-align:center; color:#555; margin-bottom:14px; }
    table { width:100%; border-collapse:collapse; }
    .info td { padding:3px 0; }
    .info td:first-child { width:110px; color:#555; }
    .rinci { margin-top:14px; }
    .rinci th { background:#eef6f1; text-align:left; padding:7px 8px; font-size:12px; }
    .rinci td { padding:6px 8px; border-bottom:1px solid #eee; }
    .rinci td.n { text-align:right; white-space:nowrap; }
    .rinci .ket { font-size:11px; color:#777; }
    .total td { font-weight:700; font-size:15px; background:#f7fbf8; border-top:2px solid #2f7a57; border-bottom:none; }
    .ttd { display:flex; justify-content:space-between; margin-top:40px; text-align:center; }
    .ttd div { width:40%; }
    .ttd .garis { margin-top:60px; border-top:1px solid #333; padding-top:4px; }
    .aksi { text-align:center; margin:12px; }
    .aksi button { padding:8px 18px; font-size:14px; cursor:pointer; }
    .draft { color:#b7791f; text-align:center; font-weight:700; margin-bottom:8px; }
    @media print { body { background:#fff; } .kertas { box-shadow:none; margin:0; width:auto; } .aksi { display:none; } }
  </style>
</head>
<body>
  <div class="aksi"><button onclick="window.print()">🖨 <?= html_escape(translate_or('pgj_cetak', 'Cetak')); ?></button></div>
  <div class="kertas">
    <div class="kop">
      <?php if ($ada_logo): ?><img src="<?= base_url('uploads/logo/Logo.jpeg'); ?>" alt="Logo"><?php endif; ?>
      <div>
        <div class="nm"><?= html_escape($perusahaan['nama']); ?></div>
        <div class="al"><?= html_escape($perusahaan['alamat']); ?></div>
      </div>
    </div>

    <h2><?= html_escape(strtoupper(translate_or('pgj_slip_gaji', 'Slip Gaji'))); ?></h2>
    <div class="sub"><?= translate_or('pgj_periode', 'Periode') ?> <?= html_escape($nama_periode); ?></div>
    <?php if ($d->status !== 'final'): ?>
      <div class="draft"><?= translate_or('pgj_slip_draft', 'DRAFT — penggajian belum final, angka masih bisa berubah') ?></div>
    <?php endif; ?>

    <table class="info">
      <tr><td><?= translate_or('pgj_nama', 'Nama') ?></td><td>: <b><?= html_escape($d->nama); ?></b></td></tr>
      <tr><td><?= translate_or('pgj_jabatan', 'Jabatan') ?></td><td>: <?= html_escape($d->jabatan ?: ($d->role ? ucwords(str_replace('_', ' ', (string) $d->role)) : '-')); ?></td></tr>
      <?php if ($fp): ?>
        <tr><td><?= translate_or('pgj_fp_kehadiran', 'Kehadiran') ?></td><td>: <?= (int) $d->hadir; ?> <?= translate_or('pgj_fp_hari', 'hari') ?><?= (int) $d->alpa ? ', ' . translate_or('pgj_fp_alpa_kecil', 'alpa') . ' ' . (int) $d->alpa . ' ' . translate_or('pgj_fp_hari', 'hari') : ''; ?><?= (int) $d->telat_menit ? ', ' . translate_or('pgj_fp_telat_kecil', 'telat') . ' ' . (int) $d->telat_menit . ' ' . translate_or('pgj_fp_menit', 'menit') : ''; ?></td></tr>
      <?php endif; ?>
      <tr><td><?= translate_or('pgj_dibayar_ke', 'Dibayar ke') ?></td><td>: <?= html_escape(!empty($d->no_rekening) ? $d->no_rekening : translate_or('pgj_tunai_kapital', 'Tunai')); ?></td></tr>
    </table>

    <table class="rinci">
      <tr><th colspan="2"><?= translate_or('pgj_pendapatan', 'Pendapatan') ?></th></tr>
      <tr><td><?= translate_or('pgj_gaji_pokok', 'Gaji pokok') ?></td><td class="n"><?= $rp($d->gaji_pokok); ?></td></tr>
      <tr><td><?= translate_or('pgj_tunjangan', 'Tunjangan') ?></td><td class="n"><?= $rp($d->tunjangan); ?></td></tr>
      <?php if ($d->role === 'sales' || (float) $d->komisi > 0): ?>
        <tr><td><?= translate_or('pgj_komisi_penjualan', 'Komisi penjualan') ?>
          <div class="ket"><?= $pct($d->persen_komisi); ?> × <?= translate_or('pgj_penjualan', 'penjualan') ?> <?= $rp($d->penjualan); ?></div></td>
          <td class="n"><?= $rp($d->komisi); ?></td></tr>
      <?php endif; ?>
      <?php if ((float) $d->upah_lembur > 0): ?>
        <tr><td><?= translate_or('pgj_fp_lembur', 'Lembur') ?><div class="ket"><?= (int) $d->lembur_jam; ?> <?= translate_or('pgj_fp_jam', 'jam') ?></div></td><td class="n"><?= $rp($d->upah_lembur); ?></td></tr>
      <?php endif; ?>
      <?php if ((float) $d->bonus > 0): ?>
        <tr><td><?= translate_or('pgj_bonus', 'Bonus') ?></td><td class="n"><?= $rp($d->bonus); ?></td></tr>
      <?php endif; ?>
      <tr><td><b><?= translate_or('pgj_jml_pendapatan', 'Jumlah pendapatan') ?></b></td><td class="n"><b><?= $rp($pendapatan); ?></b></td></tr>

      <tr><th colspan="2"><?= translate_or('pgj_potongan', 'Potongan') ?></th></tr>
      <tr><td><?= translate_or('pgj_potongan', 'Potongan') ?><?php if ($d->catatan): ?><div class="ket"><?= html_escape($d->catatan); ?></div><?php endif; ?></td>
        <td class="n"><?= (float) $d->potongan > 0 ? '- ' . $rp($d->potongan) : $rp(0); ?></td></tr>
      <?php if ((float) $d->potongan_absen > 0): ?>
        <tr><td><?= translate_or('pgj_fp_pot_absen', 'Potongan absensi') ?>
          <div class="ket"><?php
            $kt = array();
            if ((int) $d->telat_menit) { $kt[] = translate_or('pgj_fp_telat_kecil', 'telat') . ' ' . (int) $d->telat_menit . ' ' . translate_or('pgj_fp_menit', 'menit'); }
            if ((isset($d->pulang_cepat_menit) ? (int) $d->pulang_cepat_menit : 0)) { $kt[] = translate_or('pgj_fp_pulcep_kecil', 'pulang cepat') . ' ' . (isset($d->pulang_cepat_menit) ? (int) $d->pulang_cepat_menit : 0) . ' ' . translate_or('pgj_fp_menit', 'menit'); }
            if ((int) $d->alpa) { $kt[] = translate_or('pgj_fp_alpa_kecil', 'alpa') . ' ' . (int) $d->alpa . ' ' . translate_or('pgj_fp_hari', 'hari'); }
            echo html_escape(implode(', ', $kt));
          ?></div></td>
          <td class="n">- <?= $rp($d->potongan_absen); ?></td></tr>
      <?php endif; ?>

      <tr class="total"><td><?= translate_or('pgj_gaji_diterima', 'Gaji diterima') ?></td><td class="n"><?= $rp($d->total); ?></td></tr>
    </table>

    <div class="ttd">
      <div><?= translate_or('pgj_diterima_oleh', 'Diterima oleh') ?><div class="garis"><?= html_escape($d->nama); ?></div></div>
      <div><?= translate_or('pgj_hrd', 'HRD') ?><div class="garis">&nbsp;</div></div>
    </div>
  </div>
</body>
</html>