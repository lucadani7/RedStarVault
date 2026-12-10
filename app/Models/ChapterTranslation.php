<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChapterTranslation extends Model
{
    protected $fillable = [
        'chapter_id',
        'locale',
        'title',
        'slug',
        'content_html',
        'is_auto_translated',
    ];

    protected function casts(): array
    {
        return [
            'is_auto_translated' => 'boolean',
        ];
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }
}