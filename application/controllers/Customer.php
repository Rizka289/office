<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Master Customer
 *   super_admin : lihat semua customer + siapa yang menginput, bisa memindahkan pemilik.
 *   sales       : hanya bisa menambah customer & melihat / mengubah / menghapus customer miliknya sendiri.
 * Nama customer tidak boleh sama dengan customer lain (milik siapa pun).
 */
class Customer extends MY_Controller
{
    private $role_boleh = ['super_admin', 'sales','staff_purchasing'];

    public function __construct()
    {
        parent::__construct();
        $this->requireRole($this->role_boleh);
        $this->load->model('Customer_model');
        $this->load->helper('url');
    }

    // ---------- helper hak akses ----------
    private function _is_sales()
    {
        return $this->session->userdata('role') === 'sales';
    }

    private function _id_user()
    {
        return (int) $this->session->userdata('user_id');
    }

    // Sales hanya boleh menyentuh customer miliknya
    private function _boleh_ubah($cus)
    {
        if (!$cus) {
            return false;
        }
        if (!$this->_is_sales()) {
            return true;
        }
        return $this->Customer_model->ada_kolom_pemilik() && (int) ($cus->created_by ?? 0) === $this->_id_user();
    }

    // Pesan kalau nama sudah dipakai customer lain
    private function _pesan_nama_sama($sama)
    {
        $pesan = 'Nama customer "' . $sama->nama . '" sudah terdaftar';
        if (!empty($sama->nama_pemilik)) {
            $pesan .= ' (diinput oleh ' . $sama->nama_pemilik . ')';
        }
        return $pesan . '. Gunakan nama lain atau hubungi admin.';
    }

    public function index()
    {
        $data['title']        = translate('app_list') . ' ' . translate('pelanggan');
        $data['page_title']   = translate('app_list') . ' ' . translate('pelanggan');
        $data['active_menu']  = 'customer';
        $data['is_sales']     = $this->_is_sales();
        $data['ada_pemilik']  = $this->Customer_model->ada_kolom_pemilik();
        $data['sales_list']   = $data['is_sales'] ? array() : $this->Customer_model->get_sales_list();

        $this->load->view('templates/header', $data);
        $this->load->view('master_data/customer_index', $data);
        $this->load->view('templates/footer', $data);
    }

    // AJAX: data customer dengan pagination & search
    public function list_data()
    {
        $search = $this->input->get('search', true);
        $page   = max(1, (int) $this->input->get('page', true));

        // Sales: selalu hanya miliknya. Admin: filter opsional (?pemilik=id, 0 = belum ada pemilik)
        if ($this->_is_sales()) {
            $pemilik = $this->_id_user();
        } else {
            $p       = $this->input->get('pemilik', true);
            $pemilik = ($p === null || $p === '') ? null : (int) $p;
        }

        // Sales tanpa kolom pemilik di DB -> jangan tampilkan data siapa pun
        if ($this->_is_sales() && !$this->Customer_model->ada_kolom_pemilik()) {
            $this->jsonResponse(['status' => false, 'message' => 'Kolom pemilik customer belum dibuat. Hubungi admin (jalankan customer_sales.sql).']);
            return;
        }

        $perPage = 5;
        $offset  = ($page - 1) * $perPage;
        $total   = $this->Customer_model->count_customer($search, $pemilik);
        $data    = $this->Customer_model->get_customer_paginated($search, $perPage, $offset, $pemilik);

        $this->jsonResponse([
            'status'       => true,
            'data'         => $data,
            'total'        => (int) $total,
            'per_page'     => $perPage,
            'current_page' => $page,
            'total_pages'  => (int) ceil($total / $perPage),
        ]);
    }

    // Unduh Excel: data sesuai pencarian & filter pemilik yang sedang tampil (?search=&pemilik=)
    // Sales hanya mendapat customer miliknya sendiri.
    public function export_excel()
    {
        $search = trim((string) $this->input->get('search', true));
        $admin  = !$this->_is_sales();
        $info   = array();

        if (!$admin) {
            if (!$this->Customer_model->ada_kolom_pemilik()) {
                show_error('Kolom pemilik customer belum dibuat. Hubungi admin (jalankan customer_sales.sql).', 403);
            }
            $pemilik = $this->_id_user();
            $info[]  = translate_or('exp_customer_saya', 'Customer yang saya input');
        } else {
            $p       = $this->input->get('pemilik', true);
            $pemilik = ($p === null || $p === '') ? null : (int) $p;
            if ($pemilik === 0) {
                $info[] = translate_or('exp_filter', 'Filter') . ': ' . translate_or('exp_belum_ada_pemilik', 'Belum ada pemilik');
            } elseif ($pemilik !== null) {
                $nama_sales = '';
                foreach ($this->Customer_model->get_sales_list() as $s) {
                    if ((int) $s->id === $pemilik) { $nama_sales = $s->nama; }
                }
                $info[] = translate_or('exp_diinput_oleh', 'Diinput oleh') . ': ' . ($nama_sales ?: '#' . $pemilik);
            }
        }
        if ($search !== '') {
            $info[] = translate_or('exp_pencarian', 'Pencarian') . ': "' . $search . '"';
        }

        $data = $this->Customer_model->get_customer_paginated($search, 1000000, 0, $pemilik);
        $info[] = count($data) . ' ' . translate_or('exp_customer', 'customer') . ' · '
            . translate_or('exp_diunduh', 'diunduh') . ' ' . date('d/m/Y H:i') . ' ' . translate_or('exp_oleh', 'oleh') . ' '
            . (string) $this->session->userdata('nama');

        $ada_tgl     = $data && array_key_exists('created_at', $data[0]);
        $tampil_pml  = $admin && $this->Customer_model->ada_kolom_pemilik();
        $kolom = array('No', translate_or('exp_nama', 'Nama customer'), translate_or('exp_kontak', 'Kontak'), translate_or('exp_alamat', 'Alamat'));
        $lebar = array(5, 34, 18, 60);
        if ($tampil_pml) { $kolom[] = translate_or('exp_diinput_oleh', 'Diinput oleh'); $lebar[] = 22; }
        if ($ada_tgl)    { $kolom[] = translate_or('exp_tgl_input', 'Tanggal input'); $lebar[] = 16; }

        $baris = array();
        foreach (array_reverse($data) as $i => $c) {   // urut dari yang paling lama diinput
            $r = array($i + 1, (string) $c['nama'], (string) $c['kontak'], trim(preg_replace('/\s+/', ' ', (string) $c['alamat'])));
            if ($tampil_pml) { $r[] = !empty($c['nama_pemilik']) ? $c['nama_pemilik'] : '-'; }
            if ($ada_tgl)    { $r[] = !empty($c['created_at']) ? date('d/m/Y', strtotime($c['created_at'])) : ''; }
            $baris[] = $r;
        }

        $this->kirim_daftar_excel(
            translate_or('exp_judul_customer', 'Data Customer'), $info, $kolom, $baris, $lebar,
            'Data_Customer_' . date('Ymd_His')
        );
    }

    // AJAX: simpan customer baru
    public function simpan()
    {
        $nama   = $this->Customer_model->rapikan_nama($this->input->post('nama', true));
        $kontak = trim((string) $this->input->post('kontak', true));
        $alamat = trim((string) $this->input->post('alamat', true));

        if ($nama === '' || $kontak === '' || $alamat === '') {
            $this->jsonResponse(['status' => false, 'message' => translate('i18n_semua_field_wajib_diisi')]);
            return;
        }
        if ($this->_is_sales() && !$this->Customer_model->ada_kolom_pemilik()) {
            $this->jsonResponse(['status' => false, 'message' => 'Kolom pemilik customer belum dibuat. Hubungi admin (jalankan customer_sales.sql).']);
            return;
        }
               $sama = $this->Customer_model->cari_nama_aktif($nama);
        if ($sama) {
            $this->jsonResponse(['status' => false, 'message' => $this->_pesan_nama_sama($sama)]);
            return;
        }
        $this->Customer_model->bebaskan_nama_terhapus($nama);

        $data = array(
            'nama'       => $nama,
            'kontak'     => $kontak,
            'alamat'     => $alamat,
            'created_at' => date('Y-m-d H:i:s'),
        );
        if ($this->Customer_model->ada_kolom_pemilik()) {
            // Sales: pemilik = dirinya. Admin: boleh memilih sales pemilik, kosong = dirinya sendiri.
            $pemilik = $this->_is_sales() ? $this->_id_user() : (int) $this->input->post('created_by');
            $data['created_by'] = $pemilik > 0 ? $pemilik : ($this->_id_user() ?: null);
        }

        $simpan = $this->Customer_model->insert_customer($data);
        $this->jsonResponse(
            $simpan
                ? ['status' => true, 'message' => translate('message_sukses')]
                : ['status' => false, 'message' => translate('message_gagal')]
        );
    }

    // AJAX: ambil 1 customer (untuk modal edit)
    public function get_by_id($id)
    {
        $cus = $this->Customer_model->get_by_id($id);
        if (!$this->_boleh_ubah($cus)) {
            $this->jsonResponse(['status' => false, 'message' => translate('i18n_data_tidak_ditemukan_2')]);
            return;
        }
        $this->jsonResponse(['status' => true, 'data' => $cus]);
    }

    // AJAX: update customer
    public function update()
    {
        $id     = (int) $this->input->post('id', true);
        $nama   = $this->Customer_model->rapikan_nama($this->input->post('nama', true));
        $kontak = trim((string) $this->input->post('kontak', true));
        $alamat = trim((string) $this->input->post('alamat', true));

        if (!$id || $nama === '' || $kontak === '' || $alamat === '') {
            $this->jsonResponse(['status' => false, 'message' => translate('i18n_field_nama_kontak_dan_alamat_wajib_diisi')]);
            return;
        }
        if (!$this->_boleh_ubah($this->Customer_model->get_by_id($id))) {
            $this->jsonResponse(['status' => false, 'message' => translate('i18n_data_tidak_ditemukan_2')]);
            return;
        }
               $sama = $this->Customer_model->cari_nama_aktif($nama, $id);
        if ($sama) {
            $this->jsonResponse(['status' => false, 'message' => $this->_pesan_nama_sama($sama)]);
            return;
        }
        $this->Customer_model->bebaskan_nama_terhapus($nama);

        $data = array(
            'nama'   => $nama,
            'kontak' => $kontak,
            'alamat' => $alamat,
        );
        // Hanya admin yang bisa memindahkan pemilik customer ke sales lain
        if (!$this->_is_sales() && $this->Customer_model->ada_kolom_pemilik() && $this->input->post('created_by') !== null) {
            $pemilik = (int) $this->input->post('created_by');
            $data['created_by'] = $pemilik > 0 ? $pemilik : null;
        }

        $update = $this->Customer_model->update_customer($id, $data);
        $this->jsonResponse(
            $update
                ? ['status' => true, 'message' => translate('message_update')]
                : ['status' => false, 'message' => translate('message_update_gagal')]
        );
    }

    public function delete($id = NULL)
    {
        if (empty($id)) {
            $this->jsonResponse(['status' => false, 'message' => translate('i18n_id_tidak_ditemukan')]);
            return;
        }
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $cus = $this->Customer_model->get_by_id($id);
        if (!$this->_boleh_ubah($cus)) {
            $this->jsonResponse(['status' => false, 'message' => translate('i18n_data_tidak_ditemukan_2')]);
            return;
        }

        // 1. Data yang sudah punya transaksi tidak boleh dihapus, siapa pun yang meminta
        if ($this->Customer_model->punya_transaksi($id)) {
            $this->jsonResponse(['status' => false, 'message' => translate('hps_ada_transaksi')]);
            return;
        }

        // 2. Super admin: langsung dihapus (soft delete)
        if ($this->session->userdata('role') === 'super_admin') {
            $this->Customer_model->update_customer($id, ['is_deleted' => 1]);
            $this->jsonResponse(['status' => true, 'message' => translate('hps_data_terhapus_ok')]);
            return;
        }

        // 3. Role lain (sales dll): ajukan dulu ke super admin
        if ($this->Customer_model->ada_pengajuan_pending($id)) {
            $this->jsonResponse(['status' => false, 'message' => translate('hps_sudah_ada')]);
            return;
        }
        $this->Customer_model->ajukan_hapus($id, $this->_id_user());
        $this->jsonResponse(['status' => true, 'message' => translate('hps_diajukan_ok')]);
    }

    // ================= SUPER ADMIN: SETUJU / TOLAK PENGAJUAN HAPUS =================

    // POST customer/setujui_hapus/{id_request}
    public function setujui_hapus($id_request = 0)
    {
        if ($this->session->userdata('role') !== 'super_admin') {
            $this->jsonResponse(['status' => false, 'message' => 'Hanya Super Admin yang boleh menyetujui.'], 403);
            return;
        }
        if ($this->input->method() !== 'post') {
            show_404();
        }

        $hasil = $this->Customer_model->setujui_hapus((int) $id_request, $this->_id_user());

        $pesan = array(
            'ok'              => 'Disetujui. Customer sudah dihapus.',
            'ada_transaksi'   => 'Tidak bisa dihapus: customer sudah memiliki transaksi. Pengajuan otomatis ditolak.',
            'tidak_ditemukan' => 'Pengajuan tidak ditemukan atau sudah diproses.',
            'gagal'           => 'Terjadi kesalahan saat memproses data.',
        );
        $this->jsonResponse([
            'status'  => $hasil === 'ok',
            'message' => $pesan[$hasil] ?? $pesan['gagal'],
        ]);
    }

    // POST customer/tolak_hapus/{id_request}
    public function tolak_hapus($id_request = 0)
    {
        if ($this->session->userdata('role') !== 'super_admin') {
            $this->jsonResponse(['status' => false, 'message' => 'Hanya Super Admin yang boleh menolak.'], 403);
            return;
        }
        if ($this->input->method() !== 'post') {
            show_404();
        }

        $catatan = trim((string) $this->input->post('catatan', true));
        $ok = $this->Customer_model->tolak_hapus((int) $id_request, $this->_id_user(), $catatan !== '' ? $catatan : null);

        $this->jsonResponse([
            'status'  => (bool) $ok,
            'message' => $ok ? 'Pengajuan hapus ditolak. Data customer tetap ada.' : 'Pengajuan tidak ditemukan atau sudah diproses.',
        ]);
    }
}