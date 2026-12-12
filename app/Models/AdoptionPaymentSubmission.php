<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdoptionPaymentSubmission extends Model
{
    protected $fillable = [
        'adoption_payment_id',
        'receipt_path',
        'status',
        'submitted_at',
        'verified_by',
        'verified_at',
        'rejected_at',
        'rejection_reason',
    ];

    protected $hidden = [
        'receipt_path',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'verified_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(AdoptionPayment::class, 'adoption_payment_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
