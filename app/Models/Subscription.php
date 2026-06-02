<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    protected $fillable = [
        'user_id', 'package_id', 'status',
        'starts_at', 'expires_at', 'lens_limit',
        'lenses_used', 'payment_reference',
    ];

    protected $casts = [
        'starts_at'  => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function lensUploads()
    {
        return $this->hasMany(LensUpload::class);
    }

    // ── Helpers ───────────────────────────────────────────────────────────

    public function lensesRemaining(): int
    {
        return max(0, $this->lens_limit - $this->lenses_used);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast() || $this->status !== 'active';
    }

    public function hasLensesLeft(): bool
    {
        return $this->lensesRemaining() > 0 && !$this->isExpired();
    }

    /**
     * Increment lens count. Returns false if limit reached.
     */
    public function consumeLens(): bool
    {
        if (!$this->hasLensesLeft()) {
            return false;
        }

        $this->increment('lenses_used');
        return true;
    }
}