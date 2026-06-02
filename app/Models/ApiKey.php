<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ApiKey extends Model
{
    protected $fillable = [
    'user_id', 'key', 'name', 'wait_minutes', 'is_active', 'last_used_at',
];

protected $casts = [
    'is_active'    => 'boolean',
    'wait_minutes' => 'integer',
    'last_used_at' => 'datetime',
];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Generate a new secure API key.
     */
    public static function generate(): string
    {
        return 'sb_' . Str::random(60);
    }
}