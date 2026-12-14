<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProfileCheck extends Model
{
    protected $fillable = [
        'username',
        'name',
        'avatar_url',
        'persona_title',
        'overall_score',
    ];

    protected function casts(): array
    {
        return [
            'overall_score' => 'integer',
        ];
    }
}
