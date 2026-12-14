<?= $this->include('template/v_header') ?>
<?= $this->include('template/v_appbar') ?>
<div class="main-content content margin-t-4">
    <div class="card p-x shadow-sm w-100">
        <div class="card-header dflex align-center justify-between">
            <div class="dflex align-center" style="gap: 10px;">
                <h5 class="fw-bold m-0"><?= $title ?></h5>
            </div>
            <button class="btn btn-primary dflex align-center" onclick="return modalForm('Add Payment Method', 'modal-lg', '<?= getURL('payment/form') ?>')">
                <i class="bx bx-plus-circle margin-r-2"></i>
                <span class="fw-normal fs-7">Add New</span>
            </button>
        </div>
        <div class="card-body">
            <div class="table-responsive margin-t-14p">
                <table class="table table-bordered table-master fs-7 w-100" id="table-payment">
                    <thead>
                        <tr>
                            <td class="tableheader">No</td>
                            <td class="tableheader">Payment Name</td>
                            <td class="tableheader">Description</td>
                            <td class="tableheader">Actions</td>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->include('template/v_footer') ?>