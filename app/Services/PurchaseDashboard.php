<?php

namespace App\Services;

use App\Models\FinancialYear;
use App\Models\Grn;
use App\Models\PurchaseOrder;
use App\Models\Unit;
use App\Support\Charts;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Purchase dashboard (29/12/2026): figures of the Purchase module only, for the unit on the top bar and the financial
 * year. Purchases are the supplier invoices entered as GRNs (not cancelled), by their lines total, dated as in the GRN
 * report: the GRN date, or the supplier's invoice date while the GRN is pending match.
 */
class PurchaseDashboard extends ModuleDashboard
{
    private const GRNS = ['grn.view', 'grn-quality.view'];

    private const ORDERS = ['purchase-order.view', 'purchase-order-approval.view'];

    /** Statuses of a PO that was approved. */
    private const APPROVED = [PurchaseOrder::APPROVED, PurchaseOrder::PARTLY_RECEIVED, PurchaseOrder::RECEIVED, PurchaseOrder::CLOSED];

    public function data(Unit $unit, FinancialYear $year): array
    {
        $range = $this->range($year);
        $grns = fn () => Grn::query()->forWork($unit->id, $year->id)->where('status', '!=', Grn::CANCELLED);
        $orders = fn () => PurchaseOrder::query()->forWork($unit->id, $year->id);

        $byType = $this->inRupees($grns())->groupBy('invoice_type')->selectRaw('invoice_type, COUNT(*) AS n, SUM(grand_total) AS v')->get()->keyBy('invoice_type');
        $type = fn (string $t) => [(int) ($byType[$t]->n ?? 0), (float) ($byType[$t]->v ?? 0)];
        [$count, $value] = $type('Purchase');
        $foreign = $grns()->where('invoice_type', 'Purchase')->whereNotNull('currency_id')->where('currency_id', '!=', $this->inrId())->count();

        $months = $this->months($year);
        $date = 'COALESCE(grn_date, invoice_date)';
        $buyMonth = $this->perMonth($months, $this->inRupees($grns())->where('invoice_type', 'Purchase')
            ->selectRaw($date.' AS d, SUM(grand_total) AS v')->groupByRaw($date)->pluck('v', 'd'));
        $orderMonth = $this->perMonth($months, $this->inRupees($orders())->whereIn('status', self::APPROVED)->whereBetween('po_date', $range)
            ->selectRaw('po_date AS d, SUM(grand_total) AS v')->groupBy('po_date')->pluck('v', 'd'));

        $byStatus = $orders()->groupBy('status')->selectRaw('status, COUNT(*) AS n')->pluck('n', 'status')->map(fn ($n) => (int) $n);
        $openCount = $orders()->pendingReceipt()->count();
        // the line's value after its discount, for the quantity still to come
        $toReceive = (float) DB::table('purchase_order_lines')->whereIn('purchase_order_id', $this->inRupees($orders())->whereIn('status', PurchaseOrder::RECEIVABLE)->select('id'))
            ->whereColumn('received_quantity', '<', 'quantity')->selectRaw('SUM((quantity - received_quantity) * taxable_value / quantity) AS v')->value('v');
        $pending = $byStatus->get(PurchaseOrder::PENDING, 0);
        $match = Grn::query()->forWork($unit->id, $year->id)->pendingMatch()->count();
        $quality = Grn::query()->forWork($unit->id, $year->id)->pendingQuality()->count();
        [$cnCount, $cnValue] = $type('Credit');
        [$dnCount, $dnValue] = $type('Debit');
        $df = config('nursery.date_format');

        return [
            'tiles' => [
                $this->tile('total', 'Total purchases', Money::rupees($value), self::n($count, 'supplier invoice').' (GRN) this year, with GST', [self::GRNS, 'purchase.grns.list', []]),
                $this->tile('month', 'Purchases this month', Money::rupees($buyMonth[today()->format('Y-m')] ?? 0), today()->format('F Y').', with GST', [self::GRNS, 'purchase.grns.list', []]),
                $this->tile('orders', 'Purchase orders', Money::indian($byStatus->sum()), Money::rupees(array_sum($orderMonth)).' in approved orders', [self::ORDERS, 'purchase.orders.list', []]),
                $this->tile('pending', 'Pending orders', Money::indian($openCount), Money::rupees($toReceive).' still to receive, before GST', [self::ORDERS, 'purchase.orders.list', ['view' => 'open']]),
                $this->tile('approval', 'Waiting for approval', Money::indian($pending), 'Purchase orders sent for approval', [self::ORDERS, 'purchase.orders.list', ['view' => 'pending']], $pending > 0),
                $this->tile('match', 'GRNs pending match', Money::indian($match), 'Lines do not match the invoice amount', [self::GRNS, 'purchase.grns.list', ['view' => 'match']], $match > 0),
                $this->tile('quality', 'GRNs pending quality', Money::indian($quality), 'Waiting for the quality decision', [self::GRNS, 'purchase.grns.list', ['view' => 'quality']], $quality > 0),
                $this->tile('notes', 'Supplier credit / debit notes', Money::rupees($cnValue).' / '.Money::rupees($dnValue), Money::indian($cnCount).' credit, '.Money::indian($dnCount).' debit this year', [self::GRNS, 'purchase.grns.list', []]),
            ],
            'monthlyTitle' => 'Month wise purchases and purchase orders',
            'monthly' => $this->amountBars($months, ['Purchases (GRN)' => $buyMonth, 'Approved purchase orders' => $orderMonth]),
            'topTitle' => 'Top suppliers',
            'topHint' => 'By supplier invoices (GRN) of this year, with GST.',
            'top' => $this->topParties($this->inRupees($grns())->where('invoice_type', 'Purchase')->groupBy('party_id')->selectRaw('party_id, SUM(grand_total) AS v')
                ->orderByDesc('v')->orderBy('party_id')->limit(self::LIST_SIZE)->pluck('v', 'party_id')),
            'pieTitle' => 'Purchase orders by status',
            'pie' => Charts::pie($byStatus->all()),
            'pieEmpty' => 'No purchase orders this year yet.',
            'foreign' => $foreign ? self::n($foreign, 'supplier invoice').' in another currency '.($foreign === 1 ? 'is' : 'are').' not in the ₹ figures.' : null,
            'lists' => [
                ['title' => 'Pending orders', 'head' => ['Purchase order', 'Supplier', 'Date', 'Total'], 'link' => [self::ORDERS, 'purchase.orders.list', ['view' => 'open']],
                    'rows' => $orders()->pendingReceipt()->with(['party:id,name', 'currency:id,code'])->orderBy('po_date')->orderBy('id')->limit(self::LIST_SIZE)->get()
                        ->map(fn ($o) => ['link' => [self::ORDERS, 'purchase.orders.show', ['order' => $o->id]], 'cells' => [$o->po_no, $o->party?->name, $o->po_date?->format($df), self::amount($o->grand_total, $o->currencyCode())]])->all()],
                ['title' => 'Latest GRNs', 'head' => ['GRN', 'Supplier', 'Date', 'Total'], 'link' => [self::GRNS, 'purchase.grns.list', []],
                    'rows' => $grns()->where('invoice_type', 'Purchase')->with(['party:id,name', 'currency:id,code'])->orderByRaw($date.' DESC')->orderByDesc('id')->limit(self::LIST_SIZE)->get()
                        ->map(fn ($g) => ['link' => [self::GRNS, 'purchase.grns.show', ['grn' => $g->id]], 'cells' => [$g->grn_no ?? Grn::PENDING_MATCH, $g->party?->name, ($g->grn_date ?? $g->invoice_date)?->format($df), self::amount($g->grand_total, $g->currencyCode())]])->all()],
            ],
        ];
    }

    private static function amount($value, string $code): string
    {
        return ($code !== 'INR' ? $code.' ' : '').Money::indian($value, 2);
    }
}
