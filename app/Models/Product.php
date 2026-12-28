<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = ['seller_id', 'title', 'description', 'price', 'condition', 'category', 'quantity', 'image', 'is_sample'];

    protected $casts = [
        'is_sample' => 'boolean',
        'quantity' => 'integer',
    ];

    // Seller-owned products exclude platform catalog / sample listings.
    public function scopeOwnedBySellers($query)
    {
        return $query->where('is_sample', false);
    }

    // Platform catalog / sample listings shown on Explore Products.
    public function scopeCatalogSamples($query)
    {
        return $query->where('is_sample', true);
    }

    public function isCatalogSample(): bool
    {
        return (bool) $this->is_sample;
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
