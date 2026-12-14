<?php

namespace App\Models;

use CodeIgniter\Model;

class MSupplierDt extends Model
{
    protected $table = 'mssupplierdt';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'headerid',
        'address',
        'isused',
        'createdby',
        'createddate',
        'updatedby',
        'updateddate'
    ];

    public function store($data)
    {
        return $this->insert($data);
    }

    // Urutan harus sama dengan kolom tabel: No, Address, Checkbox, Actions
    public function searchable()
    {
        return [
            null,                      // 0. No
            'mssupplierdt.address',    // 1. Address
            null,                      // 2. Checkbox (isused)
            null,                      // 3. Actions
        ];
    }

    // Query untuk DataTable: hanya alamat milik supplier tertentu
    public function datatable($headerId = 0)
    {
        $builder = $this->db->table($this->table);
        $builder->select('mssupplierdt.*');
        $builder->where('mssupplierdt.headerid', $headerId);
        return $builder;
    }

    public function getOne($id)
    {
        return $this->where('id', $id)->first();
    }

    public function edit($data, $id)
    {
        return $this->update($id, $data);
    }

    public function destroy($column, $value)
    {
        return $this->where($column, $value)->delete();
    }

    public function countByHeader($headerId)
    {
        return $this->where('headerid', $headerId)->countAllResults();
    }

    // Jumlah alamat yang sedang dicentang (isused = 1) milik supplier tertentu
    public function countUsed($headerId)
    {
        return (int) $this->where('headerid', $headerId)->where('isused', 1)->countAllResults();
    }

    // Hapus centang semua alamat milik supplier tertentu (isused = 0)
    public function resetUsed($headerId)
    {
        return $this->db->table($this->table)
            ->where('headerid', $headerId)
            ->update(['isused' => 0]);
    }
}