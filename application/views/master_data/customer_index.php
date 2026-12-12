<?php
$is_sales    = !empty($is_sales);
$ada_pemilik = !empty($ada_pemilik);
$sales_list  = isset($sales_list) ? $sales_list : array();
$tampil_pemilik = !$is_sales && $ada_pemilik;   // kolom & pilihan "Diinput oleh" hanya untuk admin
$is_super = ($this->session->userdata('role') === 'super_admin');
$jml_kolom   = $tampil_pemilik ? 7 : 6;
// Pilihan pemilik (admin): kosong = saya sendiri
$opsi_pemilik = function ($kosong) use ($sales_list) {
    $h = '<option value="">' . html_escape($kosong) . '</option>';
    foreach ($sales_list as $u) {
        $h .= '<option value="' . (int) $u->id . '">' . html_escape($u->nama) . '</option>';
    }
    return $h;
};
?>
<!-- ================= GRID DATA CUSTOMER ================= -->
<div class="card card-custom p-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold m-0">
            <?php if ($is_sales): ?>
                <i class="bi bi-person-badge me-1"></i>Customer saya
                <div class="small text-muted fw-normal">Hanya customer yang Anda input sendiri yang tampil di sini.</div>
            <?php endif; ?>
        </h6>
        <div class="d-flex gap-2">
            <!-- Export Excel: ikut pencarian & filter pemilik yang sedang aktif -->
            <a href="<?= site_url('customer/export_excel') ?>" id="btnExportCustomer" class="btn btn-sm btn-outline-success">
                <i class="bi bi-file-earmark-excel"></i> <?= translate_or('exp_export_excel', 'Export Excel') ?>
            </a>
            <!-- Trigger Modal Tambah Customer -->
            <button type="button" class="btn btn-sm btn-brand" data-bs-toggle="modal" data-bs-target="#modalTambahCustomer">
                <i class="bi bi-plus-lg"></i> <?= translate('add') ?>
            </button>
        </div>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var btn = document.getElementById('btnExportCustomer');
        if (!btn) { return; }
        btn.addEventListener('click', function () {
            var q = new URLSearchParams();
            var s = document.getElementById('searchCustomer');
            var p = document.getElementById('filterPemilik');
            if (s && s.value.trim() !== '') { q.set('search', s.value.trim()); }
            if (p && p.value !== '') { q.set('pemilik', p.value); }
            btn.href = '<?= site_url('customer/export_excel') ?>' + (q.toString() ? '?' + q.toString() : '');
        });
    });
    </script>

    <!-- ================= SEARCH BOX ================= -->
    <div class="row mb-3">
        <div class="col-md-4">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                <input type="text" id="searchCustomer" class="form-control" placeholder="<?= translate('p_search_sup') ?>">
            </div>
        </div>
        <?php if ($tampil_pemilik): ?>
            <div class="col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-person-badge"></i></span>
                    <select id="filterPemilik" class="form-select">
                        <option value=""><?= translate_or('cus_semua_input', 'Semua (diinput oleh siapa pun)') ?></option>
                        <?php foreach ($sales_list as $u): ?>
                            <option value="<?= (int) $u->id ?>"><?= html_escape($u->nama) ?></option>
                        <?php endforeach; ?>
                        <option value="0"><?= translate_or('cus_belum_ada_pemilik', 'Belum ada pemilik') ?></option>
                    </select>
                </div>
            </div>
        <?php elseif (!$ada_pemilik): ?>
            <div class="col-md-8 small text-warning"><i class="bi bi-exclamation-triangle me-1"></i>Kolom pemilik customer belum dibuat: jalankan <b>customer_sales.sql</b>.</div>
        <?php endif; ?>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th><?= translate('no') ?></th>
                    <th><?= translate('nama') ?></th>
                    <th><?= translate('kontak') ?></th>
                    <th><?= translate('alamat') ?></th>
                    <th><?= translate_or('cus_tanggal', 'Tanggal') ?></th>
                    <?php if ($tampil_pemilik): ?><th><?= translate_or('cus_diinput_oleh', 'Diinput oleh') ?></th><?php endif; ?>
                    <th class="text-center"><?= translate('aksi') ?></th>
                </tr>
            </thead>
            <tbody id="customerTableBody">
                <tr>
                    <td colspan="<?= $jml_kolom ?>" class="text-center text-muted"><?= translate('i18n_memuat_data') ?></td>
                </tr>
            </tbody>
        </table>
    </div>
    <!-- ================= INFO + PAGINATION ================= -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <small class="text-muted" id="customerInfo"></small>
        <nav aria-label="<?= translate('i18n_pagination_customer') ?>">
            <ul class="pagination pagination-sm mb-0" id="customerPagination"></ul>
        </nav>
    </div>
</div>

<!-- ================= MODAL TAMBAH CUSTOMER ================= -->
<div class="modal fade" id="modalTambahCustomer" tabindex="-1" aria-labelledby="modalTambahCustomerLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background: var(--brand); color: #fff;">
                <h5 class="modal-title fs-6" id="modalTambahCustomerLabel"><i class="bi bi-person-plus"></i> <?= translate('add') . ' ' . translate('pelanggan') ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="<?= translate('i18n_close') ?>"></button>
            </div>
            <form id="formTambahCustomer" autocomplete="off">
                <div class="modal-body">
                    <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" class="csrf-field" value="<?= $this->security->get_csrf_hash(); ?>">
                    <div class="mb-3">
                        <label class="form-label small fw-bold"><?= translate('nama') ?></label>
                        <input type="text" name="nama" class="form-control form-control-sm" placeholder="<?= translate('p_cus_nama') ?>" autocomplete="off" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold"><?= translate('kontak') ?></label>
                        <input type="text" inputmode="numeric" pattern="[0-9]*" name="kontak" class="form-control form-control-sm input-numeric-only" placeholder="<?= translate('p_kontak') ?>" autocomplete="off" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold"><?= translate('alamat') ?></label>
                        <textarea name="alamat" class="form-control form-control-sm" rows="3" placeholder="<?= translate('p_alamat') ?>" autocomplete="off" required></textarea>
                    </div>
                    <?php if ($tampil_pemilik): ?>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Pemilik (sales)</label>
                            <select name="created_by" class="form-select form-select-sm"><?= $opsi_pemilik('- saya sendiri -') ?></select>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal"><?= translate('btn_batal') ?></button>
                    <button type="submit" class="btn btn-sm btn-brand" id="btnSimpan"><?= translate('button_save') ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================= MODAL EDIT CUSTOMER ================= -->
<div class="modal fade" id="modalEditCustomer" tabindex="-1" aria-labelledby="modalEditCustomerLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background: var(--brand); color: #fff;">
                <h5 class="modal-title fs-6" id="modalEditCustomerLabel"><i class="bi bi-pencil-square"></i> <?= translate('update') . ' ' . translate('pelanggan') ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="<?= translate('i18n_close') ?>"></button>
            </div>
            <form id="formEditCustomer" autocomplete="off">
                <div class="modal-body">
                    <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" class="csrf-field" value="<?= $this->security->get_csrf_hash(); ?>">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="mb-3">
                        <label class="form-label small fw-bold"><?= translate('nama') ?></label>
                        <input type="text" name="nama" id="edit_nama" class="form-control form-control-sm" placeholder="<?= translate('i18n_masukkan_nama_customer') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold"><?= translate('kontak') ?></label>
                        <input type="text" inputmode="numeric" pattern="[0-9]*" name="kontak" id="edit_kontak" class="form-control form-control-sm input-numeric-only" placeholder="<?= translate('p_kontak') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold"><?= translate('alamat') ?></label>
                        <textarea name="alamat" id="edit_alamat" class="form-control form-control-sm" rows="3" placeholder="<?= translate('i18n_masukkan_alamat') ?>" required></textarea>
                    </div>
                    <?php if ($tampil_pemilik): ?>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Pemilik (sales)</label>
                            <select name="created_by" id="edit_created_by" class="form-select form-select-sm"><?= $opsi_pemilik('- belum ada pemilik -') ?></select>
                            <div class="form-text">Pindahkan customer ke sales lain kalau perlu.</div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal"><?= translate('btn_batal') ?></button>
                    <button type="submit" class="btn btn-sm btn-brand" id="btnUpdate"><?= translate('button_save') ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================= MODAL PENGAJUAN HAPUS (super admin) ================= -->
<div class="modal fade" id="modalPengajuanHapus" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background: var(--brand); color: #fff;">
                <h5 class="modal-title fs-6"><i class="bi bi-trash"></i> <?= translate('hps_menu') ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2"><?= translate_or('hps_sales_mengajukan', 'Sales mengajukan penghapusan customer:') ?></p>
                <p class="fw-bold fs-5 mb-3" id="hapusNamaCustomer"></p>
                <input type="hidden" id="hapusReqId">
                <div class="mb-2">
                    <label class="form-label small fw-bold"><?= translate('hps_alasan_tolak') ?> <span class="text-muted fw-normal">(<?= translate('i18n_opsional_2') ?>, <?= translate_or('hps_diisi_kalau_ditolak', 'diisi kalau ditolak') ?>)</span></label>
                    <input type="text" id="hapusCatatan" class="form-control form-control-sm" maxlength="255">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal"><?= translate('btn_batal') ?></button>
                <button type="button" class="btn btn-sm btn-outline-danger" id="btnTolakHapus"><?= translate('hps_tolak') ?></button>
                <button type="button" class="btn btn-sm btn-success" id="btnSetujuHapus"><?= translate('hps_setuju') ?></button>
            </div>
        </div>
    </div>
</div>



<!-- ================= JS Khusus Halaman Customer (bukan bagian layout) ================= -->
<script>
    $(document).ready(function() {
        var currentPage = 1;
        var currentSearch = '';
        var jmlKolom = <?= (int) $jml_kolom ?>;
        var tampilPemilik = <?= $tampil_pemilik ? 'true' : 'false' ?>;
        var isSuper = <?= $is_super ? 'true' : 'false' ?>;
        var searchTimer = null;

        // Ambil url list_data sekali saja
        var listDataUrl = "<?= site_url('customer/list_data'); ?>";

        // Nama token & cookie CSRF dari konfigurasi CodeIgniter
        var csrfName = '<?= $this->security->get_csrf_token_name(); ?>';
        var csrfCookieName = '<?= $this->config->item('cookie_prefix') . $this->config->item('csrf_cookie_name'); ?>';

        function escapeHtml(str) {
            return $('<div>').text(str == null ? '' : str).html();
        }

        // ===== CSRF HELPER =====
        // Ambil token terbaru dari cookie CSRF (selalu diperbarui CI di setiap respons).
        // Jika cookie tidak terbaca (mis. cookie_httponly = TRUE), pakai nilai input hidden.
        function getCsrfToken() {
            var match = document.cookie.match(new RegExp('(?:^|; )' + csrfCookieName + '=([^;]*)'));
            return match ? decodeURIComponent(match[1]) : $('.csrf-field').first().val();
        }

        // Samakan semua input hidden CSRF dengan token terbaru
        function syncCsrf(hash) {
            var token = hash || getCsrfToken();
            if (token) {
                $('.csrf-field').val(token);
            }
            return token;
        }

        // Dipanggil di setiap respons (sukses maupun error) agar token tetap segar
        function handleCsrfFromResponse(response) {
            if (response && response.csrf_hash) {
                if (typeof refreshCsrf === 'function') {
                    refreshCsrf(response.csrf_hash);
                }
                syncCsrf(response.csrf_hash);
            } else {
                syncCsrf();
            }
        }

        // Penanganan error AJAX yang seragam. Return true jika sudah ditangani (403).
        function handleAjaxError(xhr, defaultMessage) {
            var res = xhr.responseJSON || {};
            handleCsrfFromResponse(res);

            if (xhr.status === 403) {
                alert('<?= tj('i18n_token_keamanan_kedaluwarsa_halaman_akan') ?>');
                location.reload();
                return true;
            }

            alert(res.message || (defaultMessage + ' <?= tj('i18n_status') ?> ' + xhr.status + ')'));
            return false;
        }

        // Format tanggal dari database (created_at) -> contoh: 09 Des 2026
        function formatTanggal(s) {
            if (!s) { return '-'; }
            var d = new Date(String(s).replace(' ', 'T'));
            if (isNaN(d)) { return escapeHtml(s); }
            return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
        }

        // Render baris tabel dari data JSON
        function renderRows(rows, page, perPage) {
            var $tbody = $('#customerTableBody');
            $tbody.empty();

            if (!rows || rows.length === 0) {
                var emptyMessage = "<?= translate('p_customer'); ?>";
                $tbody.append('<tr><td colspan="' + jmlKolom + '" class="text-center text-muted">' + emptyMessage + '</td></tr>');
                return;
            }

            var startNo = (page - 1) * perPage;
            rows.forEach(function(cus, idx) {
                var no = startNo + idx + 1;
                var tr = '<tr>' +
                    '<td>' + no + '</td>' +
                    '<td class="fw-semibold">' + escapeHtml(cus.nama) + '</td>' +
                    '<td>' + escapeHtml(cus.kontak) + '</td>' +
                    '<td>' + escapeHtml(cus.alamat) + '</td>' +
                    '<td>' + formatTanggal(cus.created_at) + '</td>' +
                    (tampilPemilik ? '<td>' + (cus.nama_pemilik ? escapeHtml(cus.nama_pemilik) : '<span class="text-muted">-</span>') + '</td>' : '') +
                    '<td class="text-center">' +
                    '<button class="btn btn-sm btn-outline-warning btn-edit" data-id="' + cus.id + '" title="<?= tj('update') ?>"><i class="bi bi-pencil"></i></button> ' +
                    '<button class="btn btn-sm btn-outline-danger btn-delete" data-id="' + cus.id + '" data-nama="' + escapeHtml(cus.nama) + '" title="<?= tj('hapus') ?>"><i class="bi bi-trash"></i></button>' +
                    (isSuper && cus.id_pengajuan_hapus
                        ? ' <button class="btn btn-sm btn-outline-primary btn-lihat-hapus" data-req="' + cus.id_pengajuan_hapus + '" data-nama="' + escapeHtml(cus.nama) + '" title="<?= tj('hps_lihat') ?>"><i class="bi bi-eye"></i></button>'
                        : '') +
                    
                    '</td>' +
                    '</tr>';
                $tbody.append(tr);
            });
        }

        // Render kontrol pagination
        function renderPagination(currentPage, totalPages) {
            var $pg = $('#customerPagination');
            $pg.empty();

            if (totalPages <= 1) {
                return;
            }

            function pageItem(label, page, disabled, active) {
                return '<li class="page-item' + (disabled ? ' disabled' : '') + (active ? ' active' : '') + '">' +
                    '<a class="page-link" href="#" data-page="' + page + '">' + label + '</a></li>';
            }

            $pg.append(pageItem('&laquo;', currentPage - 1, currentPage <= 1, false));

            for (var i = 1; i <= totalPages; i++) {
                $pg.append(pageItem(i, i, false, i === currentPage));
            }

            $pg.append(pageItem('&raquo;', currentPage + 1, currentPage >= totalPages, false));
        }

        // Ambil data dari server (search + pagination)
        function loadData(page, search) {
            currentPage = page;
            currentSearch = search;

            $.ajax({
                url: listDataUrl,
                type: 'GET',
                data: {
                    page: page,
                    search: search,
                    pemilik: $('#filterPemilik').length ? $('#filterPemilik').val() : ''
                },
                dataType: 'JSON',
                success: function(response) {
                    if (response.status) {
                        renderRows(response.data, response.current_page, response.per_page);
                        renderPagination(response.current_page, response.total_pages);

                        var start = response.total === 0 ? 0 : ((response.current_page - 1) * response.per_page) + 1;
                        var end = Math.min(response.current_page * response.per_page, response.total);
                        $('#customerInfo').text('<?= tj('i18n_menampilkan') ?> ' + start + '-' + end + ' <?= tj('i18n_dari_lc') ?> ' + response.total + ' <?= tj('i18n_data_lc') ?>');
                    } else {
                        $('#customerTableBody').html('<tr><td colspan="' + jmlKolom + '" class="text-center text-danger">' + escapeHtml(response.message || '<?= tj('i18n_gagal_memuat_data') ?>') + '</td></tr>');
                    }
                },
                error: function() {
                    $('#customerTableBody').html('<tr><td colspan="' + jmlKolom + '" class="text-center text-danger"><?= tj('i18n_terjadi_kesalahan_saat_memuat_data') ?></td></tr>');
                }
            });
        }

        // Muat data pertama kali (page 1, tanpa search)
        loadData(1, '');

        // Filter pemilik (admin)
        $('#filterPemilik').on('change', function() {
            loadData(1, currentSearch);
        });

        // Klik tombol pagination
        $(document).on('click', '#customerPagination a.page-link', function(e) {
            e.preventDefault();
            var $li = $(this).closest('li');
            if ($li.hasClass('disabled') || $li.hasClass('active')) {
                return;
            }
            var page = parseInt($(this).data('page'), 10);
            loadData(page, currentSearch);
        });

        // Search dengan debounce (tunggu user berhenti ngetik 400ms), reset ke page 1
        $('#searchCustomer').on('keyup', function() {
            var keyword = $(this).val();
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function() {
                loadData(1, keyword);
            }, 400);
        });

        // Reset modal Tambah Customer setiap kali dibuka/ditutup
        // (jangan ikut mengosongkan field CSRF, hanya field input data)
        $('#modalTambahCustomer').on('show.bs.modal hidden.bs.modal', function() {
            $('#formTambahCustomer')[0].reset();
            $('#formTambahCustomer input:not(.csrf-field), #formTambahCustomer textarea, #formTambahCustomer select').val('');
        });

        // Hanya izinkan angka pada semua field kontak (tambah & edit)
        $(document).on('input', '.input-numeric-only', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });

        // 1. AJAX TAMBAH CUSTOMER
        $('#formTambahCustomer').on('submit', function(e) {
            e.preventDefault();
            syncCsrf(); // pastikan token yang dikirim adalah yang terbaru
            $('#btnSimpan').prop('disabled', true).text('<?= tj('i18n_menyimpan') ?>');

            $.ajax({
                url: "<?= site_url('customer/simpan'); ?>",
                type: "POST",
                data: $(this).serialize(),
                dataType: "JSON",
                success: function(response) {
                    handleCsrfFromResponse(response);
                    if (response.status) {
                        alert(response.message);
                        $('#modalTambahCustomer').modal('hide');
                        location.reload();
                    } else {
                        alert(response.message);
                        $('#btnSimpan').prop('disabled', false).text('<?= tj('i18n_simpan_data') ?>');
                    }
                },
                error: function(xhr, status, error) {
                    console.error(error);
                    if (!handleAjaxError(xhr, '<?= tj('i18n_terjadi_kesalahan_saat_menyimpan_data') ?>')) {
                        $('#btnSimpan').prop('disabled', false).text('<?= tj('i18n_simpan_data') ?>');
                    }
                }
            });
        });

        // 2. AJAX AMBIL DATA CUSTOMER BY ID (UNTUK EDIT)
        $(document).on('click', '.btn-edit', function() {
            var id = $(this).data('id');

            $.ajax({
                url: "<?= site_url('customer/get_by_id/'); ?>" + id,
                type: "GET",
                dataType: "JSON",
                success: function(response) {
                    if (response.status) {
                        $('#edit_id').val(response.data.id);
                        $('#edit_nama').val(response.data.nama);
                        $('#edit_kontak').val(response.data.kontak);
                        $('#edit_alamat').val(response.data.alamat);
                        var pemilik = response.data.created_by ? String(response.data.created_by) : '';
                        var $selPemilik = $('#edit_created_by');
                        // pemilik bukan sales (mis. admin) -> tambahkan sebagai pilihan supaya tidak terhapus saat simpan
                        if (pemilik && $selPemilik.length && !$selPemilik.find('option[value="' + pemilik + '"]').length) {
                            $selPemilik.append($('<option>').val(pemilik).text(response.data.nama_pemilik || ('User #' + pemilik)));
                        }
                        $selPemilik.val(pemilik);

                        $('#modalEditCustomer').modal('show');
                    } else {
                        alert(response.message);
                    }
                },
                error: function() {
                    alert('<?= tj('i18n_terjadi_kesalahan_saat_mengambil_data') ?>');
                }
            });
        });

        // 3. AJAX UPDATE CUSTOMER
        $('#formEditCustomer').on('submit', function(e) {
            e.preventDefault();
            syncCsrf(); // pastikan token yang dikirim adalah yang terbaru
            $('#btnUpdate').prop('disabled', true).text('<?= tj('i18n_memperbarui') ?>');

            $.ajax({
                url: "<?= site_url('customer/update'); ?>",
                type: "POST",
                data: $(this).serialize(),
                dataType: "JSON",
                success: function(response) {
                    handleCsrfFromResponse(response);
                    if (response.status) {
                        alert(response.message);
                        $('#modalEditCustomer').modal('hide');
                        location.reload();
                    } else {
                        alert(response.message);
                        $('#btnUpdate').prop('disabled', false).text('<?= tj('i18n_update_data') ?>');
                    }
                },
                error: function(xhr, status, error) {
                    console.error(error);
                    if (!handleAjaxError(xhr, '<?= tj('i18n_terjadi_kesalahan_saat_memperbarui_data') ?>')) {
                        $('#btnUpdate').prop('disabled', false).text('<?= tj('i18n_update_data') ?>');
                    }
                }
            });
        });

        // 4. AJAX DELETE CUSTOMER
        $(document).on('click', '.btn-delete', function() {
            var id = $(this).data('id');
            var nama = $(this).data('nama');

            var confirmText = "<?= translate('p_delete_sup'); ?> \"" + nama + "\"?";
            if (!confirm(confirmText)) {
                return;
            }

            // Token CSRF terbaru (dari cookie), bukan dari input hidden yang bisa basi
            var postData = {};
            postData[csrfName] = getCsrfToken();

            $.ajax({
                url: "<?= site_url('customer/delete/'); ?>" + id,
                type: "POST",
                data: postData,
                dataType: "JSON",
                success: function(response) {
                    handleCsrfFromResponse(response);

                    alert(response.message);
                    if (response.status) {
                        location.reload();
                    }
                },
                error: function(xhr, status, error) {
                    console.error(error);
                    handleAjaxError(xhr, '<?= tj('i18n_terjadi_kesalahan_saat_menghapus_data') ?>');
                }
            });
        });
        // 5. SUPER ADMIN: buka rincian pengajuan hapus
        $(document).on('click', '.btn-lihat-hapus', function() {
            $('#hapusReqId').val($(this).data('req'));
            $('#hapusNamaCustomer').text($(this).data('nama'));
            $('#hapusCatatan').val('');
            $('#modalPengajuanHapus').modal('show');
        });

        // Kirim keputusan (setujui_hapus / tolak_hapus)
        function kirimKeputusan(aksi) {
            var reqId = $('#hapusReqId').val();
            var postData = {};
            postData[csrfName] = getCsrfToken();
            if (aksi === 'tolak_hapus') {
                postData.catatan = $('#hapusCatatan').val();
            }

            $('#btnSetujuHapus, #btnTolakHapus').prop('disabled', true);
            $.ajax({
                url: "<?= site_url('customer/'); ?>" + aksi + '/' + reqId,
                type: 'POST',
                data: postData,
                dataType: 'JSON',
                success: function(response) {
                    handleCsrfFromResponse(response);
                    alert(response.message);
                    location.reload();
                },
                error: function(xhr) {
                    $('#btnSetujuHapus, #btnTolakHapus').prop('disabled', false);
                    handleAjaxError(xhr, '<?= tj('i18n_terjadi_kesalahan_saat_menyimpan_data') ?>');
                }
            });
        }

        $('#btnSetujuHapus').on('click', function() {
            if (confirm('<?= tj('hps_yakin_setuju') ?>')) {
                kirimKeputusan('setujui_hapus');
            }
        });
        $('#btnTolakHapus').on('click', function() {
            kirimKeputusan('tolak_hapus');
        });
    });
</script>