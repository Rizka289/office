<!DOCTYPE html>
<html lang="<?= $this->config->item('current_lang') ?: 'id'; ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? $page_title . ' - Dashboard' : translate('i18n_dashboard'); ?></title>
    <!-- Bootstrap 5 & Bootstrap Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css">

    <style>
        :root {
            --brand: #0b5d5b;
            --brand-dark: #083f3e;
            --brand-light: #e6f2f1;
            --accent: #c98a3e;
            --bg: #f4f6f7;
            --text-muted: #6b7280;
        }

        body {
            background: var(--bg);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: #1f2937;
        }

        /* ===== Sidebar Styling ===== */
        .sidebar {
            background: linear-gradient(180deg, var(--brand-dark), var(--brand));
            min-height: 100vh;
            color: #fff;
            padding-top: 1.25rem;
        }

        .sidebar .brand,
        .sidebar .brand a,
        .sidebar .brand a:hover,
        .sidebar .brand a:visited,
        .sidebar .brand a:active {
            color: #fff !important;
            text-decoration: none !important;
        }

        .sidebar .brand {
            font-weight: 700;
            font-size: 1.05rem;
            padding: 0 1.25rem 1.25rem;
            border-bottom: 1px solid rgba(255, 255, 255, .15);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: .6rem;
        }

        .sidebar .nav-link,
        .sidebar .nav-sub-link {
            color: rgba(255, 255, 255, .8);
            padding: .65rem 1.25rem;
            font-size: .92rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            text-decoration: none;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: rgba(255, 255, 255, .12);
            color: #fff;
            border-left: 3px solid var(--accent);
        }

        .sidebar .nav-link i.main-icon {
            width: 22px;
            text-align: center;
            margin-right: .5rem;
        }

        .sidebar .sub-menu {
            background: rgba(0, 0, 0, 0.15);
            padding-left: 0;
            list-style: none;
            margin-bottom: 0;
        }

        .sidebar .nav-sub-link {
            padding: .55rem 1.25rem .55rem 2.8rem;
            font-size: .85rem;
            color: rgba(255, 255, 255, .7);
            display: flex;
            align-items: center;
            justify-content: flex-start;
            gap: 8px;
        }

        .sidebar .nav-sub-link i {
            width: 16px;
            text-align: center;
            flex-shrink: 0;
        }

        .sidebar .nav-sub-link:hover,
        .sidebar .nav-sub-link.active {
            color: #fff;
            background: rgba(255, 255, 255, .08);
        }

        .sidebar .nav-section {
            padding: .6rem 1.25rem .2rem 2.8rem;
            font-size: .68rem;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: rgba(255, 255, 255, .45);
        }

        .sidebar .arrow-icon {
            font-size: .75rem;
            transition: transform 0.3s ease;
        }

        .sidebar [aria-expanded="true"] .arrow-icon {
            transform: rotate(90deg);
        }

        /* ===== Topbar & Profile Menu ===== */
        .topbar {
            background: #fff;
            border-bottom: 1px solid #e5e7eb;
            padding: .75rem 1rem;
            position: sticky;
            top: 0;
            z-index: 1020;
        }

        .btn-hamburger {
            border: 1px solid #e5e7eb;
            background: #fff;
            width: 38px;
            height: 38px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .profile-menu {
            position: relative;
        }

        .notif-bell { width:38px; height:38px; display:flex; align-items:center; justify-content:center; padding:0; }
        .notif-menu { width:330px; max-width:calc(100vw - 24px); }
        .notif-menu .notif-scroll { max-height:360px; overflow-y:auto; }

        .profile-menu .profile-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            padding-top: 10px;
            min-width: 190px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(4px);
            transition: opacity .15s ease, transform .15s ease, visibility .15s;
            z-index: 1050;
        }

        .profile-menu:hover .profile-dropdown,
        .profile-menu.show .profile-dropdown {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .profile-dropdown-inner {
            background: #fff;
            border: 1px solid #edf0f1;
            border-radius: 10px;
            box-shadow: 0 10px 28px rgba(15, 42, 41, .14);
            padding: .4rem 0;
        }

        .profile-dropdown-item {
            display: flex;
            align-items: center;
            gap: .6rem;
            padding: .5rem 1rem;
            font-size: .85rem;
            color: #1f2937;
            text-decoration: none;
        }

        .profile-dropdown-item:hover {
            background: var(--brand-light);
            color: var(--brand);
        }

        /* ===== Komponen umum yang dipakai di semua halaman konten ===== */
        .card-custom {
            background: #fff;
            border-radius: 12px;
            border: 1px solid #edf0f1;
            box-shadow: 0 2px 10px rgba(15, 42, 41, .04);
        }

        .btn-brand {
            background: var(--brand);
            color: #fff;
            border: none;
        }

        .btn-brand:hover {
            background: var(--brand-dark);
            color: #fff;
        }

        /* ===== KPI Cards (dipakai di dashboard) ===== */
        .kpi-card {
            background: #fff;
            border-radius: 14px;
            border: 1px solid #edf0f1;
            padding: 1rem 1.1rem;
            box-shadow: 0 2px 10px rgba(15, 42, 41, .04);
            height: 100%;
        }

        .kpi-value {
            font-size: 1.3rem;
            font-weight: 700;
            margin: .3rem 0 .1rem;
        }

        .kpi-label {
            color: var(--text-muted);
            font-size: .78rem;
        }
    </style>
</head>

<body>

    <!-- Hidden input CSRF token global, dipakai & di-refresh oleh semua request AJAX di semua halaman -->
    <input type="hidden" id="csrf_token_name" value="<?= $this->security->get_csrf_token_name(); ?>">
    <input type="hidden" id="csrf_token_hash" value="<?= $this->security->get_csrf_hash(); ?>">

    <!-- jQuery & Bootstrap dimuat di awal supaya "$" sudah siap dipakai oleh script di halaman manapun -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>

    <?php
    /**
     * ==========================================================================
     *  KONFIGURASI MENU BERBASIS ROLE
     * ==========================================================================
     * Setiap item menu punya daftar role yang boleh melihatnya di 'roles'.
     * Tambah/ubah menu cukup di array ini saja — tidak perlu edit HTML di bawah,
     * dan tidak perlu bikin file header terpisah per role.
     *
     * Sesuaikan nama role di 'roles' dengan nilai yang disimpan di session
     * (lihat MY_Controller::requireRole(), mis. 'super_admin', 'staff_purchasing').
     *
     * Ringkasan menu per role:
     *   sales        : Master Data > Customer (hanya customer yang ia input sendiri),
     *                  Penjualan Saya > Penjualan & Komisi (komisi/index)
     *   staff_gudang : Proses Pesanan, Konsinyasi, Purchase Order (lihat), Penerimaan Barang,
     *                  Surat Jalan, Stok Barang, Kartu Stok, Stok Opname, SPK Pesanan, SPK (material)
     */
    $menu_groups = [

        [
            'key'   => 'master',
            'label' => translate('menu_master'),
            'icon'  => 'bi-database-fill-gear',
            'roles' => ['super_admin', 'staff_purchasing', 'sales'], // purchasing: Supplier; sales: Customer (miliknya sendiri)
            'items' => [
                [
                    'key'   => 'user',
                    'label' => translate('menu_user'),
                    'icon'  => 'bi-people',
                    'url'   => 'user',
                    'roles' => ['super_admin'],
                ],
                [
                    'key'   => 'supplier',
                    'label' => translate('menu_supplier'),
                    'icon'  => 'bi-people',
                    'url'   => 'supplier',
                    'roles' => ['super_admin', 'staff_purchasing'],
                ],
                [
                    'key'   => 'customer',
                    'label' => translate('menu_customer'),
                    'icon'  => 'bi-people',
                    'url'   => 'customer',
                    'roles' => ['super_admin', 'sales','staff_purchasing'],
                ],
            ],
        ],

        [
            // HRD: data gaji karyawan & penggajian bulanan (sales + komisi). Lihat controllers/Penggajian.php
            'key'   => 'hrd',
            'label' => translate_or('pgj_menu_hrd', 'HRD'),
            'icon'  => 'bi bi-person-vcard',
            'roles' => ['super_admin', 'hrd', 'atasan', 'finance'],
            'items' => [
                [
                    'key'   => 'penggajian',
                    'label' => translate_or('pgj_penggajian', 'Penggajian'),
                    'icon'  => 'bi-cash-coin',
                    'url'   => 'penggajian',
                    'roles' => ['super_admin', 'hrd', 'atasan', 'finance'],
                ],
                [
                    'key'   => 'gaji_karyawan',
                    'label' => translate_or('pgj_data_karyawan', 'Data Karyawan & Gaji'),
                    'icon'  => 'bi-person-gear',
                    'url'   => 'penggajian/karyawan',
                    'roles' => ['super_admin', 'hrd'],
                ],
                [
                    'key'   => 'komisi_hrd',
                    'label' => translate_or('kms_komisi_sales', 'Komisi Sales'),
                    'icon'  => 'bi-wallet2',
                    'url'   => 'komisi/rekap',
                    'roles' => ['hrd'], // role lain sudah punya di grup Penjualan
                ],
            ],
        ],

        [
            // Khusus sales: lihat penjualan sendiri & komisi yang didapat. Lihat controllers/Komisi.php
            'key'   => 'penjualan_saya',
            'label' => translate_or('kms_menu_penjualan_saya', 'Penjualan Saya'),
            'icon'  => 'bi bi-graph-up-arrow',
            'roles' => ['sales'],
            'items' => [
                [
                    'key'   => 'komisi_saya',
                    'label' => translate_or('kms_menu_komisi_saya', 'Penjualan & Komisi'),
                    'icon'  => 'bi-wallet2',
                    'url'   => 'komisi',
                    'roles' => ['sales'],
                ],
            ],
        ],

        [
            'key'   => 'produk',
            'label' => translate('master_produk'),
            'icon'  => 'bi bi-clipboard-check-fill',
            'roles' => ['super_admin','staff_purchasing'], // hanya super_admin yang lihat grup Master Data
            'items' => [
                [
                    'key'   => 'kategori',
                    'label' => translate('kategori_barang'),
                    'icon'  => 'bi-list-check',
                    'url'   => 'kategori_barang',
                    'roles' => ['super_admin','staff_purchasing'],
                ],
                [
                    'key'   => 'barang',
                    'label' => translate('master_barang'),
                    'icon'  => 'bi-list-check',
                    'url'   => 'barang',
                    'roles' => ['super_admin','staff_purchasing'],
                ],
                [
                    'key'   => 'location',
                    'label' => translate('app_rak'),
                    'icon'  => 'bi bi-archive',
                    'url'   => 'locations',
                    'roles' => ['super_admin','staff_purchasing'],
                ],
            ],
        ],
        [
            'key'   => 'barang',
            'label' => translate('master_barang'),
            'icon'  => 'bi-list-check',
            'url'   => 'barang',
            'roles' => ['super_admin', 'staff_purchasing'],
        ],
        [
            'key'   => 'location',
            'label' => translate('app_rak'),
            'icon'  => 'bi bi-archive',
            'url'   => 'locations',
            'roles' => ['super_admin', 'staff_purchasing'],
        ],
    ],
],
        [
            'key'   => 'penjualan',
            'label' => translate('penjualan'),
            'icon'  => 'bi bi-cart3',
            'roles' => ['super_admin', 'atasan', 'finance', 'staff_purchasing', 'staff_gudang'], // yang boleh lihat grup ini
            'items' => [
                [
                    'key'   => 'penawaran',
                    'label' => translate('penawaran'),
                    'icon'  => 'bi-tags',
                    'url'   => 'penawaran',
                    'roles' => ['super_admin', 'atasan', 'staff_purchasing'],
                ],
                [
                    'key'   => 'sales_order',
                    'label' => translate('pesanan_penjualan'),
                    'icon'  => 'bi-box',
                    'url'   => 'sales_order',
                    'roles' => ['super_admin', 'atasan', 'finance', 'staff_purchasing'],
                ],
                [
                    // Rekap penjualan & komisi per sales + aturan komisi. Lihat controllers/Komisi.php
                    'key'   => 'komisi',
                    'label' => translate_or('kms_komisi_sales', 'Komisi Sales'),
                    'icon'  => 'bi-wallet2',
                    'url'   => 'komisi/rekap',
                    'roles' => ['super_admin', 'atasan', 'finance'],
                ],
                [
                    // SO berjalan: atur sumber item, buat PO / SPK / SJ
                    'key'   => 'pemenuhan',
                    'label' => translate('app_purchasing'),
                    'icon'  => 'bi-diagram-3',
                    'url'   => 'pemenuhan',
                    'roles' => ['super_admin', 'atasan', 'staff_purchasing', 'staff_gudang', 'finance'],
                ],
                [
                    // Barang titip jual di customer: lapor laku, tarik ke gudang, jatuh tempo. Lihat controllers/Konsinyasi.php
                    'key'   => 'konsinyasi',
                    'label' => translate('i18n_ksy_menu'),
                    'icon'  => 'bi-box-seam',
                    'url'   => 'konsinyasi',
                    'roles' => ['super_admin', 'atasan', 'finance', 'staff_purchasing', 'staff_gudang'],
                ],
            ],
        ],
        [
            'key'   => 'purchasing',
            'label' => translate('purchasing'),
            'icon'  => 'bi bi-basket2',
            'roles' => ['super_admin', 'atasan', 'finance', 'staff_purchasing', 'staff_gudang'],
            'items' => [
                [
                    'key'   => 'po',
                    'label' => translate('i18n_purchase_order'),
                    'icon'  => 'bi-cart',
                    'url'   => 'pemenuhan/po',
                    'roles' => ['super_admin', 'atasan', 'finance', 'staff_purchasing', 'staff_gudang'],
                ],
                [
                    'key'   => 'po_terima',
                    'label' => translate('penerimaan_barang'),
                    'icon'  => 'bi-box-arrow-in-down',
                    'url'   => 'pemenuhan/penerimaan',
                    'roles' => ['super_admin', 'staff_purchasing', 'staff_gudang'],
                ],
            ],
        ],
        [
            'key'   => 'pengiriman',
            'label' => translate('i18n_pengiriman'),
            'icon'  => 'bi bi-truck',
            'roles' => ['super_admin', 'atasan', 'staff_purchasing', 'staff_gudang'],
            'items' => [
                [
                    'key'   => 'pm_sj',
                    'label' => translate('i18n_surat_jalan'),
                    'icon'  => 'bi-box-seam',
                    'url'   => 'pemenuhan/sj_list',
                    'roles' => ['super_admin', 'atasan', 'staff_purchasing', 'staff_gudang'],
                ],
            ],
        ],
        [
            'key'   => 'keuangan',
            'label' => translate('i18n_keuangan_2'),
            'icon'  => 'bi bi-cash-coin',
            'roles' => ['super_admin', 'atasan', 'finance'],
            // 'section' = sub-judul kecil di dalam grup (Uang Masuk / Uang Keluar / Laporan)
            'items' => [
                // ---------- UANG MASUK ----------
                [
                    // Piutang = SO belum lunas (DP -> kirim -> pelunasan). Lihat controllers/Piutang.php
                    'section' => translate('i18n_menu_uang_masuk'),
                    'key'   => 'piutang',
                    'label' => translate('i18n_piutang_customer'),
                    'icon'  => 'bi-receipt',
                    'url'   => 'piutang',
                    'roles' => ['super_admin', 'atasan', 'finance'],
                ],
                [
                    'section' => translate('i18n_menu_uang_masuk'),
                    'key'   => 'piutang_terima',
                    'label' => translate('i18n_penerimaan_pembayaran'),
                    'icon'  => 'bi-wallet2',
                    'url'   => 'piutang/penerimaan',
                    'roles' => ['super_admin', 'atasan', 'finance'],
                ],
                [
                    // Uang masuk BUKAN dari penjualan: modal/investasi, pinjaman, bunga, jual aset. Lihat controllers/Kas_masuk.php
                    'section' => translate('i18n_menu_uang_masuk'),
                    'key'   => 'kas_masuk',
                    'label' => translate('i18n_km_menu'),
                    'icon'  => 'bi-piggy-bank',
                    'url'   => 'kas_masuk',
                    'roles' => ['super_admin', 'atasan', 'finance'],
                ],
                // ---------- UANG KELUAR ----------
                [
                    'section' => translate('i18n_menu_uang_keluar'),
                    'key'   => 'hutang',
                    'label' => translate('i18n_hutang_supplier'),
                    'icon'  => 'bi-cash-stack',
                    'url'   => 'pemenuhan/hutang',
                    'roles' => ['super_admin', 'atasan', 'finance'],
                ],
                [
                    // Pengeluaran kantor di luar PO (listrik, gaji, ATK, dll). Lihat controllers/Biaya.php
                    'section' => translate('i18n_menu_uang_keluar'),
                    'key'   => 'biaya',
                    'label' => translate('i18n_biaya_operasional'),
                    'icon'  => 'bi-wallet',
                    'url'   => 'biaya',
                    'roles' => ['super_admin', 'atasan', 'finance'],
                ],
                // ---------- LAPORAN ----------
                [
                    'section' => translate('i18n_menu_laporan'),
                    'key'   => 'biaya_rekap',
                    'label' => translate('i18n_rekap_biaya'),
                    'icon'  => 'bi-bar-chart',
                    'url'   => 'biaya/rekap',
                    'roles' => ['super_admin', 'atasan', 'finance'],
                ],
                [
                    // Semua uang masuk vs keluar per bulan + saldo. Lihat controllers/Arus_kas.php
                    'section' => translate('i18n_menu_laporan'),
                    'key'   => 'arus_kas',
                    'label' => translate('i18n_ak_judul'),
                    'icon'  => 'bi-graph-up-arrow',
                    'url'   => 'arus_kas',
                    'roles' => ['super_admin', 'atasan', 'finance'],
                ],
            ],
        ],
        [
            'key'   => 'inventory',
            'label' => translate('inventory'),
            'icon'  => 'bi bi-box-seam-fill',
            'roles' => ['super_admin', 'staff_purchasing','staff_gudang'], // yang boleh lihat grup ini
            'items' => [
               
                [
                    'key'   => 'stok_barang',
                    'label' => translate('sb'),
                    'icon'  => 'bi bi-clipboard-fill',
                    'url'   => 'stok',
                    'roles' => ['super_admin', 'staff_purchasing', 'staff_gudang'],
                ],
                [
                    'key'   => 'stok_riwayat',
                    'label' => translate('ks'),
                    'icon'  => 'bi bi-clipboard-fill',
                    'url'   => 'stok_riwayat',
                    'roles' => ['super_admin', 'staff_purchasing', 'staff_gudang'],
                ],
                [
                    'key'   => 'stok_opname',
                    'label' => translate('so'),
                    'icon'  => 'bi bi-clipboard-fill',
                    'url'   => 'stok_opname',
                    'roles' => ['super_admin', 'staff_purchasing', 'staff_gudang'],
                ],
            ],
        ],
        [
            'key'   => 'produksi',
            'label' => translate('produksi'),
            'icon'  => 'bi bi-box-seam-fill',
            'roles' => ['super_admin', 'atasan', 'staff_purchasing','staff_gudang'], // yang boleh lihat grup ini
            'items' => [
                [
                    'key'   => 'pm_spk',
                    'label' => translate('i18n_spk_pesanan'),
                    'icon'  => 'bi bi-hammer',
                    'url'   => 'pemenuhan/spk_list',
                    'roles' => ['super_admin', 'atasan', 'staff_purchasing', 'staff_gudang'],
                ],
                [
                    'key'   => 'spk',
                    'label' => translate('spk'),
                    'icon'  => 'bi bi-clipboard-fill',
                    'url'   => 'spk',
                    'roles' => ['super_admin', 'staff_purchasing', 'staff_gudang'],
                ],
              
            ],
        ],
    ];

    // Role user yang sedang login. Sesuaikan key session-nya jika berbeda di project ini.
    $current_role = $this->session->userdata('role');

    // $active_menu dikirim dari controller lewat $data['active_menu']
    $active_menu = isset($active_menu) ? $active_menu : '';

    /**
     * NOTIFIKASI per role (lonceng di topbar + badge di menu).
     * Tambah notifikasi role lain cukup di helpers/notif_helper.php.
     *   atasan / super_admin : Penawaran & PO menunggu persetujuan
     */
    // Logika notifikasi dipindah ke helpers/notif_helper.php supaya bisa dipakai juga di Dashboard.
    // Hasilnya di-cache per request, jadi header + dashboard tidak query dua kali.
    $CI =& get_instance();
    $CI->load->helper('notif');
    $_notif      = get_notifikasi($current_role);
    $notif_list  = $_notif['list'];   // tiap item: judul, sub, url, waktu
    $notif_badge = $_notif['badge'];  // key menu => jumlah
    $notif_count = $_notif['count'];  // jumlah per jenis (untuk ringkasan dropdown)

    function render_navigation($menu_id, $menu_groups, $current_role, $active_menu = '', $notif_badge = array())
    {
        // Cari lebih dulu grup mana yang MEMUAT active_menu, supaya grup itu
        // yang otomatis terbuka -- bukan selalu grup pertama.
        $active_group_key = null;
        foreach ($menu_groups as $group) {
            foreach ($group['items'] as $item) {
                if ($active_menu !== '' && $item['key'] === $active_menu) {
                    $active_group_key = $group['key'];
                    break 2;
                }
            }
        }

    ?>
        <ul class="nav flex-column mb-auto" id="<?= $menu_id; ?>">
            <?php foreach ($menu_groups as $group):
                // Lewati grup ini kalau role user tidak ada di daftar 'roles' grup
                if (!in_array($current_role, $group['roles'], true)) {
                    continue;
                }

                // Saring item di dalam grup sesuai role juga (jaga-jaga jika berbeda level)
                $visible_items = array_filter($group['items'], function ($item) use ($current_role) {
                    return in_array($current_role, $item['roles'], true);
                });
                if (empty($visible_items)) {
                    continue;
                }

                $group_dom_id = 'submenu_' . $group['key'] . '_' . $menu_id;

                // Grup hanya terbuka kalau memang grup ini yang memuat active_menu.
                // Kalau active_menu kosong atau tidak cocok dengan item manapun
                // (mis. halaman Dashboard yang bukan bagian dari grup manapun),
                // semua grup tetap tertutup -- tidak ada fallback ke grup pertama.
                $group_is_open = ($active_group_key !== null && $group['key'] === $active_group_key);
            ?>
                <li class="nav-item">
                    <a class="nav-link <?= $group_is_open ? '' : 'collapsed'; ?>" data-bs-toggle="collapse" href="#<?= $group_dom_id; ?>" role="button" aria-expanded="<?= $group_is_open ? 'true' : 'false'; ?>" aria-controls="<?= $group_dom_id; ?>">
                        <?php $group_badge = 0; foreach ($visible_items as $vi) { $group_badge += (int) ($notif_badge[$vi['key']] ?? 0); } ?>
                        <div><i class="bi <?= $group['icon']; ?> main-icon"></i> <?= $group['label']; ?>
                            <?php if ($group_badge > 0 && !$group_is_open): ?><span class="badge rounded-pill text-bg-danger ms-1"><?= $group_badge; ?></span><?php endif; ?>
                        </div>
                        <i class="bi bi-chevron-right arrow-icon"></i>
                    </a>
                    <div class="collapse <?= $group_is_open ? 'show' : ''; ?>" id="<?= $group_dom_id; ?>" data-bs-parent="#<?= $menu_id; ?>">
                        <ul class="sub-menu">
                            <?php $last_section = null; foreach ($visible_items as $item): ?>
                                <?php if (!empty($item['section']) && $item['section'] !== $last_section): $last_section = $item['section']; ?>
                                    <li class="nav-section"><?= $item['section']; ?></li>
                                <?php endif; ?>
                                <li>
                                    <a class="nav-sub-link <?= $active_menu === $item['key'] ? 'active' : ''; ?>" href="<?= site_url($item['url']); ?>">
                                        <i class="bi <?= $item['icon']; ?>"></i> <?= $item['label']; ?>
                                        <?php if (!empty($notif_badge[$item['key']])): ?><span class="badge rounded-pill text-bg-danger ms-1"><?= (int) $notif_badge[$item['key']]; ?></span><?php endif; ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php
    }
    ?>

    <!-- Mobile Offcanvas Sidebar -->
    <div class="offcanvas offcanvas-start sidebar text-bg-dark" tabindex="-1" id="mobileSidebar">
        <div class="d-flex justify-content-between align-items-center px-3 pt-3">
            <div class="brand mb-0 pb-0 border-0">
                <a href="<?= site_url('dashboard'); ?>">PT Oupai Pintu<br>Jendela Indonesia</a>
            </div>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
        </div>
        <hr class="text-white-50 mx-3">
        <?php render_navigation('menuMobile', $menu_groups, $current_role, $active_menu, $notif_badge); ?>
    </div>

    <div class="container-fluid">
        <div class="row">
            <!-- Desktop Sidebar -->
            <nav class="col-lg-2 sidebar d-none d-lg-flex flex-column p-0">
                <div class="brand">
                    <a href="<?= site_url('dashboard'); ?>">PT Oupai Pintu<br>Jendela Indonesia</a>
                </div>
                <?php render_navigation('menuDesktop', $menu_groups, $current_role, $active_menu, $notif_badge); ?>
                <div class="p-3 small text-white-50 border-top border-white border-opacity-25">
                    &copy; 2026 PT Oupai Pintu Jendela Indonesia
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-12 col-lg-10 px-0">
                <!-- Topbar -->
                <div class="topbar d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <button class="btn-hamburger d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar">
                            <i class="bi bi-list fs-4"></i>
                        </button>
                        <div>
                            <h5 class="mb-0"><?= isset($page_title) ? $page_title : translate('i18n_dashboard'); ?></h5>
                            <?php if (isset($page_subtitle)): ?>
                                <small class="text-muted d-none d-sm-block"><?= $page_subtitle; ?></small>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <?php
                        // Pilihan bahasa (id / en / zh) - teks diambil dari tabel interfaces
                        $lang_aktif = get_current_lang('id');
                        $lang_list  = array('id' => 'Indonesia', 'en' => 'English', 'zh' => '中文');
                        $lang_kode  = array('id' => 'ID', 'en' => 'EN', 'zh' => '中文');
                        if (!isset($lang_list[$lang_aktif])) { $lang_aktif = 'id'; }
                        ?>
                        <div class="dropdown">
                            <button class="btn btn-light btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="<?= translate('i18n_bahasa') ?>">
                                <i class="bi bi-translate me-1"></i><?= $lang_kode[$lang_aktif]; ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow">
                                <?php foreach ($lang_list as $kode => $nama_bahasa): ?>
                                    <li>
                                        <a class="dropdown-item d-flex justify-content-between gap-3 <?= $kode === $lang_aktif ? 'active' : ''; ?>" href="<?= site_url('language/switch_lang/' . $kode); ?>">
                                            <span><?= $nama_bahasa; ?></span><small class="<?= $kode === $lang_aktif ? '' : 'text-muted'; ?>"><?= strtoupper($kode); ?></small>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <?php if (in_array($current_role, array('atasan', 'super_admin'), true)): ?>
                            <div class="dropdown">
                                <button class="btn btn-light position-relative rounded-circle notif-bell" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="<?= translate('i18n_notifikasi') ?>">
                                    <i class="bi bi-bell<?= $notif_list ? '-fill text-warning' : ''; ?>"></i>
                                    <?php if ($notif_list): ?>
                                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-danger"><?= count($notif_list) > 99 ? '99+' : count($notif_list); ?></span>
                                    <?php endif; ?>
                                </button>
                                <div class="dropdown-menu dropdown-menu-end p-0 shadow notif-menu">
                                    <div class="px-3 py-2 border-bottom fw-semibold d-flex justify-content-between">
                                        <span><?= translate('i18n_perlu_persetujuan') ?></span>
                                        <span class="text-muted small"><?= (int) $notif_count['penawaran']; ?> <?= translate('i18n_penawaran_3') ?> <?= (int) $notif_count['po']; ?> <?= translate('i18n_po') ?></span>
                                    </div>
                                    <?php if (!$notif_list): ?>
                                        <div class="px-3 py-4 text-center text-muted small"><i class="bi bi-check2-circle d-block fs-4 mb-1"></i><?= translate('i18n_tidak_ada_penawaran_po_yang_menunggu') ?></div>
                                    <?php else: ?>
                                        <div class="notif-scroll">
                                            <?php foreach (array_slice($notif_list, 0, 10) as $n): ?>
                                                <a href="<?= $n['url']; ?>" class="dropdown-item d-flex gap-2 py-2 border-bottom text-wrap">
                                                    <i class="bi <?= $n['ikon']; ?> mt-1"></i>
                                                    <div class="lh-sm">
                                                        <div class="fw-semibold small"><?= html_escape($n['judul']); ?></div>
                                                        <div class="text-muted" style="font-size:.75rem"><?= html_escape($n['sub']); ?></div>
                                                        <div class="text-muted" style="font-size:.7rem"><?= html_escape($n['waktu']); ?></div>
                                                    </div>
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                        <div class="d-flex">
                                            <?php if ($notif_count['penawaran']): ?>
                                                <a href="<?= site_url('penawaran?status=pending'); ?>" class="dropdown-item text-center small py-2 text-primary"><?= translate('i18n_semua_penawaran') ?></a>
                                            <?php endif; ?>
                                            <?php if ($notif_count['po']): ?>
                                                <a href="<?= site_url('pemenuhan/po?status=draft'); ?>" class="dropdown-item text-center small py-2 text-primary"><?= translate('i18n_semua_po') ?></a>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        <div class="profile-menu" tabindex="0">
                            <div class="profile-trigger d-flex align-items-center gap-2" style="cursor: pointer;">
                                <!-- Foto Profil di Topbar -->
                                <?php
                                $session_foto = $this->session->userdata('foto');
                                $topbar_foto = (!empty($session_foto) && file_exists(FCPATH . 'uploads/profiles/' . $session_foto))
                                    ? base_url('uploads/profiles/' . $session_foto)
                                    : null;
                                ?>

                                <?php if ($topbar_foto): ?>
                                    <img src="<?= $topbar_foto; ?>" alt="<?= translate('i18n_profile') ?>" class="rounded-circle" style="width:34px; height:34px; object-fit:cover;">
                                <?php else: ?>
                                    <div class="rounded-circle bg-secondary bg-opacity-25 d-flex align-items-center justify-content-center" style="width:34px;height:34px;">
                                        <i class="bi bi-person-fill"></i>
                                    </div>
                                <?php endif; ?>

                                <div class="d-none d-md-block text-end lh-sm">
                                    <div class="fw-semibold" style="font-size:.85rem;"><?= $this->session->userdata('nama') ?: translate('i18n_user'); ?></div>
                                    <div class="text-muted" style="font-size:.72rem;"><?= $this->session->userdata('username'); ?></div>
                                </div>
                            </div>
                            <div class="profile-dropdown">
                                <div class="profile-dropdown-inner">
                                    <a href="<?= site_url('profile'); ?>" class="profile-dropdown-item"><i class="bi bi-person"></i> <?= translate('profile'); ?></a>
                                    <a href="<?= site_url('login/logout'); ?>" class="profile-dropdown-item text-danger"><i class="bi bi-box-arrow-right"></i> <?= translate('app_logout'); ?></a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ============ Konten halaman (view spesifik) dimulai di sini ============ -->
                <div class="p-3 p-lg-4">