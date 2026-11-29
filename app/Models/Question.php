<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Question extends Model
{
    public const LEVELS = ['junior', 'middle', 'senior'];

    protected $fillable = ['category_id', 'key', 'question', 'answer', 'level', 'position', 'learned_at'];

    protected function casts(): array
    {
        return ['learned_at' => 'datetime'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
