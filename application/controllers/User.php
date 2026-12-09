<?php
defined('BASEPATH') or exit('No direct script access allowed');


class User extends MY_Controller
{
    // Role sistem (lihat juga Pemenuhan::$izin dan menu di templates/header.php)
    private $role_valid = ['super_admin', 'atasan', 'finance', 'staff_purchasing', 'staff_gudang', 'sales', 'hrd'];

    public function __construct()
    {
        parent::__construct();
        $this->requireRole('super_admin'); // hanya super admin yang boleh akses seluruh method di sini
        $this->load->model('User_model');
        $this->load->helper('url');
    }

    /**
     * Kolom users.role yang masih ENUM (mis. hanya super_admin, atasan, finance, staff_purchasing)
     * tidak bisa menyimpan 'staff_gudang' / 'sales': MySQL diam-diam menyimpan '' (kosong),
     * sehingga hak akses tidak tampil dan user tidak bisa login.
     * Fungsi ini mengubah kolom tersebut menjadi VARCHAR(30) sekali saja (data lama tetap).
     * Return '' kalau aman, atau pesan error.
     */
    private function _pastikan_kolom_role()
    {
        static $hasil = null;
        if ($hasil !== null) {
            return $hasil;
        }
        $col = $this->db->query(
            "SELECT DATA_TYPE, COLUMN_TYPE FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'role'"
        )->row();
        if (!$col) {
            return $hasil = 'Kolom users.role tidak ditemukan.';
        }
        if (strtolower($col->DATA_TYPE) !== 'enum') {
            return $hasil = '';
        }
        $kurang = array();
        foreach ($this->role_valid as $r) {
            if (strpos($col->COLUMN_TYPE, "'" . $r . "'") === false) {
                $kurang[] = $r;
            }
        }
        if (!$kurang) {
            return $hasil = '';
        }
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;
        $ok = $this->db->query("ALTER TABLE `users` MODIFY `role` VARCHAR(30) NOT NULL DEFAULT ''");
        $err = $this->db->error();
        $this->db->db_debug = $debug;
        if (!$ok) {
            log_message('error', 'User: gagal ubah kolom users.role -> ' . $err['message']);
            return $hasil = 'Kolom role di database belum mendukung role ' . implode(', ', $kurang)
                . '. Jalankan di phpMyAdmin: ALTER TABLE users MODIFY role VARCHAR(30) NOT NULL DEFAULT \'\'; ('
                . $err['message'] . ')';
        }
        log_message('info', 'User: kolom users.role diubah dari ENUM ke VARCHAR(30)');
        return $hasil = '';
    }

    // Cek ulang role yang benar-benar tersimpan di database
    private function _cek_role_tersimpan($id, $role)
    {
        $u = $this->User_model->get_by_id($id);
        return $u && (string) $u->role === (string) $role;
    }

    public function index()
    {
        $data['title'] = translate('app_list');
        $data['page_title']     =  translate('app_list') . ' ' . translate('app_username');
        $data['active_menu']     =  'user';
        $data['error_role']      = $this->_pastikan_kolom_role();

        // $data['users'] = $this->User_model->get_all_users();

        $this->load->view('templates/header', $data);
        $this->load->view('master_data/user_index', $data);
        $this->load->view('templates/footer', $data);
    }

    // Endpoint AJAX: ambil data kategori barang dengan pagination (max 5/halaman) & search
    public function list_data()
    {
        $search = $this->input->get('search', true);
        $page   = (int) $this->input->get('page', true);
        if ($page < 1) {
            $page = 1;
        }

        $perPage = 5;
        $offset  = ($page - 1) * $perPage;

        $total = $this->User_model->count_users($search);
        $data  = $this->User_model->get_users_paginated($search, $perPage, $offset);
        foreach ($data as $i => $row) {
            $data[$i] = $this->User_model->tanpa_rahasia($row);   // hash password tidak dikirim ke browser
        }

        $this->jsonResponse([
            'status'       => true,
            'data'         => $data,
            'total'        => (int) $total,
            'per_page'     => $perPage,
            'current_page' => $page,
            'total_pages'  => (int) ceil($total / $perPage),
        ]);
    }


    // Method simpan data via AJAX
    public function simpan()
    {
        $nama     = $this->input->post('nama', true);
        $username = $this->input->post('username', true);
        $password = $this->input->post('password', true);
        $role     = $this->input->post('role', true);

        if (empty($nama) || empty($username) || empty($password) || empty($role)) {
            $this->jsonResponse(['status' => false, 'message' => translate('i18n_semua_field_wajib_diisi')]);
            return;
        }
        if (!in_array($role, $this->role_valid, true)) {
            $this->jsonResponse(['status' => false, 'message' => translate('i18n_role_tidak_valid')]);
            return;
        }

        $err = $this->_pastikan_kolom_role();
        if ($err !== '') {
            $this->jsonResponse(['status' => false, 'message' => $err]);
            return;
        }
        if ($this->User_model->get_by_username($username)) {
            $this->jsonResponse(['status' => false, 'message' => 'Username "' . $username . '" sudah dipakai.']);
            return;
        }

        $data = array(
            'nama'       => $nama,
            'username'   => $username,
            'password'   => password_hash($password, PASSWORD_BCRYPT),
            'role'       => $role,
            'created_at' => date('Y-m-d H:i:s')
        );

        $simpan = $this->User_model->insert_user($data);
        $id_baru = $simpan ? (int) $this->db->insert_id() : 0;
        if ($simpan) {
            $this->User_model->simpan_salinan_password($id_baru, $password);
        }
        if ($simpan && !$this->_cek_role_tersimpan($id_baru, $role)) {
            $this->jsonResponse(['status' => false, 'message' => 'User tersimpan, tetapi role "' . $role . '" tidak diterima database. Ubah kolom users.role menjadi VARCHAR lalu edit user ini lagi.']);
            return;
        }

        $this->jsonResponse(
            $simpan
                ? ['status' => true, 'message' => translate('message_sukses')]
                : ['status' => false, 'message' => translate('message_gagal')]
        );
    }

    // Ambil data user berdasarkan ID (untuk form edit modal)
    public function get_by_id($id)
    {
        $user = $this->User_model->get_by_id($id);
        if (!$user) {
            $this->jsonResponse(['status' => false, 'message' => translate('i18n_data_tidak_ditemukan_2')]);
            return;
        }
        // Password asli (dari salinan terenkripsi) hanya untuk form edit super admin
        $this->User_model->ada_kolom_simpan();
        $user = $this->User_model->get_by_id($id);
        $pwd  = $this->User_model->password_asli($user);
        $data = $this->User_model->tanpa_rahasia($user);
        $data->password_lama = $pwd;   // null = belum tersimpan (user lama yang belum login lagi)
        $this->jsonResponse(['status' => true, 'data' => $data]);
    }

    // Update data user via AJAX
    public function update()
    {
        $id       = $this->input->post('id', true);
        $nama     = $this->input->post('nama', true);
        $username = $this->input->post('username', true);
        $password = $this->input->post('password', true);
        $role     = $this->input->post('role', true);

        if (empty($id) || empty($nama) || empty($username) || empty($role)) {
            $this->jsonResponse(['status' => false, 'message' => translate('i18n_field_nama_username_dan_role_wajib_diisi')]);
            return;
        }
        if (!in_array($role, $this->role_valid, true)) {
            $this->jsonResponse(['status' => false, 'message' => translate('i18n_role_tidak_valid')]);
            return;
        }

        $err = $this->_pastikan_kolom_role();
        if ($err !== '') {
            $this->jsonResponse(['status' => false, 'message' => $err]);
            return;
        }
        $lain = $this->User_model->get_by_username($username);
        if ($lain && (int) $lain->id !== (int) $id) {
            $this->jsonResponse(['status' => false, 'message' => 'Username "' . $username . '" sudah dipakai user lain.']);
            return;
        }

        $data = array(
            'nama'     => $nama,
            'username' => $username,
            'role'     => $role
        );

        if (!empty($password)) {
            $data['password'] = password_hash($password, PASSWORD_BCRYPT);
        }

        $update = $this->User_model->update_user($id, $data);
        if ($update && !empty($password)) {
            $this->User_model->simpan_salinan_password($id, $password);
        }
        if ($update && !$this->_cek_role_tersimpan($id, $role)) {
            $this->jsonResponse(['status' => false, 'message' => 'Role "' . $role . '" tidak diterima database. Ubah kolom users.role menjadi VARCHAR lalu simpan lagi.']);
            return;
        }

        $this->jsonResponse(
            $update
                ? ['status' => true, 'message' => translate('message_update')]
                : ['status' => false, 'message' => translate('message_update_gagal')]
        );
    }

    // Delete data user via AJAX
    public function delete($id)
    {
        if (empty($id)) {
            $this->jsonResponse(['status' => false, 'message' => translate('i18n_id_tidak_ditemukan')]);
            return;
        }

        $delete = $this->User_model->delete_user($id);

        $this->jsonResponse(
            $delete
                ? ['status' => true, 'message' => translate('message_delete_sukses')]
                : ['status' => false, 'message' => translate('message_delete_gagal')]
        );
    }
}
