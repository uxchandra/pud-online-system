<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_purchase_order', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->onDelete('cascade');
            $table->foreignId('purchase_order_id')->constrained()->onDelete('cascade');
            $table->timestamps();
            $table->unique(['invoice_id', 'purchase_order_id']);
        });

        DB::table('invoices')
            ->whereNotNull('purchase_order_id')
            ->orderBy('id')
            ->select('id', 'purchase_order_id')
            ->chunkById(200, function ($rows) {
                $now = now();
                $data = $rows->map(fn ($row) => [
                    'invoice_id' => $row->id,
                    'purchase_order_id' => $row->purchase_order_id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();

                if ($data) {
                    DB::table('invoice_purchase_order')->insert($data);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_purchase_order');
    }
};
