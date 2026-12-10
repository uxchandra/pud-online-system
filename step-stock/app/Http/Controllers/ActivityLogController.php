<?php

namespace App\Http\Controllers;

class ActivityLogController extends Controller
{
    public function index()
    {
        // Daftar, filter & detail aktivitas ditangani komponen Livewire ActivityLogTable
        return view('activity-logs.index');
    }
}
