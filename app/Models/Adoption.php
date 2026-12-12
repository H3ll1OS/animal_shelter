<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Adoption extends Model
{
    protected $fillable = [
        'pet_id',
        'user_id',
        'full_name',
        'email',
        'phone',
        'message',
        'document_path',
        'status',
    ];

    protected $casts = [
        'status' => 'string',
        'decision_seen_at' => 'datetime',
        'admin_seen_at' => 'datetime',
    ];

    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function postAdoptionVisits(): HasMany
    {
        return $this->hasMany(PostAdoptionVisit::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(AdoptionPayment::class);
    }
}
