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
        return $this->db->where('is_deleted', 0)->get('customer')->result_array();
    }

    // $pemilik: null = semua (admin), angka = hanya milik user itu, 0 = belum punya pemilik
    private function applyFilter($search, $pemilik)
    {
        $this->db->where('c.is_deleted', 0);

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
        $this->db->select("(SELECT r.id FROM customer_hapus_request r
                             WHERE r.id_customer = c.id AND r.status = 'pending'
                             ORDER BY r.id DESC LIMIT 1) AS id_pengajuan_hapus", false);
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

    // ===== PENGAJUAN HAPUS CUSTOMER =====

    // Customer sudah dipakai di penawaran / sales order?
    public function punya_transaksi($id_customer)
    {
        $id = (int) $id_customer;
        $a = $this->db->where('id_customer', $id)->count_all_results('penawaran');
        $b = $this->db->where('id_customer', $id)->count_all_results('sales_order');
        return ($a + $b) > 0;
    }

    // Sudah ada pengajuan yang masih menunggu untuk customer ini?
    public function ada_pengajuan_pending($id_customer)
    {
        return $this->db->where('id_customer', (int) $id_customer)
            ->where('status', 'pending')
            ->count_all_results('customer_hapus_request') > 0;
    }

    // Sales mengajukan hapus
    public function ajukan_hapus($id_customer, $id_user, $alasan = null)
    {
        return $this->db->insert('customer_hapus_request', [
            'id_customer'   => (int) $id_customer,
            'diajukan_oleh' => (int) $id_user,
            'alasan'        => $alasan !== null && $alasan !== '' ? $alasan : null,
        ]);
    }

    // Jumlah pengajuan menunggu (untuk badge Super Admin)
    public function jumlah_pending()
    {
        return $this->db->where('status', 'pending')->count_all_results('customer_hapus_request');
    }

    // Daftar pengajuan menunggu (untuk halaman Super Admin)
    public function get_pending()
    {
        return $this->db->select('r.*, c.nama, c.kontak, c.alamat, u.nama AS pengaju')
            ->from('customer_hapus_request r')
            ->join('customer c', 'c.id = r.id_customer')
            ->join('users u', 'u.id = r.diajukan_oleh', 'left')
            ->where('r.status', 'pending')
            ->order_by('r.id', 'ASC')
            ->get()->result();
    }

    // Super Admin menyetujui: cek transaksi lagi, lalu soft delete
    public function setujui_hapus($id_request, $id_admin)
    {
        $req = $this->db->get_where('customer_hapus_request', [
            'id' => (int) $id_request, 'status' => 'pending'
        ])->row();
        if (!$req) return 'tidak_ditemukan';

        $this->db->trans_start();
        if ($this->punya_transaksi($req->id_customer)) {
            $this->_tutup_request($req->id, 'rejected', $id_admin, 'hps_ditolak_otomatis');
            $hasil = 'ada_transaksi';
        } else {
            $this->db->where('id', (int) $req->id_customer)->update('customer', ['is_deleted' => 1]);
            $this->_tutup_request($req->id, 'approved', $id_admin, null);
            $hasil = 'ok';
        }
        $this->db->trans_complete();

        return $this->db->trans_status() ? $hasil : 'gagal';
    }

    // Super Admin menolak
    public function tolak_hapus($id_request, $id_admin, $catatan)
    {
        $req = $this->db->get_where('customer_hapus_request', [
            'id' => (int) $id_request, 'status' => 'pending'
        ])->row();
        if (!$req) return false;
        $this->_tutup_request($req->id, 'rejected', $id_admin, $catatan);
        return true;
    }

    private function _tutup_request($id, $status, $id_admin, $catatan)
    {
        $this->db->where('id', (int) $id)->update('customer_hapus_request', [
            'status'         => $status,
            'catatan_review' => $catatan,
            'direview_oleh'  => (int) $id_admin,
            'direview_at'    => date('Y-m-d H:i:s'),
        ]);
    }
        // Cari customer AKTIF (belum dihapus) dengan nama sama
    public function cari_nama_aktif($nama, $kecuali_id = 0)
    {
        $this->db->select('c.id, c.nama');
        $this->db->from('customer c');
        if ($this->ada_kolom_pemilik()) {
            $this->db->select('u.nama AS nama_pemilik');
            $this->db->join('users u', 'u.id = c.created_by', 'left');
        }
        $this->db->where('c.nama', $nama);
        $this->db->where('c.is_deleted', 0);
        if ($kecuali_id) {
            $this->db->where('c.id !=', (int) $kecuali_id);
        }
        return $this->db->get()->row();
    }

    // Customer yang sudah dihapus: ubah namanya supaya nama aslinya bebas dipakai lagi
    public function bebaskan_nama_terhapus($nama)
    {
        $rows = $this->db->select('id, nama')->where('nama', $nama)->where('is_deleted', 1)->get('customer')->result();
        foreach ($rows as $r) {
            $baru = mb_substr($r->nama, 0, 70) . ' [dihapus #' . $r->id . ']';
            $this->db->where('id', $r->id)->update('customer', array('nama' => $baru));
        }
    }
}