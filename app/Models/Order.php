<?php

namespace App\Models;

use App\Enums\OrderShippingStatus;
use App\Enums\PaymentStatus;
use Asignua\FilamentActivityLogPlus\Concerns\LogsActivityPlus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Notifications\Notifiable;

class Order extends Model
{
    // use LogsActivityPlus;
    use Notifiable;

    public ?string $plainGuestToken = null;

    protected $fillable = [
        'order_number',
        'customer_id',
        'guest_name',
        'guest_token_hash',
        'logistic_id',
        'total_amount',
        'subtotal_amount',
        'shipping_cost',
        'payment_status',
        'shipping_status',
    ];

    protected $hidden = [
        'guest_token_hash',
    ];

    public function hasValidGuestToken(?string $token): bool
    {
        return is_string($token)
            && $token !== ''
            && is_string($this->guest_token_hash)
            && $this->guest_token_hash !== ''
            && hash_equals($this->guest_token_hash, hash('sha256', $token));
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function logistic()
    {
        return $this->belongsTo(Logistic::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payments::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItems::class);
    }

    public function address(): HasOne
    {
        return $this->hasOne(OrderAddress::class);
    }

    protected $casts = [
        'payment_status' => PaymentStatus::class,
        'shipping_status' => OrderShippingStatus::class,

    ];
}
