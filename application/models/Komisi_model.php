<?php defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Komisi Sales
 * ------------------------------------------------------------------
 * Penjualan milik seorang sales = Sales Order (bukan batal) dari customer
 * yang ia input sendiri (customer.created_by = id sales).
 *
 * NILAI PENJUALAN untuk komisi = nilai barang SAJA, tanpa PPN, tanpa PPh,
 * tanpa ongkir & biaya pasang (lihat _sql_penjualan_so). Total tagihan SO
 * (yang sudah berisi PPN) hanya ditampilkan sebagai informasi.
 *
 * BAWAAN: komisi 1% dari nilai penjualan (SO) untuk semua sales
 * (dibuat otomatis sekali; bisa diubah di menu Komisi Sales > Aturan Komisi).
 *
 * Aturan komisi bisa dibuat BERTINGKAT per BULAN (tabel komisi_aturan):
 *   - Penjualan (nilai SO) dalam 1 bulan menentukan tingkat / persen komisi.
 *     Contoh: >= Rp 0 -> 1%, >= Rp 50 jt -> 2%, >= Rp 100 jt -> 3%.
 *   - Persen tingkat yang tercapai berlaku untuk seluruh dasar komisi bulan itu.
 *   - id_sales NULL = aturan umum untuk semua sales.
 *     Kalau seorang sales punya aturan khusus, aturan umum tidak dipakai untuknya.
 *
 * Dasar komisi (tabel komisi_pengaturan, kunci 'dasar_komisi'):
 *   - 'omzet' (default): persen x nilai SO yang dibuat pada bulan itu.
 *   - 'dibayar'        : persen x uang yang SUDAH DITERIMA dari customer pada bulan itu
 *                        (menurut tanggal bayar, PPh / bukti potong tidak dihitung).
 *
 * Periode lebih dari 1 bulan (mis. "tahun ini") dihitung per bulan lalu dijumlah,
 * supaya target bulanan tidak "terbantu" oleh penjualan bulan lain.
 * Tabel dibuat otomatis kalau belum ada (lihat juga database/komisi_sales.sql).
 */
class Komisi_model extends CI_Model
{
    const DASAR_VALID = array('dibayar', 'omzet');

    // true = ongkir & biaya pasang juga TIDAK dihitung sebagai penjualan (hanya nilai barang).
    // Ubah ke false kalau ongkir / biaya pasang tetap mau ikut jadi dasar komisi.
    const KECUALIKAN_ONGKIR_PASANG = true;

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->load->helper('konsinyasi');
        $this->_siapkan_tabel();
    }

    private function _siapkan_tabel()
    {
        static $sudah = false;
        if ($sudah) {
            return;
        }
        $sudah = true;
        if (!$this->db->table_exists('komisi_aturan')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `komisi_aturan` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_sales` INT NULL DEFAULT NULL COMMENT 'NULL = berlaku untuk semua sales',
                `min_penjualan` DECIMAL(18,2) NOT NULL DEFAULT 0 COMMENT 'penjualan minimal per bulan',
                `persen` DECIMAL(6,3) NOT NULL DEFAULT 0,
                `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_komisi_sales` (`id_sales`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        if (!$this->db->table_exists('komisi_pengaturan')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `komisi_pengaturan` (
                `kunci` VARCHAR(50) NOT NULL,
                `nilai` VARCHAR(255) NULL,
                PRIMARY KEY (`kunci`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        // Pengaturan awal (sekali saja): komisi 1% dari nilai penjualan untuk semua sales.
        // Ditandai 'inisialisasi' supaya tidak dibuat ulang kalau admin nanti mengubah / menghapusnya.
        if (!$this->db->where('kunci', 'inisialisasi')->count_all_results('komisi_pengaturan')) {
            if (!$this->db->count_all_results('komisi_aturan')) {
                $this->db->insert('komisi_aturan', array('id_sales' => null, 'min_penjualan' => 0, 'persen' => 1));
            }
            $this->db->query("INSERT IGNORE INTO komisi_pengaturan (kunci, nilai) VALUES ('dasar_komisi', 'omzet')");
            $this->db->query("INSERT IGNORE INTO komisi_pengaturan (kunci, nilai) VALUES ('inisialisasi', '1')");
        }
    }

    // ================= PENGATURAN =================

    public function ada_kolom_pemilik()
    {
        static $ada = null;
        if ($ada === null) {
            $ada = $this->db->field_exists('created_by', 'customer');
        }
        return $ada;
    }

    public function get_dasar()
    {
        $r = $this->db->where('kunci', 'dasar_komisi')->get('komisi_pengaturan')->row();
        $v = $r ? (string) $r->nilai : 'omzet';
        return in_array($v, self::DASAR_VALID, true) ? $v : 'omzet';
    }

    public function set_dasar($nilai)
    {
        if (!in_array($nilai, self::DASAR_VALID, true)) {
            return false;
        }
        return $this->db->query(
            'INSERT INTO komisi_pengaturan (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)',
            array('dasar_komisi', $nilai)
        );
    }

    public function get_sales_list()
    {
        return $this->db->select('id, nama')->where('role', 'sales')
            ->order_by('nama', 'ASC')->get('users')->result();
    }

    public function get_sales($id)
    {
        return $this->db->select('id, nama, role')->where('id', (int) $id)->get('users')->row();
    }

    // Semua aturan + nama sales (untuk halaman pengaturan)
    public function get_semua_aturan()
    {
        return $this->db->select('a.*, u.nama AS nama_sales')
            ->from('komisi_aturan a')
            ->join('users u', 'u.id = a.id_sales', 'left')
            ->order_by('a.id_sales IS NULL', 'DESC', false)
            ->order_by('u.nama', 'ASC')
            ->order_by('a.min_penjualan', 'ASC')
            ->get()->result();
    }

    // Tingkat komisi yang berlaku untuk 1 sales (khusus kalau ada, kalau tidak aturan umum), urut naik
    public function get_tingkat($id_sales)
    {
        static $cache = array();
        $id_sales = (int) $id_sales;
        if (isset($cache[$id_sales])) {
            return $cache[$id_sales];
        }
        $khusus = $this->db->where('id_sales', $id_sales)->order_by('min_penjualan', 'ASC')
            ->get('komisi_aturan')->result();
        $tingkat = $khusus ? $khusus : $this->db->where('id_sales IS NULL', null, false)
            ->order_by('min_penjualan', 'ASC')->get('komisi_aturan')->result();

        $hasil = array();
        foreach ($tingkat as $t) {
            $hasil[] = array('min' => (float) $t->min_penjualan, 'persen' => (float) $t->persen);
        }
        return $cache[$id_sales] = array('khusus' => (bool) $khusus, 'tingkat' => $hasil);
    }

    public function tambah_aturan($id_sales, $min, $persen)
    {
        $id_sales = $id_sales ? (int) $id_sales : null;
        $q = $this->db->where('min_penjualan', $min);
        $id_sales === null ? $q->where('id_sales IS NULL', null, false) : $q->where('id_sales', $id_sales);
        if ($q->count_all_results('komisi_aturan') > 0) {
            return array(false, translate_or('kms_tingkat_sudah_ada', 'Tingkat dengan penjualan minimal yang sama sudah ada. Hapus dulu yang lama.'));
        }
        $ok = $this->db->insert('komisi_aturan', array(
            'id_sales'      => $id_sales,
            'min_penjualan' => $min,
            'persen'        => $persen,
        ));
        return array((bool) $ok, $ok ? translate_or('kms_aturan_disimpan', 'Aturan komisi disimpan.') : translate_or('kms_aturan_gagal', 'Gagal menyimpan aturan komisi.'));
    }

    public function hapus_aturan($id)
    {
        $this->db->where('id', (int) $id)->delete('komisi_aturan');
        return $this->db->affected_rows() > 0;
    }

    // Persen yang berlaku untuk nilai penjualan $omzet + info tingkat berikutnya
    public function cari_tingkat($tingkat, $omzet)
    {
        $persen  = 0.0;
        $berikut = null;
        foreach ($tingkat as $t) {
            if ($omzet + 0.005 >= $t['min']) {
                $persen = $t['persen'];
            } elseif ($berikut === null) {
                $berikut = $t;
            }
        }
        return array('persen' => $persen, 'berikut' => $berikut);
    }

    // ================= DATA PENJUALAN =================

    // Ekspresi SQL nilai penjualan 1 SO untuk dasar komisi:
    //   tagihan (sudah termasuk PPN, dikurangi PPh)  -  PPN  +  PPh  [-  ongkir  -  biaya pasang]
    // Kolom yang tidak ada di tabel sales_order dilewati (dicatat di log CI).
    private function _sql_penjualan_so($a = 'so')
    {
        $e  = sql_tagihan_so($a);
        $ok = true;

        if ($this->db->field_exists('ppn_nominal', 'sales_order')) {
            $e .= " - COALESCE({$a}.ppn_nominal, 0)";
        } else {
            $ok = false;
        }
        if ($this->db->field_exists('pph_nominal', 'sales_order')) {
            $e .= " + COALESCE({$a}.pph_nominal, 0)";
        }
        if (self::KECUALIKAN_ONGKIR_PASANG) {
            foreach (array('biaya_ongkir', 'biaya_pasang') as $k) {
                if ($this->db->field_exists($k, 'sales_order')) {
                    $e .= " - COALESCE({$a}.{$k}, 0)";
                }
            }
        }
        if (!$ok) {
            log_message('error', 'Komisi: kolom sales_order.ppn_nominal tidak ada, PPN belum bisa dikeluarkan dari nilai penjualan.');
        }
        return "GREATEST(0, ({$e}))";
    }

    // SO milik sales pada periode (menurut tanggal SO)
    public function get_so($id_sales, $dari, $sampai)
    {
        if (!$this->ada_kolom_pemilik()) {
            return array();
        }
        $tagihan   = sql_tagihan_so('so');
        $penjualan = $this->_sql_penjualan_so('so');
        $this->db->select("so.id, so.no_so, so.tanggal, so.status, c.nama AS nama_customer,
                {$tagihan} AS tagihan,
                {$penjualan} AS penjualan,
                (SELECT COALESCE(SUM(sp.nominal), 0) FROM sales_order_pembayaran sp
                    WHERE sp.id_so = so.id AND sp.jenis <> 'pph') AS dibayar", false)
            ->from('sales_order so')
            ->join('customer c', 'c.id = so.id_customer', 'inner')
            ->where('c.created_by', (int) $id_sales)
            ->where("COALESCE(so.status, '') <> 'batal'", null, false);
        if ($dari !== '') {
            $this->db->where('so.tanggal >=', $dari);
        }
        if ($sampai !== '') {
            $this->db->where('so.tanggal <=', $sampai . ' 23:59:59');
        }
        return $this->db->order_by('so.tanggal', 'ASC')->order_by('so.id', 'ASC')->get()->result();
    }

    // Pembayaran yang diterima pada periode (menurut tanggal bayar) dari SO milik sales
    public function get_pembayaran($id_sales, $dari, $sampai)
    {
        if (!$this->ada_kolom_pemilik()) {
            return array();
        }
        $tagihan   = sql_tagihan_so('so');
        $penjualan = $this->_sql_penjualan_so('so');
        $this->db->select("sp.id, sp.tanggal, sp.jenis, sp.nominal, so.id AS id_so, so.no_so, c.nama AS nama_customer,
                {$tagihan} AS tagihan_so, {$penjualan} AS penjualan_so", false)
            ->from('sales_order_pembayaran sp')
            ->join('sales_order so', 'so.id = sp.id_so', 'inner')
            ->join('customer c', 'c.id = so.id_customer', 'inner')
            ->where('c.created_by', (int) $id_sales)
            ->where("COALESCE(so.status, '') <> 'batal'", null, false)
            ->where("sp.jenis <> 'pph'", null, false);
        if ($dari !== '') {
            $this->db->where('sp.tanggal >=', $dari);
        }
        if ($sampai !== '') {
            $this->db->where('sp.tanggal <=', $sampai . ' 23:59:59');
        }
        $rows = $this->db->order_by('sp.tanggal', 'ASC')->order_by('sp.id', 'ASC')->get()->result();

        // Uang yang masuk sudah memuat PPN. Bagian yang dihitung komisi = nominal bayar
        // x (nilai penjualan SO / total tagihan SO), jadi PPN ikut terpotong secara proporsional.
        foreach ($rows as $r) {
            $tg = (float) $r->tagihan_so;
            $pj = (float) $r->penjualan_so;
            $r->nominal_dpp = ($tg > 0) ? round((float) $r->nominal * min(1, $pj / $tg), 2) : (float) $r->nominal;
        }
        return $rows;
    }

    // ================= HITUNG KOMISI =================

    /**
     * Hitung komisi 1 sales pada periode $dari..$sampai (Y-m-d, boleh kosong = semua).
     * Return array:
     *   so[], bayar[]          : baris data, masing-masing ditambah ->bulan, ->persen, ->komisi
     *   bulan[]                : per bulan: omzet, diterima, jml_so, persen, dasar, komisi
     *   total                  : omzet, diterima, jml_so, komisi
     *   target                 : info tingkat untuk bulan terakhir periode (persen sekarang, tingkat berikutnya, kurang)
     */
    public function hitung($id_sales, $dari = '', $sampai = '')
    {
        $dasar   = $this->get_dasar();
        $aturan  = $this->get_tingkat($id_sales);
        $tingkat = $aturan['tingkat'];

        $so    = $this->get_so($id_sales, $dari, $sampai);
        $bayar = $this->get_pembayaran($id_sales, $dari, $sampai);

        $bulan = array();
        $baru  = function ($b) {
            return array('bulan' => $b, 'omzet' => 0.0, 'omzet_bruto' => 0.0, 'diterima' => 0.0, 'diterima_dpp' => 0.0, 'jml_so' => 0, 'persen' => 0.0, 'dasar' => 0.0, 'komisi' => 0.0);
        };
        foreach ($so as $r) {
            $r->bulan = substr((string) $r->tanggal, 0, 7);
            if (!isset($bulan[$r->bulan])) {
                $bulan[$r->bulan] = $baru($r->bulan);
            }
            $bulan[$r->bulan]['omzet']       += (float) $r->penjualan;  // tanpa PPN -> penentu tingkat & dasar komisi
            $bulan[$r->bulan]['omzet_bruto'] += (float) $r->tagihan;    // total tagihan (info saja)
            $bulan[$r->bulan]['jml_so']++;
        }
        foreach ($bayar as $r) {
            $r->bulan = substr((string) $r->tanggal, 0, 7);
            if (!isset($bulan[$r->bulan])) {
                $bulan[$r->bulan] = $baru($r->bulan);
            }
            $bulan[$r->bulan]['diterima']     += (float) $r->nominal;      // uang masuk (info)
            $bulan[$r->bulan]['diterima_dpp'] += (float) $r->nominal_dpp;  // bagian tanpa PPN
        }
        ksort($bulan);

        $total = array('omzet' => 0.0, 'diterima' => 0.0, 'jml_so' => 0, 'dasar' => 0.0, 'komisi' => 0.0);
        foreach ($bulan as $k => $b) {
            $t                    = $this->cari_tingkat($tingkat, $b['omzet']);
            $b['persen']          = $t['persen'];
            $b['dasar']           = $dasar === 'omzet' ? $b['omzet'] : $b['diterima_dpp'];
            $b['komisi']          = round($b['dasar'] * $b['persen'] / 100);
            $bulan[$k]            = $b;
            $total['omzet']      += $b['omzet'];
            $total['diterima']   += $b['diterima'];
            $total['jml_so']     += $b['jml_so'];
            $total['dasar']      += $b['dasar'];
            $total['komisi']     += $b['komisi'];
        }

        // Komisi per baris (pakai persen bulannya masing-masing)
        foreach ($so as $r) {
            $r->persen = $bulan[$r->bulan]['persen'];
            $r->komisi = $dasar === 'omzet' ? round((float) $r->penjualan * $r->persen / 100) : null;
        }
        foreach ($bayar as $r) {
            $r->persen = $bulan[$r->bulan]['persen'];
            $r->komisi = $dasar === 'dibayar' ? round((float) $r->nominal_dpp * $r->persen / 100) : null;
        }

        // Target: bulan terakhir pada periode (bulan berjalan kalau periodenya "bulan ini")
        $bln_target = $sampai !== '' ? substr($sampai, 0, 7) : date('Y-m');
        if ($bln_target > date('Y-m')) {
            $bln_target = date('Y-m');
        }
        $omzet_target = isset($bulan[$bln_target]) ? $bulan[$bln_target]['omzet'] : 0.0;
        $t            = $this->cari_tingkat($tingkat, $omzet_target);
        $target = array(
            'bulan'   => $bln_target,
            'omzet'   => $omzet_target,
            'persen'  => $t['persen'],
            'berikut' => $t['berikut'],
            'kurang'  => $t['berikut'] ? max(0, $t['berikut']['min'] - $omzet_target) : 0,
            'masuk_periode' => ($dari === '' || substr($dari, 0, 7) <= $bln_target),
        );

        return array(
            'dasar'   => $dasar,
            'aturan'  => $aturan,
            'so'      => $so,
            'bayar'   => $bayar,
            'bulan'   => $bulan,
            'total'   => $total,
            'target'  => $target,
        );
    }
}