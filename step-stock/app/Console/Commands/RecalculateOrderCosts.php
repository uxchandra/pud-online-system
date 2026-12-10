<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class RecalculateOrderCosts extends Command
{
    protected $signature = 'orders:recalculate-costs 
                          {--all : Recalculate all orders} 
                          {--status=* : Recalculate specific status only}
                          {--from-date= : Recalculate from specific date}';
    
    protected $description = 'Recalculate order total_cost based on current item prices';

    public function handle()
    {
        $this->info('🔄 Starting order cost recalculation...');
        
        $query = Order::with('orderItems.barang');
        
        // Filter berdasarkan opsi
        if (!$this->option('all')) {
            // Default: hanya yang total_cost = 0 atau null
            $query->where(function($q) {
                $q->whereNull('total_cost')->orWhere('total_cost', 0);
            });
        }
        
        if ($this->option('status')) {
            $statuses = $this->option('status');
            $query->whereIn('status', $statuses);
        }
        
        if ($this->option('from-date')) {
            $query->where('created_at', '>=', $this->option('from-date'));
        }
        
        $orders = $query->get();
        
        if ($orders->isEmpty()) {
            $this->info('✅ No orders need recalculation.');
            return;
        }
        
        $this->info("📊 Found {$orders->count()} orders to recalculate");
        
        $bar = $this->output->createProgressBar($orders->count());
        $bar->start();
        
        $updated = 0;
        $errors = 0;
        
        foreach ($orders as $order) {
            try {
                $oldTotal = $order->total_cost;
                $newTotal = $this->calculateOrderTotal($order);
                
                // Update total_cost
                $order->update(['total_cost' => $newTotal]);
                
                if ($oldTotal != $newTotal) {
                    $updated++;
                }
                
            } catch (\Exception $e) {
                $errors++;
                $this->error("\nError updating order {$order->id}: " . $e->getMessage());
            }
            
            $bar->advance();
        }
        
        $bar->finish();
        
        $this->info("\n✅ Recalculation completed!");
        $this->info("📈 Updated: {$updated} orders");
        if ($errors > 0) {
            $this->warn("⚠️  Errors: {$errors} orders");
        }
        
        // Show summary by department
        $this->showSummary();
    }
    
    private function calculateOrderTotal($order)
    {
        $total = 0;
        
        foreach ($order->orderItems as $item) {
            if ($item->barang && $item->barang->price) {
                $total += $item->quantity * $item->barang->price;
            }
        }
        
        return $total;
    }
    
    private function showSummary()
    {
        $this->info("\n📊 SUMMARY BY DEPARTMENT:");
        
        $summary = DB::table('orders')
            ->join('departments', 'orders.department_id', '=', 'departments.id')
            ->select(
                'departments.kode as dept_code',
                'orders.status',
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(COALESCE(orders.total_cost, 0)) as total_cost')
            )
            ->groupBy('departments.kode', 'orders.status')
            ->orderBy('departments.kode', 'orders.status')
            ->get();
        
        $currentDept = null;
        foreach ($summary as $item) {
            if ($currentDept !== $item->dept_code) {
                if ($currentDept !== null) $this->line('');
                $this->line("🏢 {$item->dept_code}:");
                $currentDept = $item->dept_code;
            }
            
            $this->line("  📋 {$item->status}: {$item->count} orders = Rp " . number_format($item->total_cost, 0, ',', '.'));
        }
    }
}