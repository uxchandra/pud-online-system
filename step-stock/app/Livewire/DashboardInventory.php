<?php

namespace App\Livewire;

use App\Services\DashboardData;
use Livewire\Component;

/**
 * Dashboard Inventory (/dashboard). Data dihitung oleh DashboardData (sebelumnya di DashboardController).
 */
class DashboardInventory extends Component
{
    public function render()
    {
        return view('livewire.dashboard-inventory', app(DashboardData::class)->inventory());
    }
}
