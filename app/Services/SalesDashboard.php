<?php

namespace App\Services;

use App\Models\FinancialYear;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\Unit;
use App\Support\Charts;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/** Sales dashboard (29/12/2026): figures of the Sales module only, for the unit on the top bar and the financial year. */
class SalesDashboard extends ModuleDashboard
{
    private const INVOICES = ['tax-invoice.view'];

    private const ORDERS = ['sales-order.view', 'sales-order-approval.view'];

    public function data(Unit $unit, FinancialYear $year): array
    {
        $range = $this->range($year);
        $invoices = fn () => SalesInvoice::query()->where('unit_id', $unit->id)->where('financial_year_id', $year->id)->where('status', 'Active');
        $orders = fn () => SalesOrder::query()->where('unit_id', $unit->id)->where('financial_year_id', $year->id);
        // A sales order is in its customer's currency.
        $ordersInRupees = fn () => $orders()->whereHas('party', fn ($p) => $this->inRupees($p));
        $open = fn ($q) => $q->where('status', SalesOrder::APPROVED)->whereHas('lines', fn ($l) => $l->whereColumn('invoiced_quantity', '<', 'quantity'));

        $byType = $this->inRupees($invoices())->groupBy('invoice_type')->selectRaw('invoice_type, COUNT(*) AS n, SUM(grand_total) AS v')->get()->keyBy('invoice_type');
        $type = fn (string $t) => [(int) ($byType[$t]->n ?? 0), (float) ($byType[$t]->v ?? 0)];
        [$salesCount, $salesValue] = $type('Sales');
        $foreign = $invoices()->where('invoice_type', 'Sales')->whereNotNull('currency_id')->where('currency_id', '!=', $this->inrId())->count();

        $months = $this->months($year);
        $salesMonth = $this->perMonth($months, $this->inRupees($invoices())->where('invoice_type', 'Sales')->whereBetween('invoice_date', $range)
            ->selectRaw('invoice_date AS d, SUM(grand_total) AS v')->groupBy('invoice_date')->pluck('v', 'd'));
        $orderMonth = $this->perMonth($months, $ordersInRupees()->where('status', SalesOrder::APPROVED)->whereBetween('start_date', $range)
            ->selectRaw('start_date AS d, SUM(total_value) AS v')->groupBy('start_date')->pluck('v', 'd'));

        $byStatus = $orders()->groupBy('status')->selectRaw('status, COUNT(*) AS n')->pluck('n', 'status')->map(fn ($n) => (int) $n);
        $openCount = $open($orders())->count();
        $toBill = (float) DB::table('sales_order_lines')->whereIn('sales_order_id', $ordersInRupees()->where('status', SalesOrder::APPROVED)->select('sales_orders.id'))
            ->whereColumn('invoiced_quantity', '<', 'quantity')->selectRaw('SUM((quantity - invoiced_quantity) * rate) AS v')->value('v');
        $pending = $byStatus->get(SalesOrder::PENDING, 0);
        [$cnCount, $cnValue] = $type('Credit');
        [$dnCount, $dnValue] = $type('Debit');
        $df = config('nursery.date_format');

        return [
            'tiles' => [
                $this->tile('total', 'Total sales', Money::rupees($salesValue), self::n($salesCount, 'tax invoice').' this year, with GST', [self::INVOICES, 'sales.invoices.list', ['view' => 'Sales']]),
                $this->tile('month', 'Sales this month', Money::rupees($salesMonth[today()->format('Y-m')] ?? 0), today()->format('F Y').', with GST', [self::INVOICES, 'sales.invoices.list', ['view' => 'Sales']]),
                $this->tile('orders', 'Sales orders', Money::indian($byStatus->sum()), Money::rupees(array_sum($orderMonth)).' in approved orders', [self::ORDERS, 'sales.orders.list', []]),
                $this->tile('pending', 'Pending orders', Money::indian($openCount), Money::rupees($toBill).' still to bill, before GST', [self::ORDERS, 'sales.orders.list', ['view' => 'open']]),
                $this->tile('approval', 'Waiting for approval', Money::indian($pending), 'Sales orders sent for approval', [self::ORDERS, 'sales.orders.list', ['view' => 'pending']], $pending > 0),
                $this->tile('credit', 'Credit notes', Money::rupees($cnValue), self::n($cnCount, 'credit note').' this year', [self::INVOICES, 'sales.invoices.list', ['view' => 'Credit']]),
                $this->tile('debit', 'Debit notes', Money::rupees($dnValue), self::n($dnCount, 'debit note').' this year', [self::INVOICES, 'sales.invoices.list', ['view' => 'Debit']]),
            ],
            'monthlyTitle' => 'Month wise sales and sales orders',
            'monthly' => $this->amountBars($months, ['Sales (tax invoices)' => $salesMonth, 'Approved sales orders' => $orderMonth]),
            'topTitle' => 'Top customers',
            'topHint' => 'By tax invoices of this year, with GST.',
            'top' => $this->topParties($this->inRupees($invoices())->where('invoice_type', 'Sales')->groupBy('party_id')->selectRaw('party_id, SUM(grand_total) AS v')
                ->orderByDesc('v')->orderBy('party_id')->limit(self::LIST_SIZE)->pluck('v', 'party_id')),
            'pieTitle' => 'Sales orders by status',
            'pie' => Charts::pie($byStatus->all()),
            'pieEmpty' => 'No sales orders this year yet.',
            'foreign' => $foreign ? self::n($foreign, 'tax invoice').' in another currency '.($foreign === 1 ? 'is' : 'are').' not in the ₹ figures.' : null,
            'lists' => [
                ['title' => 'Pending orders', 'head' => ['Sales order', 'Customer', 'Date', 'Order value'], 'link' => [self::ORDERS, 'sales.orders.list', ['view' => 'open']],
                    'rows' => $open($orders())->with(['party:id,name,currency_id', 'party.currency:id,code'])->orderBy('start_date')->orderBy('id')->limit(self::LIST_SIZE)->get()
                        ->map(fn ($o) => ['link' => [self::ORDERS, 'sales.orders.show', ['order' => $o->id]], 'cells' => [$o->so_no, $o->party?->name, $o->start_date?->format($df), self::amount($o->total_value, $o->party?->currency?->code)]])->all()],
                ['title' => 'Latest tax invoices', 'head' => ['Tax invoice', 'Customer', 'Date', 'Total'], 'link' => [self::INVOICES, 'sales.invoices.list', ['view' => 'Sales']],
                    'rows' => $invoices()->where('invoice_type', 'Sales')->with(['party:id,name', 'currency:id,code'])->orderByDesc('invoice_date')->orderByDesc('id')->limit(self::LIST_SIZE)->get()
                        ->map(fn ($i) => ['link' => [self::INVOICES, 'sales.invoices.show', ['invoice' => $i->id]], 'cells' => [$i->invoice_no, $i->party?->name, $i->invoice_date?->format($df), self::amount($i->grand_total, $i->currency?->code)]])->all()],
            ],
        ];
    }

    private static function amount($value, ?string $code): string
    {
        return ($code && $code !== 'INR' ? $code.' ' : '').Money::indian($value, 2);
    }
}
