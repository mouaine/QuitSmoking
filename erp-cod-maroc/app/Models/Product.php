<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price',
        'promo_price',
        'cost_price',
        'stock',
        'image',
        'status',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'promo_price' => 'decimal:2',
        'cost_price' => 'decimal:2',
    ];

    public function landingPages()
    {
        return $this->hasMany(LandingPage::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function getEffectivePriceAttribute(): float
    {
        return (float) ($this->promo_price ?: $this->price);
    }
}
