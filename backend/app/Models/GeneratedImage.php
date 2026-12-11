<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GeneratedImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'prompt_id',
        'prompt',
        'negative_prompt',
        'model',
        'style',
        'width',
        'height',
        'seed',
        'filename',
        'image_path',
        'status',
        'is_favorite',
    ];

    protected $casts = [
        'width' => 'integer',
        'height' => 'integer',
        'seed' => 'integer',
        'is_favorite' => 'boolean',
    ];

    protected $appends = [
        'image_url',
    ];

    public function getImageUrlAttribute()
    {
        return $this->image_path
            ? 'http://127.0.0.1:8000/storage/' . $this->image_path
            : null;
    }
}
