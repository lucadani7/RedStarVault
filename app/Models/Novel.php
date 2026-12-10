<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Novel extends Model
{
    protected $fillable = [
        'code',
        'slug',
        'status',
        'clearance_level',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'clearance_level' => 'integer',
        ];
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class)->orderBy('chapter_number');
    }
}
