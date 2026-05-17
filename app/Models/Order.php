<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Order extends Model
{
    use HasFactory, HasTranslations, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $appends = [
        'needs_cash_deposit',
        'cash_deposit_amount',
    ];

    protected $fillable = [
        'user_id',
        'order_serial_number',
        'payment_type',
        'order_amount',
        'client_phone',
        'client_name',
        'delivery_address',
        'delivery_latitude',
        'delivery_longitude',
        'restaurant_id',
        'restaurant_branch_id',
        'delivery_id',
        'status',
        'cash_received_confirmed_at',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function restaurantBranch()
    {
        return $this->belongsTo(RestaurantBranch::class);
    }

    public function restaurant()
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function delivery()
    {
        return $this->belongsTo(Delivery::class);
    }

    /**
     * Customer-submitted problem reports for this order (newest first).
     */
    public function problemReports(): HasMany
    {
        return $this->hasMany(OrderProblemReport::class)->latest();
    }

    /**
     * Chat between restaurant staff and the assigned delivery driver for this order.
     *
     * @return HasMany<OrderChatMessage, $this>
     */
    public function chatMessages(): HasMany
    {
        return $this->hasMany(OrderChatMessage::class)->orderBy('id');
    }

    /**
     * Support tickets linked to this order (newest first).
     *
     * @return HasMany<SupportTicket, $this>
     */
    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class)->latest('id');
    }

    protected function casts(): array
    {
        return [
            'cash_received_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Cash orders still awaiting driver confirmation of full payment (no proof upload).
     */
    protected function needsCashDeposit(): Attribute
    {
        return Attribute::make(
            get: function (): bool {
                if ($this->payment_type !== 'cash') {
                    return false;
                }

                if (! in_array($this->status, ['accepted', 'delivered'], true)) {
                    return false;
                }

                return $this->cash_received_confirmed_at === null;
            },
        );
    }

    /**
     * Reference amount for cash orders (deposit expectation); not submitted by driver.
     */
    protected function cashDepositAmount(): Attribute
    {
        return Attribute::make(
            get: function (): float {
                return $this->payment_type === 'cash' ? (float) ($this->order_amount ?? 0) : 0.0;
            },
        );
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeAccepted($query)
    {
        return $query->where('status', 'accepted');
    }

    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }

    /**
     * Whether this order is shown on the shared WebSocket pool (pending + no driver).
     */
    public function isInDeliveryPublicPool(): bool
    {
        return $this->status === 'pending' && $this->delivery_id === null;
    }
}
