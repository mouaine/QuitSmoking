<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LandingPage extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'title',
        'subtitle',
        'slug',
        'images',
        'description',
        'advantages',
        'testimonials',
        'whatsapp_number',
        'seo_title',
        'seo_description',
        'status',
        'views_count',
    ];

    protected $casts = [
        'images' => 'array',
        'advantages' => 'array',
        'testimonials' => 'array',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function getPublicUrlAttribute(): string
    {
        return route('landing.show', $this->slug);
    }
}
