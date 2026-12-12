<?php
defined('BASEPATH') or exit('No direct script access allowed');

// Lokasi file: application/controllers/super_admin/Locations.php
// URL akses: domain.com/super_admin/locations

class Locations extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
<<<<<<< HEAD
        $this->requireRole(['super_admin','staff_purchasing']); // hanya super admin yang boleh akses seluruh method di sini
=======
        $this->requireRole(['super_admin', 'staff_purchasing']); // hanya super admin yang boleh akses seluruh method di sini
>>>>>>> fitur-view-customer
        $this->load->model('Locations_model');
        $this->load->helper('url');
    }

    public function index()
    {
        $data['title'] = translate('app_rak');
        $data['page_title'] = translate('app_location');
        $data['active_menu']   = 'location';



        $this->load->view('templates/header', $data);
        $this->load->view('master_produk/location_view', $data);
        $this->load->view('templates/footer', $data);
    }

    // Endpoint AJAX: ambil data kategori location dengan pagination (max 5/halaman) & search
    public function list_data()
    {
        $search = $this->input->get('search', true);
        $page   = (int) $this->input->get('page', true);
        if ($page < 1) {
            $page = 1;
        }

        $perPage = 5;
        $offset  = ($page - 1) * $perPage;

        $total = $this->Locations_model->count_location($search);
        $data  = $this->Locations_model->get_location_paginated($search, $perPage, $offset);

        $this->jsonResponse([
            'status'       => true,
            'data'         => $data,
            'total'        => (int) $total,
            'per_page'     => $perPage,
            'current_page' => $page,
            'total_pages'  => (int) ceil($total / $perPage),
        ]);
    }

    // Ambil data location by id (untuk mengisi form edit)
    public function get_by_id($id)
    {
        $row = $this->Locations_model->get_by_id($id);

        if ($row) {
            $this->jsonResponse(['status' => true, 'data' => $row]);
        } else {
            $this->jsonResponse(['status' => false, 'message' => translate('i18n_data_tidak_ditemukan')]);
        }
    }

    // Simpan data location baru (AJAX POST)
    public function simpan()
    {
        $payload = $this->getValidatedInput();
        if ($payload === false) {
            return; // pesan error sudah dikirim oleh getValidatedInput()
        }

        $insert = $this->Locations_model->insert_location($payload);

        if ($insert) {
            $this->jsonResponse(['status' => true, 'message' => translate('i18n_data_lokasi_berhasil_ditambahkan')]);
        } else {
            $this->jsonResponse(['status' => false, 'message' => translate('i18n_gagal_menambahkan_data_lokasi')]);
        }
    }

    // Update data location (AJAX POST)
    public function update()
    {
        $id = (int) $this->input->post('id', true);
        if (!$id) {
            $this->jsonResponse(['status' => false, 'message' => translate('i18n_id_lokasi_tidak_valid')]);
            return;
        }

        $existing = $this->Locations_model->get_by_id($id);
        if (!$existing) {
            $this->jsonResponse(['status' => false, 'message' => translate('i18n_data_tidak_ditemukan')]);
            return;
        }

        $payload = $this->getValidatedInput();
        if ($payload === false) {
            return;
        }

        $update = $this->Locations_model->update_location($id, $payload);

        if ($update !== false) {
            $this->jsonResponse(['status' => true, 'message' => translate('i18n_data_lokasi_berhasil_diperbarui')]);
        } else {
            $this->jsonResponse(['status' => false, 'message' => translate('i18n_gagal_memperbarui_data_lokasi')]);
        }
    }

    // Hapus data location (AJAX POST)
    public function delete($id)
    {
        $existing = $this->Locations_model->get_by_id($id);
        if (!$existing) {
            $this->jsonResponse(['status' => false, 'message' => translate('i18n_data_tidak_ditemukan')]);
            return;
        }

        $delete = $this->Locations_model->delete_location($id);

        if ($delete) {
            $this->jsonResponse(['status' => true, 'message' => translate('i18n_data_lokasi_berhasil_dihapus')]);
        } else {
            $this->jsonResponse(['status' => false, 'message' => translate('i18n_gagal_menghapus_data_lokasi')]);
        }
    }

    // Ambil & validasi input form tambah/edit location dari POST.
    // Return array data siap simpan, atau false jika tidak valid (sudah mengirim jsonResponse error).
    private function getValidatedInput()
    {
        $data = [
            'location_code' => trim($this->input->post('location_code', true)),
            'zone_name'     => trim($this->input->post('zone_name', true)),
            'aisle'         => trim($this->input->post('aisle', true)),
            'rack_number'   => trim($this->input->post('rack_number', true)),
            'level'         => trim($this->input->post('level', true)),
            'location_type' => trim($this->input->post('location_type', true)),
        ];

        if ($data['location_code'] === '' || $data['zone_name'] === '') {
            $this->jsonResponse([
                'status'  => false,
                'message' => translate('i18n_kode_lokasi_dan_nama_zona_wajib_diisi'),
            ]);
            return false;
        }

        return $data;
    }
}
