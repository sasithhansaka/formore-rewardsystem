<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgramTier extends Model
{
    use BelongsToTenant;

    protected $fillable = ['name', 'threshold', 'discount_percent', 'points_multiplier', 'included_uses', 'benefits', 'color'];

    protected function casts(): array
    {
        return ['discount_percent' => 'float', 'points_multiplier' => 'float'];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(LoyaltyProgram::class, 'loyalty_program_id');
    }
}
