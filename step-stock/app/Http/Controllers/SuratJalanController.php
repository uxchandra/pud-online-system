<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PbIn;
use App\Models\PbDetail;
use App\Models\PbDetailDelivery;
use Carbon\Carbon;

class SuratJalanController extends Controller
{
    public function show($pbToSupplierId, $tanggal)
    {
        $pbToSupplier = PbIn::with(['supplier', 'details.barang', 'details.deliveries'])
            ->findOrFail($pbToSupplierId);
            
        $datetime = Carbon::parse($tanggal);
        
        // Filter deliveries berdasarkan tanggal
        $deliveryItems = [];
        
        foreach ($pbToSupplier->details as $detail) {
            foreach ($detail->deliveries as $delivery) {
                if (Carbon::parse($delivery->tanggal_konfirmasi)->format('Y-m-d H:i:s') == $tanggal) {
                    $deliveryItems[] = [
                        'barang' => $detail->barang,
                        'jumlah_dikirim' => $delivery->jumlah_dikirim,
                        'status' => $delivery->status
                    ];
                }
            }
        }
        
        return view('surat-jalan.show', compact('pbToSupplier', 'datetime', 'deliveryItems'));
    }
    
    public function print($pbToSupplierId, $tanggal)
    {
        // Logic sama dengan show, tapi tampilan untuk print
        $pbToSupplier = PbIn::with(['supplier', 'details.barang', 'details.deliveries'])
            ->findOrFail($pbToSupplierId);
            
        $datetime = Carbon::parse($tanggal);
        
        // Filter deliveries berdasarkan tanggal
        $deliveryItems = [];
        
        foreach ($pbToSupplier->details as $detail) {
            foreach ($detail->deliveries as $delivery) {
                if (Carbon::parse($delivery->tanggal_konfirmasi)->format('Y-m-d H:i:s') == $tanggal) {
                    $deliveryItems[] = [
                        'barang' => $detail->barang,
                        'jumlah_dikirim' => $delivery->jumlah_dikirim,
                        'status' => $delivery->status
                    ];
                }
            }
        }
        
        return view('surat-jalan.print', compact('pbToSupplier', 'datetime', 'deliveryItems'));
    }
}