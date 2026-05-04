<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class ClientAddress extends Model
{
    use HasFactory, HasTranslations, SoftDeletes;

    protected $fillable = [
        'client_id',
        'name',
        'address',
        'latitude',
        'longitude',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}
