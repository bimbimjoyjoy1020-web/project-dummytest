<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Helpers\Datatables\Datatables;
use App\Models\MPayment;
use Exception;

class Payment extends BaseController
{
    protected $paymentModel;
    protected $bc;
    protected $db;

    public function __construct()
    {
        $this->paymentModel = new MPayment();
        $this->db = \Config\Database::connect();
        $this->bc = [
            ['Setting', 'Payment Method']
        ];
    }

    public function index()
    {
        return view('master/payment/v_payment', [
            'title' => 'Payment Method',
            'akses' => null,
            'breadcrumb' => $this->bc,
            'section' => 'Setting',
        ]);
    }

    public function datatable()
    {
        $table = Datatables::method([MPayment::class, 'datatable'])->make();

        $table->updateRow(function ($db, $no) {
            $btn_edit = "<button type='button' class='btn btn-sm btn-warning' onclick=\"modalForm('Update Payment - " . $db->paymentnm . "', 'modal-lg', '" . getURL('payment/form/' . encrypting($db->paymentid)) . "', {identifier: this})\"><i class='bx bx-edit-alt'></i></button>";
            
            // Tombol hapus memanggil route 'payment/deleteData'
            $btn_hapus = "<button type='button' class='btn btn-sm btn-danger' onclick=\"modalDelete('Delete Payment - " . $db->paymentnm . "', {'link':'" . getURL('payment/deleteData') . "', 'id':'" . encrypting($db->paymentid) . "', 'pagetype':'table'})\"><i class='bx bx-trash'></i></button>";
            
            return [
                $no,
                $db->paymentnm,
                $db->remark,
                "<div style='display:flex;align-items:center;justify-content:center;'>$btn_edit&nbsp;$btn_hapus</div>"
            ];
        });
        
        $table->toJson();
    }

    public function forms($paymentid = '')
    {
        $form_type = (empty($paymentid) ? 'add' : 'edit');
        $row = [];
        if ($paymentid != '') {
            $paymentid = decrypting($paymentid);
            $row = $this->paymentModel->getOne($paymentid);
        }
        $dt['view'] = view('master/payment/v_form', [
            'form_type' => $form_type,
            'row' => $row,
            'id' => $paymentid
        ]);
        $dt['csrfToken'] = csrf_hash();
        echo json_encode($dt);
    }

    public function addData()
    {
        $paymentnm = $this->request->getPost('namapayment');
        $remark = $this->request->getPost('deskripsi');
        $res = array();

        $this->db->transBegin();
        try {
            if (empty($paymentnm)) throw new Exception("Nama Payment dibutuhkan!");
            if (empty($remark)) throw new Exception("Deskripsi masih kosong!");

            $this->paymentModel->insert([
                'paymentnm' => $paymentnm,
                'remark' => $remark,
                'createddate' => date('Y-m-d H:i:s'),
                'createdby' => 1,
                'updateddate' => date('Y-m-d H:i:s'),
                'updatedby' => 1,
            ]);

            $res = [
                'sukses' => '1',
                'pesan' => 'Sukses menambahkan Payment Method',
                'dbError' => db_connect()->error()
            ];
            $this->db->transCommit();
        } catch (Exception $e) {
            $res = [
                'sukses' => '0',
                'pesan' => $e->getMessage(),
                'traceString' => $e->getTraceAsString(),
                'dbError' => db_connect()->error()
            ];
            $this->db->transRollback();
        }
        $this->db->transComplete();
        echo json_encode($res);
    }

    public function updateData()
    {
        $paymentid = $this->request->getPost('paymentid');
        $paymentnm = $this->request->getPost('namapayment');
        $remark = $this->request->getPost('deskripsi');
        $res = array();
    
        $this->db->transBegin();
        try {
            if (empty($paymentid)) throw new Exception("ID Payment kosong!");
            if (empty($paymentnm)) throw new Exception("Nama masih kosong!");
            if (empty($remark)) throw new Exception("Deskripsi masih kosong!");
            
            $paymentid = decrypting($paymentid);

            $data = [
                'paymentnm' => $paymentnm,
                'remark' => $remark,
                'updateddate' => date('Y-m-d H:i:s'),
                'updatedby' => 1,
            ];
    
            $this->paymentModel->update($paymentid, $data);
            $res = [
                'sukses' => '1',
                'pesan' => 'Sukses update Payment Method',
                'dbError' => db_connect()->error()
            ];
            $this->db->transCommit();
        } catch (Exception $e) {
            $res = [
                'sukses' => '0',
                'pesan' => $e->getMessage(),
                'traceString' => $e->getTraceAsString(),
                'dbError' => db_connect()->error()
            ];
            $this->db->transRollback();
        }
        $this->db->transComplete();
        echo json_encode($res);
    }

    public function deleteData()
    {
        // Menangkap parameter 'id' (dari modalDelete) atau 'paymentid'
        $paymentid = $this->request->getPost('id'); 
        if(empty($paymentid)){
            $paymentid = $this->request->getPost('paymentid');
        }
        
        $res = array();
        $this->db->transBegin();
        try {
            if (empty($paymentid)) throw new Exception("ID Payment tidak ditemukan!");
            
            // Decrypt ID
            $paymentid = decrypting($paymentid);

            // Hapus data
            $this->paymentModel->delete($paymentid);

            $res = [
                'sukses' => '1',
                'pesan' => 'Data berhasil dihapus!',
                'dbError' => db_connect()->error()
            ];
            $this->db->transCommit();
        } catch (Exception $e) {
            $res = [
                'sukses' => '0',
                'pesan' => $e->getMessage(),
                'traceString' => $e->getTraceAsString(),
                'dbError' => db_connect()->error()
            ];
            $this->db->transRollback();
        }
        $this->db->transComplete();
        echo json_encode($res);
    }
}