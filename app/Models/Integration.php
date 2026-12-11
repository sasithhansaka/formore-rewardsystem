<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Integration extends Model
{
    use BelongsToTenant;

    protected $fillable = ['provider', 'credentials', 'settings', 'is_active', 'last_verified_at'];

    protected $hidden = ['credentials'];

    protected function casts(): array
    {
        return ['credentials' => 'encrypted:array', 'settings' => 'array', 'is_active' => 'boolean', 'last_verified_at' => 'datetime'];
    }
}
