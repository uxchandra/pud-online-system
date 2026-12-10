<?php

namespace App\Http\Controllers;

class HistoryOrderController extends Controller
{
    public function index()
    {
        // Tabel, filter & detail ditangani komponen Livewire HistoryOrderTable
        return view('history-orders.index');
    }
}
