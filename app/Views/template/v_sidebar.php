<style>
    /* Style untuk lingkaran huruf inisial */
    .avatar-initial {
        width: 85px;
        height: 85px;
        border-radius: 50%;
        background-color: #0d6efd;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 35px;
        font-weight: bold;
        margin: 0 auto;
        text-transform: uppercase;
    }
</style>
<aside>
    <div class="sidebar">
        <div class="project-logo">
            <div class="dflex align-center justify-center" style="width: 100%;">
                <div class="text-center" style="display:flex;flex-direction:column;align-items: center; width: 100%;">
                    
                    <!-- BAGIAN AVATAR: Mati total, hanya huruf depan nama -->
                    <div style="width:max-content;height: max-content;position:relative; margin-bottom: 10px;">
                        <div class="avatar-initial">
                            <?= substr(getSession('name') ?? 'U', 0, 1) ?>
                        </div>
                    </div>
                    
                    <div class="side-name" style="word-break: break-word; max-width: 150px;">
                        <span class="fw-semibold"><?= getSession('name') ?? 'User' ?></span>
                    </div>
                    <div class="side-role">
                        <span class="fw-normal fs-7set text-dark"></span>
                    </div>
                </div>
            </div>
            <i class='bx bx-chevron-left side-toggle shrink lg'></i>
        </div>
        
        <div class="sidebar-nav">
            <a href='<?= getURL('user') ?>' class='no-parent'>
                <div class='sidebar-item'><i class='bx bx-user'></i><span class='fw-normal fs-7'>User</span></div>
            </a>
            <a href='<?= getURL('product') ?>' class='no-parent'>
                <div class='sidebar-item'><i class='bx bxs-package'></i><span class='fw-normal fs-7'>Product</span></div>
            </a>
            <a href='<?= getURL('category') ?>' class='no-parent'>
                <div class='sidebar-item'><i class='bx bxs-category'></i><span class='fw-normal fs-7'>Category</span></div>
            </a>
            <a href='<?= getURL('project') ?>' class='no-parent'>
                <div class='sidebar-item'><i class='bx bx-git-branch'></i><span class='fw-normal fs-7'>Project</span></div>
            </a>
            <a href='<?= getURL('document') ?>' class='no-parent'>
                <div class='sidebar-item'><i class='bx bxs-file-blank'></i><span class='fw-normal fs-7'>Document</span></div>
            </a>
            <a href='<?= getURL('supplier') ?>' class='no-parent'>
                <div class='sidebar-item'><i class='bx bxs-building-house'></i><span class='fw-normal fs-7'>Supplier</span></div>
            </a>
            <a href='<?= getURL('customer') ?>' class='no-parent'>
                <div class='sidebar-item'><i class='bx bxs-buildings'></i><span class='fw-normal fs-7'>Customer</span></div>
            </a>
            <a href='<?= getURL('payment') ?>' class='no-parent'>
                <div class='sidebar-item'><i class='bx bx-credit-card'></i><span class='fw-normal fs-7'>Payment Method</span></div>
            </a>
            <a href='<?= getURL('purchase-request') ?>' class='no-parent'>
                <div class='sidebar-item'><i class='bx bx-receipt'></i><span class='fw-normal fs-7'>Purchase Request</span></div>
            </a>
            <a href='<?= getURL('brand') ?>' class='no-parent'>
                <div class='sidebar-item'><i class='bx bx-purchase-tag'></i><span class='fw-normal fs-7'>Brand</span></div>
            </a>
        </div>
        
        <button class=" btn btn-primary dflex align-center w-100 btn-logout"
            onclick="return toPage('<?= getURL('logout') ?>')" style="display: none;">
            <i class="bx bx-log-out margin-r-3"></i>
            <span class="fw-normal fs-7">Log Out</span>
        </button>
    </div>
</aside>