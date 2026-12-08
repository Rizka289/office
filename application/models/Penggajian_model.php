<?php defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Penggajian (menu HRD)
 * ------------------------------------------------------------------
 * hrd_karyawan      : daftar karyawan yang digaji. TIDAK harus punya akun sistem
 *                     (tukang kebun, OB, satpam, dll cukup nama + gaji).
 *                     id_user (opsional) = akun login; wajib untuk sales supaya komisinya ikut.
 * penggajian        : 1 baris per bulan (periode 'YYYY-MM'), status draft / final
 * penggajian_detail : rincian per karyawan pada bulan itu (id_karyawan)
 *
 * Total diterima = gaji pokok + tunjangan + KOMISI + bonus + LEMBUR - potongan - POTONGAN ABSENSI
 *   LEMBUR & POTONGAN ABSENSI dari data mesin fingerprint (Absensi_fp_model), hanya untuk
 *   karyawan yang PIN finger-nya diisi dan kalau bulan itu sudah ada data finger yang diimport.
 *   KOMISI hanya untuk karyawan yang akunnya ber-role sales, diambil dari Komisi_model
 *   (menu Komisi Sales) untuk bulan yang sama.
 *
 * Draft  : bonus / potongan / catatan bisa diubah, "Hitung ulang" menarik lagi gaji & komisi terbaru.
 * Final  : angka dikunci (komisi tidak berubah walaupun SO bulan itu diubah belakangan).
 * Tabel dibuat otomatis kalau belum ada (lihat juga database/penggajian.sql).
 * Data versi lama (hrd_gaji_karyawan, per user) dipindahkan otomatis ke hrd_karyawan.
 */
class Penggajian_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->_siapkan_tabel();
        $this->load->model('Absensi_fp_model');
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

        if (!$this->db->table_exists('hrd_karyawan')) {
            $this->_sql("CREATE TABLE IF NOT EXISTS `hrd_karyawan` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_user` INT NULL DEFAULT NULL COMMENT 'akun sistem (opsional)',
                `nama` VARCHAR(150) NOT NULL,
                `jabatan` VARCHAR(100) NULL,
                `no_hp` VARCHAR(30) NULL,
                `no_rekening` VARCHAR(100) NULL,
                `ikut_gaji` TINYINT(1) NOT NULL DEFAULT 1,
                `gaji_pokok` DECIMAL(18,2) NOT NULL DEFAULT 0,
                `tunjangan` DECIMAL(18,2) NOT NULL DEFAULT 0,
                `potongan` DECIMAL(18,2) NOT NULL DEFAULT 0 COMMENT 'potongan tetap per bulan (BPJS, kasbon, dll)',
                `keterangan` VARCHAR(255) NULL,
                `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_karyawan_user` (`id_user`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            // Pindahkan data versi lama (gaji per user)
            if ($this->db->table_exists('hrd_gaji_karyawan')) {
                $this->_sql("INSERT INTO hrd_karyawan (id_user, nama, jabatan, ikut_gaji, gaji_pokok, tunjangan, potongan)
                    SELECT g.id_user, u.nama, g.jabatan, g.ikut_gaji, g.gaji_pokok, g.tunjangan, g.potongan
                      FROM hrd_gaji_karyawan g JOIN users u ON u.id = g.id_user");
            }
        }
        $this->_sql("CREATE TABLE IF NOT EXISTS `penggajian` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `periode` CHAR(7) NOT NULL COMMENT 'YYYY-MM',
            `status` VARCHAR(10) NOT NULL DEFAULT 'draft' COMMENT 'draft / final',
            `catatan` VARCHAR(255) NULL,
            `created_by` INT NULL,
            `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
            `final_by` INT NULL,
            `final_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_penggajian_periode` (`periode`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->_sql("CREATE TABLE IF NOT EXISTS `penggajian_detail` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_penggajian` INT UNSIGNED NOT NULL,
            `id_karyawan` INT UNSIGNED NULL,
            `id_user` INT NULL,
            `nama` VARCHAR(150) NULL,
            `role` VARCHAR(30) NULL,
            `jabatan` VARCHAR(100) NULL,
            `no_rekening` VARCHAR(100) NULL,
            `gaji_pokok` DECIMAL(18,2) NOT NULL DEFAULT 0,
            `tunjangan` DECIMAL(18,2) NOT NULL DEFAULT 0,
            `penjualan` DECIMAL(18,2) NOT NULL DEFAULT 0 COMMENT 'nilai penjualan sales bulan itu (info)',
            `persen_komisi` DECIMAL(6,3) NOT NULL DEFAULT 0,
            `komisi` DECIMAL(18,2) NOT NULL DEFAULT 0,
            `bonus` DECIMAL(18,2) NOT NULL DEFAULT 0,
            `potongan` DECIMAL(18,2) NOT NULL DEFAULT 0,
            `total` DECIMAL(18,2) NOT NULL DEFAULT 0,
            `catatan` VARCHAR(255) NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_penggajian_karyawan` (`id_penggajian`, `id_karyawan`),
            KEY `idx_pd_user` (`id_user`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // penggajian_detail versi lama (per id_user) -> tambah id_karyawan
        if (!$this->db->field_exists('id_karyawan', 'penggajian_detail')) {
            $this->_sql("ALTER TABLE penggajian_detail
                ADD COLUMN `id_karyawan` INT UNSIGNED NULL AFTER `id_penggajian`,
                ADD COLUMN `no_rekening` VARCHAR(100) NULL AFTER `jabatan`,
                MODIFY `id_user` INT NULL");
            // karyawan lama yang belum ada di hrd_karyawan (jaga-jaga)
            $this->_sql("INSERT INTO hrd_karyawan (id_user, nama, ikut_gaji)
                SELECT d.id_user, MAX(d.nama), 0 FROM penggajian_detail d
                  LEFT JOIN hrd_karyawan k ON k.id_user = d.id_user
                 WHERE k.id IS NULL AND d.id_user IS NOT NULL GROUP BY d.id_user");
            $this->_sql("UPDATE penggajian_detail d JOIN hrd_karyawan k ON k.id_user = d.id_user SET d.id_karyawan = k.id");
            $this->_sql("ALTER TABLE penggajian_detail DROP INDEX `uk_penggajian_user`,
                ADD UNIQUE KEY `uk_penggajian_karyawan` (`id_penggajian`, `id_karyawan`)");
        }
        // kolom absensi fingerprint
        if (!$this->db->field_exists('upah_lembur', 'penggajian_detail')) {
            $this->_sql("ALTER TABLE penggajian_detail
                ADD COLUMN `hadir` INT NOT NULL DEFAULT 0 AFTER `komisi`,
                ADD COLUMN `alpa` INT NOT NULL DEFAULT 0 AFTER `hadir`,
                ADD COLUMN `telat_menit` INT NOT NULL DEFAULT 0 AFTER `alpa`,
                ADD COLUMN `lembur_jam` INT NOT NULL DEFAULT 0 AFTER `telat_menit`,
                ADD COLUMN `upah_lembur` DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER `lembur_jam`,
                ADD COLUMN `potongan_absen` DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER `upah_lembur`");
        }
        // menit pulang sebelum jam pulang (setengah hari dll)
        if (!$this->db->field_exists('pulang_cepat_menit', 'penggajian_detail')) {
            $this->_sql("ALTER TABLE penggajian_detail ADD COLUMN `pulang_cepat_menit` INT NOT NULL DEFAULT 0 AFTER `telat_menit`");
        }
        $this->db->db_debug = $debug;
    }

    // Jalankan SQL penyiapan; kalau gagal dicatat di log (halaman tetap jalan)
    private function _sql($sql)
    {
        if (!$this->db->query($sql)) {
            $e = $this->db->error();
            log_message('error', 'Penggajian_model: ' . $e['message'] . ' | ' . preg_replace('/\s+/', ' ', substr($sql, 0, 120)));
            return false;
        }
        return true;
    }

    // ================= DATA KARYAWAN =================

    // Semua karyawan (dengan / tanpa akun sistem)
    public function get_karyawan()
    {
        return $this->db->select('k.*, u.role, u.nama AS nama_akun, u.username')
            ->from('hrd_karyawan k')
            ->join('users u', 'u.id = k.id_user', 'left')
            ->order_by('k.ikut_gaji', 'DESC')
            ->order_by('k.nama', 'ASC')
            ->get()->result();
    }

    public function get_karyawan_by_id($id)
    {
        return $this->db->where('id', (int) $id)->get('hrd_karyawan')->row();
    }

    // Akun sistem yang belum terdaftar sebagai karyawan (untuk pilihan "akun sistem")
    public function get_user_belum_terdaftar()
    {
        return $this->db->select('u.id, u.nama, u.role')
            ->from('users u')
            ->join('hrd_karyawan k', 'k.id_user = u.id', 'left')
            ->where('k.id IS NULL', null, false)
            ->order_by('u.nama', 'ASC')
            ->get()->result();
    }

    // $d: nama, jabatan, no_hp, no_rekening, gaji_pokok, tunjangan, potongan, keterangan, id_user (0 = tanpa akun)
    public function tambah_karyawan($d)
    {
        $id_user = (int) $d['id_user'];
        if ($id_user > 0) {
            $u = $this->db->select('id, nama')->where('id', $id_user)->get('users')->row();
            if (!$u) {
                return array(false, translate_or('pgj_akun_tidak_ada', 'Akun sistem tidak ditemukan.'));
            }
            if ($this->db->where('id_user', $id_user)->count_all_results('hrd_karyawan') > 0) {
                return array(false, translate_or('pgj_akun_sudah_terdaftar', 'Akun ini sudah terdaftar sebagai karyawan.'));
            }
            if ($d['nama'] === '') {
                $d['nama'] = $u->nama;
            }
        }
        if ($d['nama'] === '') {
            return array(false, translate_or('pgj_nama_wajib', 'Nama karyawan wajib diisi.'));
        }
        $pin_fp = isset($d['pin_fp']) ? $d['pin_fp'] : '';
        if ($pin_fp !== '' && $this->Absensi_fp_model->pin_dipakai($pin_fp)) {
            return array(false, translate_or('pgj_fp_pin_dipakai', 'PIN finger sudah dipakai karyawan lain:') . ' ' . $pin_fp);
        }
        $ok = $this->db->insert('hrd_karyawan', array(
            'id_user'     => $id_user > 0 ? $id_user : null,
            'pin_fp'      => $pin_fp !== '' ? $pin_fp : null,
            'nama'        => $d['nama'],
            'jabatan'     => $d['jabatan'],
            'no_hp'       => $d['no_hp'],
            'no_rekening' => $d['no_rekening'],
            'ikut_gaji'   => 1,
            'gaji_pokok'  => $d['gaji_pokok'],
            'tunjangan'   => $d['tunjangan'],
            'potongan'    => $d['potongan'],
            'keterangan'  => $d['keterangan'],
        ));
        return array((bool) $ok, $ok
            ? translate_or('pgj_karyawan_ditambah', 'Karyawan ditambahkan:') . ' ' . $d['nama']
            : translate_or('pgj_gagal_simpan', 'Gagal menyimpan.'));
    }

    // Ubah banyak karyawan sekaligus. $rows: [id => [nama, jabatan, no_rekening, ikut_gaji, gaji_pokok, tunjangan, potongan]]
    public function simpan_karyawan_massal($rows)
    {
        $n = 0;
        foreach ($rows as $id => $r) {
            $data = array(
                'jabatan'     => $r['jabatan'],
                'no_rekening' => $r['no_rekening'],
                'ikut_gaji'   => $r['ikut_gaji'] ? 1 : 0,
                'gaji_pokok'  => $r['gaji_pokok'],
                'tunjangan'   => $r['tunjangan'],
                'potongan'    => $r['potongan'],
            );
            if ($r['nama'] !== '') {
                $data['nama'] = $r['nama'];
            }
            // PIN finger: kosong = tidak pakai finger; PIN yang sudah dipakai karyawan lain diabaikan
            if (array_key_exists('hari_libur', $r)) {
                $data['hari_libur'] = $r['hari_libur']; // null = ikut aturan umum
            }
            if (array_key_exists('pin_fp', $r)) {
                if ($r['pin_fp'] === '') {
                    $data['pin_fp'] = null;
                } elseif (!$this->Absensi_fp_model->pin_dipakai($r['pin_fp'], (int) $id)) {
                    $data['pin_fp'] = $r['pin_fp'];
                }
            }
            $this->db->where('id', (int) $id)->update('hrd_karyawan', $data);
            $n++;
        }
        return $n;
    }

    // Hapus karyawan. Kalau sudah pernah digaji -> hanya dinonaktifkan (riwayat slip tetap ada).
    public function hapus_karyawan($id)
    {
        $k = $this->get_karyawan_by_id($id);
        if (!$k) {
            return array(false, translate_or('pgj_karyawan_tidak_ada', 'Karyawan tidak ditemukan.'));
        }
        if ($this->db->where('id_karyawan', (int) $id)->count_all_results('penggajian_detail') > 0) {
            $this->db->where('id', (int) $id)->update('hrd_karyawan', array('ikut_gaji' => 0));
            return array(true, $k->nama . ' ' . translate_or('pgj_dinonaktifkan', 'sudah punya riwayat gaji, jadi dinonaktifkan (tidak ikut penggajian berikutnya).'));
        }
        $this->db->where('id', (int) $id)->delete('hrd_karyawan');
        return array(true, $k->nama . ' ' . translate_or('pgj_karyawan_dihapus', 'dihapus.'));
    }

    // Karyawan yang ikut digaji
    private function _karyawan_aktif()
    {
        return $this->db->select('k.id, k.id_user, k.pin_fp, k.hari_libur, COALESCE(u.nama, k.nama) AS nama, u.role, k.jabatan, k.no_rekening,
                k.gaji_pokok, k.tunjangan, k.potongan', false)
            ->from('hrd_karyawan k')
            ->join('users u', 'u.id = k.id_user', 'left')
            ->where('k.ikut_gaji', 1)
            ->order_by('nama', 'ASC')
            ->get()->result();
    }

    // ================= PENGGAJIAN =================

    public function get_daftar()
    {
        return $this->db->select('p.*, COUNT(d.id) AS jml_karyawan,
                COALESCE(SUM(d.gaji_pokok + d.tunjangan), 0) AS total_gaji,
                COALESCE(SUM(d.komisi), 0) AS total_komisi,
                COALESCE(SUM(d.bonus + d.upah_lembur), 0) AS total_bonus,
                COALESCE(SUM(d.potongan + d.potongan_absen), 0) AS total_potongan,
                COALESCE(SUM(d.total), 0) AS total_bayar', false)
            ->from('penggajian p')
            ->join('penggajian_detail d', 'd.id_penggajian = p.id', 'left')
            ->group_by('p.id')
            ->order_by('p.periode', 'DESC')
            ->get()->result();
    }

    public function get($id)
    {
        return $this->db->where('id', (int) $id)->get('penggajian')->row();
    }

    public function get_detail($id_penggajian)
    {
        return $this->db->where('id_penggajian', (int) $id_penggajian)
            ->order_by('nama', 'ASC')->get('penggajian_detail')->result();
    }

    public function get_baris($id_detail)
    {
        return $this->db->select('d.*, p.periode, p.status')
            ->from('penggajian_detail d')
            ->join('penggajian p', 'p.id = d.id_penggajian', 'inner')
            ->where('d.id', (int) $id_detail)
            ->get()->row();
    }

    // Komisi sales untuk 1 bulan, dari menu Komisi Sales
    private function _komisi($id_user, $periode)
    {
        $this->load->model('Komisi_model');
        $dari   = $periode . '-01';
        $sampai = date('Y-m-t', strtotime($dari));
        $h      = $this->Komisi_model->hitung($id_user, $dari, $sampai);
        $persen = isset($h['bulan'][$periode]) ? $h['bulan'][$periode]['persen'] : 0;
        return array(
            'penjualan' => (float) $h['total']['omzet'],
            'persen'    => (float) $persen,
            'komisi'    => (float) $h['total']['komisi'],
        );
    }

    // ================= ABSENSI PROPORSIONAL GAJI =================
    // Potongan alpa / telat & upah lembur dihitung dari gaji MASING-MASING karyawan:
    //   upah per hari  = gaji dasar / jumlah hari kerja bulan itu (aktual, sesuai hari libur karyawan)
    //   upah per jam   = upah per hari / jam kerja per hari (jam pulang - jam masuk di Aturan jam kerja)
    //   upah per menit = upah per jam / 60
    //   potongan absen = alpa x upah per hari + (menit telat + menit pulang cepat) x upah per menit
    //   upah lembur    = jam lembur x upah per jam x LEMBUR_PENGALI
    // Kalau gaji dasar 0 / jam kerja tidak valid, dipakai angka tarif tetap dari Aturan jam kerja (cara lama).
    const MODE_PROPORSIONAL        = true;  // false = kembali ke tarif tetap yang sama untuk semua karyawan
    const DASAR_TERMASUK_TUNJANGAN = false; // true = dasar hitung gaji pokok + tunjangan
    const LEMBUR_PENGALI           = 1;     // mis. 1.5 kalau lembur dibayar 1,5x upah per jam

    // Jumlah hari kerja SEBULAN PENUH (bukan s/d data terakhir), memakai hari libur karyawan
    // ($hari_libur null = ikut libur umum, string "0,6" = libur khusus karyawan itu)
    public function hari_kerja_penuh($periode, $hari_libur = null)
    {
        $libur = $hari_libur === null
            ? (array) $this->Absensi_fp_model->daftar_libur()
            : array_filter(explode(',', (string) $hari_libur), 'strlen');
        $libur = array_map('strval', $libur);
        $n     = 0;
        $akhir = (int) date('t', strtotime($periode . '-01'));
        for ($i = 1; $i <= $akhir; $i++) {
            $w = date('w', strtotime(sprintf('%s-%02d', $periode, $i)));
            if (!in_array((string) $w, $libur, true)) {
                $n++;
            }
        }
        return $n;
    }

    // Tarif per hari / jam / menit seorang karyawan (null kalau tidak bisa dihitung)
    public function tarif_absensi($k, $periode)
    {
        $dasar = (float) $k->gaji_pokok + (self::DASAR_TERMASUK_TUNJANGAN ? (float) $k->tunjangan : 0);
        $a     = $this->Absensi_fp_model->aturan();
        $jam   = (strtotime((string) $a->jam_pulang) - strtotime((string) $a->jam_masuk)) / 3600;
        $hk    = $this->hari_kerja_penuh($periode, $k->hari_libur);
        if ($dasar <= 0 || $jam <= 0 || $hk <= 0) {
            return null;
        }
        $per_hari = $dasar / $hk;
        $per_jam  = $per_hari / $jam;
        return array('hari' => $per_hari, 'jam' => $per_jam, 'menit' => $per_jam / 60, 'hari_kerja' => $hk, 'jam_kerja' => $jam);
    }

    // Total menit karyawan pulang sebelum jam pulang (hari kerja, scan masuk & pulang lengkap).
    // Jadi masuk tepat waktu lalu pulang jam 12 = kurang 4 jam = setengah hari upah.
    private function _menit_pulang_cepat($k, $periode)
    {
        if ((string) $k->pin_fp === '') {
            return 0;
        }
        $a     = $this->Absensi_fp_model->aturan();
        $menit = function ($t) {
            $x = explode(':', (string) $t);
            return ((int) $x[0]) * 60 + (isset($x[1]) ? (int) $x[1] : 0);
        };
        $std   = $menit($a->jam_pulang);
        $libur = $k->hari_libur === null
            ? (array) $this->Absensi_fp_model->daftar_libur()
            : array_filter(explode(',', (string) $k->hari_libur), 'strlen');
        $libur = array_map('strval', $libur);
        $total = 0;
        foreach ($this->Absensi_fp_model->harian($periode, $k->pin_fp) as $h) {
            if (in_array((string) date('w', strtotime($h->tanggal)), $libur, true)) {
                continue;
            }
            list($telat, $lembur, $hanya_pulang) = $this->Absensi_fp_model->hitung_hari($h, $a);
            if ((int) $h->n < 2 || $hanya_pulang) {
                continue;
            }
            $kurang = $std - $menit($h->pulang);
            if ($kurang > 0) {
                $total += $kurang;
            }
        }
        return $total;
    }

    // Angka absensi 1 karyawan (hadir, alpa, telat, lembur dari mesin) + upah lembur & potongan absensi proporsional gaji
    public function angka_absensi($k, $periode)
    {
        $fp = $this->Absensi_fp_model->angka_karyawan($k->pin_fp, $periode, $k->hari_libur);
        $fp['pulang_cepat_menit'] = 0;
        if (!self::MODE_PROPORSIONAL) {
            return $fp;
        }
        $t = $this->tarif_absensi($k, $periode);
        if ($t === null) {
            return $fp;
        }
        $fp['pulang_cepat_menit'] = ((int) $fp['hadir'] > 0) ? $this->_menit_pulang_cepat($k, $periode) : 0;
        $fp['potongan_absen'] = round((int) $fp['alpa'] * $t['hari']
            + ((int) $fp['telat_menit'] + (int) $fp['pulang_cepat_menit']) * $t['menit']);
        $fp['upah_lembur']    = round((int) $fp['lembur_jam'] * $t['jam'] * self::LEMBUR_PENGALI);
        return $fp;
    }

    private function _total($r)
    {
        $lembur = isset($r['upah_lembur']) ? (float) $r['upah_lembur'] : 0;
        $absen  = isset($r['potongan_absen']) ? (float) $r['potongan_absen'] : 0;
        return round((float) $r['gaji_pokok'] + (float) $r['tunjangan'] + (float) $r['komisi'] + (float) $r['bonus'] + $lembur
            - (float) $r['potongan'] - $absen, 2);
    }

    // Data gaji + komisi terbaru untuk 1 karyawan
    private function _angka_terbaru($k, $periode)
    {
        $r = array(
            'nama'          => $k->nama,
            'role'          => $k->role,
            'jabatan'       => $k->jabatan,
            'no_rekening'   => $k->no_rekening,
            'id_user'       => $k->id_user ? (int) $k->id_user : null,
            'gaji_pokok'    => (float) $k->gaji_pokok,
            'tunjangan'     => (float) $k->tunjangan,
            'penjualan'     => 0,
            'persen_komisi' => 0,
            'komisi'        => 0,
        );
        if ($k->id_user && $k->role === 'sales') {
            $km                   = $this->_komisi((int) $k->id_user, $periode);
            $r['penjualan']       = $km['penjualan'];
            $r['persen_komisi']   = $km['persen'];
            $r['komisi']          = $km['komisi'];
        }
        // absensi fingerprint bulan itu (hadir, alpa, telat, lembur, upah lembur, potongan absensi)
        $fp = $this->angka_absensi($k, $periode);
        unset($fp['hari_kerja']);
        return array_merge($r, $fp);
    }

    // Buat penggajian 1 bulan dari data karyawan + komisi sales
    public function buat($periode, $id_user)
    {
        if ($this->db->where('periode', $periode)->count_all_results('penggajian') > 0) {
            return array(false, translate_or('pgj_periode_sudah_ada', 'Penggajian bulan ini sudah dibuat.'), 0);
        }
        $karyawan = $this->_karyawan_aktif();
        if (!$karyawan) {
            return array(false, translate_or('pgj_belum_ada_karyawan', 'Belum ada karyawan yang ikut digaji. Tambahkan dulu di menu Data Karyawan.'), 0);
        }

        $this->db->trans_begin();
        $this->db->insert('penggajian', array('periode' => $periode, 'status' => 'draft', 'created_by' => $id_user ?: null));
        $id = (int) $this->db->insert_id();
        foreach ($karyawan as $k) {
            $r = $this->_angka_terbaru($k, $periode);
            $r['id_penggajian'] = $id;
            $r['id_karyawan']   = (int) $k->id;
            $r['bonus']         = 0;
            $r['potongan']      = (float) $k->potongan;
            $r['total']         = $this->_total($r);
            $this->db->insert('penggajian_detail', $r);
        }
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return array(false, translate_or('pgj_gagal_buat', 'Gagal membuat penggajian.'), 0);
        }
        $this->db->trans_commit();
        return array(true, translate_or('pgj_berhasil_buat', 'Penggajian dibuat. Periksa bonus / potongan lalu finalkan.'), $id);
    }

    // Draft: tarik lagi gaji pokok, tunjangan & komisi terbaru; tambah karyawan baru, buang yang tidak ikut gaji lagi.
    // Bonus, potongan & catatan yang sudah diisi tetap dipakai.
    public function hitung_ulang($id)
    {
        $p = $this->get($id);
        if (!$p || $p->status !== 'draft') {
            return array(false, translate_or('pgj_sudah_final', 'Penggajian sudah final, tidak bisa diubah.'));
        }
        $lama = array();
        foreach ($this->get_detail($id) as $d) {
            $lama[(int) $d->id_karyawan] = $d;
        }

        $this->db->trans_begin();
        $ada = array();
        foreach ($this->_karyawan_aktif() as $k) {
            $r = $this->_angka_terbaru($k, $p->periode);
            if (isset($lama[(int) $k->id])) {
                $d             = $lama[(int) $k->id];
                $r['bonus']    = (float) $d->bonus;
                $r['potongan'] = (float) $d->potongan;
                $r['total']    = $this->_total($r);
                $this->db->where('id', $d->id)->update('penggajian_detail', $r);
            } else {
                $r['id_penggajian'] = (int) $id;
                $r['id_karyawan']   = (int) $k->id;
                $r['bonus']         = 0;
                $r['potongan']      = (float) $k->potongan;
                $r['total']         = $this->_total($r);
                $this->db->insert('penggajian_detail', $r);
            }
            $ada[] = (int) $k->id;
        }
        // karyawan yang tidak ikut gaji lagi dikeluarkan dari draft ini
        $this->db->where('id_penggajian', (int) $id);
        if ($ada) {
            $this->db->where_not_in('id_karyawan', $ada);
        }
        $this->db->delete('penggajian_detail');

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return array(false, translate_or('pgj_gagal_hitung', 'Gagal menghitung ulang.'));
        }
        $this->db->trans_commit();
        return array(true, translate_or('pgj_berhasil_hitung', 'Gaji, komisi & absensi finger dihitung ulang dengan data terbaru.'));
    }

    // Simpan bonus / potongan / catatan banyak baris sekaligus (hanya draft)
    // $baris: [id_detail => ['bonus'=>, 'potongan'=>, 'catatan'=>]]
    public function simpan_baris($id, $baris)
    {
        $p = $this->get($id);
        if (!$p || $p->status !== 'draft') {
            return array(false, translate_or('pgj_sudah_final', 'Penggajian sudah final, tidak bisa diubah.'));
        }
        $this->db->trans_begin();
        foreach ($this->get_detail($id) as $d) {
            if (!isset($baris[(int) $d->id])) {
                continue;
            }
            $b = $baris[(int) $d->id];
            $r = array(
                'gaji_pokok' => $d->gaji_pokok,
                'tunjangan'  => $d->tunjangan,
                'komisi'     => $d->komisi,
                'upah_lembur'    => $d->upah_lembur,
                'potongan_absen' => $d->potongan_absen,
                'bonus'      => $b['bonus'],
                'potongan'   => $b['potongan'],
            );
            $this->db->where('id', $d->id)->update('penggajian_detail', array(
                'bonus'    => $b['bonus'],
                'potongan' => $b['potongan'],
                'catatan'  => $b['catatan'],
                'total'    => $this->_total($r),
            ));
        }
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return array(false, translate_or('pgj_gagal_simpan', 'Gagal menyimpan.'));
        }
        $this->db->trans_commit();
        return array(true, translate_or('pgj_tersimpan', 'Perubahan disimpan.'));
    }

    public function finalkan($id, $id_user)
    {
        $this->db->where('id', (int) $id)->where('status', 'draft')
            ->update('penggajian', array('status' => 'final', 'final_by' => $id_user ?: null, 'final_at' => date('Y-m-d H:i:s')));
        return $this->db->affected_rows() > 0;
    }

    public function buka_kembali($id)
    {
        $this->db->where('id', (int) $id)->where('status', 'final')
            ->update('penggajian', array('status' => 'draft', 'final_by' => null, 'final_at' => null));
        return $this->db->affected_rows() > 0;
    }

    public function hapus($id)
    {
        $p = $this->get($id);
        if (!$p || $p->status !== 'draft') {
            return false;
        }
        $this->db->trans_begin();
        $this->db->where('id_penggajian', (int) $id)->delete('penggajian_detail');
        $this->db->where('id', (int) $id)->delete('penggajian');
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }
        $this->db->trans_commit();
        return true;
    }
}