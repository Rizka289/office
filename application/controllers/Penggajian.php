<?php defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Menu HRD: Penggajian
 *   super_admin, hrd   : atur data gaji karyawan, buat / ubah / finalkan penggajian, cetak slip.
 *   atasan, finance    : hanya melihat & mencetak.
 * Sales mendapat tambahan komisi dari menu Komisi Sales (lihat Penggajian_model).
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
            );
        }
        $n = $this->Penggajian_model->simpan_karyawan_massal($rows);
        $this->session->set_flashdata('success', translate_or('pgj_data_gaji_disimpan', 'Data karyawan disimpan.') . " ({$n})");
        redirect('penggajian/karyawan');
    }

    public function hapus_karyawan($id = 0)
    {
        $this->_wajib_ubah();
        list($ok, $pesan) = $this->Penggajian_model->hapus_karyawan((int) $id);
        $this->session->set_flashdata($ok ? 'success' : 'error', $pesan);
        redirect('penggajian/karyawan');
    }
}
