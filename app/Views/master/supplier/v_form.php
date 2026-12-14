<?php 
$is_edit = ($form_type == 'edit'); 
$link = $is_edit ? getURL('supplier/update') : getURL('supplier/add'); 
?>

<form id="form-supplier" action="<?= $link ?>" method="post" enctype="multipart/form-data">
    <div class="modal-body">
        <!-- Input ID tersembunyi untuk mode Edit -->
        <input type="hidden" name="id" value="<?= $is_edit ? encrypting($row['id']) : '' ?>">
        
        <div class="form-group margin-b-2">
            <label class="fw-bold">Supplier Name</label>
            <input type="text" class="form-control" name="suppliername" id="suppliername" value="<?= $is_edit ? esc($row['suppliername']) : '' ?>" placeholder="Masukkan nama supplier" required>
        </div>
        
        <div class="form-group margin-b-2">
            <label class="fw-bold">Phone</label>
            <input type="text" class="form-control" name="phone" id="phone" value="<?= $is_edit ? esc($row['phone']) : '' ?>" placeholder="Masukkan nomor telepon" required>
        </div>

        <div class="form-group margin-b-2">
            <label class="fw-bold">Email</label>
            <input type="email" class="form-control" name="email" id="email" value="<?= $is_edit ? esc($row['email']) : '' ?>" placeholder="Masukkan email" required>
        </div>

        <div class="form-group margin-b-2">
            <label class="fw-bold">File Path (Foto)</label>
            <input type="file" class="form-control" name="filepath" id="filepath" accept=".jpg, .jpeg, .png">
            <?php if($is_edit && !empty($row['filepath'])): ?>
                <small class="text-muted">File saat ini: <?= esc($row['filepath']) ?></small>
            <?php endif; ?>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-primary" id="btn-save-supplier">Save</button>
    </div>
</form>

<script>
    $(document).ready(function() {
        // Notifikasi: pakai showNotif() bawaan aplikasi, kalau tidak ada pakai alert
        function notif(type, message) {
            if (typeof showNotif === 'function') {
                showNotif(type, message);
            } else {
                alert(message);
            }
        }

        // Tutup modal tempat form ini berada
        function closeThisModal() {
            var $modal = $('#form-supplier').closest('.modal');
            if ($modal.length && typeof $modal.modal === 'function') {
                $modal.modal('hide');
            } else {
                $('.modal.show [data-bs-dismiss="modal"]').first().trigger('click');
            }
        }

        $('#form-supplier').submit(function(e) {
            e.preventDefault();
            var form = $(this);
            var btn = $('#btn-save-supplier');
            btn.html('Saving...').attr('disabled', true);

            // Menggunakan FormData karena ada input file
            var formData = new FormData(this);

            $.ajax({
                url: form.attr('action'),
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                dataType: 'json',
                success: function(res) {
                    if (res.sukses == '1' || res.status == '1') {
                        // Reload tabel, tutup form langsung, lalu tampilkan notifikasi
                        if ($.fn.DataTable.isDataTable('#dataTable')) {
                            $('#dataTable').DataTable().ajax.reload(null, false);
                        } else {
                            location.reload();
                        }
                        closeThisModal();
                        notif('success', res.message);
                    } else {
                        notif('error', 'Gagal: ' + res.message);
                        btn.html('Save').removeAttr('disabled');
                    }
                },
                error: function(xhr, status, error) {
                    notif('error', 'Terjadi kesalahan sistem: ' + error);
                    btn.html('Save').removeAttr('disabled');
                }
            });
        });
    });
</script>