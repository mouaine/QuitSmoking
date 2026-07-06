<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    public const STATUS_NOUVELLE = 'nouvelle';
    public const STATUS_A_CONFIRMER = 'a_confirmer';
    public const STATUS_CONFIRMEE = 'confirmee';
    public const STATUS_EXPEDIEE = 'expediee';
    public const STATUS_LIVREE = 'livree';
    public const STATUS_ANNULEE = 'annulee';
    public const STATUS_REFUSEE = 'refusee';
    public const STATUS_RETOUR = 'retour';

    public static function statusLabels(): array
    {
        return [
            self::STATUS_NOUVELLE => 'Nouvelle',
            self::STATUS_A_CONFIRMER => 'À confirmer',
            self::STATUS_CONFIRMEE => 'Confirmée',
            self::STATUS_EXPEDIEE => 'Expédiée',
            self::STATUS_LIVREE => 'Livrée',
            self::STATUS_ANNULEE => 'Annulée',
            self::STATUS_REFUSEE => 'Refusée',
            self::STATUS_RETOUR => 'Retour',
        ];
    }

    protected $fillable = [
        'order_number',
        'customer_name',
        'phone',
        'city',
        'address',
        'product_id',
        'landing_page_id',
        'quantity',
        'unit_price',
        'delivery_fee',
        'total_price',
        'source',
        'status',
        'notes',
        'confirmation_agent_id',
        'delivery_agent_id',
        'call_note',
        'callback_at',
        'carrier',
        'tracking_number',
        'confirmed_at',
        'shipped_at',
        'delivered_at',
        'cancelled_at',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'delivery_fee' => 'decimal:2',
        'total_price' => 'decimal:2',
        'callback_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'shipped_at' => 'datetime',
        'delivered_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function landingPage()
    {
        return $this->belongsTo(LandingPage::class);
    }

    public function confirmationAgent()
    {
        return $this->belongsTo(User::class, 'confirmation_agent_id');
    }

    public function deliveryAgent()
    {
        return $this->belongsTo(User::class, 'delivery_agent_id');
    }

    public function statusLogs()
    {
        return $this->hasMany(OrderStatusLog::class)->latest();
    }

    public function payments()
    {
        return $this->hasMany(AccountingPayment::class);
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? $this->status;
    }

    public function margin(): float
    {
        $costPrice = (float) ($this->product->cost_price ?? 0) * $this->quantity;

        return (float) $this->total_price - $costPrice - (float) $this->delivery_fee;
    }
}
