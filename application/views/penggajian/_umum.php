<?php defined('BASEPATH') or exit('No direct script access allowed');
/**
 * Bagian bersama halaman penggajian: style, pesan flash, format rupiah otomatis
 * untuk input dengan class "inp-rp" (ketik 5000000 -> tampil 5.000.000).
 */
$this->load->view('komisi/_style');
?>
<style>
  .kms-page .inp-rp { text-align:right; min-width:120px; }
  .kms-page .total-cell { font-weight:700; color:var(--brand-dark,#1f5a3f); white-space:nowrap; }
  .kms-page .badge-komisi { background:#e7f5ec; color:#1f7a45; border:1px solid #bfe3cc; font-weight:600; }
</style>
<?php $this->load->view('komisi/_flash'); ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  function fmt(el) {
    var d = String(el.value).replace(/[^\d]/g, '');
    el.value = d === '' ? '' : Number(d).toLocaleString('id-ID');
  }
  document.querySelectorAll('.inp-rp').forEach(function (el) {
    fmt(el);
    el.addEventListener('input', function () { fmt(el); if (window.pgjHitung) { window.pgjHitung(); } });
  });
});
</script>
