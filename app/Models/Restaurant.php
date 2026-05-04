<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Restaurant extends Model
{
    use HasFactory, HasTranslations, SoftDeletes;

    public $translatable = ['name'];

    protected $fillable = [
        'name',
        'image',
        'is_active',
    ];

    /**
     * Get the branches for the restaurant.
     */
    public function branches()
    {
        return $this->hasMany(RestaurantBranch::class);
    }

    /**
     * Get the orders for the restaurant.
     */
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    protected function image(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? asset('storage/'.$value) : asset('dashboard/images/placeholders/restaurant.jpg'),
        );
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
