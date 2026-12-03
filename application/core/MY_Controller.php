<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * MY_Controller
 * Simpan file ini di: application/core/MY_Controller.php
 *
 * Semua controller yang butuh multi-bahasa (Login, Dashboard, dll)
 * tinggal extends MY_Controller ini, bukan CI_Controller lagi.
 */
class MY_Controller extends CI_Controller
{
    // Role yang dikenal sistem (samakan dengan User::$role_valid)
    const ROLE_VALID = ['super_admin', 'atasan', 'finance', 'staff_purchasing', 'staff_gudang', 'sales', 'hrd'];

    // kode bahasa => nama folder di application/language/
    protected $available_languages = [
        'id' => 'indonesia',
        'en' => 'english',
        'zh' => 'chinese',
    ];

    public function __construct()
    {
        parent::__construct();
        $this->_set_language();
    }

    private function _set_language()
    {
        // urutan prioritas: session -> default
        $lang_code = $this->session->userdata('lang');

        if (!$lang_code || !array_key_exists($lang_code, $this->available_languages)) {
            $lang_code = 'id'; // default bahasa Indonesia
        }

        $folder = $this->available_languages[$lang_code];

        // load file bahasa app_lang.php dari folder yang sesuai
        $this->lang->load('app', $folder);

        // simpan kode bahasa aktif supaya bisa dipakai di view
        // (misalnya untuk kasih tanda bahasa mana yang sedang aktif)
        $this->config->set_item('current_lang', $lang_code);
    }

    /**
     * Ganti bahasa aktif, lalu redirect balik ke halaman asal.
     * Route contoh: site_url('login/lang/en')
     */
    public function lang($lang_code = 'id')
    {
        if (array_key_exists($lang_code, $this->available_languages)) {
            $this->session->set_userdata('lang', $lang_code);
        }

        $referer = $this->input->server('HTTP_REFERER');
        redirect($referer ? $referer : base_url());
    }

    /**
     * Pastikan user sudah login DAN role-nya sesuai yang diizinkan.
     * Kalau belum login -> lempar ke halaman login.
     * Kalau login tapi role tidak cocok -> tampilkan halaman akses ditolak.
     *
     * Contoh pemakaian di controller:
     *   $this->requireRole('super_admin');
     *   $this->requireRole(['super_admin', 'supervisor']); // izinkan lebih dari satu role
     */
    protected function requireRole($allowed_roles)
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('login');
            return;
        }

        $allowed_roles = is_array($allowed_roles) ? $allowed_roles : [$allowed_roles];
        $user_role     = $this->session->userdata('role');

        // Role di database tidak dikenal sistem (mis. 'purchasing' bukan 'staff_purchasing'):
        // jangan biarkan user terjebak di halaman Akses Ditolak -> logout & kembali ke login.
        if (!in_array($user_role, self::ROLE_VALID, TRUE)) {
            $this->session->unset_userdata(['user_id', 'username', 'nama', 'role', 'foto', 'logged_in']);
            $this->session->set_flashdata('error', translate('i18n_role_akun') . html_escape((string) $user_role) . translate('i18n_q_tidak_dikenali_sistem'));
            redirect('login');
            return;
        }

        if (!in_array($user_role, $allowed_roles, TRUE)) {
            // translate() mengembalikan key-nya sendiri kalau terjemahan tidak ada
            $pesan = lang('app_access_denied');
            if (!$pesan || $pesan === 'app_access_denied') {
                $pesan = translate('i18n_anda_tidak_memiliki_akses_ke_halaman_ini');
            }
            $pesan .= '<br><br>'
                . '<a href="' . site_url('dashboard') . '" style="margin-right:12px">' . translate('i18n_kembali_ke_dashboard') . '</a>'
                . '<a href="' . site_url('login/logout') . '">' . translate('i18n_keluar_ganti_akun') . '</a>';
            show_error($pesan, 403, translate('i18n_akses_ditolak'));
        }
    }

    /**
     * Kirim response dalam format JSON.
     * Dipakai oleh endpoint-endpoint AJAX di semua controller anak.
     *
     * Contoh pemakaian:
     *   $this->jsonResponse(['status' => true, 'data' => $data]);
     *   $this->jsonResponse(['status' => false, 'message' => 'Gagal'], 400);
     */
    protected function jsonResponse($data, $statusCode = 200)
    {
        $this->output
            ->set_status_header($statusCode)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data));
    }

    /**
     * Unduh daftar sederhana sebagai Excel (.xlsx). Kalau server tidak punya ekstensi zip,
     * otomatis jadi CSV (pemisah ";", tetap bisa dibuka di Excel).
     * Dipakai export Data Customer & Data Supplier.
     *
     *   $judul   : judul di baris 1 (mis. 'Data Customer')
     *   $info    : array baris keterangan di bawah judul (filter, tanggal unduh)
     *   $kolom   : array judul kolom
     *   $baris   : array baris data (tiap baris array sel, urut sesuai $kolom)
     *   $lebar   : array lebar kolom
     *   $nama    : nama file tanpa ekstensi
     */
    protected function kirim_daftar_excel($judul, $info, $kolom, $baris, $lebar, $nama)
    {
        $this->load->library('xlsx_writer');
        $nama = preg_replace('/[^A-Za-z0-9._-]+/', '_', $nama);

        if (!Xlsx_writer::tersedia()) {
            while (ob_get_level() > 0) { ob_end_clean(); }
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $nama . '.csv"');
            header('Cache-Control: max-age=0, no-cache, no-store, must-revalidate');
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // BOM: huruf non-latin tampil benar di Excel
            // nilai diawali = + - @ diberi ' supaya tidak dibaca sebagai rumus
            $aman = function ($v) {
                return (is_string($v) && $v !== '' && strpos('=+-@', $v[0]) !== false) ? "'" . $v : $v;
            };
            fputcsv($out, $kolom, ';');
            foreach ($baris as $r) {
                fputcsv($out, array_map($aman, $r), ';');
            }
            fclose($out);
            exit;
        }

        $rows = array(array(array('v' => $judul, 's' => 'judul')));
        foreach ($info as $teks) {
            $rows[] = array(array('v' => $teks, 's' => 'muted'));
        }
        $rows[] = array();
        $rows[] = array_map(function ($h) { return array('v' => $h, 's' => 'header'); }, $kolom);
        $baris_header = count($rows);
        foreach ($baris as $r) {
            $rows[] = $r;
        }
        $kol_akhir = chr(64 + count($kolom));   // maksimal 26 kolom, cukup untuk daftar master
        $this->xlsx_writer->add_sheet($judul, $rows, array(
            'widths'     => $lebar,
            'freeze'     => $baris_header,
            'autofilter' => 'A' . $baris_header . ':' . $kol_akhir . ($baris_header + max(1, count($baris))),
        ));
        $this->xlsx_writer->download($nama . '.xlsx');
    }
}