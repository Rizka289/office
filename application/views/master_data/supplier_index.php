<!-- ================= GRID DATA SUPPLIER ================= -->
<div class="card card-custom p-3">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h6 class="fw-bold m-0"></h6>
        <!-- Trigger Modal Tambah Supplier -->
        <div class="d-flex gap-2">
            <!-- Export Excel: ikut pencarian yang sedang aktif -->
            <a href="<?= site_url('supplier/export_excel') ?>" id="btnExportSupplier" class="btn btn-sm btn-outline-success">
                <i class="bi bi-file-earmark-excel"></i> <?= translate_or('exp_export_excel', 'Export Excel') ?>
            </a>
            <button type="button" class="btn btn-sm btn-brand" data-bs-toggle="modal" data-bs-target="#modalTambahSup">
                <i class="bi bi-plus-lg"></i> <?= translate('add') ?>
            </button>
        </div>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var btn = document.getElementById('btnExportSupplier');
        if (!btn) { return; }
        btn.addEventListener('click', function () {
            var s = document.getElementById('searchSupplier');
            var v = s ? s.value.trim() : '';
            btn.href = '<?= site_url('supplier/export_excel') ?>' + (v !== '' ? '?search=' + encodeURIComponent(v) : '');
        });
    });
    </script>

    <!-- ================= SEARCH BOX ================= -->
    <div class="row mb-3">
        <div class="col-md-4">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                <input type="text" id="searchSupplier" class="form-control" placeholder="<?= translate('p_search_sup') ?>">
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th style="width:60px;"><?= translate('no') ?></th>
                    <th><?= translate('nama') ?></th>
                    <th><?= translate('kontak') ?></th>
                    <th><?= translate('alamat') ?></th>
                    <th><?= translate('deskripsi') ?></th>
                    <th class="text-center" style="width:120px;"><?= translate('aksi') ?></th>
                </tr>
            </thead>
            <tbody id="supplierTableBody">
                <tr>
                    <td colspan="6" class="text-center text-muted"><?= translate('i18n_memuat_data') ?></td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- ================= INFO + PAGINATION ================= -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <small class="text-muted" id="supplierInfo"></small>
        <nav aria-label="<?= translate('i18n_pagination_supplier') ?>">
            <ul class="pagination pagination-sm mb-0" id="supplierPagination"></ul>
        </nav>
    </div>
</div>

<!-- ================= MODAL TAMBAH SUPPLIER ================= -->
<div class="modal fade" id="modalTambahSup" tabindex="-1" aria-labelledby="modalTambahSupLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background: var(--brand); color: #fff;">
                <h5 class="modal-title fs-6" id="modalTambahSupLabel"><i class="bi bi-person-plus"></i> <?= translate('add') . ' ' . translate('list_pemasok') ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="<?= translate('i18n_close') ?>"></button>
            </div>
            <form id="formTambahSup" autocomplete="off">
                <div class="modal-body">
                    <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" class="csrf-field" value="<?= $this->security->get_csrf_hash(); ?>">
                    <div class="mb-3">
                        <label class="form-label small fw-bold"><?= translate('nama') ?></label>
                        <input type="text" name="nama" class="form-control form-control-sm" placeholder="<?= translate('p_nama_sup') ?>" autocomplete="off" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold"><?= translate('kontak') ?></label>
                        <input type="text" inputmode="numeric" pattern="[0-9]*" name="kontak" class="form-control form-control-sm input-numeric-only" placeholder="<?= translate('p_kontak') ?>" autocomplete="off" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold"><?= translate('deskripsi') ?></label>
                        <textarea name="deskripsi" class="form-control form-control-sm" rows="3" placeholder="<?= translate('p_deskripsi') ?>" autocomplete="off" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold"><?= translate('alamat') ?></label>
                        <textarea name="alamat" class="form-control form-control-sm" rows="3" placeholder="<?= translate('p_alamat') ?>" autocomplete="off" required></textarea>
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

<!-- ================= MODAL EDIT SUPPLIER ================= -->
<div class="modal fade" id="modalEditSup" tabindex="-1" aria-labelledby="modalEditSupLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background: var(--brand); color: #fff;">
                <h5 class="modal-title fs-6" id="modalEditSupLabel"><i class="bi bi-pencil-square"></i> <?= translate('update') ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="<?= translate('i18n_close') ?>"></button>
            </div>
            <form id="formEditSup" autocomplete="off">
                <div class="modal-body">
                    <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" class="csrf-field" value="<?= $this->security->get_csrf_hash(); ?>">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="mb-3">
                        <label class="form-label small fw-bold"><?= translate('nama') ?></label>
                        <input type="text" name="nama" id="edit_nama" class="form-control form-control-sm" placeholder="<?= translate('p_nama_sup') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold"><?= translate('kontak') ?></label>
                        <input type="text" inputmode="numeric" pattern="[0-9]*" name="kontak" id="edit_kontak" class="form-control form-control-sm input-numeric-only" placeholder="<?= translate('p_kontak') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold"><?= translate('deskripsi') ?></label>
                        <textarea name="deskripsi" id="edit_deskripsi" class="form-control form-control-sm" rows="3" placeholder="<?= translate('p_deskripsi') ?>" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold"><?= translate('alamat') ?></label>
                        <textarea name="alamat" id="edit_alamat" class="form-control form-control-sm" rows="3" placeholder="<?= translate('p_alamat') ?>" required></textarea>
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

<!-- ================= JS Khusus Halaman Supplier (bukan bagian layout) ================= -->
<script>
    $(document).ready(function() {

        var currentPage = 1;
        // teks asli tombol (dikembalikan setelah proses simpan / update)
        var txtSimpan = $('#btnSimpan').text();
        var txtUpdate = $('#btnUpdate').text();
        var currentSearch = '';
        var searchTimer = null;

        // Ambil url list_data sekali saja
        var listDataUrl = "<?= site_url('supplier/list_data'); ?>";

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

        // Penanganan error AJAX yang seragam. Return true jika sudah ditangani (403 -> reload).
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

        // Render baris tabel dari data JSON
        function renderRows(rows, page, perPage) {
            var $tbody = $('#supplierTableBody');
            $tbody.empty();

            if (!rows || rows.length === 0) {
                var emptyMessage = "<?= translate('p_supplier'); ?>";
                $tbody.append('<tr><td colspan="6" class="text-center text-muted">' + emptyMessage + '</td></tr>');
                return;
            }

            var startNo = (page - 1) * perPage;
            rows.forEach(function(sup, idx) {
                var no = startNo + idx + 1;
                var tr = '<tr>' +
                    '<td>' + no + '</td>' +
                    '<td class="fw-semibold">' + escapeHtml(sup.nama) + '</td>' +
                    '<td>' + escapeHtml(sup.kontak) + '</td>' +
                    '<td style="white-space:pre-line">' + escapeHtml(sup.alamat) + '</td>' +
                    '<td style="white-space:pre-line">' + escapeHtml(sup.deskripsi) + '</td>' +
                    '<td class="text-center">' +
                    '<button class="btn btn-sm btn-outline-warning btn-edit" data-id="' + sup.id + '" title="<?= tj('update') ?>"><i class="bi bi-pencil"></i></button> ' +
                    '<button class="btn btn-sm btn-outline-danger btn-delete" data-id="' + sup.id + '" data-nama="' + escapeHtml(sup.nama) + '" title="<?= tj('hapus') ?>"><i class="bi bi-trash"></i></button>' +
                    '</td>' +
                    '</tr>';
                $tbody.append(tr);
            });
        }

        // Render kontrol pagination
        function renderPagination(currentPage, totalPages) {
            var $pg = $('#supplierPagination');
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
                        $('#supplierInfo').text('<?= tj('i18n_menampilkan') ?> ' + start + '-' + end + ' <?= tj('i18n_dari_lc') ?> ' + response.total + ' <?= tj('i18n_data_lc') ?>');
                    } else {
                        $('#supplierTableBody').html('<tr><td colspan="6" class="text-center text-danger"><?= tj('i18n_gagal_memuat_data') ?></td></tr>');
                    }
                },
                error: function() {
                    $('#supplierTableBody').html('<tr><td colspan="6" class="text-center text-danger"><?= tj('i18n_terjadi_kesalahan_saat_memuat_data') ?></td></tr>');
                }
            });
        }

        // Muat data pertama kali (page 1, tanpa search)
        loadData(1, '');

        // Klik tombol pagination
        $(document).on('click', '#supplierPagination a.page-link', function(e) {
            e.preventDefault();
            var $li = $(this).closest('li');
            if ($li.hasClass('disabled') || $li.hasClass('active')) {
                return;
            }
            var page = parseInt($(this).data('page'), 10);
            loadData(page, currentSearch);
        });

        // Search dengan debounce (tunggu user berhenti ngetik 400ms), reset ke page 1
        $('#searchSupplier').on('keyup', function() {
            var keyword = $(this).val();
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function() {
                loadData(1, keyword);
            }, 400);
        });

        // Reset modal Tambah Supplier setiap kali dibuka/ditutup
        // (jangan ikut mengosongkan field CSRF, hanya field input data)
        $('#modalTambahSup').on('show.bs.modal hidden.bs.modal', function() {
            $('#formTambahSup')[0].reset();
            $('#formTambahSup input:not(.csrf-field), #formTambahSup textarea').val('');
        });

        // Hanya izinkan angka pada semua field kontak (tambah & edit)
        $(document).on('input', '.input-numeric-only', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });

        // 1. AJAX TAMBAH SUPPLIER
        $('#formTambahSup').on('submit', function(e) {
            e.preventDefault();
            syncCsrf(); // pastikan token yang dikirim adalah yang terbaru
            $('#btnSimpan').prop('disabled', true).text('<?= tj('i18n_menyimpan') ?>');

            $.ajax({
                url: "<?= site_url('supplier/simpan'); ?>",
                type: "POST",
                data: $(this).serialize(),
                dataType: "JSON",
                success: function(response) {
                    handleCsrfFromResponse(response);
                    if (response.status) {
                        alert(response.message);
                        $('#modalTambahSup').modal('hide');
                        loadData(1, currentSearch); // kembali ke halaman 1 supaya data baru terlihat
                    } else {
                        alert(response.message);
                    }
                    $('#btnSimpan').prop('disabled', false).text(txtSimpan);
                },
                error: function(xhr, status, error) {
                    console.error(error);
                    if (!handleAjaxError(xhr, '<?= tj('i18n_terjadi_kesalahan_saat_menyimpan_data') ?>')) {
                        $('#btnSimpan').prop('disabled', false).text(txtSimpan);
                    }
                }
            });
        });

        // 2. AJAX AMBIL DATA SUPPLIER BY ID (UNTUK EDIT)
        $(document).on('click', '.btn-edit', function() {
            var id = $(this).data('id');

            $.ajax({
                url: "<?= site_url('supplier/get_by_id/'); ?>" + id,
                type: "GET",
                dataType: "JSON",
                success: function(response) {
                    if (response.status) {
                        $('#edit_id').val(response.data.id);
                        $('#edit_nama').val(response.data.nama);
                        $('#edit_kontak').val(response.data.kontak);
                        $('#edit_deskripsi').val(response.data.deskripsi);
                        $('#edit_alamat').val(response.data.alamat);

                        $('#modalEditSup').modal('show');
                    } else {
                        alert(response.message);
                    }
                },
                error: function() {
                    alert('<?= tj('i18n_terjadi_kesalahan_saat_mengambil_data') ?>');
                }
            });
        });

        // 3. AJAX UPDATE SUPPLIER
        $('#formEditSup').on('submit', function(e) {
            e.preventDefault();
            syncCsrf(); // pastikan token yang dikirim adalah yang terbaru
            $('#btnUpdate').prop('disabled', true).text('<?= tj('i18n_memperbarui') ?>');

            $.ajax({
                url: "<?= site_url('supplier/update'); ?>",
                type: "POST",
                data: $(this).serialize(),
                dataType: "JSON",
                success: function(response) {
                    handleCsrfFromResponse(response);
                    if (response.status) {
                        alert(response.message);
                        $('#modalEditSup').modal('hide');
                        loadData(currentPage, currentSearch); // tetap di halaman yang sama
                    } else {
                        alert(response.message);
                    }
                    $('#btnUpdate').prop('disabled', false).text(txtUpdate);
                },
                error: function(xhr, status, error) {
                    console.error(error);
                    if (!handleAjaxError(xhr, '<?= tj('i18n_terjadi_kesalahan_saat_memperbarui_data') ?>')) {
                        $('#btnUpdate').prop('disabled', false).text(txtUpdate);
                    }
                }
            });
        });

        // 4. AJAX DELETE SUPPLIER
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
                url: "<?= site_url('supplier/delete/'); ?>" + id,
                type: "POST",
                data: postData,
                dataType: "JSON",
                success: function(response) {
                    handleCsrfFromResponse(response);
                    alert(response.message);

                    if (response.status) {
                        // Jika ini item terakhir di halaman & bukan halaman 1, mundur 1 halaman
                        var rowsLeft = $('#supplierTableBody tr').length - 1;
                        var targetPage = (rowsLeft <= 0 && currentPage > 1) ? currentPage - 1 : currentPage;
                        loadData(targetPage, currentSearch);
                    }
                },
                error: function(xhr, status, error) {
                    console.error(error);
                    handleAjaxError(xhr, '<?= tj('i18n_terjadi_kesalahan_saat_menghapus_data') ?>');
                }
            });
        });
    });
</script>