<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudioLayout extends Model
{
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'studio_id',
        'layout_version',
        'template',
        'layout_json',
        'created_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'layout_json' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function studio(): BelongsTo
    {
        return $this->belongsTo(Studio::class);
    }
}
