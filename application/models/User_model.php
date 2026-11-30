<?php defined('BASEPATH') or exit('No direct script access allowed');

class User_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }
    // Terapkan filter search ke query builder (dipakai bareng oleh get & count)
    private function applySearchFilter($search)
    {
        if (!empty($search)) {
            $this->db->group_start()
                ->like('nama', $search)
                ->or_like('username', $search)
                ->group_end();
        }
    }
    // Mengambil data kategori barang dengan pagination & search (untuk grid)
    public function get_users_paginated($search = '', $limit = 5, $offset = 0)
    {
        $this->applySearchFilter($search);
        $this->db->order_by('id', 'DESC');
        $this->db->limit($limit, $offset);

        return $this->db->get('users')->result_array();
    }

    // Hitung total data kategori barang (dengan search yang sama) untuk pagination
    public function count_users($search = '')
    {
        $this->applySearchFilter($search);
        return $this->db->count_all_results('users');
    }

    // ================= SALINAN PASSWORD (bisa dilihat admin) =================
    // users.password tetap hash bcrypt untuk login. Salinan terenkripsi (AES, kunci dari
    // config encryption_key) disimpan di users.password_simpan supaya super admin bisa
    // melihat password saat edit user. Kolom dibuat otomatis kalau belum ada.

    public function ada_kolom_simpan()
    {
        static $ada = null;
        if ($ada === null) {
            $ada = $this->db->field_exists('password_simpan', 'users');
            if (!$ada) {
                $debug = $this->db->db_debug;
                $this->db->db_debug = false;
                $ada = (bool) $this->db->query("ALTER TABLE `users` ADD COLUMN `password_simpan` TEXT NULL DEFAULT NULL COMMENT 'salinan password terenkripsi (dilihat super admin)'");
                if (!$ada) {
                    log_message('error', 'User_model: gagal membuat kolom users.password_simpan -> ' . $this->db->error()['message']);
                }
                $this->db->db_debug = $debug;
            }
        }
        return $ada;
    }

    public function enkripsi_password($plain)
    {
        $this->load->library('encryption');
        return $this->encryption->encrypt((string) $plain);
    }

    // Password asli dari salinan terenkripsi, atau null kalau belum ada / gagal dibaca
    public function password_asli($user)
    {
        if (!$user || empty($user->password_simpan)) {
            return null;
        }
        $this->load->library('encryption');
        $plain = $this->encryption->decrypt($user->password_simpan);
        return $plain === false ? null : $plain;
    }

    // Simpan salinan password (dipanggil saat tambah / ubah password / login berhasil)
    public function simpan_salinan_password($id, $plain)
    {
        if ($plain === '' || !$this->ada_kolom_simpan()) {
            return;
        }
        $this->db->where('id', (int) $id)->update('users', array('password_simpan' => $this->enkripsi_password($plain)));
    }

    // Buang kolom rahasia sebelum data dikirim ke browser
    public function tanpa_rahasia($row)
    {
        if (is_array($row)) {
            unset($row['password'], $row['password_simpan']);
        } elseif (is_object($row)) {
            unset($row->password, $row->password_simpan);
        }
        return $row;
    }

    // Mengambil semua data dari tabel 'user'
    public function get_all_users()
    {
        $query = $this->db->get('users');
        return $query->result_array();
    }

    public function get_by_username($username)
    {
        $this->db->where('username', $username);
        $query = $this->db->get('users');
        return $query->row();
    }

    public function get_by_id($id)
    {
        return $this->db->get_where('users', ['id' => $id])->row();
    }
    // Simpan data user baru
    public function insert_user($data)
    {
        return $this->db->insert('users', $data);
    }
    public function update_user($id, $data)
    {
        $this->db->where('id', $id);
        return $this->db->update('users', $data);
    }

    public function delete_user($id)
    {
        $this->db->where('id', $id);
        return $this->db->delete('users');
    }
}
