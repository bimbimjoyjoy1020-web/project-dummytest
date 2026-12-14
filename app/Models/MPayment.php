<?php

namespace App\Models;

use CodeIgniter\Model;

class MPayment extends Model
{
    protected $table            = 'mspayment';
    protected $primaryKey       = 'paymentid';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['paymentnm', 'remark', 'createddate', 'createdby', 'updateddate', 'updatedby'];

    public function getOne($id)
    {
        return $this->where('paymentid', $id)->first();
    }

    // Fungsi ini WAJIB mengembalikan Query Builder
    public function datatable()
    {
        return $this->db->table($this->table);
    }
}