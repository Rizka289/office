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
        $sama = $this->Customer_model->cari_nama_sama($nama);
        if ($sama) {
            $this->jsonResponse(['status' => false, 'message' => $this->_pesan_nama_sama($sama)]);
            return;
        }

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
        $sama = $this->Customer_model->cari_nama_sama($nama, $id);
        if ($sama) {
            $this->jsonResponse(['status' => false, 'message' => $this->_pesan_nama_sama($sama)]);
            return;
        }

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
        if (!$this->_boleh_ubah($this->Customer_model->get_by_id($id))) {
            $this->jsonResponse(['status' => false, 'message' => translate('i18n_data_tidak_ditemukan_2')]);
            return;
        }

        $result = $this->Customer_model->delete_customer($id);
        if ($result['success']) {
            $this->jsonResponse(['status' => true, 'message' => translate('message_delete_sukses')]);
            return;
        }

        $code = (int) $result['error']['code'];
        log_message('error', 'Delete Customer gagal: ' . $result['error']['message']);
        $msg = ($code === 1451) ? translate('p_customer_relasi') : translate('i18n_gagal_menghapus_data_dari_database');
        $this->jsonResponse(['status' => false, 'message' => $msg]);
    }
}
