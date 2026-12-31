<?php

namespace App\Models\Amc;

// Planter master: planters placed at a client's locations.
class AmcPlanter extends AmcMaster
{
    protected $table = 'amc_planters';

    protected function casts(): array
    {
        return parent::casts() + ['rate' => 'decimal:2'];
    }
}
