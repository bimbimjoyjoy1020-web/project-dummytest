<?= $this->include('template/v_header') ?>
<?= $this->include('template/v_appbar') ?>
<div class="main-content content margin-t-4">
    <div class="card-header dflex align-center justify-end">
        <button class="btn btn-primary dflex align-center" onclick="modalForm('Add Supplier', 'modal-lg', '<?= getURL('supplier/forms') ?>')">
            <i class="bx bx-plus-circle margin-r-2"></i>
            <span class="fw-normal fs-7">Add New</span>
        </button>
        
        <button class="btn btn-primary dflex align-center margin-l-2" onclick="modalForm('Import Supplier', 'modal-lg', '<?= getURL('supplier/formImport') ?>')">
            <i class="bx bx-download margin-r-2"></i>
            <span class="fw-normal fs-7">Import</span>
        </button>
        
        <button class="btn btn-success dflex align-center margin-l-2" onclick="window.location.href='<?= base_url('supplier/exportexcel') ?>'">
            <i class="bx bx-bookmarks margin-r-2"></i>
            <span class="fw-normal fs-7">Export Excel</span>
        </button>
        <button class="btn btn-warning dflex align-center margin-l-2" onclick="window.location.href='<?= base_url('supplier/fpdf') ?>'">
            <i class="bx bx-printer margin-r-2"></i>
            <span class="fw-normal fs-7">Export Pdf</span>
        </button>
    </div>
    <div class="card-body">
        <div class="table-responsive margin-t-14p">
            <table class="table table-bordered table-responsive-lg table-master fs-7 w-100" id="dataTable">
                <thead>
                    <tr>
                        <td class="tableheader">No</td>
                        <td class="tableheader">Supplier</td>
                        <td class="tableheader">Address</td>
                        <td class="tableheader">Telephone</td>
                        <td class="tableheader">Email</td>
                        <td class="tableheader">File Path</td>
                        <td class="tableheader">Created By</td> <!-- KOLOM BARU -->
                        <td class="tableheader">Actions</td>
                    </tr>
                </thead>
                <tbody>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    // Mencegah error CKEDITOR mematikan JS lain
    var CKEDITOR = { instances: {}, replace: function() { return this; } };

    function hapusSupplier(id, nama) {
        if (confirm('Apakah Anda yakin ingin menghapus ' + nama + '?')) {
            $.ajax({
                type: 'POST',
                url: '<?= base_url('supplier/delete') ?>',
                data: { id: id },
                dataType: 'json',
                success: function(response) {
                    if (response.sukses == 1) {
                        alert(response.message);
                        $('#dataTable').DataTable().ajax.reload();
                    } else {
                        alert(response.message);
                    }
                },
                error: function(xhr, ajaxOptions, thrownError) {
                    alert("Error: " + thrownError);
                }
            });
        }
    }

    $(document).ready(function() {
        if (!$.fn.DataTable.isDataTable('#dataTable')) {
            $('#dataTable').DataTable({
                "processing": true,
                "serverSide": true,
                "ajax": {
                    "url": "<?= base_url('supplier/table') ?>",
                    "type": "POST"
                },
                // PERHATIKAN: Sekarang ada 8 kolom (index 0 sampai 7)
                "columns": [
                    { "data": 0 }, // No
                    { "data": 1 }, // Supplier
                    { "data": 2 }, // Address
                    { "data": 3 }, // Telephone
                    { "data": 4 }, // Email
                    { "data": 5 }, // File Path
                    { "data": 6 }, // Created By (KOLOM BARU)
                    { "data": 7, "orderable": false } // Actions (Tombol)
                ]
            });
        }
    });
</script>

<?= $this->include('template/v_footer') ?>