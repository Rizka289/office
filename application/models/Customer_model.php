<?php defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Data customer + kepemilikan per sales.
 *   customer.created_by = id user yang menginput (pemilik customer).
 *   Role "sales" hanya melihat & mengubah customer miliknya sendiri.
 *   Nama customer tidak boleh sama (tanpa membedakan huruf besar/kecil & spasi berlebih).
 */
class Customer_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    // Kolom pemilik sudah dibuat? (database/customer_sales.sql)
    public function ada_kolom_pemilik()
    {
        static $ada = null;
        if ($ada === null) {
            $ada = $this->db->field_exists('created_by', 'customer');
        }
        return $ada;
    }

    // Rapikan nama: spasi di awal/akhir dibuang, spasi ganda jadi satu
    public function rapikan_nama($nama)
    {
        return preg_replace('/\s+/u', ' ', trim((string) $nama));
    }

    public function get_all_customer()
    {
        return $this->db->get('customer')->result_array();
    }

    // $pemilik: null = semua (admin), angka = hanya milik user itu, 0 = belum punya pemilik
    private function applyFilter($search, $pemilik)
    {
        if (!empty($search)) {
            $this->db->group_start()
                ->like('c.nama', $search)
                ->or_like('c.kontak', $search)
                ->or_like('c.alamat', $search)
                ->group_end();
        }
        if ($pemilik !== null && $this->ada_kolom_pemilik()) {
            if ((int) $pemilik === 0) {
                $this->db->where('c.created_by IS NULL', null, false);
            } else {
                $this->db->where('c.created_by', (int) $pemilik);
            }
        }
    }

    public function get_customer_paginated($search = '', $limit = 5, $offset = 0, $pemilik = null)
    {
        $this->db->select('c.*');
        if ($this->ada_kolom_pemilik()) {
            $this->db->select('u.nama AS nama_pemilik')->join('users u', 'u.id = c.created_by', 'left');
        }
        $this->db->from('customer c');
        $this->applyFilter($search, $pemilik);
        $this->db->order_by('c.id', 'DESC')->limit($limit, $offset);
        return $this->db->get()->result_array();
    }

    public function count_customer($search = '', $pemilik = null)
    {
        $this->db->from('customer c');
        $this->applyFilter($search, $pemilik);
        return $this->db->count_all_results();
    }

    // Customer lain dengan nama yang sama (case-insensitive). $kecuali_id = id yang sedang diedit.
    public function cari_nama_sama($nama, $kecuali_id = 0)
    {
        $nama = mb_strtolower($this->rapikan_nama($nama));
        $this->db->select('c.id, c.nama')->from('customer c');
        if ($this->ada_kolom_pemilik()) {
            $this->db->select('u.nama AS nama_pemilik')->join('users u', 'u.id = c.created_by', 'left');
        }
        $this->db->where("LOWER(TRIM(c.nama)) = " . $this->db->escape($nama), null, false);
        if ((int) $kecuali_id > 0) {
            $this->db->where('c.id <>', (int) $kecuali_id);
        }
        return $this->db->limit(1)->get()->row();
    }

    public function get_by_user($nama)
    {
        return $this->db->where('nama', $nama)->get('customer')->row();
    }

    public function get_by_id($id)
    {
        $this->db->select('c.*')->from('customer c')->where('c.id', (int) $id);
        if ($this->ada_kolom_pemilik()) {
            $this->db->select('u.nama AS nama_pemilik')->join('users u', 'u.id = c.created_by', 'left');
        }
        return $this->db->get()->row();
    }

    // Daftar user ber-role sales (untuk filter & pilihan pemilik di halaman admin)
    public function get_sales_list()
    {
        return $this->db->select('id, nama')->where('role', 'sales')->order_by('nama', 'ASC')->get('users')->result();
    }

    public function insert_customer($data)
    {
        return $this->db->insert('customer', $data);
    }

    public function update_customer($id, $data)
    {
        return $this->db->where('id', (int) $id)->update('customer', $data);
    }

    public function delete_customer($id)
    {
        // Matikan sementara db_debug supaya error DB tidak memunculkan halaman 500
        $debug = $this->db->db_debug;
        $this->db->db_debug = FALSE;

        $this->db->where('id', (int) $id);
        $ok    = $this->db->delete('customer');
        $error = $this->db->error(); // ['code' => ..., 'message' => ...]

        $this->db->db_debug = $debug;

        return ['success' => (bool) $ok, 'error' => $error];
    }
}
