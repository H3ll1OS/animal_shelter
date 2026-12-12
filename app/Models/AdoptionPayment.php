<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AdoptionPayment extends Model
{
    protected $fillable = [
        'adoption_id',
        'amount',
        'currency',
        'status',
        'verified_by',
        'verified_at',
        'rejected_at',
        'rejection_reason',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'verified_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    public function adoption(): BelongsTo
    {
        return $this->belongsTo(Adoption::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(AdoptionPaymentSubmission::class);
    }

    public function latestSubmission(): HasOne
    {
        return $this->hasOne(AdoptionPaymentSubmission::class)->latestOfMany();
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
