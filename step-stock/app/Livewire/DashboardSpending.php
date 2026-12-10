<?php

namespace App\Livewire;

use App\Services\DashboardData;
use Livewire\Component;

/**
 * Dashboard Spending (/spending-dashboard). Data dihitung oleh DashboardData (sebelumnya di DashboardController).
 */
class DashboardSpending extends Component
{
    public function render()
    {
        return view('livewire.dashboard-spending', app(DashboardData::class)->spending());
    }
}
