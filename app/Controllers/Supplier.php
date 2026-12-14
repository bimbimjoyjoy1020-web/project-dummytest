<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Helpers\Datatables\Datatables;
use App\Models\MSupplier;
use App\Models\MSupplierDt;   // BARU
use Exception;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Fpdf\Fpdf;

class Supplier extends BaseController
{
    protected $db;
    protected $bc;
    protected $MSupplier;
    protected $MSupplierDt;   // BARU

    public function __construct()
    {
        $this->db = \Config\Database::connect(); 
        $this->bc = [
            ['Setting', 'Supplier']
        ];
        $this->MSupplier = new MSupplier();
        $this->MSupplierDt = new MSupplierDt();   // BARU
    }

    public function index()
    {
        return view('master/supplier/v_supplier', [
            'title' => 'Supplier',
            'akses' => null,
            'breadcrumb' => $this->bc,
            'section' => 'Setting Supplier',
        ]);
    }

    public function forms($id = '')
    {
        $form_type = (empty($id) ? 'add' : 'edit');
        $row = array();
        if ($id != '') {
            $id = decrypting($id);
            $row = $this->MSupplier->find($id);
        }
        $dt['view'] = view('master/supplier/v_form', [
            'form_type' => $form_type,
            'row' => $row,
            'userid' => $id,
            'title' => 'Supplier Form'
        ]);
        $dt['csrfToken'] = csrf_hash();
        echo json_encode($dt);
    }

    public function add()
    {
        $suppliername = $this->request->getPost('suppliername');
        $phone = $this->request->getPost('phone');
        $email = $this->request->getPost('email');
        $filepath = $this->request->getFile('filepath');
        $res = array();

        $this->db->transBegin();
        try {
            if (empty($suppliername)) throw new Exception('Masukkan nama supplier');
            if (empty($phone)) throw new Exception('Masukkan nomor HP');
            if (empty($email)) throw new Exception('Masukkan email');

            $fileurl = null;
            if ($filepath && $filepath->isValid() && !$filepath->hasMoved()) {
                $allowedExtensions = ['jpg', 'jpeg', 'png'];
                $extension = $filepath->getExtension();
                if (!in_array($extension, $allowedExtensions)) {
                    throw new Exception("Format filepath tidak valid!");
                }
                $filename = $filepath->getRandomName();
                $filepath->move('uploads/supplier/', $filename);
                $fileurl = 'uploads/supplier/' . $filename;
            }

            $this->MSupplier->store([
                'suppliername' => $suppliername,
                'address' => '',   // kolom NOT NULL; alamat diisi lewat tombol Address (tabel mssupplierdt)
                'phone' => $phone,
                'email' => $email,
                'filepath' => $fileurl,
                'createdby' => getSession('userid') ?: 1,   // DIPERBAIKI: ?? menjadi ?:
                'createddate' => date('Y-m-d H:i:s'),
                'updatedby' => getSession('userid') ?: 1,   // DIPERBAIKI
                'updateddate' => date('Y-m-d H:i:s')
            ]);

            $res = [
                'sukses' => '1',
                'message' => 'Supplier added successfully',
                "dbError" => db_connect()->error()
            ];
            $this->db->transCommit();
        } catch (Exception $e) {
            $this->db->transRollback();
            $res = [
                'sukses' => '0',
                'message' => $e->getMessage(),
                'traceString' => $e->getTraceAsString(),
                'dbError' => db_connect()->error()
            ];
        }
        $this->db->transComplete();
        echo json_encode($res);
    }

    public function datatable()
    {
        // KODE STANDAR AMAN
        $table = Datatables::method([MSupplier::class, 'datatable'], 'searchable')->make();

        $table->updateRow(function ($db, $no) {
            $btn_edit = "<button type='button' class='btn btn-sm btn-warning' onclick=\"modalForm('Edit Supplier - " . $db->suppliername . "', 'modal-lg', '" . getURL('supplier/forms/' . encrypting($db->id)) . "', {identifier: this})\"><i class='bx bx-edit-alt'></i></button>";
            $btn_hapus = "<button type='button' class='btn btn-sm btn-danger' onclick=\"hapusSupplier('" . encrypting($db->id) . "', '" . $db->suppliername . "')\"><i class='bx bx-trash'></i></button>";
            $btn_print = "<button type='button' class='btn btn-sm btn-info' onclick=\"window.open('" . getURL('supplier/fpdf/' . encrypting($db->id)) . "', '_blank')\"><i class='bx bx-printer'></i></button>";

            // BARU: tombol alamat tambahan
            $btn_alamat = "<button type='button' class='btn btn-sm btn-success' title='Alamat tambahan' onclick=\"modalForm('Address - " . esc($db->suppliername, 'js') . "', 'modal-lg', '" . getURL('supplier/addressform/' . encrypting($db->id)) . "', {identifier: this})\"><i class='bx bx-map'></i></button>";

            // Tampilkan 1 alamat saja: alamat yang dicentang di form Address.
            // Kalau belum ada yang dicentang, pakai alamat lama di tabel supplier (kalau ada).
            if (trim((string) $db->used_address) !== '') {
                $alamat = esc($db->used_address);
            } elseif (trim((string) $db->address) !== '') {
                $alamat = esc($db->address);
            } else {
                $alamat = '-';
            }
            
            $foto_supplier = !empty($db->filepath)
                ? "<div style='display: flex; justify-content: center; align-items: center; height: 100%;'><img src='" . base_url($db->filepath) . "' alt='foto supplier' width='50' style='border-radius: 50%; object-fit: cover;'></div>"
                : "<div style='text-align: center;'>-</div>";

            $nama_pembuat = isset($db->created_by_name) ? $db->created_by_name : '-';
                
            return [
                $no,
                $db->suppliername,
                $alamat,
                $db->phone,
                $db->email,
                $foto_supplier,
                $nama_pembuat, 
                "<div style='display:flex;align-items:center;justify-content:center;'>$btn_edit&nbsp;$btn_hapus&nbsp;$btn_print&nbsp;$btn_alamat</div>"   // DITAMBAH $btn_alamat
            ];
        });
        $table->toJson();
    }

    public function update()
    {
        $supplierid = $this->request->getPost('id');
        $suppliername = $this->request->getPost('suppliername');
        $phone = $this->request->getPost('phone');
        $email = $this->request->getPost('email');
        $filepath = $this->request->getFile('filepath');
        $res = array();

        $this->db->transBegin();
        try {
            if (empty($suppliername)) throw new Exception('Masukkan nama supplier');
            if (empty($phone)) throw new Exception('Masukkan nomor HP');
            if (empty($email)) throw new Exception('Masukkan email');

            $id_asli = decrypting($supplierid);

            // Address tidak diubah lewat form edit (alamat utama tetap, alamat tambahan lewat tombol Address)
            $data = [
                'suppliername' => $suppliername,
                'phone' => $phone,
                'email' => $email,
                'updatedby' => getSession('userid') ?: 1,   // DIPERBAIKI
                'updateddate' => date('Y-m-d H:i:s')
            ];

            if ($filepath && $filepath->isValid() && !$filepath->hasMoved()) {
                $allowedExtensions = ['jpg', 'jpeg', 'png'];
                $extension = $filepath->getExtension();
                if (!in_array($extension, $allowedExtensions)) {
                    throw new Exception("Format foto tidak valid!");
                }
                $oldFilePath = $this->MSupplier->getOne($id_asli)['filepath'];
                if (!empty($oldFilePath) && file_exists($oldFilePath)) {
                    unlink($oldFilePath);
                }
                $newName = $filepath->getRandomName();
                $filepath->move('uploads/supplier/', $newName);
                $data['filepath'] = 'uploads/supplier/' . $newName;
            }

            $this->MSupplier->edit($data, $id_asli);
            $res = [
                'sukses' => '1',
                'message' => 'Supplier updated successfully',
                'csrf_token' => csrf_hash(),
                'dbError' => db_connect()->error()   // DIPERBAIKI: sebelumnya db_connect()
            ];
            $this->db->transCommit();
        } catch (Exception $e) {
            $res = [
                'sukses' => '0',
                'message' => $e->getMessage(),
                'traceString' => $e->getTraceAsString(),
                'dbError' => db_connect()->error()
            ];
            $this->db->transRollback();
        }
        $this->db->transComplete();
        echo json_encode($res);
    }

    public function delete()
    {
        $id = $this->request->getPost('id');
        $res = array();
        $this->db->transBegin();
        try {
            if(empty($id)) throw new Exception("ID tidak ditemukan");
            
            $userid = decrypting($id);
            $row = $this->MSupplier->getOne($userid);
            if (empty($row)) throw new Exception("Supplier not found!");
            
            // BARU: hapus alamat tambahan lebih dulu (aman walau FK tidak memakai CASCADE)
            $this->MSupplierDt->destroy('headerid', $userid);
            $this->MSupplier->destroy('id', $userid);
            $res = [
                'sukses' => '1',
                'message' => 'Data deleted successfully!',
                'dbError' => db_connect()->error()
            ];
            $this->db->transCommit();   // DITAMBAHKAN
        } catch (Exception $e) {
            $res = [
                'sukses' => '0',
                'message' => $e->getMessage(),
                'traceString' => $e->getTraceAsString(),
                'dbError' => db_connect()->error()
            ];
            $this->db->transRollback();
        }
        $this->db->transComplete();
        echo json_encode($res);
    }

    // ==================== BARU: ALAMAT TAMBAHAN ====================

    // Menampilkan form alamat (modal)
    public function addressForm($id = '')
    {
        $headerId = decrypting($id);
        $supplier = $this->MSupplier->find($headerId);

        if (empty($supplier)) {
            echo json_encode([
                'view' => '<div class="modal-body">Supplier tidak ditemukan</div>',
                'csrfToken' => csrf_hash()
            ]);
            return;
        }

        $dt['view'] = view('master/supplier/v_address', [
            'supplier' => $supplier,
            'headerid' => $id,   // tetap dalam bentuk terenkripsi
        ]);
        $dt['csrfToken'] = csrf_hash();
        echo json_encode($dt);
    }

    // Data untuk DataTable alamat
    public function addressTable($id = '')
    {
        $headerId = decrypting($id);

        $table = Datatables::method([MSupplierDt::class, 'datatable'], 'searchable')
            ->setParams([$headerId])
            ->make();

        $table->updateRow(function ($db, $no) {
            $enc = encrypting($db->id);
            $btn_edit = "<button type='button' class='btn btn-sm btn-warning btn-edit-address' data-id='" . $enc . "' data-address='" . esc($db->address, 'attr') . "'><i class='bx bx-edit-alt'></i></button>";
            $btn_hapus = "<button type='button' class='btn btn-sm btn-danger btn-delete-address' data-id='" . $enc . "'><i class='bx bx-trash'></i></button>";

            // Checkbox: alamat yang dicentang akan tampil di tabel utama (isused = 1)
            $checked = ((int) $db->isused === 1) ? 'checked' : '';
            $cek = "<div style='text-align:center;'><input type='checkbox' class='chk-used' data-id='" . $enc . "' " . $checked . " style='width:18px;height:18px;cursor:pointer;'></div>";

            return [
                $no,
                esc($db->address),
                $cek,
                "<div style='display:flex;align-items:center;justify-content:center;'>$btn_edit&nbsp;$btn_hapus</div>"
            ];
        });
        $table->toJson();
    }

    // Simpan alamat: kalau 'id' kosong = tambah, kalau ada = edit
    public function addressSave()
    {
        $headerEnc = $this->request->getPost('headerid');
        $idEnc     = $this->request->getPost('id');
        $address   = trim((string) $this->request->getPost('address'));
        $res = array();

        $this->db->transBegin();
        try {
            if ($address === '') throw new Exception('Masukkan alamat');

            $headerId = decrypting($headerEnc);
            if (empty($this->MSupplier->getOne($headerId))) throw new Exception('Supplier tidak ditemukan');

            $userId = getSession('userid') ?: 1;
            $now = date('Y-m-d H:i:s');

            if (empty($idEnc)) {
                // TAMBAH (tanpa batas jumlah alamat)
                // Kalau supplier belum punya alamat sama sekali, alamat pertama otomatis dicentang
                $supplier = $this->MSupplier->getOne($headerId);
                $otomatis = (trim((string) $supplier['address']) === '' && $this->MSupplierDt->countUsed($headerId) === 0) ? 1 : 0;

                $this->MSupplierDt->store([
                    'headerid'    => $headerId,
                    'address'     => $address,
                    'isused'      => $otomatis,
                    'createdby'   => $userId,
                    'createddate' => $now,
                    'updatedby'   => $userId,
                    'updateddate' => $now,
                ]);
                $message = 'Alamat berhasil ditambahkan';
            } else {
                // EDIT
                $id = decrypting($idEnc);
                $row = $this->MSupplierDt->getOne($id);
                if (empty($row) || $row['headerid'] != $headerId) throw new Exception('Alamat tidak ditemukan');

                $this->MSupplierDt->edit([
                    'address'     => $address,
                    'updatedby'   => $userId,
                    'updateddate' => $now,
                ], $id);
                $message = 'Alamat berhasil diubah';
            }

            $this->db->transCommit();
            $res = ['sukses' => '1', 'message' => $message];
        } catch (Exception $e) {
            $this->db->transRollback();
            $res = ['sukses' => '0', 'message' => $e->getMessage()];
        }
        echo json_encode($res);
    }

    // Centang / hapus centang alamat. Hanya 1 alamat per supplier yang boleh dicentang (isused = 1)
    public function addressSelect()
    {
        $idEnc = $this->request->getPost('id');
        $used  = ($this->request->getPost('used') == '1') ? 1 : 0;
        $res = array();

        $this->db->transBegin();
        try {
            if (empty($idEnc)) throw new Exception('ID tidak ditemukan');

            $id = decrypting($idEnc);
            $row = $this->MSupplierDt->getOne($id);
            if (empty($row)) throw new Exception('Alamat tidak ditemukan');

            $userId = getSession('userid') ?: 1;

            if ($used === 1) {
                // nolkan dulu semua alamat milik supplier ini, baru aktifkan yang dipilih
                $this->MSupplierDt->resetUsed($row['headerid']);
            }
            $this->MSupplierDt->edit([
                'isused'      => $used,
                'updatedby'   => $userId,
                'updateddate' => date('Y-m-d H:i:s'),
            ], $id);

            $this->db->transCommit();
            $res = [
                'sukses'  => '1',
                'message' => $used ? 'Alamat dipilih untuk tampil di tabel utama' : 'Pilihan alamat dibatalkan'
            ];
        } catch (Exception $e) {
            $this->db->transRollback();
            $res = ['sukses' => '0', 'message' => $e->getMessage()];
        }
        echo json_encode($res);
    }

    public function addressDelete()
    {
        $idEnc = $this->request->getPost('id');
        $res = array();

        $this->db->transBegin();
        try {
            if (empty($idEnc)) throw new Exception('ID tidak ditemukan');

            $id = decrypting($idEnc);
            if (empty($this->MSupplierDt->getOne($id))) throw new Exception('Alamat tidak ditemukan');

            $this->MSupplierDt->destroy('id', $id);
            $this->db->transCommit();
            $res = ['sukses' => '1', 'message' => 'Alamat berhasil dihapus'];
        } catch (Exception $e) {
            $this->db->transRollback();
            $res = ['sukses' => '0', 'message' => $e->getMessage()];
        }
        echo json_encode($res);
    }

    // ==================== AKHIR ALAMAT TAMBAHAN ====================

    public function exportexcel()
    {
        $data = $this->MSupplier->getAll();
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Supplier_Data');

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['argb' => '4CAF50']],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]],
        ];
        $dataStyle = [
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]],
        ];
        $headers = ['Supplier Name', 'Address', 'Phone', 'Email', 'File Path'];
        $columns = range('A', 'E');

        foreach ($columns as $key => $column) {
            $sheet->setCellValue($column . '1', $headers[$key]);
        }
        $sheet->getStyle('A1:E1')->applyFromArray($headerStyle);
        $i = 2;
        foreach ($data as $row) {
            $sheet->setCellValue('A' . $i, $row['suppliername']);
            $sheet->setCellValue('B' . $i, $row['address']);
            $sheet->setCellValue('C' . $i, $row['phone']);
            $sheet->setCellValue('D' . $i, $row['email']);
            $sheet->setCellValue('E' . $i, $row['filepath']);
            $i++;
        }
        $sheet->getStyle('A2:E' . ($i - 1))->applyFromArray($dataStyle);
        foreach ($columns as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $filename = 'Supplier_Zaevanza_' . date('dmY') . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    public function fpdf($id = null)
    {
        $pdf = new FPDF();
        $data = $id ? $this->MSupplier->find(decrypting($id)) : $this->MSupplier->getAll();

        $pdf->SetTitle('Supplier Data');
        $pdf->AddPage();
        $pdf->SetFont('Arial', 'B', 12);

        $pdf->Cell(0, 10, 'Supplier Data Report', 0, 1, 'C');
        $pdf->Ln(10);

        $pdf->Cell(10, 10, 'No', 1, 0, 'C');
        $pdf->Cell(40, 10, 'Supplier Name', 1, 0, 'C');
        $pdf->Cell(40, 10, 'Address', 1, 0, 'C');
        $pdf->Cell(40, 10, 'Phone', 1, 0, 'C');
        $pdf->Cell(60, 10, 'Email', 1, 1, 'C'); 

        $pdf->SetFont('Arial', '', 12);
        if ($id) {
            if (is_array($data) || is_object($data)) {
                $pdf->Cell(10, 10, 1, 1, 0, 'C');
                $pdf->Cell(40, 10, $data['suppliername'], 1, 0, 'L');
                $pdf->Cell(40, 10, $data['address'], 1, 0, 'L');
                $pdf->Cell(40, 10, $data['phone'], 1, 0, 'L');
                $pdf->Cell(60, 10, $data['email'], 1, 1, 'L');
            } else {
                $pdf->Cell(0, 10, 'No data found', 1, 1, 'C');
            }
        } else {
            $i = 1;
            foreach ($data as $row) {
                $pdf->Cell(10, 10, $i, 1, 0, 'C');
                $pdf->Cell(40, 10, $row['suppliername'], 1, 0, 'L');
                $pdf->Cell(40, 10, $row['address'], 1, 0, 'L');
                $pdf->Cell(40, 10, $row['phone'], 1, 0, 'L');
                $pdf->Cell(60, 10, $row['email'], 1, 1, 'L'); 
                $i++;
            }
        }

        $pdf->Output('D', 'Supplier_Data.pdf');
        exit;
    }

    public function formImport()
    {
        $dt['view'] = view('master/supplier/v_import', []); 
        $dt['csrfToken'] = csrf_hash();
        echo json_encode($dt);
    }

    function importExcel()
    {
        $datas = json_decode($this->request->getPost('datas'));
        $res = array();
        $this->db->transBegin();
        try {
            $undfhproduct = 0;
            $undfhproductarr = [];

            foreach ($datas as $dt) {
                if (empty($dt[0]) || empty($dt[1])) { 
                    $undfhproduct++;
                    $undfhproductarr[] = $dt[0] ?? '-';
                    continue;
                }

                $this->MSupplier->insert([
                    'suppliername' => trim($dt[0]),
                    'address'      => trim($dt[1]),
                    'phone'        => isset($dt[2]) ? trim($dt[2]) : '-',
                    'email'        => isset($dt[3]) ? trim($dt[3]) : '-',
                    'createddate'  => date('Y-m-d H:i:s'),
                    'createdby'    => getSession('userid') ?: 1,   // DIPERBAIKI
                    'updateddate'  => date('Y-m-d H:i:s'),
                    'updatedby'    => getSession('userid') ?: 1,   // DIPERBAIKI
                ]);
            }

            $res = [
                'sukses' => '1',
                'undfhproduct' => $undfhproduct,
                'undfhproductarr' => $undfhproductarr
            ];
            $this->db->transCommit();
        } catch (Exception $e) {
            $res = [
                'sukses' => '0',
                'err' => $e->getMessage(),
                'traceString' => $e->getTraceAsString()
            ];
            $this->db->transRollback();
        }
        $this->db->transComplete();
        $res['csrfToken'] = csrf_hash();
        echo json_encode($res);
    }
}