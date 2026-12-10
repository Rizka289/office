<?php defined('BASEPATH') or exit('No direct script access allowed');

/**
 * RETUR SEBAGIAN: barang sudah dikirim (ada surat jalan), customer menolak sebagian barang,
 * sisanya tetap dibeli. TAGIHAN DIKURANGI sebesar nilai barang yang ditolak.
 *
 * Satu transaksi (semua atau tidak sama sekali). Untuk tiap item yang diretur:
 *   - sales_order_detail : qty & total_harga dikurangi proporsional, qty_terkirim dikurangi
 *   - pm_sj_detail       : qty di surat jalan itu dikurangi (supaya batal SJ nanti tidak dobel)
 *   - item sumber "stok" : kondisi baik -> stok_barang bertambah (Kartu Stok: RETUR_PENGIRIMAN_SO),
 *                          alokasi dikecilkan; kondisi rusak -> stok TIDAK ditambah (dicatat saja)
 *   - aksesoris SJ       : dikurangi proporsional (stok aksesoris kembali kalau kondisi baik)
 *   - item produksi / beli: barang kembali ke gudang tapi tidak otomatis jadi stok -> peringatan
 * Header SO: subtotal, PPN, PPh, grand_total turun sesuai nilai retur (tarif PPN/PPh yang sama).
 * Pembayaran customer tidak diubah. Kalau jadi kelebihan bayar -> wajib pilih refund / kredit (dicatat).
 * Riwayat lengkap: tabel so_retur & so_retur_item (nilai sebelum & sesudah tersimpan).
 */
class So_retur_model extends CI_Model
{
    private $eps = 0.0001;

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->load->model(array('Pemenuhan_model', 'Sales_order_model'));
        $this->_siapkan_tabel();
    }

    private function _siapkan_tabel()
    {
        static $sudah = false;
        if ($sudah) {
            return;
        }
        $sudah = true;
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;
        $this->db->query("CREATE TABLE IF NOT EXISTS `so_retur` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_so` INT UNSIGNED NOT NULL,
            `id_sj` INT UNSIGNED NOT NULL,
            `alasan` VARCHAR(500) NOT NULL,
            `nilai_barang` DECIMAL(18,2) NOT NULL DEFAULT 0,
            `ppn_dikurangi` DECIMAL(18,2) NOT NULL DEFAULT 0,
            `pph_dikurangi` DECIMAL(18,2) NOT NULL DEFAULT 0,
            `grand_total_sebelum` DECIMAL(18,2) NOT NULL DEFAULT 0,
            `grand_total_sesudah` DECIMAL(18,2) NOT NULL DEFAULT 0,
            `dibayar` DECIMAL(18,2) NOT NULL DEFAULT 0,
            `kelebihan_bayar` DECIMAL(18,2) NOT NULL DEFAULT 0,
            `penanganan` VARCHAR(20) NULL COMMENT 'refund | kredit',
            `catatan` VARCHAR(255) NULL,
            `peringatan` TEXT NULL,
            `dibuat_oleh` INT UNSIGNED NULL,
            `dibuat_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            KEY `idx_so_retur_so` (`id_so`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS `so_retur_item` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_retur` INT UNSIGNED NOT NULL,
            `id_so_detail` INT UNSIGNED NOT NULL,
            `nama` VARCHAR(255) NULL,
            `qty` DECIMAL(18,4) NOT NULL DEFAULT 0,
            `nilai` DECIMAL(18,2) NOT NULL DEFAULT 0,
            `kondisi` VARCHAR(10) NOT NULL DEFAULT 'baik',
            `qty_so_sebelum` DECIMAL(18,4) NULL,
            `total_harga_sebelum` DECIMAL(18,2) NULL,
            PRIMARY KEY (`id`),
            KEY `idx_retur_item` (`id_retur`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->db_debug = $debug;
    }

    // SJ gudang yang masih aktif untuk 1 SO, lengkap dengan item-nya
    public function sj_aktif($id_so)
    {
        $out = array();
        foreach ($this->db->where(array('id_so' => (int) $id_so, 'jenis' => 'gudang', 'status' => 'terkirim'))->order_by('id', 'ASC')->get('pm_sj')->result() as $sj) {
            $sj->items = $this->items_sj($sj->id);
            $out[] = $sj;
        }
        return $out;
    }

    // Item di 1 SJ + nilai per unit (total_harga / qty SO)
    public function items_sj($id_sj)
    {
        $rows = $this->db->select('sd.id_so_detail, sd.qty AS qty_sj, d.jenis_item, d.warna, d.sumber, d.qty AS qty_so, d.qty_terkirim, d.total_harga')
            ->from('pm_sj_detail sd')->join('sales_order_detail d', 'd.id = sd.id_so_detail')
            ->where('sd.id_sj', (int) $id_sj)->where('sd.qty >', 0)->order_by('sd.id', 'ASC')->get()->result();
        foreach ($rows as $r) {
            $r->nama = trim($r->jenis_item . ($r->warna ? ' ' . $r->warna : ''));
            $r->nilai_unit = (float) $r->qty_so > 0 ? (float) $r->total_harga / (float) $r->qty_so : 0;
        }
        return $rows;
    }

    public function riwayat($id_so)
    {
        $rows = $this->db->select('r.*, sj.no_sj')->from('so_retur r')->join('pm_sj sj', 'sj.id = r.id_sj', 'left')
            ->where('r.id_so', (int) $id_so)->order_by('r.id', 'DESC')->get()->result();
        foreach ($rows as $r) {
            $r->items = $this->db->where('id_retur', $r->id)->get('so_retur_item')->result();
        }
        return $rows;
    }

    // $qty: [id_so_detail => qty]   $kondisi: [id_so_detail => 'baik'|'rusak']
    // return array(ok, pesan)
    public function proses($id_sj, $qty, $kondisi, $alasan, $penanganan, $catatan, $id_user)
    {
        $lama = $this->db->db_debug;
        $this->db->db_debug = false;
        try {
            return $this->_proses((int) $id_sj, (array) $qty, (array) $kondisi, $alasan, $penanganan, $catatan, $id_user);
        } finally {
            $this->db->db_debug = $lama;
        }
    }

    private function _batal($pesan)
    {
        $e = $this->db->error();
        $this->db->trans_rollback();
        if (!empty($e['code'])) {
            log_message('error', 'So_retur_model: ' . $pesan . ' | DB ' . $e['code'] . ': ' . $e['message']);
            $pesan .= ' (DB ' . $e['code'] . ': ' . $e['message'] . ')';
        }
        return array(false, $pesan);
    }

    private function _proses($id_sj, $qty, $kondisi, $alasan, $penanganan, $catatan, $id_user)
    {
        $alasan = mb_substr(trim((string) $alasan), 0, 500);
        if (mb_strlen($alasan) < 5) {
            return array(false, 'Isi alasan retur (minimal 5 huruf).');
        }
        $this->db->trans_begin();
        $sj = $this->db->query('SELECT * FROM pm_sj WHERE id = ? FOR UPDATE', array($id_sj))->row();
        if (!$sj || $sj->jenis !== 'gudang' || $sj->status !== 'terkirim') {
            return $this->_batal('Surat jalan tidak ditemukan, sudah dibatalkan, atau bukan surat jalan gudang.');
        }
        $so = $this->db->query('SELECT * FROM sales_order WHERE id = ? FOR UPDATE', array((int) $sj->id_so))->row();
        if (!$so || !in_array($so->status, array('confirmed', 'produksi', 'terkirim', 'selesai'), true)) {
            return $this->_batal('Status SO tidak memungkinkan retur.');
        }
        if (($so->jenis_penjualan ?? 'biasa') === 'konsinyasi') {
            return $this->_batal('SO konsinyasi memakai menu Barang Titipan untuk penarikan barang.');
        }

        // ---- validasi & hitung nilai ----
        $baris = array();
        $total_nilai = 0;
        foreach ($qty as $id_detail => $r) {
            $r = round((float) $r, 4);
            if ($r <= 0) {
                continue;
            }
            $sd  = $this->db->get_where('pm_sj_detail', array('id_sj' => $id_sj, 'id_so_detail' => (int) $id_detail))->row();
            $sod = $this->db->query('SELECT * FROM sales_order_detail WHERE id = ? AND id_so = ? FOR UPDATE', array((int) $id_detail, (int) $so->id))->row();
            if (!$sd || !$sod) {
                return $this->_batal('Item tidak ada di surat jalan ini.');
            }
            $nama = trim($sod->jenis_item . ($sod->warna ? ' ' . $sod->warna : ''));
            if ($r > (float) $sd->qty + $this->eps || $r > (float) $sod->qty_terkirim + $this->eps) {
                return $this->_batal('Qty retur "' . $nama . '" melebihi yang dikirim di surat jalan ini (' . (float) $sd->qty . ').');
            }
            if ($sod->sumber === 'stok' && abs($r - round($r)) > $this->eps) {
                return $this->_batal('Qty retur "' . $nama . '" harus bilangan bulat (barang dari stok).');
            }
            $nilai = (float) $sod->qty > 0 ? round((float) $sod->total_harga * $r / (float) $sod->qty, 2) : 0;
            $total_nilai += $nilai;
            $baris[] = array('r' => $r, 'sd' => $sd, 'sod' => $sod, 'nama' => $nama, 'nilai' => $nilai,
                'kondisi' => (isset($kondisi[$id_detail]) && $kondisi[$id_detail] === 'rusak') ? 'rusak' : 'baik');
        }
        if (!$baris) {
            return $this->_batal('Isi qty barang yang diretur minimal satu item.');
        }

        // ---- total tagihan baru (tarif PPN & PPh sama dengan SO) ----
        $ppn_d  = round($total_nilai * (float) $so->ppn_persen / 100, 2);
        $pph_d  = round($total_nilai * (float) $so->pph_persen / 100, 2);
        $gt_lama = (float) $so->grand_total;
        $gt_baru = max(0, round($gt_lama - ($total_nilai + $ppn_d - $pph_d), 2));
        $dibayar = $this->Sales_order_model->total_dibayar($so->id);
        $lebih   = max(0, round($dibayar - $gt_baru, 2));
        if ($lebih > 0 && !in_array($penanganan, array('refund', 'kredit'), true)) {
            return $this->_batal('Setelah retur, pembayaran customer melebihi tagihan baru sebesar Rp ' . number_format($lebih, 0, ',', '.') . '. Pilih penanganannya: refund atau kredit.');
        }

        // ---- terapkan ----
        $peringatan = array();
        foreach ($baris as $b) {
            $sod = $b['sod'];
            $r   = $b['r'];
            $qty_baru   = max(0, (float) $sod->qty - $r);
            $total_baru = max(0, round((float) $sod->total_harga - $b['nilai'], 2));
            $this->db->where('id', $sod->id)->update('sales_order_detail', array(
                'qty' => $qty_baru, 'total_harga' => $total_baru,
                'qty_terkirim' => max(0, (float) $sod->qty_terkirim - $r),
            ));
            $this->db->where('id', $b['sd']->id)->update('pm_sj_detail', array('qty' => max(0, (float) $b['sd']->qty - $r)));

            if ($sod->sumber === 'stok') {
                $err = $this->_kembalikan_stok_item($sj, $sod, (int) round($r), $b['kondisi'] === 'baik', $id_user);
                if ($err !== '') {
                    return $this->_batal('"' . $b['nama'] . '": ' . $err);
                }
                if ($b['kondisi'] === 'rusak') {
                    $peringatan[] = $b['nama'] . ' (' . (float) $r . ') rusak: tidak ditambahkan ke stok, catat/proses lewat stok opname atau retur supplier';
                }
            } else {
                $peringatan[] = $b['nama'] . ' (' . (float) $r . ', sumber ' . ($sod->sumber ?: '-') . ') kembali ke gudang tapi tidak otomatis menjadi stok: putuskan simpan / jual lagi';
            }
            $err = $this->_kembalikan_aksesoris($sj, $so, $sod, (float) $b['sd']->qty, $r, $b['kondisi'] === 'baik', $id_user);
            if ($err !== '') {
                return $this->_batal('Aksesoris "' . $b['nama'] . '": ' . $err);
            }
        }

        $this->db->where('id', $so->id)->update('sales_order', array(
            'subtotal'    => max(0, round((float) $so->subtotal - $total_nilai, 2)),
            'ppn_nominal' => max(0, round((float) $so->ppn_nominal - $ppn_d, 2)),
            'pph_nominal' => max(0, round((float) $so->pph_nominal - $pph_d, 2)),
            'grand_total' => $gt_baru,
        ));

        $this->db->insert('so_retur', array(
            'id_so' => (int) $so->id, 'id_sj' => $id_sj, 'alasan' => $alasan,
            'nilai_barang' => $total_nilai, 'ppn_dikurangi' => $ppn_d, 'pph_dikurangi' => $pph_d,
            'grand_total_sebelum' => $gt_lama, 'grand_total_sesudah' => $gt_baru,
            'dibayar' => $dibayar, 'kelebihan_bayar' => $lebih,
            'penanganan' => $lebih > 0 ? $penanganan : null,
            'catatan' => mb_substr(trim((string) $catatan), 0, 255) ?: null,
            'peringatan' => implode("\n", $peringatan),
            'dibuat_oleh' => $id_user ?: null, 'dibuat_at' => date('Y-m-d H:i:s'),
        ));
        $id_retur = (int) $this->db->insert_id();
        foreach ($baris as $b) {
            $this->db->insert('so_retur_item', array(
                'id_retur' => $id_retur, 'id_so_detail' => (int) $b['sod']->id, 'nama' => mb_substr($b['nama'], 0, 255),
                'qty' => $b['r'], 'nilai' => $b['nilai'], 'kondisi' => $b['kondisi'],
                'qty_so_sebelum' => $b['sod']->qty, 'total_harga_sebelum' => $b['sod']->total_harga,
            ));
        }

        $this->Pemenuhan_model->sinkron_status_so($so->id);
        if ($this->db->trans_status() === false) {
            return $this->_batal('Gagal menyimpan retur.');
        }
        $this->db->trans_commit();

        $pesan = 'Retur dicatat. Tagihan SO ' . $so->no_so . ' turun dari Rp ' . number_format($gt_lama, 0, ',', '.') . ' menjadi Rp ' . number_format($gt_baru, 0, ',', '.') . '.';
        if ($lebih > 0) {
            $pesan .= ' Kelebihan bayar Rp ' . number_format($lebih, 0, ',', '.') . ' → ' . $penanganan . '.';
        }
        if ($peringatan) {
            $pesan .= ' Perhatian: ' . implode('; ', $peringatan) . '.';
        }
        return array(true, $pesan);
    }

    // Item dari stok: kembalikan dari pm_sj_stok (urut terbaru dulu). Kondisi baik -> stok bertambah.
    private function _kembalikan_stok_item($sj, $sod, $r, $baik, $id_user)
    {
        if (!$this->db->table_exists('pm_sj_stok')) {
            return '';
        }
        $rows = $this->db->query(
            'SELECT s.id, s.qty, s.id_alokasi FROM pm_sj_stok s JOIN pm_alokasi_stok a ON a.id = s.id_alokasi
              WHERE s.id_sj = ? AND a.id_so_detail = ? ORDER BY s.id DESC FOR UPDATE',
            array((int) $sj->id, (int) $sod->id)
        )->result();
        $sisa = $r;
        foreach ($rows as $x) {
            if ($sisa <= 0) {
                break;
            }
            $ambil = (int) min($sisa, round((float) $x->qty));
            if ($ambil <= 0) {
                continue;
            }
            $a = $this->db->query('SELECT * FROM pm_alokasi_stok WHERE id = ? FOR UPDATE', array((int) $x->id_alokasi))->row();
            if (!$a) {
                continue;
            }
            if ($baik) {
                $err = $this->_mutasi($a, $ambil, 'RETUR_PENGIRIMAN_SO', $sj->id, 'Retur ' . $sj->no_sj, $id_user);
                if ($err !== '') {
                    return $err;
                }
            }
            $qty_a = max(0, (float) $a->qty - $ambil);
            $this->db->where('id', $a->id)->update('pm_alokasi_stok', array(
                'qty'        => $qty_a,
                'qty_keluar' => max(0, (float) $a->qty_keluar - $ambil),
                'status'     => $qty_a <= 0 ? 'batal' : $a->status,
            ));
            if ((float) $x->qty - $ambil <= 0) {
                $this->db->where('id', $x->id)->delete('pm_sj_stok');
            } else {
                $this->db->where('id', $x->id)->update('pm_sj_stok', array('qty' => (float) $x->qty - $ambil));
            }
            $sisa -= $ambil;
        }
        return $sisa > 0 ? 'catatan stok surat jalan tidak cukup untuk qty retur ini (sisa ' . $sisa . ').' : '';
    }

    // Aksesoris SJ dikurangi sebanding dengan porsi barang yang diretur
    private function _kembalikan_aksesoris($sj, $so, $sod, $qty_sj_awal, $r, $baik, $id_user)
    {
        if (!$this->db->table_exists('pm_sj_aksesoris') || $qty_sj_awal <= 0) {
            return '';
        }
        $rows = $this->db->query('SELECT * FROM pm_sj_aksesoris WHERE id_sj = ? AND id_so_detail = ? AND qty > 0 FOR UPDATE',
            array((int) $sj->id, (int) $sod->id))->result();
        foreach ($rows as $x) {
            $kurang = min((float) $x->qty, round((float) $x->qty * $r / $qty_sj_awal, 2));
            if ($kurang <= 0) {
                continue;
            }
            if ($baik && (int) $x->id_barang > 0 && (int) round($kurang) > 0) {
                $src = (object) array('id_barang' => (int) $x->id_barang, 'id_location' => (int) $x->id_location,
                    'opsi' => (string) $x->opsi, 'ukuran' => (string) $x->ukuran, 'id_so' => (int) $so->id);
                $err = $this->_mutasi($src, (int) round($kurang), 'RETUR_PENGIRIMAN_SO', $sj->id, 'Retur aksesoris ' . $x->nama . ' - ' . $sj->no_sj, $id_user);
                if ($err !== '') {
                    return $err;
                }
            }
            $this->db->where('id', $x->id)->update('pm_sj_aksesoris', array('qty' => max(0, (float) $x->qty - $kurang)));
        }
        return '';
    }

    // Sama dengan Pemenuhan_model::_mutasi_stok (private di sana): ubah stok_barang + catat stok_riwayat
    private function _mutasi($a, $delta, $jenis, $id_ref, $ket, $id_user)
    {
        $rows = $this->db->query(
            'SELECT id, stok FROM stok_barang WHERE id_barang = ? AND id_location = ? AND opsi = ? AND ukuran = ? ORDER BY id ASC FOR UPDATE',
            array((int) $a->id_barang, (int) $a->id_location, (string) $a->opsi, (string) $a->ukuran)
        )->result();
        $sebelum = 0;
        foreach ($rows as $r) {
            $sebelum += (int) $r->stok;
        }
        $sesudah = $sebelum + (int) $delta;
        if ($sesudah < 0) {
            return 'stok tidak cukup';
        }
        if ($rows) {
            $this->db->set('stok', 'stok + (' . (int) $delta . ')', false)->where('id', $rows[0]->id)->update('stok_barang');
        } else {
            $this->db->insert('stok_barang', array(
                'id_barang' => (int) $a->id_barang, 'id_location' => (int) $a->id_location,
                'opsi' => (string) $a->opsi, 'ukuran' => (string) $a->ukuran, 'stok' => $sesudah,
            ));
        }
        $so = $this->db->select('no_so')->get_where('sales_order', array('id' => (int) $a->id_so))->row();
        $this->db->insert('stok_riwayat', array(
            'id_barang' => (int) $a->id_barang, 'id_location' => (int) $a->id_location,
            'jenis_transaksi' => $jenis, 'id_referensi' => (int) $id_ref,
            'ukuran' => (string) $a->ukuran, 'opsi' => (string) $a->opsi,
            'qty_masuk' => $delta > 0 ? (int) $delta : 0, 'qty_keluar' => $delta < 0 ? (int) abs($delta) : 0,
            'stok_sebelum' => $sebelum, 'stok_sesudah' => $sesudah,
            'keterangan' => $ket . ($so ? ' (' . $so->no_so . ')' : ''),
            'created_by' => $id_user, 'created_at' => date('Y-m-d H:i:s'),
        ));
        return '';
    }
}
