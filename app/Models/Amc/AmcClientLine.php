<?php

namespace App\Models\Amc;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// One location line of an AMC client: Location 1, Location 2, planter and plant with their quantities.
class AmcClientLine extends Model
{
    protected $table = 'amc_client_lines';

    protected $fillable = ['line_no', 'location_1', 'location_2', 'amc_planter_id', 'planter_size', 'planter_qty', 'amc_plant_id', 'plant_size', 'plant_qty', 'rate'];

    protected function casts(): array
    {
        return ['planter_qty' => 'integer', 'plant_qty' => 'integer', 'rate' => 'decimal:2'];
    }

    /** (28/11/2026) The entry's own Rate (typed on the page); an entry saved before it was typed (NULL) shows the Plant master's. */
    public function effectiveRate(): ?string
    {
        return $this->rate ?? ($this->amc_plant_id ? $this->plant?->rate : null);
    }

    /**
     * (28/11/2026) The Rate of an entry on the page ($l: its values, saved or as posted back): the typed one when the row
     * has a Rate box value (null when empty or not an amount), else the Plant master's rate of its plant.
     */
    public static function rowRate(array $l, $plants): ?string
    {
        if (array_key_exists('rate', $l)) {
            $v = \App\Http\Requests\Amc\AmcClientRequest::amount($l['rate']);

            return $v !== null && is_numeric($v) && (float) $v >= 0 ? $v : null;
        }

        return ! empty($l['amc_plant_id']) ? $plants->firstWhere('id', (int) $l['amc_plant_id'])?->rate : null;
    }

    /** (28/11/2026) Rate x Plant qty; null without a rate or plant qty. */
    public function amount(): ?float
    {
        $rate = $this->effectiveRate();

        return $rate !== null && $this->plant_qty !== null ? round((float) $rate * $this->plant_qty, 2) : null;
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(AmcClient::class, 'amc_client_id');
    }

    public function planter(): BelongsTo
    {
        return $this->belongsTo(AmcPlanter::class, 'amc_planter_id');
    }

    public function plant(): BelongsTo
    {
        return $this->belongsTo(AmcPlant::class, 'amc_plant_id');
    }

    /** "Tower A · Floor 5 - Lobby", for the Return & Replace location picker. */
    public function locationLabel(): string
    {
        return implode(' · ', array_filter([$this->location_1, $this->location_2], fn ($v) => (string) $v !== '')) ?: 'Line '.$this->line_no.' (no location)';
    }
}
