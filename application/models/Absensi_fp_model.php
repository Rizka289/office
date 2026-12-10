<?php defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Absensi mesin fingerprint (untuk Penggajian)
 * ------------------------------------------------------------------
 * hrd_absensi_fp      : 1 baris per scan (pin + waktu). Scan yang sama tidak dobel walau file diimport berulang.
 * hrd_absensi_aturan  : aturan jam kerja (1 baris, id = 1)
 * hrd_karyawan.pin_fp : PIN / ID karyawan di mesin fingerprint
 *
 * Per karyawan per hari: scan pertama = masuk, scan terakhir = pulang.
 *   Telat  = menit masuk lewat jam masuk (kalau lebih dari toleransi)
 *   Lembur = jam penuh setelah jam pulang (hanya kalau scan >= 2x hari itu)
 *   Alpa   = hari kerja (selain hari libur, s/d hari ini) - hari hadir
 *   Lembur dicegah dari akal-akalan (pulang telat tanpa kerja):
 *     - batas maksimal jam lembur per hari (lembur_maks_jam, 0 = tanpa batas)
 *     - "lembur harus disetujui": hanya jam yang disetujui HRD (hrd_lembur_setuju) yang dibayar,
 *       dibayar = yang lebih kecil antara jam di finger dan jam yang disetujui
 *     - tanda peringatan kalau lembur (menurut finger) sangat sering
 *   Hari libur: hrd_karyawan.hari_libur (khusus per karyawan); NULL = ikut aturan umum
 * Kalau di bulan itu belum ada data finger sama sekali, absensi tidak dihitung (tidak ada potongan).
 *
 * File yang dibaca: attlog .dat / .txt, .csv, dan .xls/.xlsx hasil ekspor mesin.
 * Excel asli (biner) butuh PhpSpreadsheet (composer require phpoffice/phpspreadsheet);
 * banyak mesin mengekspor ".xls" yang sebenarnya teks/HTML, itu terbaca tanpa PhpSpreadsheet.
 */
class Absensi_fp_model extends CI_Model
{
    private $_cache = array();

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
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
        $this->db->query("CREATE TABLE IF NOT EXISTS `hrd_absensi_fp` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `pin` VARCHAR(20) NOT NULL,
            `nama_fp` VARCHAR(100) NULL COMMENT 'nama di mesin (info)',
            `waktu` DATETIME NOT NULL,
            `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_fp_scan` (`pin`, `waktu`),
            KEY `idx_fp_waktu` (`waktu`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS `hrd_absensi_aturan` (
            `id` TINYINT UNSIGNED NOT NULL,
            `jam_masuk` TIME NOT NULL DEFAULT '08:00:00',
            `jam_pulang` TIME NOT NULL DEFAULT '16:00:00',
            `toleransi_menit` INT NOT NULL DEFAULT 10,
            `potongan_per_menit` DECIMAL(18,2) NOT NULL DEFAULT 0,
            `potongan_per_hari_alpa` DECIMAL(18,2) NOT NULL DEFAULT 0,
            `lembur_per_jam` DECIMAL(18,2) NOT NULL DEFAULT 0,
            `hari_libur` VARCHAR(20) NOT NULL DEFAULT '0' COMMENT '0=Minggu ... 6=Sabtu, dipisah koma',
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("INSERT IGNORE INTO hrd_absensi_aturan (id) VALUES (1)");
        if (!$this->db->field_exists('lembur_wajib_setuju', 'hrd_absensi_aturan')) {
            $this->db->query("ALTER TABLE hrd_absensi_aturan
                ADD COLUMN `lembur_wajib_setuju` TINYINT(1) NOT NULL DEFAULT 1,
                ADD COLUMN `lembur_maks_jam` INT NOT NULL DEFAULT 3 COMMENT 'maks jam lembur per hari, 0 = tanpa batas',
                ADD COLUMN `peringatan_hari_lembur` INT NOT NULL DEFAULT 10 COMMENT 'tandai kalau hari lembur sebulan >= ini, 0 = mati'");
        }
        $this->db->query("CREATE TABLE IF NOT EXISTS `hrd_lembur_setuju` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `pin` VARCHAR(20) NOT NULL,
            `tanggal` DATE NOT NULL,
            `jam_setuju` INT NOT NULL DEFAULT 0 COMMENT '0 = ditolak',
            `keterangan` VARCHAR(255) NULL COMMENT 'kerja apa saat lembur',
            `disetujui_oleh` INT UNSIGNED NULL,
            `updated_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_lembur_setuju` (`pin`, `tanggal`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        if ($this->db->table_exists('hrd_karyawan') && !$this->db->field_exists('pin_fp', 'hrd_karyawan')) {
            $this->db->query("ALTER TABLE hrd_karyawan ADD COLUMN `pin_fp` VARCHAR(20) NULL COMMENT 'PIN di mesin fingerprint' AFTER `id_user`,
                ADD UNIQUE KEY `uk_karyawan_pin_fp` (`pin_fp`)");
        }
        if ($this->db->table_exists('hrd_karyawan') && !$this->db->field_exists('hari_libur', 'hrd_karyawan')) {
            $this->db->query("ALTER TABLE hrd_karyawan ADD COLUMN `hari_libur` VARCHAR(20) NULL
                COMMENT 'libur khusus: 0=Minggu ... 6=Sabtu dipisah koma, kosong = tidak ada libur, NULL = ikut aturan umum' AFTER `pin_fp`");
        }
        $this->db->db_debug = $debug;
    }

    // ================= ATURAN =================

    public function aturan()
    {
        return $this->db->where('id', 1)->get('hrd_absensi_aturan')->row();
    }

    public function simpan_aturan($d)
    {
        $this->_cache = array();
        return $this->db->where('id', 1)->update('hrd_absensi_aturan', $d);
    }

    // ================= IMPORT =================

    // return array(ok, pesan, periode_terakhir)
    public function import($path, $nama_file)
    {
        $baris = $this->_baca_file($path);
        if ($baris === null) {
            return array(false, translate_or('pgj_fp_butuh_excel_xls', 'File Excel format lama (.xls) belum bisa dibaca di server ini. Buka file di Excel, pilih "Save As" lalu simpan sebagai "Excel Workbook (.xlsx)" atau "CSV", kemudian import lagi.') . ' (' . $nama_file . ')', null);
        }
        $pin_col = null;
        $nama_col = null;
        $data = array();
        foreach ($baris as $cells) {
            $cells = array_map(function ($c) {
                return trim((string) $c, " \t\"'\xC2\xA0");
            }, $cells);
            $scan = $this->_parse_baris($cells, $pin_col, $nama_col);
            if ($scan) {
                $data[$scan['pin'] . '|' . $scan['waktu']] = $scan;
            } elseif (!$data) {
                // baris judul kolom: cari kolom PIN & nama
                foreach ($cells as $i => $c) {
                    if ($pin_col === null && preg_match('/^(pin|id|ac-?no\.?|no\.?\s?id|user\s?id|enno|nik|no\.?\s?absen|id\s?karyawan|no\.?\s?finger)$/i', $c)) {
                        $pin_col = $i;
                    }
                    if ($nama_col === null && preg_match('/^(nama|name|nama karyawan)$/i', $c)) {
                        $nama_col = $i;
                    }
                }
            }
        }
        if (!$data) {
            return array(false, translate_or('pgj_fp_tidak_terbaca', 'Tidak ada data scan (PIN + tanggal jam) yang terbaca dari file ini.') . ' (' . $nama_file . ')', null);
        }

        $baru = 0;
        foreach (array_chunk(array_values($data), 500) as $chunk) {
            $values = array();
            foreach ($chunk as $d) {
                $values[] = '(' . $this->db->escape($d['pin']) . ',' . $this->db->escape($d['nama'] !== '' ? mb_substr($d['nama'], 0, 100) : null) . ',' . $this->db->escape($d['waktu']) . ')';
            }
            $this->db->query('INSERT IGNORE INTO hrd_absensi_fp (pin, nama_fp, waktu) VALUES ' . implode(',', $values));
            $baru += $this->db->affected_rows();
        }
        $this->_cache = array();
        $akhir = max(array_column($data, 'waktu'));
        return array(true, sprintf(translate_or('pgj_fp_hasil_import', 'Terbaca %d scan, %d scan baru disimpan (sisanya sudah pernah diimport).'), count($data), $baru), substr($akhir, 0, 7));
    }

    // File -> array baris -> array sel. null = Excel biner tanpa PhpSpreadsheet
    private function _baca_file($path)
    {
        $isi = (string) file_get_contents($path);
        $biner = strncmp($isi, "\xD0\xCF\x11\xE0", 4) === 0 || strncmp($isi, "PK\x03\x04", 4) === 0;
        if ($biner) {
            if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
                // .xlsx bisa dibaca tanpa PhpSpreadsheet; .xls (format lama) tidak
                return strncmp($isi, "PK\x03\x04", 4) === 0 ? $this->_baca_xlsx($path) : null;
            }
            $rows = array();
            $wb = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
            foreach ($wb->getAllSheets() as $sheet) {
                foreach ($sheet->toArray(null, false, false, false) as $r) {
                    $rows[] = array_map(array($this, '_sel_excel'), $r);
                }
            }
            return $rows;
        }
        if (strncmp($isi, "\xFF\xFE", 2) === 0 || strncmp($isi, "\xFE\xFF", 2) === 0) {
            $isi = mb_convert_encoding($isi, 'UTF-8', 'UTF-16');
        }
        if (stripos($isi, '<table') !== false) { // ".xls" yang isinya tabel HTML
            $isi = preg_replace('#</t[dh]>#i', "\t", $isi);
            $isi = preg_replace('#</tr>#i', "\n", $isi);
            $isi = html_entity_decode(strip_tags($isi), ENT_QUOTES, 'UTF-8');
        }
        $rows = array();
        foreach (preg_split('/\r\n|\r|\n/', $isi) as $l) {
            if (trim($l) === '') {
                continue;
            }
            if (strpos($l, "\t") !== false) {
                $rows[] = explode("\t", $l);
            } elseif (strpos($l, ';') !== false || strpos($l, ',') !== false) {
                $rows[] = str_getcsv($l, substr_count($l, ';') > substr_count($l, ',') ? ';' : ',');
            } else {
                $rows[] = preg_split('/\s+/', trim($l));
            }
        }
        return $rows;
    }

    // Baca .xlsx tanpa library (xlsx = zip berisi XML). null kalau ZipArchive tidak ada.
    private function _baca_xlsx($path)
    {
        if (!class_exists('ZipArchive')) {
            return null;
        }
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            return array();
        }
        $teks = array(); // shared strings
        if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $sx = @simplexml_load_string($xml);
            if ($sx) {
                foreach ($sx->si as $si) {
                    $t = (string) $si->t;
                    foreach ($si->r as $r) {
                        $t .= (string) $r->t;
                    }
                    $teks[] = $t;
                }
            }
        }
        $rows = array();
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nama = $zip->getNameIndex($i);
            if (!preg_match('#^xl/worksheets/sheet\d+\.xml$#', $nama)) {
                continue;
            }
            $sx = @simplexml_load_string($zip->getFromIndex($i));
            if (!$sx || !isset($sx->sheetData)) {
                continue;
            }
            foreach ($sx->sheetData->row as $row) {
                $baris = array();
                foreach ($row->c as $c) {
                    $kol = 0; // "C12" -> kolom ke-2 (0 = A)
                    if (preg_match('/^([A-Z]+)/', (string) $c['r'], $m)) {
                        foreach (str_split($m[1]) as $h) {
                            $kol = $kol * 26 + (ord($h) - 64);
                        }
                        $kol--;
                    } else {
                        $kol = count($baris);
                    }
                    $t = (string) $c['t'];
                    if ($t === 's') {
                        $v = isset($teks[(int) $c->v]) ? $teks[(int) $c->v] : '';
                    } elseif ($t === 'inlineStr') {
                        $v = (string) $c->is->t;
                    } elseif ($t === 'str' || $t === 'b' || $t === 'e') {
                        $v = (string) $c->v;
                    } else {
                        $v = (string) $c->v;
                        $v = $v === '' ? '' : (strpos($v, '.') !== false || stripos($v, 'e') !== false ? (float) $v : (int) $v);
                    }
                    $baris[$kol] = $this->_sel_excel($v);
                }
                if ($baris) {
                    $isi = array_fill(0, max(array_keys($baris)) + 1, '');
                    $rows[] = array_replace($isi, $baris);
                }
            }
        }
        $zip->close();
        return $rows;
    }

    // Sel Excel: angka tanggal/jam Excel -> teks
    public function _sel_excel($v)
    {
        if ((is_float($v) || is_int($v)) && $v > 20000 && $v < 100000) {
            $detik = (int) round(($v - 25569) * 86400); // 25569 = 1 Jan 1970 di Excel
            return fmod($v, 1) > 0 ? gmdate('Y-m-d H:i:s', $detik) : gmdate('Y-m-d', $detik);
        }
        if (is_float($v) && $v > 0 && $v < 1) {
            $s = (int) round($v * 86400);
            return sprintf('%02d:%02d:%02d', floor($s / 3600), floor($s / 60) % 60, $s % 60);
        }
        return $v === null ? '' : (string) $v;
    }

    private function _parse_baris($cells, $pin_col, $nama_col)
    {
        $waktu = null;
        $tgl = null;
        $jam = null;
        $dipakai = array();
        foreach ($cells as $i => $c) {
            if ($waktu === null && ($w = $this->_ke_datetime($c))) {
                $waktu = $w;
                $dipakai[$i] = 1;
            } elseif ($tgl === null && preg_match('#^\d{1,4}[-/.]\d{1,2}[-/.]\d{2,4}$#', $c)) {
                $tgl = $c;
                $dipakai[$i] = 1;
            } elseif ($jam === null && preg_match('/^\d{1,2}:\d{2}(:\d{2})?(\s*[AP]M)?$/i', $c)) {
                $jam = $c;
                $dipakai[$i] = 1;
            }
        }
        if ($waktu === null && $tgl !== null && $jam !== null) {
            $waktu = $this->_ke_datetime($tgl . ' ' . $jam);
        }
        if ($waktu === null) {
            return null;
        }
        $pin = null;
        if ($pin_col !== null && isset($cells[$pin_col]) && preg_match('/^\d{1,15}$/', $cells[$pin_col])) {
            $pin = $cells[$pin_col];
        } else {
            foreach ($cells as $i => $c) {
                if (!isset($dipakai[$i]) && preg_match('/^\d{1,15}$/', $c)) {
                    $pin = $c;
                    break;
                }
            }
        }
        if ($pin === null) {
            return null;
        }
        $pin  = ltrim($pin, '0') === '' ? '0' : ltrim($pin, '0'); // "0012" = "12"
        $nama = ($nama_col !== null && isset($cells[$nama_col])) ? $cells[$nama_col] : '';
        return array('pin' => $pin, 'nama' => $nama, 'waktu' => $waktu);
    }

    // 2026-12-01 07:55:10 | 01/12/2026 07:55 | 1-12-26 7:55 PM  (tanggal ditulis hari/bulan/tahun)
    private function _ke_datetime($s)
    {
        if (!preg_match('#^(\d{1,4})[-/.](\d{1,2})[-/.](\d{2,4})[ T]+(\d{1,2}):(\d{2})(?::(\d{2}))?\s*([AP]M)?$#i', $s, $m)) {
            return null;
        }
        if ($m[1] > 31) {
            list($y, $mo, $d) = array((int) $m[1], (int) $m[2], (int) $m[3]);
        } else {
            list($d, $mo, $y) = array((int) $m[1], (int) $m[2], $m[3] < 100 ? 2000 + (int) $m[3] : (int) $m[3]);
        }
        $h = (int) $m[4];
        if (!empty($m[7])) {
            $h = $h % 12 + (strtoupper($m[7]) === 'PM' ? 12 : 0);
        }
        if (!checkdate($mo, $d, $y) || $h > 23) {
            return null;
        }
        return sprintf('%04d-%02d-%02d %02d:%02d:%02d', $y, $mo, $d, $h, $m[5], isset($m[6]) && $m[6] !== '' ? $m[6] : 0);
    }

    // ================= REKAP =================

    private function _menit($jam)
    {
        $p = explode(':', $jam);
        return (int) $p[0] * 60 + (int) $p[1];
    }

    // Scan per hari (pin, tanggal, masuk, pulang, jumlah scan)
    public function harian($periode, $pin = null)
    {
        $dari = $periode . '-01';
        $this->db->select("pin, DATE(waktu) AS tanggal, TIME(MIN(waktu)) AS masuk, TIME(MAX(waktu)) AS pulang, COUNT(*) AS n", false)
            ->from('hrd_absensi_fp')
            ->where('waktu >=', $dari . ' 00:00:00')
            ->where('waktu <=', date('Y-m-t', strtotime($dari)) . ' 23:59:59');
        if ($pin !== null) {
            $this->db->where('pin', $pin);
        }
        return $this->db->group_by(array('pin', 'DATE(waktu)'))->order_by('tanggal', 'ASC')->get()->result();
    }

    // "0,6" -> array('0','6'). null = hari libur aturan umum
    public function daftar_libur($hari_libur = null)
    {
        if ($hari_libur === null) {
            $hari_libur = $this->aturan()->hari_libur;
        }
        return array_values(array_filter(explode(',', (string) $hari_libur), 'strlen'));
    }

    // Hari kerja di bulan itu (selain hari libur, s/d hari ini kalau bulan berjalan)
    // $hari_libur: libur khusus karyawan (null = aturan umum)
    // $sampai: tanggal data finger terakhir (supaya hari yang belum diimport tidak dihitung alpa)
    public function hari_kerja($periode, $hari_libur = null, $sampai = null)
    {
        $libur = $this->daftar_libur($hari_libur);
        $t = strtotime($periode . '-01');
        $akhir = min(strtotime(date('Y-m-t', $t)), strtotime(date('Y-m-d')));
        if ($sampai) {
            $akhir = min($akhir, strtotime($sampai));
        }
        $n = 0;
        for (; $t <= $akhir; $t = strtotime('+1 day', $t)) {
            if (!in_array(date('w', $t), $libur)) {
                $n++;
            }
        }
        return $n;
    }

    // Satu hari: array(telat menit, lembur jam, hanya_scan_pulang)
    // Scan cuma 1x di paruh kedua jam kerja (mis. lupa scan pagi, scan sore saja) = scan pulang, bukan telat.
    public function hitung_hari($h, $a)
    {
        $masuk  = $this->_menit($h->masuk);
        $pulang = $this->_menit($h->pulang);
        $jm = $this->_menit($a->jam_masuk);
        $jp = $this->_menit($a->jam_pulang);
        $hanya_pulang = (int) $h->n < 2 && $masuk >= ($jm + $jp) / 2;
        $telat  = (!$hanya_pulang && ($masuk - $jm) > (int) $a->toleransi_menit) ? $masuk - $jm : 0;
        $lembur = ((int) $h->n >= 2 && $pulang > $jp) ? (int) floor(($pulang - $jp) / 60) : 0;
        if ((int) $a->lembur_maks_jam > 0) {
            $lembur = min($lembur, (int) $a->lembur_maks_jam);
        }
        return array($telat, $lembur, $hanya_pulang);
    }

    // Rekap 1 bulan per PIN. null = belum ada data finger di bulan itu.
    public function rekap($periode)
    {
        if (array_key_exists($periode, $this->_cache)) {
            return $this->_cache[$periode];
        }
        $harian = $this->harian($periode);
        if (!$harian) {
            return $this->_cache[$periode] = null;
        }
        $a = $this->aturan();
        $per_pin = array();
        $sampai = null; // tanggal scan terakhir di bulan itu
        $setuju = (int) $a->lembur_wajib_setuju === 1 ? $this->setuju_periode($periode) : null;
        foreach ($harian as $h) {
            if (!isset($per_pin[$h->pin])) {
                $per_pin[$h->pin] = array('hadir' => 0, 'tanggal' => array(), 'telat_menit' => 0, 'lembur_jam' => 0, 'scan_1x' => 0,
                    'lembur_finger' => 0, 'hari_lembur' => 0, 'belum' => 0);
            }
            list($telat, $lembur) = $this->hitung_hari($h, $a);
            $per_pin[$h->pin]['hadir']++;
            $per_pin[$h->pin]['tanggal'][] = $h->tanggal;
            $sampai = max((string) $sampai, $h->tanggal);
            $per_pin[$h->pin]['telat_menit'] += $telat;
            // lembur yang DIBAYAR: wajib disetujui -> min(jam finger, jam disetujui); belum diputuskan = 0
            $dibayar = $lembur;
            if ($setuju !== null && $lembur > 0) {
                $key = $h->pin . '|' . $h->tanggal;
                if (isset($setuju[$key])) {
                    $dibayar = min($lembur, (int) $setuju[$key]->jam_setuju);
                } else {
                    $dibayar = 0;
                    $per_pin[$h->pin]['belum']++;
                }
            }
            $per_pin[$h->pin]['lembur_jam']    += $dibayar;
            $per_pin[$h->pin]['lembur_finger'] += $lembur;
            $per_pin[$h->pin]['hari_lembur']   += $lembur > 0 ? 1 : 0;
            if ((int) $h->n < 2) {
                $per_pin[$h->pin]['scan_1x']++;
            }
        }
        return $this->_cache[$periode] = array('aturan' => $a, 'per_pin' => $per_pin, 'sampai' => $sampai);
    }

    // Angka absensi + rupiah untuk 1 karyawan (dipakai Penggajian_model)
    // $hari_libur: libur khusus karyawan (null = aturan umum)
    public function angka_karyawan($pin, $periode, $hari_libur = null)
    {
        $hasil = array('hadir' => 0, 'hari_kerja' => 0, 'alpa' => 0, 'telat_menit' => 0, 'lembur_jam' => 0, 'upah_lembur' => 0, 'potongan_absen' => 0);
        $rk = $this->rekap($periode);
        if ($rk === null || $pin === null || $pin === '') {
            return $hasil;
        }
        $a = $rk['aturan'];
        $r = isset($rk['per_pin'][$pin]) ? $rk['per_pin'][$pin] : array('hadir' => 0, 'tanggal' => array(), 'telat_menit' => 0, 'lembur_jam' => 0);
        $libur = $this->daftar_libur($hari_libur);
        $hadir_kerja = 0; // masuk di hari liburnya sendiri tidak mengurangi alpa
        foreach ($r['tanggal'] as $tgl) {
            if (!in_array(date('w', strtotime($tgl)), $libur)) {
                $hadir_kerja++;
            }
        }
        $hk   = $this->hari_kerja($periode, $hari_libur, $rk['sampai']);
        $alpa = max(0, $hk - $hadir_kerja);
        return array(
            'hadir'          => $r['hadir'],
            'hari_kerja'     => $hk,
            'alpa'           => $alpa,
            'telat_menit'    => $r['telat_menit'],
            'lembur_jam'     => $r['lembur_jam'],
            'upah_lembur'    => round($r['lembur_jam'] * (float) $a->lembur_per_jam, 2),
            'potongan_absen' => round($r['telat_menit'] * (float) $a->potongan_per_menit + $alpa * (float) $a->potongan_per_hari_alpa, 2),
        );
    }

    // ================= PERSETUJUAN LEMBUR =================

    // [ "pin|tanggal" => row ]
    public function setuju_periode($periode, $pin = null)
    {
        $dari = $periode . '-01';
        $this->db->where('tanggal >=', $dari)->where('tanggal <=', date('Y-m-t', strtotime($dari)));
        if ($pin !== null) {
            $this->db->where('pin', $pin);
        }
        $out = array();
        foreach ($this->db->get('hrd_lembur_setuju')->result() as $r) {
            $out[$r->pin . '|' . $r->tanggal] = $r;
        }
        return $out;
    }

    // jam kosong ('') = belum diputuskan (hapus catatan); angka (termasuk 0 = tolak) = simpan
    public function simpan_setuju($pin, $tanggal, $jam, $keterangan, $id_user)
    {
        $this->_cache = array();
        if ($jam === '' || $jam === null) {
            return $this->db->where(array('pin' => $pin, 'tanggal' => $tanggal))->delete('hrd_lembur_setuju');
        }
        $this->db->query('INSERT INTO hrd_lembur_setuju (pin, tanggal, jam_setuju, keterangan, disetujui_oleh, updated_at)
            VALUES (?, ?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE jam_setuju = VALUES(jam_setuju), keterangan = VALUES(keterangan),
                disetujui_oleh = VALUES(disetujui_oleh), updated_at = NOW()',
            array($pin, $tanggal, max(0, min(24, (int) $jam)), $keterangan !== '' ? $keterangan : null, (int) $id_user ?: null));
        return true;
    }

    // ================= DATA UNTUK HALAMAN =================

    public function daftar_bulan()
    {
        return $this->db->select("DATE_FORMAT(waktu, '%Y-%m') AS periode, COUNT(*) AS jml", false)
            ->from('hrd_absensi_fp')->group_by('periode')->order_by('periode', 'DESC')->get()->result();
    }

    // PIN yang ada di data finger bulan itu tapi belum dikaitkan ke karyawan
    public function pin_belum_dikaitkan($periode)
    {
        $dari = $periode . '-01';
        return $this->db->select('f.pin, MAX(f.nama_fp) AS nama_fp, COUNT(*) AS jml', false)
            ->from('hrd_absensi_fp f')
            ->join('hrd_karyawan k', 'k.pin_fp = f.pin', 'left')
            ->where('k.id IS NULL', null, false)
            ->where('f.waktu >=', $dari . ' 00:00:00')
            ->where('f.waktu <=', date('Y-m-t', strtotime($dari)) . ' 23:59:59')
            ->group_by('f.pin')->order_by('f.pin + 0', 'ASC', false)->get()->result();
    }

    // $map: [pin => id_karyawan]
    public function kaitkan_pin($map)
    {
        $n = 0;
        foreach ($map as $pin => $id) {
            $pin = trim((string) $pin);
            if ($pin === '' || (int) $id <= 0 || $this->pin_dipakai($pin, (int) $id)) {
                continue;
            }
            $this->db->where('id', (int) $id)->update('hrd_karyawan', array('pin_fp' => $pin));
            $n += $this->db->affected_rows();
        }
        return $n;
    }

    // PIN sudah dipakai karyawan lain?
    public function pin_dipakai($pin, $kecuali_id = 0)
    {
        return $this->db->where('pin_fp', $pin)->where('id !=', (int) $kecuali_id)->count_all_results('hrd_karyawan') > 0;
    }

    public function hapus_periode($periode)
    {
        $dari = $periode . '-01';
        $this->db->where('waktu >=', $dari . ' 00:00:00')
            ->where('waktu <=', date('Y-m-t', strtotime($dari)) . ' 23:59:59')
            ->delete('hrd_absensi_fp');
        $this->_cache = array();
        return $this->db->affected_rows();
    }
}
