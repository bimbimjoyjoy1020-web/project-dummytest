<style>
    /* Jarak antar elemen bawaan DataTables di dalam modal alamat */
    #tableAddress_wrapper .dataTables_length,
    #tableAddress_wrapper .dt-length {
        margin-bottom: 14px;
    }
    #tableAddress_wrapper .dataTables_info,
    #tableAddress_wrapper .dataTables_paginate,
    #tableAddress_wrapper .dt-info,
    #tableAddress_wrapper .dt-paging {
        margin-top: 14px;
    }
</style>

<!-- Dibungkus <form> seperti form Edit supaya tampilannya sama -->
<form id="form-address" autocomplete="off">
    <div class="modal-body">
        <input type="hidden" id="addr-headerid" value="<?= esc($headerid) ?>">
        <input type="hidden" id="addr-id" value="">

        <?php if (trim((string) $supplier['address']) !== ''): ?>
        <div class="form-group margin-b-2">
            <label class="fw-bold">Alamat lama</label>
            <div><?= esc($supplier['address']) ?></div>
        </div>
        <?php endif; ?>

        <div class="form-group margin-b-2">
            <label class="fw-bold">Address</label>
            <div style="display:flex; align-items:center; gap:10px;">
                <!-- Kolom alamat baru: langsung bisa diisi -->
                <input type="text" class="form-control" id="addr-text" placeholder="Masukkan alamat" style="flex:1; min-width:0;">

                <!-- Cancel hanya muncul saat mode edit -->
                <button type="button" class="btn btn-secondary" id="btn-cancel-address" style="display:none; flex:none;">Cancel</button>

                <button type="submit" class="btn btn-primary" id="btn-save-address" style="flex:none;">Save</button>
            </div>
        </div>

        <!-- Tabel alamat (DataTable server-side) -->
        <div class="table-responsive" style="margin-top:16px;">
            <table class="table table-bordered fs-7 w-100" id="tableAddress">
                <thead>
                    <tr>
                        <td class="tableheader">No</td>
                        <td class="tableheader">Address</td>
                        <td class="tableheader">Pilih</td>
                        <td class="tableheader">Actions</td>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
    </div>
</form>

<script>
    $(document).ready(function() {
        var headerid = $('#addr-headerid').val();

        // Notifikasi: pakai showNotif() bawaan aplikasi, kalau tidak ada pakai alert
        function notif(type, message) {
            if (typeof showNotif === 'function') {
                showNotif(type, message);
            } else {
                alert(message);
            }
        }

        // DataTable SERVER-SIDE: data diambil per halaman dari server
        var tblAddress = $('#tableAddress').DataTable({
            "processing": true,
            "serverSide": true,
            "searching": false,   // kotak Search dihilangkan
            "ajax": {
                "url": "<?= base_url('supplier/addresstable') ?>/" + headerid,
                "type": "POST"
            },
            "columns": [
                { "data": 0 },                          // No
                { "data": 1 },                          // Address
                { "data": 2, "orderable": false },      // Pilih (checkbox)
                { "data": 3, "orderable": false }       // Actions
            ]
        });

        function reloadMainTable() {
            if ($.fn.DataTable.isDataTable('#dataTable')) {
                $('#dataTable').DataTable().ajax.reload(null, false);
            }
        }

        // Kembali ke mode tambah baru: kolom kosong
        function resetAddressInput() {
            $('#addr-id').val('');
            $('#addr-text').val('');
            $('#btn-cancel-address').hide();
        }

        // Kirim alamat ke server (tambah baru kalau #addr-id kosong, ubah kalau terisi).
        // Form TIDAK ditutup setelah berhasil.
        function saveAddress() {
            var address = $.trim($('#addr-text').val());
            if (address === '') {
                notif('error', 'Masukkan alamat');
                $('#addr-text').focus();
                return;
            }

            var buttons = $('#btn-save-address').attr('disabled', true);

            $.ajax({
                url: '<?= base_url('supplier/addresssave') ?>',
                type: 'POST',
                dataType: 'json',
                data: {
                    headerid: headerid,
                    id: $('#addr-id').val(),
                    address: address
                },
                success: function(res) {
                    if (res.sukses == '1') {
                        resetAddressInput();
                        tblAddress.ajax.reload(null, false);
                        reloadMainTable();
                        notif('success', res.message);
                        $('#addr-text').focus();
                    } else {
                        notif('error', res.message);
                    }
                },
                error: function(xhr, status, error) {
                    notif('error', 'Terjadi kesalahan sistem: ' + error);
                },
                complete: function() {
                    buttons.removeAttr('disabled');
                }
            });
        }

        // Tombol Cancel (hanya muncul saat mode edit)
        $('#btn-cancel-address').on('click', resetAddressInput);

        // Tombol Edit di tabel: isi kolom alamat dengan alamat lama
        $('#tableAddress').on('click', '.btn-edit-address', function() {
            $('#addr-id').val($(this).attr('data-id'));
            $('#addr-text').val($(this).attr('data-address'));
            $('#btn-cancel-address').show();
            $('#addr-text').focus();
        });

        // Checkbox: pilih alamat yang tampil di tabel utama (hanya 1 yang bisa dicentang)
        $('#tableAddress').on('change', '.chk-used', function() {
            var cb = $(this);
            $.ajax({
                url: '<?= base_url('supplier/addressselect') ?>',
                type: 'POST',
                dataType: 'json',
                data: {
                    id: cb.attr('data-id'),
                    used: cb.is(':checked') ? 1 : 0
                },
                success: function(res) {
                    notif(res.sukses == '1' ? 'success' : 'error', res.message);
                },
                error: function(xhr, status, error) {
                    notif('error', 'Terjadi kesalahan sistem: ' + error);
                },
                complete: function() {
                    // muat ulang supaya centang sesuai data di server (hanya 1 yang tercentang)
                    tblAddress.ajax.reload(null, false);
                    reloadMainTable();
                }
            });
        });

        // Save (klik tombol atau tekan Enter): simpan alamat, form tetap terbuka
        $('#form-address').on('submit', function(e) {
            e.preventDefault();
            saveAddress();
        });

        // Tombol Hapus di tabel
        $('#tableAddress').on('click', '.btn-delete-address', function() {
            if (!confirm('Apakah Anda yakin ingin menghapus alamat ini?')) return;

            $.ajax({
                url: '<?= base_url('supplier/addressdelete') ?>',
                type: 'POST',
                dataType: 'json',
                data: { id: $(this).attr('data-id') },
                success: function(res) {
                    if (res.sukses == '1') {
                        notif('success', res.message);
                        tblAddress.ajax.reload(null, false);
                        reloadMainTable();
                    } else {
                        notif('error', res.message);
                    }
                },
                error: function(xhr, status, error) {
                    notif('error', 'Terjadi kesalahan sistem: ' + error);
                }
            });
        });
    });
</script>