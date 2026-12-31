<?php

namespace App\Services;

use App\Models\Currency;
use App\Models\FinancialYear;
use App\Models\Party;
use App\Support\Charts;
use App\Support\Money;

/**
 * What the Sales and the Purchase dashboard share (29/12/2026): both use one page (module-dashboard.blade.php) in the
 * layout of the CRM dashboard. Amounts are in ₹ only; documents in another currency are counted and named on the page,
 * never added to a ₹ total. Figures are read when the page is opened, so they always match the module's lists.
 */
abstract class ModuleDashboard
{
    public const LIST_SIZE = 10;

    private int|false|null $inr = false;

    /** Rows of the ₹ (no currency = ₹), on the currency column of the query. */
    protected function inRupees($query, string $column = 'currency_id')
    {
        return $query->where(fn ($w) => $w->whereNull($column)->orWhere($column, $this->inrId()));
    }

    protected function inrId(): ?int
    {
        return $this->inr === false ? $this->inr = Currency::defaultId() : $this->inr;
    }

    /** First and last moment of the year (end of the day, so a date stored with a time on the last day counts). */
    protected function range(FinancialYear $year): array
    {
        return [$year->starts_on->toDateString(), $year->ends_on->toDateString().' 23:59:59'];
    }

    /** ["2026-04" => "Apr", …], April to March. */
    protected function months(FinancialYear $year): array
    {
        $months = [];
        for ($m = $year->starts_on->copy()->startOfMonth(); $m->lte($year->ends_on); $m->addMonth()) {
            $months[$m->format('Y-m')] = $m->format('M');
        }

        return $months;
    }

    /** date => amount rows added up per month. */
    protected function perMonth(array $months, iterable $byDay): array
    {
        $out = array_fill_keys(array_keys($months), 0.0);
        foreach ($byDay as $d => $v) {
            $m = substr((string) $d, 0, 7);
            if (isset($out[$m])) {
                $out[$m] += (float) $v;
            }
        }

        return $out;
    }

    /** Bars of ₹ amounts: large ones are drawn in thousands or lakhs so the scale stays readable; the table has the exact ₹. */
    protected function amountBars(array $months, array $series): array
    {
        $max = max([0, ...array_merge(...array_map('array_values', array_values($series)))]);
        [$by, $unit] = $max >= 10000000 ? [100000, '₹ in lakh'] : ($max >= 10000 ? [1000, '₹ in thousand'] : [1, '₹']);

        return [
            'chart' => Charts::bars(array_values($months), array_map(fn ($s) => array_map(fn ($v) => $v / $by, array_values($s)), $series)),
            'unit' => $unit,
            'table' => array_map(fn ($k, $m) => ['month' => $m, 'values' => array_map(fn ($s) => $s[$k], array_values($series))], array_keys($months), $months),
            'series' => array_keys($series),
        ];
    }

    /** [party_id => amount], largest first, as bars with the party's name. */
    protected function topParties($totals): array
    {
        $names = Party::withTrashed()->whereIn('id', $totals->keys()->all())->pluck('name', 'id');
        $max = max(1, (float) $totals->max());

        return $totals->map(fn ($v, $id) => ['name' => $names[$id] ?? '–', 'value' => (float) $v, 'percent' => max(0, round($v / $max * 100))])->values()->all();
    }

    /**
     * One tile. $link: [permissions that open the list, route, parameters]; without the right the tile is not a link.
     */
    protected function tile(string $key, string $label, string $value, string $hint, array $link, bool $alert = false): array
    {
        return compact('key', 'label', 'value', 'hint', 'link', 'alert');
    }

    protected static function n(int $count, string $one, ?string $many = null): string
    {
        return Money::indian($count).' '.($count === 1 ? $one : ($many ?? $one.'s'));
    }
}
