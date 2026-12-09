<!-- ================= GRID DATA USER ================= -->
<?php if (!empty($error_role)): ?>
    <div class="alert alert-danger small"><i class="bi bi-exclamation-triangle me-1"></i><?= html_escape($error_role) ?></div>
<?php endif; ?>
<div class="card card-custom p-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold m-0"></h6>
        <!-- Trigger Modal Tambah User -->
        <button type="button" class="btn btn-sm btn-brand" data-bs-toggle="modal" data-bs-target="#modalTambahUser">
            <i class="bi bi-plus-lg"></i> <?= translate('add') ?>
        </button>
    </div>

    <!-- ================= SEARCH BOX ================= -->
    <div class="row mb-3">
        <div class="col-md-4">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                <input type="text" id="searchUser" class="form-control" placeholder=" <?= translate('search_user') ?>">
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th><?= translate('no') ?></th>
                    <th><?= translate('nama_lengkap') ?></th>
                    <th><?= translate('app_username') ?></th>
                    <th><?= translate('hak_akses') ?></th>
                    <th class="text-center"><?= translate('aksi') ?></th>
                </tr>
            </thead>
            <tbody id="userTableBody">
                <tr>
                    <td colspan="5" class="text-center text-muted"><?= translate('i18n_memuat_data') ?></td>
                </tr>
            </tbody>
        </table>
    </div>
    <!-- ================= INFO + PAGINATION ================= -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <small class="text-muted" id="customerInfo"></small>
        <nav aria-label="<?= translate('i18n_pagination_users') ?>">
            <ul class="pagination pagination-sm mb-0" id="userPagination"></ul>
        </nav>
    </div>
</div>

<!-- ================= MODAL TAMBAH USER ================= -->
<div class="modal fade" id="modalTambahUser" tabindex="-1" aria-labelledby="modalTambahUserLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background: var(--brand); color: #fff;">
                <h5 class="modal-title fs-6" id="modalTambahUserLabel"><i class="bi bi-person-plus"></i> <?= translate('add') . ' ' . translate('app_username') ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="<?= translate('i18n_close') ?>"></button>
            </div>
            <form id="formTambahUser" autocomplete="off">
                <div class="modal-body">
                    <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" class="csrf-field" value="<?= $this->security->get_csrf_hash(); ?>">
                    <div class="mb-3">
                        <label class="form-label small fw-bold"><?= translate('form_full_name') ?></label>
                        <input type="text" name="nama" class="form-control form-control-sm" placeholder="<?= translate('p_user_nama') ?>" autocomplete="off" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold"><?= translate('app_username') ?></label>
                        <input type="text" name="username" class="form-control form-control-sm" placeholder="<?= translate('p_user_username') ?>" autocomplete="new-password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold"><?= translate('app_password') ?></label>
                        <div class="input-group input-group-sm">
                            <input type="password" name="password" class="form-control form-control-sm" placeholder="<?= translate('p_user_pwd') ?>" autocomplete="new-password" required>
                            <button type="button" class="btn btn-outline-secondary btn-lihat-pwd" title="Tampilkan / sembunyikan password" tabindex="-1"><i class="bi bi-eye"></i></button>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold"><?= translate('hak_akses') ?></label>
                        <select name="role" class="form-select form-select-sm" required>
                            <option value="">-- <?= translate('label_choice') ?> --</option>
                            <option value="super_admin"><?= translate('i18n_super_admin_kelola_sistem_user') ?></option>
                            <option value="atasan"><?= translate('i18n_atasan_lihat_semua_approve') ?></option>
                            <option value="finance"><?= translate('i18n_finance') ?></option>
                            <option value="staff_purchasing"><?= translate('i18n_purchasing_admin_penawaran') ?></option>
                            <option value="staff_gudang"><?= translate('i18n_gudang') ?></option>
                            <option value="sales">Sales (input customer)</option>
                            <option value="hrd">HRD (penggajian karyawan)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal"><?= translate('btn_batal') ?></button>
                    <button type="submit" class="btn btn-sm btn-brand" id="btnSimpan"><?= translate('button_save') ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================= MODAL EDIT USER ================= -->
<div class="modal fade" id="modalEditUser" tabindex="-1" aria-labelledby="modalEditUserLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background: var(--brand); color: #fff;">
                <h5 class="modal-title fs-6" id="modalEditUserLabel"><i class="bi bi-pencil-square"></i> <?= translate('update') ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="<?= translate('i18n_close') ?>"></button>
            </div>
            <form id="formEditUser" autocomplete="off">
                <div class="modal-body">
                    <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" class="csrf-field" value="<?= $this->security->get_csrf_hash(); ?>">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="mb-3">
                        <label class="form-label small fw-bold"><?= translate('nama') ?></label>
                        <input type="text" name="nama" id="edit_nama" class="form-control form-control-sm" placeholder="<?= translate('p_user_nama') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold"><?= translate('username') ?></label>
                        <input type="text" name="username" id="edit_username" class="form-control form-control-sm" placeholder="<?= translate('p_user_username') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold"><?= translate('app_password') ?></label>
                        <div class="input-group input-group-sm">
                            <input type="password" name="password" id="edit_password" class="form-control form-control-sm" placeholder="<?= translate('placeholder') ?>" autocomplete="new-password">
                            <button type="button" class="btn btn-outline-secondary btn-lihat-pwd" title="Tampilkan / sembunyikan password" tabindex="-1"><i class="bi bi-eye"></i></button>
                        </div>
                        <small class="text-muted" style="font-size: 0.75rem;"><?= translate('text_muted') ?></small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold"><?= translate('hak_akses') ?></label>
                        <select name="role" id="edit_role" class="form-select form-select-sm" required>
                            <option value="">-- <?= translate('label_choice') ?> --</option>
                            <option value="super_admin"><?= translate('i18n_super_admin_kelola_sistem_user') ?></option>
                            <option value="atasan"><?= translate('i18n_atasan_lihat_semua_approve') ?></option>
                            <option value="finance"><?= translate('i18n_finance') ?></option>
                            <option value="staff_purchasing"><?= translate('i18n_purchasing_admin_penawaran') ?></option>
                            <option value="staff_gudang"><?= translate('i18n_gudang') ?></option>
                            <option value="sales">Sales (input customer)</option>
                            <option value="hrd">HRD (penggajian karyawan)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal"><?= translate('btn_batal') ?></button>
                    <button type="submit" class="btn btn-sm btn-brand" id="btnUpdate"><?= translate('update') ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================= JS Khusus Halaman User (bukan bagian layout) ================= -->
<script>
    $(document).ready(function() {
        // Tombol mata: tampilkan / sembunyikan password yang sedang diketik
        $(document).on('click', '.btn-lihat-pwd', function() {
            var $inp = $(this).closest('.input-group').find('input');
            var lihat = $inp.attr('type') === 'password';
            $inp.attr('type', lihat ? 'text' : 'password');
            $(this).find('i').toggleClass('bi-eye', !lihat).toggleClass('bi-eye-slash', lihat);
        });
        // Setiap modal ditutup, password kembali disembunyikan
        $('#modalTambahUser, #modalEditUser').on('hidden.bs.modal', function() {
            $(this).find('.btn-lihat-pwd').closest('.input-group').find('input').attr('type', 'password');
            $(this).find('.btn-lihat-pwd i').removeClass('bi-eye-slash').addClass('bi-eye');
        });

        var currentPage = 1;
        var currentSearch = '';
        var searchTimer = null;

        // Ambil url list_data sekali saja
        var listDataUrl = "<?= site_url('user/list_data'); ?>";

        function escapeHtml(str) {
            return $('<div>').text(str == null ? '' : str).html();
        }

        // Render baris tabel dari data JSON
        // Label hak akses. Role kosong = tidak tersimpan di database (user tidak bisa login)
        var namaRole = {
            super_admin: 'Super Admin',
            atasan: 'Atasan',
            finance: 'Finance',
            staff_purchasing: 'Purchasing',
            staff_gudang: 'Gudang',
            sales: 'Sales',
            hrd: 'HRD'
        };
        function labelRole(r) {
            if (!r) {
                return '<span class="badge text-bg-danger">Role kosong, tidak bisa login, edit ulang</span>';
            }
            return '<span class="badge text-bg-light border">' + escapeHtml(namaRole[r] || r) + '</span>';
        }

        function renderRows(rows, page, perPage) {
            var $tbody = $('#userTableBody');
            $tbody.empty();

            if (!rows || rows.length === 0) {
                var emptyMessage = "<?= translate('p_user'); ?>";
                $tbody.append('<tr><td colspan="5" class="text-center text-muted">' + emptyMessage + '</td></tr>');
                return;
            }

            var startNo = (page - 1) * perPage;
            rows.forEach(function(user, idx) {
                var no = startNo + idx + 1;
                var tr = '<tr>' +
                    '<td>' + no + '</td>' +
                    '<td class="fw-semibold">' + escapeHtml(user.nama) + '</td>' +
                    '<td>' + escapeHtml(user.username) + '</td>' +
                    '<td>' + labelRole(user.role) + '</td>' +
                    '<td class="text-center">' +
                    '<button class="btn btn-sm btn-outline-warning btn-edit" data-id="' + user.id + '" title="<?= tj('update') ?>"><i class="bi bi-pencil"></i></button> ' +
                    '<button class="btn btn-sm btn-outline-danger btn-delete" data-id="' + user.id + '" data-nama="' + escapeHtml(user.nama) + '" title="<?= tj('hapus') ?>"><i class="bi bi-trash"></i></button>' +
                    '</td>' +
                    '</tr>';
                $tbody.append(tr);
            });
        }

        // Render kontrol pagination
        function renderPagination(currentPage, totalPages) {
            var $pg = $('#userPagination');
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
                    search: search
                },
                dataType: 'JSON',
                success: function(response) {
                    if (response.status) {
                        renderRows(response.data, response.current_page, response.per_page);
                        renderPagination(response.current_page, response.total_pages);

                        var start = response.total === 0 ? 0 : ((response.current_page - 1) * response.per_page) + 1;
                        var end = Math.min(response.current_page * response.per_page, response.total);
                        $('#userInfo').text('<?= tj('i18n_menampilkan') ?> ' + start + '-' + end + ' <?= tj('i18n_dari_lc') ?> ' + response.total + ' <?= tj('i18n_data_lc') ?>');
                    } else {
                        $('#userTableBody').html('<tr><td colspan="5" class="text-center text-danger"><?= tj('i18n_gagal_memuat_data') ?></td></tr>');
                    }
                },
                error: function() {
                    $('#userTableBody').html('<tr><td colspan="5" class="text-center text-danger"><?= tj('i18n_terjadi_kesalahan_saat_memuat_data') ?></td></tr>');
                }
            });
        }

        // Muat data pertama kali (page 1, tanpa search)
        loadData(1, '');

        // Klik tombol pagination
        $(document).on('click', '#userPagination a.page-link', function(e) {
            e.preventDefault();
            var $li = $(this).closest('li');
            if ($li.hasClass('disabled') || $li.hasClass('active')) {
                return;
            }
            var page = parseInt($(this).data('page'), 10);
            loadData(page, currentSearch);
        });

        // Search dengan debounce (tunggu user berhenti ngetik 400ms), reset ke page 1
        $('#searchUser').on('keyup', function() {
            var keyword = $(this).val();
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function() {
                loadData(1, keyword);
            }, 400);
        });


        // Reset modal Tambah User setiap kali dibuka/ditutup
        $('#modalTambahUser').on('show.bs.modal hidden.bs.modal', function() {
            $('#formTambahUser')[0].reset();
            $('#formTambahUser input').val('');
            $('.csrf-field').val($('#csrf_token_hash').val());
        });

        // 1. AJAX TAMBAH USER
        $('#formTambahUser').on('submit', function(e) {
            e.preventDefault();
            $('#btnSimpan').prop('disabled', true).text('<?= tj('i18n_menyimpan') ?>');

            $.ajax({
                url: "<?= site_url('user/simpan'); ?>",
                type: "POST",
                data: $(this).serialize(),
                dataType: "JSON",
                success: function(response) {
                    refreshCsrf(response.csrf_hash);
                    if (response.status) {
                        alert(response.message);
                        $('#modalTambahUser').modal('hide');
                        location.reload();
                    } else {
                        alert(response.message);
                        $('#btnSimpan').prop('disabled', false).text('<?= tj('i18n_simpan_data') ?>');
                    }
                },
                error: function(xhr, status, error) {
                    alert('<?= tj('i18n_terjadi_kesalahan_saat_menyimpan_data_2') ?>');
                    console.error(error);
                    $('#btnSimpan').prop('disabled', false).text('<?= tj('i18n_simpan_data') ?>');
                }
            });
        });

        // 2. AJAX AMBIL DATA USER BY ID (AMBIL UNTUK EDIT)
        $(document).on('click', '.btn-edit', function() {
            var id = $(this).data('id');

            $.ajax({
                url: "<?= site_url('user/get_by_id/'); ?>" + id,
                type: "GET",
                dataType: "JSON",
                success: function(response) {
                    if (response.status) {
                        $('#edit_id').val(response.data.id);
                        $('#edit_nama').val(response.data.nama);
                        $('#edit_username').val(response.data.username);
                        // Isi password yang tersimpan (bisa dilihat dengan tombol mata). Kosong = belum tersimpan.
                        $('#edit_password').val(response.data.password_lama || '');
                        $('#edit_password').attr('placeholder', response.data.password_lama
                            ? ''
                            : 'Password lama belum tersimpan (user belum login lagi). Isi untuk mengganti.');
                        $('#edit_role').val(response.data.role);

                        $('#modalEditUser').modal('show');
                    } else {
                        alert(response.message);
                    }
                },
                error: function() {
                    alert('<?= tj('i18n_terjadi_kesalahan_saat_mengambil_data') ?>');
                }
            });
        });

        // 3. AJAX UPDATE USER
        $('#formEditUser').on('submit', function(e) {
            e.preventDefault();
            $('#btnUpdate').prop('disabled', true).text('<?= tj('i18n_memperbarui') ?>');

            $.ajax({
                url: "<?= site_url('user/update'); ?>",
                type: "POST",
                data: $(this).serialize(),
                dataType: "JSON",
                success: function(response) {
                    refreshCsrf(response.csrf_hash);
                    if (response.status) {
                        alert(response.message);
                        $('#modalEditUser').modal('hide');
                        location.reload();
                    } else {
                        alert(response.message);
                        $('#btnUpdate').prop('disabled', false).text('<?= tj('i18n_update_data') ?>');
                    }
                },
                error: function(xhr, status, error) {
                    alert('<?= tj('i18n_terjadi_kesalahan_saat_memperbarui_data_2') ?>');
                    console.error(error);
                    $('#btnUpdate').prop('disabled', false).text('<?= tj('i18n_update_data') ?>');
                }
            });
        });

        // 4. AJAX DELETE USER
        // 1. AJAX DELETE USER (Sudah diperbaiki dengan json_encode)
        $(document).on('click', '.btn-delete', function() {
            var id = $(this).data('id');
            var nama = $(this).data('nama');

            var prefixMsg = <?= json_encode(translate('ajax_delete_user')); ?>;
            var msgConfirm = prefixMsg + ' "' + nama + '"?';

            if (confirm(msgConfirm)) {
                $.ajax({
                    url: "<?= site_url('user/delete/'); ?>" + id,
                    type: "POST",
                    data: getCsrfData(),
                    dataType: "JSON",
                    success: function(response) {
                        refreshCsrf(response.csrf_hash);
                        if (response.status) {
                            alert(response.message);
                            location.reload();
                        } else {
                            alert(response.message);
                        }
                    },
                    error: function(xhr, status, error) {
                        var errorMsg = <?= json_encode(translate('error_delete_message')); ?>;
                        alert(errorMsg);
                        console.error(error);
                    }
                });
            }
        });
    });
</script>