<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'email',
        'phone',
        'address',
        'city',
        'notes',
        'last_purchase_at',
        'assigned_user_id',
    ];

    protected $casts = [
        'last_purchase_at' => 'datetime',
    ];

    public function scopeInactive($query, ?int $days = null)
    {
        $cutoff = now()->subDays($days ?? Setting::inactiveDays());

        return $query->where(function ($query) use ($cutoff) {
            $query->where('last_purchase_at', '<', $cutoff)
                ->orWhereNull('last_purchase_at');
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignedEmployee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }

    public function isInactive(?int $days = null): bool
    {
        return $this->last_purchase_at === null
            || $this->last_purchase_at->lt(now()->subDays($days ?? Setting::inactiveDays()));
    }
}
