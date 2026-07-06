<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'company_name',
        'logo_path',
        'domain',
        'whatsapp',
        'email',
        'currency',
        'default_delivery_fee',
        'seo_title',
        'seo_description',
        'seo_keywords',
    ];

    protected $casts = [
        'default_delivery_fee' => 'decimal:2',
    ];

    public static function current(): self
    {
        return static::query()->firstOrCreate([], ['company_name' => 'ERP COD Maroc']);
    }
}
