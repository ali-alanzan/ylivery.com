<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Delivery extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'serial',
        'user_id',
        'restaurant_branch_id',
        'vehicle_type',
        'vehicle_number',
        'is_active',
        'is_online',
        'status',
        'wallet_balance',
        'delivery_fee_per_order',
        'wallet_visible',
        'national_id',
        'national_exp_date',
        'nationality',
        'type',
        'sponsor_name',
        'latitude',
        'longitude',
        'location_updated_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_online' => 'boolean',
        'wallet_balance' => 'decimal:2',
        'national_exp_date' => 'date',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'location_updated_at' => 'datetime',
    ];

    /**
     * Get the user that owns the delivery profile.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the orders assigned to this delivery.
     */
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Get the branch that this delivery belongs to (if any).
     */
    public function restaurantBranch()
    {
        return $this->belongsTo(RestaurantBranch::class);
    }

    /**
     * Periods when the delivery profile was marked active (is_active), for statistics.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<DeliveryActiveSession, $this>
     */
    public function activeSessions()
    {
        return $this->hasMany(DeliveryActiveSession::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOnline($query)
    {
        return $query->where('is_online', true);
    }
}
