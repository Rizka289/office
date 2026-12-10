<?php defined('BASEPATH') or exit('No direct script access allowed');

/**
 * PEMBATALAN SO SETELAH PROSES BERJALAN ("customer tidak jadi beli")
 * ------------------------------------------------------------------
 * Merangkai fungsi pembatalan yang SUDAH ADA di Pemenuhan_model, urut dan lengkap:
 *   1. Surat jalan gudang aktif -> batal_sj()   (barang kembali ke stok / siap kirim, qty terkirim turun)
 *   2. Stok yang dialokasikan   -> lepas_alokasi()
 *   3. SPK antri / proses       -> aksi_spk('batal')
 *   4. PO belum diterima & belum dibayar -> aksi_po('batal')
 *   5. SO jadi "batal" + alasan & penanganan DP dicatat (tabel sales_order_batal)
 *
 * TIDAK dibatalkan otomatis (ditampilkan sebagai peringatan, diputuskan manual):
 *   - surat jalan dropship (barang dikirim supplier langsung ke customer)
 *   - SPK yang sudah selesai (barang jadi) & PO yang sudah diterima / sudah dibayar
 *   - SO berstatus "selesai" (itu retur, bukan pembatalan)
 * Pembayaran customer TIDAK dihapus (jejak keuangan tetap); penanganannya dicatat: refund / hangus / kredit.
 * Tiap langkah punya transaksi sendiri: kalau satu langkah gagal, langkah sebelumnya tetap sah dan
 * proses bisa diulang (tidak ada yang dobel).
 */
class So_batal_model extends CI_Model
{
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
        $this->db->query("CREATE TABLE IF NOT EXISTS `sales_order_batal` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_so` INT UNSIGNED NOT NULL,
            `alasan` VARCHAR(500) NOT NULL,
            `nominal_dibayar` DECIMAL(18,2) NOT NULL DEFAULT 0,
            `penanganan_dp` VARCHAR(20) NULL COMMENT 'refund | hangus | kredit',
            `catatan_dp` VARCHAR(255) NULL,
            `langkah` TEXT NULL COMMENT 'apa saja yang dibatalkan otomatis',
            `peringatan` TEXT NULL COMMENT 'yang masih perlu ditindaklanjuti manual',
            `dibatalkan_oleh` INT UNSIGNED NULL,
            `dibatalkan_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_so_batal` (`id_so`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->db_debug = $debug;
    }

    public function info($id_so)
    {
        return $this->db->get_where('sales_order_batal', array('id_so' => (int) $id_so))->row();
    }

    // Apa saja yang terkait SO ini dan akan diapakan
    public function ringkas($id_so)
    {
        $id = (int) $id_so;
        $r  = array('so' => $this->db->get_where('sales_order', array('id' => $id))->row());
        $r['sj_gudang']  = $this->db->where(array('id_so' => $id, 'jenis' => 'gudang', 'status' => 'terkirim'))->get('pm_sj')->result();
        $r['sj_dropship'] = $this->db->where('id_so', $id)->where('jenis', 'dropship')->where('status <>', 'batal')->get('pm_sj')->result();
        $r['alokasi'] = $this->db->table_exists('pm_alokasi_stok')
            ? $this->db->where(array('id_so' => $id, 'status' => 'aktif'))->get('pm_alokasi_stok')->result() : array();
        $r['spk_batal'] = $r['spk_jadi'] = $r['po_batal'] = $r['po_tahan'] = array();
        foreach ($this->db->where('id_so', $id)->where('status <>', 'batal')->get('pm_spk')->result() as $s) {
            if (in_array($s->status, array('antri', 'proses'), true)) {
                $r['spk_batal'][] = $s;
            } else {
                $r['spk_jadi'][] = $s;
            }
        }
        foreach ($this->db->where('id_so', $id)->where('status <>', 'batal')->get('pm_po')->result() as $p) {
            $q = $this->db->select_sum('qty_diterima', 't')->where('id_po', $p->id)->get('pm_po_detail')->row();
            $p->diterima = $q ? (float) $q->t : 0;
            if (in_array($p->status, array('draft', 'approved', 'dipesan'), true) && $p->diterima <= 0 && (float) $p->total_bayar <= 0) {
                $r['po_batal'][] = $p;
            } else {
                $r['po_tahan'][] = $p;
            }
        }
        $r['dibayar'] = $this->Sales_order_model->total_dibayar($id);
        $r['boleh']   = $r['so'] && in_array($r['so']->status, array('confirmed', 'produksi', 'terkirim'), true);
        return $r;
    }

    // return array(ok, pesan)
    public function batalkan($id_so, $alasan, $penanganan, $catatan_dp, $id_user)
    {
        $r = $this->ringkas($id_so);
        if (!$r['so']) {
            return array(false, 'SO tidak ditemukan.');
        }
        if (!$r['boleh']) {
            return array(false, 'SO berstatus "' . $r['so']->status . '" tidak bisa dibatalkan dari sini. (SO draft dibatalkan lewat tombol Batal biasa; SO selesai itu retur.)');
        }
        $alasan = mb_substr(trim((string) $alasan), 0, 500);
        if (mb_strlen($alasan) < 5) {
            return array(false, 'Isi alasan pembatalan (minimal 5 huruf).');
        }
        if ($r['sj_dropship']) {
            return array(false, 'Ada surat jalan dropship (barang dikirim supplier langsung ke customer). Itu tidak bisa dibalik otomatis; selesaikan dulu dengan supplier.');
        }
        if ($r['dibayar'] > 0 && !in_array($penanganan, array('refund', 'hangus', 'kredit'), true)) {
            return array(false, 'Customer sudah membayar. Pilih penanganannya: refund, hangus, atau kredit.');
        }

        $log = array();
        $berhenti = function ($pesan) use (&$log) {
            return array(false, $pesan . ($log ? ' — sudah dikerjakan sebelum gagal: ' . implode('; ', $log) . '. Perbaiki lalu ulangi, langkah yang sudah selesai tidak akan dobel.' : ''));
        };

        foreach ($r['sj_gudang'] as $sj) {
            $h = $this->Pemenuhan_model->batal_sj($sj->id);
            if (!$h[0]) {
                return $berhenti('Surat jalan ' . $sj->no_sj . ' gagal dibatalkan: ' . $h[1]);
            }
            $log[] = 'SJ ' . $sj->no_sj . ' dibatalkan (barang kembali)';
        }
        // alokasi diambil ulang: qty_keluar sudah berkurang setelah SJ dibatalkan
        $alokasi = $this->db->table_exists('pm_alokasi_stok')
            ? $this->db->where(array('id_so' => (int) $id_so, 'status' => 'aktif'))->get('pm_alokasi_stok')->result() : array();
        foreach ($alokasi as $a) {
            $h = $this->Pemenuhan_model->lepas_alokasi($a->id);
            if (!$h[0]) {
                return $berhenti('Alokasi stok gagal dilepas: ' . $h[1]);
            }
            $log[] = 'alokasi stok dilepas';
        }
        foreach ($r['spk_batal'] as $s) {
            $h = $this->Pemenuhan_model->aksi_spk($s->id, 'batal');
            if (!$h[0]) {
                return $berhenti('SPK ' . $s->no_spk . ' gagal dibatalkan: ' . $h[1]);
            }
            $log[] = 'SPK ' . $s->no_spk . ' dibatalkan';
        }
        foreach ($r['po_batal'] as $p) {
            $h = $this->Pemenuhan_model->aksi_po($p->id, 'batal', $id_user, 'SO dibatalkan (customer tidak jadi): ' . $alasan);
            if (!$h[0]) {
                return $berhenti('PO ' . $p->no_po . ' gagal dibatalkan: ' . $h[1]);
            }
            $log[] = 'PO ' . $p->no_po . ' dibatalkan' . ($p->status === 'dipesan' ? ' (sudah dipesan: beri tahu supplier!)' : '');
        }

        // yang tersisa (tidak dibatalkan otomatis)
        $sisa = $this->ringkas($id_so);
        $peringatan = array();
        foreach ($sisa['spk_jadi'] as $s) {
            $peringatan[] = 'SPK ' . $s->no_spk . ' sudah selesai: barang jadi perlu diputuskan (simpan jadi stok / jual ke customer lain)';
        }
        foreach ($sisa['po_tahan'] as $p) {
            $peringatan[] = 'PO ' . $p->no_po . ' (' . $p->status . ($p->diterima > 0 ? ', barang sudah diterima' : '') . ((float) $p->total_bayar > 0 ? ', sudah dibayar ke supplier' : '') . ') tidak dibatalkan otomatis';
        }

        // SO -> batal (hanya kalau statusnya masih aktif; SO yang baru saja dibatalkan orang lain tidak ditimpa)
        $this->db->where('id', (int) $id_so)->where_in('status', array('confirmed', 'produksi', 'terkirim'))->update('sales_order', array('status' => 'batal'));
        if ($this->db->affected_rows() < 1) {
            return $berhenti('Status SO gagal diubah ke batal');
        }
        $this->db->insert('sales_order_batal', array(
            'id_so'           => (int) $id_so,
            'alasan'          => $alasan,
            'nominal_dibayar' => $r['dibayar'],
            'penanganan_dp'   => $r['dibayar'] > 0 ? $penanganan : null,
            'catatan_dp'      => mb_substr(trim((string) $catatan_dp), 0, 255) ?: null,
            'langkah'         => implode("\n", $log),
            'peringatan'      => implode("\n", $peringatan),
            'dibatalkan_oleh' => $id_user ?: null,
            'dibatalkan_at'   => date('Y-m-d H:i:s'),
        ));
        $pesan = 'SO ' . $r['so']->no_so . ' dibatalkan.';
        if ($peringatan) {
            $pesan .= ' Perhatian: ' . implode('; ', $peringatan) . '.';
        }
        return array(true, $pesan);
    }
}
