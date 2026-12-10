<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PbGeneral;
use App\Models\PbWarehouse;

class PermintaanBarangController extends Controller
{
    // PB dari sistem gudang (step-stock): komponen Livewire Admin\PermintaanWarehouseList
    public function warehouse()
    {
        return view('admin.permintaan-barang.warehouse');
    }

    // Persetujuan & edit PB oleh manager: komponen Livewire Admin\PermintaanWarehouseDetail
    public function warehouseShow(PbWarehouse $pb)
    {
        return view('admin.permintaan-barang.warehouse-show', ['pb' => $pb]);
    }

    // PB General (barang selain warehouse): komponen Livewire Admin\PbGeneralList / PbGeneralForm / PbGeneralDetail.
    // Hak akses per PB dicek di komponennya.
    public function general()
    {
        return view('admin.pb-general.index');
    }

    public function generalCreate()
    {
        return view('admin.pb-general.form', ['pb' => null]);
    }

    public function generalShow(PbGeneral $pb)
    {
        return view('admin.pb-general.show', ['pb' => $pb]);
    }

    public function generalEdit(PbGeneral $pb)
    {
        return view('admin.pb-general.form', ['pb' => $pb]);
    }
}
