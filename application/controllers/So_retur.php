<?php defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Retur sebagian barang yang sudah dikirim (customer menolak sebagian). Tagihan SO dikurangi.
 * Hanya super_admin & atasan (mengubah nilai tagihan). Alur: lihat So_retur_model.
 */
class So_retur extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->requireRole(array('super_admin', 'atasan'));
        $this->load->model(array('So_retur_model', 'Sales_order_model'));
        $this->load->helper(array('url', 'form'));
        $this->load->library('session');
    }

    private function _tampil($view, $data)
    {
        $data['title']       = translate_or('srt_judul', 'Retur barang');
        $data['page_title']  = $data['title'];
        $data['active_menu'] = 'sales_order';
        $this->load->view('templates/header', $data);
        $this->load->view($view, $data);
        $this->load->view('templates/footer', $data);
    }

    // Daftar surat jalan aktif + riwayat retur 1 SO
    public function pilih($id_so = 0)
    {
        $so = $this->db->get_where('sales_order', array('id' => (int) $id_so))->row();
        if (!$so) {
            show_404();
        }
        $this->_tampil('so_retur/pilih', array(
            'so' => $so, 'sj_list' => $this->So_retur_model->sj_aktif($so->id), 'riwayat' => $this->So_retur_model->riwayat($so->id),
        ));
    }

    public function form($id_sj = 0)
    {
        $sj = $this->db->get_where('pm_sj', array('id' => (int) $id_sj))->row();
        if (!$sj || $sj->jenis !== 'gudang' || $sj->status !== 'terkirim') {
            show_404();
        }
        $so = $this->db->get_where('sales_order', array('id' => (int) $sj->id_so))->row();
        $this->_tampil('so_retur/form', array(
            'sj' => $sj, 'so' => $so, 'items' => $this->So_retur_model->items_sj($sj->id),
            'dibayar' => $this->Sales_order_model->total_dibayar($so->id),
        ));
    }

    public function proses($id_sj = 0)
    {
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $sj = $this->db->get_where('pm_sj', array('id' => (int) $id_sj))->row();
        if (!$sj) {
            show_404();
        }
        list($ok, $pesan) = $this->So_retur_model->proses(
            $sj->id,
            (array) $this->input->post('qty'),
            (array) $this->input->post('kondisi'),
            $this->input->post('alasan', true),
            (string) $this->input->post('penanganan'),
            $this->input->post('catatan', true),
            (int) $this->session->userdata('user_id')
        );
        $this->session->set_flashdata($ok ? 'success' : 'error', $pesan);
        redirect($ok ? 'so_retur/pilih/' . $sj->id_so : 'so_retur/form/' . $sj->id);
    }
}
