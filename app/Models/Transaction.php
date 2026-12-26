<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Transaction extends Model
{
    protected $fillable = [
        'token', 'seller_id', 'buyer_id', 'delivery_user_id', 'delivery_assigned_at',
        'product_id', 'external_url', 'title', 'description',
        'amount', 'expected_delivery_date', 'conditions', 'status',
        'accepted_at', 'rejected_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'expected_delivery_date' => 'date',
            'delivery_assigned_at' => 'datetime',
            'accepted_at' => 'datetime',
            'rejected_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function deliveryUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivery_user_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function delivery(): HasOne
    {
        return $this->hasOne(Delivery::class);
    }

    public function otps(): HasMany
    {
        return $this->hasMany(DeliveryOtp::class);
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(Dispute::class);
    }

    // Exclude transactions tied to platform catalog / sample products from seller personal records.
    public function scopeExcludeCatalogSamples($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('product_id')
                ->orWhereHas('product', fn ($pq) => $pq->where('is_sample', false));
        });
    }

    // Only paid or shipped transactions without an open dispute are eligible for delivery assignment.
    public function isEligibleForDelivery(): bool
    {
        return in_array($this->status, ['paid', 'shipped'], true) && ! $this->hasOpenDispute();
    }

    // True when the buyer or seller belongs to this transaction.
    public function involves(int $userId): bool
    {
        return $this->seller_id === $userId || $this->buyer_id === $userId;
    }

    // True while any dispute on this transaction is not resolved.
    public function hasOpenDispute(): bool
    {
        return $this->relationLoaded('disputes')
            ? $this->disputes->contains(fn ($d) => $d->status !== 'resolved')
            : $this->disputes()->where('status', '!=', 'resolved')->exists();
    }
}
