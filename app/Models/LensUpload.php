<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LensUpload extends Model
{
    protected $fillable = [
        'user_id', 'subscription_id', 'lens_name',
        'lens_url', 'category', 'success', 'ip_address',
    ];

    protected $casts = [
        'success' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }
}