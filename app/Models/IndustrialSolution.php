<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IndustrialSolution extends Model
{
    protected $fillable = [
        'title',
        'description',
        'short_description',
        'image',
        'features',
        'benefits',
        'why_choose',
    ];

    protected $casts = [
        'features' => 'array',
        'benefits' => 'array',
        'why_choose' => 'array',
    ];
}
