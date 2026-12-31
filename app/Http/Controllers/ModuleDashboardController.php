<?php

namespace App\Http\Controllers;

use App\Services\ModuleDashboard;
use App\Services\PurchaseDashboard;
use App\Services\SalesDashboard;
use App\Support\WorkContext;
use Illuminate\View\View;

/** Sales › Dashboard and Purchase › Dashboard (29/12/2026), each with its own right, for the unit on the top bar and the FY. */
class ModuleDashboardController extends Controller
{
    public function sales(SalesDashboard $dashboard): View
    {
        return $this->page('Sales', $dashboard);
    }

    public function purchase(PurchaseDashboard $dashboard): View
    {
        return $this->page('Purchase', $dashboard);
    }

    private function page(string $module, ModuleDashboard $dashboard): View
    {
        $unit = WorkContext::unit();
        $year = WorkContext::financialYear();

        return view('module-dashboard', ['module' => $module, 'unit' => $unit, 'year' => $year->label(), 'd' => $unit ? $dashboard->data($unit, $year) : null]);
    }
}
