<?php defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Komisi Sales
 *   sales                    : hanya melihat penjualan & komisinya sendiri (komisi/index).
 *   super_admin/atasan/finance: rekap semua sales (komisi/rekap) + buka rincian tiap sales.
 *   super_admin/atasan       : mengatur tingkat komisi & dasar perhitungan (komisi/aturan).
 * Cara hitung lihat models/Komisi_model.php.
 */
class Komisi extends MY_Controller
{
    private $role_lihat  = array('sales', 'super_admin', 'atasan', 'finance', 'hrd','staff_purchasing');
    private $role_admin  = array('super_admin', 'atasan', 'finance', 'hrd','staff_purchasing');
    private $role_aturan = array('super_admin', 'atasan');

    public function __construct()
    {
        parent::__construct();
        $this->requireRole($this->role_lihat);
        $this->load->model('Komisi_model');
    }

    private function _is_sales()
    {
        return $this->session->userdata('role') === 'sales';
    }

    private function _id_user()
    {
        return (int) $this->session->userdata('user_id');
    }

    // Periode: bulan_ini (default) | bulan_lalu | tahun_ini | custom (dari/sampai)
    private function _periode()
    {
        $dari    = trim((string) $this->input->get('dari', true));
        $sampai  = trim((string) $this->input->get('sampai', true));
        $periode = (string) $this->input->get('periode', true);

        $dari   = ($dari !== '' && strtotime($dari)) ? date('Y-m-d', strtotime($dari)) : '';
        $sampai = ($sampai !== '' && strtotime($sampai)) ? date('Y-m-d', strtotime($sampai)) : '';
        if ($dari !== '' && $sampai !== '' && $dari > $sampai) {
            list($dari, $sampai) = array($sampai, $dari);
        }

        if ($dari !== '' || $sampai !== '') {
            $periode = 'custom';
        } elseif (!in_array($periode, array('bulan_ini', 'bulan_lalu', 'tahun_ini'), true)) {
            $periode = 'bulan_ini';
        }

        $nb = $this->_nama_bulan();
        $tgl = function ($ymd) use ($nb) {
            $t = strtotime($ymd);
            return date('j', $t) . ' ' . $nb[(int) date('n', $t)] . ' ' . date('Y', $t);
        };

        switch ($periode) {
            case 'bulan_ini':
                $dari   = date('Y-m-01');
                $sampai = date('Y-m-t');
                $label  = $nb[(int) date('n')] . ' ' . date('Y');
                break;
            case 'bulan_lalu':
                $awal   = strtotime('first day of last month');
                $dari   = date('Y-m-01', $awal);
                $sampai = date('Y-m-t', $awal);
                $label  = $nb[(int) date('n', $awal)] . ' ' . date('Y', $awal);
                break;
            case 'tahun_ini':
                $dari   = date('Y-01-01');
                $sampai = date('Y-12-31');
                $label  = translate('i18n_tahun') . ' ' . date('Y');
                break;
            default:
                if ($dari !== '' && $sampai !== '') {
                    $label = $tgl($dari) . ' – ' . $tgl($sampai);
                } elseif ($dari !== '') {
                    $label = translate('i18n_sejak') . ' ' . $tgl($dari);
                } else {
                    $label = translate('i18n_sampai') . ' ' . $tgl($sampai);
                }
        }
        return array(
            'periode' => $periode,
            'dari'    => $dari,
            'sampai'  => $sampai,
            'label'   => $label,
            // kolom tanggal di form hanya terisi untuk periode custom
            'form_dari'   => $periode === 'custom' ? $dari : '',
            'form_sampai' => $periode === 'custom' ? $sampai : '',
        );
    }

    private function _nama_bulan()
    {
        return array(1 => translate('i18n_januari'), translate('i18n_februari'), translate('i18n_maret'), translate('i18n_april'),
            translate('i18n_mei'), translate('i18n_juni'), translate('i18n_juli'), translate('i18n_agustus'),
            translate('i18n_september'), translate('i18n_oktober'), translate('i18n_november'), translate('i18n_desember'));
    }

    // Halaman rincian penjualan & komisi 1 sales.
    // Sales selalu melihat datanya sendiri; admin memilih lewat ?sales=ID.
    public function index()
    {
        if ($this->_is_sales()) {
            $id_sales = $this->_id_user();
        } else {
            $id_sales = (int) $this->input->get('sales');
            if ($id_sales <= 0) {
                $qs = $this->input->server('QUERY_STRING');
                redirect('komisi/rekap' . ($qs ? '?' . $qs : ''));
                return;
            }
        }
        $sales = $this->Komisi_model->get_sales($id_sales);
        if (!$sales) {
            show_404();
        }

        $p = $this->_periode();

        $data['title']        = translate_or('kms_komisi_saya', 'Penjualan & Komisi');
        $data['page_title']   = $this->_is_sales()
            ? translate_or('kms_komisi_saya', 'Penjualan & Komisi Saya')
            : translate_or('kms_komisi_sales', 'Komisi Sales') . ' — ' . $sales->nama;
        $data['active_menu']  = $this->_is_sales() ? 'komisi_saya' : 'komisi';
        $data['is_sales']     = $this->_is_sales();
        $data['sales']        = $sales;
        $data['p']            = $p;
        $data['nama_bulan']   = $this->_nama_bulan();
        $data['ada_pemilik']  = $this->Komisi_model->ada_kolom_pemilik();
        $data['hasil']        = $this->Komisi_model->hitung($id_sales, $p['dari'], $p['sampai']);

        $this->load->view('templates/header', $data);
        $this->load->view('komisi/index', $data);
        $this->load->view('templates/footer', $data);
    }

    // Rekap semua sales (admin)
    public function rekap()
    {
        $this->requireRole($this->role_admin);
        $p = $this->_periode();

        $rekap = array();
        $total = array('omzet' => 0.0, 'diterima' => 0.0, 'jml_so' => 0, 'komisi' => 0.0);
        foreach ($this->Komisi_model->get_sales_list() as $s) {
            $h = $this->Komisi_model->hitung($s->id, $p['dari'], $p['sampai']);
            $rekap[] = array('sales' => $s, 'hasil' => $h);
            foreach ($total as $k => $v) {
                $total[$k] += $h['total'][$k];
            }
        }

        $data['title']       = translate_or('kms_komisi_sales', 'Komisi Sales');
        $data['page_title']  = translate_or('kms_komisi_sales', 'Komisi Sales');
        $data['active_menu'] = 'komisi';
        $data['p']           = $p;
        $data['rekap']       = $rekap;
        $data['total']       = $total;
        $data['dasar']       = $this->Komisi_model->get_dasar();
        $data['ada_pemilik'] = $this->Komisi_model->ada_kolom_pemilik();
        $data['boleh_aturan'] = in_array($this->session->userdata('role'), $this->role_aturan, true);

        $this->load->view('templates/header', $data);
        $this->load->view('komisi/rekap', $data);
        $this->load->view('templates/footer', $data);
    }

    // Pengaturan tingkat komisi
    public function aturan()
    {
        $this->requireRole($this->role_aturan);

        $data['title']       = translate_or('kms_aturan_komisi', 'Aturan Komisi');
        $data['page_title']  = translate_or('kms_aturan_komisi', 'Aturan Komisi');
        $data['active_menu'] = 'komisi';
        $data['aturan']      = $this->Komisi_model->get_semua_aturan();
        $data['sales_list']  = $this->Komisi_model->get_sales_list();
        $data['dasar']       = $this->Komisi_model->get_dasar();

        $this->load->view('templates/header', $data);
        $this->load->view('komisi/aturan', $data);
        $this->load->view('templates/footer', $data);
    }

    public function simpan_aturan()
    {
        $this->requireRole($this->role_aturan);
        $this->_wajib_post();

        $id_sales = (int) $this->input->post('id_sales');
        // "50.000.000" / "50000000" -> 50000000
        $min    = (float) preg_replace('/[^\d]/', '', (string) $this->input->post('min_penjualan'));
        $persen = (float) str_replace(',', '.', (string) $this->input->post('persen'));

        if ($persen < 0 || $persen > 100) {
            $this->session->set_flashdata('error', translate_or('kms_persen_tidak_valid', 'Persen komisi harus antara 0 dan 100.'));
            redirect('komisi/aturan');
            return;
        }
        if ($id_sales > 0) {
            $s = $this->Komisi_model->get_sales($id_sales);
            if (!$s || $s->role !== 'sales') {
                $this->session->set_flashdata('error', translate_or('kms_sales_tidak_valid', 'Sales tidak ditemukan.'));
                redirect('komisi/aturan');
                return;
            }
        }
        list($ok, $pesan) = $this->Komisi_model->tambah_aturan($id_sales, $min, $persen);
        $this->session->set_flashdata($ok ? 'success' : 'error', $pesan);
        redirect('komisi/aturan');
    }

    public function hapus_aturan($id = 0)
    {
        $this->requireRole($this->role_aturan);
        $this->_wajib_post();
        $ok = $this->Komisi_model->hapus_aturan((int) $id);
        $this->session->set_flashdata($ok ? 'success' : 'error', $ok
            ? translate_or('kms_aturan_dihapus', 'Tingkat komisi dihapus.')
            : translate_or('kms_aturan_tidak_ada', 'Aturan tidak ditemukan.'));
        redirect('komisi/aturan');
    }

    public function simpan_dasar()
    {
        $this->requireRole($this->role_aturan);
        $this->_wajib_post();
        $ok = $this->Komisi_model->set_dasar((string) $this->input->post('dasar_komisi'));
        $this->session->set_flashdata($ok ? 'success' : 'error', $ok
            ? translate_or('kms_dasar_disimpan', 'Dasar perhitungan komisi disimpan.')
            : translate_or('kms_dasar_gagal', 'Pilihan dasar komisi tidak valid.'));
        redirect('komisi/aturan');
    }

    private function _wajib_post()
    {
        if ($this->input->method() !== 'post') {
            show_404();
        }
    }
}
