<?php defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Pembatalan SO setelah barang keluar / proses berjalan ("customer tidak jadi beli").
 * Hanya super_admin & atasan. Alur lengkap: lihat So_batal_model.
 */
class So_batal extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->requireRole(array('super_admin', 'atasan'));
        $this->load->model(array('So_batal_model', 'Sales_order_model'));
        $this->load->helper(array('url', 'form'));
        $this->load->library('session');
    }

    public function form($id = 0)
    {
        $id = (int) $id;
        $r  = $this->So_batal_model->ringkas($id);
        if (!$r['so']) {
            show_404();
        }
        $data = array(
            'title'       => translate_or('sob_judul', 'Customer tidak jadi beli'),
            'page_title'  => translate_or('sob_judul', 'Customer tidak jadi beli'),
            'active_menu' => 'sales_order',
            'r'           => $r,
            'info'        => $this->So_batal_model->info($id),
        );
        $this->load->view('templates/header', $data);
        $this->load->view('so_batal/form', $data);
        $this->load->view('templates/footer', $data);
    }

    public function proses($id = 0)
    {
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $id = (int) $id;
        if (!$this->Sales_order_model->get_so_lengkap($id)) {
            show_404();
        }
        if (!$this->input->post('paham')) {
            $this->session->set_flashdata('error', translate_or('sob_centang', 'Centang pernyataan konfirmasi dulu.'));
            redirect('so_batal/form/' . $id);
            return;
        }
        list($ok, $pesan) = $this->So_batal_model->batalkan(
            $id,
            $this->input->post('alasan', true),
            (string) $this->input->post('penanganan'),
            $this->input->post('catatan_dp', true),
            (int) $this->session->userdata('user_id')
        );
        $this->session->set_flashdata($ok ? 'success' : 'error', $pesan);
        redirect($ok ? 'sales_order/detail/' . $id : 'so_batal/form/' . $id);
    }
}
