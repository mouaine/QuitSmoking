<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountingPayment extends Model
{
    protected $fillable = [
        'order_id',
        'amount',
        'payment_date',
        'method',
        'note',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'date',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
