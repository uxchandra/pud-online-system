<?php
// app/Console/Commands/FixDepartmentBudgets.php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\DepartmentBudget;

class FixDepartmentBudgets extends Command
{
    protected $signature = 'budgets:fix 
                          {--recalculate : Recalculate saldo_sisa based on total_cost}
                          {--department= : Fix specific department only}';
    
    protected $description = 'Fix department budgets after order total_cost recalculation';

    public function handle()
    {
        $this->info('🔧 Starting budget fix...');
        
        $query = DepartmentBudget::with('department');
        
        if ($this->option('department')) {
            $query->whereHas('department', function($q) {
                $q->where('kode', $this->option('department'));
            });
        }
        
        $budgets = $query->get();
        
        if ($budgets->isEmpty()) {
            $this->info('❌ No budgets found to fix.');
            return;
        }
        
        $this->info("📊 Found {$budgets->count()} budgets to fix");
        
        $bar = $this->output->createProgressBar($budgets->count());
        $bar->start();
        
        $totalDifference = 0;
        
        foreach ($budgets as $budget) {
            // Calculate actual spending based on orders
            $totalSpent = $budget->totalPengeluaran();
            
            $oldSaldoSisa = $budget->saldo_sisa;
            $correctSaldoSisa = max(0, $budget->saldo_awal - $totalSpent);
            $difference = $correctSaldoSisa - $oldSaldoSisa;
            
            if ($this->option('recalculate')) {
                $budget->update(['saldo_sisa' => $correctSaldoSisa]);
            }
            
            $totalDifference += $difference;
            
            $this->line("\n📋 {$budget->department->kode}:");
            $this->line("   Saldo Awal: Rp " . number_format($budget->saldo_awal, 0, ',', '.'));
            $this->line("   Total Spent: Rp " . number_format($totalSpent, 0, ',', '.'));
            $this->line("   Old Saldo Sisa: Rp " . number_format($oldSaldoSisa, 0, ',', '.'));
            $this->line("   Correct Saldo Sisa: Rp " . number_format($correctSaldoSisa, 0, ',', '.'));
            
            if ($difference != 0) {
                $color = $difference > 0 ? 'green' : 'red';
                $this->line("   Difference: <fg={$color}>Rp " . number_format($difference, 0, ',', '.') . "</>");
            }
            
            $bar->advance();
        }
        
        $bar->finish();
        
        $this->info("\n✅ Budget fix completed!");
        $this->info("💰 Total Difference: Rp " . number_format($totalDifference, 0, ',', '.'));
        
        if (!$this->option('recalculate')) {
            $this->warn("⚠️  Use --recalculate flag to actually update the budgets");
        }
    }
}