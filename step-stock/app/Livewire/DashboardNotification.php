<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;

class DashboardNotification extends Component
{
    public $ordersKadivCount = 0;
    public $ordersCount = 0;
    public $ordersAdminCount = 0;
    public $ordersReadyCount = 0;

    public function mount()
    {
        $this->updateCounts();
    }

    public function updateCounts()
    {
        $user = Auth::user();
        $userRole = $user->role->role;

        if ($userRole === 'kepala gudang') {
            $this->ordersCount = Order::where('status', 'Approved by Kadiv')
                                    ->whereNull('tanggal_approve_kagud')
                                    ->count();
        } elseif ($userRole === 'kepala divisi') {
            $this->ordersKadivCount = Order::where('status', 'Pending')
                                          ->whereNull('tanggal_approve_kadiv')
                                          ->where('department_id', $user->department_id)
                                          ->count();
            $this->ordersReadyCount = Order::where('status', 'Ready')
                                          ->where('department_id', $user->department_id)
                                          ->count();
        } elseif ($userRole === 'admin divisi') {
            $this->ordersReadyCount = Order::where('status', 'Ready')
                                          ->where('department_id', $user->department_id)
                                          ->count();
        } elseif ($userRole === 'admin gudang') {
            $this->ordersAdminCount = Order::where('status', 'Approved by Kagud')
                                          ->whereDoesntHave('barangKeluar')
                                          ->count();
        }
    }

    public function render()
    {
        $this->updateCounts(); // Update setiap render
        return view('livewire.dashboard-notification');
    }
}