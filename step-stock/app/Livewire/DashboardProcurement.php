<?php

namespace App\Livewire;

use App\Services\DashboardData;
use Livewire\Component;

/**
 * Dashboard Procurement (/procurement-dashboard). Data dihitung oleh DashboardData (sebelumnya di DashboardController).
 */
class DashboardProcurement extends Component
{
    public function render()
    {
        return view('livewire.dashboard-procurement', app(DashboardData::class)->procurement());
    }
}
