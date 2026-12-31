<?php

namespace App\Models\Amc;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** (23/11/2026) One row of a Return & Replace entry: an entry of the customer's Location with what is returned. */
class AmcReturnItem extends Model
{
    protected $table = 'amc_return_items';

    protected $fillable = ['line_no', 'amc_client_line_id', 'location_2', 'amc_planter_id', 'planter_size', 'planter_qty', 'amc_plant_id', 'plant_size', 'plant_qty', 'rate', 'quality'];

    protected function casts(): array
    {
        return ['planter_qty' => 'integer', 'plant_qty' => 'integer', 'rate' => 'decimal:2'];
    }

    public function return(): BelongsTo
    {
        return $this->belongsTo(AmcReturn::class, 'amc_return_id');
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(AmcClientLine::class, 'amc_client_line_id');
    }

    public function planter(): BelongsTo
    {
        return $this->belongsTo(AmcPlanter::class, 'amc_planter_id');
    }

    public function plant(): BelongsTo
    {
        return $this->belongsTo(AmcPlant::class, 'amc_plant_id');
    }

    /** The quantity returned: the plant qty, else the planter qty. */
    public function qty(): int
    {
        return (int) ($this->plant_qty ?? $this->planter_qty ?? 0);
    }

    /**
     * (28/11/2026) The Rate box of a row on the page ($it: its values, saved or as posted back): the posted / saved Rate
     * when the row has one, else the entry's Rate in the AMC Client Inventory, else the plant's in the Plant master.
     */
    public static function rowRate(array $it, ?AmcClientLine $entry, ?AmcPlant $plant): ?string
    {
        if (array_key_exists('rate', $it)) {
            return $it['rate'] === null ? null : (string) $it['rate'];
        }
        if (! empty($it['saved'])) {
            return $it['saved_rate'];
        }

        return $entry?->rate ?? $plant?->rate;
    }

    /** (28/11/2026) Rate × plant qty of a row on the page; null when either is missing or not a number. */
    public static function rowAmount(?string $rate, $qty): ?float
    {
        $rate = \App\Http\Requests\Amc\AmcClientRequest::amount($rate);

        // (28/11/2026) tester: only a valid rate (at most 2 decimals) gives an amount, as in the browser
        return $rate !== null && preg_match('/^\d+(\.\d{1,2})?$/', $rate) && is_numeric($qty) ? round((float) $rate * (int) $qty, 2) : null;
    }

    /** (23/11/2026) Rate × plant qty; null without a rate. */
    public function amount(): ?float
    {
        return $this->rate !== null && $this->plant_qty !== null ? round((float) $this->rate * $this->plant_qty, 2) : null;
    }

    public function qualityBadge(): string
    {
        return match ($this->quality) {
            'Reusable' => 'b-ok',
            'Needs Treatment' => 'b-warn',
            'Repairable' => 'b-info',
            null => 'b-neu',
            default => 'b-err',
        };
    }

    /** "Floor 5: Ceramic ×4, Rose (5 ft) ×5 @ ₹120.00 · Reusable" for the list, the history and the CSV. */
    public function summary(): string
    {
        $parts = array_filter([
            $this->amc_planter_id ? ($this->planter?->name ?? 'Planter').($this->planter_size ? ' ('.$this->planter_size.')' : '').($this->planter_qty !== null ? ' ×'.$this->planter_qty : '') : null,
            $this->amc_plant_id ? ($this->plant?->name ?? 'Plant').($this->plant_size ? ' ('.$this->plant_size.')' : '').($this->plant_qty !== null ? ' ×'.$this->plant_qty : '') : null,
        ]);

        return ($this->location_2 !== null && $this->location_2 !== '' ? $this->location_2.': ' : '').implode(', ', $parts)
            .($this->rate !== null ? ' @ ₹'.\App\Support\Money::indian($this->rate, 2) : '')
            .($this->quality ? ' · '.$this->quality : '');
    }
}
