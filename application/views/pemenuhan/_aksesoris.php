<?php defined('BASEPATH') or exit('No direct script access allowed');
/*
 * Baris aksesoris paket (mis. handle pintu) di form Surat Jalan / Terima Dropship.
 * Butuh: $aks_aktif, $aks_map (id_so_detail => list aksesoris), $aks_stok (pilihan stok gudang).
 * Pakai: include APPPATH . 'views/pemenuhan/_aksesoris.php';
 *        lalu di dalam loop item: $aks_baris($id_so_detail, $nama_input_qty_induk, $kolom_tengah);
 *        dan sekali di akhir halaman: echo $aks_script;
 */
$aks_aktif = !empty($aks_aktif);
$aks_map   = isset($aks_map) ? $aks_map : array();
$aks_stok  = isset($aks_stok) ? $aks_stok : array();

$aks_label_stok = function ($r) {
  $lok = trim(($r->kode_lokasi ?? '') . ' ' . ($r->nama_lokasi ? '(' . $r->nama_lokasi . ')' : ''));
  $ops = $r->opsi !== '' ? ' · ' . str_replace('_', ' ', $r->opsi) : '';
  $uk  = $r->ukuran !== '' ? ' · ' . $r->ukuran : '';
  return trim(($r->nama_barang ?: '-') . ($r->warna ? ' ' . $r->warna : '')) . $ops . $uk . ' @ ' . ($lok ?: '-') . ' — tersedia ' . (float) $r->tersedia;
};
// pilihan awal: handle bawaan pintu (stok terbanyak), atau nama aksesoris yang cocok dengan nama barang stok
$aks_cocok = function ($a) use ($aks_stok) {
  // Aksesoris item non-"pakai handle" (mis. aksesoris kaca): stok tidak dipilih otomatis
  if (isset($a->auto_stok) && !$a->auto_stok) { return ''; }
  if (!empty($a->id_barang_default)) {
    // handle per bukaan: utamakan stok handle dengan bukaan yang sama
    $pilih = ''; $maks = 0; $pilih_sama = ''; $maks_sama = 0;
    foreach ($aks_stok as $r) {
      if ((int) explode('|', $r->kunci)[0] !== (int) $a->id_barang_default || $r->tersedia <= 0) { continue; }
      if (!empty($a->opsi) && $r->opsi === $a->opsi && $r->tersedia > $maks_sama) {
        $pilih_sama = $r->kunci; $maks_sama = $r->tersedia;
      }
      if ($r->tersedia > $maks) { $pilih = $r->kunci; $maks = $r->tersedia; }
    }
    if ($pilih_sama !== '') { return $pilih_sama; }
    if ($pilih !== '' && empty($a->opsi)) { return $pilih; }
    if (!empty($a->opsi)) { return ''; }
  }
  $n = mb_strtolower(trim($a->nama));
  if ($n === '') { return ''; }
  foreach ($aks_stok as $r) {
    $b = mb_strtolower(trim((string) $r->nama_barang));
    if ($b !== '' && $r->tersedia > 0 && (mb_strpos($b, $n) !== false || mb_strpos($n, $b) !== false)) {
      return $r->kunci;
    }
  }
  return '';
};

// Satu baris per aksesoris: centang (ikut dikirim atau tidak), pilihan stok, qty.
// Aksesoris yang sudah terkirim semua tetap tampil (info) tapi tidak bisa dipilih.
$aks_baris = function ($id_detail, $induk, $kolom_tengah) use ($aks_map, $aks_stok, $aks_label_stok, $aks_cocok) {
  foreach ($aks_map[(int) $id_detail] ?? array() as $a):
    $habis = (float) $a->sisa <= 0;
    $pilih = $habis ? '' : $aks_cocok($a); ?>
    <tr class="table-light baris-aks<?= $habis ? ' text-muted' : '' ?>" data-id-detail="<?= (int) $id_detail ?>">
      <td class="ps-4">
        <div class="form-check mb-0">
          <input type="checkbox" class="form-check-input aks-cek" id="aks_cek_<?= (int) $a->id ?>" name="aks_pilih[<?= (int) $a->id ?>]" value="1" <?= $habis ? 'disabled' : '' ?>>
          <label class="form-check-label" for="aks_cek_<?= (int) $a->id ?>">
            <i class="bi bi-arrow-return-right text-muted"></i> <?= html_escape($a->nama) ?>
          </label>
        </div>
        <div class="muted">
          <?= (int) $a->id < 0 ? 'Handle bawaan pintu' : 'Aksesoris SO' ?> &middot; total <?= (float) $a->qty ?>,
          sudah dikirim <?= (float) $a->terkirim ?>,
          <?= $habis ? '<span class="text-success">sudah terkirim semua</span>' : '<b>sisa ' . (float) $a->sisa . '</b>' ?>
        </div>
      </td>
      <td colspan="<?= (int) $kolom_tengah ?>">
        <?php if (!$habis): ?>
          <select name="aks_stok[<?= (int) $a->id ?>]" class="form-select form-select-sm aks-stok">
            <option value="">- tidak potong stok (aksesoris tidak dari gudang) -</option>
            <?php foreach ($aks_stok as $r): ?>
              <option value="<?= html_escape($r->kunci) ?>" <?= $r->kunci === $pilih ? 'selected' : '' ?>><?= html_escape($aks_label_stok($r)) ?></option>
            <?php endforeach; ?>
          </select>
        <?php endif; ?>
      </td>
      <td>
        <?php if (!$habis): ?>
          <input type="number" name="aks_qty[<?= (int) $a->id ?>]" class="form-control form-control-sm text-end in-aks" min="0" step="1"
                 max="<?= (float) $a->sisa ?>" value="0"
                 data-induk="<?= html_escape($induk) ?>" data-total="<?= (float) $a->qty ?>" data-sisa="<?= (float) $a->sisa ?>"
                 data-item="<?= (float) $a->qty_item ?>" data-item-kirim="<?= (float) ($a->qty_item_kirim ?? 0) ?>"
                 <?php if (!empty($a->opsi)): ?>data-opsi="<?= html_escape($a->opsi) ?>" data-per="<?= (float) $a->per ?>" data-seg="<?= html_escape(json_encode($a->seg)) ?>"<?php endif; ?>>
        <?php else: ?>
          <div class="text-end small">-</div>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach;
};

// - Qty aksesoris otomatis mengikuti qty barang yang dikirim (proporsional ke sisa), selama belum diubah manual.
// - Kirim barang terakhir (sisa barang habis) -> semua sisa aksesoris ikut.
// - Centang = ikut dikirim. Tidak dicentang -> qty 0 & stok tidak dipotong.
// - Aksesoris bisa dikirim sendiri (barang qty 0): centang lalu isi qty.
$aks_script = <<<'JS'
<script>
  (function () {
    var aks = document.querySelectorAll('.in-aks');
    if (!aks.length) { return; }
    // tandai form yang memakai centang aksesoris
    var f = aks[0].form;
    if (f && !f.querySelector('input[name="aks_mode_pilih"]')) {
      var m = document.createElement('input'); m.type = 'hidden'; m.name = 'aks_mode_pilih'; m.value = '1'; f.appendChild(m);
    }
    function baris(el) { return el.closest('tr'); }
    function cek(el) { return baris(el).querySelector('.aks-cek'); }
    function stok(el) { return baris(el).querySelector('.aks-stok'); }
    function otomatis(el) {
      var induk = document.querySelector('[name="' + el.dataset.induk + '"]');
      var q = induk ? (Number(induk.value) || 0) : 0, item = Number(el.dataset.item) || 0;
      var sisa = Number(el.dataset.sisa) || 0, v;
      if (q <= 0) { return 0; }
      if (el.dataset.seg) {
        // pintu per bukaan: ikuti urutan stok yang keluar (sama dengan pemotongan stok pintu)
        var seg = JSON.parse(el.dataset.seg), s = q, n = 0;
        seg.forEach(function (x) {
          var ambil = Math.min(s, Number(x[1]) || 0);
          if (ambil > 0) { if (x[0] === el.dataset.opsi) { n += ambil; } s -= ambil; }
        });
        v = Math.round(n * (Number(el.dataset.per) || 1));
      } else {
        var sisaItem = item - (Number(el.dataset.itemKirim) || 0);
        // barang terakhir dikirim -> bawa semua sisa aksesoris
        v = (sisaItem > 0 && q >= sisaItem - 0.0001) ? sisa
          : (item > 0 ? Math.round(Number(el.dataset.total) * Math.min(1, q / item)) : 0);
      }
      return Math.max(0, Math.min(v, sisa));
    }
    function terapkan(el, aktif) {
      var c = cek(el), s = stok(el);
      c.checked = aktif;
      el.readOnly = !aktif;
      if (s) { s.disabled = !aktif; }
      baris(el).classList.toggle('opacity-50', !aktif);
      if (!aktif) { el.value = 0; }
      el.dispatchEvent(new CustomEvent('aks-ubah', { bubbles: true }));
    }
    function hitung(el) {
      if (el.dataset.manual) { return; }
      var v = otomatis(el);
      el.value = v;
      terapkan(el, v > 0);
    }
    aks.forEach(function (el) {
      hitung(el);
      el.addEventListener('input', function () {
        el.dataset.manual = '1';
        var v = Number(el.value) || 0, sisa = Number(el.dataset.sisa) || 0;
        if (v > sisa) { el.value = sisa; }
        el.dispatchEvent(new CustomEvent('aks-ubah', { bubbles: true }));
      });
      cek(el).addEventListener('change', function () {
        el.dataset.manual = '1';   // dipilih sendiri: tidak lagi mengikuti qty barang
        if (this.checked) {
          var v = otomatis(el);
          el.value = v > 0 ? v : (Number(el.dataset.sisa) || 0);
        }
        terapkan(el, this.checked);
      });
      var induk = document.querySelector('[name="' + el.dataset.induk + '"]');
      if (induk) { induk.addEventListener('input', function () { hitung(el); }); }
    });
  })();
</script>
JS;
