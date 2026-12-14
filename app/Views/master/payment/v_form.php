<?php 
$is_edit = ($form_type == 'edit'); 
$link = $is_edit ? getURL('payment/update') : getURL('payment/add'); 
?>

<form id="form-payment" action="<?= $link ?>" method="post">
    <div class="modal-body">
        <input type="hidden" name="paymentid" value="<?= $is_edit ? encrypting($row['paymentid']) : '' ?>">
        
        <div class="form-group margin-b-2">
            <label class="fw-bold">Payment Name</label>
            <input type="text" class="form-control" name="namapayment" id="namapayment" value="<?= $is_edit ? $row['paymentnm'] : '' ?>" placeholder="Contoh: Cash, Transfer Bank" required>
        </div>
        
        <div class="form-group margin-b-2">
            <label class="fw-bold">Description</label>
            <textarea class="form-control" name="deskripsi" id="deskripsi" rows="3" placeholder="Masukkan deskripsi metode pembayaran" required><?= $is_edit ? $row['remark'] : '' ?></textarea>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-primary" id="btn-save-payment">Save</button>
    </div>
</form>

<script>
    $(document).ready(function() {
        $('#form-payment').submit(function(e) {
            e.preventDefault();
            var form = $(this);
            var btn = $('#btn-save-payment');
            btn.html('Saving...').attr('disabled', true);

            $.ajax({
                url: form.attr('action'),
                type: 'POST',
                data: form.serialize(),
                dataType: 'json',
                success: function(res) {
                    if (res.sukses == '1') {
                        alert(res.pesan);
                        // Tutup modal dan reload tabel
                        $('.modal').modal('hide');
                        if (typeof tbl !== 'undefined') {
                            tbl.ajax.reload();
                        } else {
                            location.reload();
                        }
                    } else {
                        alert(res.pesan);
                        btn.html('Save').removeAttr('disabled');
                    }
                },
                error: function(xhr, status, error) {
                    alert("Terjadi kesalahan sistem: " + error);
                    btn.html('Save').removeAttr('disabled');
                }
            });
        });
    });
</script>