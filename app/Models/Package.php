<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    protected $fillable = [
        'name', 'description', 'price', 'lens_limit',
        'duration_days', 'is_active', 'color', 'features',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'features'  => 'array',
        'price'     => 'decimal:2',
    ];

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }
}