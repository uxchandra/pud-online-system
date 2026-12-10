<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        // Migrate PB data
        $pbData = DB::table('pb_to_supplier')->get();
        
        foreach($pbData as $pb) {
            // Create new PB record
            $pbId = DB::table('pb_in')->insertGetId([
                'nomor_pb' => $pb->nomor_transaksi,
                'tanggal_pengajuan' => $pb->tanggal_pengajuan,
                'catatan' => $pb->catatan,
                'status' => in_array($pb->status, ['pending', 'approved']) ? $pb->status : 'approved',
                'keterangan' => $pb->keterangan,
                'created_by' => $pb->approved_by ?? 1, // default user id
                'approved_by' => $pb->approved_by,
                'approved_at' => $pb->approved_at,
                'created_at' => $pb->created_at,
                'updated_at' => $pb->updated_at,
            ]);
            
            // Migrate PB detail
            $pbDetails = DB::table('pb_detail')->where('pb_to_supplier_id', $pb->id)->get();
            
            foreach($pbDetails as $detail) {
                $detailId = DB::table('pb_detail_new')->insertGetId([
                    'pb_in_id' => $pbId,
                    'barang_id' => $detail->barang_id,
                    'jumlah' => $detail->jumlah,
                    'created_at' => $detail->created_at,
                    'updated_at' => $detail->updated_at,
                ]);
                
                // If PB was approved and had supplier, create PO
                if(in_array($pb->status, ['open', 'partial', 'complete']) && $pb->supplier_id) {
                    // Create PO
                    $poId = DB::table('purchase_orders')->insertGetId([
                        'nomor_po' => 'PO-' . $pb->nomor_transaksi,
                        'supplier_id' => $pb->supplier_id,
                        'tanggal_po' => $pb->approved_at ?? $pb->created_at,
                        'catatan' => $pb->catatan,
                        'status' => $this->mapPbStatusToPo($pb->status),
                        'created_by' => $pb->approved_by ?? 1,
                        'created_at' => $pb->created_at,
                        'updated_at' => $pb->updated_at,
                    ]);
                    
                    // Create PO detail
                    $poDetailId = DB::table('po_detail')->insertGetId([
                        'purchase_order_id' => $poId,
                        'pb_detail_id' => $detailId,
                        'barang_id' => $detail->barang_id,
                        'jumlah' => $detail->jumlah,
                        'jumlah_dikirim' => $detail->jumlah_dikirim ?? 0,
                        'status' => $detail->status ?? 'open',
                        'created_at' => $detail->created_at,
                        'updated_at' => $detail->updated_at,
                    ]);
                    
                    // Migrate delivery data
                    $deliveries = DB::table('pb_detail_delivery')->where('pb_detail_id', $detail->id)->get();
                    foreach($deliveries as $delivery) {
                        DB::table('po_deliveries')->insert([
                            'po_detail_id' => $poDetailId,
                            'nomor_surat_jalan' => 'SJ-' . $delivery->id . '-' . date('Ymd'),
                            'jumlah_dikirim' => $delivery->jumlah_dikirim,
                            'tanggal_pengiriman' => $delivery->tanggal_konfirmasi,
                            'status' => $delivery->status,
                            'created_at' => $delivery->created_at,
                            'updated_at' => $delivery->updated_at,
                        ]);
                    }
                }
            }
        }
    }

    private function mapPbStatusToPo($pbStatus) {
        switch($pbStatus) {
            case 'open': return 'open';
            case 'partial': return 'partial';
            case 'complete': return 'completed';
            default: return 'sent';
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('new_structure', function (Blueprint $table) {
            //
        });
    }
};
