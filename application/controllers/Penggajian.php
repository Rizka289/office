<?php defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Menu HRD: Penggajian
 *   super_admin, hrd   : atur data gaji karyawan, buat / ubah / finalkan penggajian, cetak slip.
 *   atasan, finance    : hanya melihat & mencetak.
 * Sales mendapat tambahan komisi dari menu Komisi Sales (lihat Penggajian_model).
 * Absensi fingerprint (import file dari flash disk) -> lembur & potongan absensi (lihat Absensi_fp_model).
 */
class Penggajian extends MY_Controller
{
    private $role_lihat = array('super_admin', 'hrd', 'atasan', 'finance');
    private $role_ubah  = array('super_admin', 'hrd');

    public function __construct()
    {
        parent::__construct();
        $this->requireRole($this->role_lihat);
        $this->load->model('Penggajian_model');
    }

    private function _boleh_ubah()
    {
        return in_array($this->session->userdata('role'), $this->role_ubah, true);
    }

    private function _wajib_ubah()
    {
        $this->requireRole($this->role_ubah);
        if ($this->input->method() !== 'post') {
            show_404();
        }
    }

    private function _id_user()
    {
        return (int) $this->session->userdata('user_id');
    }

    // "5.000.000" / "5000000" -> 5000000
    private function _angka($v)
    {
        return (float) preg_replace('/[^\d]/', '', (string) $v);
    }

    public static function nama_periode($ym)
    {
        $nb = array(1 => translate('i18n_januari'), translate('i18n_februari'), translate('i18n_maret'), translate('i18n_april'),
            translate('i18n_mei'), translate('i18n_juni'), translate('i18n_juli'), translate('i18n_agustus'),
            translate('i18n_september'), translate('i18n_oktober'), translate('i18n_november'), translate('i18n_desember'));
        return $nb[(int) substr($ym, 5, 2)] . ' ' . substr($ym, 0, 4);
    }

    private function _tampil($view, $data)
    {
        $data['boleh_ubah'] = $this->_boleh_ubah();
        $this->load->view('templates/header', $data);
        $this->load->view($view, $data);
        $this->load->view('templates/footer', $data);
    }

    // ---------- Daftar penggajian per bulan ----------
    public function index()
    {
        $data['title']       = translate_or('pgj_penggajian', 'Penggajian');
        $data['page_title']  = translate_or('pgj_penggajian', 'Penggajian');
        $data['active_menu'] = 'penggajian';
        $data['daftar']      = $this->Penggajian_model->get_daftar();
        $this->_tampil('penggajian/index', $data);
    }

    public function buat()
    {
        $this->_wajib_ubah();
        $periode = (string) $this->input->post('periode');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode)) {
            $this->session->set_flashdata('error', translate_or('pgj_periode_tidak_valid', 'Pilih bulan penggajian.'));
            redirect('penggajian');
            return;
        }
        list($ok, $pesan, $id) = $this->Penggajian_model->buat($periode, $this->_id_user());
        $this->session->set_flashdata($ok ? 'success' : 'error', $pesan);
        redirect($ok ? 'penggajian/detail/' . $id : 'penggajian');
    }

    // ---------- Rincian 1 bulan ----------
    public function detail($id = 0)
    {
        $p = $this->Penggajian_model->get((int) $id);
        if (!$p) {
            show_404();
        }
        $data['title']       = translate_or('pgj_penggajian', 'Penggajian') . ' ' . self::nama_periode($p->periode);
        $data['page_title']  = $data['title'];
        $data['active_menu'] = 'penggajian';
        $data['p']           = $p;
        $data['detail']      = $this->Penggajian_model->get_detail($p->id);
        $this->_tampil('penggajian/detail', $data);
    }

    public function simpan($id = 0)
    {
        $this->_wajib_ubah();
        $bonus    = (array) $this->input->post('bonus');
        $potongan = (array) $this->input->post('potongan');
        $catatan  = (array) $this->input->post('catatan', true);
        $baris    = array();
        foreach ($bonus as $id_detail => $v) {
            $baris[(int) $id_detail] = array(
                'bonus'    => $this->_angka($v),
                'potongan' => $this->_angka(isset($potongan[$id_detail]) ? $potongan[$id_detail] : 0),
                'catatan'  => mb_substr(trim((string) (isset($catatan[$id_detail]) ? $catatan[$id_detail] : '')), 0, 255),
            );
        }
        list($ok, $pesan) = $this->Penggajian_model->simpan_baris((int) $id, $baris);
        $this->session->set_flashdata($ok ? 'success' : 'error', $pesan);
        redirect('penggajian/detail/' . (int) $id);
    }

    public function hitung_ulang($id = 0)
    {
        $this->_wajib_ubah();
        list($ok, $pesan) = $this->Penggajian_model->hitung_ulang((int) $id);
        $this->session->set_flashdata($ok ? 'success' : 'error', $pesan);
        redirect('penggajian/detail/' . (int) $id);
    }

    public function finalkan($id = 0)
    {
        $this->_wajib_ubah();
        $ok = $this->Penggajian_model->finalkan((int) $id, $this->_id_user());
        $this->session->set_flashdata($ok ? 'success' : 'error', $ok
            ? translate_or('pgj_difinalkan', 'Penggajian difinalkan. Angka sudah dikunci dan slip gaji siap dicetak.')
            : translate_or('pgj_gagal_final', 'Penggajian tidak bisa difinalkan.'));
        redirect('penggajian/detail/' . (int) $id);
    }

    // Membuka kembali penggajian final: hanya super_admin
    public function buka($id = 0)
    {
        $this->requireRole('super_admin');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $ok = $this->Penggajian_model->buka_kembali((int) $id);
        $this->session->set_flashdata($ok ? 'success' : 'error', $ok
            ? translate_or('pgj_dibuka', 'Penggajian dibuka kembali (draft).')
            : translate_or('pgj_gagal_buka', 'Penggajian tidak bisa dibuka.'));
        redirect('penggajian/detail/' . (int) $id);
    }

    public function hapus($id = 0)
    {
        $this->_wajib_ubah();
        $ok = $this->Penggajian_model->hapus((int) $id);
        $this->session->set_flashdata($ok ? 'success' : 'error', $ok
            ? translate_or('pgj_dihapus', 'Penggajian dihapus.')
            : translate_or('pgj_gagal_hapus', 'Hanya penggajian draft yang bisa dihapus.'));
        redirect($ok ? 'penggajian' : 'penggajian/detail/' . (int) $id);
    }

    // ---------- Slip gaji (cetak) ----------
    public function slip($id_detail = 0)
    {
        $d = $this->Penggajian_model->get_baris((int) $id_detail);
        if (!$d) {
            show_404();
        }
        $this->load->view('penggajian/slip', array('d' => $d, 'nama_periode' => self::nama_periode($d->periode)));
    }

    // ---------- Data karyawan (dengan / tanpa akun sistem) ----------
    public function karyawan()
    {
        $this->requireRole($this->role_ubah);
        $data['title']        = translate_or('pgj_data_karyawan', 'Data Karyawan & Gaji');
        $data['page_title']   = translate_or('pgj_data_karyawan', 'Data Karyawan & Gaji');
        $data['active_menu']  = 'gaji_karyawan';
        $data['karyawan']     = $this->Penggajian_model->get_karyawan();
        $data['user_belum']   = $this->Penggajian_model->get_user_belum_terdaftar();
        $this->_tampil('penggajian/karyawan', $data);
    }

    private function _teks($nama, $max)
    {
        return mb_substr(trim((string) $this->input->post($nama, true)), 0, $max);
    }

    public function tambah_karyawan()
    {
        $this->_wajib_ubah();
        list($ok, $pesan) = $this->Penggajian_model->tambah_karyawan(array(
            'id_user'     => (int) $this->input->post('id_user'),
            'pin_fp'      => $this->_pin($this->input->post('pin_fp')),
            'nama'        => preg_replace('/\s+/u', ' ', $this->_teks('nama', 150)),
            'jabatan'     => $this->_teks('jabatan', 100),
            'no_hp'       => $this->_teks('no_hp', 30),
            'no_rekening' => $this->_teks('no_rekening', 100),
            'keterangan'  => $this->_teks('keterangan', 255),
            'gaji_pokok'  => $this->_angka($this->input->post('gaji_pokok')),
            'tunjangan'   => $this->_angka($this->input->post('tunjangan')),
            'potongan'    => $this->_angka($this->input->post('potongan')),
        ));
        $this->session->set_flashdata($ok ? 'success' : 'error', $pesan);
        redirect('penggajian/karyawan');
    }

    // Simpan perubahan tabel karyawan (banyak baris sekaligus)
    public function simpan_karyawan()
    {
        $this->_wajib_ubah();
        $ikut      = (array) $this->input->post('ikut_gaji');
        $nama      = (array) $this->input->post('nama', true);
        $jabatan   = (array) $this->input->post('jabatan', true);
        $rekening  = (array) $this->input->post('no_rekening', true);
        $gaji      = (array) $this->input->post('gaji_pokok');
        $tunjangan = (array) $this->input->post('tunjangan');
        $potongan  = (array) $this->input->post('potongan');
        $pin_fp    = (array) $this->input->post('pin_fp');
        $mode_lbr  = (array) $this->input->post('libur_mode');
        $libur     = (array) $this->input->post('libur');
        $ambil = function ($arr, $id, $max) {
            return mb_substr(trim((string) (isset($arr[$id]) ? $arr[$id] : '')), 0, $max);
        };

        $rows = array();
        foreach ($gaji as $id => $v) {
            $rows[(int) $id] = array(
                'nama'        => preg_replace('/\s+/u', ' ', $ambil($nama, $id, 150)),
                'jabatan'     => $ambil($jabatan, $id, 100),
                'no_rekening' => $ambil($rekening, $id, 100),
                'ikut_gaji'   => !empty($ikut[$id]),
                'gaji_pokok'  => $this->_angka($v),
                'tunjangan'   => $this->_angka(isset($tunjangan[$id]) ? $tunjangan[$id] : 0),
                'potongan'    => $this->_angka(isset($potongan[$id]) ? $potongan[$id] : 0),
                'pin_fp'      => $this->_pin(isset($pin_fp[$id]) ? $pin_fp[$id] : ''),
                // "umum" -> NULL (ikut aturan umum); "khusus" -> hari yang dicentang ('' = tidak pernah libur)
                'hari_libur'  => (isset($mode_lbr[$id]) && $mode_lbr[$id] === 'khusus')
                    ? implode(',', array_intersect(array('0', '1', '2', '3', '4', '5', '6'), (array) (isset($libur[$id]) ? $libur[$id] : array())))
                    : null,
            );
        }
        $n = $this->Penggajian_model->simpan_karyawan_massal($rows);
        $this->session->set_flashdata('success', translate_or('pgj_data_gaji_disimpan', 'Data karyawan disimpan.') . " ({$n})");
        redirect('penggajian/karyawan');
    }

    // PIN finger: hanya angka, tanpa nol di depan ("0012" = "12", sama seperti saat import)
    private function _pin($v)
    {
        $v = preg_replace('/[^\d]/', '', (string) $v);
        if ($v === '') {
            return '';
        }
        $v = ltrim($v, '0');
        return $v === '' ? '0' : substr($v, 0, 20);
    }

    private function _periode_get()
    {
        $p = (string) $this->input->get('periode');
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $p) ? $p : null;
    }

    // ---------- Absensi fingerprint ----------
    public function absensi()
    {
        $this->requireRole($this->role_ubah);
        $fp      = $this->Absensi_fp_model;
        $bulan   = $fp->daftar_bulan();
        $periode = $this->_periode_get() ?: ($bulan ? $bulan[0]->periode : date('Y-m'));

        $karyawan = $this->Penggajian_model->get_karyawan();
        $rk       = $fp->rekap($periode);
        $baris    = array();
        foreach ($karyawan as $k) {
            if ((string) $k->pin_fp === '' || (int) $k->ikut_gaji !== 1) {
                continue;
            }
            $a = $fp->angka_karyawan($k->pin_fp, $periode, $k->hari_libur);
            $pp = isset($rk['per_pin'][$k->pin_fp]) ? $rk['per_pin'][$k->pin_fp] : array();
            foreach (array('scan_1x', 'lembur_finger', 'hari_lembur', 'belum') as $f) {
                $a[$f] = isset($pp[$f]) ? $pp[$f] : 0;
            }
            $baris[] = array('k' => $k, 'a' => $a);
        }

        // rincian harian 1 karyawan
        $pin_detail = preg_replace('/[^\d]/', '', (string) $this->input->get('pin'));
        $harian = array();
        $setuju = $pin_detail !== '' ? $fp->setuju_periode($periode, $pin_detail) : array();
        if ($pin_detail !== '') {
            foreach ($fp->harian($periode, $pin_detail) as $h) {
                list($h->telat, $h->lembur, $h->hanya_pulang) = $fp->hitung_hari($h, $fp->aturan());
                $harian[] = $h;
            }
        }

        $data['title']        = translate_or('pgj_fp_absensi', 'Absensi Fingerprint');
        $data['page_title']   = $data['title'];
        $data['active_menu']  = 'penggajian';
        $data['periode']      = $periode;
        $data['bulan']        = $bulan;
        $data['aturan']       = $fp->aturan();
        $data['ada_data']     = $rk !== null;
        $data['setuju']       = $setuju;
        $data['data_sampai']  = $rk ? $rk['sampai'] : null;
        $data['hari_kerja']   = $fp->hari_kerja($periode, null, $data['data_sampai']);
        $data['baris']        = $baris;
        $data['karyawan']     = $karyawan;
        $data['pin_belum']    = $fp->pin_belum_dikaitkan($periode);
        $data['pin_detail']   = $pin_detail;
        $data['harian']       = $harian;
        $data['excel_ok']     = class_exists('\PhpOffice\PhpSpreadsheet\IOFactory');
        $this->_tampil('penggajian/absensi', $data);
    }

    public function import_absensi()
    {
        $this->_wajib_ubah();
        $f = isset($_FILES['file']) ? $_FILES['file'] : null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            $this->session->set_flashdata('error', translate_or('pgj_fp_pilih_file', 'Pilih file absensi dari flash disk dulu.'));
            redirect('penggajian/absensi');
            return;
        }
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, array('dat', 'txt', 'csv', 'xls', 'xlsx'), true) || $f['size'] > 20 * 1024 * 1024) {
            $this->session->set_flashdata('error', translate_or('pgj_fp_format', 'File harus .dat, .txt, .csv, .xls atau .xlsx (maks. 20 MB).'));
            redirect('penggajian/absensi');
            return;
        }
        list($ok, $pesan, $periode) = $this->Absensi_fp_model->import($f['tmp_name'], $f['name']);
        $this->session->set_flashdata($ok ? 'success' : 'error', $pesan);
        redirect('penggajian/absensi' . ($periode ? '?periode=' . $periode : ''));
    }

    public function simpan_aturan_absensi()
    {
        $this->_wajib_ubah();
        $jam = function ($v, $def) {
            return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) $v) ? $v . ':00' : $def;
        };
        $libur = array_intersect((array) $this->input->post('hari_libur'), array('0', '1', '2', '3', '4', '5', '6'));
        $this->Absensi_fp_model->simpan_aturan(array(
            'jam_masuk'              => $jam($this->input->post('jam_masuk'), '08:00:00'),
            'jam_pulang'             => $jam($this->input->post('jam_pulang'), '16:00:00'),
            'toleransi_menit'        => max(0, (int) $this->input->post('toleransi_menit')),
            'potongan_per_menit'     => $this->_angka($this->input->post('potongan_per_menit')),
            'potongan_per_hari_alpa' => $this->_angka($this->input->post('potongan_per_hari_alpa')),
            'lembur_per_jam'         => $this->_angka($this->input->post('lembur_per_jam')),
            'lembur_wajib_setuju'    => $this->input->post('lembur_wajib_setuju') ? 1 : 0,
            'lembur_maks_jam'        => max(0, min(24, (int) $this->input->post('lembur_maks_jam'))),
            'peringatan_hari_lembur' => max(0, (int) $this->input->post('peringatan_hari_lembur')),
            'hari_libur'             => implode(',', $libur),
        ));
        $this->session->set_flashdata('success', translate_or('pgj_fp_aturan_disimpan', 'Aturan absensi disimpan. Tekan "Hitung ulang" di penggajian draft supaya angkanya ikut berubah.'));
        redirect('penggajian/absensi?periode=' . (string) $this->input->post('periode'));
    }

    // Simpan persetujuan lembur 1 karyawan untuk 1 bulan (jam kosong = belum diputuskan, 0 = ditolak)
    public function simpan_lembur()
    {
        $this->_wajib_ubah();
        $periode = (string) $this->input->post('periode');
        $pin     = preg_replace('/[^\d]/', '', (string) $this->input->post('pin'));
        $jam     = (array) $this->input->post('jam');
        $ket     = (array) $this->input->post('ket', true);
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode) && $pin !== '') {
            foreach ($jam as $tgl => $j) {
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl) || substr($tgl, 0, 7) !== $periode) {
                    continue;
                }
                $j = trim((string) $j);
                if ($j !== '' && !ctype_digit($j)) {
                    continue;
                }
                $this->Absensi_fp_model->simpan_setuju($pin, $tgl, $j, mb_substr(trim((string) (isset($ket[$tgl]) ? $ket[$tgl] : '')), 0, 255), $this->_id_user());
            }
            $this->session->set_flashdata('success', translate_or('pgj_fp_lembur_disimpan', 'Persetujuan lembur disimpan. Di penggajian draft, tekan "Hitung ulang" supaya upah lembur ikut berubah.'));
        }
        redirect('penggajian/absensi?periode=' . $periode . '&pin=' . $pin . '#harian');
    }

    public function kaitkan_pin()
    {
        $this->_wajib_ubah();
        $map = array();
        foreach ((array) $this->input->post('karyawan_pin') as $pin => $id) {
            $map[$this->_pin($pin)] = (int) $id;
        }
        $n = $this->Absensi_fp_model->kaitkan_pin($map);
        $this->session->set_flashdata('success', translate_or('pgj_fp_pin_dikaitkan', 'PIN finger dikaitkan ke karyawan:') . " {$n}");
        redirect('penggajian/absensi?periode=' . (string) $this->input->post('periode'));
    }

    public function hapus_absensi()
    {
        $this->_wajib_ubah();
        $p = (string) $this->input->post('periode');
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $p)) {
            $n = $this->Absensi_fp_model->hapus_periode($p);
            $this->session->set_flashdata('success', translate_or('pgj_fp_dihapus', 'Data scan dihapus:') . " {$n}");
        }
        redirect('penggajian/absensi');
    }

    public function hapus_karyawan($id = 0)
    {
        $this->_wajib_ubah();
        list($ok, $pesan) = $this->Penggajian_model->hapus_karyawan((int) $id);
        $this->session->set_flashdata($ok ? 'success' : 'error', $pesan);
        redirect('penggajian/karyawan');
    }
}
