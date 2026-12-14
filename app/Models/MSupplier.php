<?php

namespace App\Models;

use CodeIgniter\Model;

class MSupplier extends Model
{
    protected $table = 'mssupplier';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'suppliername',
        'address',
        'phone',
        'email',
        'filepath',
        'createddate',
        'createdby',
        'updateddate',
        'updatedby'
    ];

    public function store($data)
    {
        return $this->insert($data);
    }

    // Kolom yang bisa dicari, urutannya harus sama dengan urutan kolom di tabel DataTables
    public function searchable()
    {
        return [
            null,                       // 0. No
            'mssupplier.suppliername',  // 1. Supplier
            'mssupplier.address',       // 2. Address
            'mssupplier.phone',         // 3. Telephone
            'mssupplier.email',         // 4. Email
            null,                       // 5. File Path (gambar, tidak dicari)
            'msuser.fullname',          // 6. Created By (hasil join)
            null,                       // 7. Actions
        ];
    }

    public function datatable()
    {
        $builder = $this->db->table($this->table);

        // JOIN untuk nama pembuat + subquery untuk mengambil alamat yang dicentang (isused = 1)
        // (parameter false = jangan di-escape, supaya subquery tidak rusak)
        $builder->select(
            "mssupplier.*, msuser.fullname as created_by_name,
            (SELECT d.address
               FROM mssupplierdt d
              WHERE d.headerid = mssupplier.id AND d.isused = 1
              ORDER BY d.id
              LIMIT 1) AS used_address",
            false
        );
        $builder->join('msuser', 'msuser.userid = mssupplier.createdby', 'left');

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

    public function getByName($name)
    {
        return $this->where("lower(suppliername)", strtolower($name))->first();
    }

    public function getOneBy($column, $value)
    {
        return $this->where($column, $value)->first();
    }

    public function getAll()
    {
        return $this->findAll();
    }
}