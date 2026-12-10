<?php

namespace App\Http\Controllers;

class DepartmentBudgetController extends Controller
{
    /**
     * Halaman Budget Department. CRUD, recalculate, dan set/update all
     * ditangani komponen Livewire BudgetDeptTable.
     */
    public function index()
    {
        return view('budget-dept.index');
    }
}
